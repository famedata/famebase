-- ---
-- 1. STRICT VALUES: Enforce specific item selection
-- Use Case: Property "Gender" (P12) only allows "Male" (Q6581097) or "Female" (Q6581072)
-- ---
CREATE TABLE IF NOT EXISTS `property_allowed_values` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT(11) NOT NULL,
  `allowed_item_id` INT(11) NOT NULL,
  UNIQUE KEY `uq_prop_item` (`property_id`, `allowed_item_id`),
  CONSTRAINT `fk_pav_property` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pav_item` FOREIGN KEY (`allowed_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---
-- 2. CLASS CONSTRAINTS: Enforce "Instance Of" rules
-- Use Case: Property "Nationality" (P6) must be an instance of "Country" (Q6256)
-- ---
CREATE TABLE IF NOT EXISTS `property_allowed_classes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `property_id` INT(11) NOT NULL,
  `allowed_class_id` INT(11) NOT NULL COMMENT 'The QID item defining the class (e.g. Q6256)',
  UNIQUE KEY `uq_prop_class` (`property_id`, `allowed_class_id`),
  CONSTRAINT `fk_pac_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pac_item` FOREIGN KEY (`allowed_class_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---
-- 3. SUGGESTIONS: Intelligent UI hinting
-- Use Case: If an item is a "Human" (Q5), automatically suggest adding P12 (Gender) and P19 (Birthplace)
-- ---
CREATE TABLE IF NOT EXISTS `class_suggested_properties` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `class_item_id` INT(11) NOT NULL COMMENT 'The class definition (e.g. Human Q5)',
  `suggested_property_id` INT(11) NOT NULL,
  UNIQUE KEY `uq_class_prop` (`class_item_id`, `suggested_property_id`),
  CONSTRAINT `fk_csp_item` FOREIGN KEY (`class_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_csp_property` FOREIGN KEY (`suggested_property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;