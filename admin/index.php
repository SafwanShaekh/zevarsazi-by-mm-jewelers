<?php
require_once __DIR__ . '/includes/auth.php';

$totalProducts   = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalCategories = (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$totalTypes      = (int)$pdo->query('SELECT COUNT(*) FROM types')->fetchColumn();
$pendingReviews  = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();

$recentReviews = $pdo->query("
	SELECT r.*, p.name AS product_name FROM reviews r
	JOIN products p ON p.id = r.product_id
	ORDER BY r.created_at DESC LIMIT 5
")->fetchAll();

$admin_page_title = 'Dashboard';
$admin_active = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="row">
	<div class="col-6 col-xl-3">
		<div class="card stat-card">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start gap-2">
					<div>
						<div class="stat-label">Total Products</div>
						<div class="stat-value"><?php echo $totalProducts; ?></div>
						<a href="products" class="stat-link">View products</a>
					</div>
					<span class="stat-icon maroon"><i class="ri-shopping-bag-3-line"></i></span>
				</div>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card stat-card">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start gap-2">
					<div>
						<div class="stat-label">Categories</div>
						<div class="stat-value"><?php echo $totalCategories; ?></div>
						<a href="categories" class="stat-link">Manage categories</a>
					</div>
					<span class="stat-icon"><i class="ri-folders-line"></i></span>
				</div>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card stat-card">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start gap-2">
					<div>
						<div class="stat-label">Materials</div>
						<div class="stat-value"><?php echo $totalTypes; ?></div>
						<a href="types" class="stat-link">Manage materials</a>
					</div>
					<span class="stat-icon maroon"><i class="ri-price-tag-3-line"></i></span>
				</div>
			</div>
		</div>
	</div>
	<div class="col-6 col-xl-3">
		<div class="card stat-card">
			<div class="card-body">
				<div class="d-flex justify-content-between align-items-start gap-2">
					<div>
						<div class="stat-label">Pending Reviews</div>
						<div class="stat-value"><?php echo $pendingReviews; ?></div>
						<a href="reviews" class="stat-link">Review now</a>
					</div>
					<span class="stat-icon"><i class="ri-star-smile-line"></i></span>
				</div>
			</div>
		</div>
	</div>
</div>

<div class="card">
	<div class="card-header">
		<h2 class="card-title">Recent Reviews</h2>
		<a href="reviews" class="btn btn-soft-primary btn-sm">Manage all reviews <i class="ri-arrow-right-line align-middle"></i></a>
	</div>
	<div class="table-responsive">
		<table class="table table-hover table-nowrap align-middle">
			<thead>
				<tr><th>Product</th><th>Author</th><th>Rating</th><th>Status</th><th>Date</th></tr>
			</thead>
			<tbody>
				<?php if (empty($recentReviews)): ?>
					<tr class="empty-row"><td colspan="5">No reviews submitted yet.</td></tr>
				<?php endif; ?>
				<?php foreach ($recentReviews as $rv): ?>
				<tr>
					<td class="fw-medium"><?php echo e($rv['product_name']); ?></td>
					<td><?php echo e($rv['author_name']); ?></td>
					<td><?php echo admin_stars($rv['rating']); ?></td>
					<td><?php echo admin_status_badge($rv['status']); ?></td>
					<td class="text-muted"><?php echo date('M j, Y', strtotime($rv['created_at'])); ?></td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
