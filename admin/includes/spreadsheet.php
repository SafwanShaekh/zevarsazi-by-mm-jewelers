<?php
/**
 * Small, dependency-free CSV and Excel (.xlsx) reader/writer for the admin
 * bulk tools (product import/export).
 *
 * Security measures:
 *  - Files are read straight from PHP's upload temp file and never stored
 *    in the website folder.
 *  - XLSX: limits on the number of zip entries and on the uncompressed size
 *    of each part (zip-bomb protection). XML with a DOCTYPE/ENTITY is
 *    rejected and network access is disabled (XXE protection). Only the
 *    worksheet the workbook points to is read, and its path must look like
 *    a normal worksheet.
 *  - Row, column and cell-length limits keep memory use bounded.
 *  - Export: text that a spreadsheet program could run as a formula
 *    (=, +, -, @, tab, CR at the start) is prefixed with an apostrophe in
 *    CSV files (CSV/formula injection). XLSX cells are always written as
 *    plain text or numbers, never as formulas.
 */

class SpreadsheetException extends RuntimeException
{
    // Messages are written for the admin user and are safe to display.
}

const ZS_SHEET_MAX_COLUMNS      = 60;
const ZS_SHEET_MAX_CELL_LENGTH  = 32767;            // Excel's own per-cell limit
const ZS_XLSX_MAX_ENTRIES       = 2000;
const ZS_XLSX_MAX_PART_BYTES    = 60 * 1024 * 1024; // uncompressed size of one XML part
const ZS_XLSX_MAX_TOTAL_BYTES   = 150 * 1024 * 1024;

/**
 * Reads the first worksheet of a CSV or XLSX file.
 * Returns rows keyed by their row number in the spreadsheet (1 = first row); each row is a
 * list of strings. Completely empty rows are skipped.
 * Throws SpreadsheetException if the file can't be read safely or has more than $maxRows rows.
 */
function zs_sheet_read($path, $format, $maxRows)
{
    if ($format === 'csv') {
        return zs_csv_read($path, $maxRows);
    }
    if ($format === 'xlsx') {
        return zs_xlsx_read($path, $maxRows);
    }
    throw new SpreadsheetException('Unsupported file type.');
}

/* ------------------------------------------------------------------ */
/*  CSV                                                                 */
/* ------------------------------------------------------------------ */

function zs_csv_read($path, $maxRows)
{
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new SpreadsheetException('The file could not be read.');
    }

    // Encoding: UTF-8 (with or without BOM), UTF-16 ("Unicode text" from Excel), else Windows-1252.
    if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
        $raw = substr($raw, 3);
    } elseif (strncmp($raw, "\xFF\xFE", 2) === 0) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
    } elseif (strncmp($raw, "\xFE\xFF", 2) === 0) {
        $raw = mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
    }
    if (strpos($raw, "\0") !== false) {
        throw new SpreadsheetException('This does not look like a text CSV file. Save it as "CSV UTF-8" or as an Excel .xlsx file.');
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
    }

    // Excel in some regions saves CSV with ";" — pick the most common separator in the header line.
    $firstLine = strtok($raw, "\r\n");
    $delimiter = ',';
    $best = -1;
    foreach ([',', ';', "\t"] as $candidate) {
        $count = substr_count((string)$firstLine, $candidate);
        if ($count > $best) {
            $best = $count;
            $delimiter = $candidate;
        }
    }

    $handle = fopen('php://temp', 'w+b');
    fwrite($handle, $raw);
    rewind($handle);
    unset($raw);

    $rows = [];
    $record = 0;
    while (($row = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
        $record++;
        if ($row === [null]) {
            continue; // blank line
        }
        if (count($row) > ZS_SHEET_MAX_COLUMNS) {
            fclose($handle);
            throw new SpreadsheetException('The file has more than ' . ZS_SHEET_MAX_COLUMNS . ' columns.');
        }
        $row = array_map(static function ($v) {
            return zs_sheet_clean_cell((string)$v);
        }, $row);
        if (zs_sheet_row_is_empty($row)) {
            continue;
        }
        $rows[$record] = $row;
        if (count($rows) > $maxRows) {
            fclose($handle);
            throw new SpreadsheetException('The file has too many rows (the limit is ' . ($maxRows - 1) . ' products per file). Split it into smaller files.');
        }
    }
    fclose($handle);
    return $rows;
}

/* ------------------------------------------------------------------ */
/*  XLSX                                                                */
/* ------------------------------------------------------------------ */

