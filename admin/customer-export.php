<?php
/**
 * Admin: export customer data (reviews, testimonials, contact messages,
 * newsletter subscribers) as one Excel workbook or as CSV files.
 *
 * The download is a POST protected by the CSRF token, so another website
 * can't trigger exports of personal data. Every export is written to the
 * server log (which admin, which data sets, how many rows).
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/customer-export.php';

$datasets = zs_customer_datasets();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $chosen = $_POST['datasets'] ?? [];
    $chosen = is_array($chosen) ? array_values(array_intersect(array_keys($datasets), $chosen)) : [];
    $format = ($_POST['format'] ?? '') === 'csv' ? 'csv' : 'xlsx';
    $filters = [
        'from'          => zs_customer_valid_date($_POST['from'] ?? ''),
        'to'            => zs_customer_valid_date($_POST['to'] ?? ''),
        'review_status' => in_array($_POST['review_status'] ?? 'all', ['all', 'pending', 'approved', 'rejected'], true) ? $_POST['review_status'] : 'all',
    ];

    $error = '';
    if (!$chosen) {
        $error = 'Choose at least one type of data to export.';
    } elseif ((($_POST['from'] ?? '') !== '' && $filters['from'] === '') || (($_POST['to'] ?? '') !== '' && $filters['to'] === '')) {
        $error = 'Please enter valid dates.';
    } elseif ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
        $error = 'The "From" date must be on or before the "To" date.';
    }
    if ($error !== '') {
        set_flash($error, 'error');
        header('Location: customer-export');
        exit;
    }

    try {
        $stamp = date('Y-m-d-His');
        $parts = [];
        $counts = [];
        foreach ($chosen as $key) {
            $data = zs_customer_dataset($pdo, $key, $filters);
            $parts[$key] = $data;
            $counts[] = $key . '=' . count($data['rows']);
        }

        error_log(sprintf('[ZevarSazi admin] customer data export by admin #%d: %s (%s%s%s)',
            (int)($_SESSION['admin_id'] ?? 0), implode(', ', $counts), $format,
            $filters['from'] ? ', from ' . $filters['from'] : '', $filters['to'] ? ', to ' . $filters['to'] : ''));

        $baseName = count($chosen) === 1 ? 'zevarsazi-' . $chosen[0] : 'zevarsazi-customer-data';
        if ($format === 'xlsx') {
            $sheets = [];
            foreach ($parts as $key => $data) {
                $sheets[] = ['name' => $datasets[$key][1]] + $data;
            }
            zs_xlsx_workbook_output($sheets, $baseName . '-' . $stamp . '.xlsx');
        } elseif (count($parts) === 1) {
            $data = reset($parts);
            zs_csv_output($data['header'], $data['rows'], $baseName . '-' . $stamp . '.csv');
        } else {
            $files = [];
            foreach ($parts as $key => $data) {
                $files['zevarsazi-' . $key . '-' . $stamp . '.csv'] = $data;
            }
            zs_csv_zip_output($files, $baseName . '-' . $stamp . '.zip');
        }
    } catch (SpreadsheetException $e) {
        set_flash($e->getMessage(), 'error');
        header('Location: customer-export');
    } catch (Throwable $e) {
        error_log('[ZevarSazi admin] customer data export failed: ' . $e->getMessage());
        set_flash('The export could not be created. Please try again.', 'error');
        header('Location: customer-export');
    }
    exit;
}

// A link from the Reviews / Testimonials / Messages / Subscribers page preselects that data set.
$only = $_GET['only'] ?? '';
$preselected = isset($datasets[$only]) ? [$only] : array_keys($datasets);
$counts = zs_customer_dataset_counts($pdo);

$admin_page_title = 'Export Customer Data';
$admin_active = 'customer-export';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-header">
		<div>
			<h2 class="card-title">Export Customer Data</h2>
			<div class="text-muted fs-13 mt-1">Download reviews, testimonials, contact messages and subscribers as Excel or CSV.</div>
		</div>
	</div>
	<div class="card-body border-top">
		<form method="post" class="row g-4" action="customer-export">
			<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">

			<fieldset class="col-12">
				<legend class="form-label fs-6 mb-2">What to export</legend>
				<div class="row g-2">
					<?php foreach ($datasets as $key => [$label, $sheet, $desc]): ?>
						<div class="col-md-6">
							<label class="border rounded p-3 d-flex gap-2 h-100 mb-0" for="ds-<?php echo e($key); ?>" style="cursor:pointer">
								<input class="form-check-input mt-1 flex-shrink-0" type="checkbox" name="datasets[]" value="<?php echo e($key); ?>" id="ds-<?php echo e($key); ?>"
									<?php echo in_array($key, $preselected, true) ? 'checked' : ''; ?>>
								<span>
									<span class="fw-medium d-block"><?php echo e($label); ?> <span class="badge badge-soft-secondary ms-1"><?php echo (int)$counts[$key]; ?></span></span>
									<span class="text-muted small"><?php echo e($desc); ?></span>
								</span>
							</label>
						</div>
					<?php endforeach; ?>
				</div>
			</fieldset>

			<div class="col-sm-6 col-md-3">
				<label class="form-label" for="ex-from">From date</label>
				<input type="date" id="ex-from" name="from" class="form-control" max="<?php echo date('Y-m-d'); ?>">
			</div>
			<div class="col-sm-6 col-md-3">
				<label class="form-label" for="ex-to">To date</label>
				<input type="date" id="ex-to" name="to" class="form-control" max="<?php echo date('Y-m-d'); ?>">
			</div>
			<div class="col-sm-6 col-md-3">
				<label class="form-label" for="ex-review-status">Reviews to include</label>
				<select id="ex-review-status" name="review_status" class="form-select">
					<option value="all">All reviews</option>
					<option value="approved">Approved only</option>
					<option value="pending">Pending only</option>
					<option value="rejected">Rejected only</option>
				</select>
			</div>
			<div class="col-sm-6 col-md-3">
				<span class="form-label d-block">File type</span>
				<div class="d-flex gap-3 pt-2">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="format" id="ex-xlsx" value="xlsx" checked>
						<label class="form-check-label" for="ex-xlsx">Excel (.xlsx)</label>
					</div>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="format" id="ex-csv" value="csv">
						<label class="form-check-label" for="ex-csv">CSV</label>
					</div>
				</div>
			</div>

			<div class="col-12">
				<div class="form-text mb-3">
					Leave the dates empty to export everything. Excel gives one file with a sheet for each type of data.
					CSV gives one file, or a .zip of CSV files when you choose more than one type.
				</div>
				<button type="submit" class="btn btn-primary"><i class="ri-download-2-line align-bottom me-1"></i>Download</button>
			</div>
		</form>
	</div>
	<div class="card-body border-top">
		<div class="d-flex gap-2 text-muted small">
			<i class="ri-shield-user-line fs-5 lh-1"></i>
			<div>These files contain customers' names, email addresses and messages. Store them safely, share them only with people who need them, and delete copies you no longer need.</div>
		</div>
	</div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
