-- ============================================================
--  ZevarSazi - Migration v5: security hardening
--  Run once on databases created before this version.
--  (The site also creates this table automatically the first time
--  it is needed, so running this file is optional.)
-- ============================================================

-- Rate limiting for the admin login and the public forms
-- (contact, reviews, newsletter). Rows older than a day are
-- deleted automatically.
CREATE TABLE IF NOT EXISTS `throttle` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bucket` varchar(190) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `bucket_time` (`bucket`, `created_at`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
