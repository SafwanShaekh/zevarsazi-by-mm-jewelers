<?php
/**
 * Newsletter signup (homepage + about page). Posts to actions/subscribe,
 * which redirects back here with ?newsletter=... and the #newsletter anchor.
 */
$newsletterStatus = $_GET['newsletter'] ?? '';
$newsletterReturn = basename($_SERVER['SCRIPT_NAME']);
?>
<div class="block block-newsletter layout-2 one-col" id="newsletter">
	<div class="block-widget-wrap">
		<div class="newsletter-title-wrap">
			<h2 class="newsletter-title">New Designs From Our Workshop</h2>
			<div class="newsletter-text">Sign up to hear about new designs and our latest jewellery guides.</div>
		</div>
		<form action="actions/subscribe" method="post" class="newsletter-form">
			<input type="hidden" name="return" value="<?php echo e($newsletterReturn); ?>">
			<input type="email" name="email" value="" size="40" placeholder="Email address" required>
			<span class="btn-submit">
				<input type="submit" value="SUBSCRIBE">
			</span>
		</form>
		<?php if ($newsletterStatus === 'subscribed'): ?>
			<div class="newsletter-notice success">Thank you for subscribing!</div>
		<?php elseif ($newsletterStatus === 'exists'): ?>
			<div class="newsletter-notice success">You're already subscribed. Thank you!</div>
		<?php elseif ($newsletterStatus === 'error'): ?>
			<div class="newsletter-notice error">Please enter a valid email address.</div>
		<?php endif; ?>
	</div>
</div>
