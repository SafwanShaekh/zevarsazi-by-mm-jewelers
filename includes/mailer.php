<?php
/**
 * ZevarSazi - email alerts to the shop owner.
 *
 * When a customer sends a contact message or writes a review, an email is
 * sent to the "Alert email" address set in Admin > Settings. Nothing is
 * sent if that address is empty.
 *
 * Mail goes out through PHP's mail(), which works on normal cPanel / shared
 * hosting. It does not work on a local XAMPP install (no mail server); the
 * failure is only logged and the customer's form still works.
 *
 * The email is sent after the customer's browser has been redirected, so a
 * slow mail server never makes the website feel slow.
 */
if (!defined('ZEVARSAZI_APP')) { http_response_code(403); exit; }

/** The address alerts are sent to, or '' when alerts are switched off. */
function alert_email() {
    $to = trim((string)get_setting('notify_email'));
    return filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : '';
}

/**
 * The "From" address. Hosts only deliver mail reliably when it comes from
 * the site's own domain, so the default is noreply@<your domain>.
 */
function mail_from_address() {
    $from = trim((string)get_setting('mail_from'));
    if ($from !== '' && filter_var($from, FILTER_VALIDATE_EMAIL)) return $from;
    $host = strtolower((string)parse_url((string)get_setting('site_url'), PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    if ($host === '' || $host === 'localhost' || !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $host)) {
        $host = 'zevarsazi.com';
    }
    return 'noreply@' . $host;
}

/** Removes line breaks and control characters (stops email header injection). */
function mail_header_clean($s) {
    return trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$s));
}

/**
 * Sends a plain-text email. Returns true if the server accepted it.
 * $replyTo (optional) lets the owner press "Reply" to answer the customer.
 */
function send_plain_mail($to, $subject, $body, $replyTo = '') {
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

    $from    = mail_from_address();
    $subject = mail_header_clean($subject);
    $subject = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n")
        : '=?UTF-8?B?' . base64_encode($subject) . '?=';

    $headers = [
        'From: ZevarSazi Website <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'X-Auto-Response-Suppress: All',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . mail_header_clean($replyTo);
    }

    $body = str_replace(["\r\n", "\r"], "\n", (string)$body);
    $body = chunk_split(base64_encode(str_replace("\n", "\r\n", $body)));

    // "-f" sets the bounce address to our own domain (helps delivery on cPanel).
    $params = preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+$/', $from) ? '-f' . $from : '';

    $ok = @mail($to, $subject, $body, implode("\r\n", $headers), $params);
    if (!$ok) error_log('ZevarSazi: could not send email "' . mail_header_clean($subject) . '" (check the server\'s mail settings)');
    return $ok;
}

/** Link to an admin page for use in emails, or '' if the site address isn't set. */
function admin_link($page) {
    $site = rtrim((string)get_setting('site_url'), '/');
    return preg_match('~^https?://[^/\s]+$~i', $site) ? $site . '/admin/' . $page : '';
}

/**
 * Runs $task after the response has gone to the visitor's browser.
 * Use for slow work such as sending email.
 */
function run_after_response(callable $task) {
    register_shutdown_function(function () use ($task) {
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();            // PHP-FPM: the browser gets the redirect now
        } elseif (!headers_sent()) {
            header('Connection: close');         // Apache module: tell the browser we're done
            header('Content-Length: 0');
            flush();
        }
        ignore_user_abort(true);
        try {
            $task();
        } catch (Throwable $e) {
            error_log('ZevarSazi: email alert failed: ' . $e->getMessage());
        }
    });
}

/** Emails the owner about a new contact-form message. */
function alert_new_message($name, $email, $message) {
    $to = alert_email();
    if ($to === '') return;
    $link = admin_link('contact-messages');
    $body = "You have a new message from the ZevarSazi website.\n\n"
          . "Name:  " . mail_header_clean($name) . "\n"
          . "Email: " . mail_header_clean($email) . "\n\n"
          . "Message:\n" . $message . "\n\n"
          . "Press Reply to answer " . mail_header_clean($name) . " by email."
          . ($link !== '' ? "\nAll messages: " . $link : '') . "\n";
    run_after_response(function () use ($to, $name, $email, $body) {
        send_plain_mail($to, 'New message from ' . mb_substr(mail_header_clean($name), 0, 60), $body, $email);
    });
}

/** Emails the owner about a new review waiting for approval. */
function alert_new_review($product, $name, $email, $rating, $comment) {
    $to = alert_email();
    if ($to === '') return;
    $link  = admin_link('reviews');
    $stars = str_repeat('★', (int)$rating) . str_repeat('☆', 5 - (int)$rating);
    $body = "A new review is waiting for your approval. It will not appear on the website until you approve it.\n\n"
          . "Product: " . mail_header_clean($product['name']) . "\n"
          . "Rating:  " . $stars . " (" . (int)$rating . " of 5)\n"
          . "Name:    " . mail_header_clean($name) . "\n"
          . "Email:   " . mail_header_clean($email) . "\n\n"
          . "Review:\n" . $comment . "\n"
          . ($link !== '' ? "\nApprove or reject it here: " . $link . "\n" : '');
    $subject = 'New ' . (int)$rating . '-star review: ' . mb_substr(mail_header_clean($product['name']), 0, 60);
    run_after_response(function () use ($to, $subject, $body) {
        send_plain_mail($to, $subject, $body);
    });
}
