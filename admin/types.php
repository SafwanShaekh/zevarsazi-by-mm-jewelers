<?php
require_once __DIR__ . '/includes/auth.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $name = trim($_POST['name'] ?? '');
        $id   = (int)($_POST['id'] ?? 0);
        $seo = [
            'sort_order'       => (int)($_POST['sort_order'] ?? 0),
            'heading'          => trim($_POST['heading'] ?? '') ?: null,
            'intro'            => trim($_POST['intro'] ?? '') ?: null,
            'content'          => trim($_POST['content'] ?? '') ?: null,
            'meta_title'       => mb_substr(trim($_POST['meta_title'] ?? ''), 0, 70) ?: null,
            'meta_description' => mb_substr(trim($_POST['meta_description'] ?? ''), 0, 170) ?: null,
        ];

        if ($name === '') {
            $errors[] = 'Material name is required.';
        } else {
            $slug = slugify($name);
            $dupCheck = $pdo->prepare('SELECT id FROM types WHERE (name = ? OR slug = ?) AND id != ?');
            $dupCheck->execute([$name, $slug, $id]);

            if ($dupCheck->fetch()) {
                set_flash('A material named "' . $name . '" already exists. Please use a different name.', 'error');
                header('Location: types');
                exit;
            }

            try {
                if ($action === 'create') {
                    $pdo->prepare('INSERT INTO types (name, slug, sort_order, heading, intro, content, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute(array_merge([$name, $slug], array_values($seo)));
                    set_flash('Material added successfully.');
                } else {
                    $pdo->prepare('UPDATE types SET name = ?, slug = ?, sort_order = ?, heading = ?, intro = ?, content = ?, meta_title = ?, meta_description = ? WHERE id = ?')->execute(array_merge([$name, $slug], array_values($seo), [$id]));
                    set_flash('Material updated successfully.');
                }
                header('Location: types?tab=' . ($action === 'create' ? 'add' : 'list'));
                exit;
            } catch (PDOException $e) {
                set_flash('A material with this name already exists. Please use a different name.', 'error');
                header('Location: types');
                exit;
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('DELETE FROM types WHERE id = ?')->execute([$id]);
        set_flash('Material deleted.');
        header('Location: types?tab=list');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'list';
if (!in_array($tab, ['list', 'add'])) $tab = 'list';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editType = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM types WHERE id = ?');
    $stmt->execute([$editId]);
    $editType = $stmt->fetch();
    if ($editType) $tab = 'add';
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'name LIKE ?';
    $params[] = "%$search%";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM types $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT t.*, (SELECT COUNT(*) FROM products p WHERE p.type_id = t.id) AS product_count
        FROM types t $whereSql ORDER BY t.sort_order ASC, t.name ASC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$types = $stmt->fetchAll();

$admin_page_title = 'Materials (Types)';
$admin_active = 'types';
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
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'list' ? ' active' : ''; ?>" href="types?tab=list">View All<span class="d-none d-sm-inline"> Materials</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'add' ? ' active' : ''; ?>" href="types?tab=add"><i class="ri-<?php echo $editType ? 'pencil' : 'add'; ?>-line align-bottom"></i> <?php echo $editType ? 'Edit Material' : 'Add New<span class="d-none d-sm-inline"> Material</span>'; ?></a></li>
		</ul>
	</div>

	<?php if ($tab === 'add'): ?>
		<div class="card-body border-top">
			<form method="post" class="row g-3">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="<?php echo $editType ? 'update' : 'create'; ?>">
				<?php if ($editType): ?><input type="hidden" name="id" value="<?php echo (int)$editType['id']; ?>"><?php endif; ?>
				<div class="col-md-6">
					<label class="form-label" for="type-name">Material Name <span class="text-danger">*</span></label>
					<input type="text" id="type-name" name="name" class="form-control" required value="<?php echo e($editType['name'] ?? ($_POST['name'] ?? '')); ?>" placeholder="e.g. Gold">
					<div class="form-text">A material, e.g. Gold, Diamond or Silver. Its page address is shop/&lt;name&gt;-jewellery.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="type-heading">Page Heading (H1)</label>
					<input type="text" id="type-heading" name="heading" class="form-control" maxlength="150" value="<?php echo e($editType['heading'] ?? ''); ?>" placeholder="e.g. Gold Jewellery">
					<div class="form-text">The main heading on this material's page. Leave empty to use the name.</div>
				</div>

				<div class="col-md-2">
					<label class="form-label" for="type-sort">Sort Order</label>
					<input type="number" id="type-sort" name="sort_order" class="form-control" value="<?php echo (int)($editType['sort_order'] ?? 0); ?>">
					<div class="form-text">Lower numbers come first.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="type-intro">Intro Text</label>
					<textarea id="type-intro" name="intro" rows="3" class="form-control"><?php echo e($editType['intro'] ?? ''); ?></textarea>
					<div class="form-text">One or two sentences shown above the products on this material's page.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="type-content">Page Content (below the products)</label>
					<textarea id="type-content" name="content" rows="8" class="form-control font-monospace" style="font-size:13px"><?php echo e($editType['content'] ?? ''); ?></textarea>
					<div class="form-text">Longer text shown under the products. Simple HTML is allowed: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;&lt;li&gt;, &lt;strong&gt;, &lt;a href=""&gt;.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="type-mt">SEO Title</label>
					<input type="text" id="type-mt" name="meta_title" class="form-control" maxlength="70" value="<?php echo e($editType['meta_title'] ?? ''); ?>">
					<div class="form-text">Shown in Google results. Aim for 50–60 characters.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="type-md">SEO Description</label>
					<textarea id="type-md" name="meta_description" rows="2" class="form-control" maxlength="170"><?php echo e($editType['meta_description'] ?? ''); ?></textarea>
					<div class="form-text">Shown under the title in Google results. Aim for 140–155 characters.</div>
				</div>
				<div class="col-12 d-flex gap-2">
					<button type="submit" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $editType ? 'Update Type' : 'Add Type'; ?></button>
					<?php if ($editType): ?><a href="types?tab=list" class="btn btn-light">Cancel</a><?php endif; ?>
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
						<input type="search" name="q" class="form-control" placeholder="Search types..." aria-label="Search types..." value="<?php echo e($search); ?>">
					</div>
					<button class="btn btn-soft-primary" type="submit">Search</button>
					<?php if ($search !== ''): ?><a href="types?tab=list" class="btn btn-light">Clear</a><?php endif; ?>
				</form>
				<a href="types?tab=add" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add Material</a>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-nowrap align-middle table-sticky-actions">
				<thead><tr><th>Name</th><th>Slug</th><th>Products</th><th class="text-end">Actions</th></tr></thead>
				<tbody>
					<?php if (empty($types)): ?>
						<tr class="empty-row"><td colspan="4">No materials found.</td></tr>
					<?php endif; ?>
					<?php foreach ($types as $tp): ?>
					<tr>
						<td class="fw-medium"><?php echo e($tp['name']); ?></td>
						<td class="text-muted"><a href="<?php echo e('../' . type_url($tp)); ?>" target="_blank" rel="noopener"><?php echo e($tp['slug']); ?></a></td>
						<td><span class="badge badge-soft-primary"><?php echo (int)$tp['product_count']; ?></span></td>
						<td class="text-end">
							<div class="actions">
								<a href="types?tab=add&edit=<?php echo (int)$tp['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit <?php echo e($tp['name']); ?>"><i class="ri-pencil-line"></i></a>
								<form method="post" data-confirm="Delete this type? Products using it will become untyped.">
									<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="id" value="<?php echo (int)$tp['id']; ?>">
									<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete <?php echo e($tp['name']); ?>"><i class="ri-delete-bin-line"></i></button>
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
				return 'types?tab=list&page=' . $i . '&q=' . urlencode($search);
			}); ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
