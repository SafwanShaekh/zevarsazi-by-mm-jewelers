<?php
require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $form = $_POST['form'] ?? '';

    if ($form === 'settings') {
        $whatsapp = preg_replace('/\D/', '', $_POST['whatsapp_number'] ?? '');
        $currency = trim($_POST['currency_symbol'] ?? 'Rs.');
        $perPage  = min(100, max(1, (int)($_POST['products_per_page'] ?? 12)));

        $badUrls = [];
        $hours     = trim($_POST['business_hours'] ?? '');
        $address   = trim($_POST['store_address'] ?? '');
        $phone     = trim($_POST['store_phone'] ?? '');
        $siteUrl   = rtrim(trim($_POST['site_url'] ?? ''), '/');
        if ($siteUrl !== '' && !preg_match('~^https?://[^/\s]+$~i', $siteUrl)) { $badUrls[] = 'Website address'; $siteUrl = ''; }
        $facebook  = trim($_POST['facebook_url'] ?? '');
        $instagram = trim($_POST['instagram_url'] ?? '');
        $notify    = trim(input_str($_POST, 'notify_email', 150));
        $mailFrom  = trim(input_str($_POST, 'mail_from', 150));
        $badEmails = [];
        if ($notify !== '' && !filter_var($notify, FILTER_VALIDATE_EMAIL))     { $badEmails[] = 'Alert email';  $notify = ''; }
        if ($mailFrom !== '' && !filter_var($mailFrom, FILTER_VALIDATE_EMAIL)) { $badEmails[] = 'Sender email'; $mailFrom = ''; }

        if ($facebook !== '' && safe_url($facebook) === '')   { $badUrls[] = 'Facebook';  $facebook = ''; }
        if ($instagram !== '' && safe_url($instagram) === '') { $badUrls[] = 'Instagram'; $instagram = ''; }

        $upsert = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = ?');
        foreach ([
            'whatsapp_number'   => $whatsapp,
            'currency_symbol'   => $currency,
            'products_per_page' => $perPage,
            'business_hours'    => $hours,
            'store_address'     => $address,
            'store_phone'       => $phone,
            'site_url'          => $siteUrl,
            'facebook_url'      => $facebook,
            'instagram_url'     => $instagram,
            'notify_email'      => $notify,
            'mail_from'         => $mailFrom,
        ] as $key => $value) {
            $upsert->execute([$key, $value, $value]);
        }

        if ($badEmails) {
            set_flash('Settings saved, but the ' . implode(' and ', $badEmails) . ' was cleared because it is not a valid email address.', 'error');
        } elseif ($badUrls) {
            set_flash('Settings saved, but the ' . implode(' and ', $badUrls) . ' link was cleared: it must start with http:// or https:// (website address: domain only, e.g. https://zevarsazi.com).', 'error');
        } else {
            set_flash('Settings updated successfully.');
        }
        header('Location: settings');
        exit;
    }

    if ($form === 'test_email') {
        $to = alert_email();
        if ($to === '') {
            set_flash('Enter an alert email address and save the settings first.', 'error');
        } elseif (send_plain_mail($to, 'ZevarSazi test email', "This is a test email from your ZevarSazi website.\n\nIf you can read this, alerts for new messages and reviews will reach this address.\nIf it went to your spam folder, mark it as \"Not spam\" so future alerts arrive in your inbox.\n")) {
            set_flash('Test email sent to ' . $to . '. It can take a few minutes to arrive; check your spam folder too.');
        } else {
            set_flash('The server could not send the email. Mail is not set up on this server (normal on a local XAMPP install). On your live hosting, check that PHP mail is enabled or ask your host.', 'error');
        }
        header('Location: settings#alerts');
        exit;
    }

    if ($form === 'password') {
        $current = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
        $new     = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirm = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($current, $admin['password'])) {
            set_flash('Current password is incorrect.', 'error');
        } elseif (($problem = admin_password_problem($new, $admin['username'])) !== '') {
            set_flash('New password not accepted: ' . $problem, 'error');
        } elseif ($new !== $confirm) {
            set_flash('New password and confirmation do not match.', 'error');
        } elseif (hash_equals($current, $new)) {
            set_flash('The new password must be different from the current one.', 'error');
        } else {
            $newHash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([$newHash, $_SESSION['admin_id']]);
            // Keep this session signed in; every other device is signed out.
            session_regenerate_id(true);
            $_SESSION['admin_pw_sig'] = admin_password_signature($newHash);
            $_SESSION['admin_weak_password'] = false;
            error_log('ZevarSazi admin password changed: user #' . (int)$_SESSION['admin_id'] . ' from ' . client_ip());
            set_flash('Password changed successfully. Any other devices logged in to the admin panel have been signed out.');
        }
        header('Location: settings');
        exit;
    }
}