function zs_xlsx_read($path, $maxRows)
{
    if (!class_exists('ZipArchive') || !class_exists('XMLReader')) {
        throw new SpreadsheetException('Excel files can\'t be read on this server (PHP zip/xml extensions are missing). Upload a CSV file instead.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::RDONLY) !== true) {
        throw new SpreadsheetException('The Excel file could not be opened. Make sure it is a .xlsx file (older .xls files are not supported).');
    }

    try {
        if ($zip->numFiles < 1 || $zip->numFiles > ZS_XLSX_MAX_ENTRIES) {
            throw new SpreadsheetException('The Excel file has an unexpected structure.');
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $total += (int)($stat['size'] ?? 0);
        }
        if ($total > ZS_XLSX_MAX_TOTAL_BYTES) {
            throw new SpreadsheetException('The Excel file is too large once unpacked.');
        }

        // Find the first worksheet through the workbook and its relationships.
        $workbook = zs_xlsx_part($zip, 'xl/workbook.xml');
        $rels     = zs_xlsx_part($zip, 'xl/_rels/workbook.xml.rels');
        $sheetRid = null;
        $reader = zs_xml_reader($workbook);
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'sheet') {
                $sheetRid = $reader->getAttributeNs('id', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships')
                    ?? $reader->getAttribute('r:id');
                break;
            }
        }
        $reader->close();
        if (!$sheetRid) {
            throw new SpreadsheetException('No worksheet was found in the Excel file.');
        }

        $target = null;
        $reader = zs_xml_reader($rels);
        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'Relationship'
                && $reader->getAttribute('Id') === $sheetRid) {
                $target = (string)$reader->getAttribute('Target');
                break;
            }
        }
        $reader->close();
        $target = ltrim(str_replace('\\', '/', (string)$target), '/');
        if ($target !== '' && strpos($target, 'xl/') !== 0) {
            $target = 'xl/' . $target;
        }
        if (!preg_match('~^xl/worksheets/[A-Za-z0-9_\-]+\.xml$~', $target)) {
            throw new SpreadsheetException('The Excel file has an unexpected structure.');
        }

        $shared = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $shared = zs_xlsx_shared_strings(zs_xlsx_part($zip, 'xl/sharedStrings.xml'));
        }

        return zs_xlsx_sheet_rows(zs_xlsx_part($zip, $target), $shared, $maxRows);
    } finally {
        $zip->close();
    }
}

/** Returns one XML part of the zip, refusing parts that are missing or too large. */
function zs_xlsx_part(ZipArchive $zip, $name)
{
    $stat = $zip->statName($name);
    if ($stat === false) {
        throw new SpreadsheetException('The Excel file is incomplete or damaged.');
    }
    if ((int)$stat['size'] > ZS_XLSX_MAX_PART_BYTES) {
        throw new SpreadsheetException('The Excel file is too large once unpacked.');
    }
    $xml = $zip->getFromName($name, ZS_XLSX_MAX_PART_BYTES + 1);
    if ($xml === false || strlen($xml) > ZS_XLSX_MAX_PART_BYTES) {
        throw new SpreadsheetException('The Excel file is incomplete or damaged.');
    }
    return $xml;
}

/** XMLReader over a string, with DOCTYPE/entities refused and network access off. */
function zs_xml_reader($xml)
{
    if (preg_match('/<!(DOCTYPE|ENTITY)/i', $xml)) {
        throw new SpreadsheetException('The Excel file contains content that is not allowed.');
    }
    libxml_use_internal_errors(true);
    libxml_clear_errors();
    $reader = new XMLReader();
    if (!$reader->XML($xml, 'UTF-8', LIBXML_NONET | LIBXML_COMPACT)) {
        throw new SpreadsheetException('The Excel file is damaged.');
    }
    return $reader;
}

/** Throws if the XML just read was malformed (read() stops early on errors). */
function zs_xml_finish(XMLReader $reader)
{
    $reader->close();
    $errors = libxml_get_errors();
    libxml_clear_errors();
    foreach ($errors as $error) {
        if ($error->level >= LIBXML_ERR_ERROR) {
            throw new SpreadsheetException('The Excel file is damaged.');
        }
    }
}

