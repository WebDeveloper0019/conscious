ALTER TABLE `events`
  ADD COLUMN `cancelled_at` DATETIME NULL AFTER `published_at`,
  ADD COLUMN `cancelled_by` CHAR(36) NULL AFTER `cancelled_at`,
  ADD COLUMN `cancellation_reason` VARCHAR(1000) NULL AFTER `cancelled_by`,
  ADD CONSTRAINT `fk_event_cancelled_by_admin` FOREIGN KEY (`cancelled_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL;

CREATE TABLE `event_booking_refunds` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `event_id` CHAR(36) NOT NULL,
  `booking_id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'INR',
  `provider` VARCHAR(24) NOT NULL DEFAULT 'razorpay',
  `provider_payment_id` VARCHAR(180) NULL,
  `provider_refund_id` VARCHAR(180) NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'recommended',
  `reason` VARCHAR(1000) NOT NULL,
  `recommended_by` CHAR(36) NOT NULL,
  `recommended_at` DATETIME NOT NULL,
  `approved_by` CHAR(36) NULL,
  `approved_at` DATETIME NULL,
  `rejected_by` CHAR(36) NULL,
  `rejected_at` DATETIME NULL,
  `processed_at` DATETIME NULL,
  `failure_message` VARCHAR(1000) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_event_booking_refund` (`booking_id`),
  INDEX `idx_event_refund_admin` (`event_id`,`status`,`created_at`),
  INDEX `idx_event_refund_customer` (`user_id`,`created_at`),
  CONSTRAINT `fk_event_refund_event` FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_event_refund_booking` FOREIGN KEY (`booking_id`) REFERENCES `event_bookings`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_event_refund_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_event_refund_recommended_admin` FOREIGN KEY (`recommended_by`) REFERENCES `admin_users`(`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_event_refund_approved_admin` FOREIGN KEY (`approved_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_event_refund_rejected_admin` FOREIGN KEY (`rejected_by`) REFERENCES `admin_users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `event_refund_jobs` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `refund_id` CHAR(36) NOT NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'queued',
  `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `available_at` DATETIME NOT NULL,
  `locked_at` DATETIME NULL,
  `last_error` VARCHAR(1000) NULL,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_event_refund_job` (`refund_id`),
  INDEX `idx_event_refund_job_queue` (`status`,`available_at`),
  CONSTRAINT `fk_event_refund_job_refund` FOREIGN KEY (`refund_id`) REFERENCES `event_booking_refunds`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
