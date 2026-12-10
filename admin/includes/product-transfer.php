<?php
/**
 * Product bulk export and import (CSV / Excel).
 *
 * Import works in two steps so nothing changes by accident:
 *   1. zs_import_prepare() reads and validates every row and returns a plan
 *      (what would be created / updated / skipped, and every problem found).
 *   2. zs_import_apply() writes the plan in one database transaction: either
 *      every valid row is saved, or nothing is.
 *
 * Rules (also shown to the admin on the Import / Export page):
 *   - Rows are matched to existing products by SKU. A row with a new or empty
 *     SKU creates a product (an empty SKU gets a generated one).
 *   - When updating, an empty cell keeps the current value.
 *   - Categories and materials must already exist (matched by name or slug).
 *   - Images must already be on the server (uploads/products/... or media/...).
 *     Links to other websites are refused, so the server never fetches remote URLs.
 * All SQL uses prepared statements, and column names come from the fixed map
 * below, never from the uploaded file.
 */

require_once __DIR__ . '/spreadsheet.php';

const ZS_IMPORT_MAX_BYTES = 5 * 1024 * 1024;
const ZS_IMPORT_MAX_ROWS  = 2000;
const ZS_IMPORT_PLAN_TTL  = 1800; // seconds a preview stays valid

/**
 * Spreadsheet columns, in export order.
 * key => [heading, accepted heading spellings (lowercase letters/digits only), read-only?]
 */
function zs_product_columns()
{
    return [
        'sku'               => ['SKU', ['sku', 'productcode', 'code'], false],
        'name'              => ['Name', ['name', 'productname', 'title'], false],
        'category'          => ['Category', ['category', 'categoryname'], false],
        'material'          => ['Material', ['material', 'type', 'materialtype', 'metal'], false],
        'karat'             => ['Karat', ['karat', 'purity', 'carat'], false],
        'weight'            => ['Weight', ['weight'], false],
        'stones'            => ['Stones', ['stones', 'stone', 'gemstones'], false],
        'audience'          => ['Audience', ['audience', 'gender'], false],
        'bridal'            => ['Bridal', ['bridal', 'isbridal', 'bridalpiece'], false],
        'price'             => ['Price', ['price', 'regularprice'], false],
        'sale_price'        => ['Sale Price', ['saleprice', 'discountprice', 'offerprice'], false],
        'show_price'        => ['Show Price', ['showprice', 'showpriceonwebsite'], false],
        'status'            => ['Status', ['status', 'active', 'visible'], false],
        'trending'          => ['Trending', ['trending', 'featured', 'isfeatured', 'trendingproducts'], false],
        'hot'               => ['Hot Badge', ['hotbadge', 'hot', 'ishot'], false],
        'short_description' => ['Short Description', ['shortdescription', 'summary'], false],
        'description'       => ['Description', ['description', 'longdescription', 'fulldescription'], false],
        'meta_title'        => ['SEO Title', ['seotitle', 'metatitle'], false],
        'meta_description'  => ['SEO Description', ['seodescription', 'metadescription'], false],
        'main_image'        => ['Main Image', ['mainimage', 'image', 'imagepath'], false],
        'hover_image'       => ['Hover Image', ['hoverimage', 'secondimage'], false],
        'gallery'           => ['Gallery Images', ['galleryimages', 'gallery'], false],
        'slug'              => ['Slug (read-only)', ['slugreadonly', 'slug'], true],
        'url'               => ['Product URL (read-only)', ['producturlreadonly', 'producturl', 'url', 'link'], true],
    ];
}

/** Maps import keys to database columns (fixed list: identifiers never come from the file). */
function zs_product_db_fields()
{
    return [
        'name' => 'name', 'category' => 'category_id', 'material' => 'type_id', 'karat' => 'karat',
        'weight' => 'weight', 'stones' => 'stones', 'audience' => 'audience', 'bridal' => 'is_bridal',
        'price' => 'price', 'sale_price' => 'sale_price', 'show_price' => 'show_price', 'status' => 'status',
        'trending' => 'is_featured', 'hot' => 'is_hot', 'short_description' => 'short_description',
        'description' => 'description', 'meta_title' => 'meta_title', 'meta_description' => 'meta_description',
        'main_image' => 'main_image', 'hover_image' => 'hover_image',
    ];
}

