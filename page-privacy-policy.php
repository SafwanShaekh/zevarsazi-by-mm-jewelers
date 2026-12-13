<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

// Contact details come from Settings, so this page stays correct if they change.
$ppAddress = e(get_setting('store_address'));
$ppPhone   = store_phone();
$ppContact = 'message us on <a href="' . e(whatsapp_link("Hello ZevarSazi, I have a question about my personal data:\n")) . '" target="_blank" rel="noopener">WhatsApp</a>'
           . ($ppPhone !== '' ? ', call us on <a href="' . e(phone_href($ppPhone)) . '">' . e($ppPhone) . '</a>' : '')
           . ' or use our <a href="contact">contact form</a>';

$info = [
    'path'        => 'privacy-policy',
    'title'       => 'Privacy Policy | ZevarSazi',
    'description' => 'How ZevarSazi (M.M Jewellery Manufacturers, Karachi) collects, uses and protects the personal details you share through our website and WhatsApp.',
    'heading'     => 'Privacy Policy',
    'crumb'       => 'Privacy Policy',
    'active_menu' => '',
    'cta_title'   => 'Questions about your data?',
    'cta_message' => "Hello ZevarSazi, I have a question about my personal data:\n",
    'intro'       => '<p>This policy explains what personal details we collect when you use the ZevarSazi website or contact us, why we collect them, and the choices you have. <em>Last updated: 13 December 2026.</em></p>',
    'body'        => <<<HTML
<h2>Who we are</h2>
<p>ZevarSazi is the website of M.M Jewellery Manufacturers, a family jewellery workshop in Karachi since 1970. Our workshop is at {$ppAddress}. In this policy, "we" and "us" mean M.M Jewellery Manufacturers.</p>

<h2>What we collect and why</h2>
<h3>When you send us a message</h3>
<p>Our contact form asks for your name, email address and message. We use them only to reply to you and to help with your enquiry.</p>

<h3>When you write a product review</h3>
<p>The review form asks for your name, email address, star rating and comment. After we approve a review, your <strong>name, rating and comment</strong> are shown publicly on the product page. Your email address is <strong>never published</strong>. We only use it if we need to contact you about your review.</p>

<h3>When you join our newsletter</h3>
<p>We store your email address and use it only to tell you about new designs and our jewellery guides. To stop receiving them, {$ppContact} and we will remove your address.</p>

<h3>When you order or talk to us on WhatsApp or by phone</h3>
<p>Orders are arranged directly with us on WhatsApp, by phone or in person, not through this website. To make and deliver your jewellery we use the details you give us, such as your name, phone number, delivery address and design requirements. WhatsApp conversations are carried by WhatsApp (Meta) under <a href="https://www.whatsapp.com/legal/privacy-policy" target="_blank" rel="noopener">WhatsApp's privacy policy</a>.</p>

<h3>Payments</h3>
<p>We do not take payments on this website and we never ask for card details here. Payments are made by cash, JazzCash, Easypaisa or bank transfer, arranged directly with us.</p>

<h3>Technical information</h3>
<p>To protect our forms from spam and our admin area from break-in attempts, we record a scrambled (one-way coded) form of your IP address when you submit a form. These records are deleted automatically after about a day. Like any website, our hosting server also keeps standard technical logs (such as IP address, browser type and pages requested) for security and troubleshooting.</p>

<h2>Cookies and tracking</h2>
<p>Our public pages do <strong>not</strong> set cookies, and we do not use advertising or analytics trackers. The only cookie we use is a login cookie for our own staff in the website's admin area.</p>
<p>Our contact page shows a Google map of our workshop. When that map loads, Google may collect information under <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Google's privacy policy</a>.</p>

<h2>Who we share your details with</h2>
<p>We do not sell or rent your personal details to anyone. We share them only when needed:</p>
<ul>
    <li>with the delivery service that brings your order to you (your name, phone number and address);</li>
    <li>with the companies that host our website and deliver our email, which store data on our behalf;</li>
    <li>when the law requires us to.</li>
</ul>

<h2>How long we keep your details</h2>
<p>We keep messages, reviews and order details for as long as we need them to help you, to provide after-sales care such as repairs, and to keep our business records. Newsletter addresses are kept until you ask us to remove them. You can ask us to delete your details at any time (see below).</p>

<h2>Your choices</h2>
<p>You can ask us to show you the personal details we hold about you, to correct them, or to delete them. You can also ask us to remove a review you wrote. To make a request, {$ppContact}. We may ask you to confirm who you are before we act on a request.</p>

<h2>How we protect your details</h2>
<p>Our website uses a secure (https) connection, our admin area is password-protected with limits on login attempts, and only our own staff can see the messages, reviews and email addresses you send us.</p>

<h2>Changes to this policy</h2>
<p>If we change how we use your details, we will update this page and the date at the top.</p>
HTML,
];
require __DIR__ . '/includes/info-page.php';
