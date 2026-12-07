<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// ---- Read filters from query string ----
$selectedCategories = isset($_GET['category']) ? array_map('intval', (array)$_GET['category']) : [];
$selectedTypes       = isset($_GET['type']) ? array_map('intval', (array)$_GET['type']) : [];
$searchQuery         = trim($_GET['search'] ?? '');
$page    = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = (int)get_setting('products_per_page', 12);
if ($perPage <= 0) $perPage = 12;

$result   = get_products(['category' => $selectedCategories, 'type' => $selectedTypes, 'search' => $searchQuery], $page, $perPage);
$products = $result['items'];
$reviewStats = get_review_stats_bulk(array_column($products, 'id'));
$total    = $result['total'];
$totalPages = (int)ceil($total / $perPage);

$categories = get_categories();
$types      = get_types();

$page_title_html = 'Shop | ZevarSazi';
$body_class      = 'shop';
$active_menu     = 'shop';
require __DIR__ . '/includes/header.php';
?>
<div id="title" class="page-title">
    <div class="section-container">
        <div class="content-title-heading">
            <h1 class="text-title-heading">Shop</h1>
        </div>
        <div class="breadcrumbs">
            <a href="./">Home</a><span class="delimiter"></span>Shop
        </div>
    </div>
</div>

<div id="content" class="site-content" role="main">
    <div class="section-padding">
        <div class="section-container p-l-r">
            <div class="row">
                <div class="col-xl-12 col-lg-12 col-md-12 col-12">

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

                            <div class="products-sort dropdown">
                                <span class="sort-toggle dropdown-toggle" data-toggle="dropdown" aria-expanded="true">Types</span>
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
                                    <li><span style="color:var(--zs-muted);">No types yet</span></li>
                                    <?php endif; ?>
                                </ul>
                            </div>

                            <ul class="layout-toggle nav nav-tabs">
                                <li class="nav-item">
                                    <a class="layout-grid nav-link active" data-toggle="tab" href="#layout-grid" role="tab"><span class="icon-column"><span class="layer first"><span></span><span></span><span></span></span><span class="layer middle"><span></span><span></span><span></span></span><span class="layer last"><span></span><span></span><span></span></span></span></a>
                                </li>
                                <li class="nav-item">
                                    <a class="layout-list nav-link" data-toggle="tab" href="#layout-list" role="tab"><span class="icon-column"><span class="layer first"><span></span><span></span></span><span class="layer middle"><span></span><span></span></span><span class="layer last"><span></span><span></span><span></span></span></span></a>
                                </li>
                            </ul>
                        </div>
                    </div>
                    </form>

                    <?php if ($searchQuery !== ''): ?>
                    <div class="active-filters">
                        <span class="tag">Search: "<?php echo e($searchQuery); ?>" <a href="<?php echo e(pagination_url(1, ['search' => null])); ?>">&times;</a></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($selectedCategories) || !empty($selectedTypes)): ?>
                    <div class="active-filters">
                        <?php foreach ($selectedCategories as $cid): ?>
                            <span class="tag"><?php echo e(get_category_name($cid)); ?> <a href="<?php echo e(pagination_url(1, ['category' => array_values(array_diff($selectedCategories, [$cid]))])); ?>">&times;</a></span>
                        <?php endforeach; ?>
                        <?php foreach ($selectedTypes as $tid): ?>
                            <span class="tag"><?php echo e(get_type_name($tid)); ?> <a href="<?php echo e(pagination_url(1, ['type' => array_values(array_diff($selectedTypes, [$tid]))])); ?>">&times;</a></span>
                        <?php endforeach; ?>
                        <a href="shop" style="font-size:12px;color:var(--zs-accent-text);">Clear all</a>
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
                                                        <img width="600" height="600" src="<?php echo e(product_img($p['hover_image'] ?: $p['main_image'])); ?>" class="hover-image back" alt="<?php echo e($p['name']); ?>">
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
                                                    <span class="price"><ins><span>Contact Us to Inquire Price</span></ins></span>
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
						                                <img width="600" height="600" src="<?php echo e(product_img($p['main_image'])); ?>" class="post-image" alt="<?php echo e($p['name']); ?>">
						                                <img width="600" height="600" src="<?php echo e(product_img($p['hover_image'] ?: $p['main_image'])); ?>" class="hover-image back" alt="<?php echo e($p['name']); ?>">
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
						                        <span class="price">Contact Us to Inquire Price</span>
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
                            <li><a class="prev page-numbers <?php echo $page <= 1 ? 'disabled' : ''; ?>" href="<?php echo e(pagination_url(max(1, $page - 1))); ?>">Previous</a></li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php if ($i == $page): ?>
                                    <li><span aria-current="page" class="page-numbers current"><?php echo $i; ?></span></li>
                                <?php else: ?>
                                    <li><a class="page-numbers" href="<?php echo e(pagination_url($i)); ?>"><?php echo $i; ?></a></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <li><a class="next page-numbers <?php echo $page >= $totalPages ? 'disabled' : ''; ?>" href="<?php echo e(pagination_url(min($totalPages, $page + 1))); ?>">Next</a></li>
                        </ul>
                    </nav>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>
</div><!-- #content -->

<?php require __DIR__ . '/includes/product-popups.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
