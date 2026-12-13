<?php
/**
 * Shared header include.
 * Expects (optionally) the following variables to be set before including:
 *   $page_title_html   - HTML for <title> tag
 *   $body_class        - extra class(es) for <body> (e.g. "home")
 *   $active_menu       - 'home' | 'shop' | 'bridal' | 'services' | 'guides' | 'about' | 'contact'
 * plus the SEO variables described in includes/seo.php.
 */
if (!isset($pdo)) {
    require_once __DIR__ . '/config.php';
    require_once __DIR__ . '/functions.php';
}
require_once __DIR__ . '/seo.php';
$active_menu = $active_menu ?? '';
$body_class  = $body_class ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<!-- All relative links/assets resolve from the site root, so clean URLs
	     like product/gold-ring work at any depth. -->
	<base href="<?php echo e(BASE_PATH); ?>">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
<?php render_seo_head(); ?>

	<link rel="shortcut icon" type="image/x-icon" href="media/favicon.png">

	<link rel="stylesheet" href="libs/bootstrap/css/bootstrap.min.css" type="text/css">
	<link rel="stylesheet" href="libs/feather-font/css/iconfont.css" type="text/css">
	<link rel="stylesheet" href="libs/icomoon-font/css/icomoon.css" type="text/css">
	<link rel="stylesheet" href="libs/font-awesome/css/font-awesome.css" type="text/css">
	<link rel="stylesheet" href="libs/wpbingofont/css/wpbingofont.css" type="text/css">
	<link rel="stylesheet" href="libs/elegant-icons/css/elegant.css" type="text/css">
	<link rel="stylesheet" href="libs/slick/css/slick.css" type="text/css">
	<link rel="stylesheet" href="libs/slick/css/slick-theme.css" type="text/css">
	<link rel="stylesheet" href="libs/mmenu/css/mmenu.min.css" type="text/css">
	<link rel="stylesheet" href="libs/lenis/lenis.css" type="text/css">

	<link rel="stylesheet" href="assets/css/app.css?v=<?php echo asset_version('assets/css/app.css'); ?>" type="text/css">
	<link rel="stylesheet" href="assets/css/responsive.css?v=<?php echo asset_version('assets/css/responsive.css'); ?>" type="text/css">
	<link rel="stylesheet" href="assets/css/custom.css?v=<?php echo asset_version('assets/css/custom.css'); ?>" type="text/css">

	<link rel="preload" href="libs/google-fonts/lato-400-latin.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="preload" href="libs/google-fonts/cinzel-400-900-latin.woff2" as="font" type="font/woff2" crossorigin>
	<link rel="stylesheet" href="libs/google-fonts/fonts.css?v=<?php echo asset_version('libs/google-fonts/fonts.css'); ?>" type="text/css">
</head>

