-- FameBase - Integrity & Relationship Updates
-- ----------------------------------------------------------

-- 1. Items -> Users (Ownership)
ALTER TABLE `items`
ADD CONSTRAINT `fk_items_submitted_by` 
    FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- 2. Items -> Commons (Media)
-- Note: This assumes your fd_commons_files table exists
ALTER TABLE `items`
ADD CONSTRAINT `fk_item_primary_media` 
    FOREIGN KEY (`primary_media_id`) REFERENCES `fd_commons_files` (`file_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

-- 3. Statements Integrity
ALTER TABLE `statements`
ADD CONSTRAINT `fk_stmt_subject` FOREIGN KEY (`subject_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE,
ADD CONSTRAINT `fk_stmt_prop` FOREIGN KEY (`property_id`) REFERENCES `properties` (`property_id`) ON DELETE CASCADE,
ADD CONSTRAINT `fk_stmt_value_item` FOREIGN KEY (`value_item_id`) REFERENCES `items` (`item_id`) ON DELETE CASCADE;

-- 4. Data Consistency Check (Ensures only the correct column has data based on value_type)
ALTER TABLE `statements`
ADD CONSTRAINT `chk_stmt_consistency` CHECK (
    (value_type = 'string' AND value_string IS NOT NULL AND value_int IS NULL AND value_date IS NULL AND value_item_id IS NULL) OR
    (value_type = 'int' AND value_int IS NOT NULL AND value_string IS NULL AND value_date IS NULL AND value_item_id IS NULL) OR
    (value_type = 'date' AND value_date IS NOT NULL AND value_string IS NULL AND value_int IS NULL AND value_item_id IS NULL) OR
    (value_type = 'item' AND value_item_id IS NOT NULL AND value_string IS NULL AND value_int IS NULL AND value_date IS NULL) OR
    (value_type = 'url' AND value_string IS NOT NULL AND value_int IS NULL AND value_date IS NULL AND value_item_id IS NULL) OR
    (value_type = 'media' AND value_string IS NOT NULL AND value_int IS NULL AND value_date IS NULL AND value_item_id IS NULL)
);

-- 5. Revisions -> Users
ALTER TABLE `revisions`
ADD CONSTRAINT `fk_revisions_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

-- 6. Add missing columns to reference_values for consistency with qualifiers
ALTER TABLE `reference_values`
ADD COLUMN `value_int` INT(11) DEFAULT NULL AFTER `value_string`,
ADD COLUMN `value_date` DATE DEFAULT NULL AFTER `value_int`;

-- 7. Add created_at column to qualifiers if not exists
ALTER TABLE `qualifiers`
ADD COLUMN `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `value_item_id`;