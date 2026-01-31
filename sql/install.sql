-- FameBase Knowledge Graph Schema
-- ----------------------------------------------------------

-- 1. Core Entity Table
CREATE TABLE IF NOT EXISTS `items` (
  `item_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `qid` VARCHAR(100) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `status` ENUM('draft', 'published', 'rejected') NOT NULL DEFAULT 'draft',
  `description` TEXT DEFAULT NULL,
  `primary_media_id` INT UNSIGNED DEFAULT NULL,
  `submitted_by_user_id` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `statement_count` INT UNSIGNED DEFAULT 0,
  `alias_count` INT UNSIGNED DEFAULT 0,
  `sitelink_count` INT UNSIGNED DEFAULT 0,
  INDEX `idx_item_name` (`name`),
  FULLTEXT `idx_search_main` (`name`, `description`, `qid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Properties (P-Nodes)
CREATE TABLE IF NOT EXISTS `properties` (
  `property_id` INT(11) NOT NULL AUTO_INCREMENT,
  `pid` VARCHAR(20) NOT NULL UNIQUE,
  `name` VARCHAR(255) NOT NULL,
  `type` ENUM('string', 'int', 'date', 'item', 'url', 'media') NOT NULL,
  `description` TEXT NULL,
  `schema_map` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`property_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Main Statements (The Triples)
CREATE TABLE IF NOT EXISTS `statements` (
  `statement_id` INT(11) NOT NULL AUTO_INCREMENT,
  `subject_item_id` INT(11) NOT NULL,
  `property_id` INT(11) NOT NULL,
  `value_type` ENUM('string', 'int', 'date', 'item', 'url', 'media') NOT NULL,
  `value_string` VARCHAR(255) DEFAULT NULL,
  `value_int` INT(11) DEFAULT NULL,
  `value_date` DATE DEFAULT NULL,
  `value_item_id` INT(11) DEFAULT NULL,
  `rank` ENUM('preferred', 'normal', 'deprecated') NOT NULL DEFAULT 'normal',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`statement_id`),
  KEY `idx_subject_property` (`subject_item_id`, `property_id`),
  KEY `value_item_id` (`value_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Qualifiers (Secondary Data)
CREATE TABLE IF NOT EXISTS `qualifiers` (
  `qualifier_id` INT(11) NOT NULL AUTO_INCREMENT,
  `statement_id` INT(11) NOT NULL,
  `property_id` INT(11) NOT NULL,
  `value_type` ENUM('string', 'int', 'date', 'item', 'url', 'media') NOT NULL,
  `value_string` VARCHAR(255) DEFAULT NULL,
  `value_int` INT(11) DEFAULT NULL,
  `value_date` DATE DEFAULT NULL,
  `value_item_id` INT(11) DEFAULT NULL,
  PRIMARY KEY (`qualifier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Aliases
CREATE TABLE IF NOT EXISTS `property_aliases` (
  `alias_id` INT(11) NOT NULL AUTO_INCREMENT,
  `property_id` INT(11) NOT NULL,
  `alias_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`alias_id`),
  UNIQUE KEY `alias_name` (`alias_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `item_aliases` (
  `alias_id` INT(11) NOT NULL AUTO_INCREMENT,
  `item_id` INT(11) NOT NULL,
  `alias_name` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`alias_id`),
  UNIQUE KEY `uq_item_alias` (`item_id`, `alias_name`),
  FULLTEXT `idx_alias` (`alias_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. External Platform Mapping
CREATE TABLE IF NOT EXISTS `external_platforms` (
  `platform_id` INT(11) NOT NULL AUTO_INCREMENT,
  `property_id` INT(11) NOT NULL UNIQUE,
  `platform_name` VARCHAR(50) NOT NULL,
  `base_url_format` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`platform_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Audit & Revisions
CREATE TABLE IF NOT EXISTS `revisions` (
  `revision_id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `entity_type` ENUM('item','property') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `diff` JSON NOT NULL,
  `summary` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. References (Sources)
CREATE TABLE IF NOT EXISTS `references` (
  `reference_id` INT(11) NOT NULL AUTO_INCREMENT,
  `statement_id` INT(11) NOT NULL,
  `hash` VARCHAR(32) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reference_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `reference_values` (
  `ref_val_id` INT(11) NOT NULL AUTO_INCREMENT,
  `reference_id` INT(11) NOT NULL,
  `property_id` INT(11) NOT NULL,
  `value_type` ENUM('string', 'int', 'date', 'item', 'url') NOT NULL,
  `value_string` TEXT,
  `value_item_id` INT(11),
  PRIMARY KEY (`ref_val_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;