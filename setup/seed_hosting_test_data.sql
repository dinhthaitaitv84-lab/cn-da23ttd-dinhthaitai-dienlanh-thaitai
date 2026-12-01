-- Import into the selected database after the schema file.
-- Adds inactive TEST_ records only; it does not delete or update existing rows.

SET NAMES utf8mb4;

START TRANSACTION;

INSERT IGNORE INTO users (full_name, email, phone, password, role, address, status)
SELECT CONCAT('TEST_Customer_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test'),
       CONCAT('TEST_', LPAD(numbers.n, 6, '0')),
       'TEST_DISABLED_PASSWORD_HASH',
       'customer',
       CONCAT('TEST_Address_', LPAD(numbers.n, 3, '0')),
       0
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers;

INSERT IGNORE INTO users (full_name, email, phone, password, role, address, status)
SELECT CONCAT('TEST_Technician_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_technician_', LPAD(numbers.n, 3, '0'), '@dienlanh.test'),
       CONCAT('TEST_TECH_', LPAD(numbers.n, 3, '0')),
       'TEST_DISABLED_PASSWORD_HASH',
       'technician',
       CONCAT('TEST_Address_', LPAD(numbers.n, 3, '0')),
       0
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers;

INSERT IGNORE INTO technicians (user_id, specialty, experience_years, status)
SELECT users.id,
       CONCAT('TEST_Specialty_', LPAD(numbers.n, 3, '0')),
       MOD(numbers.n, 15),
       'off'
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users
    ON users.email = CONCAT('TEST_technician_', LPAD(numbers.n, 3, '0'), '@dienlanh.test');

INSERT IGNORE INTO service_categories (name, description, icon, status)
SELECT CONCAT('TEST_Category_', LPAD(numbers.n, 2, '0')),
       CONCAT('TEST_Category_Description_', LPAD(numbers.n, 2, '0')),
       'fa-wrench',
       0
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
WHERE numbers.n <= 6;

INSERT IGNORE INTO services (category_id, name, description, base_price, est_minutes, status)
SELECT categories.id,
       CONCAT('TEST_Service_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Service_Description_', LPAD(numbers.n, 3, '0')),
       100000 + numbers.n * 1000,
       60 + MOD(numbers.n, 90),
       0
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN service_categories categories
    ON categories.name = CONCAT('TEST_Category_', LPAD(MOD(numbers.n - 1, 6) + 1, 2, '0'));

INSERT IGNORE INTO parts (name, sku, unit, price, stock_qty, status)
SELECT CONCAT('TEST_Part_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_PART_', LPAD(numbers.n, 3, '0')),
       'cái',
       10000 + numbers.n * 500,
       10 + numbers.n,
       0
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers;

INSERT INTO devices (customer_id, category_id, name, brand, model, note)
SELECT customers.id,
       categories.id,
       CONCAT('TEST_Device_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Brand_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Model_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Device_Note_', LPAD(numbers.n, 3, '0'))
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
INNER JOIN service_categories categories
    ON categories.name = CONCAT('TEST_Category_', LPAD(MOD(numbers.n - 1, 6) + 1, 2, '0'))
WHERE NOT EXISTS (
    SELECT 1
    FROM devices existing_devices
    WHERE existing_devices.customer_id = customers.id
      AND existing_devices.note = CONCAT('TEST_Device_Note_', LPAD(numbers.n, 3, '0'))
);

