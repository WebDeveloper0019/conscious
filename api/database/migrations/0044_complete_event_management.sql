ALTER TABLE `events`
  ADD COLUMN `is_featured` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
  ADD COLUMN `participation_enabled` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_featured`,
  ADD COLUMN `vendor_application_closes_at` DATETIME NULL AFTER `booking_closes_at`,
  ADD COLUMN `contact_email` VARCHAR(190) NULL AFTER `online_url_encrypted`,
  ADD COLUMN `contact_mobile` VARCHAR(10) NULL AFTER `contact_email`,
  ADD COLUMN `cancellation_policy` VARCHAR(2000) NULL AFTER `description`,
  ADD INDEX `idx_event_admin_queue` (`status`,`is_featured`,`starts_at`);

CREATE TABLE `event_sessions` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `event_id` CHAR(36) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` VARCHAR(1000) NULL,
  `speaker_name` VARCHAR(140) NULL,
  `venue_label` VARCHAR(140) NULL,
  `starts_at` DATETIME NOT NULL,
  `ends_at` DATETIME NOT NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  INDEX `idx_event_session_schedule` (`event_id`,`starts_at`,`sort_order`),
  CONSTRAINT `fk_event_session_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `event_vendor_applications`
  ADD COLUMN `admin_notes` VARCHAR(1500) NULL AFTER `stall_requirements`,
  ADD COLUMN `reviewed_by` CHAR(36) NULL AFTER `payment_status`,
  ADD COLUMN `reviewed_at` DATETIME NULL AFTER `reviewed_by`,
  ADD INDEX `idx_event_application_queue` (`status`,`submitted_at`),
  ADD CONSTRAINT `fk_event_application_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL;

ALTER TABLE `event_bookings`
  ADD COLUMN `checked_in_at` DATETIME NULL AFTER `confirmed_at`,
  ADD COLUMN `checked_in_by` CHAR(36) NULL AFTER `checked_in_at`,
  ADD INDEX `idx_event_booking_queue` (`event_id`,`status`,`created_at`),
  ADD CONSTRAINT `fk_event_booking_checkin_admin` FOREIGN KEY (`checked_in_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL;
