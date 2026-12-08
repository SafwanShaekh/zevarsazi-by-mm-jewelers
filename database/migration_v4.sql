-- ============================================================
--  ZevarSazi - Migration v4 (SEO & content structure)
--  Run ONCE on an existing database (after migration_v3.sql),
--  then import database/content_v4.sql for the website copy.
--  Back up your database first (phpMyAdmin -> Export).
--
--  What it does:
--   * categories / types: sort order, page heading, intro text,
--     bottom content and SEO title/description fields
--   * products: karat, weight, stones, "for" (women/men/unisex),
--     bridal flag, SEO title/description
--   * new `guides` table (articles shown under /guides)
--   * Types become materials (Gold / Diamond / Silver): products that
--     used the old "Bridal" type are flagged as bridal, and the old
--     "Bridal" and "Casual" types are removed.
-- ============================================================

SET NAMES utf8mb4;

ALTER TABLE `categories`
  ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `is_top`,
  ADD COLUMN `heading` varchar(150) DEFAULT NULL AFTER `sort_order`,
  ADD COLUMN `intro` text DEFAULT NULL AFTER `heading`,
  ADD COLUMN `content` mediumtext DEFAULT NULL AFTER `intro`,
  ADD COLUMN `meta_title` varchar(70) DEFAULT NULL AFTER `content`,
  ADD COLUMN `meta_description` varchar(170) DEFAULT NULL AFTER `meta_title`;

ALTER TABLE `types`
  ADD COLUMN `sort_order` int(11) NOT NULL DEFAULT 0 AFTER `slug`,
  ADD COLUMN `heading` varchar(150) DEFAULT NULL AFTER `sort_order`,
  ADD COLUMN `intro` text DEFAULT NULL AFTER `heading`,
  ADD COLUMN `content` mediumtext DEFAULT NULL AFTER `intro`,
  ADD COLUMN `meta_title` varchar(70) DEFAULT NULL AFTER `content`,
  ADD COLUMN `meta_description` varchar(170) DEFAULT NULL AFTER `meta_title`;

ALTER TABLE `products`
  ADD COLUMN `karat` varchar(20) DEFAULT NULL AFTER `type_id`,
  ADD COLUMN `weight` varchar(60) DEFAULT NULL AFTER `karat`,
  ADD COLUMN `stones` varchar(255) DEFAULT NULL AFTER `weight`,
  ADD COLUMN `audience` enum('women','men','unisex') NOT NULL DEFAULT 'women' AFTER `stones`,
  ADD COLUMN `is_bridal` tinyint(1) NOT NULL DEFAULT 0 AFTER `audience`,
  ADD COLUMN `meta_title` varchar(70) DEFAULT NULL AFTER `description`,
  ADD COLUMN `meta_description` varchar(170) DEFAULT NULL AFTER `meta_title`,
  ADD KEY `bridal_status` (`is_bridal`, `status`),
  ADD KEY `audience_status` (`audience`, `status`);

CREATE TABLE IF NOT EXISTS `guides` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(180) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `body` mediumtext NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `meta_title` varchar(70) DEFAULT NULL,
  `meta_description` varchar(170) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `status_published` (`status`, `published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---- Types become materials ----
UPDATE `products` SET `is_bridal` = 1
  WHERE `type_id` IN (SELECT `id` FROM `types` WHERE `slug` = 'bridal');
UPDATE `products` SET `type_id` = NULL
  WHERE `type_id` IN (SELECT `id` FROM `types` WHERE `slug` IN ('bridal', 'casual'));
DELETE FROM `types` WHERE `slug` IN ('bridal', 'casual');
