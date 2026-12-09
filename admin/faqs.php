<?php
require_once __DIR__ . '/includes/auth.php';

$errors = [];

// JS validation ke liye saare topics fetch kar rahe hain
$all_topics_stmt = $pdo->query("SELECT id, title FROM faq_categories");
$all_topics_list = $all_topics_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create' || $action === 'update') {
        $title     = trim($_POST['title'] ?? '');
        $questions = $_POST['questions'] ?? [];
        $answers   = $_POST['answers'] ?? [];
        $cat_id    = (int)($_POST['category_id'] ?? 0);

        if ($title === '') {
            $errors[] = 'Topic Title is required.';
        } elseif (empty($questions) || empty($answers)) {
            $errors[] = 'At least one Question and Answer is required.';
        } else {
            // PHP Backend Duplicate Check
            $check_stmt = $pdo->prepare("SELECT id FROM faq_categories WHERE title = ? AND id != ?");
            $check_stmt->execute([$title, $cat_id]);
            
            if ($check_stmt->fetch()) {
                $errors[] = 'This Topic Title already exists. Please choose a different title.';
            } else {
                try {
                    $pdo->beginTransaction();

                    if ($action === 'create') {
                        $pdo->prepare("INSERT INTO faq_categories (title) VALUES (?)")->execute([$title]);
                        $cat_id = $pdo->lastInsertId();
                    } else {
                        $pdo->prepare("UPDATE faq_categories SET title = ? WHERE id = ?")->execute([$title, $cat_id]);
                        // Purane FAQs hata kar naye updated walay daalenge
                        $pdo->prepare("DELETE FROM faqs WHERE category_id = ?")->execute([$cat_id]);
                    }

                    // Q/A pairs insert karna
                    $stmt = $pdo->prepare("INSERT INTO faqs (category_id, question, answer) VALUES (?, ?, ?)");
                    for ($i = 0; $i < count($questions); $i++) {
                        $q = trim($questions[$i]);
                        $a = trim($answers[$i]);
                        if ($q !== '' && $a !== '') {
                            $stmt->execute([$cat_id, $q, $a]);
                        }
                    }

                    $pdo->commit();
                    set_flash('FAQ group saved successfully.');
                    header('Location: faqs?tab=list');
                    exit;

                } catch (Exception $e) {
                    $pdo->rollBack();
                    $errors[] = "Database Error: " . $e->getMessage();
                }
            }
        }
    } elseif ($action === 'delete') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        $pdo->prepare('DELETE FROM faq_categories WHERE id = ?')->execute([$cat_id]);
        set_flash('FAQ group deleted.');
        header('Location: faqs?tab=list');
        exit;
    }
}

$tab = $_GET['tab'] ?? 'list';
if (!in_array($tab, ['list', 'add'])) $tab = 'list';

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editCategory = null;
$editFaqs = [];

if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM faq_categories WHERE id = ?');
    $stmt->execute([$editId]);
    $editCategory = $stmt->fetch();
    
    if ($editCategory) {
        $tab = 'add';
        $stmt = $pdo->prepare('SELECT * FROM faqs WHERE category_id = ? ORDER BY id ASC');
        $stmt->execute([$editId]);
        $editFaqs = $stmt->fetchAll();
    }
}

// Listing Query
$search = trim($_GET['q'] ?? '');
$whereSql = $search !== '' ? 'WHERE c.title LIKE ?' : '';
$params   = $search !== '' ? ["%$search%"] : [];

