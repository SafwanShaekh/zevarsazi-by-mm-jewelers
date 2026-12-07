<?php
/**
 * ============================================================
 *  ZevarSazi - Application Bootstrap / Database Connection
 * ------------------------------------------------------------
 *  Actual DB credentials now live in includes/db.credentials.php
 *  (kept out of this file so it's harder to leak by accident,
 *  e.g. via a shared zip, misconfigured backup, or partial
 *  source leak). Edit credentials there, not here.
 * ============================================================
 */

// Marks this request as a legitimate app entry point so that
// db.credentials.php (and other isolated includes) will load.
define('ZEVARSAZI_APP', true);

require_once __DIR__ . '/db.credentials.php';

// ---- Base path of the site (always ends with "/") ----
// Worked out from the running script, so it is "/" on a live domain and
// e.g. "/ZevarSazi/ZevarSazi/" in a local XAMPP subfolder. Used for the
// <base> tag and clean URLs (see url() in functions.php and .htaccess).
if (!defined('BASE_PATH')) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $scriptFile  = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $scriptName  = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    $relative    = ($scriptFile !== '' && stripos($scriptFile, $projectRoot . '/') === 0)
        ? substr($scriptFile, strlen($projectRoot) + 1)   // e.g. "admin/products.php"
        : basename($scriptName);
    $base = (substr($scriptName, -strlen($relative)) === $relative)
        ? substr($scriptName, 0, -strlen($relative))
        : '/';
    define('BASE_PATH', $base === '' ? '/' : $base);
    unset($projectRoot, $scriptFile, $scriptName, $relative, $base);
}

// ---- Don't advertise the technology stack ----
if (!headers_sent()) {
    header_remove('X-Powered-By');
}

// ---- Session hardening ----
// Force cookies to be HttpOnly (JS can't read them) and use a strict
// SameSite policy (mitigates CSRF via cross-site cookie sending).
// 'Secure' is enabled automatically when the request is over HTTPS so
// this doesn't break local HTTP development (e.g. XAMPP on localhost).
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    // Neutral cookie name instead of PHP's default "PHPSESSID".
    session_name('zs_session');
    session_start();
}

// ---- Basic security headers (set here so they apply regardless of
// web server type / .htaccess support) ----
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // In production this should not reveal exception details. We keep a
    // generic message and log the real error instead of echoing it.
    error_log('ZevarSazi DB connection failed: ' . $e->getMessage());
    die('Database connection failed. Please check includes/db.credentials.php and make sure the database has been imported.');
}
