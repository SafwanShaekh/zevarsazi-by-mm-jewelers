<?php
/**
 * ============================================================
 *  ZevarSazi - Database Credentials and Environment Settings
 * ------------------------------------------------------------
 *  The values below are the LOCAL DEVELOPMENT defaults (XAMPP:
 *  user "root", no password). Do NOT put live server passwords
 *  in this file: it is tracked by git.
 *
 *  On the live server, use ONE of these instead:
 *
 *   1) Environment variables (set in cPanel / the hosting panel /
 *      Apache "SetEnv"):
 *        ZS_DB_HOST, ZS_DB_NAME, ZS_DB_USER, ZS_DB_PASS
 *
 *   2) A file named "db.credentials.local.php" next to this one
 *      (it is in .gitignore, so it is never committed):
 *
 *        <?php
 *        define('DB_HOST', 'localhost');
 *        define('DB_NAME', 'your_db_name');
 *        define('DB_USER', 'your_db_user');
 *        define('DB_PASS', 'your_strong_password');
 *
 *  Debug mode (shows PHP errors in the browser) is OFF unless
 *  you set ZS_DEBUG=1 or define('ZS_DEBUG', true) in the local
 *  file. Never enable it on the live site.
 *
 *  This file is protected two ways:
 *   1) includes/.htaccess denies all direct web requests to it.
 *   2) The guard below stops the script if it is ever requested
 *      directly (covers servers where .htaccess is ignored).
 * ============================================================
 */

if (!defined('ZEVARSAZI_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// 1) Server-only overrides (git-ignored).
if (is_file(__DIR__ . '/db.credentials.local.php')) {
    require __DIR__ . '/db.credentials.local.php';
}

// 2) Environment variables, then 3) local XAMPP defaults.
$zsEnv = static function ($name, $default) {
    $value = getenv($name);
    if ($value === false && isset($_SERVER[$name])) $value = $_SERVER[$name];
    return ($value === false || $value === null) ? $default : $value;
};

defined('DB_HOST')  || define('DB_HOST', $zsEnv('ZS_DB_HOST', 'localhost'));
defined('DB_NAME')  || define('DB_NAME', $zsEnv('ZS_DB_NAME', 'zevarsazi'));
defined('DB_USER')  || define('DB_USER', $zsEnv('ZS_DB_USER', 'root'));
defined('DB_PASS')  || define('DB_PASS', $zsEnv('ZS_DB_PASS', ''));
defined('ZS_DEBUG') || define('ZS_DEBUG', in_array(strtolower((string)$zsEnv('ZS_DEBUG', '0')), ['1', 'true', 'on', 'yes'], true));

unset($zsEnv);