function zs_heading_key($heading)
{
    return preg_replace('/[^a-z0-9]/', '', strtolower(trim((string)$heading)));
}

/* ------------------------------------------------------------------ */
/*  Export                                                              */
/* ------------------------------------------------------------------ */

/**
 * Returns [header, rows] for the export. $filters: status ('all'|'active'|'hidden'), category_id (int).
 * Prices go out as plain numbers so they can be edited and imported back.
 */
function zs_export_products(PDO $pdo, array $filters = [])
{
    $where = [];
    $params = [];
    if (($filters['status'] ?? 'all') === 'active') {
        $where[] = 'p.status = 1';
    } elseif (($filters['status'] ?? 'all') === 'hidden') {
        $where[] = 'p.status = 0';
    }
    if (!empty($filters['category_id'])) {
        $where[] = 'p.category_id = ?';
        $params[] = (int)$filters['category_id'];
    }
    $sql = 'SELECT p.*, c.name AS category_name, t.name AS type_name,
                   (SELECT GROUP_CONCAT(pi.image_path ORDER BY pi.sort_order, pi.id SEPARATOR \' | \')
                      FROM product_images pi WHERE pi.product_id = p.id) AS gallery
              FROM products p
              LEFT JOIN categories c ON c.id = p.category_id
              LEFT JOIN types t ON t.id = p.type_id'
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . ' ORDER BY p.created_at DESC, p.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $columns = zs_product_columns();
    $header = array_map(static function ($c) { return $c[0]; }, array_values($columns));

    $yesNo = static function ($v) { return $v ? 'Yes' : 'No'; };
    $money = static function ($v) {
        if ($v === null || $v === '') return '';
        $s = number_format((float)$v, 2, '.', '');
        return substr($s, -3) === '.00' ? substr($s, 0, -3) : $s;
    };

    $rows = [];
    while ($p = $stmt->fetch()) {
        $rows[] = [
            $p['sku'], $p['name'], $p['category_name'] ?? '', $p['type_name'] ?? '', $p['karat'] ?? '',
            $p['weight'] ?? '', $p['stones'] ?? '', $p['audience'], $yesNo($p['is_bridal']),
            $money($p['price']), $money($p['sale_price']), $yesNo($p['show_price']),
            $p['status'] ? 'Active' : 'Hidden', $yesNo($p['is_featured']), $yesNo($p['is_hot']),
            $p['short_description'] ?? '', $p['description'] ?? '', $p['meta_title'] ?? '', $p['meta_description'] ?? '',
            $p['main_image'] ?? '', $p['hover_image'] ?? '', $p['gallery'] ?? '',
            $p['slug'], absolute_url('product/' . rawurlencode($p['slug'])),
        ];
    }
    return [$header, $rows];
}

/** Column indexes stored as numbers in the Excel export (price, sale price). */
function zs_export_numeric_columns()
{
    $keys = array_keys(zs_product_columns());
    return [array_search('price', $keys, true), array_search('sale_price', $keys, true)];
}

function zs_export_column_widths()
{
    return [14, 34, 18, 12, 8, 14, 24, 10, 8, 12, 12, 11, 9, 10, 10, 40, 50, 30, 40, 32, 32, 40, 30, 45];
}

/* ------------------------------------------------------------------ */
/*  Import: upload checks                                               */
/* ------------------------------------------------------------------ */

/**
 * Validates the uploaded file and returns its format ('csv' or 'xlsx').
 * Throws SpreadsheetException with a message for the admin.
 */
function zs_import_check_upload($file)
{
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        throw new SpreadsheetException('Please choose one file to upload.');
    }
    switch ((int)$file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            throw new SpreadsheetException('Please choose a CSV or Excel file to upload.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new SpreadsheetException('The file is too large (the limit is ' . (ZS_IMPORT_MAX_BYTES / 1024 / 1024) . ' MB).');
        default:
            throw new SpreadsheetException('The upload did not complete. Please try again.');
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new SpreadsheetException('The upload did not complete. Please try again.');
    }
    $size = (int)filesize($file['tmp_name']);
    if ($size <= 0) {
        throw new SpreadsheetException('The file is empty.');
    }
    if ($size > ZS_IMPORT_MAX_BYTES) {
        throw new SpreadsheetException('The file is too large (the limit is ' . (ZS_IMPORT_MAX_BYTES / 1024 / 1024) . ' MB).');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if ($ext === 'xls') {
        throw new SpreadsheetException('Old Excel .xls files are not supported. In Excel choose File > Save As > "Excel Workbook (.xlsx)" or "CSV UTF-8", then upload again.');
    }
    if ($ext !== 'csv' && $ext !== 'xlsx') {
        throw new SpreadsheetException('Only .csv and .xlsx files can be imported.');
    }

    // The extension must match the real content.
    $mime = '';
    if (class_exists('finfo')) {
        $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    }
    $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 4);
    if ($ext === 'xlsx') {
        $okMime = in_array($mime, ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream', ''], true);
        if (!$okMime || $head !== "PK\x03\x04") {
            throw new SpreadsheetException('This file is not a valid Excel .xlsx file.');
        }
    } else {
        $okMime = $mime === '' || strpos($mime, 'text/') === 0
            || in_array($mime, ['application/csv', 'application/vnd.ms-excel', 'application/octet-stream'], true);
        if (!$okMime || $head === "PK\x03\x04") {
            throw new SpreadsheetException('This file is not a valid CSV file.');
        }
    }
    return $ext;
}

/* ------------------------------------------------------------------ */
/*  Import: validation                                                  */
/* ------------------------------------------------------------------ */

/**
 * Reads the uploaded file and validates every row against the database.
 * Returns a plan: ['rows' => [...], 'errors' => [[row, message]], 'notes' => [...], 'counts' => [...], 'file' => name].
 */
function zs_import_prepare(PDO $pdo, $path, $format, $originalName)
{
    $sheet = zs_sheet_read($path, $format, ZS_IMPORT_MAX_ROWS + 1);
    if (!$sheet) {
        throw new SpreadsheetException('The file is empty.');
    }

    // ---- Header row ----
    $headerRowNumber = array_key_first($sheet);
    $header = $sheet[$headerRowNumber];
    unset($sheet[$headerRowNumber]);

    $lookup = [];
    foreach (zs_product_columns() as $key => [$label, $aliases, $readOnly]) {
        foreach ($aliases as $alias) {
            $lookup[$alias] = $key;
        }
        $lookup[zs_heading_key($label)] = $key;
    }

    $map = [];      // column index => key
    $notes = [];
    $ignored = [];
    foreach ($header as $index => $heading) {
        $heading = trim(zs_sheet_unescape_formula((string)$heading));
        if ($heading === '') {
            continue;
        }
        $key = $lookup[zs_heading_key($heading)] ?? null;
        if ($key === null) {
            $ignored[] = $heading;
            continue;
        }
        if (in_array($key, $map, true)) {
            throw new SpreadsheetException('The column "' . $heading . '" appears more than once. Remove the duplicate column and try again.');
        }
        $map[$index] = $key;
    }
    if (!in_array('name', $map, true) && !in_array('sku', $map, true)) {
        throw new SpreadsheetException('The first row must contain column headings, including at least "SKU" or "Name". Download the template to see the expected layout.');
    }
    if ($ignored) {
        $notes[] = 'These columns are not recognised and were ignored: ' . implode(', ', array_slice($ignored, 0, 10)) . (count($ignored) > 10 ? '…' : '') . '.';
    }
    $readOnlyUsed = array_values(array_filter($map, static function ($k) { return in_array($k, ['slug', 'url'], true); }));
    if ($readOnlyUsed) {
        $notes[] = 'The Slug and Product URL columns are for reference only and are not imported (the slug is created from the product name).';
    }
    if (!in_array('sku', $map, true)) {
        $notes[] = 'There is no SKU column, so every row will be added as a new product.';
    }
    if (!$sheet) {
        throw new SpreadsheetException('The file has a heading row but no products.');
    }

    // ---- Reference data ----
    $categories = zs_import_name_index($pdo->query('SELECT id, name, slug FROM categories')->fetchAll());
    $materials  = zs_import_name_index($pdo->query('SELECT id, name, slug FROM types')->fetchAll());

    $existing = [];
    foreach ($pdo->query('SELECT * FROM products')->fetchAll() as $p) {
        $existing[strtoupper(trim($p['sku']))] = $p;
    }
    $galleries = [];
    foreach ($pdo->query('SELECT product_id, image_path FROM product_images ORDER BY sort_order, id')->fetchAll() as $g) {
        $galleries[$g['product_id']][] = $g['image_path'];
    }

    $plan = ['rows' => [], 'errors' => [], 'notes' => $notes, 'file' => (string)$originalName,
             'counts' => ['create' => 0, 'update' => 0, 'unchanged' => 0, 'error' => 0]];
    $seenSkus = [];

    foreach ($sheet as $rowNumber => $cells) {
        $get = static function ($key) use ($map, $cells) {
            $index = array_search($key, $map, true);
            if ($index === false) return null;              // column not in file
            return trim(zs_sheet_unescape_formula((string)($cells[$index] ?? '')));
        };
        $rowErrors = [];
        $data = [];

        // SKU decides create vs update.
        $sku = strtoupper((string)$get('sku'));
        if ($sku !== '' && !preg_match('~^[A-Z0-9][A-Z0-9._/-]{0,59}$~', $sku)) {
            $rowErrors[] = 'SKU "' . $sku . '" is not valid (use letters, numbers and - _ . / only, up to 60 characters).';
        }
        if ($sku !== '' && isset($seenSkus[$sku])) {
            $rowErrors[] = 'SKU ' . $sku . ' is also used on row ' . $seenSkus[$sku] . ' of this file.';
        }
        if ($sku !== '') {
            $seenSkus[$sku] = $rowNumber;
        }
        $current = ($sku !== '' && isset($existing[$sku])) ? $existing[$sku] : null;
        $action = $current ? 'update' : 'create';

        // Name
        $name = $get('name');
        if ($name !== null && $name !== '') {
            if (mb_strlen($name) > 150) $rowErrors[] = 'Name is longer than 150 characters.';
            else $data['name'] = $name;
        } elseif ($action === 'create') {
            $rowErrors[] = 'Name is required for a new product.';
        }

        // Category / material
        foreach (['category' => [$categories, 'Category', 'Categories'], 'material' => [$materials, 'Material', 'Materials']] as $key => [$index, $label, $page]) {
            $value = $get($key);
            if ($value === null || $value === '') continue;
            $id = $index[mb_strtolower($value)] ?? null;
            if ($id === null) $rowErrors[] = $label . ' "' . $value . '" does not exist. Add it under ' . $page . ' first, or fix the spelling.';
            else $data[$key] = $id;
        }

        // Karat
        $karat = $get('karat');
        if ($karat !== null && $karat !== '') {
            $k = strtoupper(preg_replace('/\s+/', '', $karat));
            if (preg_match('/^(24|22|21)(K|KT|KARAT|CARAT)?$/', $k, $m)) $data['karat'] = $m[1] . 'K';
            else $rowErrors[] = 'Karat "' . $karat . '" is not valid (use 24K, 22K or 21K, or leave it empty).';
        }

        // Short text fields with length limits
        foreach (['weight' => [60, 'Weight'], 'stones' => [255, 'Stones'], 'meta_title' => [70, 'SEO Title'], 'meta_description' => [170, 'SEO Description']] as $key => [$max, $label]) {
            $value = $get($key);
            if ($value === null || $value === '') continue;
            if (mb_strlen($value) > $max) $rowErrors[] = $label . ' is longer than ' . $max . ' characters.';
            else $data[$key] = $value;
        }
        foreach (['short_description', 'description'] as $key) {
            $value = $get($key);
            if ($value !== null && $value !== '') $data[$key] = $value;
        }

        // Audience
        $audience = $get('audience');
        if ($audience !== null && $audience !== '') {
            $a = strtolower($audience);
            $aliases = ['women' => 'women', 'woman' => 'women', 'female' => 'women', 'ladies' => 'women',
                        'men' => 'men', 'man' => 'men', 'male' => 'men', 'gents' => 'men', 'unisex' => 'unisex', 'both' => 'unisex'];
            if (isset($aliases[$a])) $data['audience'] = $aliases[$a];
            else $rowErrors[] = 'Audience "' . $audience . '" is not valid (use Women, Men or Unisex).';
        }

        // Yes/No fields
        foreach (['bridal' => 'Bridal', 'show_price' => 'Show Price', 'status' => 'Status', 'trending' => 'Trending', 'hot' => 'Hot Badge'] as $key => $label) {
            $value = $get($key);
            if ($value === null || $value === '') continue;
            $bool = zs_import_bool($value);
            if ($bool === null) $rowErrors[] = $label . ' "' . $value . '" is not valid (use ' . ($key === 'status' ? 'Active or Hidden' : 'Yes or No') . ').';
            else $data[$key] = $bool;
        }

        // Prices
        foreach (['price' => 'Price', 'sale_price' => 'Sale Price'] as $key => $label) {
            $value = $get($key);
            if ($value === null || $value === '') continue;
            $amount = zs_import_money($value);
            if ($amount === null) $rowErrors[] = $label . ' "' . $value . '" is not a valid amount.';
            else $data[$key] = $amount;
        }
        $finalPrice = array_key_exists('price', $data) ? $data['price'] : ($current['price'] ?? null);
        $finalSale  = array_key_exists('sale_price', $data) ? $data['sale_price'] : ($current['sale_price'] ?? null);
        if ($finalSale !== null && $finalPrice !== null && (float)$finalSale >= (float)$finalPrice) {
            $rowErrors[] = 'Sale Price must be lower than Price.';
        }
        if ($finalSale !== null && $finalPrice === null) {
            $rowErrors[] = 'Sale Price needs a Price as well.';
        }
        // A new product without a price is shown as "Price on request" unless the file says otherwise.
        if ($action === 'create' && !array_key_exists('show_price', $data)) {
            $data['show_price'] = $finalPrice === null ? 0 : 1;
        }
        $finalShow = array_key_exists('show_price', $data) ? $data['show_price'] : (int)($current['show_price'] ?? 0);
        if ($finalShow && $finalPrice === null) {
            $rowErrors[] = 'Show Price is Yes, but there is no Price. Add a price or set Show Price to No.';
        }

        // Images
        foreach (['main_image' => 'Main Image', 'hover_image' => 'Hover Image'] as $key => $label) {
            $value = $get($key);
            if ($value === null || $value === '') continue;
            $checked = zs_import_image_path($value, $error);
            if ($checked === null) $rowErrors[] = $label . ': ' . $error;
            else $data[$key] = $checked;
        }
        $gallery = null;
        $galleryCell = $get('gallery');
        if ($galleryCell !== null && $galleryCell !== '') {
            $gallery = [];
            foreach (preg_split('/\s*[|\n]\s*/', $galleryCell) as $part) {
                if ($part === '') continue;
                $checked = zs_import_image_path($part, $error);
                if ($checked === null) $rowErrors[] = 'Gallery Images: ' . $error;
                else $gallery[] = $checked;
            }
            if (count($gallery) > 20) $rowErrors[] = 'Gallery Images: at most 20 images per product.';
        }

        if ($rowErrors) {
            foreach ($rowErrors as $message) {
                $plan['errors'][] = [$rowNumber, $message];
            }
            $plan['counts']['error']++;
            continue;
        }

        // Nothing would change? Then skip the row quietly.
        if ($action === 'update') {
            $changed = false;
            foreach ($data as $key => $value) {
                $column = zs_product_db_fields()[$key];
                if ((string)$current[$column] !== (string)$value
                    && !(in_array($key, ['price', 'sale_price'], true) && $current[$column] !== null && (float)$current[$column] === (float)$value)) {
                    $changed = true;
                    break;
                }
            }
            if ($gallery !== null && $gallery !== ($galleries[$current['id']] ?? [])) {
                $changed = true;
            }
            if (!$changed) {
                $plan['counts']['unchanged']++;
                continue;
            }
        }

        $plan['rows'][] = [
            'row'     => $rowNumber,
            'action'  => $action,
            'sku'     => $sku,
            'label'   => $data['name'] ?? ($current['name'] ?? ''),
            'data'    => $data,
            'gallery' => $gallery,
        ];
        $plan['counts'][$action]++;
    }

    return $plan;
}

/** name and slug (lowercased) => id */
function zs_import_name_index(array $rows)
{
    $index = [];
    foreach ($rows as $r) {
        $index[mb_strtolower(trim($r['name']))] = (int)$r['id'];
        $index[mb_strtolower(trim($r['slug']))] = (int)$r['id'];
    }
    return $index;
}

/** "Yes"/"No", "True"/"False", "1"/"0", "Active"/"Hidden"... => 1/0, or null if unclear. */
function zs_import_bool($value)
{
    $v = strtolower(trim($value));
    if (in_array($v, ['yes', 'y', 'true', '1', 'on', 'active', 'visible', 'show', 'shown'], true)) return 1;
    if (in_array($v, ['no', 'n', 'false', '0', 'off', 'hidden', 'inactive', 'hide', 'draft'], true)) return 0;
    return null;
}

/** "Rs. 150,000" => "150000.00"; null if not a valid, non-negative amount that fits the column. */
function zs_import_money($value)
{
    $v = preg_replace('/^(rs\.?|pkr)\s*/i', '', trim($value));
    $v = str_replace([',', ' '], '', $v);
    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $v)) {
        return null;
    }
    return number_format((float)$v, 2, '.', '');
}

