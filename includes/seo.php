<?php
/**
 * ZevarSazi - SEO helpers: <head> meta tags and JSON-LD structured data.
 *
 * Pages set any of these before including header.php:
 *   $page_title_html  - <title> text (already HTML-escaped)
 *   $meta_description - plain text, ~140-155 characters
 *   $canonical_path   - site-relative path of the preferred URL, e.g. 'shop/earrings'
 *                       ('' = homepage, null = no canonical tag)
 *   $meta_robots      - e.g. 'noindex,follow' (default: index,follow)
 *   $og_image         - site-relative or absolute image URL for link previews
 *   $og_type          - 'website' (default), 'article' or 'product'
 *   $schema_items     - array of JSON-LD objects (arrays) to print
 */

const SITE_NAME = 'ZevarSazi';
const SITE_LEGAL_NAME = 'M.M Jewellery Manufacturers';

/** Plain-text description from HTML/long text, cut at a word boundary (~155 chars). */
function meta_text($text, $max = 155) {
    $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string)$text), ENT_QUOTES, 'UTF-8')));
    if (mb_strlen($text) <= $max) return $text;
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $max * 0.6) $cut = mb_substr($cut, 0, $space);
    return rtrim($cut, " ,.;:-–") . '…';
}

/** Absolute URL for an image path (leaves absolute URLs alone). */
function absolute_asset($path) {
    if ($path === '' || $path === null) return '';
    return preg_match('~^https?://~i', $path) ? $path : absolute_url($path);
}

/** JewelryStore / Organization data, used on every page (linked by @id). */
function organization_schema() {
    $id = absolute_url('') . '#organization';
    $data = [
        '@context'      => 'https://schema.org',
        '@type'         => 'JewelryStore',
        '@id'           => $id,
        'name'          => SITE_NAME,
        'alternateName' => SITE_LEGAL_NAME,
        'url'           => absolute_url(''),
        'logo'          => absolute_url('media/logo.png'),
        'image'         => absolute_url('media/logo.png'),
        'description'   => 'Handcrafted gold, diamond and bridal jewellery from the Karachi workshop of M.M Jewellery Manufacturers, since 1970.',
        'foundingDate'  => '1970',
        'founder'       => ['@type' => 'Person', 'name' => 'Sheikh Abdul Mateen'],
        'areaServed'    => ['@type' => 'Country', 'name' => 'Pakistan'],
        'paymentAccepted' => 'Cash, JazzCash, Easypaisa, Bank Transfer',
        'currenciesAccepted' => 'PKR',
    ];
    $address = trim(get_setting('store_address', ''));
    if ($address !== '') {
        $data['address'] = [
            '@type'           => 'PostalAddress',
            'streetAddress'   => preg_replace('/,\s*Karachi\s*$/i', '', $address),
            'addressLocality' => 'Karachi',
            'addressRegion'   => 'Sindh',
            'addressCountry'  => 'PK',
        ];
    }
    $phone = store_phone();
    if ($phone !== '') $data['telephone'] = str_replace('tel:', '', phone_href($phone));
    $same = array_values(array_filter([safe_url(get_setting('facebook_url')), safe_url(get_setting('instagram_url'))]));
    if ($same) $data['sameAs'] = $same;
    return $data;
}

/** WebSite object (homepage only). */
function website_schema() {
    return [
        '@context'  => 'https://schema.org',
        '@type'     => 'WebSite',
        '@id'       => absolute_url('') . '#website',
        'name'      => SITE_NAME,
        'url'       => absolute_url(''),
        'publisher' => ['@id' => absolute_url('') . '#organization'],
    ];
}

/** BreadcrumbList from [['Home', ''], ['Shop', 'shop'], ['Earrings', null]] (null = current page). */
function breadcrumb_schema(array $crumbs, $currentPath = null) {
    $items = [];
    foreach (array_values($crumbs) as $i => [$name, $path]) {
        $item = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name];
        $p = $path ?? $currentPath;
        if ($p !== null) $item['item'] = absolute_url($p);
        $items[] = $item;
    }
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** FAQPage from [['question', 'answer'], ...]. Only use for Q&As visible on the page. */
function faq_schema(array $faqs) {
    $entities = [];
    foreach ($faqs as [$q, $a]) {
        $entities[] = [
            '@type' => 'Question',
            'name'  => meta_text($q, 300),
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(strip_tags($a))],
        ];
    }
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
}

/** Prints the SEO part of <head>. Called from header.php. */
function render_seo_head() {
    global $page_title_html, $meta_description, $canonical_path, $meta_robots, $og_image, $og_type, $schema_items;

    $title = isset($page_title_html) ? $page_title_html : e(SITE_NAME);
    $robots = $meta_robots ?? 'index,follow';
    $desc = isset($meta_description) ? meta_text($meta_description, 160) : '';
    $canonical = (isset($canonical_path) && $canonical_path !== null) ? absolute_url($canonical_path) : null;
    $image = absolute_asset($og_image ?? 'media/logo.png');

    $out = [];
    $out[] = '<title>' . $title . '</title>';
    if ($desc !== '') $out[] = '<meta name="description" content="' . e($desc) . '">';
    $out[] = '<meta name="robots" content="' . e($robots) . '">';
    if ($canonical) $out[] = '<link rel="canonical" href="' . e($canonical) . '">';

    // Open Graph (WhatsApp, Facebook) + Twitter
    $out[] = '<meta property="og:site_name" content="' . e(SITE_NAME) . '">';
    $out[] = '<meta property="og:type" content="' . e($og_type ?? 'website') . '">';
    $out[] = '<meta property="og:title" content="' . $title . '">';
    if ($desc !== '') $out[] = '<meta property="og:description" content="' . e($desc) . '">';
    if ($canonical) $out[] = '<meta property="og:url" content="' . e($canonical) . '">';
    $out[] = '<meta property="og:image" content="' . e($image) . '">';
    $out[] = '<meta property="og:locale" content="en_PK">';
    $out[] = '<meta name="twitter:card" content="summary_large_image">';

    // Structured data
    $schemas = array_merge([organization_schema()], $schema_items ?? []);
    foreach ($schemas as $schema) {
        $json = json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
        $out[] = '<script type="application/ld+json">' . $json . '</script>';
    }

    echo "\t" . implode("\n\t", $out) . "\n";
}
