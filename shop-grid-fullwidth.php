<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

/**
 * One template for every product listing:
 *   /shop                      all jewellery (filters + search)
 *   /shop/<category-slug>      a category page, e.g. shop/earrings
 *   /shop/<material>-jewellery a material page, e.g. shop/gold-jewellery
 *   /bridal-jewellery          bridal collection (includes/landing/bridal-jewellery.php)
 *   /mens-jewellery            men's collection (includes/landing/mens-jewellery.php)
 */

/** 301 to a site-relative path. */
function shop_redirect($path) {
    header('Location: ' . url($path, true), true, 301);
    exit;
}

// ---- Read filters from query string ----
$selectedCategories = isset($_GET['category']) ? array_slice(array_values(array_unique(array_filter(array_map('intval', array_filter((array)$_GET['category'], 'is_scalar'))))), 0, 50) : [];
$selectedTypes      = isset($_GET['type']) ? array_slice(array_values(array_unique(array_filter(array_map('intval', array_filter((array)$_GET['type'], 'is_scalar'))))), 0, 50) : [];
$searchQuery        = normalize_search(input_str($_GET, 'search', 200));
$page    = min(1000, max(1, (int)input_str($_GET, 'page', 10)));
$perPage = (int)get_setting('products_per_page', 12);
if ($perPage <= 0) $perPage = 12;
$perPage = min($perPage, 100);

$collectionSlug = input_str($_GET, 'collection', 190);
$landingSlug    = input_str($_GET, 'landing', 190);

// ---- What kind of listing is this? ----
$listing = [
    'path'        => 'shop',
    'heading'     => 'Our Jewellery Collection',
    'title'       => 'Gold, Diamond & Silver Jewellery Collection | ZevarSazi',
    'description' => 'Browse gold, diamond and silver jewellery handcrafted in our Karachi workshop since 1970: bridal sets, necklace sets, earrings, rings and bangles, at manufacturer prices.',
    'intro'       => '<p>Every piece in our collection is made to order in our own workshop in Saddar, Karachi, in 21K, 22K or 24K gold, with natural diamonds and stones where you want them. Choose a design as shown, or ask us to change it.</p>',
    'content'     => '<h2>How ordering works</h2>
<p>Found a design you like? Tap "Order on WhatsApp" on the product page. We will confirm the karat, weight, stones and the price at the day\'s gold rate, and start crafting once everything is final. Most pieces are ready in 3 to 5 working days. Read <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced</a>, or see our <a href="custom-jewellery">custom jewellery</a> service if you have your own design in mind.</p>',
    'crumb'       => null,
    'active_menu' => 'shop',
    'faqs'        => [],
    'show_category_filter' => true,
    'show_type_filter'     => true,
];
$fixedFilters = [];

if ($landingSlug !== '') {
    $file = __DIR__ . '/includes/landing/' . basename($landingSlug) . '.php';
    if (!in_array($landingSlug, ['bridal-jewellery', 'mens-jewellery'], true) || !is_file($file)) {
        $collectionNotFound = true;
    } else {
        $data = require $file;
        $listing = array_merge($listing, [
            'path'        => $landingSlug,
            'heading'     => $data['heading'],
            'title'       => $data['title'],
            'description' => $data['description'],
            'intro'       => $data['intro'],
            'content'     => $data['content'],
            'crumb'       => $data['breadcrumb'],
            'active_menu' => $data['active_menu'],
            'faqs'        => $data['faqs'],
        ]);
        $fixedFilters = $data['filters'];
    }
} elseif ($collectionSlug !== '') {
    if ($collectionSlug === BRIDAL_CATEGORY_SLUG) shop_redirect('bridal-jewellery');
    $collection = find_collection($collectionSlug);
    if (!$collection) {
        $collectionNotFound = true;
    } else {
        $row = $collection['row'];
        $isCategory = $collection['kind'] === 'category';
        $path = $isCategory ? category_url($row) : type_url($row);
        // Send old spellings (e.g. shop/gold) to the one address.
        if (rawurldecode($path) !== 'shop/' . $collectionSlug) shop_redirect($path);
        $heading = $row['heading'] ?: ($isCategory ? $row['name'] : $row['name'] . ' Jewellery');
        $listing = array_merge($listing, [
            'path'        => $path,
            'heading'     => $heading,
            'title'       => $row['meta_title'] ?: ($heading . ' | ZevarSazi'),
            'description' => $row['meta_description'] ?: meta_text($row['intro'] ?? ''),
            'intro'       => $row['intro'] ? '<p>' . nl2br(e($row['intro'])) . '</p>' : '',
            'content'     => (string)($row['content'] ?? ''),
            'crumb'       => $isCategory ? $row['name'] : $heading,
            'show_category_filter' => !$isCategory,
            'show_type_filter'     => $isCategory,
        ]);
        if ($isCategory) $fixedFilters['category'] = [(int)$row['id']];
        else $fixedFilters['type'] = [(int)$row['id']];
    }
} else {
    // Old filter links (shop?category[]=3) -> the category's own page.
    $onlyParams = array_diff(array_keys($_GET), ['category', 'type', 'page']);
    if (empty($onlyParams) && $page === 1) {
        if (count($selectedCategories) === 1 && empty($selectedTypes) && ($c = get_category_by_id($selectedCategories[0]))) {
            shop_redirect(category_url($c));
        }
        if (count($selectedTypes) === 1 && empty($selectedCategories) && ($t = get_type_by_id($selectedTypes[0]))) {
            shop_redirect(type_url($t));
        }
    }
}

