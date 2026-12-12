<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Only redirect back to known pages (never to an arbitrary URL).
// The form sends the page's script name; map it to that page's clean URL.
$allowedReturns = ['index.php' => '', 'page-about.php' => 'about'];
$return = $allowedReturns[input_str($_POST, 'return', 40)] ?? '';

function newsletter_redirect($return, $status) {
    header('Location: ' . url($return, true) . '?newsletter=' . $status . '#newsletter');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url($return, true));
    exit;
}

$guard = form_guard_check('newsletter', 1);
if ($guard === 'spam') newsletter_redirect($return, 'subscribed');   // don't tell bots they were caught
if ($guard !== '')     newsletter_redirect($return, 'expired');

$email = strtolower(input_str($_POST, 'email', 151));
if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    newsletter_redirect($return, 'error');
}

if (form_rate_limited('newsletter', 10, 3600)) newsletter_redirect($return, 'busy');   // 10 per hour per IP

$stmt = $pdo->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)');
$stmt->execute([$email]);

newsletter_redirect($return, $stmt->rowCount() > 0 ? 'subscribed' : 'exists');
