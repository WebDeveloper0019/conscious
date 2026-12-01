ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN `featured_placement_mode` VARCHAR(24) NOT NULL DEFAULT 'none' AFTER `analytics_custom_reports`,
  ADD COLUMN `featured_days_per_month` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `featured_placement_mode`,
  ADD COLUMN `featured_banner_limit` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `featured_days_per_month`;

UPDATE `vendor_subscription_plans` SET `featured_placement_mode`='none', `featured_days_per_month`=0, `featured_banner_limit`=0 WHERE `code`='aarambh';
UPDATE `vendor_subscription_plans` SET `featured_placement_mode`='monthly_week', `featured_days_per_month`=7, `featured_banner_limit`=1 WHERE `code`='udaan';
UPDATE `vendor_subscription_plans` SET `featured_placement_mode`='rotation', `featured_days_per_month`=0, `featured_banner_limit`=1 WHERE `code`='vistaar';
UPDATE `vendor_subscription_plans` SET `featured_placement_mode`='always_on', `featured_days_per_month`=0, `featured_banner_limit`=1 WHERE `code`='shikhar';

CREATE TABLE `vendor_featured_placements` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `vendor_id` CHAR(36) NOT NULL,
  `subscription_id` CHAR(36) NOT NULL,
  `plan_id` CHAR(36) NOT NULL,
  `product_id` CHAR(36) NOT NULL,
  `banner_file_id` CHAR(36) NOT NULL,
  `mobile_banner_file_id` CHAR(36) NULL,
  `headline` VARCHAR(150) NOT NULL,
  `subheading` VARCHAR(360) NOT NULL,
  `button_label` VARCHAR(45) NOT NULL DEFAULT 'Shop now',
  `image_alt` VARCHAR(180) NOT NULL,
  `placement_mode_snapshot` VARCHAR(24) NOT NULL,
  `days_allocated` TINYINT UNSIGNED NULL,
  `requested_start` DATE NOT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'requested',
  `starts_at` DATETIME NULL,
  `ends_at` DATETIME NULL,
  `reviewed_by` CHAR(36) NULL,
  `reviewed_at` DATETIME NULL,
  `admin_note` VARCHAR(600) NULL,
  `cancelled_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_featured_public` (`status`,`starts_at`,`ends_at`),
  INDEX `idx_featured_vendor` (`vendor_id`,`status`,`created_at`),
  INDEX `idx_featured_product` (`product_id`,`status`,`starts_at`),
  CONSTRAINT `fk_featured_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `vendor_subscriptions`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_plan` FOREIGN KEY (`plan_id`) REFERENCES `vendor_subscription_plans`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_banner_file` FOREIGN KEY (`banner_file_id`) REFERENCES `file_assets`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_mobile_file` FOREIGN KEY (`mobile_banner_file_id`) REFERENCES `file_assets`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_featured_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `vendor_plan_feature_values` v
JOIN `vendor_plan_features` f ON f.id=v.feature_id AND f.code='featured_placement'
JOIN `vendor_subscription_plans` p ON p.id=v.plan_id
SET v.value_json=JSON_QUOTE(CASE p.featured_placement_mode
  WHEN 'monthly_week' THEN CONCAT(p.featured_days_per_month,' days/month · up to ',p.featured_banner_limit,' product banner(s)')
  WHEN 'rotation' THEN CONCAT('Homepage banner rotation · up to ',p.featured_banner_limit,' product banner(s)')
  WHEN 'always_on' THEN CONCAT('Always-on homepage banner · up to ',p.featured_banner_limit,' product banner(s)')
  ELSE 'Not included' END), v.updated_at=UTC_TIMESTAMP();
