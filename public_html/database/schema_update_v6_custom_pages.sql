-- ---------------------------------------------------------------------------
-- v6: admin-built pages
--
-- Lets the admin create new pages without a developer: choose where the page
-- sits in the menu, then add titled content blocks, people, reading links,
-- PDFs and videos.
--
-- Three tables rather than one per content kind. Sections hold the prose;
-- items hold everything that is a link, a file or a person, distinguished by
-- item_type. That keeps one editing pattern instead of five, and means a new
-- kind of item later needs no migration.
--
-- item_type is VARCHAR with the allowed values enforced in PHP, not an ENUM.
-- An ENUM silently stores '' for a value outside its list when the server is
-- not in strict mode, which has already cost this project a debugging session.
--
-- Deleting a page removes its sections and items through ON DELETE CASCADE,
-- so an abandoned page cannot leave orphan rows behind.
--
-- Safe to run more than once: CREATE TABLE IF NOT EXISTS throughout, indexes
-- declared inside the table (there is no portable CREATE INDEX IF NOT EXISTS).
--
-- Apply in phpMyAdmin: select the database, open the SQL tab, paste, run.
-- ---------------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS `custom_pages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(80) NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `subtitle` VARCHAR(300) DEFAULT NULL,
  -- Which top-level menu entry this page appears under. Matches a key from
  -- navigationItems() in functions.php; '' means a top-level entry of its own.
  `parent_key` VARCHAR(50) NOT NULL DEFAULT '',
  `meta_description` VARCHAR(300) DEFAULT NULL,
  `intro` LONGTEXT DEFAULT NULL,
  `display_order` INT DEFAULT 0,
  `is_visible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_custom_page_slug` (`slug`),
  KEY `idx_cp_parent_order` (`parent_key`, `is_visible`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `custom_page_sections` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `page_id` INT UNSIGNED NOT NULL,
  `heading` VARCHAR(200) DEFAULT NULL,
  `body` LONGTEXT DEFAULT NULL,
  `display_order` INT DEFAULT 0,
  `is_visible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_cps_page_order` (`page_id`, `is_visible`, `display_order`),
  CONSTRAINT `fk_cps_page` FOREIGN KEY (`page_id`)
    REFERENCES `custom_pages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `custom_page_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `page_id` INT UNSIGNED NOT NULL,
  -- NULL means the item belongs to the page itself (people, further reading).
  -- A value attaches it to one content block (its links, PDFs and videos).
  `section_id` INT UNSIGNED DEFAULT NULL,
  -- person | reading | link | pdf | video. Validated in PHP.
  `item_type` VARCHAR(20) NOT NULL,
  `title` VARCHAR(300) NOT NULL,
  `subtitle` VARCHAR(300) DEFAULT NULL,
  `url` VARCHAR(500) DEFAULT NULL,
  `file_path` VARCHAR(500) DEFAULT NULL,
  `display_order` INT DEFAULT 0,
  `is_visible` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_cpi_page_type` (`page_id`, `item_type`, `is_visible`, `display_order`),
  KEY `idx_cpi_section` (`section_id`, `is_visible`, `display_order`),
  CONSTRAINT `fk_cpi_page` FOREIGN KEY (`page_id`)
    REFERENCES `custom_pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cpi_section` FOREIGN KEY (`section_id`)
    REFERENCES `custom_page_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Verification: expect all three tables listed.
-- ---------------------------------------------------------------------------
SELECT TABLE_NAME, TABLE_ROWS
  FROM information_schema.TABLES
 WHERE TABLE_SCHEMA = DATABASE()
   AND TABLE_NAME IN ('custom_pages', 'custom_page_sections', 'custom_page_items')
 ORDER BY TABLE_NAME;
