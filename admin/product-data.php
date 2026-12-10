<?php
/**
 * Admin: bulk export and import of products (CSV / Excel .xlsx).
 * Export is a read-only download. Import is upload -> preview -> confirm;
 * nothing is written until the admin confirms the preview.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/product-transfer.php';

$adminId = (int)($_SESSION['admin_id'] ?? 0);

/* ---------------- Downloads (GET, read-only) ---------------- */

$exportFormat   = $_GET['export'] ?? '';
$templateFormat = $_GET['template'] ?? '';
if (in_array($exportFormat, ['csv', 'xlsx'], true) || in_array($templateFormat, ['csv', 'xlsx'], true)) {
    try {
        if ($exportFormat !== '') {
            $status = in_array($_GET['status'] ?? 'all', ['all', 'active', 'hidden'], true) ? ($_GET['status'] ?? 'all') : 'all';
            [$header, $rows] = zs_export_products($pdo, ['status' => $status, 'category_id' => (int)($_GET['category'] ?? 0)]);
            $format = $exportFormat;
            $filename = 'zevarsazi-products-' . date('Y-m-d-His') . '.' . $format;
            error_log(sprintf('[ZevarSazi admin] product export by admin #%d: %d rows (%s)', $adminId, count($rows), $format));
        } else {
            $header = array_map(static function ($c) { return $c[0]; }, array_values(zs_product_columns()));
            $header = array_values(array_filter($header, static function ($h) { return strpos($h, 'read-only') === false; }));
            $rows = [];
            $format = $templateFormat;
            $filename = 'zevarsazi-product-import-template.' . $format;
        }
        if ($format === 'csv') {
            zs_csv_output($header, $rows, $filename);
        } else {
            zs_xlsx_output($header, $rows, $filename, 'Products',
                $exportFormat !== '' ? zs_export_numeric_columns() : [],
                array_slice(zs_export_column_widths(), 0, count($header)));
        }
    } catch (SpreadsheetException $e) {
        set_flash($e->getMessage(), 'error');
        header('Location: product-data');
    }
    exit;
}

/* ---------------- Import (POST) ---------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A file larger than post_max_size arrives as an empty POST; explain it instead of failing the CSRF check.
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        set_flash('The file is too large (the limit is ' . (ZS_IMPORT_MAX_BYTES / 1024 / 1024) . ' MB).', 'error');
        header('Location: product-data?tab=import');
        exit;
    }
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'preview') {
        try {
            $format = zs_import_check_upload($_FILES['import_file'] ?? null);
            $plan = zs_import_prepare($pdo, $_FILES['import_file']['tmp_name'], $format, basename((string)$_FILES['import_file']['name']));
            zs_import_store_plan($plan);
        } catch (SpreadsheetException $e) {
            zs_import_discard_plan();
            set_flash($e->getMessage(), 'error');
        } catch (Throwable $e) {
            zs_import_discard_plan();
            error_log('[ZevarSazi admin] product import preview failed: ' . $e->getMessage());
            set_flash('The file could not be read. Check that it is a valid CSV or Excel file and try again.', 'error');
        }
        header('Location: product-data?tab=import');
        exit;
    }

    if ($action === 'confirm') {
        $plan = zs_import_load_plan($_POST['import_token'] ?? '');
        if (!$plan) {
            zs_import_discard_plan();
            set_flash('This preview has expired or was replaced. Please upload the file again.', 'error');
            header('Location: product-data?tab=import');
            exit;
        }
        try {
            $result = zs_import_apply($pdo, $plan);
            zs_import_discard_plan();
            error_log(sprintf('[ZevarSazi admin] product import by admin #%d from "%s": %d created, %d updated, %d skipped with errors',
                $adminId, $plan['file'], $result['created'], $result['updated'], $plan['counts']['error']));
            $message = 'Import complete: ' . $result['created'] . ' product' . ($result['created'] === 1 ? '' : 's') . ' added, '
                . $result['updated'] . ' updated.';
            if ($plan['counts']['error']) {
                $message .= ' ' . $plan['counts']['error'] . ' row' . ($plan['counts']['error'] === 1 ? ' was' : 's were') . ' skipped because of errors.';
            }
            set_flash($message);
            header('Location: products');
        } catch (SpreadsheetException $e) {
            set_flash($e->getMessage() . ' Nothing was changed.', 'error');
            header('Location: product-data?tab=import');
        } catch (Throwable $e) {
            error_log('[ZevarSazi admin] product import failed and was rolled back: ' . $e->getMessage());
            set_flash('The import failed, so nothing was changed. The products may have been edited since the preview; please upload the file again.', 'error');
            header('Location: product-data?tab=import');
        }
        exit;
    }

    if ($action === 'cancel') {
        zs_import_discard_plan();
        set_flash('Import cancelled. Nothing was changed.');
        header('Location: product-data?tab=import');
        exit;
    }

    header('Location: product-data');
    exit;
}

/* ---------------- Page ---------------- */

