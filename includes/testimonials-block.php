<?php
/**
 * "What Our Customers Say" carousel (homepage + about page).
 * Optional: set $testimonials_heading before including to show a heading.
 */
$testimonials = get_active_testimonials(12);
if (empty($testimonials)) return;
?>
<div class="block block-testimonial layout-2" id="testimonials">
	<div class="block-widget-wrap">
		<?php if (!empty($testimonials_heading)): ?>
		<div class="block-title"><h2><?php echo e($testimonials_heading); ?></h2></div>
		<?php endif; ?>
		<div class="block-content">
			<div class="testimonial-wrap slick-wrap">
				<div class="slick-sliders" data-slidestoscroll="true" data-nav="1" data-dots="0" data-columns4="1" data-columns3="1" data-columns2="1" data-columns1="2" data-columns="3">
					<?php foreach ($testimonials as $t): ?>
					<div class="testimonial-content">
						<div class="item">
							<div class="testimonial-item">
								<div class="testimonial-icon">
									<div class="rating">
										<div class="<?php echo star_class($t['rating']); ?>"></div>
									</div>
								</div>
								<?php if (!empty($t['title'])): ?>
								<h3 class="testimonial-title">"<?php echo e($t['title']); ?>"</h3>
								<?php endif; ?>
								<div class="testimonial-excerpt">
									<?php echo e($t['comment']); ?>
								</div>
							</div>
							<?php $tName = trim((string)$t['customer_name']) !== '' ? $t['customer_name'] : 'ZevarSazi Customer'; ?>
							<div class="testimonial-image image-position-top">
								<?php if (!empty($t['customer_image'])): ?>
								<div class="thumbnail">
									<img width="110" height="110" src="<?php echo e($t['customer_image']); ?>" alt="<?php echo e($tName); ?>" loading="lazy">
								</div>
								<?php endif; ?>
								<div class="testimonial-info">
									<h3 class="testimonial-customer-name"><?php echo e($tName); ?></h3>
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
