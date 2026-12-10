<?php
/**
 * Customer data export: reviews, testimonials, contact messages and newsletter subscribers.
 * Each data set is described once here; admin/customer-export.php turns the chosen ones
 * into one Excel workbook (a sheet per data set) or CSV files.
 *
 * Only the columns listed here are exported. All queries are fixed SQL with bound
 * parameters for the filters (date range, review status).
 */

require_once __DIR__ . '/spreadsheet.php';

/**
 * Data set definitions: key => [label, sheet/file name, description].
 * The order here is the order of the sheets in the workbook.
 */
function zs_customer_datasets()
{
    return [
        'reviews'      => ['Product reviews', 'Reviews', 'Name, email, product, rating, status and comment.'],
        'testimonials' => ['Testimonials', 'Testimonials', 'Customer name, title, rating, shown/hidden and comment.'],
        'messages'     => ['Contact messages', 'Contact Messages', 'Name, email, read/unread and message.'],
        'subscribers'  => ['Newsletter subscribers', 'Subscribers', 'Email address and signup date.'],
    ];
}

/** Number of records in each data set (for the export page). */
function zs_customer_dataset_counts(PDO $pdo)
{
    return [
        'reviews'      => (int)$pdo->query('SELECT COUNT(*) FROM reviews')->fetchColumn(),
        'testimonials' => (int)$pdo->query('SELECT COUNT(*) FROM testimonials')->fetchColumn(),
        'messages'     => (int)$pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn(),
        'subscribers'  => (int)$pdo->query('SELECT COUNT(*) FROM newsletter_subscribers')->fetchColumn(),
    ];
}

/**
 * Returns ['header' => [...], 'rows' => [...], 'widths' => [...], 'numeric' => [...]] for one data set.
 * $filters: from / to ('Y-m-d' or ''), review_status ('all'|'pending'|'approved'|'rejected').
 */
function zs_customer_dataset(PDO $pdo, $key, array $filters)
{
    switch ($key) {
        case 'reviews':
            [$where, $params] = zs_customer_date_where('r.created_at', $filters);
            if (in_array($filters['review_status'] ?? 'all', ['pending', 'approved', 'rejected'], true)) {
                $where[] = 'r.status = ?';
                $params[] = $filters['review_status'];
            }
            $stmt = $pdo->prepare('SELECT r.created_at, r.author_name, r.author_email, r.rating, r.status, r.comment,
                                          p.name AS product_name, p.sku AS product_sku
                                     FROM reviews r LEFT JOIN products p ON p.id = r.product_id'
                . zs_customer_where_sql($where) . ' ORDER BY r.created_at DESC, r.id DESC');
            $stmt->execute($params);
            $rows = [];
            foreach ($stmt as $r) {
                $rows[] = [zs_customer_date($r['created_at']), $r['author_name'], $r['author_email'],
                    $r['product_name'] ?? '(deleted product)', $r['product_sku'] ?? '', (int)$r['rating'],
                    ucfirst($r['status']), $r['comment']];
            }
            return ['header' => ['Date', 'Name', 'Email', 'Product', 'Product SKU', 'Rating', 'Status', 'Comment'],
                    'rows' => $rows, 'widths' => [17, 22, 30, 32, 14, 8, 11, 70], 'numeric' => [5]];

        case 'testimonials':
            [$where, $params] = zs_customer_date_where('created_at', $filters);
            $stmt = $pdo->prepare('SELECT created_at, customer_name, title, rating, status, comment FROM testimonials'
                . zs_customer_where_sql($where) . ' ORDER BY created_at DESC, id DESC');
            $stmt->execute($params);
            $rows = [];
            foreach ($stmt as $t) {
                $rows[] = [zs_customer_date($t['created_at']), $t['customer_name'], $t['title'] ?? '', (int)$t['rating'],
                    $t['status'] ? 'Shown' : 'Hidden', $t['comment']];
            }
            return ['header' => ['Date', 'Customer Name', 'Title', 'Rating', 'Status', 'Comment'],
                    'rows' => $rows, 'widths' => [17, 24, 30, 8, 10, 80], 'numeric' => [3]];

        case 'messages':
            [$where, $params] = zs_customer_date_where('created_at', $filters);
            $stmt = $pdo->prepare('SELECT created_at, name, email, is_read, message FROM contact_messages'
                . zs_customer_where_sql($where) . ' ORDER BY created_at DESC, id DESC');
            $stmt->execute($params);
            $rows = [];
            foreach ($stmt as $m) {
                $rows[] = [zs_customer_date($m['created_at']), $m['name'], $m['email'], $m['is_read'] ? 'Read' : 'Unread', $m['message']];
            }
            return ['header' => ['Date', 'Name', 'Email', 'Status', 'Message'],
                    'rows' => $rows, 'widths' => [17, 24, 32, 10, 90], 'numeric' => []];

        case 'subscribers':
            [$where, $params] = zs_customer_date_where('created_at', $filters);
            $stmt = $pdo->prepare('SELECT email, created_at FROM newsletter_subscribers'
                . zs_customer_where_sql($where) . ' ORDER BY created_at DESC, id DESC');
            $stmt->execute($params);
            $rows = [];
            foreach ($stmt as $s) {
                $rows[] = [$s['email'], zs_customer_date($s['created_at'])];
            }
            return ['header' => ['Email', 'Subscribed On'], 'rows' => $rows, 'widths' => [36, 17], 'numeric' => []];
    }
    throw new SpreadsheetException('Unknown data set.');
}

/** WHERE parts for an inclusive date range on $column. */
function zs_customer_date_where($column, array $filters)
{
    $where = [];
    $params = [];
    if (!empty($filters['from'])) {
        $where[] = $column . ' >= ?';
        $params[] = $filters['from'] . ' 00:00:00';
    }
    if (!empty($filters['to'])) {
        $where[] = $column . ' <= ?';
        $params[] = $filters['to'] . ' 23:59:59';
    }
    return [$where, $params];
}

function zs_customer_where_sql(array $where)
{
    return $where ? ' WHERE ' . implode(' AND ', $where) : '';
}

function zs_customer_date($timestamp)
{
    $t = strtotime((string)$timestamp);
    return $t ? date('Y-m-d H:i', $t) : '';
}

/** Returns a 'Y-m-d' string if $value is a real calendar date, else ''. */
function zs_customer_valid_date($value)
{
    $value = trim((string)$value);
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $value : '';
}