$stmt = $pdo->prepare("
    SELECT c.*, COUNT(f.id) as total_questions 
    FROM faq_categories c 
    LEFT JOIN faqs f ON c.id = f.category_id 
    $whereSql 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC, c.title ASC
");
$stmt->execute($params);
$topics = $stmt->fetchAll();

$admin_page_title = 'FAQs';
$admin_active = 'faqs';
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
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'list' ? ' active' : ''; ?>" href="faqs?tab=list">View All<span class="d-none d-sm-inline"> FAQs</span></a></li>
			<li class="nav-item"><a class="nav-link<?php echo $tab === 'add' ? ' active' : ''; ?>" href="faqs?tab=add"><i class="ri-<?php echo $editCategory ? 'pencil' : 'add'; ?>-line align-bottom"></i> <?php echo $editCategory ? 'Edit FAQ Group' : 'Add New<span class="d-none d-sm-inline"> FAQ</span>'; ?></a></li>
		</ul>
	</div>

	<?php if ($tab === 'add'): ?>
		<div class="card-body border-top">
			<form method="post">
				<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
				<input type="hidden" name="action" value="<?php echo $editCategory ? 'update' : 'create'; ?>">
				<?php if ($editCategory): ?><input type="hidden" name="category_id" value="<?php echo (int)$editCategory['id']; ?>"><?php endif; ?>

				<div class="mb-4" style="max-width:640px">
					<label class="form-label" for="topic_title">Topic Title <span class="text-danger">*</span></label>
					<input type="text" name="title" id="topic_title" class="form-control" required value="<?php echo e($editCategory['title'] ?? ''); ?>" placeholder='e.g. "The order"'>
					<div id="title_warning" class="text-danger fw-medium fs-13 mt-1" style="display:none;"><i class="ri-error-warning-line align-bottom"></i> This topic already exists. Please choose a different title.</div>
				</div>

				<div id="qa-container">
					<?php if (!empty($editFaqs)): ?>
						<?php foreach ($editFaqs as $idx => $faq): ?>
							<div class="qa-pair">
								<?php if ($idx > 0): ?>
									<button type="button" class="btn btn-soft-danger btn-icon btn-remove" aria-label="Remove this question"><i class="ri-close-line"></i></button>
								<?php endif; ?>
								<div class="mb-3">
									<label class="form-label">Question</label>
									<input type="text" name="questions[]" class="form-control" required value="<?php echo e($faq['question']); ?>">
								</div>
								<div class="mb-3">
									<label class="form-label">Answer</label>
									<textarea name="answers[]" class="form-control" rows="3" required><?php echo e($faq['answer']); ?></textarea>
								</div>
							</div>
						<?php endforeach; ?>
					<?php else: ?>
						<div class="qa-pair">
							<div class="mb-3">
								<label class="form-label">Question</label>
								<input type="text" name="questions[]" class="form-control" required>
							</div>
							<div class="mb-3">
								<label class="form-label">Answer</label>
								<textarea name="answers[]" class="form-control" rows="3" required></textarea>
							</div>
						</div>
					<?php endif; ?>
				</div>

				<button type="button" id="add-qa-btn" class="btn btn-soft-gold mb-4"><i class="ri-add-line align-bottom me-1"></i>Add Another Question</button>

				<div class="d-flex gap-2 border-top pt-3">
					<button type="submit" id="submit_btn" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i><?php echo $editCategory ? 'Update FAQ Group' : 'Save FAQ Group'; ?></button>
					<?php if ($editCategory): ?><a href="faqs?tab=list" class="btn btn-light">Cancel</a><?php endif; ?>
				</div>
			</form>
		</div>

		<script>
			// --- Real-time duplicate title check ---
			const existingTopics = <?php echo json_encode(array_column($all_topics_list, 'title'), JSON_HEX_TAG | JSON_HEX_AMP); ?>;
			const currentTitle = String(<?php echo json_encode($editCategory['title'] ?? '', JSON_HEX_TAG | JSON_HEX_AMP); ?>).toLowerCase();
			const titleInput = document.getElementById('topic_title');
			const warningMsg = document.getElementById('title_warning');
			const submitBtn = document.getElementById('submit_btn');

			titleInput.addEventListener('input', function (e) {
				const typed = e.target.value.trim().toLowerCase();
				// Duplicate = an existing title other than the one being edited
				const isDuplicate = existingTopics.some(t => t.toLowerCase() === typed && typed !== currentTitle);
				warningMsg.style.display = isDuplicate ? 'block' : 'none';
				submitBtn.disabled = isDuplicate;
			});

			// --- Add / remove question blocks ---
			document.getElementById('add-qa-btn').addEventListener('click', function () {
				const pair = document.createElement('div');
				pair.className = 'qa-pair';
				pair.innerHTML = `
					<button type="button" class="btn btn-soft-danger btn-icon btn-remove" aria-label="Remove this question"><i class="ri-close-line"></i></button>
					<div class="mb-3">
						<label class="form-label">Question</label>
						<input type="text" name="questions[]" class="form-control" required>
					</div>
					<div class="mb-3">
						<label class="form-label">Answer</label>
						<textarea name="answers[]" class="form-control" rows="3" required></textarea>
					</div>
				`;
				document.getElementById('qa-container').appendChild(pair);
				pair.querySelector('input').focus();
			});

			document.getElementById('qa-container').addEventListener('click', function (e) {
				const btn = e.target.closest('.btn-remove');
				if (btn) btn.closest('.qa-pair').remove();
			});
		</script>

	<?php else: ?>
		<div class="card-body border-top">
			<div class="toolbar mb-0">
				<form method="get" class="d-flex gap-2 flex-grow-1 flex-wrap">
					<input type="hidden" name="tab" value="list">
					<div class="search-box">
						<i class="ri-search-line search-icon"></i>
						<input type="search" name="q" class="form-control" placeholder="Search topics..." aria-label="Search topics..." value="<?php echo e($search); ?>">
					</div>
					<button class="btn btn-soft-primary" type="submit">Search</button>
					<?php if ($search !== ''): ?><a href="faqs?tab=list" class="btn btn-light">Clear</a><?php endif; ?>
				</form>
				<a href="faqs?tab=add" class="btn btn-primary"><i class="ri-add-line align-bottom me-1"></i>Add FAQ Group</a>
			</div>
		</div>

		<div class="table-responsive">
			<table class="table table-hover table-nowrap align-middle table-sticky-actions">
				<thead><tr><th>Topic Title</th><th>Total Questions</th><th class="text-end">Actions</th></tr></thead>
				<tbody>
					<?php if (empty($topics)): ?>
						<tr class="empty-row"><td colspan="3">No FAQs found.</td></tr>
					<?php endif; ?>
					<?php foreach ($topics as $t): ?>
					<tr>
						<td class="fw-medium"><?php echo e($t['title']); ?></td>
						<td><span class="badge badge-soft-primary"><?php echo (int)$t['total_questions']; ?> Question<?php echo (int)$t['total_questions'] === 1 ? '' : 's'; ?></span></td>
						<td class="text-end">
							<div class="actions">
								<a href="faqs?tab=add&edit=<?php echo (int)$t['id']; ?>" class="btn btn-soft-primary btn-icon" data-bs-toggle="tooltip" title="Edit" aria-label="Edit <?php echo e($t['title']); ?>"><i class="ri-pencil-line"></i></a>
								<form method="post" data-confirm="Are you sure? This will delete the topic AND all its questions.">
									<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
									<input type="hidden" name="action" value="delete">
									<input type="hidden" name="category_id" value="<?php echo (int)$t['id']; ?>">
									<button type="submit" class="btn btn-soft-danger btn-icon" data-bs-toggle="tooltip" title="Delete" aria-label="Delete <?php echo e($t['title']); ?>"><i class="ri-delete-bin-line"></i></button>
								</form>
							</div>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
