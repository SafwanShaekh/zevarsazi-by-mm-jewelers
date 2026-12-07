<?php
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login');
    exit;
}

// Idle session timeout: log the admin out automatically after 30 minutes
// of inactivity, so a forgotten/open admin tab on a shared computer
// doesn't stay authenticated indefinitely.
$adminIdleTimeoutSeconds = 1800;
if (!empty($_SESSION['admin_last_activity']) && (time() - $_SESSION['admin_last_activity']) > $adminIdleTimeoutSeconds) {
    $_SESSION = [];
    session_destroy();
    header('Location: login?timeout=1');
    exit;
}
$_SESSION['admin_last_activity'] = time();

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
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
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
