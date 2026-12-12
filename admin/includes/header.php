<?php
/**
 * Admin layout: <head>, topbar, sidebar and the page-title box.
 * Expects $admin_page_title and $admin_active (menu key) to be set before
 * including this file. Must be included AFTER admin/includes/auth.php.
 * admin/includes/footer.php closes everything this file opens.
 */
require_once __DIR__ . '/ui.php';

$admin_active = $admin_active ?? '';
$admin_page_title = $admin_page_title ?? '';
$flashMsg = flash();

// Counts shown as badges in the sidebar.
$navPendingReviews = (int)$pdo->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn();
$navUnreadMessages = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();

$adminMenu = [
    ['title' => 'Main'],
    ['key' => 'dashboard',    'href' => './',               'icon' => 'ri-dashboard-2-line',     'label' => 'Dashboard'],
    ['title' => 'Catalog'],
    ['key' => 'products',     'href' => 'products',         'icon' => 'ri-shopping-bag-3-line',  'label' => 'Products'],
    ['key' => 'categories',   'href' => 'categories',       'icon' => 'ri-folders-line',         'label' => 'Categories'],
    ['key' => 'types',        'href' => 'types',            'icon' => 'ri-price-tag-3-line',     'label' => 'Materials (Types)'],
    ['title' => 'Customers'],
    ['key' => 'reviews',      'href' => 'reviews',          'icon' => 'ri-star-smile-line',      'label' => 'Reviews',          'badge' => $navPendingReviews],
    ['key' => 'testimonials', 'href' => 'testimonials',     'icon' => 'ri-chat-quote-line',      'label' => 'Testimonials'],
    ['key' => 'contact',      'href' => 'contact-messages', 'icon' => 'ri-mail-line',            'label' => 'Contact Messages', 'badge' => $navUnreadMessages],
    ['key' => 'subscribers',  'href' => 'subscribers',      'icon' => 'ri-user-heart-line',      'label' => 'Subscribers'],
    ['key' => 'customer-export', 'href' => 'customer-export', 'icon' => 'ri-file-download-line', 'label' => 'Export Customer Data'],
    ['title' => 'Content'],
    ['key' => 'faqs',         'href' => 'faqs',             'icon' => 'ri-question-answer-line', 'label' => 'FAQs'],
    ['key' => 'guides',       'href' => 'guides',           'icon' => 'ri-book-open-line',       'label' => 'Guides'],
    ['title' => 'System'],
    ['key' => 'settings',     'href' => 'settings',         'icon' => 'ri-settings-3-line',      'label' => 'Settings'],
    ['key' => '',             'href' => '../',              'icon' => 'ri-external-link-line',   'label' => 'View Website', 'target' => '_blank'],
    ['key' => '',             'href' => 'logout',           'icon' => 'ri-logout-box-r-line',    'label' => 'Logout'],
];

