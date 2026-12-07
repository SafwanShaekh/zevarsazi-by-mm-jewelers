-- ============================================================
--  ZevarSazi - Migration v3 (for an EXISTING database)
--  Run ONCE. Keeps all your products, categories, reviews, etc.
--  Back up your database first (phpMyAdmin -> Export).
--
--  1) Converts every table to utf8mb4 so Urdu text and emoji are
--     stored correctly (they were being saved as "?").
--  2) Adds the newsletter_subscribers table.
--  3) Adds indexes used by the shop, homepage and review queries.
--  4) Adds the new Contact page / social link settings.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1) Character set
ALTER DATABASE CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `admins`           CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `categories`       CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `types`            CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `products`         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `product_images`   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `reviews`          CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `testimonials`     CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `contact_messages` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `faq_categories`   CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `faqs`             CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `settings`         CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 2) Newsletter
CREATE TABLE IF NOT EXISTS `newsletter_subscribers` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Indexes
ALTER TABLE `products`
  ADD KEY `status_created` (`status`, `created_at`),
  ADD KEY `featured_status` (`is_featured`, `status`);
ALTER TABLE `reviews`
  ADD KEY `product_status` (`product_id`, `status`);

-- 4) New settings (existing values are left alone)
INSERT IGNORE INTO `settings` (`key`, `value`) VALUES
('business_hours', ''),
('store_address', ''),
('facebook_url', ''),
('instagram_url', '');

SET FOREIGN_KEY_CHECKS = 1;
