<?php
/**
 * Live search endpoint (header search overlay + Compare popup).
 * Returns RAW values as JSON; the browser inserts them as text / escapes them.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$query  = normalize_search(input_str($_GET, 'q', 200));
$result = search_top_products($query, 5);
$stats  = get_review_stats_bulk(array_column($result['items'], 'id'));

$items = array_map(function ($p) use ($stats) {
    $data = product_popup_data($p, $stats[(int)$p['id']]);
    $data['slug'] = $p['slug'];
    return $data;
}, $result['items']);

echo json_encode([
    'mode'  => $result['mode'],
    'items' => $items,
    'query' => $query,
]);
