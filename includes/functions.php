<?php
/**
 * ============================================================
 *  ZevarSazi - Shared Helper Functions
 * ============================================================
 */

/** Safely truncates a string without requiring the mbstring extension. */
function truncate_str($text, $length = 160, $suffix = '…') {
    $text = trim((string)$text);
    if (function_exists('mb_strlen')) {
        if (mb_strlen($text) <= $length) return $text;
        return mb_substr($text, 0, $length) . $suffix;
    }
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $suffix;
}

function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = trim($text, '-');
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = strtolower($text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    if (empty($text)) {
        $text = 'n-a-' . time();
    }
    return $text;
}

function get_setting($key, $default = '') {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $stmt = $pdo->query('SELECT `key`, `value` FROM settings');
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['key']] = $row['value'];
        }
    }
    return isset($cache[$key]) ? $cache[$key] : $default;
}

/** True if the product genuinely has a sale price lower than the regular price. */
function has_sale($product) {
    $sale = isset($product['sale_price']) ? (float)$product['sale_price'] : 0;
    $price = isset($product['price']) ? (float)$product['price'] : 0;
    return $sale > 0 && $sale < $price;
}

/** Returns the price that should be displayed/used: sale price if it's a real positive value, else the regular price. */
function effective_price($product) {
    $sale = isset($product['sale_price']) ? (float)$product['sale_price'] : 0;
    $price = isset($product['price']) ? (float)$product['price'] : 0;
    return ($sale > 0) ? $sale : $price;
}

function currency($amount) {
    if ($amount === null) return '';
    return get_setting('currency_symbol', 'Rs.') . ' ' . number_format((float)$amount, 0);
}

/** Returns a usable <img> src for a product image, falling back to a placeholder. */
function product_img($path) {
    if (empty($path)) {
        return 'media/product/1.jpg';
    }
    return $path;
}

/** All categories, loaded once per request. */
function get_categories() {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
    }
    return $cache;
}

/** All types, loaded once per request. */
function get_types() {
    global $pdo;
    static $cache = null;
    if ($cache === null) {
        $cache = $pdo->query('SELECT * FROM types ORDER BY name ASC')->fetchAll();
    }
    return $cache;
}

function get_category_name($id) {
    if (!$id) return '';
    static $names = null;
    if ($names === null) $names = array_column(get_categories(), 'name', 'id');
    return $names[$id] ?? '';
}

function get_type_name($id) {
    if (!$id) return '';
    static $names = null;
    if ($names === null) $names = array_column(get_types(), 'name', 'id');
    return $names[$id] ?? '';
}

/**
 * Fetch products with optional category / type filters + pagination.
 * $filters = ['category' => [ids], 'type' => [ids]]
 * Returns ['items' => [...], 'total' => int]
 */
