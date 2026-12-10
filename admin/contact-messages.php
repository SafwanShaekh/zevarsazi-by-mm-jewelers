<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'mark_read') {
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
        set_flash('Message deleted.');
    }
    header('Location: contact-messages' . (!empty($_POST['page']) ? '?page=' . (int)$_POST['page'] : ''));
    exit;
}

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$offset  = ($page - 1) * $perPage;

$total = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$stmt = $pdo->prepare("SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute();
$messages = $stmt->fetchAll();

$admin_page_title = 'Contact Messages';
$admin_active = 'contact';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
	<div class="card-header">
		<div>
			<h2 class="card-title">Messages from the Contact page</h2>
			<div class="text-muted fs-13 mt-1"><?php echo $total; ?> message<?php echo $total === 1 ? '' : 's'; ?></div>
		</div>
		<a href="customer-export?only=messages" class="btn btn-soft-secondary"><i class="ri-download-2-line align-bottom me-1"></i>Export</a>
	</div>
	<div class="table-responsive">
		<table class="table table-hover table-nowrap align-middle table-sticky-actions">
			<thead><tr><th>Name</th><th>Email</th><th>Message</th><th>Status</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
			<tbody>
				<?php if (empty($messages)): ?>
					<tr class="empty-row"><td colspan="6">No messages submitted yet.</td></tr>
				<?php endif; ?>
				<?php foreach ($messages as $m): ?>
				<tr<?php echo $m['is_read'] ? '' : ' class="row-unread"'; ?>>
					<td class="<?php echo $m['is_read'] ? '' : 'fw-medium'; ?>"><?php echo e($m['name']); ?></td>
					<td><a href="mailto:<?php echo e($m['email']); ?>"><?php echo e($m['email']); ?></a></td>
					<td class="cell-wrap"><?php echo nl2br(e(truncate_str($m['message'], 200))); ?></td>
					<td>
						<?php if ($m['is_read']): ?>
							<span class="badge badge-soft-success">Read</span>
						<?php else: ?>
							<span class="badge badge-soft-warning">New</span>
						<?php endif; ?>
					</td>
					<td class="text-muted"><?php echo date('M j, Y g:i A', strtotime($m['created_at'])); ?></td>
					<td class="text-end">
						<div class="actions">
							<?php if (!$m['is_read']): ?>
							<form method="post">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="mark_read">
								<input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
								<button type="submit" class="btn btn-soft-success btn-icon" data-bs-toggle="tooltip" title="Mark as read" aria-label="Mark message from <?php echo e($m['name']); ?> as read"><i class="ri-mail-check-line"></i></button>
							</form>
							<?php endif; ?>
							<form method="post" data-confirm="Delete this message?">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="delete">
								<input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>">
								<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete message from <?php echo e($m['name']); ?>"><i class="ri-delete-bin-line"></i></button>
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
		<?php admin_pagination($totalPages, $page, function ($i) {
			return 'contact-messages?page=' . $i;
		}); ?>
	</div>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
