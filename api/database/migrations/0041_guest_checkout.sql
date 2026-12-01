ALTER TABLE carts
  DROP FOREIGN KEY fk_cart_user;

ALTER TABLE carts
  MODIFY user_id CHAR(36) NULL,
  ADD COLUMN guest_token_hash CHAR(64) NULL AFTER user_id,
  ADD COLUMN active_guest_token CHAR(64)
    GENERATED ALWAYS AS (CASE WHEN status = 'active' THEN RTRIM(guest_token_hash) ELSE NULL END) STORED,
  ADD UNIQUE KEY uniq_active_guest_cart (active_guest_token),
  ADD KEY idx_cart_guest_status (guest_token_hash, status);

ALTER TABLE carts
  ADD CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
