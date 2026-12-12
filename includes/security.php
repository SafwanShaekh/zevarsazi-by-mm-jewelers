<?php
/**
 * ============================================================
 *  ZevarSazi - Security helpers
 * ------------------------------------------------------------
 *  - input_str():      read a request value as a clean, length-capped string
 *  - client_ip():      the visitor's IP address (for rate limiting)
 *  - throttle_*():     database-backed rate limiting (login, public forms)
 *  - form_token():     anti-spam token for the public forms (no session needed)
 *  - safe_html():      allow-list cleaner for HTML written in the admin panel
 * ============================================================
 */

/**
 * Reads $source[$key] as a trimmed string. Arrays (e.g. "?q[]=x") become ''
 * instead of crashing the page, and the value is cut to $maxLength characters.
 */
function input_str(array $source, $key, $maxLength = 255) {
    $value = $source[$key] ?? '';
    if (!is_string($value)) return '';
    $value = trim(str_replace("\0", '', $value));
    if (!preg_match('//u', $value)) {                    // not valid UTF-8
        $value = function_exists('mb_convert_encoding') ? mb_convert_encoding($value, 'UTF-8', 'UTF-8') : '';
    }
    return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength) : substr($value, 0, $maxLength);
}

/** Character length of a string (multibyte-safe). */
function str_len($value) {
    return function_exists('mb_strlen') ? mb_strlen((string)$value) : strlen((string)$value);
}

/**
 * The visitor's IP address. Uses REMOTE_ADDR, which can't be faked.
 * If the site sits behind Cloudflare or another proxy, set the environment
 * variable ZS_TRUSTED_PROXY=1 so the real visitor address is used instead.
 */
function client_ip() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $trust = getenv('ZS_TRUSTED_PROXY') ?: ($_SERVER['ZS_TRUSTED_PROXY'] ?? '');
    if ($trust === '1') {
        $forwarded = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? (explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '')[0] ?? '');
        $forwarded = trim($forwarded);
        if (filter_var($forwarded, FILTER_VALIDATE_IP)) $ip = $forwarded;
    }
    return $ip;
}

/**
 * A one-way code for the visitor's IP address, used in rate-limit records so
 * the database never stores real IP addresses (see the privacy policy).
 */
function ip_key() {
    return substr(hash_hmac('sha256', client_ip(), app_secret() . '|ip'), 0, 32);
}

/* ------------------------------------------------------------------
 *  Rate limiting
 *  Each event (e.g. a failed login) is stored as one row with a key such
 *  as "login-ip:1.2.3.4". throttle_count() counts recent rows for a key.
 * ------------------------------------------------------------------ */

