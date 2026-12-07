<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('shop', true));
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$slug      = trim($_POST['slug'] ?? '');
$author    = trim($_POST['author'] ?? '');
$email     = trim($_POST['email'] ?? '');
$comment   = trim($_POST['comment'] ?? '');
$rating    = (int)($_POST['rating'] ?? 5);

$product = get_product_by_id($productId);

if (!$product || $author === '' || $email === '' || $comment === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . url('product/' . rawurlencode($slug), true) . '?review=error#reviews');
    exit;
}

$rating = max(1, min(5, $rating));

$stmt = $pdo->prepare("INSERT INTO reviews (product_id, author_name, author_email, rating, comment, status) VALUES (?, ?, ?, ?, ?, 'pending')");
$stmt->execute([$product['id'], $author, $email, $rating, $comment]);

header('Location: ' . product_url($product, true) . '?review=pending#reviews');
exit;
