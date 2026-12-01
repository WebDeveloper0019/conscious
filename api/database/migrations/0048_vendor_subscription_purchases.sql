CREATE TABLE IF NOT EXISTS `vendor_subscription_plans` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `code` VARCHAR(32) NOT NULL,
  `name` VARCHAR(80) NOT NULL,
  `description` VARCHAR(300) NOT NULL,
  `price_ex_gst` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `gst_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `term_months` SMALLINT UNSIGNED NOT NULL,
  `is_trial` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `benefits_json` JSON NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_vendor_subscription_plan_code` (`code`),
  INDEX `idx_vendor_subscription_plan_catalogue` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_plan_purchases` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `vendor_id` CHAR(36) NOT NULL,
  `plan_id` CHAR(36) NOT NULL,
  `purchase_number` VARCHAR(40) NOT NULL,
  `base_amount` DECIMAL(12,2) NOT NULL,
  `gst_rate` DECIMAL(5,2) NOT NULL,
  `gst_amount` DECIMAL(12,2) NOT NULL,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'INR',
  `status` VARCHAR(24) NOT NULL DEFAULT 'pending_payment',
  `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
  `provider_order_id` VARCHAR(190) NULL,
  `provider_payment_id` VARCHAR(190) NULL,
  `failure_reason` VARCHAR(500) NULL,
  `expires_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_vendor_plan_purchase_number` (`purchase_number`),
  UNIQUE KEY `uniq_vendor_plan_provider_order` (`provider`,`provider_order_id`),
  INDEX `idx_vendor_plan_purchase_owner` (`vendor_id`,`created_at`),
  INDEX `idx_vendor_plan_purchase_status` (`status`,`expires_at`),
  CONSTRAINT `fk_vendor_plan_purchase_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vendor_plan_purchase_plan` FOREIGN KEY (`plan_id`) REFERENCES `vendor_subscription_plans`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `vendor_subscriptions` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `vendor_id` CHAR(36) NOT NULL,
  `plan_id` CHAR(36) NOT NULL,
  `purchase_id` CHAR(36) NOT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'active',
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `cancelled_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_vendor_subscription_purchase` (`purchase_id`),
  INDEX `idx_vendor_subscription_current` (`vendor_id`,`status`,`ends_at`),
  CONSTRAINT `fk_vendor_subscription_vendor` FOREIGN KEY (`vendor_id`) REFERENCES `vendors`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_vendor_subscription_plan` FOREIGN KEY (`plan_id`) REFERENCES `vendor_subscription_plans`(`id`),
  CONSTRAINT `fk_vendor_subscription_purchase` FOREIGN KEY (`purchase_id`) REFERENCES `vendor_plan_purchases`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `vendor_subscription_plans`
(`id`,`code`,`name`,`description`,`price_ex_gst`,`gst_rate`,`term_months`,`is_trial`,`sort_order`,`is_active`,`benefits_json`,`created_at`)
VALUES
('a1000000-0000-4000-8000-000000000001','aarambh','Aarambh','Start your storefront and learn the platform.',0,0,1,1,10,1,JSON_ARRAY('Up to 5 active SKUs','Basic brand profile','Basic analytics dashboard'),UTC_TIMESTAMP()),
('a1000000-0000-4000-8000-000000000002','udaan','Udaan','A focused growth package with campaign support.',29999,18,6,0,20,1,JSON_ARRAY('Up to 40 active SKUs','Campaign support','Creator directory access'),UTC_TIMESTAMP()),
('a1000000-0000-4000-8000-000000000003','vistaar','Vistaar','More visibility, events and managed growth support.',49999,18,9,0,30,1,JSON_ARRAY('Up to 70 active SKUs','Homepage rotation','Managed growth support'),UTC_TIMESTAMP()),
('a1000000-0000-4000-8000-000000000004','shikhar','Shikhar','Annual strategic support for established brands.',79999,18,12,0,40,1,JSON_ARRAY('Unlimited active SKUs','Always-on homepage','Dedicated manager and BI reports'),UTC_TIMESTAMP())
ON DUPLICATE KEY UPDATE
`name`=VALUES(`name`),`description`=VALUES(`description`),`price_ex_gst`=VALUES(`price_ex_gst`),
`gst_rate`=VALUES(`gst_rate`),`term_months`=VALUES(`term_months`),`is_trial`=VALUES(`is_trial`),
`sort_order`=VALUES(`sort_order`),`is_active`=VALUES(`is_active`),`benefits_json`=VALUES(`benefits_json`),`updated_at`=UTC_TIMESTAMP();
