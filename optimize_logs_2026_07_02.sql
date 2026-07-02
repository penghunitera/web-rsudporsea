SET @index_exists := (
  SELECT COUNT(1)
  FROM INFORMATION_SCHEMA.STATISTICS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = '_logs'
    AND INDEX_NAME = 'idx_logs_timestamp'
);

SET @sql := IF(
  @index_exists = 0,
  'ALTER TABLE `_logs` ADD INDEX `idx_logs_timestamp` (`Timestamp`)',
  'SELECT ''idx_logs_timestamp already exists'' AS info'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Optional after a production backup if the table is very large:
-- DELETE FROM `_logs` WHERE `Timestamp` < DATE_SUB(NOW(), INTERVAL 180 DAY);
-- OPTIMIZE TABLE `_logs`;