$tab = ($_GET['tab'] ?? '') === 'import' ? 'import' : 'export';
$preview = null;
$previewToken = $_SESSION['product_import']['token'] ?? '';
if ($previewToken !== '') {
    $preview = zs_import_load_plan($previewToken);
    if (!$preview) {
        zs_import_discard_plan();
        $previewToken = '';
    } else {
        $tab = 'import';
    }
}

$categories = get_categories();
$productCount = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$maxMb = ZS_IMPORT_MAX_BYTES / 1024 / 1024;

$admin_page_title = 'Import / Export Products';
$admin_active = 'products';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-header card-header-nav">
		<ul class="nav nav-tabs nav-tabs-custom">
			<li class="nav-item"><a class="nav-link" href="products">View All<span class="d-none d-sm-inline"> Products</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'export' ? ' active' : ''; ?>" href="product-data"<?php echo $tab === 'export' ? ' aria-current="page"' : ''; ?>><i class="ri-download-2-line align-bottom"></i> Export</a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'import' ? ' active' : ''; ?>" href="product-data?tab=import"<?php echo $tab === 'import' ? ' aria-current="page"' : ''; ?>><i class="ri-upload-2-line align-bottom"></i> Import</a></li>
		</ul>
	</div>

<?php if ($tab === 'export'): ?>
	<div class="card-body border-top">
		<p class="text-muted mb-3">Download your products as a spreadsheet, for a backup or to edit many products at once and import them back. There are <?php echo $productCount; ?> product<?php echo $productCount === 1 ? '' : 's'; ?> in the catalogue.</p>
		<form method="get" class="row g-3" action="product-data">
			<div class="col-md-4">
				<label class="form-label" for="ex-status">Products</label>
				<select id="ex-status" name="status" class="form-select">
					<option value="all">All products</option>
					<option value="active">Active only (visible on the website)</option>
					<option value="hidden">Hidden only</option>
				</select>
			</div>
			<div class="col-md-4">
				<label class="form-label" for="ex-category">Category</label>
				<select id="ex-category" name="category" class="form-select">
					<option value="0">All categories</option>
					<?php foreach ($categories as $c): ?>
						<option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['name']); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="col-md-4">
				<span class="form-label d-block">File type</span>
				<div class="d-flex gap-3 pt-2">
					<div class="form-check">
						<input class="form-check-input" type="radio" name="export" id="ex-xlsx" value="xlsx" checked>
						<label class="form-check-label" for="ex-xlsx">Excel (.xlsx)</label>
					</div>
					<div class="form-check">
						<input class="form-check-input" type="radio" name="export" id="ex-csv" value="csv">
						<label class="form-check-label" for="ex-csv">CSV</label>
					</div>
				</div>
			</div>
			<div class="col-12">
				<button type="submit" class="btn btn-primary"><i class="ri-download-2-line align-bottom me-1"></i>Download Products</button>
			</div>
		</form>
	</div>