function zs_xlsx_shared_strings($xml)
{
    $strings = [];
    $reader = zs_xml_reader($xml);
    $current = null;
    $inPhonetic = false;
    while ($reader->read()) {
        if ($reader->nodeType === XMLReader::ELEMENT) {
            if ($reader->localName === 'si') {
                $current = '';
                if ($reader->isEmptyElement) {
                    $strings[] = '';
                    $current = null;
                }
            } elseif ($reader->localName === 'rPh' && !$reader->isEmptyElement) {
                $inPhonetic = true; // pronunciation hints, not cell text
            } elseif ($reader->localName === 't' && $current !== null && !$inPhonetic) {
                $current .= $reader->readString();
                if (strlen($current) > ZS_SHEET_MAX_CELL_LENGTH * 4) {
                    throw new SpreadsheetException('A cell in the Excel file is too long.');
                }
            }
        } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
            if ($reader->localName === 'rPh') {
                $inPhonetic = false;
            } elseif ($reader->localName === 'si' && $current !== null) {
                $strings[] = $current;
                $current = null;
            }
        }
    }
    zs_xml_finish($reader);
    return $strings;
}

function zs_xlsx_sheet_rows($xml, array $shared, $maxRows)
{
    $rows = [];
    $row = null;
    $col = -1;
    $type = 'n';
    $value = '';
    $inCell = false;
    $inPhonetic = false;
    $rowNumber = 0;

    $reader = zs_xml_reader($xml);
    while ($reader->read()) {
        if ($reader->nodeType === XMLReader::ELEMENT) {
            switch ($reader->localName) {
                case 'row':
                    $row = [];
                    $col = -1;
                    $r = (int)$reader->getAttribute('r');
                    $rowNumber = $r > $rowNumber ? $r : $rowNumber + 1;
                    if ($reader->isEmptyElement) {
                        $row = null;
                    }
                    break;
                case 'c':
                    if ($row === null) {
                        break;
                    }
                    $ref = (string)$reader->getAttribute('r');
                    $col = $ref !== '' ? zs_xlsx_column_index($ref) : $col + 1;
                    if ($col >= ZS_SHEET_MAX_COLUMNS) {
                        // Ignore stray cells far to the right (often formatting only), but not real data.
                        $col = ZS_SHEET_MAX_COLUMNS;
                    }
                    $type = (string)($reader->getAttribute('t') ?: 'n');
                    $value = '';
                    $inCell = !$reader->isEmptyElement;
                    break;
                case 'v':
                    if ($inCell) {
                        $value = $reader->readString();
                    }
                    break;
                case 'rPh':
                    $inPhonetic = !$reader->isEmptyElement;
                    break;
                case 't':
                    if ($inCell && $type === 'inlineStr' && !$inPhonetic) {
                        $value .= $reader->readString();
                    }
                    break;
            }
        } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
            switch ($reader->localName) {
                case 'rPh':
                    $inPhonetic = false;
                    break;
                case 'c':
                    if ($row !== null && $inCell) {
                        $cell = zs_xlsx_cell_value($type, $value, $shared);
                        if ($col >= ZS_SHEET_MAX_COLUMNS) {
                            if (trim($cell) !== '') {
                                throw new SpreadsheetException('The file has more than ' . ZS_SHEET_MAX_COLUMNS . ' columns.');
                            }
                        } else {
                            $row[$col] = zs_sheet_clean_cell($cell);
                        }
                    }
                    $inCell = false;
                    break;
                case 'row':
                    if ($row !== null && $row) {
                        $full = array_fill(0, max(array_keys($row)) + 1, '');
                        foreach ($row as $i => $v) {
                            $full[$i] = $v;
                        }
                        if (!zs_sheet_row_is_empty($full)) {
                            $rows[$rowNumber] = $full;
                            if (count($rows) > $maxRows) {
                                throw new SpreadsheetException('The file has too many rows (the limit is ' . ($maxRows - 1) . ' products per file). Split it into smaller files.');
                            }
                        }
                    }
                    $row = null;
                    break;
            }
        }
    }
    zs_xml_finish($reader);
    return $rows;
}

/** "AB12" -> 27 (zero-based column index). */
function zs_xlsx_column_index($ref)
{
    if (!preg_match('/^([A-Z]{1,3})\d*$/', strtoupper($ref), $m)) {
        throw new SpreadsheetException('The Excel file is damaged.');
    }
    $index = 0;
    foreach (str_split($m[1]) as $ch) {
        $index = $index * 26 + (ord($ch) - 64);
    }
    return $index - 1;
}

function zs_xlsx_cell_value($type, $value, array $shared)
{
    switch ($type) {
        case 's':
            return $shared[(int)$value] ?? '';
        case 'b':
            return $value === '1' ? 'TRUE' : 'FALSE';
        case 'e':
            return ''; // error value such as #N/A
        case 'n':
            // Excel stores 150000 as "150000" but sometimes as "1.5E+5" or "0.30000000000000004".
            if ($value !== '' && is_numeric($value)) {
                $number = (float)$value;
                if (abs($number) < 1e15 && floor($number) === $number) {
                    return sprintf('%.0f', $number);
                }
                return rtrim(rtrim(sprintf('%.10F', $number), '0'), '.');
            }
            return $value;
        default: // str, inlineStr
            return $value;
    }
}