$adminName = admin_name();
$adminInitials = strtoupper(function_exists('mb_substr') ? mb_substr($adminName, 0, 1) : substr($adminName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en" data-sidebar-size="lg">
<head>
	<meta charset="UTF-8">
	<title><?php echo e($admin_page_title ?: 'Admin'); ?> | ZevarSazi Admin</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<link rel="icon" type="image/png" href="../media/favicon.png">
	<script>
		// Set the sidebar size before the page paints (no layout jump).
		(function () {
			var w = window.innerWidth, size = 'lg';
			try {
				if (w > 1025) size = localStorage.getItem('zs-admin-sidebar') === 'sm' ? 'sm' : 'lg';
				else if (w > 767) size = 'sm';
			} catch (e) {}
			document.documentElement.setAttribute('data-sidebar-size', size);
		})();
	</script>
	<link rel="stylesheet" href="../libs/google-fonts/fonts.css?v=<?php echo asset_version('libs/google-fonts/fonts.css'); ?>">
	<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css?v=<?php echo asset_version('admin/assets/vendor/bootstrap/bootstrap.min.css'); ?>">
	<link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css?v=<?php echo asset_version('admin/assets/vendor/remixicon/remixicon.css'); ?>">
	<link rel="stylesheet" href="assets/admin.css?v=<?php echo asset_version('admin/assets/admin.css'); ?>">
</head>
<body>
<div id="layout-wrapper">

	<!-- ========== Topbar ========== -->
	<header id="page-topbar">
		<div class="navbar-header">
			<div class="d-flex align-items-center">
				<button type="button" class="topnav-hamburger" id="topnav-hamburger-icon" aria-label="Toggle menu" aria-controls="app-menu" aria-expanded="true">
					<span class="hamburger-icon"><span></span><span></span><span></span></span>
				</button>
				<a href="./" class="topbar-brand">Zevar<span>Sazi</span></a>
			</div>

			<div class="d-flex align-items-center gap-1">
				<a href="../" target="_blank" rel="noopener" class="btn btn-topbar" data-bs-toggle="tooltip" data-bs-placement="bottom" title="View website" aria-label="View website">
					<i class="ri-external-link-line"></i>
				</a>
				<div class="dropdown topbar-user">
					<button type="button" class="btn d-flex align-items-center" id="page-header-user-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
						<span class="user-avatar"><?php echo e($adminInitials); ?></span>
						<span class="text-start ms-2 d-none d-md-block">
							<span class="d-block user-name-text"><?php echo e($adminName); ?></span>
							<span class="d-block user-name-sub-text">Administrator</span>
						</span>
						<i class="ri-arrow-down-s-line ms-1 d-none d-md-inline"></i>
					</button>
					<div class="dropdown-menu dropdown-menu-end">
						<h6 class="dropdown-header">Welcome, <?php echo e($adminName); ?>!</h6>
						<a class="dropdown-item" href="settings"><i class="ri-settings-3-line me-2"></i>Settings</a>
						<a class="dropdown-item" href="../" target="_blank" rel="noopener"><i class="ri-external-link-line me-2"></i>View Website</a>
						<div class="dropdown-divider"></div>
						<a class="dropdown-item" href="logout"><i class="ri-logout-box-r-line me-2"></i>Logout</a>
					</div>
				</div>
			</div>
		</div>
	</header>

	<!-- ========== Sidebar ========== -->
	<div class="app-menu" id="app-menu">
		<div class="navbar-brand-box">
			<a href="./" class="logo">
				<span class="logo-lg">Zevar<span>Sazi</span></span>
				<span class="logo-sm">Z<span>S</span></span>
			</a>
		</div>
		<nav class="sidebar-scroll" aria-label="Admin menu">
			<ul class="navbar-nav" id="navbar-nav">
				<?php foreach ($adminMenu as $item): ?>
					<?php if (isset($item['title'])): ?>
						<li class="menu-title"><span><?php echo e($item['title']); ?></span></li>
					<?php else: ?>
						<?php $isActive = $item['key'] !== '' && $item['key'] === $admin_active; ?>
						<li class="nav-item">
							<a class="nav-link<?php echo $isActive ? ' active' : ''; ?>" href="<?php echo e($item['href']); ?>"<?php echo isset($item['target']) ? ' target="' . e($item['target']) . '" rel="noopener"' : ''; ?><?php echo $isActive ? ' aria-current="page"' : ''; ?>>
								<i class="<?php echo e($item['icon']); ?>"></i>
								<span class="menu-label"><?php echo e($item['label']); ?></span>
								<?php if (!empty($item['badge'])): ?>
									<span class="menu-badge" title="<?php echo (int)$item['badge']; ?> new"><?php echo (int)$item['badge']; ?></span>
								<?php endif; ?>
							</a>
						</li>
					<?php endif; ?>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
	<div class="vertical-overlay" id="vertical-overlay"></div>

	<!-- ========== Page content ========== -->
	<div class="main-content">
		<div class="page-content">
			<div class="container-fluid">

				<div class="page-title-box">
					<h1 class="page-title"><?php echo e($admin_page_title); ?></h1>
					<ol class="breadcrumb m-0">
						<li class="breadcrumb-item"><a href="./">Admin</a></li>
						<?php if ($admin_active !== 'dashboard'): ?>
							<li class="breadcrumb-item active" aria-current="page"><?php echo e($admin_page_title); ?></li>
						<?php endif; ?>
					</ol>
				</div>

				<?php if (!empty($_SESSION['admin_weak_password']) && $admin_active !== 'settings'): ?>
					<div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
						<i class="ri-shield-keyhole-line fs-5 lh-1"></i>
						<div><strong>Your admin password is weak and easy to guess.</strong> Please <a href="settings#password" class="alert-link">change it now</a> to protect your shop.</div>
					</div>
				<?php endif; ?>

				<?php if ($flashMsg): ?>
					<?php $isError = $flashMsg['type'] === 'error'; ?>
					<div class="alert alert-<?php echo $isError ? 'danger' : 'success'; ?> alert-dismissible fade show d-flex align-items-start gap-2" role="alert">
						<i class="<?php echo $isError ? 'ri-error-warning-line' : 'ri-checkbox-circle-line'; ?> fs-5 lh-1"></i>
						<div><?php echo e($flashMsg['message']); ?></div>
						<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
					</div>
				<?php endif; ?>
