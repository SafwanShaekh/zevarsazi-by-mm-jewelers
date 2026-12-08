<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$info = [
    'path'        => 'jewellery-repair',
    'title'       => 'Jewellery Repair & Polishing in Karachi | ZevarSazi',
    'description' => 'Gold jewellery repair in Karachi: breakage repair, stone setting, resizing, polishing, replating in gold, silver and rhodium, and kundan, polki and heirloom restoration.',
    'heading'     => 'Jewellery Repair, Polishing & Restoration',
    'crumb'       => 'Repair & Restoration',
    'active_menu' => 'services',
    'cta_title'   => 'Get a repair quote',
    'cta_message' => "Hello ZevarSazi, I would like to get a piece of jewellery repaired. Here are the details:\n",
    'intro'       => '<p>Jewellery is made to be worn, and even the best-made pieces need care over the years. Our workshop in Saddar, Karachi, repairs, refinishes and restores gold and silver jewellery using the same skills we use to make it.</p>',
    'body'        => <<<'HTML'
<h2>Our repair and restoration services</h2>

<h3>Structural and breakage repair</h3>
<p>Broken chains, snapped bangles, damaged clasps and hooks, bent prongs and weak joins. We repair the damage so the piece is strong enough to wear again.</p>

<h3>Stone setting</h3>
<p>We reset loose stones and replace stones that have fallen out, so your piece looks complete again.</p>

<h3>Resizing</h3>
<p>Rings and other pieces that no longer fit can often be made larger or smaller. Send us a photo and the size you need, and we will confirm what is possible for your design.</p>

<h3>Polishing and replating</h3>
<p>Over time gold loses its shine and plating wears away. We polish jewellery back to a bright finish and replate it in 22K or 24K gold, silver or rhodium.</p>

<h3>Antique and bridal restoration</h3>
<p>Kundan, polki and heirloom pieces often carry family history. We restore older bridal and antique jewellery carefully, so it can be worn again and passed on.</p>

<h2>How it works</h2>
<ol>
    <li><strong>Send photos.</strong> Message us clear photos of the piece on WhatsApp and tell us what needs to be done.</li>
    <li><strong>Get a quote.</strong> We tell you what we can do, how long it will take and what it will cost.</li>
    <li><strong>Bring or send the piece.</strong> We explain how to get it to our workshop. Please call or message before visiting.</li>
    <li><strong>Get it back.</strong> Once the work is done, we let you know and arrange collection or delivery.</li>
</ol>

<h2>Please note</h2>
<p>We do not buy, exchange or remake old gold. Our repair services are for restoring and refinishing your existing jewellery. If you would like a new piece, see <a href="custom-jewellery">custom jewellery</a>.</p>
HTML,
    'faqs' => [
        ['How much does a jewellery repair cost?', 'It depends on the piece and the work needed. Send us photos on WhatsApp and we will give you a quote before any work starts.'],
        ['Can you restore old kundan or polki jewellery?', 'Yes. Antique and bridal restoration, including kundan, polki and heirloom pieces, is one of our services.'],
        ['Can you replate my jewellery?', 'Yes. We polish and replate jewellery in 22K or 24K gold, silver or rhodium.'],
        ['Do you buy or exchange old gold?', 'No. We do not buy, exchange or remake old gold.'],
    ],
];
require __DIR__ . '/includes/info-page.php';
