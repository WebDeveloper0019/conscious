-- Fresh installs already receive the corrected keys from migration 0004. The
-- conditional statements below upgrade older MariaDB installations safely and
-- make this migration idempotent.
SET @has_active_user := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'carts' AND COLUMN_NAME = 'active_user_id'
);
SET @has_user_status_index := (
  SELECT COUNT(*) FROM information_schema.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'carts' AND INDEX_NAME = 'idx_cart_user_status'
);
SET @sql := IF(
  @has_user_status_index = 0,
  'ALTER TABLE carts ADD KEY idx_cart_user_status (user_id, status)',
  'SELECT 1'
);
PREPARE statement FROM @sql; EXECUTE statement; DEALLOCATE PREPARE statement;

SET @sql := IF(
  @has_active_user = 0,
  'ALTER TABLE carts DROP INDEX uniq_active_user_cart, ADD COLUMN active_user_id CHAR(36) GENERATED ALWAYS AS (CASE WHEN status = ''active'' THEN RTRIM(user_id) ELSE NULL END) STORED, ADD UNIQUE KEY uniq_active_user_cart (active_user_id)',
  'SELECT 1'
);
PREPARE statement FROM @sql; EXECUTE statement; DEALLOCATE PREPARE statement;
