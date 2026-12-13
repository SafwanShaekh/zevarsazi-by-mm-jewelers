<?php
/**
 * ZevarSazi - Jewellery guides index, served at /guides
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$perPage    = 12;
$total      = count_guides();
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = max(1, (int)input_str($_GET, 'page', 10));

// Out-of-range or redundant page numbers go to the clean URL
if ($page > $totalPages || (isset($_GET['page']) && $page === 1)) {
    header('Location: ' . url('guides', true), true, 301);
    exit;
}

$guides = get_guides($perPage, ($page - 1) * $perPage);

$page_title_html  = 'Jewellery Guides: Gold, Bridal &amp; Buying Advice | ZevarSazi' . ($page > 1 ? ' – Page ' . $page : '');
$meta_description = 'Practical guides from Karachi jewellery manufacturers: gold karats, how gold jewellery is priced in Pakistan, bridal jewellery planning and caring for your pieces.';
$canonical_path   = 'guides' . ($page > 1 ? '?page=' . $page : '');
$body_class       = 'page-guides';
$active_menu      = 'guides';
$schema_items     = [breadcrumb_schema([['Home', ''], ['Guides', 'guides']])];

require __DIR__ . '/includes/header.php';
?>
<div id="title" class="page-title">
	<div class="section-container">
		<div class="content-title-heading">
			<h1 class="text-title-heading">Jewellery Guides</h1>
		</div>
		<div class="breadcrumbs">
			<a href="./">Home</a><span class="delimiter"></span>Guides
		</div>
	</div>
</div>

<div id="content" class="site-content" role="main">
	<div class="section-padding m-b-70">
		<div class="section-container p-l-r">
			<div class="zs-collection-intro">
				<p>Honest, practical advice from a family of jewellery makers. Learn how gold is priced, which karat to choose and how to plan your bridal jewellery before you buy.</p>
			</div>

			<?php if (empty($guides)): ?>
				<p class="text-center">New guides are on the way. In the meantime, <a href="contact">ask us anything</a>.</p>
			<?php else: ?>
			<div class="row">
				<?php foreach ($guides as $g): $gUrl = guide_url($g); ?>
				<div class="col-lg-4 col-md-6">
					<article class="zs-guide-card">
						<?php if (!empty($g['cover_image'])): ?>
						<a class="zs-guide-thumb" href="<?php echo e($gUrl); ?>" tabindex="-1" aria-hidden="true">
							<img src="<?php echo e($g['cover_image']); ?>" alt="" loading="lazy" width="800" height="500">
						</a>
						<?php endif; ?>
						<div class="zs-guide-meta"><time datetime="<?php echo e(date('Y-m-d', strtotime($g['published_at']))); ?>"><?php echo e(date('j F Y', strtotime($g['published_at']))); ?></time></div>
						<h2><a href="<?php echo e($gUrl); ?>"><?php echo e($g['title']); ?></a></h2>
						<?php if (!empty($g['excerpt'])): ?><p><?php echo e($g['excerpt']); ?></p><?php endif; ?>
						<a class="zs-read-more" href="<?php echo e($gUrl); ?>">Read the guide<span class="sr-only">: <?php echo e($g['title']); ?></span> &rarr;</a>
					</article>
				</div>
				<?php endforeach; ?>
			</div>

			<?php if ($totalPages > 1): ?>
			<nav class="pagination" aria-label="Guide pages">
				<ul class="page-numbers">
					<?php for ($i = 1; $i <= $totalPages; $i++): ?>
					<li><?php if ($i === $page): ?><span aria-current="page" class="page-numbers current"><?php echo $i; ?></span><?php else: ?><a class="page-numbers" href="<?php echo e($i === 1 ? 'guides' : 'guides?page=' . $i); ?>"><?php echo $i; ?></a><?php endif; ?></li>
					<?php endfor; ?>
				</ul>
			</nav>
			<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</div><!-- #content -->
<?php require __DIR__ . '/includes/footer.php'; ?>
