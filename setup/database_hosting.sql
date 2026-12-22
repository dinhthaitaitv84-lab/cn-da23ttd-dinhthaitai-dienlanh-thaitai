SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS support_messages;
DROP TABLE IF EXISTS support_conversations;
DROP TABLE IF EXISTS activity_logs;
DROP TABLE IF EXISTS pending_registrations;
DROP TABLE IF EXISTS report_parts;
DROP TABLE IF EXISTS quotes;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS schedules;
DROP TABLE IF EXISTS repair_reports;
DROP TABLE IF EXISTS request_images;
DROP TABLE IF EXISTS request_logs;
DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS devices;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS service_categories;
DROP TABLE IF EXISTS parts;
DROP TABLE IF EXISTS technicians;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(191) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'technician', 'customer') NOT NULL DEFAULT 'customer',
    address VARCHAR(500) DEFAULT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_user_id INT UNSIGNED DEFAULT NULL,
    actor_name VARCHAR(150) NOT NULL,
    actor_role VARCHAR(20) NOT NULL,
    event_label VARCHAR(150) NOT NULL,
    route_path VARCHAR(255) NOT NULL,
    http_method VARCHAR(10) NOT NULL,
    response_code SMALLINT UNSIGNED NOT NULL DEFAULT 200,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_logs_created_id (created_at, id),
    KEY idx_activity_logs_role_created (actor_role, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pending_registrations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(191) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address VARCHAR(500) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    code_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_sent_at DATETIME NOT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    resend_window_started_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_pending_registrations_email (email),
    KEY idx_pending_registrations_expires_at (expires_at),
    KEY idx_pending_registrations_ip_created (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE technicians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    specialty VARCHAR(150) NOT NULL DEFAULT '',
    experience_years SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('available', 'busy', 'off') NOT NULL DEFAULT 'available',
    PRIMARY KEY (id),
    UNIQUE KEY uq_technicians_user (user_id),
    KEY idx_technicians_status (status),
    CONSTRAINT fk_technicians_user FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    icon VARCHAR(100) DEFAULT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_categories_name (name),
    KEY idx_service_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(180) NOT NULL,
    description TEXT DEFAULT NULL,
    base_price DECIMAL(12, 0) NOT NULL DEFAULT 0,
    est_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    status TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_category_name (category_id, name),
    KEY idx_services_status (status),
    CONSTRAINT fk_services_category FOREIGN KEY (category_id) REFERENCES service_categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE devices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    brand VARCHAR(100) DEFAULT NULL,
    model VARCHAR(100) DEFAULT NULL,
    note TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_devices_customer (customer_id),
    KEY idx_devices_category (category_id),
    CONSTRAINT fk_devices_customer FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_devices_category FOREIGN KEY (category_id) REFERENCES service_categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    customer_id INT UNSIGNED DEFAULT NULL,
    service_id INT UNSIGNED NOT NULL,
    device_id INT UNSIGNED DEFAULT NULL,
    guest_name VARCHAR(150) DEFAULT NULL,
    guest_phone VARCHAR(30) DEFAULT NULL,
    source ENUM('web', 'phone') NOT NULL DEFAULT 'web',
    created_by INT UNSIGNED DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    address VARCHAR(500) NOT NULL,
    preferred_time DATETIME NOT NULL,
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    status ENUM('pending', 'awaiting_customer', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    technician_id INT UNSIGNED DEFAULT NULL,
    quoted_amount DECIMAL(12, 0) DEFAULT NULL,
    payment_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    payment_method ENUM('cash', 'transfer') DEFAULT NULL,
    paid_amount DECIMAL(14, 2) DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    tracking_token_hash CHAR(64) DEFAULT NULL,
    token_expires_at DATETIME DEFAULT NULL,
    confirm_expires_at DATETIME DEFAULT NULL,
    customer_confirmed_at DATETIME DEFAULT NULL,
    confirmed_via ENUM('link', 'staff') DEFAULT NULL,
    tech_accepted_at DATETIME DEFAULT NULL,
    location_url VARCHAR(500) DEFAULT NULL,
    location_updated_at DATETIME DEFAULT NULL,
    customer_location_lat DECIMAL(10, 7) DEFAULT NULL,
    customer_location_lng DECIMAL(10, 7) DEFAULT NULL,
    customer_location_accuracy DECIMAL(8, 2) DEFAULT NULL,
    customer_location_shared_at DATETIME DEFAULT NULL,
    technician_location_shared_at DATETIME DEFAULT NULL,
    travel_fee_status VARCHAR(32) NOT NULL DEFAULT 'not_started',
    travel_distance_km DECIMAL(10, 3) NOT NULL DEFAULT 0,
    travel_fee_amount DECIMAL(12, 0) NOT NULL DEFAULT 0,
    travel_start_lat DECIMAL(10, 7) DEFAULT NULL,
    travel_start_lng DECIMAL(10, 7) DEFAULT NULL,
    travel_last_lat DECIMAL(10, 7) DEFAULT NULL,
    travel_last_lng DECIMAL(10, 7) DEFAULT NULL,
    travel_last_point_at DATETIME DEFAULT NULL,
    travel_started_at DATETIME DEFAULT NULL,
    travel_arrived_at DATETIME DEFAULT NULL,
    travel_confirm_expires_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requests_code (code),
    UNIQUE KEY uq_requests_tracking_token_hash (tracking_token_hash),
    KEY idx_requests_customer_status (customer_id, status, created_at),
    KEY idx_requests_service (service_id),
    KEY idx_requests_device (device_id),
    KEY idx_requests_technician_status (technician_id, status),
    KEY idx_requests_status_priority (status, priority),
    KEY idx_requests_phone_guest_status (source, guest_phone, status),
    CONSTRAINT fk_requests_customer FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_created_by FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_requests_service FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_device FOREIGN KEY (device_id) REFERENCES devices (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_requests_technician FOREIGN KEY (technician_id) REFERENCES technicians (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_request_images_request (request_id),
    CONSTRAINT fk_request_images_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'awaiting_customer', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL,
    note TEXT DEFAULT NULL,
    changed_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_request_logs_request_created (request_id, created_at),
    KEY idx_request_logs_changed_by (changed_by),
    CONSTRAINT fk_request_logs_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_request_logs_changed_by FOREIGN KEY (changed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE repair_reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    cause TEXT DEFAULT NULL,
    solution TEXT DEFAULT NULL,
    labor_cost DECIMAL(12, 0) NOT NULL DEFAULT 0,
    warranty_months SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_repair_reports_request (request_id),
    CONSTRAINT fk_repair_reports_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE parts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(180) NOT NULL,
    sku VARCHAR(80) NOT NULL,
    unit VARCHAR(40) NOT NULL,
    price DECIMAL(12, 0) NOT NULL DEFAULT 0,
    stock_qty INT UNSIGNED NOT NULL DEFAULT 0,
    status TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_parts_sku (sku),
    KEY idx_parts_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_parts (
    report_id INT UNSIGNED NOT NULL,
    part_id INT UNSIGNED NOT NULL,
    qty DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12, 0) NOT NULL DEFAULT 0,
    PRIMARY KEY (report_id, part_id),
    KEY idx_report_parts_part (part_id),
    CONSTRAINT fk_report_parts_report FOREIGN KEY (report_id) REFERENCES repair_reports (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_report_parts_part FOREIGN KEY (part_id) REFERENCES parts (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    total_amount DECIMAL(12, 0) NOT NULL DEFAULT 0,
    status ENUM('draft', 'sent', 'accepted', 'rejected') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_quotes_request_status (request_id, status),
    CONSTRAINT fk_quotes_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED DEFAULT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_request (request_id),
    KEY idx_reviews_customer_created (customer_id, created_at),
    CONSTRAINT fk_reviews_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    technician_id INT UNSIGNED NOT NULL,
    request_id INT UNSIGNED DEFAULT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    note TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_schedules_technician_time (technician_id, start_time, end_time),
    KEY idx_schedules_request (request_id),
    CONSTRAINT fk_schedules_technician FOREIGN KEY (technician_id) REFERENCES technicians (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_schedules_request FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE support_conversations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_support_conversations_customer_status (customer_id, status, id),
    KEY idx_support_conversations_status_last_message (status, last_message_at),
    CONSTRAINT fk_support_conversations_customer FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE support_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    message VARCHAR(2000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_support_messages_conversation (conversation_id, id),
    KEY idx_support_messages_sender_read (sender_id, read_at),
    CONSTRAINT fk_support_messages_conversation FOREIGN KEY (conversation_id) REFERENCES support_conversations (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_support_messages_sender FOREIGN KEY (sender_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO users (full_name, email, phone, password, role, address, status)
VALUES (
    'Administrator',
    'admin@dienlanh.com',
    NULL,
    '$2y$10$fz06jw3oQ.3W3KWcFMVwtOofA56/F//lSYKq9yeFJMID6NTdTc6eS',
    'admin',
    NULL,
    1
);

INSERT INTO service_categories (name, description, icon, status)
VALUES
    ('Điện dân dụng', 'Dịch vụ sửa chữa và lắp đặt điện dân dụng.', 'fa-bolt', 1),
    ('Máy lạnh', 'Dịch vụ vệ sinh, bảo dưỡng và sửa chữa máy lạnh.', 'fa-snowflake', 1),
    ('Tủ lạnh', 'Dịch vụ kiểm tra, bảo dưỡng và sửa chữa tủ lạnh.', 'fa-box', 1),
    ('Máy giặt', 'Dịch vụ vệ sinh, bảo dưỡng và sửa chữa máy giặt.', 'fa-soap', 1),
    ('Máy nước nóng', 'Dịch vụ kiểm tra, lắp đặt và sửa máy nước nóng.', 'fa-temperature-high', 1),
    ('Thiết bị gia dụng khác', 'Dịch vụ sửa chữa các thiết bị gia dụng khác.', 'fa-house', 1);

INSERT INTO services (category_id, name, description, base_price, est_minutes, status)
SELECT categories.id, seeded.name, seeded.description, seeded.base_price, seeded.est_minutes, 1
FROM (
    SELECT 'Điện dân dụng' AS category_name, 'Sửa chữa điện dân dụng tại nhà' AS name, 'Kiểm tra và khắc phục sự cố điện dân dụng.' AS description, 250000 AS base_price, 60 AS est_minutes
    UNION ALL SELECT 'Điện dân dụng', 'Lắp đặt đèn và thiết bị điện', 'Lắp đặt đèn, công tắc và thiết bị điện gia dụng.', 180000, 45
    UNION ALL SELECT 'Máy lạnh', 'Vệ sinh máy lạnh', 'Vệ sinh và kiểm tra hoạt động máy lạnh.', 250000, 60
    UNION ALL SELECT 'Máy lạnh', 'Sửa chữa máy lạnh', 'Kiểm tra và sửa chữa lỗi máy lạnh.', 350000, 90
    UNION ALL SELECT 'Tủ lạnh', 'Sửa chữa tủ lạnh', 'Kiểm tra và sửa chữa lỗi tủ lạnh.', 300000, 90
    UNION ALL SELECT 'Tủ lạnh', 'Bảo dưỡng tủ lạnh', 'Kiểm tra và bảo dưỡng hoạt động tủ lạnh.', 250000, 60
    UNION ALL SELECT 'Máy giặt', 'Sửa chữa máy giặt', 'Kiểm tra và sửa chữa lỗi máy giặt.', 300000, 90
    UNION ALL SELECT 'Máy giặt', 'Vệ sinh máy giặt', 'Vệ sinh lồng giặt và kiểm tra thiết bị.', 250000, 60
    UNION ALL SELECT 'Máy nước nóng', 'Sửa chữa máy nước nóng', 'Kiểm tra và sửa chữa lỗi máy nước nóng.', 300000, 90
    UNION ALL SELECT 'Máy nước nóng', 'Lắp đặt máy nước nóng', 'Lắp đặt và kiểm tra an toàn thiết bị.', 350000, 120
    UNION ALL SELECT 'Thiết bị gia dụng khác', 'Sửa chữa thiết bị gia dụng', 'Kiểm tra và sửa chữa thiết bị gia dụng.', 250000, 60
    UNION ALL SELECT 'Thiết bị gia dụng khác', 'Kiểm tra thiết bị gia dụng', 'Kiểm tra hoạt động và xác định lỗi thiết bị.', 150000, 45
) AS seeded
INNER JOIN service_categories AS categories ON categories.name = seeded.category_name;

INSERT INTO parts (name, sku, unit, price, stock_qty, status)
VALUES
    ('Gas R32', 'GAS-R32', 'kg', 350000, 20, 1),
    ('Block máy lạnh', 'BLOCK-AC', 'cái', 3200000, 5, 1),
    ('Tụ điện', 'TU-DIEN', 'cái', 180000, 30, 1),
    ('Bo mạch', 'BO-MACH', 'cái', 1450000, 8, 1),
    ('Van nước', 'VAN-NUOC', 'cái', 220000, 20, 1),
    ('Dây điện', 'DAY-DIEN', 'm', 18000, 200, 1),
    ('CB', 'CB-DIEN', 'cái', 95000, 40, 1),
    ('Relay', 'RELAY', 'cái', 125000, 25, 1),
    ('Ống đồng', 'ONG-DONG', 'm', 120000, 80, 1),
    ('Ống thoát nước', 'ONG-THOAT', 'm', 25000, 100, 1),
    ('Quạt dàn lạnh', 'QUAT-DAN-LANH', 'cái', 550000, 10, 1),
    ('Quạt dàn nóng', 'QUAT-DAN-NONG', 'cái', 750000, 8, 1),
    ('Bơm xả máy lạnh', 'BOM-XA-AC', 'cái', 480000, 6, 1),
    ('Cảm biến nhiệt', 'CAM-BIEN-NHIET', 'cái', 160000, 20, 1);
