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
										<h2 class="block-title">Contact Us</h2>
										<div class="block-content">
											<ul>
												<li><span>WhatsApp:</span> <?php echo e(get_setting('whatsapp_number', '923158361634')); ?></li>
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
										<h2 class="block-title">Customer Services</h2>
										<div class="block-content">
											<ul>
												<li><a href="contact">Contact Us</a></li>
												<li><a href="faq">FAQ</a></li>
												<li><a href="faq">Shipping &amp; Returns</a></li>
											</ul>
										</div>
									</div>
								</div>
								<div class="col-lg-3 col-md-6 column-3">
									<div class="block block-menu">
										<h2 class="block-title">About Us</h2>
										<div class="block-content">
											<ul>
												<li><a href="about">Our Story</a></li>
												<li><a href="./#testimonials">Testimonials</a></li>
											</ul>
										</div>
									</div>
								</div>
								<div class="col-lg-3 col-md-6 column-4">
									<div class="block block-menu">
										<h2 class="block-title">Categories</h2>
										<div class="block-content">
											<ul>
												<?php foreach (array_slice(get_categories(), 0, 6) as $cat): ?>
												<li><a href="shop?category[]=<?php echo (int)$cat['id']; ?>"><?php echo e($cat['name']); ?></a></li>
												<?php endforeach; ?>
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
										<p class="copyright">Copyright &copy; <?php echo date('Y'); ?> ZevarSazi. All Rights Reserved</p>
									</div>
								</div>
								<div class="col-md-6">
									<div class="footer-right">
										<div class="block block-image">
											<img width="309" height="32" src="media/payments.png" alt="">
										</div>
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
		<?php if (!empty($extra_scripts)) echo $extra_scripts; ?>
	</div>
</body>
</html>
