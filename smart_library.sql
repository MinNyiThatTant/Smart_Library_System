-- ============================================================
-- Ensure `borrow_number` column exists in `borrowings`
-- (Safe: only adds if missing)
-- ============================================================
SET @col_exists := (
  SELECT COUNT(*)
  FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = 'smart_library'
    AND TABLE_NAME = 'borrowings'
    AND COLUMN_NAME = 'borrow_number'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `borrowings` ADD COLUMN `borrow_number` varchar(20) DEFAULT NULL AFTER `updated_at`',
  'SELECT "borrow_number column already exists" AS info'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
