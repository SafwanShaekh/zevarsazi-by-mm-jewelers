<?php
require_once __DIR__ . '/includes/auth.php';

/**
 * Guides: articles shown at /guides and /guides/<slug>.
 * The body accepts simple HTML (headings, paragraphs, lists, links, tables).
 */

function handle_guide_image_upload($fieldName) {
    $uploadDir = __DIR__ . '/../uploads/guides/';
    return handle_secure_image_upload($_FILES[$fieldName] ?? null, $uploadDir, 'uploads/guides/', 'gd_');
}

/** Unique slug for a guide, based on $base. */
function unique_guide_slug($pdo, $base, $id) {
    $slug = $base;
    $check = $pdo->prepare('SELECT id FROM guides WHERE slug = ? AND id != ?');
    $i = 1;
    while (true) {
        $check->execute([$slug, $id]);
        if (!$check->fetch()) return $slug;
        $slug = $base . '-' . (++$i);
    }
}

$errors = [];
$formData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $id    = (int)($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $slugIn = trim($_POST['slug'] ?? '');
        $formData = [
            'id'               => $id,
            'title'            => $title,
            'slug'             => $slugIn,
            'excerpt'          => trim($_POST['excerpt'] ?? ''),
            'body'             => trim($_POST['body'] ?? ''),
            'meta_title'       => mb_substr(trim($_POST['meta_title'] ?? ''), 0, 70),
            'meta_description' => mb_substr(trim($_POST['meta_description'] ?? ''), 0, 170),
            'status'           => isset($_POST['status']) ? 1 : 0,
            'published_at'     => trim($_POST['published_at'] ?? ''),
        ];

        if ($title === '') $errors[] = 'Title is required.';
        if ($formData['body'] === '') $errors[] = 'Article text is required.';

        $published = $formData['published_at'] !== '' ? strtotime($formData['published_at']) : time();
        if ($published === false) {
            $errors[] = 'Publish date is not valid.';
            $published = time();
        }

        $imageResult = handle_guide_image_upload('cover_image');
        if ($imageResult && isset($imageResult['error'])) $errors[] = 'Cover image: ' . $imageResult['error'];
        if (!empty($errors)) delete_upload($imageResult['path'] ?? null);

        if (empty($errors)) {
            $slug = unique_guide_slug($pdo, slugify($slugIn !== '' ? $slugIn : $title), $id);
            $values = [
                $title, $slug, $formData['excerpt'] ?: null, $formData['body'],
                $formData['meta_title'] ?: null, $formData['meta_description'] ?: null,
                $formData['status'], date('Y-m-d H:i:s', $published),
            ];

            if ($action === 'create') {
                $pdo->prepare('INSERT INTO guides (title, slug, excerpt, body, meta_title, meta_description, status, published_at, cover_image) VALUES (?,?,?,?,?,?,?,?,?)')
                    ->execute(array_merge($values, [$imageResult['path'] ?? null]));
                $id = (int)$pdo->lastInsertId();
                set_flash('Guide added successfully.');
            } else {
                $old = $pdo->prepare('SELECT cover_image FROM guides WHERE id = ?');
                $old->execute([$id]);
                $oldRow = $old->fetch();
                $cover = $imageResult['path'] ?? ($oldRow['cover_image'] ?? null);
                if (!empty($_POST['remove_cover']) && !isset($imageResult['path'])) {
                    delete_upload($oldRow['cover_image'] ?? null);
                    $cover = null;
                }
                $pdo->prepare('UPDATE guides SET title=?, slug=?, excerpt=?, body=?, meta_title=?, meta_description=?, status=?, published_at=?, cover_image=? WHERE id=?')
                    ->execute(array_merge($values, [$cover, $id]));
                if (isset($imageResult['path'])) delete_upload($oldRow['cover_image'] ?? null);
                set_flash('Guide updated successfully.');
            }
            header('Location: guides?tab=add&edit=' . $id);
            exit;
        }
    } elseif ($action === 'toggle_status') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE guides SET status = 1 - status WHERE id = ?')->execute([$id]);
        header('Location: guides?tab=list');
        exit;
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $img = $pdo->prepare('SELECT cover_image FROM guides WHERE id = ?');
        $img->execute([$id]);
        if ($row = $img->fetch()) delete_upload($row['cover_image']);
        $pdo->prepare('DELETE FROM guides WHERE id = ?')->execute([$id]);
        set_flash('Guide deleted.');
        header('Location: guides?tab=list');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'list';
