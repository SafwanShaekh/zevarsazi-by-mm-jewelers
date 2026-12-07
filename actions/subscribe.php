<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Only redirect back to known pages (never to an arbitrary URL).
// The form sends the page's script name; map it to that page's clean URL.
$allowedReturns = ['index.php' => '', 'page-about.php' => 'about'];
$return = $allowedReturns[$_POST['return'] ?? ''] ?? '';

function newsletter_redirect($return, $status) {
    header('Location: ' . url($return, true) . '?newsletter=' . $status . '#newsletter');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url($return, true));
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    newsletter_redirect($return, 'error');
}

$stmt = $pdo->prepare('INSERT IGNORE INTO newsletter_subscribers (email) VALUES (?)');
$stmt->execute([$email]);

newsletter_redirect($return, $stmt->rowCount() > 0 ? 'subscribed' : 'exists');
