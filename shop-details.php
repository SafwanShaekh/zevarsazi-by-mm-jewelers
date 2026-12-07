<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug = $_GET['slug'] ?? '';
$product = $slug ? get_product_by_slug($slug) : null;

if (!$product) {
    http_response_code(404);
    $page_title_html = 'Product Not Found | ZevarSazi';
    $body_class = 'shop';
    $active_menu = 'shop';
    require __DIR__ . '/includes/header.php';
    echo '<div id="content" class="site-content" role="main"><div class="section-padding"><div class="section-container p-l-r text-center"><h2>Product not found</h2><p><a href="shop">Back to Shop</a></p></div></div></div>';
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

$reviewStatus = $_GET['review'] ?? '';

$page_title_html = e($product['name']) . ' | ZevarSazi';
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
			<a href="./">Home</a><span class="delimiter"></span><a href="shop">Shop</a><span class="delimiter"></span><?php echo e($product['name']); ?>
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
							<h1 class="title"><?php echo e($product['name']); ?></h1>
							<span class="price">
								<?php if ($product['show_price']): ?>
									<?php if (has_sale($product)): ?>
										<del><span><?php echo currency($product['price']); ?></span></del>
										<ins><span><?php echo currency($product['sale_price']); ?></span></ins>
									<?php else: ?>
										<ins><span><?php echo currency($product['price']); ?></span></ins>
									<?php endif; ?>
								<?php else: ?>
									<ins><span>Contact Us to Inquire Price</span></ins>
								<?php endif; ?>
							</span>
							<div class="rating">
								<div class="<?php echo star_class($stats['avg']); ?>"></div>
								<div class="review-count">(<?php echo $stats['count']; ?><span> reviews</span>)</div>
							</div>
							<div class="description">
								<p><?php echo nl2br(e($product['short_description'] ?: $product['description'])); ?></p>
							</div>

							<div class="buttons">
								<div class="btn-quick-buy" data-title="Order on WhatsApp">
									<a href="<?php echo e(whatsapp_order_link($product)); ?>" target="_blank" rel="noopener" class="product-btn" style="display:inline-block;text-decoration:none;text-align:center;">Order Now</a>
								</div>
							</div>

							<div class="product-meta">
								<span class="sku-wrapper">SKU: <span class="sku"><?php echo e($product['sku']); ?></span></span>
								<?php if ($product['category_id']): ?>
								<span class="posted-in">Category: <a href="shop?category[]=<?php echo (int)$product['category_id']; ?>" rel="tag"><?php echo e(get_category_name($product['category_id'])); ?></a></span>
								<?php endif; ?>
								<?php if ($product['type_id']): ?>
								<span class="tagged-as">Type: <a href="shop?type[]=<?php echo (int)$product['type_id']; ?>" rel="tag"><?php echo e(get_type_name($product['type_id'])); ?></a></span>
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
									<?php endif; ?>

									<div id="comments">
										<?php if (count($reviews) > 0): ?>
											<h2 class="reviews-title"><?php echo count($reviews); ?> review<?php echo count($reviews) > 1 ? 's' : ''; ?> for <span><?php echo e($product['name']); ?></span></h2>
											<ol class="comment-list">
												<?php foreach ($reviews as $rv): ?>
												<li class="review">
													<div class="content-comment-container">
														<div class="comment-container">
															<img src="media/user.jpg" class="avatar" height="60" width="60" alt="">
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
												<p class="comment-notes">
													<span id="email-notes">Your email address will not be published.</span> Required fields are marked <span class="required">*</span>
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
													<textarea id="comment" name="comment" placeholder="Your Reviews *" cols="45" rows="8" aria-required="true" required=""></textarea>
												</p>
												<div class="content-info-reviews">
													<p class="comment-form-author">
														<input id="author" name="author" placeholder="Name *" type="text" value="" size="30" aria-required="true" required="">
													</p>
													<p class="comment-form-email">
														<input id="email" name="email" placeholder="Email *" type="email" value="" size="30" aria-required="true" required="">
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
															<img width="600" height="600" src="<?php echo e(product_img($rp['main_image'])); ?>" class="post-image" alt="<?php echo e($rp['name']); ?>">
															<img width="600" height="600" src="<?php echo e(product_img($rp['hover_image'] ?: $rp['main_image'])); ?>" class="hover-image back" alt="<?php echo e($rp['name']); ?>">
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
