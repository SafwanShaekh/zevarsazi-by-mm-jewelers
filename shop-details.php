<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug = input_str($_GET, 'slug', 190);
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $page_title_html = 'Product Not Found | ZevarSazi';
    $meta_robots     = 'noindex,follow';
    $canonical_path  = null;
    $body_class = 'shop';
    $active_menu = 'shop';
    require __DIR__ . '/includes/header.php';
    echo '<div id="content" class="site-content" role="main"><div class="section-padding"><div class="section-container p-l-r text-center"><h1>Product not found</h1><p>This piece may have been removed. <a href="shop">Browse our jewellery</a></p></div></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$gallery = get_product_gallery($product['id']);
$allImages = [];
if (!empty($product['main_image'])) $allImages[] = $product['main_image'];
if (!empty($product['hover_image']) && $product['hover_image'] !== $product['main_image']) $allImages[] = $product['hover_image'];
foreach ($gallery as $g) $allImages[] = $g['image_path'];
if (empty($allImages)) $allImages[] = 'media/product/1.jpg';

$reviews = get_approved_reviews($product['id']);
$stats   = get_review_stats($product['id']);
$related = get_related_products($product['category_id'], $product['id'], 5);
$relatedStats = get_review_stats_bulk(array_column($related, 'id'));

$reviewStatus = input_str($_GET, 'review', 20);

$productCategory = $product['category_id'] ? get_category_by_id($product['category_id']) : null;
$productType     = $product['type_id'] ? get_type_by_id($product['type_id']) : null;
$productPath     = 'product/' . rawurlencode($product['slug']);

// Specification rows shown under the description (only filled-in fields)
$specs = [];
if (!empty($product['karat']))  $specs['Gold karat'] = $product['karat'];
if ($productType)               $specs['Material'] = $productType['name'];
if (!empty($product['weight'])) $specs['Approx. weight'] = $product['weight'];
if (!empty($product['stones'])) $specs['Stones'] = $product['stones'];
if (!empty($product['audience'])) $specs['Made for'] = audience_label($product['audience']);
$specs['Made to order'] = 'Usually ready in 3 to 5 working days';
$specs['With every piece'] = 'Receipt stating weight and karat';

// SEO
$autoDescription = $product['name'];
if (!empty($product['karat'])) $autoDescription .= ' in ' . $product['karat'] . ($productType && stripos($productType['name'], 'gold') !== false ? ' gold' : '');
$autoDescription .= ', handcrafted by ZevarSazi, jewellery manufacturers in Karachi since 1970. ' . ($product['show_price'] ? 'Delivery across Pakistan.' : 'Price on request; delivery across Pakistan.');
$page_title_html  = e(trim($product['meta_title'] ?? '') !== '' ? $product['meta_title'] : $product['name'] . ' | ZevarSazi');
$meta_description = trim($product['meta_description'] ?? '') !== ''
    ? $product['meta_description']
    : meta_text($product['short_description'] ?: $autoDescription);
$canonical_path = $productPath;
$og_image       = $allImages[0];
$og_type        = 'product';