function get_products($filters = [], $page = 1, $perPage = 12) {
    global $pdo;

    $where  = ['status = 1'];
    $params = [];

    if (!empty($filters['category'])) {
        $in = implode(',', array_fill(0, count($filters['category']), '?'));
        $where[] = "category_id IN ($in)";
        foreach ($filters['category'] as $c) $params[] = $c;
    }
    if (!empty($filters['type'])) {
        $in = implode(',', array_fill(0, count($filters['type']), '?'));
        $where[] = "type_id IN ($in)";
        foreach ($filters['type'] as $t) $params[] = $t;
    }
    $search = normalize_search($filters['search'] ?? '');
    if ($search !== '') {
        $where[] = '(name LIKE ? OR sku LIKE ?)';
        $params[] = '%' . like_escape($search) . '%';
        $params[] = '%' . like_escape($search) . '%';
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $page    = max(1, (int)$page);
    $perPage = max(1, (int)$perPage);
    $offset  = ($page - 1) * $perPage;

    $sql = "SELECT * FROM products WHERE $whereSql ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    return ['items' => $items, 'total' => $total];
}

function get_product_by_slug($slug) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM products WHERE slug = ? AND status = 1');
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

function get_product_by_id($id) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function get_product_gallery($productId) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC');
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function get_related_products($categoryId, $excludeId, $limit = 8) {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM products WHERE category_id = ? AND id != ? AND status = 1 ORDER BY created_at DESC LIMIT ' . (int)$limit);
    $stmt->execute([$categoryId, $excludeId]);
    return $stmt->fetchAll();
}

function get_approved_reviews($productId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = ? AND status = 'approved' ORDER BY created_at DESC");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

function get_review_stats($productId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(AVG(rating),0) AS avg_rating FROM reviews WHERE product_id = ? AND status = 'approved'");
    $stmt->execute([$productId]);
    $row = $stmt->fetch();
    return [
        'count' => (int)$row['cnt'],
        'avg'   => round((float)$row['avg_rating']),
    ];
}

/**
 * Review stats for many products in one query.
 * Returns [productId => ['count' => int, 'avg' => int]]; products with no
 * approved reviews get count 0 / avg 0.
 */
function get_review_stats_bulk(array $productIds) {
    global $pdo;
    $ids = array_values(array_unique(array_map('intval', $productIds)));
    $stats = [];
    foreach ($ids as $id) $stats[$id] = ['count' => 0, 'avg' => 0];
    if (empty($ids)) return $stats;

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT product_id, COUNT(*) AS cnt, AVG(rating) AS avg_rating
                           FROM reviews WHERE status = 'approved' AND product_id IN ($in)
                           GROUP BY product_id");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $row) {
        $stats[(int)$row['product_id']] = [
            'count' => (int)$row['cnt'],
            'avg'   => round((float)$row['avg_rating']),
        ];
    }
    return $stats;
}

/**
 * Clean, site-relative URL for a page, e.g. url('shop') or url('product/gold-ring').
 * Public pages have <base href="BASE_PATH">, so these resolve from the site root.
 * Pass $absolute = true for a path that also works without the <base> tag
 * (redirects from /actions, links from the admin panel).
 */
function url($path = '', $absolute = false) {
    $path = ltrim((string)$path, '/');
    if ($absolute) return BASE_PATH . $path;
    return $path === '' ? './' : $path;
}

/** URL of a product's detail page: product/<slug> */
function product_url($product, $absolute = false) {
    return url('product/' . rawurlencode($product['slug']), $absolute);
}

/** Display price for cards/popups: the effective price, or "Contact Us" when hidden. */
function display_price($product) {
    return $product['show_price'] ? currency(effective_price($product)) : 'Contact Us';
}

/**
 * Data used by the Compare / Quick View popups (and the search endpoint).
 * Values are RAW (not HTML-escaped): the JS inserts them as text, and the
 * caller escapes the JSON once when putting it in an HTML attribute.
 */
function product_popup_data($product, $stats) {
    $main = product_img($product['main_image']);
    return [
        'id'           => (int)$product['id'],
        'sku'          => $product['sku'],
        'name'         => $product['name'],
        'image'        => $main,
        'images'       => array_values(array_unique([$main, product_img($product['hover_image'] ?: $product['main_image'])])),
        'price'        => display_price($product),
        'desc'         => truncate_str(strip_tags($product['short_description'] ?? ''), 120),
        'url'          => product_url($product),
        'whatsapp'     => whatsapp_order_link($product),
        'rating_class' => star_class($stats['avg']),
        'review_count' => $stats['count'],
    ];
}

/** The popup data as a ready-to-use HTML attribute value. */
function product_popup_attr($product, $stats) {
    return e(json_encode(product_popup_data($product, $stats)));
}

/**
 * Deletes a previously uploaded file. Only touches files inside /uploads,
 * so a bad path in the database can never delete anything else.
 */
function delete_upload($relativePath) {
    if (empty($relativePath) || strpos($relativePath, 'uploads/') !== 0) return;
    $uploadsRoot = realpath(__DIR__ . '/../uploads');
    $full = realpath(__DIR__ . '/../' . $relativePath);
    if ($uploadsRoot && $full && strpos($full, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($full)) {
        @unlink($full);
    }
}

/** Active testimonials for the homepage / about page. */
function get_active_testimonials($limit = 12) {
    global $pdo;
    return $pdo->query('SELECT * FROM testimonials WHERE status = 1 ORDER BY created_at DESC LIMIT ' . (int)$limit)->fetchAll();
}

/** Returns $url only if it is a safe http(s) link, else ''. */
function safe_url($url) {
    $url = trim((string)$url);
    return preg_match('~^https?://~i', $url) ? $url : '';
}

/** Renders the "star star-4" class used throughout the template (0-5). */
function star_class($rating) {
    $rating = max(0, min(5, (int)round($rating)));
    return 'star star-' . $rating;
}

/**
 * Validates that an uploaded file is genuinely an image (not just an
 * allowed-looking extension) and safely re-saves it as a clean image,
 * stripping any non-image data that might be appended/embedded.
 *
 * @param array  $file         A single entry from $_FILES (e.g. $_FILES['image']).
 * @param string $uploadDir    Absolute filesystem path to the target directory (must end with /).
 * @param string $relativeDir  Web-relative path to the same directory, e.g. 'uploads/products/'.
 * @param string $prefix       Filename prefix, e.g. 'p_', 'c_', 't_'.
 * @return array|null ['path' => 'uploads/...'] on success, ['error' => '...'] on failure, null if no file was uploaded.
 */
function handle_secure_image_upload($file, $uploadDir, $relativeDir, $prefix) {
    if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Image upload failed. Please try again.'];
    }

    // GD is required to re-encode images. Say so clearly instead of a vague error.
    if (!function_exists('imagecreatefromjpeg')) {
        return ['error' => 'Image processing is not available on this server (the PHP "gd" extension is disabled). Enable extension=gd in php.ini and restart Apache.'];
    }

    // 1) Extension allow-list (first quick check).
    $allowedExt = ['jpg' => 1, 'jpeg' => 1, 'png' => 1, 'webp' => 1];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowedExt[$ext])) {
        return ['error' => 'Only JPG, PNG, or WEBP images are allowed.'];
    }

    // 2) Reasonable size limit (5 MB) to avoid disk-fill abuse.
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['error' => 'Image is too large (max 5 MB).'];
    }

    // 3) Real content check: getimagesize() reads actual image headers,
    // so a renamed .php/.html file (which has no valid image header)
    // will fail here even though its extension passed step 1.
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['error' => 'The uploaded file is not a valid image.'];
    }

    $allowedMime = ['image/jpeg' => 1, 'image/png' => 1, 'image/webp' => 1];
    if (!isset($allowedMime[$imageInfo['mime']])) {
        return ['error' => 'Unsupported image type.'];
    }

    // 4) Re-encode the image into a brand-new file using GD. This strips
    // any extra bytes/metadata/polyglot payload appended to the original
    // file (a common technique to smuggle executable content inside a
    // file that still passes getimagesize()).
    switch ($imageInfo['mime']) {
        case 'image/jpeg':
            $srcImage = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            $srcImage = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            $srcImage = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false;
            break;
        default:
            $srcImage = false;
    }

    if (!$srcImage) {
        return ['error' => 'The uploaded image could not be processed.'];
    }

    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $filename = $prefix . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . $filename;

    $saved = false;
    switch ($imageInfo['mime']) {
        case 'image/jpeg':
            $saved = imagejpeg($srcImage, $destPath, 90);
            break;
        case 'image/png':
            $saved = imagepng($srcImage, $destPath, 6);
            break;
        case 'image/webp':
            $saved = function_exists('imagewebp') ? imagewebp($srcImage, $destPath, 90) : false;
            break;
    }
    imagedestroy($srcImage);

    if (!$saved) {
        return ['error' => 'Could not save the uploaded image.'];
    }

    // Lock down permissions: readable by the web server, not executable.
    @chmod($destPath, 0644);

    return ['path' => $relativeDir . $filename];
}


