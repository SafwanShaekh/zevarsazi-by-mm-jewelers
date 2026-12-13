<?php
/**
 * ZevarSazi - single guide article, served at /guides/<slug>
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$slug  = input_str($_GET, 'slug', 190);
$guide = $slug !== '' ? get_guide_by_slug($slug) : null;

if (!$guide) {
    http_response_code(404);
    $page_title_html = 'Guide Not Found | ZevarSazi';
    $meta_robots     = 'noindex,follow';
    $canonical_path  = null;
    $body_class      = 'page-guides';
    $active_menu     = 'guides';
    require __DIR__ . '/includes/header.php';
    echo '<div id="content" class="site-content" role="main"><div class="section-padding"><div class="section-container p-l-r text-center"><h1>Guide not found</h1><p><a href="guides">See all guides</a></p></div></div></div>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$guidePath = 'guides/' . rawurlencode($guide['slug']);

$page_title_html  = e(trim($guide['meta_title'] ?? '') !== '' ? $guide['meta_title'] : $guide['title'] . ' | ZevarSazi');
$meta_description = trim($guide['meta_description'] ?? '') !== '' ? $guide['meta_description'] : ($guide['excerpt'] ?: meta_text($guide['body']));
$canonical_path   = $guidePath;
$og_type          = 'article';
if (!empty($guide['cover_image'])) $og_image = $guide['cover_image'];
$body_class       = 'page-guides';
$active_menu      = 'guides';

$articleSchema = [
    '@context'         => 'https://schema.org',
    '@type'            => 'Article',
    'headline'         => $guide['title'],
    'description'      => meta_text($meta_description, 300),
    'datePublished'    => date('c', strtotime($guide['published_at'])),
    'dateModified'     => date('c', strtotime($guide['updated_at'] ?: $guide['published_at'])),
    'author'           => ['@type' => 'Organization', 'name' => SITE_NAME, 'url' => absolute_url('')],
    'publisher'        => ['@type' => 'Organization', 'name' => SITE_NAME, 'logo' => ['@type' => 'ImageObject', 'url' => absolute_asset('media/logo.png')]],
    'mainEntityOfPage' => absolute_url($guidePath),
];
if (!empty($guide['cover_image'])) $articleSchema['image'] = absolute_asset($guide['cover_image']);
$schema_items = [
    $articleSchema,
    breadcrumb_schema([['Home', ''], ['Guides', 'guides'], [$guide['title'], $guidePath]]),
];

// Other guides to read next
$moreGuides = array_values(array_filter(get_guides(4), function ($g) use ($guide) { return (int)$g['id'] !== (int)$guide['id']; }));
$moreGuides = array_slice($moreGuides, 0, 3);

require __DIR__ . '/includes/header.php';
?>
<div id="title" class="page-title">
	<div class="section-container">
		<div class="content-title-heading">
			<h1 class="text-title-heading"><?php echo e($guide['title']); ?></h1>
		</div>
		<div class="breadcrumbs">
			<a href="./">Home</a><span class="delimiter"></span><a href="guides">Guides</a><span class="delimiter"></span><?php echo e($guide['title']); ?>
		</div>
	</div>
</div>

<div id="content" class="site-content" role="main">
	<div class="section-padding m-b-70">
		<div class="section-container p-l-r">
			<article class="zs-article">
				<div class="zs-guide-meta">
					By ZevarSazi, M.M Jewellery Manufacturers ·
					<time datetime="<?php echo e(date('Y-m-d', strtotime($guide['published_at']))); ?>"><?php echo e(date('j F Y', strtotime($guide['published_at']))); ?></time>
				</div>

				<?php if (!empty($guide['cover_image'])): ?>
				<div class="zs-article-cover">
					<img src="<?php echo e($guide['cover_image']); ?>" alt="" width="1200" height="750">
				</div>
				<?php endif; ?>

				<div class="zs-prose">
					<?php echo safe_html($guide['body']); // admin-written HTML, cleaned to plain formatting tags ?>
				</div>

				<div class="zs-cta-box">
					<h2>Questions about your own jewellery?</h2>
					<p>Message us on WhatsApp and you will speak directly to the people who make it.</p>
					<a class="button" href="<?php echo e(whatsapp_link('Hello ZevarSazi, I read your guide "' . $guide['title'] . '" and have a question:' . "\n")); ?>" target="_blank" rel="noopener">Message us on WhatsApp</a>
					<a class="button button-outline" href="shop">Browse jewellery</a>
				</div>

				<?php if (!empty($moreGuides)): ?>
				<div class="zs-collection-content">
					<h2 class="zs-more-guides-title">More guides</h2>
					<div class="row">
						<?php foreach ($moreGuides as $g): ?>
						<div class="col-md-4">
							<div class="zs-guide-card">
								<h3 style="font-size:17px;line-height:1.45;"><a href="<?php echo e(guide_url($g)); ?>"><?php echo e($g['title']); ?></a></h3>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
				<?php endif; ?>
			</article>
		</div>
	</div>
</div><!-- #content -->
<?php require __DIR__ . '/includes/footer.php'; ?>
