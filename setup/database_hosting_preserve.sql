-- Creates missing tables and adds missing payment columns only.
-- Existing rows are preserved; no seed data or destructive statements are included.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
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

CREATE TABLE IF NOT EXISTS activity_logs (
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

CREATE TABLE IF NOT EXISTS pending_registrations (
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

CREATE TABLE IF NOT EXISTS support_conversations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_support_conversations_customer_status (customer_id, status, id),
    KEY idx_support_conversations_status_last_message (status, last_message_at),
    CONSTRAINT fk_support_conversations_customer
        FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    conversation_id INT UNSIGNED NOT NULL,
    sender_id INT UNSIGNED NOT NULL,
    message VARCHAR(2000) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_support_messages_conversation (conversation_id, id),
    KEY idx_support_messages_sender_read (sender_id, read_at),
    CONSTRAINT fk_support_messages_conversation
        FOREIGN KEY (conversation_id) REFERENCES support_conversations (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_support_messages_sender
        FOREIGN KEY (sender_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS technicians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    specialty VARCHAR(150) NOT NULL DEFAULT '',
    experience_years SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('available', 'busy', 'off') NOT NULL DEFAULT 'available',
    PRIMARY KEY (id),
    UNIQUE KEY uq_technicians_user (user_id),
    KEY idx_technicians_status (status),
    CONSTRAINT fk_technicians_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    icon VARCHAR(100) DEFAULT NULL,
    status TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (id),
    UNIQUE KEY uq_service_categories_name (name),
    KEY idx_service_categories_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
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
    CONSTRAINT fk_services_category
        FOREIGN KEY (category_id) REFERENCES service_categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS devices (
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
    CONSTRAINT fk_devices_customer
        FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_devices_category
        FOREIGN KEY (category_id) REFERENCES service_categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS requests (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    service_id INT UNSIGNED NOT NULL,
    device_id INT UNSIGNED DEFAULT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    address VARCHAR(500) NOT NULL,
    preferred_time DATETIME NOT NULL,
    priority ENUM('low', 'normal', 'high', 'urgent') NOT NULL DEFAULT 'normal',
    status ENUM('pending', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    technician_id INT UNSIGNED DEFAULT NULL,
    payment_status ENUM('unpaid', 'paid') NOT NULL DEFAULT 'unpaid',
    payment_method ENUM('cash', 'transfer') DEFAULT NULL,
    paid_amount DECIMAL(12, 2) DEFAULT NULL,
    paid_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_requests_code (code),
    KEY idx_requests_customer_status (customer_id, status, created_at),
    KEY idx_requests_service (service_id),
    KEY idx_requests_device (device_id),
    KEY idx_requests_technician_status (technician_id, status),
    KEY idx_requests_status_priority (status, priority),
    CONSTRAINT fk_requests_customer
        FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_requests_device
        FOREIGN KEY (device_id) REFERENCES devices (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_requests_technician
        FOREIGN KEY (technician_id) REFERENCES technicians (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_request_images_request (request_id),
    CONSTRAINT fk_request_images_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS request_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    status ENUM('pending', 'received', 'checking', 'waiting_parts', 'repairing', 'quoted', 'completed', 'cancelled') NOT NULL,
    note TEXT DEFAULT NULL,
    changed_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_request_logs_request_created (request_id, created_at),
    KEY idx_request_logs_changed_by (changed_by),
    CONSTRAINT fk_request_logs_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_request_logs_changed_by
        FOREIGN KEY (changed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS repair_reports (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    cause TEXT DEFAULT NULL,
    solution TEXT DEFAULT NULL,
    labor_cost DECIMAL(12, 0) NOT NULL DEFAULT 0,
    warranty_months SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_repair_reports_request (request_id),
    CONSTRAINT fk_repair_reports_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS parts (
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

CREATE TABLE IF NOT EXISTS report_parts (
    report_id INT UNSIGNED NOT NULL,
    part_id INT UNSIGNED NOT NULL,
    qty DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 1,
    unit_price DECIMAL(12, 0) NOT NULL DEFAULT 0,
    PRIMARY KEY (report_id, part_id),
    KEY idx_report_parts_part (part_id),
    CONSTRAINT fk_report_parts_report
        FOREIGN KEY (report_id) REFERENCES repair_reports (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_report_parts_part
        FOREIGN KEY (part_id) REFERENCES parts (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quotes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    total_amount DECIMAL(12, 0) NOT NULL DEFAULT 0,
    status ENUM('draft', 'sent', 'accepted', 'rejected') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_quotes_request_status (request_id, status),
    CONSTRAINT fk_quotes_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id INT UNSIGNED NOT NULL,
    customer_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_request (request_id),
    KEY idx_reviews_customer_created (customer_id, created_at),
    CONSTRAINT fk_reviews_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_customer
        FOREIGN KEY (customer_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedules (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    technician_id INT UNSIGNED NOT NULL,
    request_id INT UNSIGNED DEFAULT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    note TEXT DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_schedules_technician_time (technician_id, start_time, end_time),
    KEY idx_schedules_request (request_id),
    CONSTRAINT fk_schedules_technician
        FOREIGN KEY (technician_id) REFERENCES technicians (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_schedules_request
        FOREIGN KEY (request_id) REFERENCES requests (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
