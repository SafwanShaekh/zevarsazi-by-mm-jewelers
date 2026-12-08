-- ============================================================
--  ZevarSazi - Website content v4 (categories, materials, FAQs,
--  testimonials, store details and the first guides).
--  Import AFTER schema.sql (fresh install) or migration_v4.sql (upgrade).
--  Safe to import again: rows are matched by slug and updated.
--  NOTE: it replaces ALL FAQs and removes the template test
--  testimonials and the test categories "check" / "test".
-- ============================================================

SET NAMES utf8mb4;

-- ---- Categories (item types) ----
UPDATE `categories` SET `name` = 'Necklace Sets', `slug` = 'necklace-sets' WHERE `slug` = 'necklaces';
DELETE FROM `categories` WHERE `slug` IN ('check', 'test');
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Bridal Sets', 'bridal-sets', 1, 1, 'Gold Bridal Sets', 'Complete bridal sets made in our own workshop in Saddar, Karachi: necklace or rani haar, jhumkay, tikka, jhoomar and more, in 21K, 22K or 24K gold.', NULL, 'Gold Bridal Jewellery Sets | ZevarSazi Karachi', 'Handcrafted 21K, 22K & 24K gold bridal sets with natural diamonds and stones, made to order in our Karachi workshop at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Necklace Sets', 'necklace-sets', 1, 2, 'Gold Necklace Sets', 'Necklace sets, chokers and long haar crafted in 21K, 22K and 24K gold, with matching earrings. Every set is made to order, so you choose the design, the karat and the weight.', '<h2>Necklace sets for every occasion</h2>
<p>From a slim everyday necklace with small tops to a broad choker or a layered rani haar for a wedding, our necklace sets are designed and made in our own workshop. You can wear a design exactly as shown, or ask us to change its length, width, weight or stones.</p>
<h2>Chokers, haar and layered sets</h2>
<ul>
<li><strong>Chokers</strong> sit close to the neck and suit high-neck and boat-neck outfits.</li>
<li><strong>Rani haar and long haar</strong> fall below the collarbone and are a classic choice for brides.</li>
<li><strong>Layered sets</strong> combine a choker with a long haar for a fuller bridal look.</li>
</ul>
<h2>Priced as a manufacturer</h2>
<p>Because we make every piece ourselves, you pay for the gold, the stones and our making charges, without a showroom markup. Read <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced</a> to see how a quote is put together.</p>', 'Gold Necklace Set Designs | ZevarSazi Karachi', 'Gold necklace sets, chokers and rani haar handcrafted in 21K, 22K and 24K gold in Karachi. Custom designs at manufacturer prices, delivered across Pakistan.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Locket Sets', 'locket-sets', 1, 3, 'Gold Locket Sets', 'A locket set is a pendant on a chain with matching earrings. It is lighter than a necklace set, which makes it a favourite for daily wear, gifts and smaller functions.', '<h2>Light, elegant and easy to wear</h2>
<p>Our locket sets are made for women who want real gold they can wear often: to work, to family dinners and to Eid gatherings. Designs range from simple gold motifs to pieces set with natural diamonds or coloured stones.</p>
<h2>Made to your preference</h2>
<p>Choose the karat (21K, 22K or 24K), the chain length and the size of the pendant. If you have a design in mind, send us a photo on WhatsApp and we will tell you how we can make it.</p>
<h2>A thoughtful gift</h2>
<p>Locket sets are a popular gift for a wife, mother, sister or daughter, and for a bride''s family to give at the mehndi or nikah.</p>', 'Gold Locket Set Designs | ZevarSazi Karachi', 'Gold locket sets with matching earrings, handcrafted in 21K, 22K and 24K gold in Karachi. Light enough for daily wear, made to order at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Lockets & Pendants', 'lockets-pendants', 0, 4, 'Gold Lockets & Pendants', 'Single lockets and pendants in gold, with or without natural diamonds. Wear one on its own, or add it to a chain you already own.', '<h2>Lockets and pendants</h2>
<p>A pendant is the simplest way to wear real gold every day. We make classic gold motifs, diamond pendants and pieces with Islamic calligraphy or initials, in 21K, 22K or 24K gold.</p>
<p>Need a chain as well? Browse our <a href="shop/chains">gold chains</a>, or choose a <a href="shop/locket-sets">locket set</a> with matching earrings.</p>', 'Gold Lockets & Pendants | ZevarSazi Karachi', 'Gold and diamond lockets and pendants handcrafted in Karachi in 21K, 22K and 24K gold. Custom designs, natural diamonds and manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Earrings', 'earrings', 1, 5, 'Gold & Diamond Earrings', 'Jhumkay, tops, bali and chandbali earrings handcrafted in 21K, 22K and 24K gold, with natural diamonds or coloured stones where you want them.', '<h2>Jhumkay and chandbali</h2>
<p>Bell-shaped jhumkay and crescent-shaped chandbali are the traditional choice for weddings and Eid. They can be made light enough for a long function or as a heavier statement piece for a bride.</p>
<h2>Tops and studs for everyday</h2>
<p>Small gold or diamond tops sit close to the ear and are comfortable to wear all day. They are the most popular choice for daily wear and for young girls'' first gold earrings.</p>
<h2>Bali and hoops</h2>
<p>Gold bali (hoops) come in many sizes, from small huggies to larger hoops with hanging details.</p>
<h2>Made to order</h2>
<p>Every pair is made in our Karachi workshop. Tell us the style, karat and approximate weight you want, and we will confirm the design and price with you on WhatsApp.</p>', 'Gold Earrings: Jhumka, Tops & Bali | ZevarSazi', 'Gold and diamond earrings handcrafted in Karachi: jhumkay, tops, bali and chandbali in 21K, 22K and 24K gold. Custom designs at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Rings', 'rings', 1, 6, 'Gold & Diamond Rings', 'Engagement rings, nikah rings, everyday bands and men''s rings in 21K, 22K and 24K gold, with natural, certified diamonds where you want them.', '<h2>Engagement and nikah rings</h2>
<p>A ring is the piece you will wear the longest, so we make it exactly to your size and design. Choose a gold band, a natural diamond solitaire or a cluster design, and we will confirm the details with you before we start.</p>
<h2>Rings for men</h2>
<p>We make men''s gold rings and bands in simple and bold designs. See all of our <a href="mens-jewellery">men''s jewellery</a>.</p>
<h2>Natural, certified diamonds</h2>
<p>All the diamonds we use are natural, and we provide certification and a receipt stating the weight and karat of your ring.</p>
<h2>Getting the size right</h2>
<p>If you are unsure of the ring size, message us before ordering. We also resize rings as part of our <a href="jewellery-repair">repair and adjustment services</a>.</p>', 'Gold & Diamond Rings for Women & Men | ZevarSazi', 'Gold and natural diamond rings for women and men: engagement rings, nikah rings and everyday bands, handcrafted in Karachi at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Bangles & Kangan', 'bangles-kangan', 1, 7, 'Gold Bangles & Kangan', 'Gold churiyan, kangan and bridal bangles crafted in 21K, 22K and 24K gold. Wear one or two every day, or a full set on your wedding day.', '<h2>Churiyan and kangan</h2>
<p><strong>Churiyan</strong> are slim bangles worn in sets, while a <strong>kangan</strong> is a broader, often more ornate bangle worn on its own or at the ends of a set. Both are central to Pakistani bridal jewellery.</p>
<h2>Bridal and everyday designs</h2>
<p>For weddings, we make heavier kangan with detailed work and stones. For everyday wear, slimmer bangles in 21K gold keep their shape well.</p>
<h2>Sized for you</h2>
<p>Bangles are made to your size. If a bangle you already own no longer fits, we can adjust it. See our <a href="jewellery-repair">repair services</a>.</p>', 'Gold Bangles & Kangan Designs | ZevarSazi Karachi', 'Gold bangles, churiyan and kangan handcrafted in 21K, 22K and 24K gold in Karachi. Bridal and everyday designs, made to order at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Bracelets', 'bracelets', 1, 8, 'Gold Bracelets', 'Gold bracelets for women and men, from fine chain bracelets to bold links and diamond-set designs.', '<h2>Bracelets for women</h2>
<p>Fine chain bracelets and delicate diamond designs are easy to wear every day and pair well with a watch or bangles.</p>
<h2>Bracelets for men</h2>
<p>Heavier gold link bracelets are a popular gift for grooms and for special occasions. See more <a href="mens-jewellery">men''s jewellery</a>.</p>
<h2>Made to your wrist size</h2>
<p>Every bracelet is made to order, so we make it to your wrist size and preferred weight.</p>', 'Gold Bracelets for Women & Men | ZevarSazi Karachi', 'Gold and diamond bracelets for women and men, handcrafted in Karachi in 21K, 22K and 24K gold. Custom designs and manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Chains', 'chains', 0, 9, 'Gold Chains', 'Gold chains for men and women in 21K, 22K and 24K gold. Choose the link style, the length and the weight that suit you.', '<h2>Chains for men and women</h2>
<p>A gold chain can be worn on its own or with a <a href="shop/lockets-pendants">locket or pendant</a>. We make fine chains for everyday wear and heavier link chains for men.</p>
<h2>Length and weight</h2>
<p>Tell us the length and weight you have in mind. Because we are the manufacturer, we can make the chain to your exact requirements.</p>', 'Gold Chains for Men & Women | ZevarSazi Karachi', 'Gold chains for men and women handcrafted in Karachi in 21K, 22K and 24K gold. Choose the design, length and weight, at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Nose Pins', 'nose-pins', 0, 10, 'Gold & Diamond Nose Pins', 'Gold and diamond nose pins (laung) for everyday wear, and bridal nath for the wedding day.', '<h2>Laung and nose pins</h2>
<p>A small gold or diamond nose pin is one of the most worn pieces of jewellery. Our natural diamond nose pins come with certification.</p>
<h2>Bridal nath</h2>
<p>A bridal nath is a larger nose ring, often joined to the hair with a chain. We make nath to match your bridal set. See our <a href="bridal-jewellery">bridal jewellery</a>.</p>', 'Gold & Diamond Nose Pins | ZevarSazi Karachi', 'Gold and natural diamond nose pins, laung and bridal nath handcrafted in Karachi in 21K, 22K and 24K gold, at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `categories` (`name`, `slug`, `is_top`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Tikka & Jhoomar', 'tikka-jhoomar', 0, 11, 'Bridal Tikka & Jhoomar', 'Maang tikka and jhoomar (passa) in gold, made to match your bridal set or to wear on their own at functions.', '<h2>Tikka</h2>
<p>A maang tikka sits at the centre of the forehead, on the parting of the hair. It is part of almost every Pakistani bridal look.</p>
<h2>Jhoomar (passa)</h2>
<p>A jhoomar, also called a passa, is worn on the left side of the head and gives a fuller, more traditional bridal look.</p>
<h2>Matched to your set</h2>
<p>We usually make the tikka and jhoomar as part of a complete <a href="bridal-jewellery">bridal set</a>, so the design, colour of gold and stones all match.</p>', 'Gold Tikka & Jhoomar for Brides | ZevarSazi Karachi', 'Gold maang tikka and jhoomar (passa) handcrafted for brides in Karachi, in 21K, 22K and 24K gold, made to match your bridal set.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);

