SET SESSION group_concat_max_len = 4096;

SELECT GROUP_CONCAT(
    expected_columns.column_definition
    ORDER BY expected_columns.column_name
    SEPARATOR ', '
)
INTO @phone_travel_columns
FROM (
    SELECT 'travel_fee_status' AS column_name,
           'ADD COLUMN travel_fee_status VARCHAR(32) NOT NULL DEFAULT ''not_started''' AS column_definition
    UNION ALL SELECT 'travel_distance_km', 'ADD COLUMN travel_distance_km DECIMAL(10, 3) NOT NULL DEFAULT 0'
    UNION ALL SELECT 'travel_fee_amount', 'ADD COLUMN travel_fee_amount DECIMAL(12, 0) NOT NULL DEFAULT 0'
    UNION ALL SELECT 'customer_location_lat', 'ADD COLUMN customer_location_lat DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'customer_location_lng', 'ADD COLUMN customer_location_lng DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'customer_location_accuracy', 'ADD COLUMN customer_location_accuracy DECIMAL(8, 2) NULL'
    UNION ALL SELECT 'customer_location_shared_at', 'ADD COLUMN customer_location_shared_at DATETIME NULL'
    UNION ALL SELECT 'technician_location_shared_at', 'ADD COLUMN technician_location_shared_at DATETIME NULL'
    UNION ALL SELECT 'travel_start_lat', 'ADD COLUMN travel_start_lat DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'travel_start_lng', 'ADD COLUMN travel_start_lng DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'travel_last_lat', 'ADD COLUMN travel_last_lat DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'travel_last_lng', 'ADD COLUMN travel_last_lng DECIMAL(10, 7) NULL'
    UNION ALL SELECT 'travel_last_point_at', 'ADD COLUMN travel_last_point_at DATETIME NULL'
    UNION ALL SELECT 'travel_started_at', 'ADD COLUMN travel_started_at DATETIME NULL'
    UNION ALL SELECT 'travel_arrived_at', 'ADD COLUMN travel_arrived_at DATETIME NULL'
    UNION ALL SELECT 'travel_confirm_expires_at', 'ADD COLUMN travel_confirm_expires_at DATETIME NULL'
) AS expected_columns
LEFT JOIN information_schema.COLUMNS existing_column
    ON existing_column.TABLE_SCHEMA = DATABASE()
   AND existing_column.TABLE_NAME = 'requests'
   AND existing_column.COLUMN_NAME = expected_columns.column_name
WHERE existing_column.COLUMN_NAME IS NULL;

SET @phone_travel_sql = IF(
    @phone_travel_columns IS NULL OR @phone_travel_columns = '',
    'SET @phone_travel_noop = 1',
    CONCAT('ALTER TABLE requests ', @phone_travel_columns)
);
PREPARE phone_travel_stmt FROM @phone_travel_sql;
EXECUTE phone_travel_stmt;
DEALLOCATE PREPARE phone_travel_stmt;

SET @phone_travel_sql = IF(
    EXISTS (
        SELECT 1
        FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'requests'
          AND INDEX_NAME = 'idx_requests_phone_guest_status'
    ),
    'SET @phone_travel_noop = 1',
    'ALTER TABLE requests ADD KEY idx_requests_phone_guest_status (source, guest_phone, status)'
);
PREPARE phone_travel_stmt FROM @phone_travel_sql;
EXECUTE phone_travel_stmt;
DEALLOCATE PREPARE phone_travel_stmt;
