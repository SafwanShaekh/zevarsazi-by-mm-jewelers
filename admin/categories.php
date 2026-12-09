<?php
require_once __DIR__ . '/includes/auth.php';

function handle_category_image_upload($fieldName) {
    $uploadDir = __DIR__ . '/../uploads/categories/';
    return handle_secure_image_upload($_FILES[$fieldName] ?? null, $uploadDir, 'uploads/categories/', 'c_');
}

$errors = [];

// ---- Handle POST actions ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $name  = trim($_POST['name'] ?? '');
        $id    = (int)($_POST['id'] ?? 0);
        $isTop = isset($_POST['is_top']) ? 1 : 0;
        $seo = [
            'sort_order'       => (int)($_POST['sort_order'] ?? 0),
            'heading'          => trim($_POST['heading'] ?? '') ?: null,
            'intro'            => trim($_POST['intro'] ?? '') ?: null,
            'content'          => trim($_POST['content'] ?? '') ?: null,
            'meta_title'       => mb_substr(trim($_POST['meta_title'] ?? ''), 0, 70) ?: null,
            'meta_description' => mb_substr(trim($_POST['meta_description'] ?? ''), 0, 170) ?: null,
        ];

        if ($name === '') {
            $errors[] = 'Category name is required.';
        }

        $imageResult = handle_category_image_upload('image');
        if ($imageResult && isset($imageResult['error'])) {
            $errors[] = $imageResult['error'];
        }
        if (!empty($errors)) delete_upload($imageResult['path'] ?? null);

        if (empty($errors)) {
            $slug = slugify($name);
            $dupCheck = $pdo->prepare('SELECT id FROM categories WHERE (name = ? OR slug = ?) AND id != ?');
            $dupCheck->execute([$name, $slug, $id]);

            if ($dupCheck->fetch()) {
                delete_upload($imageResult['path'] ?? null);
                set_flash('A category named "' . $name . '" already exists. Please use a different name.', 'error');
                header('Location: categories');
                exit;
            }

            try {
                if ($action === 'create') {
                    $imagePath = $imageResult['path'] ?? null;
                    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, image, is_top, sort_order, heading, intro, content, meta_title, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute(array_merge([$name, $slug, $imagePath, $isTop], array_values($seo)));
                    set_flash('Category added successfully.');
                } else {
                    $existing = $pdo->prepare('SELECT image FROM categories WHERE id = ?');
                    $existing->execute([$id]);
                    $row = $existing->fetch();
                    $imagePath = $imageResult['path'] ?? ($row['image'] ?? null);

                    $stmt = $pdo->prepare('UPDATE categories SET name = ?, slug = ?, image = ?, is_top = ?, sort_order = ?, heading = ?, intro = ?, content = ?, meta_title = ?, meta_description = ? WHERE id = ?');
                    $stmt->execute(array_merge([$name, $slug, $imagePath, $isTop], array_values($seo), [$id]));
                    if (isset($imageResult['path'])) delete_upload($row['image'] ?? null);
                    set_flash('Category updated successfully.');
                }
                header('Location: categories?tab=' . ($action === 'create' ? 'add' : 'list'));
                exit;
            } catch (PDOException $e) {
                delete_upload($imageResult['path'] ?? null);
                set_flash('A category with this name already exists. Please use a different name.', 'error');
                header('Location: categories');
                exit;
            }
        }
    } elseif ($action === 'toggle_top') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE categories SET is_top = 1 - is_top WHERE id = ?')->execute([$id]);
        header('Location: categories?tab=list' . (!empty($_POST['q']) ? '&q=' . urlencode($_POST['q']) : '') . (!empty($_POST['page']) ? '&page=' . (int)$_POST['page'] : ''));
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $img = $pdo->prepare('SELECT image FROM categories WHERE id = ?');
        $img->execute([$id]);
        if ($row = $img->fetch()) {
            delete_upload($row['image']);
        }
        $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
        set_flash('Category deleted.');
        header('Location: categories?tab=list');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'list';
if (!in_array($tab, ['list', 'add'])) $tab = 'list';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editCategory = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();
    if ($editCategory) $tab = 'add';
}

// ---- List with search + pagination ----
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

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM categories $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count
        FROM categories c $whereSql ORDER BY c.sort_order ASC, c.name ASC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$categories = $stmt->fetchAll();

