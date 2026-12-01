CREATE TABLE `event_types` (
  `id` CHAR(36) NOT NULL PRIMARY KEY,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(90) NOT NULL,
  `description` VARCHAR(240) NULL,
  `icon_class` VARCHAR(80) NULL,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  `show_in_primary_filters` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NULL,
  UNIQUE KEY `uniq_event_type_name` (`name`),
  UNIQUE KEY `uniq_event_type_slug` (`slug`),
  INDEX `idx_event_type_display` (`is_active`,`show_in_primary_filters`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `event_types`
(`id`,`name`,`slug`,`description`,`icon_class`,`sort_order`,`show_in_primary_filters`,`is_active`,`created_at`) VALUES
('10000000-0000-4000-8000-000000000001','Market','market','Curated markets, bazaars and pop-up shopping experiences.','fa-store',10,1,1,UTC_TIMESTAMP()),
('10000000-0000-4000-8000-000000000002','Festival','festival','Multi-format cultural and conscious-living festivals.','fa-masks-theater',20,1,1,UTC_TIMESTAMP()),
('10000000-0000-4000-8000-000000000003','Workshop','workshop','Hands-on learning sessions and demonstrations.','fa-hands',30,1,1,UTC_TIMESTAMP()),
('10000000-0000-4000-8000-000000000004','Exhibition & Showcase','showcase','Exhibitions, showcases and curated displays.','fa-images',40,1,1,UTC_TIMESTAMP()),
('10000000-0000-4000-8000-000000000005','Conference & Summit','summit','Talks, conferences and professional summits.','fa-people-group',50,0,1,UTC_TIMESTAMP()),
('10000000-0000-4000-8000-000000000006','Community Event','community','Community gatherings, meetups and local initiatives.','fa-seedling',60,0,1,UTC_TIMESTAMP());

INSERT INTO `event_types`
(`id`,`name`,`slug`,`description`,`sort_order`,`show_in_primary_filters`,`is_active`,`created_at`)
SELECT UUID(), source.event_type,
       CONCAT('legacy-', LEFT(SHA2(LOWER(TRIM(source.event_type)), 256), 12)),
       'Imported from an existing event.', 900, 0, 1, UTC_TIMESTAMP()
FROM (SELECT DISTINCT TRIM(`event_type`) AS `event_type` FROM `events` WHERE TRIM(`event_type`) <> '') source
LEFT JOIN `event_types` known
  ON LOWER(known.`name`) = LOWER(source.`event_type`)
  OR known.`slug` = LOWER(REPLACE(source.`event_type`, ' ', '-'))
WHERE known.`id` IS NULL;

ALTER TABLE `events`
  ADD COLUMN `event_type_id` CHAR(36) NULL AFTER `event_type`,
  ADD INDEX `idx_event_type_id` (`event_type_id`);

UPDATE `events` e
JOIN `event_types` t
  ON LOWER(t.`name`) = LOWER(TRIM(e.`event_type`))
  OR t.`slug` = LOWER(REPLACE(TRIM(e.`event_type`), ' ', '-'))
  OR t.`slug` = CONCAT('legacy-', LEFT(SHA2(LOWER(TRIM(e.`event_type`)), 256), 12))
SET e.`event_type_id` = t.`id`;

ALTER TABLE `events`
  ADD CONSTRAINT `fk_event_type`
  FOREIGN KEY (`event_type_id`) REFERENCES `event_types`(`id`) ON DELETE RESTRICT;