/* ------------------------------------------------------------------ */
/*  Shared cell helpers                                                 */
/* ------------------------------------------------------------------ */

/** Normalises line breaks, drops control characters, enforces the per-cell length limit. */
function zs_sheet_clean_cell($value)
{
    $value = str_replace(["\r\n", "\r"], "\n", $value);
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
    if (mb_strlen($value) > ZS_SHEET_MAX_CELL_LENGTH) {
        throw new SpreadsheetException('A cell in the file is longer than ' . ZS_SHEET_MAX_CELL_LENGTH . ' characters.');
    }
    return $value;
}

function zs_sheet_row_is_empty(array $row)
{
    foreach ($row as $v) {
        if (trim((string)$v) !== '') {
            return false;
        }
    }
    return true;
}

/** Undoes the apostrophe that our CSV export adds in front of formula-like text. */
function zs_sheet_unescape_formula($value)
{
    if (strlen($value) > 1 && $value[0] === "'" && strpbrk($value[1], "=+-@\t\r") !== false) {
        return substr($value, 1);
    }
    return $value;
}

/* ------------------------------------------------------------------ */
/*  Writing                                                             */
/* ------------------------------------------------------------------ */

/** Sends download headers that stop caching and content sniffing. */
function zs_sheet_download_headers($filename, $contentType)
{
    $safeName = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename);
    header('Content-Type: ' . $contentType);
    header('Content-Disposition: attachment; filename="' . $safeName . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
}

/** CSV-injection guard: text starting with a formula character gets a leading apostrophe. */
function zs_csv_escape_formula($value)
{
    $value = (string)$value;
    if ($value !== '' && !is_numeric($value) && strpbrk($value[0], "=+-@\t\r") !== false) {
        return "'" . $value;
    }
    return $value;
}

/** Writes header + rows as UTF-8 CSV (with BOM, so Excel shows Urdu/special characters correctly). */
function zs_csv_write($handle, array $header, iterable $rows)
{
    fwrite($handle, "\xEF\xBB\xBF");
    fputcsv($handle, array_map('zs_csv_escape_formula', $header), ',', '"', '', "\r\n");
    foreach ($rows as $row) {
        fputcsv($handle, array_map('zs_csv_escape_formula', $row), ',', '"', '', "\r\n");
    }
}

/** Streams one CSV file as a download. */
function zs_csv_output(array $header, iterable $rows, $filename)
{
    zs_sheet_download_headers($filename, 'text/csv; charset=UTF-8');
    $out = fopen('php://output', 'wb');
    zs_csv_write($out, $header, $rows);
    fclose($out);
}

/**
 * Sends several CSV files in one .zip download.
 * $files: ['name.csv' => ['header' => [...], 'rows' => [...]], ...]
 */
