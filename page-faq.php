<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch FAQs from Database with Categories
// ORDER BY c.id ASC ensure karta hai ke oldest pehle aur newest baad mein aayein
$stmt = $pdo->query("
    SELECT c.title AS category_name, f.question AS q, f.answer AS a 
    FROM faq_categories c 
    LEFT JOIN faqs f ON c.id = f.category_id 
    ORDER BY c.sort_order ASC, c.id ASC, f.id ASC
");
$raw_faqs = $stmt->fetchAll();

// Group FAQs by Category
$grouped_faqs = [];
foreach ($raw_faqs as $row) {
    $cat = $row['category_name'];
    if (!isset($grouped_faqs[$cat])) {
        $grouped_faqs[$cat] = [
            'category_name' => $cat,
            'items' => []
        ];
    }
    // Agar question mojood hai to array mein push kardo
    if (!empty($row['q']) && !empty($row['a'])) {
        $grouped_faqs[$cat]['items'][] = [
            'q' => $row['q'],
            'a' => $row['a']
        ];
    }
}

// Convert Associative Array to Indexed Array for splitting
$faq_data = array_values($grouped_faqs);

// Automatically Numbering Add Karna (e.g., "01. Title")
foreach ($faq_data as $index => &$cat) {
    $number = str_pad($index + 1, 2, '0', STR_PAD_LEFT);
    $cat['display_name'] = $number . '. ' . $cat['category_name'];
}
unset($cat); // Reference destroy karna zaroori hai loop ke baad

// Template ke 2 columns (col-md-6) ke liye data ko half mein divide kar rahe hain
$total_categories = count($faq_data);
$half = ceil($total_categories / 2);

$col1_data = array_slice($faq_data, 0, $half);
$col2_data = array_slice($faq_data, $half);

$page_title_html  = 'Jewellery FAQ: Orders, Gold &amp; Delivery | ZevarSazi';
$meta_description = 'Answers about custom orders, gold karats, certified diamonds, prices, payment, delivery across Pakistan, and repairs at ZevarSazi, Karachi jewellery manufacturers.';
$canonical_path   = 'faq';
$faqPairs = [];
foreach ($faq_data as $fc) foreach ($fc['items'] as $it) $faqPairs[] = [$it['q'], $it['a']];
$schema_items = [breadcrumb_schema([['Home', ''], ['FAQ', 'faq']])];
if (!empty($faqPairs)) $schema_items[] = faq_schema($faqPairs);
$body_class      = 'faq-page';
require __DIR__ . '/includes/header.php';
?>

<style>
    /* FAQ page ke top gap ko force kill karne ke liye */
    .faq-page .site-main, 
    .faq-page .main-content, 
    .faq-page .content-area {
        padding-top: 7px !important;
        margin-top: 7px !important;
    }
</style>

<div id="title" class="page-title">
                <div class="section-container">
                    <div class="content-title-heading">
                        <h1 class="text-title-heading">Frequently Asked Questions</h1>
                    </div>
                    <div class="breadcrumbs">
                        <a href="./">Home</a><span class="delimiter"></span>Frequently Asked Questions
                    </div>
                </div>
            </div>

            <div id="content" class="site-content" role="main">
                <div class="section-padding">
                    <div class="section-container p-l-r">
                        <div class="page-faq">
                            <div class="row">
                                
                                <!-- FIRST COLUMN -->
                                <div class="col-md-6">
                                    <?php foreach ($col1_data as $category): ?>
                                    <div class="faq-section">
                                        <div class="section-title">
                                            <!-- display_name use kiya hai jismein 01. format shamil hai -->
                                            <h2><?php echo e($category['display_name']); ?></h2>
                                        </div>
                                        <div class="section-content">
                                            <?php foreach ($category['items'] as $item): ?>
                                            <div class="faq-item">
                                                <div class="faq-question">
                                                    <?php echo e($item['q']); ?>
                                                </div>
                                                <div class="faq-answer">
                                                    <?php echo nl2br(e($item['a'])); ?>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- SECOND COLUMN -->
                                <div class="col-md-6">
                                    <?php foreach ($col2_data as $category): ?>
                                    <div class="faq-section">
                                        <div class="section-title">
                                            <!-- display_name use kiya hai jismein 01. format shamil hai -->
                                            <h2><?php echo e($category['display_name']); ?></h2>
                                        </div>
                                        <div class="section-content">
                                            <?php foreach ($category['items'] as $item): ?>
                                            <div class="faq-item">
                                                <div class="faq-question">
                                                    <?php echo e($item['q']); ?>
                                                </div>
                                                <div class="faq-answer">
                                                    <?php echo nl2br(e($item['a'])); ?>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div><!-- #content -->

<?php require __DIR__ . '/includes/footer.php'; ?>