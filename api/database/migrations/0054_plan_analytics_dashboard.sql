ALTER TABLE `vendor_subscription_plans`
  ADD COLUMN `analytics_level` VARCHAR(16) NOT NULL DEFAULT 'basic' AFTER `priority_payout`,
  ADD COLUMN `analytics_history_months` SMALLINT UNSIGNED NULL DEFAULT 1 AFTER `analytics_level`,
  ADD COLUMN `analytics_custom_reports` TINYINT(1) NOT NULL DEFAULT 0 AFTER `analytics_history_months`;

UPDATE `vendor_subscription_plans` SET `analytics_level`='basic', `analytics_history_months`=1, `analytics_custom_reports`=0 WHERE `code`='aarambh';
UPDATE `vendor_subscription_plans` SET `analytics_level`='standard', `analytics_history_months`=6, `analytics_custom_reports`=0 WHERE `code`='udaan';
UPDATE `vendor_subscription_plans` SET `analytics_level`='advanced', `analytics_history_months`=12, `analytics_custom_reports`=0 WHERE `code`='vistaar';
UPDATE `vendor_subscription_plans` SET `analytics_level`='bi', `analytics_history_months`=NULL, `analytics_custom_reports`=1 WHERE `code`='shikhar';

UPDATE `vendor_plan_feature_values` v
JOIN `vendor_plan_features` f ON f.id=v.feature_id AND f.code='analytics_dashboard'
JOIN `vendor_subscription_plans` p ON p.id=v.plan_id
SET v.value_json=JSON_QUOTE(CASE p.analytics_level
  WHEN 'basic' THEN 'Basic'
  WHEN 'standard' THEN 'Standard'
  WHEN 'advanced' THEN 'Advanced sales + customer insights/month'
  ELSE IF(p.analytics_custom_reports=1,'Full BI suite + custom reports','Full BI suite') END),
  v.updated_at=UTC_TIMESTAMP();
