<?php
/**
 * ZevarSazi - XML sitemap, served at /sitemap.xml
 *
 * Lists every public, indexable page: home, collections (categories,
 * materials, bridal and men's), information pages, guides and products.
 * Filtered / search / paginated shop views are left out on purpose.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

global $pdo;

$urls = [];
$add = function ($path, $lastmod = null) use (&$urls) {
    $urls[] = [absolute_url($path), $lastmod ? date('Y-m-d', strtotime($lastmod)) : null];
};

$latestProduct = $pdo->query('SELECT MAX(updated_at) FROM products WHERE status = 1')->fetchColumn() ?: null;
$latestGuide   = $pdo->query('SELECT MAX(updated_at) FROM guides WHERE status = 1 AND published_at <= NOW()')->fetchColumn() ?: null;

// Home and main collections
$add('', $latestProduct);
$add('shop', $latestProduct);
$add('bridal-jewellery', $latestProduct);
$add('mens-jewellery', $latestProduct);

foreach (get_categories() as $cat) {
    if ($cat['slug'] === BRIDAL_CATEGORY_SLUG) continue; // its page is /bridal-jewellery
    $add(category_url($cat));
}
foreach (get_types() as $type) {
    $add(type_url($type));
}

// Information pages
foreach (['custom-jewellery', 'jewellery-repair', 'delivery-payment', 'about', 'contact', 'faq', 'privacy-policy'] as $page) {
    $add($page);
}

// Guides
$add('guides', $latestGuide);
$guides = $pdo->query('SELECT slug, updated_at FROM guides WHERE status = 1 AND published_at <= NOW() ORDER BY published_at DESC')->fetchAll();
foreach ($guides as $g) {
    $add(guide_url($g), $g['updated_at']);
}

// Products
$products = $pdo->query('SELECT slug, updated_at FROM products WHERE status = 1 ORDER BY created_at DESC')->fetchAll();
foreach ($products as $p) {
    $add(product_url($p), $p['updated_at']);
}

header('Content-Type: application/xml; charset=utf-8');
header('X-Robots-Tag: noindex');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$loc, $lastmod]) {
    echo "  <url>\n    <loc>" . htmlspecialchars($loc, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if ($lastmod) echo "    <lastmod>$lastmod</lastmod>\n";
    echo "  </url>\n";
}
echo "</urlset>\n";