<?php else: ?>

	<?php if ($preview): ?>
		<?php $c = $preview['counts']; $toSave = $c['create'] + $c['update']; ?>
		<div class="card-body border-top">
			<h5 class="mb-1">Check before importing</h5>
			<p class="text-muted mb-3">File: <strong><?php echo e($preview['file']); ?></strong>. Nothing has been changed yet.</p>

			<div class="row g-3 mb-3">
				<div class="col-6 col-md-3"><div class="border rounded p-3 h-100"><div class="text-muted small">New products</div><div class="fs-4 fw-semibold text-success"><?php echo (int)$c['create']; ?></div></div></div>
				<div class="col-6 col-md-3"><div class="border rounded p-3 h-100"><div class="text-muted small">Products to update</div><div class="fs-4 fw-semibold text-primary"><?php echo (int)$c['update']; ?></div></div></div>
				<div class="col-6 col-md-3"><div class="border rounded p-3 h-100"><div class="text-muted small">Unchanged (skipped)</div><div class="fs-4 fw-semibold"><?php echo (int)$c['unchanged']; ?></div></div></div>
				<div class="col-6 col-md-3"><div class="border rounded p-3 h-100"><div class="text-muted small">Rows with errors</div><div class="fs-4 fw-semibold <?php echo $c['error'] ? 'text-danger' : ''; ?>"><?php echo (int)$c['error']; ?></div></div></div>
			</div>

			<?php foreach ($preview['notes'] as $note): ?>
				<div class="alert alert-info d-flex align-items-start gap-2 py-2" role="status"><i class="ri-information-line fs-5 lh-1"></i><div><?php echo e($note); ?></div></div>
			<?php endforeach; ?>

			<?php if ($preview['errors']): ?>
				<h6 class="mt-3">Problems found</h6>
				<p class="text-muted small mb-2">These rows will be skipped. Fix them in your file and upload it again, or import the other rows now.</p>
				<div class="table-responsive mb-3" style="max-height: 320px;">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th style="width: 80px;">Row</th><th>Problem</th></tr></thead>
						<tbody>
							<?php foreach (array_slice($preview['errors'], 0, 300) as [$rowNo, $message]): ?>
								<tr><td><?php echo (int)$rowNo; ?></td><td><?php echo e($message); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if (count($preview['errors']) > 300): ?><p class="small text-muted">Showing the first 300 problems.</p><?php endif; ?>
			<?php endif; ?>

			<?php if ($preview['rows']): ?>
				<h6 class="mt-3">Changes to be saved</h6>
				<div class="table-responsive mb-3" style="max-height: 360px;">
					<table class="table table-sm align-middle mb-0">
						<thead><tr><th style="width: 80px;">Row</th><th>Action</th><th>SKU</th><th>Product</th><th>Fields</th></tr></thead>
						<tbody>
							<?php
							$labels = zs_product_columns();
							foreach (array_slice($preview['rows'], 0, 300) as $r):
								$fieldNames = array_map(static function ($k) use ($labels) { return $labels[$k][0]; }, array_keys($r['data']));
								if ($r['gallery'] !== null) $fieldNames[] = $labels['gallery'][0];
							?>
								<tr>
									<td><?php echo (int)$r['row']; ?></td>
									<td><?php echo $r['action'] === 'create' ? '<span class="badge badge-soft-success">New</span>' : '<span class="badge badge-soft-primary">Update</span>'; ?></td>
									<td class="text-muted"><?php echo $r['sku'] !== '' ? e($r['sku']) : '<em>generated</em>'; ?></td>
									<td><?php echo e($r['label']); ?></td>
									<td class="small text-muted"><?php echo e(implode(', ', $fieldNames)); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<?php if (count($preview['rows']) > 300): ?><p class="small text-muted">Showing the first 300 of <?php echo count($preview['rows']); ?> rows.</p><?php endif; ?>
			<?php endif; ?>

			<div class="d-flex flex-wrap gap-2">
				<?php if ($toSave > 0): ?>
					<form method="post" data-confirm="Save <?php echo $toSave; ?> product<?php echo $toSave === 1 ? '' : 's'; ?> to the catalogue?">
						<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
						<input type="hidden" name="action" value="confirm">
						<input type="hidden" name="import_token" value="<?php echo e($previewToken); ?>">
						<button type="submit" class="btn btn-primary"><i class="ri-check-line align-bottom me-1"></i>Import <?php echo $toSave; ?> product<?php echo $toSave === 1 ? '' : 's'; ?><?php echo $c['error'] ? ' and skip ' . (int)$c['error'] . ' with errors' : ''; ?></button>
					</form>
				<?php else: ?>
					<div class="alert alert-warning mb-0 py-2">There is nothing to import from this file.</div>
				<?php endif; ?>
				<form method="post">
					<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
					<input type="hidden" name="action" value="cancel">
					<button type="submit" class="btn btn-light"><?php echo $toSave > 0 ? 'Cancel' : 'Upload another file'; ?></button>
				</form>
			</div>
		</div>

	<?php else: ?>
		<div class="card-body border-top">
			<form method="post" enctype="multipart/form-data" class="row g-3">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="preview">
				<input type="hidden" name="MAX_FILE_SIZE" value="<?php echo ZS_IMPORT_MAX_BYTES; ?>">
				<div class="col-md-8">
					<label class="form-label" for="import-file">Spreadsheet file <span class="text-danger">*</span></label>
					<input type="file" id="import-file" name="import_file" class="form-control" required
						accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
					<div class="form-text">Excel (.xlsx) or CSV, up to <?php echo $maxMb; ?> MB and <?php echo ZS_IMPORT_MAX_ROWS; ?> products. You will see a preview before anything is saved.</div>
				</div>
				<div class="col-12 d-flex flex-wrap gap-2">
					<button type="submit" class="btn btn-primary"><i class="ri-upload-2-line align-bottom me-1"></i>Upload and Preview</button>
					<a class="btn btn-soft-secondary" href="product-data?template=xlsx"><i class="ri-file-excel-2-line align-bottom me-1"></i>Excel template</a>
					<a class="btn btn-soft-secondary" href="product-data?template=csv"><i class="ri-file-text-line align-bottom me-1"></i>CSV template</a>
				</div>
			</form>
		</div>

		<div class="card-body border-top">
			<h6>How importing works</h6>
			<ul class="text-muted mb-3">
				<li>The first row must hold the column headings. The easiest start is an export or one of the templates above.</li>
				<li><strong>SKU</strong> links a row to an existing product, which is then updated. A row with a new SKU, or no SKU, adds a new product (an empty SKU gets one automatically).</li>
				<li>When updating, an <strong>empty cell keeps the current value</strong>. Columns you leave out are not changed.</li>
				<li><strong>Category</strong> and <strong>Material</strong> must match an existing name exactly as it appears in the admin (capital letters don't matter).</li>
				<li>Images must already be uploaded to the website. Use the path shown in an export, e.g. <code>uploads/products/p_123.jpg</code>. Separate several gallery images with <code>|</code>. Listing gallery images replaces the product's current gallery.</li>
				<li>Products are never deleted by an import.</li>
			</ul>
			<h6>Columns</h6>
			<div class="table-responsive">
				<table class="table table-sm mb-0">
					<thead><tr><th>Column</th><th>What to enter</th></tr></thead>
					<tbody>
						<tr><td>SKU</td><td>Product code, e.g. ZS-7F3K9A. Letters, numbers and - _ . / only.</td></tr>
						<tr><td>Name</td><td>Required for new products. Up to 150 characters.</td></tr>
						<tr><td>Category, Material</td><td>An existing category / material name, e.g. Earrings, Gold.</td></tr>
						<tr><td>Karat</td><td>24K, 22K or 21K. Leave empty for silver or non-gold pieces.</td></tr>
						<tr><td>Weight, Stones</td><td>Free text, e.g. "About 12 grams", "Natural certified diamonds".</td></tr>
						<tr><td>Audience</td><td>Women, Men or Unisex.</td></tr>
						<tr><td>Price, Sale Price</td><td>Numbers in rupees, e.g. 150000. Commas and "Rs." are fine. Sale price must be lower than the price.</td></tr>
						<tr><td>Bridal, Show Price, Trending, Hot Badge</td><td>Yes or No.</td></tr>
						<tr><td>Status</td><td>Active (shown on the website) or Hidden.</td></tr>
						<tr><td>Short Description, Description</td><td>Plain text. Line breaks are kept.</td></tr>
						<tr><td>SEO Title, SEO Description</td><td>Up to 70 and 170 characters.</td></tr>
						<tr><td>Main Image, Hover Image, Gallery Images</td><td>Paths of images already on the website.</td></tr>
					</tbody>
				</table>
			</div>
		</div>
	<?php endif; ?>
<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
