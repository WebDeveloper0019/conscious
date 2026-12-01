ALTER TABLE event_vendor_applications
  ADD COLUMN IF NOT EXISTS payment_reference VARCHAR(190) NULL AFTER payment_status,
  ADD COLUMN IF NOT EXISTS paid_at DATETIME NULL AFTER payment_reference;
