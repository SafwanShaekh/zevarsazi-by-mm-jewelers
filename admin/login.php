<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: ./');
    exit;
}

// ---- CSRF token for the login form itself ----
if (empty($_SESSION['login_csrf_token'])) {
    $_SESSION['login_csrf_token'] = bin2hex(random_bytes(32));
}

// ---- Basic brute-force throttling (per session) ----
// Not a replacement for server-level rate limiting (e.g. fail2ban),
// but stops simple automated password guessing scripts.
if (empty($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_first_attempt_at'] = time();
}
$maxAttempts   = 5;
$windowSeconds = 300; // 5 minutes
$lockedOut     = false;

if ($_SESSION['login_attempts'] >= $maxAttempts) {
    $elapsed = time() - $_SESSION['login_first_attempt_at'];
    if ($elapsed < $windowSeconds) {
        $lockedOut = true;
    } else {
        // window expired, reset counter
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_first_attempt_at'] = time();
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($lockedOut) {
        $error = 'Too many failed attempts. Please try again in a few minutes.';
    } elseif (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['login_csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please reload the page and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare('SELECT * FROM admins WHERE username = ?');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            // Regenerate the session ID on privilege change to prevent
            // session fixation attacks.
            session_regenerate_id(true);

            $_SESSION['admin_id']   = $admin['id'];
            $_SESSION['admin_name'] = $admin['full_name'] ?: $admin['username'];
            unset($_SESSION['login_attempts'], $_SESSION['login_first_attempt_at'], $_SESSION['login_csrf_token']);
            header('Location: ./');
            exit;
        } else {
            $_SESSION['login_attempts']++;
            $error = 'Invalid username or password.';
        }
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
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400..700&family=Lato:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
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
						<div>Your session expired due to inactivity. Please log in again.</div>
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