<body class="<?php echo e($body_class); ?>">
	<div id="page" class="hfeed page-wrapper">
		<header id="site-header" class="site-header header-v2 ">
			<div class="header-mobile">
				<div class="section-padding">
					<div class="section-container large">
						<div class="row">
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-3 col-3 header-left">
								<div class="navbar-header">
									<button type="button" id="show-megamenu" class="navbar-toggle"></button>
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-6 col-6 header-center">
								<div class="site-logo">
									<a href="./">
										<img width="134" height="100" src="media/logo-header.png" alt="ZevarSazi – gold and diamond jewellery, Karachi" />
									</a>
								</div>
							</div>
							<div class="col-xl-4 col-lg-4 col-md-4 col-sm-3 col-3 header-right">
								<div class="search-box">
									<div class="zs-search-icon" id="zs-search-toggle" role="button" tabindex="0" aria-label="Open search" aria-controls="zs-search-overlay"><i class="icon-search" aria-hidden="true"></i></div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<div class="header-desktop">
				<div class="header-wrapper">
					<div class="section-padding">
						<div class="section-container large p-l-r">
							<div class="row">
								<div class="col-xl-2 col-lg-2 col-md-12 col-sm-12 col-12 header-left">
									<div class="header-page-link">
										<div class="search-box">
											<div class="zs-search-icon" id="zs-search-toggle-desktop" role="button" tabindex="0" aria-label="Open search" aria-controls="zs-search-overlay"><i class="icon-search" aria-hidden="true"></i></div>
										</div>
									</div>
								</div>

								<div class="col-xl-8 col-lg-8 col-md-12 col-sm-12 col-12 header-center">
									<div class="site-navigation left">
										<nav>
											<ul class="menu">
												<li class="level-0 menu-item menu-item-has-children <?php echo $active_menu === 'shop' ? 'current-menu-item' : ''; ?>">
													<a href="shop"><span class="menu-item-text">Shop</span></a>
													<ul class="sub-menu">
														<li class="level-1 menu-item"><a href="shop"><span class="menu-item-text">All Jewellery</span></a></li>
														<?php foreach (get_categories() as $navCat): ?>
														<li class="level-1 menu-item"><a href="<?php echo e(category_url($navCat)); ?>"><span class="menu-item-text"><?php echo e($navCat['name']); ?></span></a></li>
														<?php endforeach; ?>
														<li class="level-1 menu-item"><a href="mens-jewellery"><span class="menu-item-text">Men's Jewellery</span></a></li>
													</ul></li>
												<li class="level-0 menu-item <?php echo $active_menu === 'bridal' ? 'current-menu-item' : ''; ?>">
													<a href="bridal-jewellery"><span class="menu-item-text">Bridal</span></a>
												</li>
												<li class="level-0 menu-item menu-item-has-children <?php echo $active_menu === 'services' ? 'current-menu-item' : ''; ?>">
													<a href="custom-jewellery"><span class="menu-item-text">Services</span></a>
													<ul class="sub-menu">
														<li class="level-1 menu-item"><a href="custom-jewellery"><span class="menu-item-text">Custom Jewellery</span></a></li>
														<li class="level-1 menu-item"><a href="jewellery-repair"><span class="menu-item-text">Repair &amp; Restoration</span></a></li>
													</ul></li>
											</ul>
										</nav>
									</div>

									<div class="site-logo">
										<a href="./">
											<img width="134" height="100" src="media/logo-header.png" alt="ZevarSazi – gold and diamond jewellery, Karachi" />
										</a>
									</div>

									<div class="site-navigation right">
										<nav>
											<ul class="menu">
												<li class="level-0 menu-item <?php echo $active_menu === 'guides' ? 'current-menu-item' : ''; ?>">
													<a href="guides"><span class="menu-item-text">Guides</span></a>
												</li>
												<li class="level-0 menu-item <?php echo $active_menu === 'about' ? 'current-menu-item' : ''; ?>">
													<a href="about"><span class="menu-item-text">About</span></a>
												</li>
												<li class="level-0 menu-item <?php echo $active_menu === 'contact' ? 'current-menu-item' : ''; ?>">
													<a href="contact"><span class="menu-item-text">Contact</span></a>
												</li>
											</ul>
										</nav>
									</div>

									<!-- Complete menu (hidden visually, used as the data source for the
									     mobile off-canvas drawer so every page link is available there). -->
									<nav id="main-navigation" class="zs-mobile-menu-source">
										<ul id="menu-main-menu" class="menu">
											<li class="level-0 menu-item <?php echo $active_menu === 'home' ? 'current-menu-item' : ''; ?>">
												<a href="./"><span class="menu-item-text">Home</span></a>
											</li>
											<li class="level-0 menu-item menu-item-has-children <?php echo $active_menu === 'shop' ? 'current-menu-item' : ''; ?>">
												<a href="shop"><span class="menu-item-text">Shop</span></a>
												<ul class="sub-menu">
													<li class="level-1 menu-item"><a href="shop"><span class="menu-item-text">All Jewellery</span></a></li>
													<?php foreach (get_categories() as $navCat): ?>
													<li class="level-1 menu-item"><a href="<?php echo e(category_url($navCat)); ?>"><span class="menu-item-text"><?php echo e($navCat['name']); ?></span></a></li>
													<?php endforeach; ?>
													<li class="level-1 menu-item"><a href="mens-jewellery"><span class="menu-item-text">Men's Jewellery</span></a></li>
												</ul></li>
											<li class="level-0 menu-item <?php echo $active_menu === 'bridal' ? 'current-menu-item' : ''; ?>">
												<a href="bridal-jewellery"><span class="menu-item-text">Bridal</span></a>
											</li>
											<li class="level-0 menu-item menu-item-has-children <?php echo $active_menu === 'services' ? 'current-menu-item' : ''; ?>">
												<a href="custom-jewellery"><span class="menu-item-text">Services</span></a>
												<ul class="sub-menu">
													<li class="level-1 menu-item"><a href="custom-jewellery"><span class="menu-item-text">Custom Jewellery</span></a></li>
													<li class="level-1 menu-item"><a href="jewellery-repair"><span class="menu-item-text">Repair &amp; Restoration</span></a></li>
												</ul></li>
											<li class="level-0 menu-item <?php echo $active_menu === 'guides' ? 'current-menu-item' : ''; ?>">
												<a href="guides"><span class="menu-item-text">Guides</span></a>
											</li>
											<li class="level-0 menu-item <?php echo $active_menu === 'about' ? 'current-menu-item' : ''; ?>">
												<a href="about"><span class="menu-item-text">About</span></a>
											</li>
											<li class="level-0 menu-item <?php echo $active_menu === 'contact' ? 'current-menu-item' : ''; ?>">
												<a href="contact"><span class="menu-item-text">Contact</span></a>
											</li>
										</ul>
									</nav>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</header>

		<!-- Search overlay: opens on click of the search icon, shows live results -->
		<div class="search-overlay" id="zs-search-overlay" role="dialog" aria-modal="true" aria-label="Search jewellery">
			<div class="zs-search-backdrop" aria-hidden="true"></div>
			<div class="wrapper-search">
				<button type="button" class="zs-search-close" id="zs-search-close" aria-label="Close search">
					<svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 5l14 14M19 5L5 19" stroke="currentColor" stroke-width="2" stroke-linecap="round" fill="none"/></svg>
				</button>
				<form role="search" method="get" class="search-from ajax-search" action="shop" id="zs-search-form">
					<div class="search-box">
						<button id="searchsubmit" class="btn" type="submit">
							<i class="icon-search"></i>
						</button>
						<input type="text" autocomplete="off" value="" name="search" id="zs-search-input" class="input-search s" placeholder="Search jewellery..." aria-label="Search jewellery">
						<div class="content-menu_search">
							<label id="zs-search-label">Top Picks</label>
							<ul id="zs-search-results" class="menu"></ul>
							<div id="zs-search-viewall" style="margin-top:15px;display:none;">
								<a href="#" id="zs-search-viewall-link" class="shop-order-btn" style="display:inline-block;">View All Results</a>
							</div>
						</div>
					</div>
				</form>
			</div>
		</div>

		<div class="back-top button-show">
			<i class="arrow_carrot-up"></i>
		</div>

		<div id="site-main" class="site-main">
			<div id="main-content" class="main-content">
				<div id="primary" class="content-area">