$admin_page_title = 'Categories';
$admin_active = 'categories';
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
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'list' ? ' active' : ''; ?>" href="categories?tab=list">View All<span class="d-none d-sm-inline"> Categories</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'add' ? ' active' : ''; ?>" href="categories?tab=add"><i class="ri-<?php echo $editCategory ? 'pencil' : 'add'; ?>-line align-bottom"></i> <?php echo $editCategory ? 'Edit Category' : 'Add New<span class="d-none d-sm-inline"> Category</span>'; ?></a></li>
		</ul>
	</div>

	<?php if ($tab === 'add'): ?>
		<div class="card-body border-top">
			<form method="post" enctype="multipart/form-data" class="row g-3">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="<?php echo $editCategory ? 'update' : 'create'; ?>">
				<?php if ($editCategory): ?><input type="hidden" name="id" value="<?php echo (int)$editCategory['id']; ?>"><?php endif; ?>

				<div class="col-md-6">
					<label class="form-label" for="cat-name">Category Name <span class="text-danger">*</span></label>
					<input type="text" id="cat-name" name="name" class="form-control" required value="<?php echo e($editCategory['name'] ?? ($_POST['name'] ?? '')); ?>" placeholder="e.g. Earrings">
					<div class="form-text">The page address is made from the name (e.g. shop/earrings). Renaming a category changes its address.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="cat-heading">Page Heading (H1)</label>
					<input type="text" id="cat-heading" name="heading" class="form-control" maxlength="150" value="<?php echo e($editCategory['heading'] ?? ''); ?>" placeholder="e.g. Gold & Diamond Earrings">
					<div class="form-text">The main heading on this category's page. Leave empty to use the name.</div>
				</div>

				<div class="col-md-2">
					<label class="form-label" for="cat-sort">Sort Order</label>
					<input type="number" id="cat-sort" name="sort_order" class="form-control" value="<?php echo (int)($editCategory['sort_order'] ?? 0); ?>">
					<div class="form-text">Lower numbers come first.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="cat-intro">Intro Text</label>
					<textarea id="cat-intro" name="intro" rows="3" class="form-control"><?php echo e($editCategory['intro'] ?? ''); ?></textarea>
					<div class="form-text">One or two sentences shown above the products on this category's page.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="cat-content">Page Content (below the products)</label>
					<textarea id="cat-content" name="content" rows="8" class="form-control font-monospace" style="font-size:13px"><?php echo e($editCategory['content'] ?? ''); ?></textarea>
					<div class="form-text">Longer text shown under the products. Simple HTML is allowed: &lt;h2&gt;, &lt;p&gt;, &lt;ul&gt;&lt;li&gt;, &lt;strong&gt;, &lt;a href=""&gt;.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="cat-mt">SEO Title</label>
					<input type="text" id="cat-mt" name="meta_title" class="form-control" maxlength="70" value="<?php echo e($editCategory['meta_title'] ?? ''); ?>">
					<div class="form-text">Shown in Google results. Aim for 50–60 characters.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="cat-md">SEO Description</label>
					<textarea id="cat-md" name="meta_description" rows="2" class="form-control" maxlength="170"><?php echo e($editCategory['meta_description'] ?? ''); ?></textarea>
					<div class="form-text">Shown under the title in Google results. Aim for 140–155 characters.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="cat-image">Category Image</label>
					<?php if (!empty($editCategory['image'])): ?>
						<div class="mb-2"><img src="../<?php echo e($editCategory['image']); ?>" class="thumb-preview" alt="Current category image"></div>
					<?php endif; ?>
					<input type="file" id="cat-image" name="image" accept=".jpg,.jpeg,.png,.webp" class="form-control" style="max-width:480px">
					<div class="form-text">Shown in the homepage "Top Categories" carousel. JPG, PNG or WEBP, max 5 MB.</div>
				</div>

				<div class="col-12">
					<div class="form-check form-switch">
						<input class="form-check-input" type="checkbox" role="switch" name="is_top" value="1" id="cat-top" <?php echo !empty($editCategory['is_top']) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="cat-top">Show in homepage "Top Categories" carousel</label>
					</div>
				</div>

				<div class="col-12 d-flex gap-2">
					<button type="submit" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $editCategory ? 'Update Category' : 'Add Category'; ?></button>
					<?php if ($editCategory): ?><a href="categories?tab=list" class="btn btn-light">Cancel</a><?php endif; ?>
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
						<input type="search" name="q" class="form-control" placeholder="Search categories..." aria-label="Search categories..." value="<?php echo e($search); ?>">
					</div>
					<button class="btn btn-soft-primary" type="submit">Search</button>
					<?php if ($search !== ''): ?><a href="categories?tab=list" class="btn btn-light">Clear</a><?php endif; ?>
				</form>
				<a href="categories?tab=add" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add Category</a>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-nowrap align-middle table-sticky-actions">
				<thead><tr><th>Image</th><th>Name</th><th>Slug</th><th>Products</th><th>Top Categories</th><th class="text-end">Actions</th></tr></thead>
				<tbody>
					<?php if (empty($categories)): ?>
						<tr class="empty-row"><td colspan="6">No categories found.</td></tr>
					<?php endif; ?>
					<?php foreach ($categories as $cat): ?>
					<tr>
						<td><img class="thumb" src="<?php echo $cat['image'] ? '../' . e($cat['image']) : '../media/product/cat-1.jpg'; ?>" alt=""></td>
						<td class="fw-medium"><?php echo e($cat['name']); ?></td>
						<td class="text-muted"><a href="<?php echo e('../' . category_url($cat)); ?>" target="_blank" rel="noopener"><?php echo e($cat['slug']); ?></a></td>
						<td><span class="badge badge-soft-primary"><?php echo (int)$cat['product_count']; ?></span></td>
						<td>
							<form method="post" class="m-0">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="toggle_top">
								<input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
								<input type="hidden" name="q" value="<?php echo e($search); ?>">
								<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
								<div class="form-check form-switch form-switch-md m-0">
									<input class="form-check-input" type="checkbox" role="switch" data-autosubmit
										aria-label="Show <?php echo e($cat['name']); ?> in Top Categories"
										<?php echo $cat['is_top'] ? 'checked' : ''; ?>>
								</div>
								<noscript><button type="submit" class="btn btn-sm btn-light mt-1">Toggle</button></noscript>
							</form>
						</td>
						<td class="text-end">
							<div class="actions">
								<a href="categories?tab=add&edit=<?php echo (int)$cat['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit <?php echo e($cat['name']); ?>"><i class="ri-pencil-line"></i></a>
								<form method="post" data-confirm="Delete this category? Products in it will become uncategorized.">
									<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="id" value="<?php echo (int)$cat['id']; ?>">
									<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete <?php echo e($cat['name']); ?>"><i class="ri-delete-bin-line"></i></button>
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
				return 'categories?tab=list&page=' . $i . '&q=' . urlencode($search);
			}); ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
