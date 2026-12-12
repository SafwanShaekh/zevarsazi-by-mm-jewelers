<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

zs_session_start();
admin_private_headers();

/** Admin pages: never cached, never indexed. */
function admin_private_headers() {
    if (headers_sent()) return;
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
}

/** Ends the admin session and sends the browser to the login page. */
function admin_logout_redirect($query = '') {
    $_SESSION = [];
    session_regenerate_id(true);
    header('Location: login' . $query);
    exit;
}

if (empty($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// Idle timeout: 30 minutes without activity. Absolute limit: 12 hours,
// after which the admin must log in again even if active.
$adminIdleTimeoutSeconds = 1800;
$adminMaxSessionSeconds  = 43200;
if ((!empty($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity']) > $adminIdleTimeoutSeconds)
    || (!empty($_SESSION['admin_login_at']) && (time() - $_SESSION['admin_login_at']) > $adminMaxSessionSeconds)) {
    admin_logout_redirect('?timeout=1');
}

// The account must still exist, and its password must not have changed
// since this session logged in (changing the password signs out every
// other device).
$adminRowStmt = $pdo->prepare('SELECT id, username, full_name, password FROM admins WHERE id = ?');
$adminRowStmt->execute([(int)$_SESSION['admin_id']]);
$adminRow = $adminRowStmt->fetch();
if (!$adminRow || !hash_equals((string)($_SESSION['admin_pw_sig'] ?? ''), admin_password_signature($adminRow['password']))) {
    admin_logout_redirect();
}
unset($adminRowStmt, $adminRow);

$_SESSION['admin_last_activity'] = time();

/** A fingerprint of the stored password hash (the hash itself never goes in the session). */
function admin_password_signature($hash) {
    return hash_hmac('sha256', (string)$hash, app_secret());
}

function admin_name() {
    return $_SESSION['admin_name'] ?? 'Admin';
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_check() {
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        die('Invalid request (CSRF check failed). Please go back and try again.');
    }
}

function flash($type = null) {
    if ($type === null) {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
}

function set_flash($message, $type = 'success') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
