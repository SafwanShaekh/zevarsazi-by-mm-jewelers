<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);

    $stmt = $pdo->prepare('SELECT main_image, hover_image FROM products WHERE id = ?');
    $stmt->execute([$id]);
    if ($row = $stmt->fetch()) {
        delete_upload($row['main_image']);
        delete_upload($row['hover_image']);
    }
    $galleryStmt = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
    $galleryStmt->execute([$id]);
    foreach ($galleryStmt->fetchAll() as $g) {
        delete_upload($g['image_path']);
    }

    $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
    set_flash('Product deleted.');
    header('Location: products');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_trending') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('UPDATE products SET is_featured = 1 - is_featured WHERE id = ?')->execute([$id]);
    header('Location: products' . (!empty($_POST['q']) ? '?q=' . urlencode($_POST['q']) . '&' : '?') . 'page=' . (int)($_POST['page'] ?? 1));
    exit;
}

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM products p $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id
        $whereSql ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$admin_page_title = 'Products';
$admin_active = 'products';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-header card-header-nav">
		<ul class="nav nav-tabs nav-tabs-custom">
			<li class="nav-item"><a class="nav-link active" href="products" aria-current="page">View All<span class="d-none d-sm-inline"> Products</span></a></li>
			<li class="nav-item"><a class="nav-link" href="product-form"><i class="ri-add-line align-bottom"></i> Add New<span class="d-none d-sm-inline"> Product</span></a></li>
			<li class="nav-item"><a class="nav-link" href="product-data"><i class="ri-file-transfer-line align-bottom"></i> Import / Export</a></li>
		</ul>
	</div>
	<div class="card-body border-top">
		<div class="toolbar">
			<form method="get" class="d-flex gap-2 flex-grow-1 flex-wrap">
				<div class="search-box">
					<i class="ri-search-line search-icon"></i>
					<input type="search" name="q" class="form-control" placeholder="Search by name or SKU" aria-label="Search by name or SKU" value="<?php echo e($search); ?>">
				</div>
				<button class="btn btn-soft-primary" type="submit">Search</button>
				<?php if ($search !== ''): ?><a href="products" class="btn btn-light">Clear</a><?php endif; ?>
			</form>
			<div class="d-flex gap-2">
				<a href="product-data" class="btn btn-soft-secondary"><i class="ri-file-transfer-line align-bottom me-1"></i>Import / Export</a>
				<a href="product-form" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add Product</a>
			</div>
		</div>
	</div>

	<div class="table-responsive">
		<table class="table table-hover table-nowrap align-middle table-sticky-actions">
			<thead>
				<tr><th>Image</th><th>Name</th><th>SKU</th><th>Category</th><th>Price</th><th>Status</th><th>Trending</th><th class="text-end">Actions</th></tr>
			</thead>
			<tbody>
				<?php if (empty($products)): ?>
					<tr class="empty-row"><td colspan="8">No products found.</td></tr>
				<?php endif; ?>
				<?php foreach ($products as $p): ?>
				<tr>
					<td><img class="thumb" src="../<?php echo e(product_img($p['main_image'])); ?>" alt=""></td>
					<td class="fw-medium"><?php echo e($p['name']); ?></td>
					<td class="text-muted"><?php echo e($p['sku']); ?></td>
					<td><?php echo e($p['category_name'] ?? '—'); ?></td>
					<td>
						<?php if ($p['show_price']): ?>
							<?php echo e(currency(effective_price($p))); ?>
						<?php else: ?>
							<span class="text-muted">Hidden</span>
						<?php endif; ?>
					</td>
					<td>
						<?php if ($p['status']): ?>
							<span class="badge badge-soft-success">Active</span>
						<?php else: ?>
							<span class="badge badge-soft-danger">Hidden</span>
						<?php endif; ?>
					</td>
					<td>
						<form method="post" class="m-0">
							<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
							<input type="hidden" name="action" value="toggle_trending">
							<input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
							<input type="hidden" name="q" value="<?php echo e($search); ?>">
							<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
							<div class="form-check form-switch form-switch-md m-0">
								<input class="form-check-input" type="checkbox" role="switch" data-autosubmit
									aria-label="Show <?php echo e($p['name']); ?> in Trending Products"
									<?php echo $p['is_featured'] ? 'checked' : ''; ?>>
							</div>
							<noscript><button type="submit" class="btn btn-sm btn-light mt-1">Toggle</button></noscript>
						</form>
					</td>
					<td class="text-end">
						<div class="actions">
							<a href="product-form?id=<?php echo (int)$p['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit <?php echo e($p['name']); ?>"><i class="ri-pencil-line"></i></a>
							<a href="../product/<?php echo e($p['slug']); ?>" target="_blank" rel="noopener" class="btn btn-soft-secondary btn-icon" data-bs-toggle="tooltip" title="View on website" aria-label="View <?php echo e($p['name']); ?> on website"><i class="ri-external-link-line"></i></a>
							<form method="post" data-confirm="Delete this product permanently?">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>">
								<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete <?php echo e($p['name']); ?>"><i class="ri-delete-bin-line"></i></button>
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
			return 'products?page=' . $i . '&q=' . urlencode($search);
		}); ?>
	</div>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