/**
 * Accepts only images that already exist on this server inside uploads/products/ or media/.
 * Returns the cleaned relative path, or null with $error set.
 */
function zs_import_image_path($value, &$error)
{
    $error = '';
    $path = str_replace('\\', '/', trim($value));
    if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $path) || strpos($path, '//') === 0) {
        $error = '"' . $value . '" is a link. Images must already be uploaded to this website (for example uploads/products/photo.jpg).';
        return null;
    }
    $path = ltrim($path, '/');
    if (strpos($path, '..') !== false
        || !preg_match('~^(uploads/products|media)/[A-Za-z0-9 _./-]+\.(jpe?g|png|webp|gif)$~i', $path)) {
        $error = '"' . $value . '" is not an allowed image path (it must be inside uploads/products/ or media/ and end in .jpg, .png, .webp or .gif).';
        return null;
    }
    $root = realpath(__DIR__ . '/../..');
    $full = realpath($root . '/' . $path);
    $allowed = [realpath($root . '/uploads/products'), realpath($root . '/media')];
    $inside = false;
    foreach ($allowed as $dir) {
        if ($dir && $full && strpos($full, $dir . DIRECTORY_SEPARATOR) === 0) {
            $inside = true;
        }
    }
    if (!$inside || !is_file($full)) {
        $error = 'Image "' . $value . '" was not found on the server. Upload it first, then use its path.';
        return null;
    }
    return $path;
}

