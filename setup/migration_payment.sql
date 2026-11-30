SET NAMES utf8mb4;

SET @payment_status_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'requests' AND COLUMN_NAME = 'payment_status'
);
SET @payment_status_sql = IF(
    @payment_status_exists = 0,
    'ALTER TABLE requests ADD COLUMN payment_status ENUM(''unpaid'', ''paid'') NOT NULL DEFAULT ''unpaid'' AFTER technician_id',
    'SELECT 1'
);
PREPARE payment_status_statement FROM @payment_status_sql;
EXECUTE payment_status_statement;
DEALLOCATE PREPARE payment_status_statement;

SET @payment_method_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'requests' AND COLUMN_NAME = 'payment_method'
);
SET @payment_method_sql = IF(
    @payment_method_exists = 0,
    'ALTER TABLE requests ADD COLUMN payment_method ENUM(''cash'', ''transfer'') DEFAULT NULL AFTER payment_status',
    'SELECT 1'
);
PREPARE payment_method_statement FROM @payment_method_sql;
EXECUTE payment_method_statement;
DEALLOCATE PREPARE payment_method_statement;

SET @paid_amount_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'requests' AND COLUMN_NAME = 'paid_amount'
);
SET @paid_amount_sql = IF(
    @paid_amount_exists = 0,
    'ALTER TABLE requests ADD COLUMN paid_amount DECIMAL(12, 2) DEFAULT NULL AFTER payment_method',
    'SELECT 1'
);
PREPARE paid_amount_statement FROM @paid_amount_sql;
EXECUTE paid_amount_statement;
DEALLOCATE PREPARE paid_amount_statement;

SET @paid_at_exists = (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'requests' AND COLUMN_NAME = 'paid_at'
);
SET @paid_at_sql = IF(
    @paid_at_exists = 0,
    'ALTER TABLE requests ADD COLUMN paid_at DATETIME DEFAULT NULL AFTER paid_amount',
    'SELECT 1'
);
PREPARE paid_at_statement FROM @paid_at_sql;
EXECUTE paid_at_statement;
DEALLOCATE PREPARE paid_at_statement;