if (!empty($collectionNotFound)) {
    http_response_code(404);
    $page_title_html = 'Page Not Found | ZevarSazi';
    $meta_robots = 'noindex,follow';
    $canonical_path = null;
    $active_menu = 'shop';
    require __DIR__ . '/includes/header.php';
    echo '<div id="content" class="site-content" role="main"><div class="section-padding"><div class="section-container p-l-r text-center zs-not-found"><h1>Page not found</h1><p>This collection does not exist. <a href="shop">Browse all jewellery</a>.</p></div></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

// Fixed filters of the page are combined with the shopper's own filter choices.
$queryFilters = [
    'category' => $fixedFilters['category'] ?? $selectedCategories,
    'type'     => $fixedFilters['type'] ?? $selectedTypes,
    'search'   => $searchQuery,
    'bridal'   => !empty($fixedFilters['bridal']),
    'audience' => $fixedFilters['audience'] ?? [],
];

$result   = get_products($queryFilters, $page, $perPage);
$products = $result['items'];
$reviewStats = get_review_stats_bulk(array_column($products, 'id'));
$total    = $result['total'];
$totalPages = (int)ceil($total / $perPage);

$categories = get_categories();
$types      = get_types();
$pagePath   = $listing['path'];
$hasShopperFilters = !empty($searchQuery)
    || ($listing['show_category_filter'] && !empty($selectedCategories))
    || ($listing['show_type_filter'] && !empty($selectedTypes));

// ---- SEO ----
$page_title_html  = e($listing['title'] . ($page > 1 ? ' – Page ' . $page : ''));
$meta_description = $listing['description'];
$canonical_path   = $pagePath === 'shop' ? 'shop' : $pagePath;
if ($page > 1) $canonical_path .= '?page=' . $page;
// Filtered and search views are useful for shoppers but not as separate Google results.
$meta_robots      = $hasShopperFilters ? 'noindex,follow' : 'index,follow';

$crumbs = [['Home', ''], ['Shop', 'shop']];
if ($listing['crumb'] !== null) $crumbs[] = [$listing['crumb'], $pagePath];
$schema_items = [breadcrumb_schema($crumbs)];
if (!empty($listing['faqs']) && $page === 1) $schema_items[] = faq_schema($listing['faqs']);

$body_class  = 'shop';
$active_menu = $listing['active_menu'];
require __DIR__ . '/includes/header.php';
?>
<div id="title" class="page-title">
    <div class="section-container">
        <div class="content-title-heading">
            <h1 class="text-title-heading"><?php echo e($listing['heading']); ?></h1>
        </div>
        <div class="breadcrumbs">
            <a href="./">Home</a><span class="delimiter"></span><?php if ($listing['crumb'] !== null): ?><a href="shop">Shop</a><span class="delimiter"></span><?php echo e($listing['crumb']); ?><?php else: ?>Shop<?php endif; ?>
        </div>
    </div>
</div>

<div id="content" class="site-content" role="main">
    <div class="section-padding">
        <div class="section-container p-l-r">
            <div class="row">
                <div class="col-xl-12 col-lg-12 col-md-12 col-12">

                    <?php if ($listing['intro'] !== '' && $page === 1 && !$hasShopperFilters): ?>
                    <div class="zs-collection-intro"><?php echo safe_html($listing['intro']); ?></div>
                    <?php endif; ?>

                    <form method="get" id="filter-form">
                    <?php if ($searchQuery !== ''): ?><input type="hidden" name="search" value="<?php echo e($searchQuery); ?>"><?php endif; ?>
                    <div class="products-topbar clearfix">
                        <div class="products-topbar-left">
                            <div class="products-count">
                                <?php if ($total > 0): ?>
                                    Showing <?php echo count($products); ?> of <?php echo $total; ?> results
                                <?php else: ?>
                                    No products found
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="products-topbar-right">

                            <?php if ($listing['show_category_filter']): ?>
                            <div class="products-sort dropdown">
                                <span class="sort-toggle dropdown-toggle" data-toggle="dropdown" aria-expanded="true">Categories</span>
                                <ul class="sort-list dropdown-menu" x-placement="bottom-start">
                                    <?php foreach ($categories as $cat): ?>
                                    <li>
                                        <label>
                                            <input type="checkbox" name="category[]" value="<?php echo (int)$cat['id']; ?>" onchange="document.getElementById('filter-form').submit()" <?php echo in_array($cat['id'], $selectedCategories) ? 'checked' : ''; ?>>
                                            <?php echo e($cat['name']); ?>
                                        </label>
                                    </li>
                                    <?php endforeach; ?>
                                    <?php if (empty($categories)): ?>
                                    <li><span style="color:var(--zs-muted);">No categories yet</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>

                            <?php endif; ?>

                            <?php if ($listing['show_type_filter']): ?>
                            <div class="products-sort dropdown">
                                <span class="sort-toggle dropdown-toggle" data-toggle="dropdown" aria-expanded="true">Material</span>
                                <ul class="sort-list dropdown-menu" x-placement="bottom-start">
                                    <?php foreach ($types as $tp): ?>
                                    <li>
                                        <label>
                                            <input type="checkbox" name="type[]" value="<?php echo (int)$tp['id']; ?>" onchange="document.getElementById('filter-form').submit()" <?php echo in_array($tp['id'], $selectedTypes) ? 'checked' : ''; ?>>
                                            <?php echo e($tp['name']); ?>
                                        </label>
                                    </li>
                                    <?php endforeach; ?>
                                    <?php if (empty($types)): ?>
                                    <li><span style="color:var(--zs-muted);">No materials yet</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                            <?php endif; ?>

                            <ul class="layout-toggle nav nav-tabs">
                                <li class="nav-item">
                                    <a class="layout-grid nav-link active" data-toggle="tab" href="#layout-grid" role="tab" aria-label="Grid view" title="Grid view"><span class="icon-column"><span class="layer first"><span></span><span></span><span></span></span><span class="layer middle"><span></span><span></span><span></span></span><span class="layer last"><span></span><span></span><span></span></span></span></a>
                                </li>
                                <li class="nav-item">
                                    <a class="layout-list nav-link" data-toggle="tab" href="#layout-list" role="tab" aria-label="List view" title="List view"><span class="icon-column"><span class="layer first"><span></span><span></span></span><span class="layer middle"><span></span><span></span></span><span class="layer last"><span></span><span></span><span></span></span></span></a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    </form>

                    <?php if ($searchQuery !== ''): ?>
                    <div class="active-filters">
                        <span class="tag">Search: "<?php echo e($searchQuery); ?>" <a href="<?php echo e(pagination_url(1, ['search' => null], $pagePath)); ?>">&times;</a></span>
                    </div>
                    <?php endif; ?>

                    <?php $shownCats = $listing['show_category_filter'] ? $selectedCategories : []; $shownTypes = $listing['show_type_filter'] ? $selectedTypes : []; ?>
                    <?php if (!empty($shownCats) || !empty($shownTypes)): ?>
                    <div class="active-filters">
                        <?php foreach ($shownCats as $cid): ?>
                            <span class="tag"><?php echo e(get_category_name($cid)); ?> <a href="<?php echo e(pagination_url(1, ['category' => array_values(array_diff($selectedCategories, [$cid]))], $pagePath)); ?>">&times;</a></span>
                        <?php endforeach; ?>
                        <?php foreach ($shownTypes as $tid): ?>
                            <span class="tag"><?php echo e(get_type_name($tid)); ?> <a href="<?php echo e(pagination_url(1, ['type' => array_values(array_diff($selectedTypes, [$tid]))], $pagePath)); ?>">&times;</a></span>
                        <?php endforeach; ?>
                        <a href="<?php echo e(url($pagePath)); ?>" style="font-size:12px;color:var(--zs-accent-text);">Clear all</a>
                    </div>
                    <?php endif; ?>

                    <div class="tab-content">
                        <!-- GRID VIEW -->
                        <div class="tab-pane fade show active" id="layout-grid" role="tabpanel">
                            <div class="products-list grid">
                                <div class="row">
                                    <?php if (empty($products)): ?>
                                        <div class="col-12"><p class="no-reviews-msg">No products match your selection yet. Please check back soon.</p></div>
                                    <?php endif; ?>
                                    <?php foreach ($products as $p):
                                        $stats = $reviewStats[(int)$p['id']];
                                        $onSale = has_sale($p);
                                        $discount = $onSale ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
                                        $popupAttr = product_popup_attr($p, $stats);
                                    ?>
                                    <div class="col-xl-3 col-lg-4 col-md-4 col-sm-6">
                                        <div class="products-entry clearfix product-wapper">
                                            <div class="products-thumb">
                                                <div class="product-lable">
                                                    <?php if ($onSale): ?><div class="onsale">-<?php echo $discount; ?>%</div><?php endif; ?>
                                                    <?php if ($p['is_hot']): ?><div class="hot">Hot</div><?php endif; ?>
                                                </div>
                                                <div class="product-thumb-hover border">
                                                    <a href="<?php echo e(product_url($p)); ?>">
                                                        <img width="600" height="600" src="<?php echo e(product_img($p['main_image'])); ?>" class="post-image" alt="<?php echo e($p['name']); ?>">
                                                        <img width="600" height="600" src="<?php echo e(product_img($p['hover_image'] ?: $p['main_image'])); ?>" class="hover-image back" loading="lazy" decoding="async" alt="<?php echo e($p['name']); ?>">
                                                    </a>
                                                </div>
                                                
                                                <div class="product-button">
                                                    <div class="btn-compare" data-title="Compare">
                                                        <button class="product-btn custom-compare-trigger" data-product="<?php echo $popupAttr; ?>">Compare</button>
                                                    </div>
                                                    <span class="product-quickview" data-title="Quick View">
                                                        <a href="#" class="quickview quickview-button custom-quickview-trigger" data-product="<?php echo $popupAttr; ?>">Quick View <i class="icon-search"></i></a>
                                                    </span>    
                                                </div>

                                            </div>
                                            <div class="products-content">
                                                <div class="contents text-center">
                                                    <div class="rating">
                                                        <div class="<?php echo star_class($stats['avg']); ?>"></div><span class="count">(<?php echo $stats['count']; ?> reviews)</span>
                                                    </div>
                                                    <h3 class="product-title"><a href="<?php echo e(product_url($p)); ?>"><?php echo e($p['name']); ?></a></h3>
                                                    <?php if ($p['show_price']): ?>
                                                    <span class="price">
                                                        <?php if ($onSale): ?>
                                                            <del aria-hidden="true"><span><?php echo currency($p['price']); ?></span></del>
                                                            <ins><span><?php echo currency($p['sale_price']); ?></span></ins>
                                                        <?php else: ?>
                                                            <ins><span><?php echo currency($p['price']); ?></span></ins>
                                                        <?php endif; ?>
                                                    </span>
                                                    <?php else: ?>
                                                    <span class="price"><ins><span>Price on request</span></ins></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                       <!-- LIST VIEW -->
						<div class="tab-pane fade" id="layout-list" role="tabpanel">
						    <div class="products-list list">
						        <?php foreach ($products as $p):
						            $stats = $reviewStats[(int)$p['id']];
						            $onSale = has_sale($p);
						            $popupAttr = product_popup_attr($p, $stats);
						        ?>
						        <div class="products-entry clearfix product-wapper">
						            <div class="row">
						                <div class="col-md-4">
						                    <div class="products-thumb">
						                        <div class="product-lable">
						                            <?php if ($p['is_hot']): ?><div class="hot">Hot</div><?php endif; ?>
						                        </div>
						                        <div class="product-thumb-hover">
						                            <a href="<?php echo e(product_url($p)); ?>">
						                                <img loading="lazy" decoding="async" width="600" height="600" src="<?php echo e(product_img($p['main_image'])); ?>" class="post-image" alt="<?php echo e($p['name']); ?>">
						                                <img width="600" height="600" src="<?php echo e(product_img($p['hover_image'] ?: $p['main_image'])); ?>" class="hover-image back" loading="lazy" decoding="async" alt="<?php echo e($p['name']); ?>">
						                            </a>
						                        </div>
						                        <span class="product-quickview" data-title="Quick View">
						                            <a href="#" class="quickview quickview-button custom-quickview-trigger" data-product="<?php echo $popupAttr; ?>">Quick View <i class="icon-search"></i></a>
						                        </span>
						                    </div>
						                </div>
						                <div class="col-md-8">
						                    <div class="products-content">
						                        <h3 class="product-title"><a href="<?php echo e(product_url($p)); ?>"><?php echo e($p['name']); ?></a></h3>
						                        <?php if ($p['show_price']): ?>
						                        <span class="price">
						                            <?php if ($onSale): ?>
						                                <del aria-hidden="true"><span><?php echo currency($p['price']); ?></span></del>
						                                <ins><span><?php echo currency($p['sale_price']); ?></span></ins>
						                            <?php else: ?>
						                                <?php echo currency($p['price']); ?>
						                            <?php endif; ?>
						                        </span>
						                        <?php else: ?>
						                        <span class="price">Price on request</span>
						                        <?php endif; ?>
						                        <div class="rating">
						                            <div class="<?php echo star_class($stats['avg']); ?>"></div>
						                            <div class="review-count">(<?php echo $stats['count']; ?><span> reviews</span>)</div>
						                        </div>
												
						                        <!-- Structured Button Layout -->
						                        <div class="product-button" style="display: flex; gap: 15px; align-items: center; margin-top: 15px;">
						                            <div class="zs-view-order">
						                                <a href="<?php echo e(product_url($p)); ?>" class="shop-order-btn">View &amp; Order</a>
						                            </div>
						                            <div class="btn-compare" data-title="Compare">
						                                <button class="product-btn custom-compare-trigger" data-product="<?php echo $popupAttr; ?>">Compare</button>
						                            </div>
						                        </div>
												
						                        <div class="product-description"><?php echo e(truncate_str(strip_tags($p['short_description'] ?? ''), 160)); ?></div>
						                    </div>
						                </div>
						            </div>
						        </div>
						        <?php endforeach; ?>
						    </div>
						</div>
                    </div>

                    <?php if ($totalPages > 1): ?>
                    <nav class="pagination">
                        <ul class="page-numbers">
                            <li><a class="prev page-numbers <?php echo $page <= 1 ? 'disabled' : ''; ?>" href="<?php echo e(pagination_url(max(1, $page - 1), [], $pagePath)); ?>">Previous</a></li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == $page): ?>
                                    <li><span aria-current="page" class="page-numbers current"><?php echo $i; ?></span></li>
                                <?php else: ?>
                                    <li><a class="page-numbers" href="<?php echo e(pagination_url($i, [], $pagePath)); ?>"><?php echo $i; ?></a></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <li><a class="next page-numbers <?php echo $page >= $totalPages ? 'disabled' : ''; ?>" href="<?php echo e(pagination_url(min($totalPages, $page + 1), [], $pagePath)); ?>">Next</a></li>
                        </ul>
                    </nav>
                    <?php endif; ?>

                    <?php if ($page === 1 && !$hasShopperFilters && ($listing['content'] !== '' || !empty($listing['faqs']))): ?>
                    <div class="zs-collection-content zs-prose">
                        <?php echo safe_html($listing['content']); ?>
                        <?php if (!empty($listing['faqs'])): ?>
                        <h2>Frequently asked questions</h2>
                        <div class="zs-faq-list">
                            <?php foreach ($listing['faqs'] as [$fq, $fa]): ?>
                            <details class="zs-faq-item">
                                <summary><?php echo e($fq); ?></summary>
                                <p><?php echo e($fa); ?></p>
                            </details>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div><!-- #content -->

<?php require __DIR__ . '/includes/product-popups.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
