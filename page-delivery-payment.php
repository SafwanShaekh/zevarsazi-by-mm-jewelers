<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$info = [
    'path'        => 'delivery-payment',
    'title'       => 'Delivery, Payment & After-Sales | ZevarSazi',
    'description' => 'How ordering works at ZevarSazi: prices on request, payment by cash, JazzCash, Easypaisa or bank transfer, 3–5 working days, and secure delivery across Pakistan.',
    'heading'     => 'Delivery, Payment & After-Sales',
    'crumb'       => 'Delivery & Payment',
    'active_menu' => 'services',
    'cta_title'   => 'Have a question about your order?',
    'cta_message' => "Hello ZevarSazi, I have a question about ordering:\n",
    'intro'       => '<p>Every piece of ZevarSazi jewellery is made to order in our Karachi workshop. Here is how pricing, payment, delivery and after-sales care work.</p>',
    'body'        => <<<'HTML'
<h2>How to order</h2>
<ol>
    <li>Choose a design from <a href="shop">our collection</a>, or <a href="custom-jewellery">tell us about your own idea</a>.</li>
    <li>Message us on WhatsApp. Tap "Order Now" on any product page and the details are filled in for you.</li>
    <li>We confirm the karat, weight, price and timeline with you.</li>
    <li>Once your requirements are final, we agree the advance with you in a meeting and start making your piece.</li>
</ol>

<h2>Prices</h2>
<p>Gold rates change every day, so we confirm the exact price when you are ready to order. A quote is based on the gold weight and karat, the day's gold rate, our making charges and any stones. As manufacturers, we do not add a showroom commission. Read <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced in Pakistan</a> for more detail.</p>

<h2>Payment methods</h2>
<ul>
    <li>Cash</li>
    <li>JazzCash</li>
    <li>Easypaisa</li>
    <li>Bank transfer</li>
</ul>
<p>The advance is agreed with you in a meeting once your requirements are final.</p>

<h2>Making time and delivery</h2>
<p>Most pieces are ready in <strong>3 to 5 working days</strong> after the design is confirmed. We deliver all over Pakistan using a secure shipment system, and we confirm the delivery arrangements with you when you order. You can also collect your jewellery from our workshop in Saddar, Karachi. Please call or message before visiting.</p>
<p>Every piece comes with a receipt stating its weight and karat. Our diamonds are natural and certified.</p>

<h2>Returns and exchanges</h2>
<p>Because every piece is made to order, we cannot accept returns or exchanges. Please check the design, karat, weight and size carefully before you confirm your order. We are always happy to answer questions before you do.</p>

<h2>After-sales services</h2>
<p>Our workshop offers after-sales care for your jewellery:</p>
<ul>
    <li>Structural and breakage repair</li>
    <li>Stone setting</li>
    <li>Resizing</li>
    <li>Polishing and replating in 22K or 24K gold, silver or rhodium</li>
    <li>Antique and bridal restoration, including kundan, polki and heirloom pieces</li>
</ul>
<p>See <a href="jewellery-repair">repair and restoration</a> for details. We do not buy, exchange or remake old gold.</p>
HTML,
];
require __DIR__ . '/includes/info-page.php';