-- ---- Types (materials) ----
INSERT INTO `types` (`name`, `slug`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Gold', 'gold', 1, 'Gold Jewellery', 'Gold jewellery handcrafted in our Karachi workshop in 21K, 22K and 24K gold, at manufacturer prices.', '<h2>21K, 22K and 24K gold</h2>
<p>We work in three karats. 24K is the purest gold, 22K is the classic choice for bridal jewellery, and 21K contains a little more alloy, which makes it harder and well suited to detailed work and everyday wear. Read our guide: <a href="guides/24k-vs-22k-vs-21k-gold">24K vs 22K vs 21K gold</a>.</p>
<h2>A receipt for every piece</h2>
<p>Every piece comes with a receipt stating its weight and karat.</p>', 'Gold Jewellery in 21K, 22K & 24K | ZevarSazi', 'Gold jewellery handcrafted in our Karachi workshop since 1970: bridal sets, necklaces, earrings, rings and bangles in 21K, 22K and 24K gold.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `types` (`name`, `slug`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Diamond', 'diamond', 2, 'Natural Diamond Jewellery', 'Rings, earrings, nose pins, pendants and bridal sets set with natural diamonds, handcrafted in our Karachi workshop.', '<h2>Natural diamonds, with certification</h2>
<p>We use only natural diamonds, and we provide the certification for them, along with a receipt for the gold weight and karat.</p>
<h2>Diamond bridal jewellery</h2>
<p>Many brides choose diamonds for the walima or as a second set they will wear for years. We can make a complete diamond set or add diamonds to a gold design.</p>', 'Natural Diamond Jewellery | ZevarSazi Karachi', 'Natural, certified diamond rings, earrings, nose pins and bridal sets set in gold and handcrafted in Karachi at manufacturer prices.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `types` (`name`, `slug`, `sort_order`, `heading`, `intro`, `content`, `meta_title`, `meta_description`) VALUES ('Silver', 'silver', 3, 'Silver Jewellery', 'Silver jewellery for women and men, handcrafted in our Karachi workshop and made to order.', NULL, 'Silver Jewellery | ZevarSazi Karachi', 'Silver jewellery handcrafted in our Karachi workshop: rings, chains, bracelets and more for women and men, made to order.')
  ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`), `heading` = VALUES(`heading`), `intro` = VALUES(`intro`), `content` = VALUES(`content`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);

-- ---- FAQs (replaces all existing FAQs) ----
DELETE FROM `faqs`;
DELETE FROM `faq_categories`;
INSERT INTO `faq_categories` (`title`, `sort_order`) VALUES ('Ordering & Custom Designs', 1);
SET @faq_cat = LAST_INSERT_ID();
INSERT INTO `faqs` (`category_id`, `question`, `answer`) VALUES
  (@faq_cat, 'How do I place an order?', 'Choose a design on our website and tap "Order on WhatsApp", or send us a photo or description of what you want. We will discuss the design, karat, weight and stones with you. Once everything is final, we confirm the price and the advance payment, and start crafting your piece.'),
  (@faq_cat, 'Can I customise a design or send my own?', 'Yes. Every piece is made to order in our workshop, so you can change the karat, weight, size and stones of any design, or send us your own photo or sketch.'),
  (@faq_cat, 'How long does it take to make my jewellery?', 'Most orders are ready in 3 to 5 working days after the design is finalised. We will confirm the date for your piece when you place your order.'),
  (@faq_cat, 'Where are you located?', 'Our workshop is at SB/14, Shahzada Building, Dawood Pota Road, Saddar, Karachi. Please call or message us before visiting so that we can make sure the right person is available to help you.'),
  (@faq_cat, 'Do you make men''s jewellery?', 'Yes. We make men''s gold and silver rings, chains and bracelets.');
INSERT INTO `faq_categories` (`title`, `sort_order`) VALUES ('Prices & Payment', 2);
SET @faq_cat = LAST_INSERT_ID();
INSERT INTO `faqs` (`category_id`, `question`, `answer`) VALUES
  (@faq_cat, 'Why are prices not shown on the website?', 'Gold rates change every day, and every piece is made to your specifications. We give you an exact quote on WhatsApp based on the day''s gold rate, the karat, the weight and the stones you choose.'),
  (@faq_cat, 'How is the price of a piece calculated?', 'The price is the weight of gold multiplied by the day''s rate for the karat you choose, plus making charges, plus the price of any diamonds or stones. Our guide on how gold jewellery is priced explains this in detail.'),
  (@faq_cat, 'Why are your prices lower than jewellery showrooms?', 'We are the manufacturer. Showrooms add their own commission and overheads to the price. When you buy from ZevarSazi, you buy directly from the workshop that makes the piece.'),
  (@faq_cat, 'How can I pay?', 'We accept cash, JazzCash, Easypaisa and bank transfer.'),
  (@faq_cat, 'Do I need to pay an advance?', 'Yes. The advance is agreed with you once all your requirements are finalised.');
INSERT INTO `faq_categories` (`title`, `sort_order`) VALUES ('Gold, Diamonds & Certification', 3);
SET @faq_cat = LAST_INSERT_ID();
INSERT INTO `faqs` (`category_id`, `question`, `answer`) VALUES
  (@faq_cat, 'Which karats of gold do you work with?', 'We work in 24K, 22K and 21K gold. 24K is the purest, 22K is the classic choice for bridal jewellery, and 21K is slightly harder, which suits detailed work and everyday wear.'),
  (@faq_cat, 'Are your diamonds natural?', 'Yes. We use only natural diamonds, and we provide the necessary certification.'),
  (@faq_cat, 'Will I receive a receipt?', 'Yes. You receive a receipt stating the weight and karat of your jewellery.');
INSERT INTO `faq_categories` (`title`, `sort_order`) VALUES ('Delivery', 4);
SET @faq_cat = LAST_INSERT_ID();
INSERT INTO `faqs` (`category_id`, `question`, `answer`) VALUES
  (@faq_cat, 'Do you deliver across Pakistan?', 'Yes. We deliver all over Pakistan.'),
  (@faq_cat, 'How is my jewellery shipped?', 'We use a secure shipment system for all orders. We share the delivery details with you when your order is ready.');
INSERT INTO `faq_categories` (`title`, `sort_order`) VALUES ('Returns & After-Sales', 5);
SET @faq_cat = LAST_INSERT_ID();
INSERT INTO `faqs` (`category_id`, `question`, `answer`) VALUES
  (@faq_cat, 'Can I return or exchange my jewellery?', 'Because every piece is made to order to your specifications, we cannot accept returns or exchanges. This is why we confirm every detail with you before we start making your piece.'),
  (@faq_cat, 'Do you repair and polish jewellery?', 'Yes. We repair breakages, solder chains, replace clasps and locks, tighten and reset stones, resize rings and bangles, polish and replate jewellery (22K/24K gold, silver and rhodium), and restore antique and bridal pieces such as kundan and polki sets.'),
  (@faq_cat, 'Do you buy or exchange old gold?', 'No. We do not buy, exchange or remake old gold.');

-- ---- Testimonials (real customer reviews, shown without names) ----
DELETE FROM `testimonials` WHERE `customer_name` IN ('Test', 'Test 2', 'Test 3', 'testing 4');
INSERT INTO `testimonials` (`customer_name`, `customer_image`, `rating`, `title`, `comment`, `status`)
  SELECT '', NULL, 5, NULL, 'Beautiful gemstones, top-notch jewelry, and very reasonable prices. I really appreciated how knowledgeable and helpful the presenters were.', 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `testimonials` WHERE `comment` = 'Beautiful gemstones, top-notch jewelry, and very reasonable prices. I really appreciated how knowledgeable and helpful the presenters were.');
INSERT INTO `testimonials` (`customer_name`, `customer_image`, `rating`, `title`, `comment`, `status`)
  SELECT '', NULL, 5, NULL, 'I had a fantastic experience with your store! I was blown away by the quality of the work and brilliance for the price.', 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `testimonials` WHERE `comment` = 'I had a fantastic experience with your store! I was blown away by the quality of the work and brilliance for the price.');
INSERT INTO `testimonials` (`customer_name`, `customer_image`, `rating`, `title`, `comment`, `status`)
  SELECT '', NULL, 5, NULL, 'Bought a pair of emerald earrings here for my anniversary. It''s rare to find this level of quality and sparkle at such a fair price. Hands down one of the best jewelry shopping experiences I''ve had.', 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `testimonials` WHERE `comment` = 'Bought a pair of emerald earrings here for my anniversary. It''s rare to find this level of quality and sparkle at such a fair price. Hands down one of the best jewelry shopping experiences I''ve had.');
INSERT INTO `testimonials` (`customer_name`, `customer_image`, `rating`, `title`, `comment`, `status`)
  SELECT '', NULL, 5, NULL, 'I was a bit nervous buying fine jewelry online, but M.M jewellers made the whole process effortless. Amazing value for the money.', 1 FROM DUAL
  WHERE NOT EXISTS (SELECT 1 FROM `testimonials` WHERE `comment` = 'I was a bit nervous buying fine jewelry online, but M.M jewellers made the whole process effortless. Amazing value for the money.');

-- ---- Store details ----
INSERT INTO `settings` (`key`, `value`) VALUES ('store_address', 'SB/14, Shahzada Building, Dawood Pota Road, Saddar, Karachi') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO `settings` (`key`, `value`) VALUES ('store_phone', '0315-1182258') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);
INSERT INTO `settings` (`key`, `value`) VALUES ('site_url', 'https://zevarsazi.com') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`);

-- ---- Guides ----
INSERT INTO `guides` (`title`, `slug`, `excerpt`, `body`, `meta_title`, `meta_description`, `status`, `published_at`) VALUES ('How Gold Jewellery Is Priced in Pakistan: Gold Rate, Karat & Making Charges', 'how-gold-jewellery-is-priced-in-pakistan', 'Two gold sets that look alike can have very different prices. Here is how a gold jewellery price is put together in Pakistan, and what to ask for so you can compare quotes fairly.', '<p>Two gold sets that look almost the same can have very different prices. That is not always because one seller is cheaper: the weight, karat, workmanship and stones can all differ. Once you know the parts of a price, you can compare quotes fairly and ask the right questions.</p>

<h2>The four parts of a gold jewellery price</h2>
<ol>
<li>The <strong>weight</strong> of the gold</li>
<li>The <strong>karat</strong> and the <strong>gold rate</strong> for that karat on the day</li>
<li><strong>Making charges</strong> for the workmanship</li>
<li>The price of any <strong>diamonds or stones</strong></li>
</ol>

<h2>1. Gold weight (grams and tola)</h2>
<p>In Pakistan, gold is weighed in grams or in tola. One tola is about 11.66 grams. Weight has the biggest effect on the price: a heavier set contains more gold, so it costs more even if the design looks similar.</p>
<p>When you get a quote, ask whether the weight is the gold alone or includes stones. Stones are not gold and should not be priced as if they were.</p>

<h2>2. Karat and the day''s gold rate</h2>
<p>Karat tells you how much of the metal is pure gold:</p>
<ul>
<li><strong>24K</strong>: about 99.9% gold</li>
<li><strong>22K</strong>: about 91.6% gold</li>
<li><strong>21K</strong>: about 87.5% gold</li>
</ul>
<p>Local gold markets publish a rate per tola for each karat, and it changes every day with international gold prices and the rupee exchange rate. Because the rate moves, most jewellers, including us, give an exact price on the day rather than printing fixed prices. Our guide to <a href="guides/24k-vs-22k-vs-21k-gold">24K vs 22K vs 21K gold</a> explains which karat suits which kind of jewellery.</p>

<h2>3. Making charges</h2>
<p>Making charges pay for the craftsmanship: designing, casting or hand-forming the gold, setting stones, and the final polish. A simple chain needs less work than a bridal set with detailed handwork, so making charges vary from piece to piece.</p>
<p>Some sellers quote making charges per gram or per tola, and others as a percentage. Either way, ask for them to be shown separately so you know what you are paying for.</p>

<h2>4. Diamonds and stones</h2>
<p>Diamonds and gemstones are priced separately from the gold. For diamonds, the price depends on carat weight, cut, colour and clarity. Natural diamonds should come with certification, so ask for it.</p>

<h2>Why showroom prices are often higher</h2>
<p>A jewellery showroom has to cover its rent, display stock and staff, and many showrooms buy their stock from manufacturers and add their own commission. All of this is added to the price you pay.</p>
<p>ZevarSazi is the online home of M.M Jewellery Manufacturers, a family workshop in Saddar, Karachi since 1970. When you order from us, you buy directly from the people who make the piece, at manufacturer prices.</p>

<h2>What to ask for in a quote</h2>
<ul>
<li>The karat of the gold</li>
<li>The gold weight, without stones</li>
<li>The gold rate used, and the date</li>
<li>The making charges, shown separately</li>
<li>The price of diamonds or stones, with certification for diamonds</li>
<li>A receipt stating the weight and karat</li>
</ul>
<p>Every ZevarSazi piece comes with a receipt stating its weight and karat, and our diamonds are natural and certified. If you would like a quote, <a href="contact">message us on WhatsApp</a> with the design you like.</p>', 'How Gold Jewellery Is Priced in Pakistan | ZevarSazi', 'Gold weight, karat, the day''s gold rate, making charges and stones: how a gold jewellery price is calculated in Pakistan, and what to ask for in a quote.', 1, '2026-12-06 10:00:00')
  ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `excerpt` = VALUES(`excerpt`), `body` = VALUES(`body`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `guides` (`title`, `slug`, `excerpt`, `body`, `meta_title`, `meta_description`, `status`, `published_at`) VALUES ('The Pakistani Bridal Jewellery Checklist: Mehndi, Nikah, Barat & Walima', 'pakistani-bridal-jewellery-checklist', 'Planning your bridal jewellery? Here is what a Pakistani bridal set usually includes, what to wear for each function, and how to plan your budget and timeline.', '<p>Bridal jewellery is one of the biggest purchases a family makes for a wedding, and it is often passed down for generations. This checklist covers what a Pakistani bridal set usually includes, what to wear for each function, and how to plan your budget and timeline.</p>

<h2>What a bridal set usually includes</h2>
<ul>
<li><strong>Necklace</strong>: a choker, a long rani haar, or both layered together</li>
<li><strong>Earrings</strong>: usually jhumkay or chandbali to match the necklace</li>
<li><strong>Tikka</strong>: worn at the centre of the forehead</li>
<li><strong>Jhoomar (passa)</strong>: worn on the left side of the head</li>
<li><strong>Nath</strong>: a bridal nose ring, often with a chain to the hair</li>
<li><strong>Bangles and kangan</strong>: churiyan with a kangan at each end</li>
<li><strong>Rings</strong>: including the engagement or nikah ring</li>
</ul>
<p>You do not need every piece. Many brides choose a few statement pieces and keep the rest simple. See our <a href="bridal-jewellery">bridal jewellery</a> for designs.</p>

<h2>Jewellery for each function</h2>
<h3>Mehndi and mayun</h3>
<p>These are lighter, more relaxed functions. Lighter jhumkay, a few bangles and a delicate tikka are enough, and you can save your heaviest pieces for the barat.</p>
<h3>Nikah</h3>
<p>The nikah is often held separately or before the rukhsati. Many brides wear a softer set, a locket set or a diamond set, along with the nikah ring.</p>
<h3>Barat</h3>
<p>This is the day for the full bridal set: a heavy necklace or layered haar, jhumkay, tikka, jhoomar, nath and bangles, usually in rich yellow gold to match a red or maroon outfit.</p>
<h3>Walima</h3>
<p>Walima looks are usually lighter and more elegant. Diamond jewellery or a lighter gold set works well with pastel and silver-toned outfits.</p>

<h2>Planning your budget</h2>
<p>The weight of gold has the biggest effect on the price, so many families set their budget in tola. Decide which pieces matter most to you, and put more of the budget there. Pieces you will wear again, such as earrings, bangles and a locket set, are good value over the years.</p>
<p>For a clear picture of how prices are calculated, read <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced in Pakistan</a>, and see <a href="guides/24k-vs-22k-vs-21k-gold">which karat to choose</a>.</p>

<h2>When to order</h2>
<p>At ZevarSazi, most pieces are ready in 3 to 5 working days once the design is finalised. Designing a bridal set takes conversation, so we suggest getting in touch well before the wedding. That gives you time to compare designs, finalise weights and enjoy the process without rushing.</p>

<h2>Restoring family jewellery</h2>
<p>If you want to wear your mother''s or grandmother''s set, it may need cleaning, new stones or repairs. We restore antique and bridal pieces, including kundan and polki sets. See our <a href="jewellery-repair">jewellery repair and restoration</a> services.</p>

<h2>Your bridal jewellery checklist</h2>
<ul>
<li>Decide your total gold budget (in tola or rupees)</li>
<li>Choose the karat: 21K, 22K or 24K</li>
<li>List the pieces you need for each function</li>
<li>Match the jewellery to your outfit colours</li>
<li>Decide where you want natural diamonds or stones</li>
<li>Ask for a receipt stating weight and karat</li>
<li>Plan any repairs to family jewellery early</li>
</ul>
<p>Ready to start? <a href="custom-jewellery">Design your bridal jewellery with us</a> or message us on WhatsApp.</p>', 'Pakistani Bridal Jewellery Checklist | ZevarSazi', 'Which bridal jewellery to wear for the mehndi, nikah, barat and walima, what a Pakistani bridal set includes, and how to plan your gold budget.', 1, '2026-12-07 10:00:00')
  ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `excerpt` = VALUES(`excerpt`), `body` = VALUES(`body`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
INSERT INTO `guides` (`title`, `slug`, `excerpt`, `body`, `meta_title`, `meta_description`, `status`, `published_at`) VALUES ('24K vs 22K vs 21K Gold: Which Is Best for Your Jewellery?', '24k-vs-22k-vs-21k-gold', 'Karat changes how much gold a piece contains, how strong it is and how much it costs. Here is how 24K, 22K and 21K compare, and which to choose.', '<p>The karat of your jewellery decides how much pure gold it contains, how strong it is, its colour and its price. In Pakistan, gold jewellery is most often made in 24K, 22K or 21K. Here is how they compare.</p>

<h2>Purity at a glance</h2>
<table>
<thead><tr><th>Karat</th><th>Gold content</th><th>Common stamp</th></tr></thead>
<tbody>
<tr><td>24K</td><td>about 99.9%</td><td>999</td></tr>
<tr><td>22K</td><td>about 91.6%</td><td>916</td></tr>
<tr><td>21K</td><td>about 87.5%</td><td>875</td></tr>
</tbody>
</table>
<p>The rest of the metal is an alloy, such as copper or silver, which makes the gold harder.</p>

<h2>24K gold</h2>
<p>24K is the purest gold, with a deep, rich yellow colour. Because it is so pure, it is also the softest, so it can bend or scratch more easily. It suits simpler, solid pieces and buyers who want the highest gold content.</p>

<h2>22K gold</h2>
<p>22K is the traditional choice for bridal jewellery. It keeps a rich yellow colour while being a little stronger than 24K, which makes it a good balance for necklaces, jhumkay and bangles.</p>

<h2>21K gold</h2>
<p>21K contains a little more alloy, so it is harder and holds fine details and stone settings well. It is a practical choice for everyday jewellery, rings and bangles that are worn often. It is also priced a little lower per tola than 22K and 24K.</p>

<h2>Which karat should you choose?</h2>
<ul>
<li><strong>Bridal sets</strong>: 22K is the most traditional, and 21K suits very detailed designs.</li>
<li><strong>Everyday rings and bangles</strong>: 21K, because it is more durable.</li>
<li><strong>Highest gold content</strong>: 24K.</li>
<li><strong>Diamond and stone settings</strong>: 21K or 22K hold stones more securely than 24K.</li>
</ul>
<p>If you are unsure, tell us how you plan to wear the piece and we will recommend a karat.</p>

<h2>How to check the karat</h2>
<ul>
<li>Look for a purity stamp, such as 999, 916 or 875.</li>
<li>Ask for a receipt stating the weight and karat. Every ZevarSazi piece comes with one.</li>
<li>For an independent check, gold can be tested at an assaying and hallmarking centre.</li>
</ul>

<h2>Karat and price</h2>
<p>A higher karat means more pure gold, so the rate per tola is higher. The final price also depends on weight, making charges and stones. Read <a href="guides/how-gold-jewellery-is-priced-in-pakistan">how gold jewellery is priced in Pakistan</a> for the full picture, or browse our <a href="shop/gold-jewellery">gold jewellery</a>.</p>', '24K vs 22K vs 21K Gold: Which Is Best? | ZevarSazi', 'The difference between 24K, 22K and 21K gold: purity, colour, strength and price, and which karat to choose for bridal and everyday jewellery.', 1, '2026-12-08 10:00:00')
  ON DUPLICATE KEY UPDATE `title` = VALUES(`title`), `excerpt` = VALUES(`excerpt`), `body` = VALUES(`body`), `meta_title` = VALUES(`meta_title`), `meta_description` = VALUES(`meta_description`);