$productSchema = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Product',
    'name'        => $product['name'],
    'image'       => array_map('absolute_asset', array_slice($allImages, 0, 5)),
    'description' => meta_text($product['description'] ?: ($product['short_description'] ?: $autoDescription), 500),
    'brand'       => ['@type' => 'Brand', 'name' => SITE_NAME],
    'url'         => absolute_url($productPath),
];
if (!empty($product['sku']))  $productSchema['sku'] = $product['sku'];
if ($productCategory)         $productSchema['category'] = $productCategory['name'];
if ($productType)             $productSchema['material'] = trim(($product['karat'] ?? '') . ' ' . $productType['name']);
if ($stats['count'] > 0) {
    $productSchema['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => round($stats['avg'], 1), 'reviewCount' => $stats['count']];
}
if ($product['show_price']) {
    $productSchema['offers'] = [
        '@type'         => 'Offer',
        'priceCurrency' => 'PKR',
        'price'         => (string)effective_price($product),
        'availability'  => 'https://schema.org/MadeToOrder',
        'url'           => absolute_url($productPath),
        'seller'        => ['@type' => 'Organization', 'name' => SITE_NAME],
    ];
}
$crumbs = [['Home', ''], ['Jewellery', 'shop']];
if ($productCategory) $crumbs[] = [$productCategory['name'], category_url($productCategory)];
$crumbs[] = [$product['name'], $productPath];
$schema_items = [$productSchema, breadcrumb_schema($crumbs)];

$body_class      = 'shop';
$active_menu     = 'shop';
require __DIR__ . '/includes/header.php';
?>
<div id="title" class="page-title">
	<div class="section-container">
		<div class="content-title-heading">
			<h1 class="text-title-heading"><?php echo e($product['name']); ?></h1>
		</div>
		<div class="breadcrumbs">
			<a href="./">Home</a><span class="delimiter"></span><a href="shop">Jewellery</a><span class="delimiter"></span><?php if ($productCategory): ?><a href="<?php echo e(category_url($productCategory)); ?>"><?php echo e($productCategory['name']); ?></a><span class="delimiter"></span><?php endif; ?><?php echo e($product['name']); ?>
		</div>
	</div>
</div>

<div id="content" class="site-content" role="main">
	<div class="shop-details zoom" data-product_layout_thumb="scroll" data-zoom_scroll="true" data-zoom_contain_lens="true" data-zoomtype="inner" data-lenssize="200" data-lensshape="square" data-lensborder="" data-bordersize="2" data-bordercolour="#f9b61e" data-popup="false">
    <div class="product-top-info">
        <div class="section-padding">
            <div class="section-container p-l-r">
                <div class="row">
                    <div class="product-images col-lg-7 col-md-12 col-12">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="content-thumbnail-scroll">
                                    <div class="image-thumbnail slick-carousel slick-vertical" data-asnavfor=".image-additional" data-centermode="true" data-focusonselect="true" data-columns4="5" data-columns3="4" data-columns2="4" data-columns1="4" data-columns="4" data-nav="true" data-vertical="&quot;true&quot;" data-verticalswiping="&quot;true&quot;">
                                        <?php foreach ($allImages as $img): ?>
                                        <div class="img-item slick-slide">
                                            <span class="img-thumbnail-scroll">
                                                <img width="600" height="600" src="<?php echo e($img); ?>" alt="<?php echo e($product['name']); ?>">
                                            </span>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="scroll-image main-image">
                                    <div class="image-additional slick-carousel" data-asnavfor=".image-thumbnail" data-fade="true" data-columns4="1" data-columns3="1" data-columns2="1" data-columns1="1" data-columns="1" data-nav="true">
                                        <?php foreach ($allImages as $img): ?>
                                        <div class="img-item slick-slide">
                                            <!-- Ye data-zoom-image ka attribute template ke app.js ke liye zaroori hai -->
                                            <img width="900" height="900" src="<?php echo e($img); ?>" data-zoom-image="<?php echo e($img); ?>" alt="<?php echo e($product['name']); ?>" title="">
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

						<div class="product-info col-lg-5 col-md-12 col-12 ">
							<h2 class="title"><?php echo e($product['name']); ?></h2>
							<span class="price">
								<?php if ($product['show_price']): ?>
									<?php if (has_sale($product)): ?>
										<del><span><?php echo currency($product['price']); ?></span></del>
										<ins><span><?php echo currency($product['sale_price']); ?></span></ins>
									<?php else: ?>
										<ins><span><?php echo currency($product['price']); ?></span></ins>
									<?php endif; ?>
								<?php else: ?>
									<ins><span>Price on request</span></ins>
								<?php endif; ?>
							</span>
							<p class="zs-price-note">Gold rates change daily, so we confirm the exact price on WhatsApp before you order.</p>
							<div class="rating">
								<div class="<?php echo star_class($stats['avg']); ?>"></div>
								<div class="review-count">(<?php echo $stats['count']; ?><span> reviews</span>)</div>
							</div>
							<div class="description">
								<p><?php echo nl2br(e($product['short_description'] ?: $product['description'])); ?></p>
							</div>

							<div class="buttons">
								<table class="zs-spec-table">
									<tbody>
										<?php foreach ($specs as $label => $value): ?>
										<tr><th scope="row"><?php echo e($label); ?></th><td><?php echo e($value); ?></td></tr>
										<?php endforeach; ?>
									</tbody>
								</table>
								<div class="btn-quick-buy" data-title="Order on WhatsApp">
									<a href="<?php echo e(whatsapp_order_link($product)); ?>" target="_blank" rel="noopener" class="product-btn" style="display:inline-block;text-decoration:none;text-align:center;">Order Now</a>
								</div>
							</div>

							<div class="product-meta">
								<span class="sku-wrapper">SKU: <span class="sku"><?php echo e($product['sku']); ?></span></span>
								<?php if ($product['category_id']): ?>
								<span class="posted-in">Category: <a href="<?php echo e(category_url_by_id($product['category_id'])); ?>" rel="tag"><?php echo e(get_category_name($product['category_id'])); ?></a></span>
								<?php endif; ?>
								<?php if ($product['type_id']): ?>
								<span class="tagged-as">Material: <?php if ($productType): ?><a href="<?php echo e(type_url($productType)); ?>" rel="tag"><?php echo e($productType['name']); ?></a><?php else: ?><?php echo e(get_type_name($product['type_id'])); ?><?php endif; ?></span>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="product-tabs">
			<div class="section-padding">
				<div class="section-container p-l-r">
					<div class="product-tabs-wrap">
						<ul class="nav nav-tabs" role="tablist">
							<li class="nav-item">
								<a class="nav-link active" data-toggle="tab" href="#description" role="tab">Description</a>
							</li>
							<li class="nav-item">
								<a class="nav-link" data-toggle="tab" href="#reviews" role="tab">Reviews (<?php echo $stats['count']; ?>)</a>
							</li>
						</ul>
						<div class="tab-content">
							<div class="tab-pane fade show active" id="description" role="tabpanel">
								<p><?php echo nl2br(e($product['description'])); ?></p>
							</div>

							<div class="tab-pane fade" id="reviews" role="tabpanel">
								<div class="product-reviews">

									<?php if ($reviewStatus === 'pending'): ?>
										<div class="review-notice success">Thank you! Your review has been submitted and is awaiting admin approval.</div>
									<?php elseif ($reviewStatus === 'error'): ?>
										<div class="review-notice error">Please fill in all the required fields before submitting your review.</div>
									<?php elseif ($reviewStatus === 'busy'): ?>
										<div class="review-notice error">You have sent several reviews in a short time. Please wait a while and try again.</div>
									<?php elseif ($reviewStatus === 'expired'): ?>
										<div class="review-notice error">This page had been open too long. Please submit your review again.</div>
									<?php endif; ?>

									<div id="comments">
										<?php if (count($reviews) > 0): ?>
											<h2 class="reviews-title"><?php echo count($reviews); ?> review<?php echo count($reviews) > 1 ? 's' : ''; ?> for <span><?php echo e($product['name']); ?></span></h2>
											<ol class="comment-list">
												<?php foreach ($reviews as $rv): ?>
												<li class="review">
													<div class="content-comment-container">
														<div class="comment-container">
															<img loading="lazy" decoding="async" src="media/user.jpg" class="avatar" height="60" width="60" alt="">
															<div class="comment-text">
																<div class="rating small">
																	<div class="<?php echo star_class($rv['rating']); ?>"></div>
																</div>
																<div class="review-author"><?php echo e($rv['author_name']); ?></div>
																<div class="review-time"><?php echo date('F j, Y', strtotime($rv['created_at'])); ?></div>
															</div>
														</div>
														<div class="description">
															<p><?php echo nl2br(e($rv['comment'])); ?></p>
														</div>
													</div>
												</li>
												<?php endforeach; ?>
											</ol>
										<?php else: ?>
											<p class="no-reviews-msg">There are no reviews yet for this product. Be the first to share your experience!</p>
										<?php endif; ?>
									</div>

									<div id="review-form">
										<div id="respond" class="comment-respond">
											<span id="reply-title" class="comment-reply-title">Add a review</span>
											<form action="actions/submit_review" method="post" id="comment-form" class="comment-form">
												<input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
												<input type="hidden" name="slug" value="<?php echo e($product['slug']); ?>">
												<?php echo form_guard_fields('review'); ?>
												<p class="comment-notes">
													<span id="email-notes">Your email address will not be published (<a href="privacy-policy">privacy policy</a>).</span> Required fields are marked <span class="required">*</span>
												</p>
												<div class="comment-form-rating">
													<label for="rating">Your rating</label>
													<p class="stars">
														<span>
															<a href="#" data-rate="1" class="star-1">1</a><a href="#" data-rate="2" class="star-2">2</a><a href="#" data-rate="3" class="star-3">3</a><a href="#" data-rate="4" class="star-4">4</a><a href="#" data-rate="5" class="star-5">5</a>
														</span>
													</p>
													<input type="hidden" name="rating" id="rating-input" value="5">
												</div>
												<p class="comment-form-comment">
													<textarea id="comment" name="comment" placeholder="Your Reviews *" cols="45" rows="8" maxlength="3000" aria-required="true" required=""></textarea>
												</p>
												<div class="content-info-reviews">
													<p class="comment-form-author">
														<input id="author" name="author" placeholder="Name *" type="text" value="" size="30" maxlength="100" aria-required="true" required="" autocomplete="name">
													</p>
													<p class="comment-form-email">
														<input id="email" name="email" placeholder="Email *" type="email" value="" size="30" maxlength="150" aria-required="true" required="" autocomplete="email">
													</p>
													<p class="form-submit">
														<input name="submit" type="submit" id="submit" class="submit" value="Submit">
													</p>
												</div>
											</form><!-- #respond -->
										</div>
									</div>
									<div class="clear"></div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php if (!empty($related)): ?>
		<div class="product-related">
			<div class="section-padding">
				<div class="section-container p-l-r">
					<div class="block block-products slider">
						<div class="block-title"><h2>Related Products</h2></div>
						<div class="block-content">
							<div class="content-product-list slick-wrap">
								<div class="slick-sliders products-list grid" data-slidestoscroll="true" data-dots="false" data-nav="1" data-columns4="1" data-columns3="2" data-columns2="3" data-columns1="3" data-columns1440="4" data-columns="4">
									<?php foreach ($related as $rp): $rstats = $relatedStats[(int)$rp['id']]; ?>
									<div class="item-product slick-slide">
										<div class="items">
											<div class="products-entry clearfix product-wapper">
												<div class="products-thumb">
													<div class="product-lable">
														<?php if ($rp['is_hot']): ?><div class="hot">Hot</div><?php endif; ?>
													</div>
													<div class="product-thumb-hover">
														<a href="<?php echo e(product_url($rp)); ?>">
															<img loading="lazy" decoding="async" width="600" height="600" src="<?php echo e(product_img($rp['main_image'])); ?>" class="post-image" alt="<?php echo e($rp['name']); ?>">
															<img width="600" height="600" src="<?php echo e(product_img($rp['hover_image'] ?: $rp['main_image'])); ?>" class="hover-image back" loading="lazy" decoding="async" alt="<?php echo e($rp['name']); ?>">
														</a>
													</div>
												</div>
												<div class="products-content">
													<div class="contents text-center">
														<h3 class="product-title"><a href="<?php echo e(product_url($rp)); ?>"><?php echo e($rp['name']); ?></a></h3>
														<div class="rating">
															<div class="<?php echo star_class($rstats['avg']); ?>"></div>
														</div>
														<span class="price"><?php echo e(display_price($rp)); ?></span>
													</div>
												</div>
											</div>
										</div>
									</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php endif; ?>
	</div>
</div><!-- #content -->
<?php
$extra_scripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
	var stars = document.querySelectorAll('#comment-form .stars a');
	var input = document.getElementById('rating-input');
	function paint(val) {
		stars.forEach(function (s) {
			s.classList.toggle('active', parseInt(s.dataset.rate, 10) <= val);
		});
	}
	paint(5);
	stars.forEach(function (s) {
		s.addEventListener('click', function (e) {
			e.preventDefault();
			input.value = s.dataset.rate;
			paint(parseInt(s.dataset.rate, 10));
		});
	});
});
</script>
HTML;
require __DIR__ . '/includes/footer.php';
?>
