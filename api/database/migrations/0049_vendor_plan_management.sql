ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN IF NOT EXISTS `sku_limit` INT UNSIGNED NULL AFTER `term_months`,
  ADD COLUMN IF NOT EXISTS `commission_percent` DECIMAL(5,2) NULL DEFAULT NULL AFTER `sku_limit`;

UPDATE `vendor_subscription_plans`
SET `sku_limit`=CASE `code`
      WHEN 'aarambh' THEN 5
      WHEN 'udaan' THEN 40
      WHEN 'vistaar' THEN 70
      WHEN 'shikhar' THEN NULL
      ELSE `sku_limit`
    END,
    `commission_percent`=CASE `code`
      WHEN 'aarambh' THEN 20.00
      WHEN 'udaan' THEN 15.00
      WHEN 'vistaar' THEN 11.00
      WHEN 'shikhar' THEN 7.00
      ELSE `commission_percent`
    END
WHERE `code` IN ('aarambh','udaan','vistaar','shikhar') AND `commission_percent` IS NULL;

UPDATE `vendor_subscription_plans` SET `commission_percent`=10.00 WHERE `commission_percent` IS NULL;

ALTER TABLE `vendor_subscription_plans`
  MODIFY COLUMN `commission_percent` DECIMAL(5,2) NOT NULL DEFAULT 10.00;

CREATE TABLE IF NOT EXISTS `vendor_plan_features` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `code` VARCHAR(64) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(300) NOT NULL,
  `value_type` VARCHAR(20) NOT NULL,
  `unit` VARCHAR(30) NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` CHAR(36) NULL,
  `updated_by` CHAR(36) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_vendor_plan_feature_code` (`code`),
  INDEX `idx_vendor_plan_feature_catalogue` (`is_active`,`sort_order`),
  CONSTRAINT `fk_vendor_plan_feature_created_by` FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vendor_plan_feature_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_plan_feature_values` (
  `plan_id` CHAR(36) NOT NULL,
  `feature_id` CHAR(36) NOT NULL,
  `value_json` JSON NOT NULL,
  `created_by` CHAR(36) NULL,
  `updated_by` CHAR(36) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  PRIMARY KEY (`plan_id`,`feature_id`),
  CONSTRAINT `fk_vendor_plan_feature_value_plan` FOREIGN KEY (`plan_id`) REFERENCES `vendor_subscription_plans`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vendor_plan_feature_value_feature` FOREIGN KEY (`feature_id`) REFERENCES `vendor_plan_features`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vendor_plan_feature_value_created_by` FOREIGN KEY (`created_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_vendor_plan_feature_value_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `permissions` (`code`,`description`)
VALUES ('vendor_plans.manage','Create and manage vendor plans, limits, commissions and features');

INSERT IGNORE INTO `role_permissions` (`role_id`,`permission_id`)
SELECT r.id,p.id FROM roles r CROSS JOIN permissions p
WHERE r.code='admin_super' AND p.code='vendor_plans.manage';
