			</div><!-- #primary -->
			</div><!-- #main-content -->
		</div>

		<footer id="site-footer" class="site-footer background four-columns">
			<div class="footer">
				<div class="section-padding">
					<div class="section-container">
						<div class="block-widget-wrap">
							<div class="row">
								<div class="col-lg-3 col-md-6 column-1">
									<div class="block block-menu m-b-20">
										<h2 class="block-title">Our Workshop</h2>
										<div class="block-content">
											<ul>
												<?php $footerAddress = get_setting('store_address'); $footerPhone = store_phone(); ?>
												<?php if ($footerAddress !== ''): ?><li><?php echo e($footerAddress); ?></li><?php endif; ?>
												<?php if ($footerPhone !== ''): ?><li><span>Phone:</span> <a href="<?php echo e(phone_href($footerPhone)); ?>"><?php echo e($footerPhone); ?></a></li><?php endif; ?>
												<li><span>WhatsApp:</span> <a href="<?php echo e(whatsapp_link()); ?>" target="_blank" rel="noopener"><?php echo e(whatsapp_display()); ?></a></li>
												<li>Please call or message before visiting.</li>
											</ul>
										</div>
									</div>
									<?php
									$facebookUrl  = safe_url(get_setting('facebook_url'));
									$instagramUrl = safe_url(get_setting('instagram_url'));
									?>
									<?php if ($facebookUrl || $instagramUrl): ?>
									<div class="block block-social">
										<ul class="social-link">
											<?php if ($facebookUrl): ?><li><a href="<?php echo e($facebookUrl); ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fa fa-facebook"></i></a></li><?php endif; ?>
											<?php if ($instagramUrl): ?><li><a href="<?php echo e($instagramUrl); ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fa fa-instagram"></i></a></li><?php endif; ?>
										</ul>
									</div>
									<?php endif; ?>
								</div>
								<div class="col-lg-3 col-md-6 column-2">
									<div class="block block-menu">
										<h2 class="block-title">Jewellery</h2>
										<div class="block-content">
											<ul>
												<li><a href="bridal-jewellery">Bridal Jewellery</a></li>
												<?php foreach (array_slice(array_values(array_filter(get_categories(), function ($c) { return $c['slug'] !== BRIDAL_CATEGORY_SLUG; })), 0, 5) as $cat): ?>
												<li><a href="<?php echo e(category_url($cat)); ?>"><?php echo e($cat['name']); ?></a></li>
												<?php endforeach; ?>
												<li><a href="mens-jewellery">Men's Jewellery</a></li>
												<li><a href="shop">All Jewellery</a></li>
											</ul>
										</div>
									</div>
								</div>
								<div class="col-lg-3 col-md-6 column-3">
									<div class="block block-menu">
										<h2 class="block-title">Services &amp; Help</h2>
										<div class="block-content">
											<ul>
												<li><a href="custom-jewellery">Custom Jewellery</a></li>
												<li><a href="jewellery-repair">Repair &amp; Restoration</a></li>
												<li><a href="delivery-payment">Delivery, Payment &amp; After-Sales</a></li>
												<li><a href="faq">FAQ</a></li>
												<li><a href="contact">Contact Us</a></li>
												<li><a href="privacy-policy">Privacy Policy</a></li>
											</ul>
										</div>
									</div>
								</div>
								<div class="col-lg-3 col-md-6 column-4">
									<div class="block block-menu">
										<h2 class="block-title">About ZevarSazi</h2>
										<div class="block-content">
											<ul>
												<li><a href="about">Our Story</a></li>
												<li><a href="guides">Jewellery Guides</a></li>
												<li><a href="guides/24k-vs-22k-vs-21k-gold">24K vs 22K vs 21K Gold</a></li>
												<li><a href="guides/pakistani-bridal-jewellery-checklist">Bridal Jewellery Checklist</a></li>
												<li><a href="./#testimonials">Customer Reviews</a></li>
											</ul>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<div class="footer-bottom">
				<div class="section-padding">
					<div class="section-container">
						<div class="block-widget-wrap">
							<div class="row">
								<div class="col-md-6">
									<div class="footer-left">
										<p class="copyright">Copyright &copy; <?php echo date('Y'); ?> ZevarSazi by M.M Jewellery Manufacturers, Karachi. All rights reserved.</p>
									</div>
								</div>
								<div class="col-md-6">
									<div class="footer-right">
										<p class="copyright">We accept cash, JazzCash, Easypaisa and bank transfer.</p>
									</div>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>
		</footer>

		<div class="page-preloader">
			<div class="loader">
				<div></div>
				<div></div>
			</div>
		</div>

		<script src="libs/popper/js/popper.min.js"></script>
		<script src="libs/jquery/js/jquery.min.js"></script>
		<script src="libs/bootstrap/js/bootstrap.min.js"></script>
		<script src="libs/slick/js/slick.min.js"></script>
		<script src="libs/mmenu/js/jquery.mmenu.all.min.js"></script>

		<script src="libs/elevatezoom/js/jquery.elevatezoom.js"></script>
		<script src="assets/js/app.js?v=<?php echo asset_version('assets/js/app.js'); ?>"></script>
		<script src="assets/js/custom.js?v=<?php echo asset_version('assets/js/custom.js'); ?>"></script>
		<script src="libs/lenis/lenis.min.js"></script>
		<script src="assets/js/smooth-scroll.js?v=<?php echo asset_version('assets/js/smooth-scroll.js'); ?>"></script>
		<?php if (!empty($extra_scripts)) echo $extra_scripts; ?>
	</div>
</body>
</html>