function throttle_table() {
    global $pdo;
    static $ready = false;
    if ($ready) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS `throttle` (
        `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
        `bucket` varchar(190) NOT NULL,
        `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
        PRIMARY KEY (`id`),
        KEY `bucket_time` (`bucket`, `created_at`),
        KEY `created_at` (`created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready = true;
}

/** Number of events recorded for $bucket in the last $seconds. */
function throttle_count($bucket, $seconds) {
    global $pdo;
    throttle_table();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM throttle WHERE bucket = ? AND created_at > (NOW() - INTERVAL ? SECOND)');
    $stmt->execute([substr($bucket, 0, 190), (int)$seconds]);
    return (int)$stmt->fetchColumn();
}

/** Records one event for $bucket (and now and then deletes rows older than a day). */
function throttle_hit($bucket) {
    global $pdo;
    throttle_table();
    $pdo->prepare('INSERT INTO throttle (bucket) VALUES (?)')->execute([substr($bucket, 0, 190)]);
    // Records older than a day are never needed (the longest window is 1 hour).
    $pdo->exec('DELETE FROM throttle WHERE created_at < (NOW() - INTERVAL 1 DAY)');
}

/** Removes all events for $bucket (e.g. after a successful login). */
function throttle_clear($bucket) {
    global $pdo;
    throttle_table();
    $pdo->prepare('DELETE FROM throttle WHERE bucket = ?')->execute([substr($bucket, 0, 190)]);
}

/* ------------------------------------------------------------------
 *  Anti-spam token for public forms (contact, review, newsletter)
 *  A signed timestamp: forms posted from another site, replayed after a
 *  day, or submitted faster than a person could type are rejected.
 *  No session is needed, so public pages stay cookie-free and cacheable.
 * ------------------------------------------------------------------ */

/** Site-wide secret key, created automatically the first time it is needed. */
function app_secret() {
    global $pdo;
    static $secret = null;
    if ($secret !== null) return $secret;
    $env = getenv('ZS_APP_SECRET') ?: ($_SERVER['ZS_APP_SECRET'] ?? '');
    if (is_string($env) && strlen($env) >= 32) return $secret = $env;
    $stmt = $pdo->prepare("SELECT `value` FROM settings WHERE `key` = 'app_secret'");
    $stmt->execute();
    $secret = (string)$stmt->fetchColumn();
    if (strlen($secret) < 32) {
        $pdo->prepare("INSERT IGNORE INTO settings (`key`, `value`) VALUES ('app_secret', ?)")->execute([bin2hex(random_bytes(32))]);
        $stmt->execute();
        $secret = (string)$stmt->fetchColumn();
    }
    return $secret;
}

/** Token for a public form; $form names the form ("contact", "review", "newsletter"). */
function form_token($form) {
    $time = (string)time();
    return $time . '.' . hash_hmac('sha256', $form . '|' . $time, app_secret());
}

/** Hidden fields every public form includes: the token and an empty "website" trap field. */
function form_guard_fields($form) {
    return '<input type="hidden" name="form_token" value="' . e(form_token($form)) . '">'
        . '<div class="zs-hp" aria-hidden="true"><label>Leave this empty<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label></div>';
}

/**
 * Checks a public form submission. Returns '' when it looks genuine, or a
 * short reason ("spam", "expired") when it should be rejected.
 */
function form_guard_check($form, $minSeconds = 2, $maxSeconds = 86400) {
    if (input_str($_POST, 'website', 200) !== '') return 'spam';          // bots fill every field
    $token = input_str($_POST, 'form_token', 200);
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) return 'expired';
    $expected = hash_hmac('sha256', $form . '|' . $parts[0], app_secret());
    if (!hash_equals($expected, $parts[1])) return 'expired';
    $age = time() - (int)$parts[0];
    if ($age < $minSeconds) return 'spam';                               // posted too fast for a person
    if ($age > $maxSeconds) return 'expired';
    return '';
}

/**
 * Rate limit for a public form: at most $max submissions per IP in $seconds.
 * Returns true when the visitor is over the limit (and records nothing).
 */
function form_rate_limited($form, $max, $seconds) {
    $bucket = 'form-' . $form . ':' . ip_key();
    if (throttle_count($bucket, $seconds) >= $max) {
        error_log('ZevarSazi rate limit: ' . $form . ' form from ' . client_ip());
        return true;
    }
    throttle_hit($bucket);
    return false;
}

/* ------------------------------------------------------------------
 *  HTML written in the admin panel (guides, collection intros)
 *  Only plain formatting tags survive; scripts, event handlers, styles
 *  and javascript: links are removed. Protects visitors even if an admin
 *  account is ever misused.
 * ------------------------------------------------------------------ */

function safe_html($html) {
    $html = (string)$html;
    if (trim($html) === '') return '';
    static $cache = [];
    $cacheKey = md5($html);
    if (isset($cache[$cacheKey])) return $cache[$cacheKey];
    if (!class_exists('DOMDocument')) return $cache[$cacheKey] = e(strip_tags($html));

    $allowed = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 'u' => [],
        'h2' => ['id'], 'h3' => ['id'], 'h4' => ['id'], 'ul' => [], 'ol' => [], 'li' => [],
        'a' => ['href', 'title', 'target', 'rel'], 'blockquote' => [], 'span' => [], 'small' => [],
        'table' => [], 'thead' => [], 'tbody' => [], 'tr' => [], 'th' => ['scope', 'colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'], 'img' => ['src', 'alt', 'width', 'height', 'loading'],
        'figure' => [], 'figcaption' => [], 'hr' => [], 'div' => [], 'sup' => [], 'sub' => [],
    ];
    $drop = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea',
             'select', 'svg', 'math', 'link', 'meta', 'base', 'noscript', 'template', 'frame', 'frameset'];

    $doc = new DOMDocument();
    $prev = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div id="zs-safe-root">' . $html . '</div>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $root = $doc->getElementById('zs-safe-root');
    if (!$root) return $cache[$cacheKey] = e(strip_tags($html));

    $walk = function (DOMNode $node) use (&$walk, $allowed, $drop) {
        for ($child = $node->firstChild; $child !== null; $child = $next) {
            $next = $child->nextSibling;
            if ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) continue;
            $tag = strtolower($child->nodeName);
            if (in_array($tag, $drop, true)) { $node->removeChild($child); continue; }
            if (!isset($allowed[$tag])) {
                // Unknown tag: keep its text and children, drop the tag itself.
                $walk($child);
                while ($child->firstChild) $node->insertBefore($child->firstChild, $child);
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attr) {
                $name = strtolower($attr->nodeName);
                if (!in_array($name, $allowed[$tag], true)) { $child->removeAttribute($attr->nodeName); continue; }
                if ($name === 'href' || $name === 'src') {
                    $v = trim(preg_replace('/[\x00-\x20]+/', '', $attr->nodeValue));
                    $ok = preg_match('~^(https?://|mailto:|tel:|/|#|\./|[a-z0-9_\-][a-z0-9_\-./]*(\?|#|$))~i', $v)
                        && !preg_match('~^(javascript|data|vbscript):~i', $v);
                    if ($name === 'src' && preg_match('~^(mailto|tel):~i', $v)) $ok = false;
                    if (!$ok) $child->removeAttribute($attr->nodeName);
                }
            }
            if ($tag === 'a' && strtolower($child->getAttribute('target')) === '_blank') {
                $child->setAttribute('rel', 'noopener noreferrer');
            }
            $walk($child);
        }
    };
    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
    return $cache[$cacheKey] = $out;
}

/* ------------------------------------------------------------------
 *  Admin password rules
 * ------------------------------------------------------------------ */

/**
 * Returns '' if $password is acceptable for an admin account, otherwise a
 * short explanation. Rules: 10 to 72 characters, not a well-known password,
 * and not based on the username or the shop's name.
 */
function admin_password_problem($password, $username = '') {
    $password = (string)$password;
    if (str_len($password) < 10) return 'Use at least 10 characters.';
    if (strlen($password) > 72)  return 'Use at most 72 characters.';

    $lower = strtolower($password);
    $plain = preg_replace('/[^a-z0-9]/', '', $lower);
    $common = ['password', 'passw0rd', 'admin', 'administrator', 'qwerty', 'qwertyuiop', 'asdfgh', 'zxcvbn',
               'letmein', 'welcome', 'iloveyou', 'monkey', 'dragon', 'football', 'baseball', 'sunshine',
               'princess', 'master', 'superman', 'trustno1', 'pakistan', 'karachi', 'lahore', 'islamabad',
               'zevarsazi', 'zevar', 'jewellery', 'jewelry', 'jewellers', 'gold', 'diamond', 'abc123',
               'changeme', 'default', 'secret', 'login', 'test', 'guest', 'user', 'root', 'shop', 'store'];
    $stripped = preg_replace('/\d+$/', '', $plain);              // "admin12345" -> "admin"
    foreach ($common as $word) {
        if ($plain === $word || $stripped === $word || $stripped === $word . $word) {
            return 'That password is too easy to guess.';
        }
    }
    if (preg_match('/^(\d+|[a-z]+)$/', $lower) && preg_match('/^(0123456789|1234567890|9876543210)/', $lower . '0123456789')) {
        return 'That password is too easy to guess.';
    }
    if (preg_match('/^(.)\1+$/', $password) || preg_match('/^(..?.?)\1{2,}$/', $password)) {
        return 'That password is too easy to guess.';
    }
    if (ctype_digit($password) && strlen($password) < 16) return 'Mix letters with the numbers.';
    $user = strtolower(trim((string)$username));
    if ($user !== '' && strlen($user) >= 3 && strpos($plain, preg_replace('/[^a-z0-9]/', '', $user)) !== false) {
        return 'Don\'t include your username in the password.';
    }
    if (strpos($plain, 'zevarsazi') !== false) return 'Don\'t base the password on the shop\'s name.';
    return '';
}
