<?php
require_once __DIR__ . '/includes/auth.php';

function handle_testimonial_image_upload($fieldName) {
    $uploadDir = __DIR__ . '/../uploads/testimonials/';
    return handle_secure_image_upload($_FILES[$fieldName] ?? null, $uploadDir, 'uploads/testimonials/', 't_');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id      = (int)($_POST['id'] ?? 0);
        $name    = trim($_POST['customer_name'] ?? '');
        $title   = trim($_POST['title'] ?? '');
        $comment = trim($_POST['comment'] ?? '');
        $rating  = max(1, min(5, (int)($_POST['rating'] ?? 5)));
        $status  = isset($_POST['status']) ? 1 : 0;

        if ($comment === '') $errors[] = 'Testimonial text is required.';

        $imageResult = handle_testimonial_image_upload('customer_image');
        if ($imageResult && isset($imageResult['error'])) $errors[] = $imageResult['error'];
        if (!empty($errors)) delete_upload($imageResult['path'] ?? null);

        if (empty($errors)) {
            if ($action === 'create') {
                $imagePath = $imageResult['path'] ?? null;
                $pdo->prepare('INSERT INTO testimonials (customer_name, customer_image, rating, title, comment, status) VALUES (?,?,?,?,?,?)')
                    ->execute([$name, $imagePath, $rating, $title, $comment, $status]);
                set_flash('Testimonial added successfully.');
            } else {
                $existing = $pdo->prepare('SELECT customer_image FROM testimonials WHERE id = ?');
                $existing->execute([$id]);
                $row = $existing->fetch();
                $imagePath = $imageResult['path'] ?? ($row['customer_image'] ?? null);

                $pdo->prepare('UPDATE testimonials SET customer_name=?, customer_image=?, rating=?, title=?, comment=?, status=? WHERE id=?')
                    ->execute([$name, $imagePath, $rating, $title, $comment, $status, $id]);
                if (isset($imageResult['path'])) delete_upload($row['customer_image'] ?? null);
                set_flash('Testimonial updated successfully.');
            }
            header('Location: testimonials?tab=' . ($action === 'create' ? 'add' : 'list'));
            exit;
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE testimonials SET status = 1 - status WHERE id = ?')->execute([$id]);
        header('Location: testimonials?tab=list');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $img = $pdo->prepare('SELECT customer_image FROM testimonials WHERE id = ?');
        $img->execute([$id]);
        if ($row = $img->fetch()) {
            delete_upload($row['customer_image']);
        }
        $pdo->prepare('DELETE FROM testimonials WHERE id = ?')->execute([$id]);
        set_flash('Testimonial deleted.');
        header('Location: testimonials?tab=list');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'list';
if (!in_array($tab, ['list', 'add'])) $tab = 'list';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editTestimonial = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM testimonials WHERE id = ?');
    $stmt->execute([$editId]);
    $editTestimonial = $stmt->fetch();
    if ($editTestimonial) $tab = 'add';
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(customer_name LIKE ? OR comment LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM testimonials $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT * FROM testimonials $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$testimonials = $stmt->fetchAll();

$admin_page_title = 'Testimonials';
$admin_active = 'testimonials';
require __DIR__ . '/includes/header.php';
?>

<?php if (!empty($errors)): ?>
	<div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
		<i class="ri-error-warning-line fs-5 lh-1"></i>
		<div><?php foreach ($errors as $err) echo e($err) . '<br>'; ?></div>
	</div>
<?php endif; ?>

<div class="card">
	<div class="card-header card-header-nav">
		<ul class="nav nav-tabs nav-tabs-custom">
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'list' ? ' active' : ''; ?>" href="testimonials?tab=list">View All<span class="d-none d-sm-inline"> Testimonials</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'add' ? ' active' : ''; ?>" href="testimonials?tab=add"><i class="ri-<?php echo $editTestimonial ? 'pencil' : 'add'; ?>-line align-bottom"></i> <?php echo $editTestimonial ? 'Edit Testimonial' : 'Add New<span class="d-none d-sm-inline"> Testimonial</span>'; ?></a></li>
		</ul>
	</div>

	<?php if ($tab === 'add'): ?>
		<div class="card-body border-top">
			<p class="text-muted mb-4">Add a testimonial on behalf of a customer who shared feedback with you (e.g. over WhatsApp after an order).</p>
			<form method="post" enctype="multipart/form-data" class="row g-3">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="<?php echo $editTestimonial ? 'update' : 'create'; ?>">
				<?php if ($editTestimonial): ?><input type="hidden" name="id" value="<?php echo (int)$editTestimonial['id']; ?>"><?php endif; ?>

				<div class="col-md-8">
					<label class="form-label" for="t-name">Customer Name <span class="text-muted fw-normal">(optional)</span></label>
					<input type="text" id="t-name" name="customer_name" class="form-control" value="<?php echo e($editTestimonial['customer_name'] ?? ''); ?>">
					<div class="form-text">Only add a name if the customer agreed. Without a name, the website shows "ZevarSazi Customer".</div>
				</div>
				<div class="col-md-4">
					<label class="form-label" for="t-rating">Rating</label>
					<select id="t-rating" name="rating" class="form-select">
						<?php for ($i = 5; $i >= 1; $i--): ?>
							<option value="<?php echo $i; ?>" <?php echo (($editTestimonial['rating'] ?? 5) == $i) ? 'selected' : ''; ?>><?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?></option>
						<?php endfor; ?>
					</select>
				</div>

				<div class="col-12">
					<label class="form-label" for="t-title">Headline <span class="text-muted fw-normal">(optional, e.g. "Amazing quality")</span></label>
					<input type="text" id="t-title" name="title" class="form-control" value="<?php echo e($editTestimonial['title'] ?? ''); ?>">
				</div>

				<div class="col-12">
					<label class="form-label" for="t-comment">Testimonial Text <span class="text-danger">*</span></label>
					<textarea id="t-comment" name="comment" rows="4" class="form-control" required><?php echo e($editTestimonial['comment'] ?? ''); ?></textarea>
				</div>

				<div class="col-12">
					<label class="form-label" for="t-image">Customer Photo <span class="text-muted fw-normal">(optional)</span></label>
					<?php if (!empty($editTestimonial['customer_image'])): ?>
						<div class="mb-2"><img src="../<?php echo e($editTestimonial['customer_image']); ?>" class="thumb-preview rounded-circle" alt="Current customer photo"></div>
					<?php endif; ?>
					<input type="file" id="t-image" name="customer_image" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="max-width:480px">
				</div>

				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="status" value="1" id="t-status" <?php echo (!isset($editTestimonial) || $editTestimonial['status']) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="t-status">Show on homepage</label>
					</div>
				</div>

				<div class="col-12 d-flex gap-2">
					<button type="submit" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $editTestimonial ? 'Update Testimonial' : 'Add Testimonial'; ?></button>
					<?php if ($editTestimonial): ?><a href="testimonials?tab=list" class="btn btn-light">Cancel</a><?php endif; ?>
				</div>
			</form>
		</div>

	<?php else: ?>
		<div class="card-body border-top">
			<div class="toolbar mb-0">
				<form method="get" class="d-flex gap-2 flex-grow-1 flex-wrap">
					<input type="hidden" name="tab" value="list">
					<div class="search-box">
						<i class="ri-search-line search-icon"></i>
						<input type="search" name="q" class="form-control" placeholder="Search testimonials..." aria-label="Search testimonials..." value="<?php echo e($search); ?>">
					</div>
					<button class="btn btn-soft-primary" type="submit">Search</button>
					<?php if ($search !== ''): ?><a href="testimonials?tab=list" class="btn btn-light">Clear</a><?php endif; ?>
				</form>
				<div class="d-flex gap-2">
					<a href="customer-export?only=testimonials" class="btn btn-soft-secondary"><i class="ri-download-2-line align-bottom me-1"></i>Export</a>
					<a href="testimonials?tab=add" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add Testimonial</a>
				</div>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-nowrap align-middle table-sticky-actions">
				<thead><tr><th>Photo</th><th>Name</th><th>Rating</th><th>Comment</th><th>Visible</th><th class="text-end">Actions</th></tr></thead>
				<tbody>
					<?php if (empty($testimonials)): ?>
						<tr class="empty-row"><td colspan="6">No testimonials yet.</td></tr>
					<?php endif; ?>
					<?php foreach ($testimonials as $t): ?>
					<tr>
						<td><img class="thumb rounded-circle" src="<?php echo $t['customer_image'] ? '../' . e($t['customer_image']) : '../media/testimonial/1.jpg'; ?>" alt=""></td>
						<td class="fw-medium"><?php echo e($t['customer_name']); ?></td>
						<td><?php echo admin_stars($t['rating']); ?></td>
						<td class="cell-wrap text-muted"><?php echo e(truncate_str($t['comment'], 100)); ?></td>
						<td>
							<form method="post" class="m-0">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="toggle_status">
								<input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
								<div class="form-check form-switch form-switch-md m-0">
									<input class="form-check-input" type="checkbox" role="switch" data-autosubmit
										aria-label="Show testimonial from <?php echo e($t['customer_name']); ?> on homepage"
										<?php echo $t['status'] ? 'checked' : ''; ?>>
								</div>
								<noscript><button type="submit" class="btn btn-sm btn-light mt-1">Toggle</button></noscript>
							</form>
						</td>
						<td class="text-end">
							<div class="actions">
								<a href="testimonials?tab=add&edit=<?php echo (int)$t['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit testimonial from <?php echo e($t['customer_name']); ?>"><i class="ri-pencil-line"></i></a>
								<form method="post" data-confirm="Delete this testimonial?">
									<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
									<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete testimonial from <?php echo e($t['customer_name']); ?>"><i class="ri-delete-bin-line"></i></button>
								</form>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<?php if ($totalPages > 1): ?>
		<div class="card-body border-top">
			<?php admin_pagination($totalPages, $page, function ($i) use ($search) {
				return 'testimonials?tab=list&page=' . $i . '&q=' . urlencode($search);
			}); ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
