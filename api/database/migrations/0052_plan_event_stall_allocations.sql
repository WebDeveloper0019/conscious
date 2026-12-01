ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN IF NOT EXISTS `event_discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `commission_percent`,
  ADD COLUMN IF NOT EXISTS `event_discount_limit` SMALLINT UNSIGNED NULL AFTER `event_discount_percent`,
  ADD COLUMN IF NOT EXISTS `event_priority_booth` TINYINT(1) NOT NULL DEFAULT 0 AFTER `event_discount_limit`;

UPDATE `vendor_subscription_plans`
SET `event_discount_percent`=CASE `code` WHEN 'udaan' THEN 10 WHEN 'vistaar' THEN 25 WHEN 'shikhar' THEN 35 ELSE 0 END,
    `event_discount_limit`=CASE `code` WHEN 'aarambh' THEN 0 WHEN 'udaan' THEN 3 WHEN 'vistaar' THEN 5 WHEN 'shikhar' THEN NULL ELSE `event_discount_limit` END,
    `event_priority_booth`=CASE WHEN `code`='shikhar' THEN 1 ELSE 0 END
WHERE `code` IN ('aarambh','udaan','vistaar','shikhar');

ALTER TABLE `events`
  ADD COLUMN IF NOT EXISTS `vendor_stall_price` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `participation_enabled`,
  ADD COLUMN IF NOT EXISTS `vendor_stall_capacity` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `vendor_stall_price`;

ALTER TABLE `event_vendor_applications`
  ADD COLUMN IF NOT EXISTS `standard_fee_amount` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `fee_amount`,
  ADD COLUMN IF NOT EXISTS `plan_discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER `standard_fee_amount`,
  ADD COLUMN IF NOT EXISTS `plan_discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER `plan_discount_percent`,
  ADD COLUMN IF NOT EXISTS `plan_id` CHAR(36) NULL AFTER `plan_discount_amount`,
  ADD COLUMN IF NOT EXISTS `subscription_id` CHAR(36) NULL AFTER `plan_id`,
  ADD COLUMN IF NOT EXISTS `plan_code_snapshot` VARCHAR(32) NULL AFTER `subscription_id`,
  ADD COLUMN IF NOT EXISTS `plan_name_snapshot` VARCHAR(80) NULL AFTER `plan_code_snapshot`,
  ADD COLUMN IF NOT EXISTS `priority_booth` TINYINT(1) NOT NULL DEFAULT 0 AFTER `plan_name_snapshot`,
  ADD COLUMN IF NOT EXISTS `allocation_number` VARCHAR(44) NULL AFTER `priority_booth`,
  ADD COLUMN IF NOT EXISTS `allocated_at` DATETIME NULL AFTER `allocation_number`,
  ADD COLUMN IF NOT EXISTS `payment_due_at` DATETIME NULL AFTER `allocated_at`,
  ADD COLUMN IF NOT EXISTS `provider_payment_id` VARCHAR(190) NULL AFTER `payment_reference`;

SET @event_allocation_index_sql=IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='event_vendor_applications' AND index_name='uniq_event_allocation_number')=0,'ALTER TABLE event_vendor_applications ADD UNIQUE KEY uniq_event_allocation_number (allocation_number)','SELECT 1');
PREPARE event_allocation_index_stmt FROM @event_allocation_index_sql; EXECUTE event_allocation_index_stmt; DEALLOCATE PREPARE event_allocation_index_stmt;
SET @event_capacity_index_sql=IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='event_vendor_applications' AND index_name='idx_event_allocation_capacity')=0,'ALTER TABLE event_vendor_applications ADD INDEX idx_event_allocation_capacity (event_id,status,payment_status)','SELECT 1');
PREPARE event_capacity_index_stmt FROM @event_capacity_index_sql; EXECUTE event_capacity_index_stmt; DEALLOCATE PREPARE event_capacity_index_stmt;
SET @event_usage_index_sql=IF((SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='event_vendor_applications' AND index_name='idx_event_plan_usage')=0,'ALTER TABLE event_vendor_applications ADD INDEX idx_event_plan_usage (subscription_id,plan_discount_percent,payment_status)','SELECT 1');
PREPARE event_usage_index_stmt FROM @event_usage_index_sql; EXECUTE event_usage_index_stmt; DEALLOCATE PREPARE event_usage_index_stmt;
SET @event_plan_fk_sql=IF((SELECT COUNT(*) FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND table_name='event_vendor_applications' AND constraint_name='fk_event_application_plan')=0,'ALTER TABLE event_vendor_applications ADD CONSTRAINT fk_event_application_plan FOREIGN KEY (plan_id) REFERENCES vendor_subscription_plans(id) ON DELETE SET NULL','SELECT 1');
PREPARE event_plan_fk_stmt FROM @event_plan_fk_sql; EXECUTE event_plan_fk_stmt; DEALLOCATE PREPARE event_plan_fk_stmt;
SET @event_subscription_fk_sql=IF((SELECT COUNT(*) FROM information_schema.table_constraints WHERE constraint_schema=DATABASE() AND table_name='event_vendor_applications' AND constraint_name='fk_event_application_subscription')=0,'ALTER TABLE event_vendor_applications ADD CONSTRAINT fk_event_application_subscription FOREIGN KEY (subscription_id) REFERENCES vendor_subscriptions(id) ON DELETE SET NULL','SELECT 1');
PREPARE event_subscription_fk_stmt FROM @event_subscription_fk_sql; EXECUTE event_subscription_fk_stmt; DEALLOCATE PREPARE event_subscription_fk_stmt;
