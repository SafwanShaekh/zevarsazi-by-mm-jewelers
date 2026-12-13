<?php
require_once __DIR__ . '/../includes/config.php';
zs_session_start();

// Fully clear the session: unset all data, expire the session cookie
// on the browser, then destroy the session on the server.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
header('Location: login');
exit;
