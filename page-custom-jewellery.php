<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$info = [
    'path'        => 'custom-jewellery',
    'title'       => 'Custom Gold Jewellery in Karachi | Made to Order | ZevarSazi',
    'description' => 'Get custom gold and diamond jewellery made in Karachi. Share a photo or idea, choose 21K, 22K or 24K gold, and order directly from the manufacturer. 3–5 working days.',
    'heading'     => 'Custom Gold & Diamond Jewellery, Made to Your Design',
    'crumb'       => 'Custom Jewellery',
    'active_menu' => 'services',
    'cta_title'   => 'Start your custom design',
    'cta_message' => "Hello ZevarSazi, I would like to get a custom piece made. Here is my idea:\n",
    'intro'       => '<p>Every piece we make is made to order in our own workshop in Saddar, Karachi. Choose a design from our collection and change it, or bring us a photo, a sketch or just an idea. You talk directly to the makers, from the first message until the piece is in your hands.</p>',
    'body'        => <<<'HTML'
<h2>What we can make for you</h2>
<ul>
    <li><a href="bridal-jewellery">Bridal sets</a>, <a href="shop/necklace-sets">necklace sets</a> and chokers</li>
    <li><a href="shop/tikka-jhoomar">Tikka and jhoomar</a> to match your bridal set</li>
    <li><a href="shop/rings">Rings</a>, including engagement rings and <a href="mens-jewellery">men's rings</a></li>
    <li><a href="shop/bangles-kangan">Bangles and kangan</a>, <a href="shop/bracelets">bracelets</a> and <a href="shop/chains">chains</a></li>
    <li><a href="shop/earrings">Earrings</a>, <a href="shop/nose-pins">nose pins</a>, <a href="shop/lockets-pendants">lockets and pendants</a></li>
</ul>
<p>We work in 24K, 22K and 21K gold, in silver, and with natural, certified diamonds.</p>

<h2>How a custom order works</h2>
<ol>
    <li><strong>Share your idea.</strong> Send us a photo, a screenshot or a sketch on WhatsApp. Tell us the occasion, the size you need and a rough budget.</li>
    <li><strong>Agree the details.</strong> We talk through the design, the karat, the approximate weight and any stones. Because gold rates change every day, we give you the price based on the day's rate.</li>
    <li><strong>Confirm and pay the advance.</strong> Once your requirements are final, we agree the advance with you in a meeting.</li>
    <li><strong>We make your piece.</strong> Most pieces are ready in 3 to 5 working days. We confirm the timeline for your piece when we agree the design.</li>
    <li><strong>Delivery.</strong> Collect it from our workshop or receive it by secure shipment anywhere in Pakistan, with a receipt stating its weight and karat.</li>
</ol>

<h2>Choosing the karat</h2>
<p>24K is the purest gold, with a rich yellow colour, but it is soft. 22K is the classic choice for bridal jewellery. 21K contains a little more alloy, so it is harder and well suited to fine detail and everyday wear. Our guide to <a href="guides/24k-vs-22k-vs-21k-gold">24K vs 22K vs 21K gold</a> explains the differences, and <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced</a> shows what goes into a quote.</p>

<h2>Why order from the manufacturer</h2>
<ul>
    <li><strong>Manufacturer prices.</strong> There is no showroom commission. You pay for the gold, the stones and our making charges.</li>
    <li><strong>Full customisation.</strong> Change the size, the weight, the karat or the design itself.</li>
    <li><strong>Direct communication.</strong> You speak to the people making your jewellery, not a salesperson.</li>
    <li><strong>Experience since 1970.</strong> Our family has been making gold jewellery in Karachi for three generations. <a href="about">Read our story</a>.</li>
</ul>

<h2>Please note</h2>
<p>Custom pieces are made especially for you, so they cannot be returned or exchanged. Please check the design, karat, weight and size carefully before you confirm. After you receive your piece, our <a href="jewellery-repair">repair and restoration services</a> are here if it ever needs attention.</p>
HTML,
    'faqs' => [
        ['Can you make a design from a photo?', 'Yes. Send us a clear photo or screenshot on WhatsApp. We will tell you how it can be made, and suggest any changes to the weight or karat to suit your budget.'],
        ['How long does a custom piece take?', 'Most pieces are ready in 3 to 5 working days once the design is final and the advance is paid. We confirm the timeline for your piece before we start.'],
        ['How much advance do I need to pay?', 'The advance depends on the piece. We agree it with you in a meeting once your requirements are final.'],
        ['Do you make men\'s jewellery?', 'Yes. We make men\'s rings and chains in gold and silver, and they can be customised in the same way.'],
        ['Can I return or exchange a custom piece?', 'No. Every piece is made to order, so we cannot accept returns or exchanges. We offer repairs, resizing, polishing and replating after you receive it.'],
    ],
];
require __DIR__ . '/includes/info-page.php';