function zs_csv_zip_output(array $files, $filename)
{
    if (!class_exists('ZipArchive')) {
        throw new SpreadsheetException('Downloading several CSV files needs the PHP zip extension. Choose Excel, or one data set at a time.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'zsz');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        throw new SpreadsheetException('The download could not be created.');
    }
    foreach ($files as $name => $file) {
        $handle = fopen('php://temp', 'w+b');
        zs_csv_write($handle, $file['header'], $file['rows']);
        rewind($handle);
        $zip->addFromString(preg_replace('/[^A-Za-z0-9._-]/', '-', $name), stream_get_contents($handle));
        fclose($handle);
    }
    $zip->close();
    zs_sheet_download_headers($filename, 'application/zip');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
}

/**
 * Builds a single-sheet .xlsx and sends it. $numericColumns lists the column
 * indexes whose numeric values should be stored as numbers (e.g. prices).
 */
function zs_xlsx_output(array $header, iterable $rows, $filename, $sheetName = 'Sheet1', array $numericColumns = [], array $columnWidths = [])
{
    zs_xlsx_workbook_output([[
        'name' => $sheetName, 'header' => $header, 'rows' => $rows,
        'numeric' => $numericColumns, 'widths' => $columnWidths,
    ]], $filename);
}

/**
 * Builds an .xlsx with one sheet per entry and sends it.
 * Each sheet: ['name' => ..., 'header' => [...], 'rows' => [...], 'numeric' => [col indexes], 'widths' => [...]]
 * Every sheet gets a styled, frozen header row and filter buttons. Cells are written
 * as plain text or numbers only, never formulas.
 */
function zs_xlsx_workbook_output(array $sheets, $filename)
{
    if (!class_exists('ZipArchive')) {
        throw new SpreadsheetException('Excel export needs the PHP zip extension. Use CSV instead.');
    }
    if (!$sheets) {
        throw new SpreadsheetException('There is nothing to export.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'zsx');
    $zip = new ZipArchive();
    if ($tmp === false || $zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
        throw new SpreadsheetException('The Excel file could not be created.');
    }

    $sheetEntries = '';
    $definedNames = '';
    $overrides = '';
    $rels = '';
    $usedNames = [];

    foreach (array_values($sheets) as $i => $def) {
        $n = $i + 1;
        $header = array_values($def['header']);
        $numeric = array_flip($def['numeric'] ?? []);
        $lastCol = zs_xlsx_column_letter(max(0, count($header) - 1));

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheetViews><sheetView workbookViewId="0"' . ($i === 0 ? ' tabSelected="1"' : '') . '><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>';
        if (!empty($def['widths'])) {
            $xml .= '<cols>';
            foreach (array_values($def['widths']) as $c => $width) {
                $xml .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . (float)$width . '" customWidth="1"/>';
            }
            $xml .= '</cols>';
        }
        $xml .= '<sheetData>' . zs_xlsx_row_xml(1, $header, [], 1);
        $r = 1;
        foreach ($def['rows'] as $row) {
            $r++;
            $xml .= zs_xlsx_row_xml($r, $row, $numeric, 0);
        }
        $xml .= '</sheetData><autoFilter ref="A1:' . $lastCol . $r . '"/></worksheet>';
        $zip->addFromString('xl/worksheets/sheet' . $n . '.xml', $xml);

        // Sheet names: max 31 characters, no \ / ? * [ ] :, unique (case-insensitive).
        $name = trim(mb_substr(preg_replace('/[\\\\\/?*\[\]:]/', ' ', (string)($def['name'] ?? 'Sheet' . $n)), 0, 31)) ?: 'Sheet' . $n;
        $base = $name;
        for ($k = 2; isset($usedNames[mb_strtolower($name)]); $k++) {
            $name = mb_substr($base, 0, 28) . ' ' . $k;
        }
        $usedNames[mb_strtolower($name)] = true;
        $escaped = zs_xml_escape($name);

        $sheetEntries .= '<sheet name="' . $escaped . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $definedNames .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">\''
            . str_replace("'", "''", $escaped) . '\'!$A$1:$' . $lastCol . '$' . $r . '</definedName>';
        $overrides .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $rels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
    }
    $stylesId = count($sheets) + 1;

    $zip->addFromString('[Content_Types].xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . $overrides
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . '</Types>');
    $zip->addFromString('_rels/.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/workbook.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $sheetEntries . '</sheets>'
        . '<definedNames>' . $definedNames . '</definedNames>'
        . '</workbook>');
    $zip->addFromString('xl/_rels/workbook.xml.rels',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . $rels
        . '<Relationship Id="rId' . $stylesId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
        . '</Relationships>');
    $zip->addFromString('xl/styles.xml',
        '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF6B1A2B"/><bgColor indexed="64"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
        . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
        . '</styleSheet>');
    $zip->close();

    zs_sheet_download_headers($filename, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
}

function zs_xlsx_row_xml($rowNumber, array $cells, array $numeric, $style)
{
    $xml = '<row r="' . $rowNumber . '">';
    foreach (array_values($cells) as $i => $value) {
        $ref = zs_xlsx_column_letter($i) . $rowNumber;
        $s = $style ? ' s="' . (int)$style . '"' : '';
        if ($value === null || $value === '') {
            continue;
        }
        if (isset($numeric[$i]) && is_numeric($value)) {
            $xml .= '<c r="' . $ref . '"' . $s . '><v>' . (0 + $value) . '</v></c>';
            continue;
        }
        $text = mb_substr((string)$value, 0, ZS_SHEET_MAX_CELL_LENGTH);
        $xml .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . zs_xml_escape($text) . '</t></is></c>';
    }
    return $xml . '</row>';
}

function zs_xlsx_column_letter($index)
{
    $letters = '';
    $index++;
    while ($index > 0) {
        $mod = ($index - 1) % 26;
        $letters = chr(65 + $mod) . $letters;
        $index = intdiv($index - 1, 26);
    }
    return $letters;
}

/** Escapes text for XML and removes characters XML can't contain. */
function zs_xml_escape($text)
{
    $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string)$text) ?? '';
    return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}