if (!in_array($tab, ['list', 'add'])) $tab = 'list';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editGuide = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM guides WHERE id = ?');
    $stmt->execute([$editId]);
    $editGuide = $stmt->fetch();
    if ($editGuide) $tab = 'add';
}
if ($formData !== null) $tab = 'add';

// Values shown in the form: the failed submission, the guide being edited, or defaults.
$g = $formData ?? $editGuide ?? [
    'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'meta_title' => '', 'meta_description' => '',
    'status' => 1, 'published_at' => date('Y-m-d H:i:s'),
];
$isEdit = $editGuide || (!empty($formData['id']));

$search  = trim($_GET['q'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'title LIKE ?';
    $params[] = '%' . like_escape($search) . '%';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM guides $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("SELECT id, title, slug, status, published_at, cover_image FROM guides $whereSql ORDER BY published_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$guides = $stmt->fetchAll();

$admin_page_title = 'Guides';
$admin_active = 'guides';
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
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'list' ? ' active' : ''; ?>" href="guides?tab=list">View All<span class="d-none d-sm-inline"> Guides</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'add' ? ' active' : ''; ?>" href="guides?tab=add"><i class="ri-<?php echo $isEdit ? 'pencil' : 'add'; ?>-line align-bottom"></i> <?php echo $isEdit ? 'Edit Guide' : 'Add New<span class="d-none d-sm-inline"> Guide</span>'; ?></a></li>
		</ul>
	</div>

	<?php if ($tab === 'add'): ?>
		<div class="card-body border-top">
			<form method="post" enctype="multipart/form-data" class="row g-3">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'create'; ?>">
				<?php if ($isEdit): ?><input type="hidden" name="id" value="<?php echo (int)($editGuide['id'] ?? $formData['id']); ?>"><?php endif; ?>

				<div class="col-md-8">
					<label class="form-label" for="g-title">Title <span class="text-danger">*</span></label>
					<input type="text" id="g-title" name="title" class="form-control" required maxlength="180" value="<?php echo e($g['title']); ?>">
					<div class="form-text">Shown as the article heading (H1). Write it the way people search, e.g. "How to Clean Gold Jewellery at Home".</div>
				</div>
				<div class="col-md-4">
					<label class="form-label" for="g-slug">Page Address</label>
					<div class="input-group">
						<span class="input-group-text">guides/</span>
						<input type="text" id="g-slug" name="slug" class="form-control" maxlength="200" value="<?php echo e($g['slug']); ?>" placeholder="made from the title">
					</div>
					<?php if ($isEdit && !empty($editGuide['slug'])): ?>
						<div class="form-text"><a href="<?php echo e('../' . guide_url($editGuide)); ?>" target="_blank" rel="noopener">View this guide <i class="ri-external-link-line"></i></a> · Changing the address breaks old links to it.</div>
					<?php endif; ?>
				</div>

				<div class="col-12">
					<label class="form-label" for="g-excerpt">Summary</label>
					<textarea id="g-excerpt" name="excerpt" rows="2" class="form-control"><?php echo e($g['excerpt']); ?></textarea>
					<div class="form-text">One or two sentences shown on the Guides page and under the title.</div>
				</div>

				<div class="col-12">
					<label class="form-label" for="g-body">Article <span class="text-danger">*</span></label>
					<textarea id="g-body" name="body" rows="18" class="form-control font-monospace" style="font-size:13px" required><?php echo e($g['body']); ?></textarea>
					<div class="form-text">Simple HTML: &lt;h2&gt; for sections, &lt;h3&gt; for sub-sections, &lt;p&gt;, &lt;ul&gt;&lt;li&gt;, &lt;ol&gt;, &lt;strong&gt;, &lt;a href="shop/rings"&gt;, &lt;table&gt;. Link to 2–3 related shop pages or guides.</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="g-cover">Cover Image</label>
					<?php if (!empty($editGuide['cover_image'])): ?>
						<div class="mb-2 d-flex align-items-center gap-3">
							<img src="../<?php echo e($editGuide['cover_image']); ?>" class="thumb-preview" alt="Current cover image">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="g-remove-cover">
								<label class="form-check-label" for="g-remove-cover">Remove</label>
							</div>
						</div>
					<?php endif; ?>
					<input type="file" id="g-cover" name="cover_image" accept=".jpg,.jpeg,.png,.webp" class="form-control">
					<div class="form-text">Optional. Wide images work best (e.g. 1200 × 630). Also used for WhatsApp/Facebook previews.</div>
				</div>
				<div class="col-md-3">
					<label class="form-label" for="g-date">Publish Date</label>
					<input type="datetime-local" id="g-date" name="published_at" class="form-control" value="<?php echo e(date('Y-m-d\TH:i', strtotime($g['published_at'] ?: 'now') ?: time())); ?>">
					<div class="form-text">A future date schedules the guide.</div>
				</div>
				<div class="col-md-3 d-flex align-items-center">
					<div class="form-check form-switch mt-3">
						<input class="form-check-input" type="checkbox" role="switch" name="status" value="1" id="g-status" <?php echo !empty($g['status']) ? 'checked' : ''; ?>>
						<label class="form-check-label" for="g-status">Published</label>
					</div>
				</div>

				<div class="col-md-6">
					<label class="form-label" for="g-mt">SEO Title</label>
					<input type="text" id="g-mt" name="meta_title" class="form-control" maxlength="70" value="<?php echo e($g['meta_title']); ?>">
					<div class="form-text">Leave empty to use the title. Aim for 50–60 characters.</div>
				</div>
				<div class="col-md-6">
					<label class="form-label" for="g-md">SEO Description</label>
					<textarea id="g-md" name="meta_description" rows="2" class="form-control" maxlength="170"><?php echo e($g['meta_description']); ?></textarea>
					<div class="form-text">Leave empty to use the summary. Aim for 140–155 characters.</div>
				</div>

				<div class="col-12 d-flex gap-2">
					<button type="submit" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $isEdit ? 'Update Guide' : 'Add Guide'; ?></button>
					<?php if ($isEdit): ?><a href="guides?tab=list" class="btn btn-light">Back to list</a><?php endif; ?>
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
						<input type="search" name="q" class="form-control" placeholder="Search guides..." aria-label="Search guides..." value="<?php echo e($search); ?>">
					</div>
					<button class="btn btn-soft-primary" type="submit">Search</button>
					<?php if ($search !== ''): ?><a href="guides?tab=list" class="btn btn-light">Clear</a><?php endif; ?>
				</form>
				<a href="guides?tab=add" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add Guide</a>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-nowrap align-middle table-sticky-actions">
				<thead><tr><th>Title</th><th>Publish Date</th><th>Published</th><th class="text-end">Actions</th></tr></thead>
				<tbody>
					<?php if (empty($guides)): ?>
						<tr class="empty-row"><td colspan="4">No guides found.</td></tr>
					<?php endif; ?>
					<?php foreach ($guides as $row): ?>
					<tr>
						<td class="fw-medium text-wrap" style="min-width:260px"><?php echo e($row['title']); ?><div class="text-muted small">guides/<?php echo e($row['slug']); ?></div></td>
						<td class="text-muted"><?php echo e(date('j M Y', strtotime($row['published_at']))); ?><?php if (strtotime($row['published_at']) > time()): ?> <span class="badge badge-soft-warning">Scheduled</span><?php endif; ?></td>
						<td>
							<form method="post" class="m-0">
								<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
								<input type="hidden" name="action" value="toggle_status">
								<input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
								<div class="form-check form-switch form-switch-md m-0">
									<input class="form-check-input" type="checkbox" role="switch" data-autosubmit aria-label="Publish <?php echo e($row['title']); ?>" <?php echo $row['status'] ? 'checked' : ''; ?>>
								</div>
								<noscript><button type="submit" class="btn btn-sm btn-light mt-1">Toggle</button></noscript>
							</form>
						</td>
						<td class="text-end">
							<div class="actions">
								<a href="<?php echo e('../' . guide_url($row)); ?>" target="_blank" rel="noopener" class="btn btn-soft-secondary btn-icon" data-bs-toggle="tooltip" title="View" aria-label="View <?php echo e($row['title']); ?>"><i class="ri-external-link-line"></i></a>
								<a href="guides?tab=add&edit=<?php echo (int)$row['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit <?php echo e($row['title']); ?>"><i class="ri-pencil-line"></i></a>
								<form method="post" data-confirm="Delete this guide? This cannot be undone.">
									<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
									<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete <?php echo e($row['title']); ?>"><i class="ri-delete-bin-line"></i></button>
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
				return 'guides?tab=list&page=' . $i . '&q=' . urlencode($search);
			}); ?>
		</div>
		<?php endif; ?>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
