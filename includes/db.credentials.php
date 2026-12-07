<?php
/**
 * ============================================================
 *  ZevarSazi - Database Credentials (ISOLATED FILE)
 * ------------------------------------------------------------
 *  Keep this file's real values OUT of version control / zips
 *  you share with anyone. Update DB_HOST / DB_NAME / DB_USER /
 *  DB_PASS below to match your hosting / XAMPP / cPanel
 *  database credentials.
 *
 *  This file is protected two ways:
 *   1) includes/.htaccess denies all direct web requests to it.
 *   2) The guard below kills the script if it is ever requested
 *      directly (covers servers where .htaccess is ignored,
 *      e.g. Nginx, or AllowOverride None on Apache).
 * ============================================================
 */

// Guard: this file must only ever be loaded via require/include
// from another PHP script, never requested directly by a browser.
if (!defined('ZEVARSAZI_APP')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'zevarsazi');
define('DB_USER', 'root');
define('DB_PASS', '');