$admin_page_title = 'Settings';
$admin_active = 'settings';
require __DIR__ . '/includes/header.php';
?>

<div class="row">
	<div class="col-xl-7">
		<div class="card">
			<div class="card-header"><h2 class="card-title"><i class="ri-store-2-line align-bottom me-1"></i> Store Settings</h2></div>
			<div class="card-body">
				<form method="post" class="row g-3">
					<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
					<input type="hidden" name="form" value="settings">

					<div class="col-12">
						<label class="form-label" for="s-whatsapp">WhatsApp Number</label>
						<input type="text" id="s-whatsapp" name="whatsapp_number" class="form-control" value="<?php echo e(get_setting('whatsapp_number')); ?>" placeholder="e.g. 923158361634" inputmode="numeric">
						<div class="form-text">Used for the "Order Now" button. Include country code, digits only (no +, spaces or dashes).</div>
					</div>

					<div class="col-12">
						<label class="form-label" for="s-siteurl">Website Address</label>
						<input type="url" id="s-siteurl" name="site_url" class="form-control" value="<?php echo e(get_setting('site_url')); ?>" placeholder="https://zevarsazi.com">
						<div class="form-text">Your live domain, without a slash at the end. Used for Google (canonical links, sitemap) and WhatsApp/Facebook link previews.</div>
					</div>

					<div class="col-sm-6">
						<label class="form-label" for="s-currency">Currency Symbol</label>
						<input type="text" id="s-currency" name="currency_symbol" class="form-control" value="<?php echo e(get_setting('currency_symbol')); ?>">
					</div>
					<div class="col-sm-6">
						<label class="form-label" for="s-perpage">Products Per Page <span class="text-muted fw-normal">(shop grid)</span></label>
						<input type="number" min="1" id="s-perpage" name="products_per_page" class="form-control" value="<?php echo e(get_setting('products_per_page', 12)); ?>">
					</div>

					<div class="col-12 pt-2">
						<h3 class="card-title border-top pt-3"><i class="ri-map-pin-line align-bottom me-1"></i> Contact Page &amp; Social Links</h3>
					</div>

					<div class="col-12">
						<label class="form-label" for="s-hours">Business Hours</label>
						<textarea id="s-hours" name="business_hours" rows="3" class="form-control" placeholder="e.g. Monday to Saturday, 11am – 8pm"><?php echo e(get_setting('business_hours')); ?></textarea>
						<div class="form-text">Shown on the Contact page. Leave empty to show "Message us on WhatsApp any time".</div>
					</div>

					<div class="col-12">
						<label class="form-label" for="s-address">Store Address</label>
						<input type="text" id="s-address" name="store_address" class="form-control" value="<?php echo e(get_setting('store_address')); ?>" placeholder="e.g. SB/14, Shahzada Building, Dawood Pota Road, Saddar, Karachi">
						<div class="form-text">Shown as a map on the Contact page. Leave empty to hide the map.</div>
					</div>

					<div class="col-12">
						<label class="form-label" for="s-phone">Phone Number</label>
						<input type="text" id="s-phone" name="store_phone" class="form-control" value="<?php echo e(get_setting('store_phone')); ?>" placeholder="e.g. 0315-1182258">
						<div class="form-text">Shown on the Contact page and in the footer, and given to Google as your business phone.</div>
					</div>

					<div class="col-md-6">
						<label class="form-label" for="s-facebook"><i class="ri-facebook-circle-line align-bottom"></i> Facebook Page URL</label>
						<input type="url" id="s-facebook" name="facebook_url" class="form-control" value="<?php echo e(get_setting('facebook_url')); ?>" placeholder="https://facebook.com/...">
					</div>
					<div class="col-md-6">
						<label class="form-label" for="s-instagram"><i class="ri-instagram-line align-bottom"></i> Instagram URL</label>
						<input type="url" id="s-instagram" name="instagram_url" class="form-control" value="<?php echo e(get_setting('instagram_url')); ?>" placeholder="https://instagram.com/...">
					</div>
					<div class="col-12">
						<div class="form-text mt-0">Social icons only appear in the footer for links you fill in.</div>
					</div>

					<div class="col-12 pt-2" id="alerts">
						<h3 class="card-title border-top pt-3"><i class="ri-mail-send-line align-bottom me-1"></i> Email Alerts</h3>
					</div>

					<div class="col-md-6">
						<label class="form-label" for="s-notify">Alert Email</label>
						<input type="email" id="s-notify" name="notify_email" class="form-control" maxlength="150" value="<?php echo e(get_setting('notify_email')); ?>" placeholder="you@gmail.com" autocomplete="email">
						<div class="form-text">Gets an email for every new contact message and review. Leave empty to switch alerts off.</div>
					</div>
					<div class="col-md-6">
						<label class="form-label" for="s-mailfrom">Sender Email <span class="text-muted fw-normal">(optional)</span></label>
						<input type="email" id="s-mailfrom" name="mail_from" class="form-control" maxlength="150" value="<?php echo e(get_setting('mail_from')); ?>" placeholder="<?php echo e(mail_from_address()); ?>">
						<div class="form-text">The address alerts come from. Leave empty to use <?php echo e(mail_from_address()); ?>. It should be on your own domain.</div>
					</div>

					<div class="col-12">
						<button type="submit" class="btn btn-primary"><i class="ri-save-3-line align-bottom me-1"></i>Save Settings</button>
					</div>
				</form>
				<?php if (alert_email() !== ''): ?>
				<form method="post" class="mt-3 pt-3 border-top">
					<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
					<input type="hidden" name="form" value="test_email">
					<button type="submit" class="btn btn-outline-secondary btn-sm"><i class="ri-mail-check-line align-bottom me-1"></i>Send a test email to <?php echo e(alert_email()); ?></button>
				</form>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="col-xl-5">
		<div class="card" id="password">
			<div class="card-header"><h2 class="card-title"><i class="ri-lock-password-line align-bottom me-1"></i> Change Password</h2></div>
			<div class="card-body">
				<?php if (!empty($_SESSION['admin_weak_password'])): ?>
					<div class="alert alert-danger py-2 fs-13" role="alert">Your current password is weak and easy to guess. Please choose a new one below.</div>
				<?php endif; ?>
				<form method="post" class="row g-3">
					<input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
					<input type="hidden" name="form" value="password">

					<div class="col-12">
						<label class="form-label" for="pw-current">Current Password</label>
						<div class="password-group">
							<input type="password" id="pw-current" name="current_password" class="form-control" required autocomplete="current-password">
							<button type="button" class="password-toggle" data-password-toggle="pw-current" aria-label="Show password"><i class="ri-eye-line"></i></button>
						</div>
					</div>
					<div class="col-12">
						<label class="form-label" for="pw-new">New Password</label>
						<div class="password-group">
							<input type="password" id="pw-new" name="new_password" class="form-control" required minlength="10" maxlength="72" autocomplete="new-password">
							<button type="button" class="password-toggle" data-password-toggle="pw-new" aria-label="Show password"><i class="ri-eye-line"></i></button>
						</div>
						<div class="form-text">At least 10 characters. A short sentence of unrelated words works well. Don't use your username, the shop's name, or a common password.</div>
					</div>
					<div class="col-12">
						<label class="form-label" for="pw-confirm">Confirm New Password</label>
						<div class="password-group">
							<input type="password" id="pw-confirm" name="confirm_password" class="form-control" required minlength="10" maxlength="72" autocomplete="new-password">
							<button type="button" class="password-toggle" data-password-toggle="pw-confirm" aria-label="Show password"><i class="ri-eye-line"></i></button>
						</div>
					</div>
					<div class="col-12">
						<button type="submit" class="btn btn-primary"><i class="ri-key-2-line align-bottom me-1"></i>Change Password</button>
					</div>
				</form>
			</div>
		</div>
	</div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
