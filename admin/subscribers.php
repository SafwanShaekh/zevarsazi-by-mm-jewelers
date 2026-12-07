<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM newsletter_subscribers WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        set_flash('Subscriber removed.');
        header('Location: subscribers' . (!empty($_POST['page']) ? '?page=' . (int)$_POST['page'] : ''));
        exit;
    }

    if ($action === 'export') {
        $rows = $pdo->query('SELECT email, created_at FROM newsletter_subscribers ORDER BY created_at DESC')->fetchAll();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="zevarsazi-subscribers-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Email', 'Subscribed On'], ',', '"', '');
        foreach ($rows as $r) {
            // Stop spreadsheet apps from treating a value as a formula.
            $email = preg_match('/^[=+\-@]/', $r['email']) ? "'" . $r['email'] : $r['email'];
            fputcsv($out, [$email, $r['created_at']], ',', '"', '');
        }
        fclose($out);
        exit;
    }
}

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$total = (int)$pdo->query('SELECT COUNT(*) FROM newsletter_subscribers')->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$subscribers = $pdo->query("SELECT * FROM newsletter_subscribers ORDER BY created_at DESC LIMIT $perPage OFFSET $offset")->fetchAll();

$admin_page_title = 'Newsletter Subscribers';
$admin_active = 'subscribers';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-header">
		<div>
			<h2 class="card-title">Newsletter Subscribers</h2>
			<div class="text-muted fs-13 mt-1"><?php echo $total; ?> subscriber<?php echo $total === 1 ? '' : 's'; ?></div>
		</div>
		<?php if ($total > 0): ?>
		<form method="post" class="m-0">
			<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
			<input type="hidden" name="action" value="export">
			<button type="submit" class="btn btn-soft-primary"><i class="ri-download-2-line align-bottom me-1"></i>Download CSV</button>
		</form>
		<?php endif; ?>
	</div>

	<div class="table-responsive">
		<table class="table table-hover table-nowrap align-middle table-sticky-actions">
			<thead><tr><th>Email</th><th>Subscribed On</th><th class="text-end">Actions</th></tr></thead>
			<tbody>
				<?php if (empty($subscribers)): ?>
					<tr class="empty-row"><td colspan="3">No subscribers yet.</td></tr>
				<?php endif; ?>
				<?php foreach ($subscribers as $s): ?>
				<tr>
					<td><a href="mailto:<?php echo e($s['email']); ?>" class="fw-medium"><?php echo e($s['email']); ?></a></td>
					<td class="text-muted"><?php echo date('M j, Y g:i A', strtotime($s['created_at'])); ?></td>
					<td class="text-end">
						<form method="post" class="d-inline m-0" data-confirm="Remove this subscriber?">
							<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
							<input type="hidden" name="action" value="delete">
							<input type="hidden" name="id" value="<?php echo (int)$s['id']; ?>">
							<input type="hidden" name="page" value="<?php echo (int)$page; ?>">
							<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Remove" aria-label="Remove <?php echo e($s['email']); ?>"><i class="ri-delete-bin-line"></i></button>
						</form>
					</td>
				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<?php if ($totalPages > 1): ?>
	<div class="card-body border-top">
		<?php admin_pagination($totalPages, $page, function ($i) {
			return 'subscribers?page=' . $i;
		}); ?>
	</div>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
