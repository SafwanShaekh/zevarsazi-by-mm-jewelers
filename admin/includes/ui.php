<?php
/**
 * Small view helpers shared by the admin pages (loaded by includes/header.php).
 * They only render HTML; no data is changed here.
 */

/**
 * Bootstrap pagination. $urlFor receives a page number and returns its URL.
 * Renders nothing when there is only one page.
 */
function admin_pagination($totalPages, $currentPage, callable $urlFor) {
    $totalPages = (int)$totalPages;
    $currentPage = (int)$currentPage;
    if ($totalPages <= 1) return;
    echo '<nav aria-label="Pagination"><ul class="pagination">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $active = $i === $currentPage;
        echo '<li class="page-item' . ($active ? ' active' : '') . '">'
            . '<a class="page-link" href="' . e($urlFor($i)) . '"' . ($active ? ' aria-current="page"' : '') . '>' . $i . '</a>'
            . '</li>';
    }
    echo '</ul></nav>';
}

/** Coloured badge for a review status (pending / approved / rejected). */
function admin_status_badge($status) {
    $map = [
        'approved' => 'badge-soft-success',
        'rejected' => 'badge-soft-danger',
        'pending'  => 'badge-soft-warning',
    ];
    $class = $map[$status] ?? 'badge-soft-secondary';
    return '<span class="badge ' . $class . ' text-capitalize">' . e($status) . '</span>';
}

/** Five stars, filled up to $rating, plus an accessible label. */
function admin_stars($rating) {
    $rating = max(0, min(5, (int)$rating));
    $html = '<span class="rating-stars" title="' . $rating . ' out of 5" aria-label="' . $rating . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<i class="' . ($i <= $rating ? 'ri-star-fill' : 'ri-star-fill off') . '"></i>';
    }
    return $html . '</span>';
}
