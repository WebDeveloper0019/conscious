ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN `brand_page_level` VARCHAR(16) NOT NULL DEFAULT 'basic' AFTER `featured_banner_limit`,
  ADD COLUMN `brand_gallery_limit` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `brand_page_level`,
  ADD COLUMN `brand_testimonial_limit` TINYINT UNSIGNED NOT NULL DEFAULT 0 AFTER `brand_gallery_limit`,
  ADD COLUMN `brand_video_enabled` TINYINT(1) NOT NULL DEFAULT 0 AFTER `brand_testimonial_limit`;

UPDATE `vendor_subscription_plans` SET `brand_page_level`='basic',`brand_gallery_limit`=0,`brand_testimonial_limit`=0,`brand_video_enabled`=0 WHERE `code`='aarambh';
UPDATE `vendor_subscription_plans` SET `brand_page_level`='standard',`brand_gallery_limit`=0,`brand_testimonial_limit`=0,`brand_video_enabled`=0 WHERE `code`='udaan';
UPDATE `vendor_subscription_plans` SET `brand_page_level`='story',`brand_gallery_limit`=8,`brand_testimonial_limit`=0,`brand_video_enabled`=0 WHERE `code`='vistaar';
UPDATE `vendor_subscription_plans` SET `brand_page_level`='enhanced',`brand_gallery_limit`=12,`brand_testimonial_limit`=6,`brand_video_enabled`=1 WHERE `code`='shikhar';

CREATE TABLE `vendor_brand_page_revisions` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `vendor_id` CHAR(36) NOT NULL,
  `subscription_id` CHAR(36) NOT NULL,
  `plan_id` CHAR(36) NOT NULL,
  `page_level_snapshot` VARCHAR(16) NOT NULL,
  `content_json` JSON NOT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'draft',
  `submitted_at` DATETIME NULL,
  `reviewed_by` CHAR(36) NULL,
  `reviewed_at` DATETIME NULL,
  `admin_note` VARCHAR(1000) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_brand_revision_vendor` (`vendor_id`,`status`,`created_at`),
  INDEX `idx_brand_revision_review` (`status`,`submitted_at`),
  CONSTRAINT `fk_brand_revision_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_brand_revision_subscription` FOREIGN KEY (`subscription_id`) REFERENCES `vendor_subscriptions`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_brand_revision_plan` FOREIGN KEY (`plan_id`) REFERENCES `vendor_subscription_plans`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_brand_revision_admin` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vendor_brand_page_assets` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `vendor_id` CHAR(36) NOT NULL,
  `file_asset_id` CHAR(36) NOT NULL,
  `asset_role` VARCHAR(24) NOT NULL,
  `created_at` DATETIME NOT NULL,
  UNIQUE KEY `uniq_brand_page_file` (`file_asset_id`),
  INDEX `idx_brand_asset_vendor` (`vendor_id`,`asset_role`,`created_at`),
  CONSTRAINT `fk_brand_asset_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_brand_asset_file` FOREIGN KEY (`file_asset_id`) REFERENCES `file_assets`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

UPDATE `vendor_plan_feature_values` v
JOIN `vendor_plan_features` f ON f.id=v.feature_id AND f.code='dedicated_brand_page'
JOIN `vendor_subscription_plans` p ON p.id=v.plan_id
SET v.value_json=JSON_QUOTE(CASE p.brand_page_level WHEN 'basic' THEN 'Basic store profile' WHEN 'standard' THEN 'Standard store page' WHEN 'story' THEN 'Custom story section' ELSE CONCAT('Enhanced store page with video + up to ',p.brand_testimonial_limit,' testimonials') END),v.updated_at=UTC_TIMESTAMP();
