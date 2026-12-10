<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'approve') {
        $pdo->prepare("UPDATE reviews SET status = 'approved' WHERE id = ?")->execute([$id]);
        set_flash('Review approved and is now visible on the website.');
    } elseif ($action === 'reject') {
        $pdo->prepare("UPDATE reviews SET status = 'rejected' WHERE id = ?")->execute([$id]);
        set_flash('Review rejected.');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        set_flash('Review deleted.');
    }

    $redirectParams = ['status' => $_POST['filter'] ?? 'pending'];
    if (!empty($_POST['q'])) $redirectParams['q'] = $_POST['q'];
    if (!empty($_POST['page'])) $redirectParams['page'] = (int)$_POST['page'];
    header('Location: reviews?' . http_build_query($redirectParams));
    exit;
}

$filter = $_GET['status'] ?? 'pending';
$allowed = ['pending', 'approved', 'rejected', 'all'];
if (!in_array($filter, $allowed)) $filter = 'pending';

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($filter !== 'all') {
    $where[] = 'r.status = ?';
    $params[] = $filter;
}
if ($search !== '') {
    $where[] = '(r.author_name LIKE ? OR r.comment LIKE ? OR p.name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM reviews r JOIN products p ON p.id = r.product_id $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$sql = "SELECT r.*, p.name AS product_name, p.slug AS product_slug FROM reviews r
        JOIN products p ON p.id = r.product_id $whereSql
        ORDER BY r.created_at DESC LIMIT $perPage OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$admin_page_title = 'Reviews';
$admin_active = 'reviews';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-body">
		<div class="toolbar">
			<div class="filter-pills" role="group" aria-label="Filter reviews by status">
				<a href="reviews?status=pending" class="btn btn-sm <?php echo $filter === 'pending' ? 'btn-primary' : 'btn-soft-secondary'; ?>">Pending</a>
				<a href="reviews?status=approved" class="btn btn-sm <?php echo $filter === 'approved' ? 'btn-primary' : 'btn-soft-secondary'; ?>">Approved</a>
				<a href="reviews?status=rejected" class="btn btn-sm <?php echo $filter === 'rejected' ? 'btn-primary' : 'btn-soft-secondary'; ?>">Rejected</a>
				<a href="reviews?status=all" class="btn btn-sm <?php echo $filter === 'all' ? 'btn-primary' : 'btn-soft-secondary'; ?>">All</a>
			</div>
			<a href="customer-export?only=reviews" class="btn btn-soft-secondary"><i class="ri-download-2-line align-bottom me-1"></i>Export</a>
		</div>
		<form method="get" class="d-flex gap-2 flex-wrap">
			<input type="hidden" name="status" value="<?php echo e($filter); ?>">
			<div class="search-box">
				<i class="ri-search-line search-icon"></i>
				<input type="search" name="q" class="form-control" placeholder="Search by author, product, or comment" aria-label="Search by author, product, or comment" value="<?php echo e($search); ?>">
			</div>
			<button class="btn btn-soft-primary" type="submit">Search</button>
			<?php if ($search !== ''): ?><a href="reviews?status=<?php echo e($filter); ?>" class="btn btn-light">Clear</a><?php endif; ?>
		</form>
	</div>

	<div class="table-responsive border-top">
		<table class="table table-hover table-nowrap align-middle table-sticky-actions">
			<thead>
				<tr><th>Product</th><th>Author</th><th>Rating</th><th>Comment</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr>
			</thead>
			<tbody>
				<?php if (empty($reviews)): ?>
					<tr class="empty-row"><td colspan="7">No reviews found for this filter.</td></tr>
				<?php endif; ?>
				<?php foreach ($reviews as $rv): ?>
				<tr>
					<td><a href="../product/<?php echo e($rv['product_slug']); ?>" target="_blank" rel="noopener" class="fw-medium"><?php echo e($rv['product_name']); ?></a></td>
					<td><?php echo e($rv['author_name']); ?><div class="fs-12 text-muted"><?php echo e($rv['author_email']); ?></div></td>
					<td><?php echo admin_stars($rv['rating']); ?></td>
					<td class="cell-wrap"><?php echo nl2br(e(truncate_str($rv['comment'], 200))); ?></td>
					<td><?php echo admin_status_badge($rv['status']); ?></td>
					<td class="text-muted"><?php echo date('M j, Y', strtotime($rv['created_at'])); ?></td>
					<td class="text-end">
						<div class="actions">
							<?php if ($rv['status'] !== 'approved'): ?>
							<form method="post">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="filter" value="<?php echo e($filter); ?>">
								<input type="hidden" name="q" value="<?php echo e($search); ?>">
								<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
								<input type="hidden" name="action" value="approve">
								<input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>">
								<button type="submit" class="btn btn-soft-success btn-icon" data-bs-toggle="tooltip" title="Approve" aria-label="Approve review by <?php echo e($rv['author_name']); ?>"><i class="ri-check-line"></i></button>
							</form>
							<?php endif; ?>
							<?php if ($rv['status'] !== 'rejected'): ?>
							<form method="post">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="filter" value="<?php echo e($filter); ?>">
								<input type="hidden" name="q" value="<?php echo e($search); ?>">
								<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
								<input type="hidden" name="action" value="reject">
								<input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>">
								<button type="submit" class="btn btn-soft-gold btn-icon" data-bs-toggle="tooltip" title="Reject" aria-label="Reject review by <?php echo e($rv['author_name']); ?>"><i class="ri-close-line"></i></button>
							</form>
							<?php endif; ?>
							<form method="post" data-confirm="Delete this review permanently?">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="filter" value="<?php echo e($filter); ?>">
								<input type="hidden" name="q" value="<?php echo e($search); ?>">
								<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id" value="<?php echo (int)$rv['id']; ?>">
								<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete review by <?php echo e($rv['author_name']); ?>"><i class="ri-delete-bin-line"></i></button>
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
		<?php admin_pagination($totalPages, $page, function ($i) use ($filter, $search) {
			return 'reviews?status=' . urlencode($filter) . '&page=' . $i . '&q=' . urlencode($search);
		}); ?>
	</div>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