function whatsapp_order_link($product) {
    $number = preg_replace('/\D/', '', get_setting('whatsapp_number', '923158361634'));
    $category = get_category_name($product['category_id']);

    $message  = "Hello ZevarSazi,\n";
    $message .= "I would like to place an order for the following product:\n\n";
    $message .= "Name: " . $product['name'] . "\n";
    $message .= "SKU: " . $product['sku'] . "\n";
    if ($category) {
        $message .= "Category: " . $category . "\n";
    }
    $message .= "\nKindly share the availability and price details. Thank you.";

    return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

/**
 * Search helper for the header search overlay.
 * If $query is empty, returns general top picks (same fallback logic).
 * Returns up to 5 products: highest-rated (by APPROVED reviews) first;
 * if none of the matches have any approved review, falls back to the
 * 5 most recently added matching products.
 */
function search_top_products($query = '', $limit = 5) {
    global $pdo;

    $query = normalize_search($query);
    $limit = max(1, (int)$limit);
    $where = ['p.status = 1'];
    $params = [];
    if ($query !== '') {
        $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
        $params[] = '%' . like_escape($query) . '%';
        $params[] = '%' . like_escape($query) . '%';
    }
    $whereSql = implode(' AND ', $where);

    // Try rated-first
    $sql = "SELECT p.*, COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(r.id) AS review_count
            FROM products p
            LEFT JOIN reviews r ON r.product_id = p.id AND r.status = 'approved'
            WHERE $whereSql
            GROUP BY p.id
            HAVING review_count > 0
            ORDER BY avg_rating DESC, review_count DESC
            LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rated = $stmt->fetchAll();

    if (!empty($rated)) {
        return ['items' => $rated, 'mode' => 'rated'];
    }

    // Fallback: latest products matching the query
    $sql2 = "SELECT p.* FROM products p WHERE $whereSql ORDER BY p.created_at DESC LIMIT $limit";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute($params);
    return ['items' => $stmt2->fetchAll(), 'mode' => 'latest'];
}

/**
 * Cache-busting version for a CSS/JS file, e.g. asset_version('admin/assets/admin.css').
 * Uses the file's modification time, so browsers fetch the new file as soon as it
 * changes instead of reusing an old cached copy.
 */
function asset_version($projectRelativePath) {
    $file = __DIR__ . '/../' . ltrim($projectRelativePath, '/');
    return is_file($file) ? (string)filemtime($file) : '1';
}

/** Trims a search term and caps its length so huge inputs can't be sent to the DB. */
function normalize_search($q) {
    $q = trim((string)$q);
    return function_exists('mb_substr') ? mb_substr($q, 0, 100) : substr($q, 0, 100);
}

/** Escapes LIKE wildcards so "%" or "_" typed by a user match literally. */
function like_escape($s) {
    return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
}

/** Shop page URL with the current filters, a new page number and optional overrides. */
function pagination_url($page, $extraParams = [], $path = 'shop') {
    $params = $_GET;
    $params['page'] = $page;
    foreach ($extraParams as $k => $v) $params[$k] = $v;
    return url($path) . '?' . http_build_query($params);
}
