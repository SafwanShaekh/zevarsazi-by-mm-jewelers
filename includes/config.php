<?php
/**
 * ============================================================
 *  ZevarSazi - Application Bootstrap / Database Connection
 * ------------------------------------------------------------
 *  Database credentials and the debug switch live in
 *  includes/db.credentials.php (local defaults) or, on the live
 *  server, in environment variables / db.credentials.local.php.
 * ============================================================
 */

// Marks this request as a legitimate app entry point so that
// db.credentials.php (and other isolated includes) will load.
define('ZEVARSAZI_APP', true);

require_once __DIR__ . '/db.credentials.php';

// ---- Errors: log them, never show them to visitors (unless ZS_DEBUG) ----
ini_set('display_errors', ZS_DEBUG ? '1' : '0');
ini_set('display_startup_errors', ZS_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');   // keep argument values (passwords etc.) out of logs
error_reporting(E_ALL);

if (!ZS_DEBUG) {
    // Any uncaught error: log the details, show the visitor a plain message.
    set_exception_handler(function ($e) {
        error_log('ZevarSazi uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        zs_fail(500, 'Something went wrong on our side. Please try again in a moment.');
    });
}

/** Sends a short plain error page and stops. */
function zs_fail($status, $message) {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
    }
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex"><title>ZevarSazi</title></head>'
        . '<body style="font-family:sans-serif;max-width:560px;margin:80px auto;padding:0 16px;color:#333;text-align:center">'
        . '<h1 style="font-size:22px">ZevarSazi</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p><a href="' . htmlspecialchars(defined('BASE_PATH') ? BASE_PATH : '/', ENT_QUOTES, 'UTF-8') . '" style="color:#7a1c2b">Go to the homepage</a></p></body></html>';
    exit;
}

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

/** True when the current request came in over HTTPS (directly or via a proxy/CDN). */
function zs_is_https() {
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
}

/**
 * Starts the PHP session. Only the admin panel needs one, so public pages
 * never start a session: no cookie for visitors, and pages stay cacheable.
 */
function zs_session_start() {
    if (session_status() !== PHP_SESSION_NONE) return;
    ini_set('session.use_strict_mode', '1');     // reject session IDs the server didn't create
    ini_set('session.use_only_cookies', '1');    // never accept an ID from the URL
    ini_set('session.use_trans_sid', '0');
    ini_set('session.gc_maxlifetime', '7200');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_PATH,
        'domain'   => '',
        'secure'   => zs_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('zs_session');
    session_start();
}

// ---- Security headers (set here so they apply on any web server) ----
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    // Content Security Policy: every script, style and font is served from
    // this site, so an injected <script src="https://evil..."> can't load.
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; "
        . "frame-src https://maps.google.com https://www.google.com; "
        . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
        . (zs_is_https() ? '; upgrade-insecure-requests' : ''));
    if (zs_is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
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
    error_log('ZevarSazi DB connection failed: ' . $e->getMessage());
    zs_fail(503, 'The site is temporarily unavailable. Please try again shortly.');
}

// ---- Force HTTPS on the live domain ----
// Only when the "site_url" setting is https:// and this request is for that
// same host over plain http (so local XAMPP on http://localhost is untouched).
if (!zs_is_https() && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    $zsSiteUrl = (string)$pdo->query("SELECT `value` FROM settings WHERE `key` = 'site_url'")->fetchColumn();
    $zsSiteHost = strtolower((string)parse_url($zsSiteUrl, PHP_URL_HOST));
    $zsReqHost  = strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')));
    if (stripos($zsSiteUrl, 'https://') === 0 && $zsSiteHost !== ''
        && ($zsReqHost === $zsSiteHost || $zsReqHost === 'www.' . $zsSiteHost || 'www.' . $zsReqHost === $zsSiteHost)) {
        $zsUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        if ($zsUri === '' || $zsUri[0] !== '/') $zsUri = '/';
        header('Location: https://' . $zsReqHost . $zsUri, true, 301);
        exit;
    }
    unset($zsSiteUrl, $zsSiteHost, $zsReqHost);
}
