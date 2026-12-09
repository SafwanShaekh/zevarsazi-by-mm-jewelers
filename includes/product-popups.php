<?php
/**
 * Compare + Quick View popups, shared by the homepage and the shop page.
 * Triggers: any element with class "custom-compare-trigger" or
 * "custom-quickview-trigger" and a data-product attribute
 * (see product_popup_attr() in includes/functions.php).
 */
$extra_scripts = ($extra_scripts ?? '') . '<script src="assets/js/product-popups.js?v=' . asset_version('assets/js/product-popups.js') . '"></script>';
?>
<!-- COMPARE POPUP -->
<div class="compare-popup custom-template-compare">
	<div class="compare-popup-inner">
		<div class="compare-table">
			<div class="compare-table-inner">
				<a href="#" id="custom-compare-close" class="compare-table-close" aria-label="Close compare" role="button">
					<span class="compare-table-close-icon"></span>
				</a>
				<div class="compare-table-items">
					<table id="product-table" class="product-table">
						<thead>
							<tr>
								<th></th>
								<th><a href="#" id="comp-name-1">Product 1</a></th>
								<th>
									<div class="compare-search-wrapper">
										<input type="text" id="compare-search-input" placeholder="Search to compare..." autocomplete="off">
										<ul id="compare-search-results"></ul>
									</div>
									<div id="comp-selected-name-2" style="display:none;">
										<a href="#" id="comp-name-2">Selected Product</a> <span class="remove" id="comp-reset-2">remove</span>
									</div>
								</th>
							</tr>
						</thead>
						<tbody>
							<tr class="tr-image">
								<td class="td-label">Image</td>
								<td><img width="600" height="600" src="media/product/placeholder.svg" id="comp-img-1" alt=""></td>
								<td><img width="600" height="600" src="media/product/placeholder.svg" id="comp-img-2" alt="" style="opacity:0.3;"></td>
							</tr>
							<tr class="tr-sku">
								<td class="td-label">SKU</td>
								<td id="comp-sku-1" style="font-weight:500;"></td>
								<td id="comp-sku-2" style="color:var(--zs-ink);">-</td>
							</tr>
							<tr class="tr-rating">
								<td class="td-label">Rating</td>
								<td>
									<div class="rating" style="display:flex;">
										<div id="comp-rating-1" class="star star-0"></div>
										<div class="review-count" id="comp-reviews-1" style="margin-left:5px;"></div>
									</div>
								</td>
								<td>
									<div class="rating" style="display:flex;">
										<div id="comp-rating-2" class="star star-0"></div>
										<div class="review-count" id="comp-reviews-2" style="margin-left:5px;"></div>
									</div>
								</td>
							</tr>
							<tr class="tr-price">
								<td class="td-label">Price</td>
								<td><span class="amount" id="comp-price-1"></span></td>
								<td><span class="amount" id="comp-price-2"></span></td>
							</tr>
							<tr class="tr-add-to-cart">
								<td class="td-label">Action</td>
								<td><div data-title="View Product"><a href="#" id="comp-order-1" class="button">View Product</a></div></td>
								<td><div data-title="View Product"><a href="#" id="comp-order-2" class="button" style="display:none;">View Product</a></div></td>
							</tr>
							<tr class="tr-description">
								<td class="td-label">Description</td>
								<td id="comp-desc-1" style="font-weight:normal;"></td>
								<td id="comp-desc-2" style="font-weight:normal;color:var(--zs-muted);">Search a product above to compare.</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<!-- QUICK VIEW POPUP -->
<div class="quickview-popup custom-template-quickview">
	<div id="quickview-container">
		<div class="quickview-container">
			<a href="#" class="quickview-close" id="custom-quickview-close" aria-label="Close quick view" role="button"></a>
			<div class="quickview-notices-wrapper"></div>
			<div class="product single-product product-type-simple">
				<div class="product-detail">
					<div class="row">
						<div class="img-quickview">
							<div class="product-images-slider">
								<div id="quickview-slick-carousel">
									<div class="images">
										<div class="scroll-image">
											<div class="slick-wrap">
												<div id="qv-image-additional" class="slick-sliders image-additional"></div>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
						<div class="quickview-single-info">
							<div class="product-content-detail entry-summary">
								<h2 class="product-title entry-title" id="qv-name">Product Name</h2>
								<div class="price-single">
									<div class="price"><span id="qv-price"></span></div>
								</div>
								<div class="product-rating" style="display:flex;align-items:center;">
									<div class="rating" style="margin-right:10px;">
										<div id="qv-rating" class="star star-0"></div>
									</div>
									<a href="#" id="qv-review-link" class="review-link">(<span id="qv-review-count" class="count">0</span> customer reviews)</a>
								</div>
								<div class="description"><p id="qv-desc"></p></div>
								<div class="cart">
									<a href="#" id="qv-order-btn" target="_blank" rel="noopener" class="button quick-buy">Order Now</a>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="clearfix"></div>
		</div>
	</div>
</div>