INSERT IGNORE INTO requests (
    code, customer_id, service_id, device_id, title, description, address,
    preferred_time, priority, status, technician_id, payment_status,
    payment_method, paid_amount, paid_at
)
SELECT CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0')),
       customers.id,
       services.id,
       devices.id,
       CONCAT('TEST_Request_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Request_Description_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Address_', LPAD(numbers.n, 3, '0')),
       DATE_ADD(NOW(), INTERVAL numbers.n DAY),
       CASE MOD(numbers.n, 4)
           WHEN 0 THEN 'urgent'
           WHEN 1 THEN 'low'
           WHEN 2 THEN 'normal'
           ELSE 'high'
       END,
       CASE
           WHEN numbers.n <= 4 THEN 'pending'
           WHEN numbers.n <= 8 THEN 'received'
           WHEN numbers.n <= 12 THEN 'checking'
           WHEN numbers.n <= 16 THEN 'waiting_parts'
           WHEN numbers.n <= 20 THEN 'repairing'
           WHEN numbers.n <= 24 THEN 'quoted'
           WHEN numbers.n <= 29 THEN 'completed'
           ELSE 'cancelled'
       END,
       CASE WHEN numbers.n <= 4 THEN NULL ELSE technicians.id END,
       CASE WHEN numbers.n IN (25, 27) THEN 'paid' ELSE 'unpaid' END,
       CASE
           WHEN numbers.n = 25 THEN 'cash'
           WHEN numbers.n = 27 THEN 'transfer'
           ELSE NULL
       END,
       CASE WHEN numbers.n IN (25, 27) THEN 110000 + numbers.n * 1500 ELSE NULL END,
       CASE WHEN numbers.n IN (25, 27) THEN NOW() ELSE NULL END
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
INNER JOIN services
    ON services.name = CONCAT('TEST_Service_', LPAD(numbers.n, 3, '0'))
INNER JOIN devices
    ON devices.customer_id = customers.id
   AND devices.note = CONCAT('TEST_Device_Note_', LPAD(numbers.n, 3, '0'))
