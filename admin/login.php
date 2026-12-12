<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

zs_session_start();
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');

if (!empty($_SESSION['admin_id'])) {
    header('Location: ./');
    exit;
}

// ---- CSRF token for the login form itself ----
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

// ---- Brute-force protection (stored in the database, so clearing
// cookies or using another browser doesn't reset it) ----
//   - 5 wrong passwords for one username from one IP  -> 15 minute lock
//   - 20 failed logins from one IP                    -> 1 hour lock
//   - 50 failed logins for one username, from any IP  -> 1 hour lock
$ip        = client_ip();
$ipBucket  = 'login-ip:' . ip_key();
$lockedOut = throttle_count($ipBucket, 3600) >= 20;
$error     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = input_str($_POST, 'username', 100);
    $password = $_POST['password'] ?? '';
    if (!is_string($password)) $password = '';
    $userKey      = strtolower($username);
    $userIpBucket = 'login-user-ip:' . $userKey . '|' . ip_key();
    $userBucket   = 'login-user:' . $userKey;
    $sentToken    = $_POST['csrf_token'] ?? '';

    if ($lockedOut || throttle_count($userIpBucket, 900) >= 5 || throttle_count($userBucket, 3600) >= 50) {
        $lockedOut = true;
        $error = 'Too many failed attempts. Please wait a while and try again.';
        error_log('ZevarSazi admin login blocked (rate limit) for user "' . substr($username, 0, 60) . '" from ' . $ip);
    } elseif (!is_string($sentToken) || !hash_equals($_SESSION['login_csrf_token'], $sentToken)) {
        $error = 'Invalid request. Please reload the page and try again.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        // Always run password_verify (against a dummy hash for unknown
        // usernames) so the response time doesn't reveal which usernames exist.
        $hash = $admin ? $admin['password'] : '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $ok   = password_verify($password, $hash) && $admin;

        if ($ok) {
            // Upgrade the stored hash if PHP's default algorithm or cost changed.
            if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
                $admin['password'] = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare('UPDATE admins SET password = ? WHERE id = ?')->execute([$admin['password'], $admin['id']]);
            }

            // New session ID on login prevents session fixation.
            session_regenerate_id(true);
            throttle_clear($userIpBucket);

            $_SESSION['admin_id']            = (int)$admin['id'];
            $_SESSION['admin_name']          = $admin['full_name'] ?: $admin['username'];
            $_SESSION['admin_login_at']      = time();
            $_SESSION['admin_last_activity'] = time();
            $_SESSION['admin_pw_sig']        = hash_hmac('sha256', (string)$admin['password'], app_secret());
            $_SESSION['admin_weak_password'] = admin_password_problem($password, $admin['username']) !== '';
            unset($_SESSION['login_csrf_token']);
            error_log('ZevarSazi admin login: user #' . (int)$admin['id'] . ' from ' . $ip);
            header('Location: ./');
            exit;
        }

        throttle_hit($ipBucket);
        throttle_hit($userIpBucket);
        throttle_hit($userBucket);
        error_log('ZevarSazi admin login failed for user "' . substr($username, 0, 60) . '" from ' . $ip);
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<title>Admin Login | ZevarSazi</title>
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<link rel="icon" type="image/png" href="../media/favicon.png">
	<link rel="stylesheet" href="../libs/google-fonts/fonts.css?v=<?php echo asset_version('libs/google-fonts/fonts.css'); ?>">
	<link rel="stylesheet" href="assets/vendor/bootstrap/bootstrap.min.css?v=<?php echo asset_version('admin/assets/vendor/bootstrap/bootstrap.min.css'); ?>">
	<link rel="stylesheet" href="assets/vendor/remixicon/remixicon.css?v=<?php echo asset_version('admin/assets/vendor/remixicon/remixicon.css'); ?>">
	<link rel="stylesheet" href="assets/admin.css?v=<?php echo asset_version('admin/assets/admin.css'); ?>">
</head>
<body>
	<main class="auth-page">
		<div class="auth-brand">Zevar<span>Sazi</span></div>
		<div class="auth-tagline">Admin Panel</div>

		<div class="card auth-card">
			<div class="card-body">
				<h2>Welcome Back</h2>
				<p class="text-muted text-center mb-4">Sign in to manage your store.</p>

				<?php if ($error): ?>
					<div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
						<i class="ri-error-warning-line fs-5 lh-1"></i>
						<div><?php echo e($error); ?></div>
					</div>
				<?php endif; ?>
				<?php if (!empty($_GET['timeout'])): ?>
					<div class="alert alert-danger d-flex align-items-start gap-2" role="alert">
						<i class="ri-time-line fs-5 lh-1"></i>
						<div>Your session expired. Please log in again.</div>
					</div>
				<?php endif; ?>

				<form method="post">
					<input type="hidden" name="csrf_token" value="<?php echo e($_SESSION['login_csrf_token']); ?>">
					<div class="mb-3">
						<label class="form-label" for="login-username">Username</label>
						<input type="text" id="login-username" name="username" class="form-control" required autofocus autocomplete="username" <?php echo $lockedOut ? 'disabled' : ''; ?>>
					</div>
					<div class="mb-4">
						<label class="form-label" for="login-password">Password</label>
						<div class="password-group">
							<input type="password" id="login-password" name="password" class="form-control" required autocomplete="current-password" <?php echo $lockedOut ? 'disabled' : ''; ?>>
							<button type="button" class="password-toggle" data-password-toggle="login-password" aria-label="Show password"><i class="ri-eye-line"></i></button>
						</div>
					</div>
					<button type="submit" class="btn btn-primary w-100 py-2" <?php echo $lockedOut ? 'disabled' : ''; ?>><i class="ri-login-box-line align-bottom me-1"></i>Login</button>
				</form>
			</div>
		</div>

		<div class="auth-footer">&copy; <?php echo date('Y'); ?> ZevarSazi</div>
	</main>

	<script src="assets/admin.js?v=<?php echo asset_version('admin/assets/admin.js'); ?>"></script>
</body>
</html>
