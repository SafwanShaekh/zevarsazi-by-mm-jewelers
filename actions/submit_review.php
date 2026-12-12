<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('shop', true));
    exit;
}

$productId = (int)input_str($_POST, 'product_id', 12);
$product   = $productId > 0 ? get_product_by_id($productId) : null;
if (!$product || (int)$product['status'] !== 1) {
    header('Location: ' . url('shop', true));
    exit;
}

function review_redirect($product, $status) {
    header('Location: ' . product_url($product, true) . '?review=' . $status . '#reviews');
    exit;
}

$guard = form_guard_check('review');
if ($guard === 'spam') review_redirect($product, 'pending');   // don't tell bots they were caught
if ($guard !== '')     review_redirect($product, 'expired');

$author  = input_str($_POST, 'author', 101);
$email   = input_str($_POST, 'email', 151);
$comment = input_str($_POST, 'comment', 3001);
$rating  = max(1, min(5, (int)input_str($_POST, 'rating', 2)));

if ($author === '' || $comment === '' || str_len($author) > 100 || str_len($email) > 150
    || str_len($comment) > 3000 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    review_redirect($product, 'error');
}

if (form_rate_limited('review', 5, 3600)) review_redirect($product, 'busy');   // 5 reviews per hour per IP

$stmt = $pdo->prepare("INSERT INTO reviews (product_id, author_name, author_email, rating, comment, status) VALUES (?, ?, ?, ?, ?, 'pending')");
$stmt->execute([$product['id'], $author, $email, $rating, $comment]);

alert_new_review($product, $author, $email, $rating, $comment);   // emailed after the redirect

review_redirect($product, 'pending');