LEFT JOIN users technician_users
    ON technician_users.email = CONCAT('TEST_technician_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
LEFT JOIN technicians
    ON technicians.user_id = technician_users.id;

INSERT INTO request_logs (request_id, status, note, changed_by, created_at)
SELECT requests.id,
       requests.status,
       CONCAT('TEST_Status_Log_', LPAD(numbers.n, 3, '0')),
       CASE WHEN numbers.n <= 4 THEN customers.id ELSE technician_users.id END,
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
LEFT JOIN users technician_users
    ON technician_users.email = CONCAT('TEST_technician_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
WHERE NOT EXISTS (
    SELECT 1
    FROM request_logs existing_logs
    WHERE existing_logs.request_id = requests.id
      AND existing_logs.note = CONCAT('TEST_Status_Log_', LPAD(numbers.n, 3, '0'))
);

INSERT INTO request_logs (request_id, status, note, changed_by, created_at)
SELECT requests.id,
       'completed',
       'Khách hàng xác nhận hoàn thành dịch vụ',
       customers.id,
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
WHERE numbers.n BETWEEN 25 AND 29
  AND NOT EXISTS (
      SELECT 1
      FROM request_logs existing_logs
      WHERE existing_logs.request_id = requests.id
        AND existing_logs.changed_by = customers.id
        AND existing_logs.note = 'Khách hàng xác nhận hoàn thành dịch vụ'
  );

INSERT INTO schedules (technician_id, request_id, start_time, end_time, note)
SELECT technicians.id,
       requests.id,
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL numbers.n DAY), '09:00:00'),
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL numbers.n DAY), '10:00:00'),
       CONCAT('TEST_Schedule_', LPAD(numbers.n, 3, '0'))
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
INNER JOIN users technician_users
    ON technician_users.email = CONCAT('TEST_technician_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
INNER JOIN technicians
    ON technicians.user_id = technician_users.id
WHERE numbers.n BETWEEN 5 AND 29
  AND NOT EXISTS (
      SELECT 1
      FROM schedules existing_schedules
      WHERE existing_schedules.request_id = requests.id
        AND existing_schedules.note = CONCAT('TEST_Schedule_', LPAD(numbers.n, 3, '0'))
  );

INSERT IGNORE INTO repair_reports (
    request_id, cause, solution, labor_cost, warranty_months, created_at
)
SELECT requests.id,
       CONCAT('TEST_Cause_', LPAD(numbers.n, 3, '0')),
       CONCAT('TEST_Solution_', LPAD(numbers.n, 3, '0')),
       100000 + numbers.n * 1000,
       12,
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
WHERE numbers.n BETWEEN 9 AND 29;

INSERT IGNORE INTO report_parts (report_id, part_id, qty, unit_price)
SELECT reports.id, parts.id, 1, parts.price
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
INNER JOIN repair_reports reports
    ON reports.request_id = requests.id
INNER JOIN parts
    ON parts.sku = CONCAT('TEST_PART_', LPAD(numbers.n, 3, '0'))
WHERE numbers.n BETWEEN 9 AND 29;

INSERT INTO quotes (request_id, total_amount, status, created_at)
SELECT requests.id,
       110000 + numbers.n * 1500,
       CASE
           WHEN numbers.n BETWEEN 17 AND 20 THEN 'draft'
           WHEN numbers.n BETWEEN 21 AND 24 THEN 'sent'
           ELSE 'accepted'
       END,
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
WHERE numbers.n BETWEEN 17 AND 29
  AND NOT EXISTS (
      SELECT 1
      FROM quotes existing_quotes
      WHERE existing_quotes.request_id = requests.id
  );

INSERT IGNORE INTO reviews (request_id, customer_id, rating, comment, created_at)
SELECT requests.id,
       customers.id,
       MOD(numbers.n, 5) + 1,
       CONCAT('TEST_Review_', LPAD(numbers.n, 3, '0')),
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN requests
    ON requests.code = CONCAT('TEST_REQ_', LPAD(numbers.n, 3, '0'))
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
WHERE numbers.n BETWEEN 25 AND 29;

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT customers.id,
       CASE WHEN MOD(numbers.n, 2) = 0 THEN 'closed' ELSE 'open' END,
       NOW(),
       NOW(),
       NOW()
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
WHERE NOT EXISTS (
    SELECT 1
    FROM support_conversations existing_conversations
    WHERE existing_conversations.customer_id = customers.id
);

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT conversations.id,
       customers.id,
       CONCAT('TEST_Customer_Message_', LPAD(numbers.n, 3, '0')),
       NOW(),
       CASE WHEN conversations.status = 'closed' THEN NOW() ELSE NULL END
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
INNER JOIN support_conversations conversations
    ON conversations.customer_id = customers.id
WHERE NOT EXISTS (
    SELECT 1
    FROM support_messages existing_messages
    WHERE existing_messages.conversation_id = conversations.id
      AND existing_messages.message = CONCAT('TEST_Customer_Message_', LPAD(numbers.n, 3, '0'))
);

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT conversations.id,
       admins.id,
       CONCAT('TEST_Admin_Message_', LPAD(numbers.n, 3, '0')),
       NOW(),
       CASE WHEN conversations.status = 'closed' THEN NOW() ELSE NULL END
FROM (
    SELECT tens.d * 10 + units.d + 1 AS n
    FROM (SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2) tens
    CROSS JOIN (
        SELECT 0 AS d UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4
        UNION ALL SELECT 5 UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9
    ) units
    WHERE tens.d * 10 + units.d < 30
) numbers
INNER JOIN users customers
    ON customers.email = CONCAT('TEST_customer_', LPAD(numbers.n, 3, '0'), '@dienlanh.test')
INNER JOIN support_conversations conversations
    ON conversations.customer_id = customers.id
INNER JOIN users admins
    ON admins.role = 'admin' AND admins.status = 1
WHERE NOT EXISTS (
    SELECT 1
    FROM support_messages existing_messages
    WHERE existing_messages.conversation_id = conversations.id
      AND existing_messages.message = CONCAT('TEST_Admin_Message_', LPAD(numbers.n, 3, '0'))
);

COMMIT;

SELECT
    (SELECT COUNT(*) FROM users WHERE LEFT(email, 5) = 'TEST_') AS test_users,
    (SELECT COUNT(*) FROM requests WHERE LEFT(code, 9) = 'TEST_REQ_') AS test_requests;
