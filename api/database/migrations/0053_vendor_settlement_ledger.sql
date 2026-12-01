ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN IF NOT EXISTS `settlement_days` SMALLINT UNSIGNED NOT NULL DEFAULT 15 AFTER `event_priority_booth`,
  ADD COLUMN IF NOT EXISTS `priority_payout` TINYINT(1) NOT NULL DEFAULT 0 AFTER `settlement_days`;

UPDATE `vendor_subscription_plans`
SET `settlement_days`=CASE WHEN `code`='aarambh' THEN 21 ELSE 15 END,
    `priority_payout`=CASE WHEN `code`='shikhar' THEN 1 ELSE 0 END
WHERE `code` IN ('aarambh','udaan','vistaar','shikhar');

ALTER TABLE `vendor_ledger_entries`
  ADD COLUMN IF NOT EXISTS `plan_id` CHAR(36) NULL AFTER `vendor_id`,
  ADD COLUMN IF NOT EXISTS `subscription_id` CHAR(36) NULL AFTER `plan_id`,
  ADD COLUMN IF NOT EXISTS `settlement_days_snapshot` SMALLINT UNSIGNED NULL AFTER `subscription_id`,
  ADD COLUMN IF NOT EXISTS `delivered_at` DATETIME NULL AFTER `available_at`,
  ADD COLUMN IF NOT EXISTS `metadata_json` JSON NULL AFTER `description`;

UPDATE `vendor_ledger_entries` le
LEFT JOIN `vendor_subscriptions` s ON s.vendor_id=le.vendor_id AND s.status='active' AND s.ends_at>UTC_TIMESTAMP()
LEFT JOIN `vendor_subscription_plans` p ON p.id=s.plan_id
SET le.plan_id=COALESCE(le.plan_id,s.plan_id),le.subscription_id=COALESCE(le.subscription_id,s.id),le.settlement_days_snapshot=COALESCE(le.settlement_days_snapshot,p.settlement_days,21)
WHERE le.entry_type='order_earning';
UPDATE `vendor_ledger_entries` SET `available_at`=NULL WHERE `entry_type`='order_earning' AND `balance_bucket`='pending' AND `delivered_at` IS NULL;
UPDATE `vendor_ledger_entries` SET `delivered_at`=COALESCE(`delivered_at`,`available_at`,`created_at`) WHERE `entry_type`='order_earning' AND `balance_bucket`='eligible';

ALTER TABLE `payout_requests`
  ADD COLUMN IF NOT EXISTS `request_number` VARCHAR(40) NULL AFTER `id`,
  ADD COLUMN IF NOT EXISTS `currency` CHAR(3) NOT NULL DEFAULT 'INR' AFTER `amount`,
  ADD COLUMN IF NOT EXISTS `available_balance_snapshot` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `currency`,
  ADD COLUMN IF NOT EXISTS `priority_snapshot` TINYINT(1) NOT NULL DEFAULT 0 AFTER `available_balance_snapshot`,
  ADD COLUMN IF NOT EXISTS `processing_note` VARCHAR(500) NULL AFTER `rejection_reason`;

UPDATE `payout_requests` SET `request_number`=CONCAT('PO-',UPPER(SUBSTRING(REPLACE(`id`,'-',''),1,16))) WHERE `request_number` IS NULL;

SET @payout_number_index_sql=IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='payout_requests' AND index_name='uniq_payout_request_number')=0,'ALTER TABLE payout_requests ADD UNIQUE KEY uniq_payout_request_number (request_number)','SELECT 1');
PREPARE payout_number_index_stmt FROM @payout_number_index_sql; EXECUTE payout_number_index_stmt; DEALLOCATE PREPARE payout_number_index_stmt;

CREATE TABLE IF NOT EXISTS `payout_allocations` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `payout_request_id` CHAR(36) NOT NULL,
  `ledger_entry_id` CHAR(36) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `created_at` DATETIME NOT NULL,
  UNIQUE KEY `uniq_payout_ledger_allocation` (`payout_request_id`,`ledger_entry_id`),
  INDEX `idx_payout_allocation_ledger` (`ledger_entry_id`),
  CONSTRAINT `fk_payout_allocation_request` FOREIGN KEY (`payout_request_id`) REFERENCES `payout_requests`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payout_allocation_ledger` FOREIGN KEY (`ledger_entry_id`) REFERENCES `vendor_ledger_entries`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payout_payment_records` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `payout_request_id` CHAR(36) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_method` VARCHAR(24) NOT NULL,
  `payment_reference` VARCHAR(180) NOT NULL,
  `paid_at` DATETIME NOT NULL,
  `recorded_by` CHAR(36) NOT NULL,
  `note` VARCHAR(500) NULL,
  `created_at` DATETIME NOT NULL,
  UNIQUE KEY `uniq_payout_external_payment` (`payment_method`,`payment_reference`),
  INDEX `idx_payout_payment_request` (`payout_request_id`,`paid_at`),
  CONSTRAINT `fk_payout_payment_request` FOREIGN KEY (`payout_request_id`) REFERENCES `payout_requests`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_payout_payment_admin` FOREIGN KEY (`recorded_by`) REFERENCES `admin_users`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
