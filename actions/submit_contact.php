<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

function contact_redirect($status) {
    header('Location: ' . url('contact', true) . '?contact=' . $status . '#contact-form');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('contact', true));
    exit;
}

// Spam checks: signed form token + hidden trap field, then a per-IP limit.
$guard = form_guard_check('contact');
if ($guard === 'spam') contact_redirect('sent');      // don't tell bots they were caught
if ($guard !== '')     contact_redirect('expired');

$name    = input_str($_POST, 'name', 101);
$email   = input_str($_POST, 'email', 151);
$message = input_str($_POST, 'message', 5001);

if ($name === '' || $message === '' || str_len($name) > 100 || str_len($email) > 150
    || str_len($message) > 5000 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    contact_redirect('error');
}

if (form_rate_limited('contact', 5, 3600)) contact_redirect('busy');   // 5 messages per hour per IP

$stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)');
$stmt->execute([$name, $email, $message]);

alert_new_message($name, $email, $message);   // emailed after the redirect

contact_redirect('sent');
