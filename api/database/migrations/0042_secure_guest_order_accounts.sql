-- Guest checkout remains anonymous until an order is successfully confirmed.

ALTER TABLE users
  MODIFY password_hash VARCHAR(255) NULL;

ALTER TABLE checkout_quotes
  DROP FOREIGN KEY fk_checkout_quote_user,
  DROP FOREIGN KEY fk_checkout_quote_address;

ALTER TABLE checkout_quotes
  MODIFY user_id CHAR(36) NULL,
  MODIFY address_id CHAR(36) NULL,
  ADD COLUMN guest_token_hash CHAR(64) NULL AFTER address_id,
  ADD COLUMN guest_email VARCHAR(190) NULL AFTER guest_token_hash,
  ADD COLUMN guest_mobile VARCHAR(10) NULL AFTER guest_email,
  ADD COLUMN guest_name VARCHAR(150) NULL AFTER guest_mobile,
  ADD COLUMN guest_address_json JSON NULL AFTER guest_name,
  ADD INDEX idx_checkout_guest (guest_token_hash,status,expires_at),
  ADD CONSTRAINT fk_checkout_quote_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  ADD CONSTRAINT fk_checkout_quote_address FOREIGN KEY (address_id) REFERENCES user_addresses(id) ON DELETE RESTRICT;

ALTER TABLE orders
  DROP FOREIGN KEY fk_orders_user;

ALTER TABLE orders
  MODIFY user_id CHAR(36) NULL,
  ADD COLUMN guest_token_hash CHAR(64) NULL AFTER user_id,
  ADD COLUMN guest_email VARCHAR(190) NULL AFTER guest_token_hash,
  ADD COLUMN guest_mobile VARCHAR(10) NULL AFTER guest_email,
  ADD COLUMN account_resolution VARCHAR(24) NOT NULL DEFAULT 'linked' AFTER guest_mobile,
  ADD INDEX idx_orders_guest_owner (guest_token_hash,account_resolution),
  ADD INDEX idx_orders_guest_email (guest_email,account_resolution),
  ADD CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

CREATE TABLE account_tokens (
  id CHAR(36) NOT NULL PRIMARY KEY,
  user_id CHAR(36) NULL,
  order_id BIGINT UNSIGNED NULL,
  purpose VARCHAR(32) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uniq_account_token_hash (token_hash),
  INDEX idx_account_token_owner (user_id,purpose,used_at,expires_at),
  INDEX idx_account_token_order (order_id,purpose,used_at),
  CONSTRAINT fk_account_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_account_token_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
