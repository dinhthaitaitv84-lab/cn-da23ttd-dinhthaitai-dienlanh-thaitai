SET @requests_customer_fk = (
    SELECT CONSTRAINT_NAME
    FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'requests'
      AND COLUMN_NAME = 'customer_id'
      AND REFERENCED_TABLE_NAME = 'users'
    LIMIT 1
);
SET @phone_orders_sql = IF(
    @requests_customer_fk IS NULL,
    'SELECT 1',
    CONCAT('ALTER TABLE requests DROP FOREIGN KEY `', REPLACE(@requests_customer_fk, '`', '``'), '`')
);
PREPARE phone_orders_stmt FROM @phone_orders_sql;
EXECUTE phone_orders_stmt;
DEALLOCATE PREPARE phone_orders_stmt;

ALTER TABLE requests MODIFY customer_id INT UNSIGNED NULL;

SET @phone_orders_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'requests'
          AND COLUMN_NAME = 'customer_id'
          AND REFERENCED_TABLE_NAME = 'users'
    ),
    'SELECT 1',
    'ALTER TABLE requests ADD CONSTRAINT fk_requests_customer FOREIGN KEY (customer_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE RESTRICT'
);
PREPARE phone_orders_stmt FROM @phone_orders_sql;
EXECUTE phone_orders_stmt;
DEALLOCATE PREPARE phone_orders_stmt;

SELECT GROUP_CONCAT(
    expected_columns.column_definition
    ORDER BY expected_columns.column_name
    SEPARATOR ', '
)
INTO @phone_orders_columns
FROM (
    SELECT 'guest_name' AS column_name, 'ADD COLUMN guest_name VARCHAR(150) NULL' AS column_definition
    UNION ALL SELECT 'guest_phone', 'ADD COLUMN guest_phone VARCHAR(30) NULL'
    UNION ALL SELECT 'source', "ADD COLUMN source ENUM('web', 'phone') NOT NULL DEFAULT 'web'"
    UNION ALL SELECT 'created_by', 'ADD COLUMN created_by INT UNSIGNED NULL'
    UNION ALL SELECT 'quoted_amount', 'ADD COLUMN quoted_amount DECIMAL(12, 0) NULL'
    UNION ALL SELECT 'tracking_token_hash', 'ADD COLUMN tracking_token_hash CHAR(64) NULL'
    UNION ALL SELECT 'token_expires_at', 'ADD COLUMN token_expires_at DATETIME NULL'
    UNION ALL SELECT 'confirm_expires_at', 'ADD COLUMN confirm_expires_at DATETIME NULL'
    UNION ALL SELECT 'customer_confirmed_at', 'ADD COLUMN customer_confirmed_at DATETIME NULL'
    UNION ALL SELECT 'confirmed_via', "ADD COLUMN confirmed_via ENUM('link', 'staff') NULL"
    UNION ALL SELECT 'tech_accepted_at', 'ADD COLUMN tech_accepted_at DATETIME NULL'
    UNION ALL SELECT 'location_url', 'ADD COLUMN location_url VARCHAR(500) NULL'
    UNION ALL SELECT 'location_updated_at', 'ADD COLUMN location_updated_at DATETIME NULL'
) AS expected_columns
LEFT JOIN information_schema.COLUMNS existing_column
    ON existing_column.TABLE_SCHEMA = DATABASE()
   AND existing_column.TABLE_NAME = 'requests'
   AND existing_column.COLUMN_NAME = expected_columns.column_name
WHERE existing_column.COLUMN_NAME IS NULL;

SET @phone_orders_sql = IF(
    @phone_orders_columns IS NULL OR @phone_orders_columns = '',
    'SELECT 1',
    CONCAT('ALTER TABLE requests ', @phone_orders_columns)
);
PREPARE phone_orders_stmt FROM @phone_orders_sql;
EXECUTE phone_orders_stmt;
DEALLOCATE PREPARE phone_orders_stmt;

ALTER TABLE requests
    MODIFY status ENUM('pending', 'awaiting_customer', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL DEFAULT 'pending';

ALTER TABLE requests MODIFY paid_amount DECIMAL(14, 2) NULL DEFAULT NULL;

ALTER TABLE request_logs
    MODIFY status ENUM('pending', 'awaiting_customer', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL;

ALTER TABLE reviews MODIFY customer_id INT UNSIGNED NULL;

SET @phone_orders_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'requests'
          AND INDEX_NAME = 'uq_requests_tracking_token_hash'
    ),
    'SELECT 1',
    'ALTER TABLE requests ADD UNIQUE KEY uq_requests_tracking_token_hash (tracking_token_hash)'
);
PREPARE phone_orders_stmt FROM @phone_orders_sql;
EXECUTE phone_orders_stmt;
DEALLOCATE PREPARE phone_orders_stmt;

SET @phone_orders_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'requests'
          AND COLUMN_NAME = 'created_by'
          AND REFERENCED_TABLE_NAME = 'users'
    ),
    'SELECT 1',
    'ALTER TABLE requests ADD CONSTRAINT fk_requests_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON UPDATE CASCADE ON DELETE SET NULL'
);
PREPARE phone_orders_stmt FROM @phone_orders_sql;
EXECUTE phone_orders_stmt;
DEALLOCATE PREPARE phone_orders_stmt;