/* ------------------------------------------------------------------ */
/*  Import: saving                                                      */
/* ------------------------------------------------------------------ */

/**
 * Writes the plan in one transaction. Returns ['created' => n, 'updated' => n].
 * Rows are matched by SKU again at save time, in case something changed after the preview.
 */
function zs_import_apply(PDO $pdo, array $plan)
{
    $fields = zs_product_db_fields();
    $result = ['created' => 0, 'updated' => 0];

    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare('SELECT id, name, slug FROM products WHERE sku = ? FOR UPDATE');
        foreach ($plan['rows'] as $row) {
            $data = $row['data'];
            $current = null;
            if ($row['sku'] !== '') {
                $find->execute([$row['sku']]);
                $current = $find->fetch() ?: null;
            }

            if ($current) {
                $set = [];
                $params = [];
                foreach ($data as $key => $value) {
                    $set[] = $fields[$key] . ' = ?';
                    $params[] = $value;
                }
                if (isset($data['name']) && $data['name'] !== $current['name']) {
                    $set[] = 'slug = ?';
                    $params[] = zs_import_unique_slug($pdo, $data['name'], (int)$current['id']);
                }
                if ($set) {
                    $params[] = (int)$current['id'];
                    $pdo->prepare('UPDATE products SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($params);
                }
                $productId = (int)$current['id'];
                $result['updated']++;
            } else {
                if (!isset($data['name'])) {
                    throw new SpreadsheetException('Row ' . $row['row'] . ': this SKU no longer exists, and the row has no Name to create it. Upload the file again.');
                }
                $columns = ['name', 'slug', 'sku'];
                $params = [$data['name'], zs_import_unique_slug($pdo, $data['name'], 0), $row['sku'] !== '' ? $row['sku'] : zs_import_unique_sku($pdo)];
                foreach ($data as $key => $value) {
                    if ($key === 'name') continue;
                    $columns[] = $fields[$key];
                    $params[] = $value;
                }
                $pdo->prepare('INSERT INTO products (' . implode(', ', $columns) . ') VALUES (' . rtrim(str_repeat('?, ', count($columns)), ', ') . ')')
                    ->execute($params);
                $productId = (int)$pdo->lastInsertId();
                $result['created']++;
            }

            if ($row['gallery'] !== null) {
                // Replace the gallery list. Image files stay on disk; they may be used elsewhere.
                $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$productId]);
                $insert = $pdo->prepare('INSERT INTO product_images (product_id, image_path, sort_order) VALUES (?, ?, ?)');
                foreach ($row['gallery'] as $i => $path) {
                    $insert->execute([$productId, $path, $i]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $result;
}

function zs_import_unique_slug(PDO $pdo, $name, $excludeId)
{
    $base = mb_substr(slugify($name), 0, 170);
    $slug = $base;
    $check = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ?');
    for ($i = 2; ; $i++) {
        $check->execute([$slug, $excludeId]);
        if (!$check->fetch()) return $slug;
        $slug = $base . '-' . $i;
    }
}

function zs_import_unique_sku(PDO $pdo)
{
    $check = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
    do {
        $sku = 'ZS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $check->execute([$sku]);
    } while ($check->fetch());
    return $sku;
}

/* ------------------------------------------------------------------ */
/*  Import: keeping the preview between the two steps                   */
/* ------------------------------------------------------------------ */
// The validated plan is stored in PHP's temp folder (outside the website),
// under a random token that is also kept in the admin's session.

function zs_import_plan_file($token)
{
    return rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'zs_import_' . hash('sha256', $token) . '.json';
}

function zs_import_store_plan(array $plan)
{
    // Remove abandoned previews.
    foreach (glob(rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'zs_import_*.json') ?: [] as $old) {
        if (filemtime($old) < time() - ZS_IMPORT_PLAN_TTL) @unlink($old);
    }
    zs_import_discard_plan();

    $token = bin2hex(random_bytes(32));
    $file = zs_import_plan_file($token);
    if (file_put_contents($file, json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX) === false) {
        throw new SpreadsheetException('The preview could not be saved on the server.');
    }
    @chmod($file, 0600);
    $_SESSION['product_import'] = [
        'token'   => $token,
        'created' => time(),
        'admin'   => (int)($_SESSION['admin_id'] ?? 0),
        'counts'  => $plan['counts'],
    ];
    return $token;
}

/** Returns the stored plan if $token matches this admin's latest preview and hasn't expired. */
function zs_import_load_plan($token)
{
    $meta = $_SESSION['product_import'] ?? null;
    if (!$meta || !is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)
        || !hash_equals($meta['token'], $token)
        || (int)$meta['admin'] !== (int)($_SESSION['admin_id'] ?? 0)
        || $meta['created'] < time() - ZS_IMPORT_PLAN_TTL) {
        return null;
    }
    $file = zs_import_plan_file($token);
    if (!is_file($file)) {
        return null;
    }
    $plan = json_decode((string)file_get_contents($file), true);
    return is_array($plan) && isset($plan['rows'], $plan['counts']) ? $plan : null;
}

function zs_import_discard_plan()
{
    if (!empty($_SESSION['product_import']['token'])) {
        @unlink(zs_import_plan_file($_SESSION['product_import']['token']));
    }
    unset($_SESSION['product_import']);
}
