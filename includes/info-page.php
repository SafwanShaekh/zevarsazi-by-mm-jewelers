<?php
/**
 * ZevarSazi - shared layout for long-form information pages
 * (custom jewellery, repair & restoration, delivery & payment).
 *
 * The including page sets $info before requiring this file:
 *   path        - clean URL path, e.g. 'custom-jewellery'
 *   title       - <title> text (plain text)
 *   description - meta description (plain text)
 *   heading     - the page H1
 *   crumb       - breadcrumb label
 *   active_menu - header menu to highlight
 *   intro       - lead paragraph (HTML, optional)
 *   body        - main content (HTML)
 *   faqs        - list of [question, answer] (plain text, optional)
 *   cta_title   - heading of the closing WhatsApp box (optional)
 *   cta_message - pre-filled WhatsApp message (optional)
 */
if (!defined('ZEVARSAZI_APP')) { http_response_code(403); exit; }

$info += ['intro' => '', 'faqs' => [], 'cta_title' => 'Talk to us on WhatsApp', 'cta_message' => 'Hello ZevarSazi, I would like to ask about '];

$page_title_html  = e($info['title']);
$meta_description = $info['description'];
$canonical_path   = $info['path'];
$body_class       = 'page-info';
$active_menu      = $info['active_menu'];
$schema_items     = [breadcrumb_schema([['Home', ''], [$info['crumb'], $info['path']]])];
if (!empty($info['faqs'])) $schema_items[] = faq_schema($info['faqs']);

require __DIR__ . '/header.php';
?>
<div id="title" class="page-title">
	<div class="section-container">
		<div class="content-title-heading">
			<h1 class="text-title-heading"><?php echo e($info['heading']); ?></h1>
		</div>
		<div class="breadcrumbs">
			<a href="./">Home</a><span class="delimiter"></span><?php echo e($info['crumb']); ?>
		</div>
	</div>
</div>

<div id="content" class="site-content" role="main">
	<div class="section-padding m-b-70">
		<div class="section-container p-l-r">
			<div class="zs-article zs-prose">
				<?php if ($info['intro'] !== ''): ?>
				<div class="zs-article-lead"><?php echo $info['intro']; ?></div>
				<?php endif; ?>

				<?php echo $info['body']; ?>

				<?php if (!empty($info['faqs'])): ?>
				<h2>Frequently asked questions</h2>
				<div class="zs-faq-list">
					<?php foreach ($info['faqs'] as [$fq, $fa]): ?>
					<details class="zs-faq-item">
						<summary><?php echo e($fq); ?></summary>
						<p><?php echo e($fa); ?></p>
					</details>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>

				<div class="zs-cta-box">
					<h2><?php echo e($info['cta_title']); ?></h2>
					<p>Send us a photo or a message and you will speak directly to the people who make the jewellery.</p>
					<a class="button" href="<?php echo e(whatsapp_link($info['cta_message'])); ?>" target="_blank" rel="noopener">Message us on WhatsApp</a>
					<?php if (store_phone() !== ''): ?>
					<a class="button button-outline" href="<?php echo e(phone_href(store_phone())); ?>">Call <?php echo e(store_phone()); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</div><!-- #content -->
<?php require __DIR__ . '/footer.php'; ?>
