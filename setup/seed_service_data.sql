-- Dữ liệu dịch vụ tại nhà, chạy sau setup/database.sql và các migration.
-- Có thể chạy lại để làm mới tài khoản, danh mục và dữ liệu dịch vụ.
USE dienlanh_db;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

START TRANSACTION;

DELETE FROM support_conversations
WHERE customer_id IN (
    SELECT id
    FROM users
    WHERE email IN (
        'mai.nguyen@dienlanh.test',
        'linh.nguyen@dienlanh.test',
        'minh.tran@dienlanh.test',
        'hoa.le@dienlanh.test',
        'anh.tran@dienlanh.test',
        'khang.le@dienlanh.test',
        'ha.pham@dienlanh.test',
        'viet.dang@dienlanh.test',
        'ngan.vo@dienlanh.test'
    )
);

DELETE FROM schedules WHERE note = 'Thông tin: lịch hẹn sửa chữa tại nhà.';
DELETE FROM requests WHERE code LIKE 'DL-26-%';
DELETE FROM devices WHERE note = 'Thông tin: thiết bị đăng ký tại nhà.';
DELETE FROM activity_logs WHERE event_label LIKE 'Dữ liệu mẫu:%';

INSERT INTO users (full_name, email, phone, password, role, address, status)
VALUES
    ('Nguyễn Hoàng Phúc', 'phuc.nguyen@dienlanh.test', '0900000000',
     '$2y$10$vlZjxrGfDA13rP.FmPYdOOILfTviWKDMzzxTwwea0SDr178giOI7a',
     'admin', 'TP. Trà Vinh', 1),
    ('Nguyễn Hoàng Mai', 'mai.nguyen@dienlanh.test', '0900000001',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 1, TP. Trà Vinh', 1),
    ('Nguyễn Thị Linh', 'linh.nguyen@dienlanh.test', '0900000003',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 3, TP. Trà Vinh', 1),
    ('Trần Minh', 'minh.tran@dienlanh.test', '0900000004',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 8, TP. Trà Vinh', 1),
    ('Lê Thị Hoa', 'hoa.le@dienlanh.test', '0900000005',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 5, TP. Trà Vinh', 1),
    ('Trần Ngọc Anh', 'anh.tran@dienlanh.test', '0900000008',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 4, TP. Trà Vinh', 1),
    ('Lê Minh Khang', 'khang.le@dienlanh.test', '0900000009',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 7, TP. Trà Vinh', 1),
    ('Phạm Thu Hà', 'ha.pham@dienlanh.test', '0900000010',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 2, TP. Trà Vinh', 1),
    ('Đặng Quốc Việt', 'viet.dang@dienlanh.test', '0900000011',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 1, TP. Trà Vinh', 1),
    ('Võ Kim Ngân', 'ngan.vo@dienlanh.test', '0900000012',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 5, TP. Trà Vinh', 1),
    ('Bùi Thanh Tùng', 'tung.bui@dienlanh.test', '0900000013',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 6, TP. Trà Vinh', 1),
    ('Nguyễn Ngọc Diệp', 'diep.nguyen@dienlanh.test', '0900000014',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 9, TP. Trà Vinh', 1),
    ('Nguyễn Văn Huy', 'huy.nguyen@dienlanh.test', '0900000002',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 2, TP. Trà Vinh', 1),
    ('Phạm Quốc Bảo', 'bao.pham@dienlanh.test', '0900000006',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 6, TP. Trà Vinh', 1),
    ('Võ Thành Nam', 'nam.vo@dienlanh.test', '0900000007',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 9, TP. Trà Vinh', 1),
    ('Trần Quốc Dũng', 'dung.tran@dienlanh.test', '0900000015',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 4, TP. Trà Vinh', 1),
    ('Lê Thanh Mỹ', 'my.le@dienlanh.test', '0900000016',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 7, TP. Trà Vinh', 1),
    ('Phạm Văn Phú', 'phu.pham@dienlanh.test', '0900000017',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 2, TP. Trà Vinh', 1)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    phone = VALUES(phone),
    password = VALUES(password),
    role = VALUES(role),
    address = VALUES(address),
    status = 1;

INSERT INTO technicians (user_id, specialty, experience_years, status)
SELECT u.id, d.specialty, d.experience_years, d.status
FROM (
    SELECT 'huy.nguyen@dienlanh.test' AS email, 'Điện dân dụng, máy lạnh' AS specialty, 5 AS experience_years, 'available' AS status
    UNION ALL SELECT 'bao.pham@dienlanh.test', 'Máy giặt, tủ lạnh', 4, 'busy'
    UNION ALL SELECT 'nam.vo@dienlanh.test', 'Máy nước nóng, thiết bị gia dụng', 3, 'available'
    UNION ALL SELECT 'dung.tran@dienlanh.test', 'Máy lạnh, tủ lạnh', 6, 'available'
    UNION ALL SELECT 'my.le@dienlanh.test', 'Máy giặt, thiết bị gia dụng', 4, 'busy'
    UNION ALL SELECT 'phu.pham@dienlanh.test', 'Điện dân dụng, máy nước nóng', 7, 'available'
) AS d
INNER JOIN users AS u ON u.email = d.email
ON DUPLICATE KEY UPDATE
    specialty = VALUES(specialty),
    experience_years = VALUES(experience_years),
    status = VALUES(status);

INSERT INTO service_categories (name, description, icon, status)
VALUES
    ('Điện dân dụng', 'Dịch vụ sửa chữa và lắp đặt điện dân dụng.', 'fa-bolt', 1),
    ('Máy lạnh', 'Dịch vụ vệ sinh, bảo dưỡng và sửa chữa máy lạnh.', 'fa-snowflake', 1),
    ('Tủ lạnh', 'Dịch vụ kiểm tra, bảo dưỡng và sửa chữa tủ lạnh.', 'fa-box', 1),
    ('Máy giặt', 'Dịch vụ vệ sinh, bảo dưỡng và sửa chữa máy giặt.', 'fa-soap', 1),
    ('Máy nước nóng', 'Dịch vụ kiểm tra, lắp đặt và sửa máy nước nóng.', 'fa-temperature-high', 1),
    ('Thiết bị gia dụng khác', 'Dịch vụ sửa chữa các thiết bị gia dụng khác.', 'fa-house', 1)
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    icon = VALUES(icon),
    status = 1;

INSERT INTO services (category_id, name, description, base_price, est_minutes, status)
SELECT c.id, d.name, d.description, d.base_price, d.est_minutes, 1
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
    UNION ALL SELECT 'Thiết bị gia dụng khác', 'Kiểm tra thiết bị gia dụng', 'Kiểm tra hoạt động và xác định lỗi.', 150000, 45
    UNION ALL SELECT 'Điện dân dụng', 'Thay ổ cắm và công tắc', 'Thay mới ổ cắm, công tắc và kiểm tra an toàn điện.', 180000, 45
    UNION ALL SELECT 'Điện dân dụng', 'Kiểm tra hệ thống điện', 'Kiểm tra đường dây, aptomat và các điểm đấu nối.', 200000, 60
    UNION ALL SELECT 'Máy lạnh', 'Bơm gas máy lạnh', 'Kiểm tra rò rỉ và bổ sung gas máy lạnh.', 450000, 60
    UNION ALL SELECT 'Máy lạnh', 'Lắp đặt máy lạnh', 'Lắp đặt máy lạnh và kiểm tra vận hành.', 500000, 120
    UNION ALL SELECT 'Tủ lạnh', 'Sửa chữa tủ lạnh mất lạnh', 'Kiểm tra hệ thống làm lạnh và khắc phục sự cố.', 350000, 90
    UNION ALL SELECT 'Máy giặt', 'Thay linh kiện máy giặt', 'Kiểm tra và thay thế linh kiện máy giặt bị hỏng.', 280000, 90
    UNION ALL SELECT 'Máy nước nóng', 'Kiểm tra rò điện máy nước nóng', 'Kiểm tra dây tiếp đất và thiết bị chống giật.', 220000, 60
    UNION ALL SELECT 'Thiết bị gia dụng khác', 'Sửa chữa quạt điện', 'Kiểm tra động cơ và sửa chữa quạt điện gia dụng.', 180000, 60
) AS d
INNER JOIN service_categories AS c ON c.name = d.category_name
ON DUPLICATE KEY UPDATE
    description = VALUES(description),
    base_price = VALUES(base_price),
    est_minutes = VALUES(est_minutes),
    status = 1;

INSERT INTO parts (name, sku, unit, price, stock_qty, status)
VALUES
    ('Gas R32', 'GAS-R32', 'kg', 350000, 20, 1),
    ('Block máy lạnh', 'BLOCK-AC', 'cái', 3200000, 2, 1),
    ('Tụ điện', 'TU-DIEN', 'cái', 180000, 30, 1),
    ('Bo mạch', 'BO-MACH', 'cái', 1450000, 3, 1),
    ('Bơm xả máy giặt', 'BOM-XA', 'cái', 200000, 4, 1),
    ('Van nước', 'VAN-NUOC', 'cái', 220000, 20, 1),
    ('Dây điện', 'DAY-DIEN', 'm', 18000, 200, 1),
    ('CB', 'CB-DIEN', 'cái', 95000, 40, 1),
    ('Relay', 'RELAY', 'cái', 125000, 25, 1),
    ('Cảm biến nhiệt', 'CAM-BIEN-NHIET', 'cái', 210000, 12, 1),
    ('Ống đồng máy lạnh', 'ONG-DONG-AC', 'm', 135000, 35, 1),
    ('Ống thoát nước', 'ONG-THOAT-NUOC', 'm', 25000, 60, 1),
    ('Motor quạt dàn lạnh', 'MOTOR-QUAT-AC', 'cái', 680000, 6, 1),
    ('Van cấp nước máy giặt', 'VAN-CAP-GIAT', 'cái', 260000, 10, 1),
    ('Dây curoa máy giặt', 'DAY-CUROA-GIAT', 'cái', 145000, 14, 1),
    ('Thermostat tủ lạnh', 'THERMOSTAT-TL', 'cái', 320000, 8, 1),
    ('Rơ le khởi động tủ lạnh', 'RELAY-TL', 'cái', 185000, 10, 1),
    ('Thanh nhiệt máy nước nóng', 'THANH-NHIET', 'cái', 390000, 7, 1),
    ('Ổ cắm điện', 'O-CAM-DIEN', 'cái', 45000, 50, 1),
    ('Công tắc điện', 'CONG-TAC-DIEN', 'cái', 35000, 50, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    unit = VALUES(unit),
    price = VALUES(price),
    stock_qty = VALUES(stock_qty),
    status = 1;

INSERT INTO devices (customer_id, category_id, name, brand, model, note)
SELECT u.id, c.id, d.name, d.brand, d.model, 'Thông tin: thiết bị đăng ký tại nhà.'
FROM (
    SELECT 'mai.nguyen@dienlanh.test' AS email, 'Máy lạnh phòng khách' AS name, 'Daikin' AS brand, 'FTKC25' AS model, 'Máy lạnh' AS category_name
    UNION ALL SELECT 'mai.nguyen@dienlanh.test', 'Máy nước nóng phòng tắm', 'Panasonic', 'DH-4RP1', 'Máy nước nóng'
    UNION ALL SELECT 'mai.nguyen@dienlanh.test', 'Tủ lạnh mini', 'Aqua', 'AQR-95', 'Tủ lạnh'
    UNION ALL SELECT 'mai.nguyen@dienlanh.test', 'Bảng điện nhà bếp', 'Schneider', 'HOME-02', 'Điện dân dụng'
    UNION ALL SELECT 'linh.nguyen@dienlanh.test', 'Máy giặt cửa trước', 'Electrolux', 'EWF1024', 'Máy giặt'
    UNION ALL SELECT 'linh.nguyen@dienlanh.test', 'Máy lạnh phòng ngủ', 'LG', 'V10API', 'Máy lạnh'
    UNION ALL SELECT 'linh.nguyen@dienlanh.test', 'Máy bơm nước', 'Panasonic', 'GP-200', 'Thiết bị gia dụng khác'
    UNION ALL SELECT 'minh.tran@dienlanh.test', 'Bảng điện phòng khách', 'Schneider', 'HOME-01', 'Điện dân dụng'
    UNION ALL SELECT 'minh.tran@dienlanh.test', 'Máy giặt cửa trên', 'Toshiba', 'AW-DUK', 'Máy giặt'
    UNION ALL SELECT 'minh.tran@dienlanh.test', 'Máy lạnh phòng khách', 'Daikin', 'FTKY35', 'Máy lạnh'
    UNION ALL SELECT 'hoa.le@dienlanh.test', 'Tủ lạnh inverter', 'Samsung', 'RT38', 'Tủ lạnh'
    UNION ALL SELECT 'hoa.le@dienlanh.test', 'Tủ lạnh gia đình', 'Panasonic', 'NR-BX', 'Tủ lạnh'
    UNION ALL SELECT 'hoa.le@dienlanh.test', 'Máy nước nóng', 'Ariston', 'AN2', 'Máy nước nóng'
    UNION ALL SELECT 'anh.tran@dienlanh.test', 'Máy lạnh phòng ngủ', 'Daikin', 'FTKC35', 'Máy lạnh'
    UNION ALL SELECT 'khang.le@dienlanh.test', 'Tủ lạnh gia đình', 'Toshiba', 'GR-AG', 'Tủ lạnh'
    UNION ALL SELECT 'ha.pham@dienlanh.test', 'Máy giặt cửa trước', 'LG', 'FV1409', 'Máy giặt'
    UNION ALL SELECT 'viet.dang@dienlanh.test', 'Bảng điện phòng trọ', 'Panasonic', 'HOME-03', 'Điện dân dụng'
    UNION ALL SELECT 'ngan.vo@dienlanh.test', 'Máy nước nóng phòng tắm', 'Ariston', 'SL2', 'Máy nước nóng'
    UNION ALL SELECT 'tung.bui@dienlanh.test', 'Quạt trần phòng khách', 'Senko', 'TC-1622', 'Thiết bị gia dụng khác'
    UNION ALL SELECT 'diep.nguyen@dienlanh.test', 'Máy lạnh phòng khách', 'Casper', 'GC-12', 'Máy lạnh'
) AS d
INNER JOIN users AS u ON u.email = d.email
INNER JOIN service_categories AS c ON c.name = d.category_name;

INSERT INTO requests (
    code, customer_id, service_id, device_id, title, description, address,
    preferred_time, priority, status, technician_id, payment_status,
    payment_method, paid_amount, paid_at, created_at
)
SELECT
    d.code,
    customer.id,
    service.id,
    device.id,
    d.title,
    d.description,
    d.address,
    DATE_ADD(
        CASE
            WHEN d.preferred_offset >= 0
                THEN DATE_ADD(CURDATE(), INTERVAL d.preferred_offset DAY)
            ELSE DATE_SUB(CURDATE(), INTERVAL ABS(d.preferred_offset) DAY)
        END,
        INTERVAL d.preferred_hour HOUR
    ),
    d.priority,
    d.status,
    technician.id,
    d.payment_status,
    d.payment_method,
    d.paid_amount,
    CASE WHEN d.payment_status = 'paid' THEN DATE_SUB(NOW(), INTERVAL d.paid_days_ago DAY) ELSE NULL END,
    DATE_SUB(NOW(), INTERVAL d.created_days_ago DAY)
FROM (
    SELECT 'DL-26-001' AS code, 'mai.nguyen@dienlanh.test' AS customer_email, 'Máy lạnh' AS category_name, 'Vệ sinh máy lạnh' AS service_name, 'Máy lạnh phòng khách' AS device_name, 'Vệ sinh máy lạnh phòng khách' AS title, 'Máy lạnh hoạt động yếu, cần vệ sinh và kiểm tra.' AS description, 'Phường 1, TP. Trà Vinh' AS address, 1 AS preferred_offset, 9 AS preferred_hour, 'normal' AS priority, 'pending' AS status, NULL AS technician_email, 'unpaid' AS payment_status, NULL AS payment_method, NULL AS paid_amount, NULL AS paid_days_ago, 0 AS created_days_ago
    UNION ALL SELECT 'DL-26-002', 'linh.nguyen@dienlanh.test', 'Máy giặt', 'Sửa chữa máy giặt', 'Máy giặt cửa trước', 'Máy giặt không xả nước', 'Máy giặt dừng ở bước xả, cần kiểm tra.', 'Phường 3, TP. Trà Vinh', 0, 9, 'high', 'received', 'huy.nguyen@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DL-26-003', 'minh.tran@dienlanh.test', 'Điện dân dụng', 'Sửa chữa điện dân dụng tại nhà', 'Bảng điện phòng khách', 'Kiểm tra aptomat thường xuyên ngắt', 'Aptomat khu vực phòng khách bị ngắt khi sử dụng.', 'Phường 8, TP. Trà Vinh', 0, 10, 'urgent', 'checking', 'bao.pham@dienlanh.test', 'unpaid', NULL, NULL, NULL, 1
    UNION ALL SELECT 'DL-26-004', 'hoa.le@dienlanh.test', 'Tủ lạnh', 'Sửa chữa tủ lạnh', 'Tủ lạnh inverter', 'Tủ lạnh làm lạnh kém', 'Ngăn mát không đủ lạnh, cần kiểm tra.', 'Phường 5, TP. Trà Vinh', 0, 13, 'normal', 'waiting_parts', 'huy.nguyen@dienlanh.test', 'unpaid', NULL, NULL, NULL, 3
    UNION ALL SELECT 'DL-26-005', 'mai.nguyen@dienlanh.test', 'Máy nước nóng', 'Sửa chữa máy nước nóng', 'Máy nước nóng phòng tắm', 'Máy nước nóng không lên nhiệt', 'Thiết bị bật nhưng nước không nóng.', 'Phường 1, TP. Trà Vinh', 0, 15, 'urgent', 'repairing', 'bao.pham@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DL-26-006', 'linh.nguyen@dienlanh.test', 'Máy lạnh', 'Sửa chữa máy lạnh', 'Máy lạnh phòng ngủ', 'Máy lạnh phát tiếng ồn', 'Máy lạnh có tiếng ồn khi khởi động.', 'Phường 3, TP. Trà Vinh', 1, 10, 'high', 'quoted', 'nam.vo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 1
    UNION ALL SELECT 'DL-26-007', 'minh.tran@dienlanh.test', 'Máy giặt', 'Vệ sinh máy giặt', 'Máy giặt cửa trên', 'Vệ sinh lồng giặt định kỳ', 'Lồng giặt có mùi và cặn bám.', 'Phường 8, TP. Trà Vinh', -2, 9, 'normal', 'completed', 'huy.nguyen@dienlanh.test', 'paid', 'transfer', 380000, 1, 4
    UNION ALL SELECT 'DL-26-008', 'hoa.le@dienlanh.test', 'Tủ lạnh', 'Bảo dưỡng tủ lạnh', 'Tủ lạnh gia đình', 'Bảo dưỡng tủ lạnh', 'Tủ lạnh cần vệ sinh và kiểm tra định kỳ.', 'Phường 5, TP. Trà Vinh', -5, 14, 'low', 'completed', 'bao.pham@dienlanh.test', 'paid', 'cash', 275000, 4, 6
    UNION ALL SELECT 'DL-26-009', 'mai.nguyen@dienlanh.test', 'Điện dân dụng', 'Lắp đặt đèn và thiết bị điện', 'Bảng điện nhà bếp', 'Đã hủy lịch khảo sát điện', 'Khách hàng thay đổi kế hoạch, xin hủy yêu cầu.', 'Phường 1, TP. Trà Vinh', -8, 8, 'low', 'cancelled', NULL, 'unpaid', NULL, NULL, NULL, 10
    UNION ALL SELECT 'DL-26-010', 'linh.nguyen@dienlanh.test', 'Thiết bị gia dụng khác', 'Sửa chữa thiết bị gia dụng', 'Máy bơm nước', 'Máy bơm nước chạy yếu', 'Máy bơm hoạt động không ổn định.', 'Phường 3, TP. Trà Vinh', 2, 11, 'normal', 'pending', NULL, 'unpaid', NULL, NULL, NULL, 0
    UNION ALL SELECT 'DL-26-011', 'minh.tran@dienlanh.test', 'Máy lạnh', 'Sửa chữa máy lạnh', 'Máy lạnh phòng khách', 'Máy lạnh chảy nước', 'Nước nhỏ giọt từ dàn lạnh trong nhà.', 'Phường 8, TP. Trà Vinh', 0, 16, 'high', 'repairing', 'nam.vo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DL-26-012', 'hoa.le@dienlanh.test', 'Máy nước nóng', 'Lắp đặt máy nước nóng', 'Máy nước nóng', 'Lắp đặt máy nước nóng mới', 'Khách hàng cần lắp đặt thiết bị tại phòng tắm.', 'Phường 5, TP. Trà Vinh', -12, 9, 'normal', 'completed', 'huy.nguyen@dienlanh.test', 'paid', 'transfer', 350000, 10, 14
    UNION ALL SELECT 'DL-26-013', 'mai.nguyen@dienlanh.test', 'Tủ lạnh', 'Sửa chữa tủ lạnh', 'Tủ lạnh mini', 'Tủ lạnh mini không lạnh', 'Thiết bị không duy trì được nhiệt độ.', 'Phường 1, TP. Trà Vinh', 1, 10, 'normal', 'received', 'bao.pham@dienlanh.test', 'unpaid', NULL, NULL, NULL, 0
    UNION ALL SELECT 'DL-26-014', 'anh.tran@dienlanh.test', 'Máy lạnh', 'Vệ sinh máy lạnh', 'Máy lạnh phòng ngủ', 'Máy lạnh chạy yếu, cần vệ sinh', 'Máy lạnh phòng ngủ làm mát chậm và có bụi ở lưới lọc.', 'Phường 4, TP. Trà Vinh', 1, 9, 'high', 'pending', NULL, 'unpaid', NULL, NULL, NULL, 0
    UNION ALL SELECT 'DL-26-015', 'khang.le@dienlanh.test', 'Tủ lạnh', 'Sửa chữa tủ lạnh mất lạnh', 'Tủ lạnh gia đình', 'Tủ lạnh ngăn mát không lạnh', 'Ngăn mát không đạt nhiệt độ dù máy vẫn hoạt động.', 'Phường 7, TP. Trà Vinh', 0, 14, 'normal', 'received', 'dung.tran@dienlanh.test', 'unpaid', NULL, NULL, NULL, 1
    UNION ALL SELECT 'DL-26-016', 'ha.pham@dienlanh.test', 'Máy giặt', 'Thay linh kiện máy giặt', 'Máy giặt cửa trước', 'Máy giặt rung mạnh khi vắt', 'Máy giặt rung và phát tiếng ồn lớn ở chế độ vắt.', 'Phường 2, TP. Trà Vinh', 1, 10, 'high', 'checking', 'my.le@dienlanh.test', 'unpaid', NULL, NULL, NULL, 0
    UNION ALL SELECT 'DL-26-017', 'viet.dang@dienlanh.test', 'Điện dân dụng', 'Thay ổ cắm và công tắc', 'Bảng điện phòng trọ', 'Ổ cắm có dấu hiệu lỏng', 'Ổ cắm nóng khi sử dụng, cần kiểm tra và thay thế.', 'Phường 1, TP. Trà Vinh', 0, 11, 'urgent', 'repairing', 'phu.pham@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DL-26-018', 'ngan.vo@dienlanh.test', 'Máy nước nóng', 'Kiểm tra rò điện máy nước nóng', 'Máy nước nóng phòng tắm', 'Kiểm tra thiết bị chống giật', 'Khách hàng cần kiểm tra an toàn điện trước khi sử dụng.', 'Phường 5, TP. Trà Vinh', -2, 8, 'urgent', 'completed', 'dung.tran@dienlanh.test', 'paid', 'transfer', 320000, 1, 4
    UNION ALL SELECT 'DL-26-019', 'tung.bui@dienlanh.test', 'Thiết bị gia dụng khác', 'Sửa chữa quạt điện', 'Quạt trần phòng khách', 'Quạt quay chậm và phát tiếng ồn', 'Quạt trần hoạt động yếu, cần kiểm tra động cơ.', 'Phường 6, TP. Trà Vinh', -4, 15, 'normal', 'completed', 'my.le@dienlanh.test', 'paid', 'cash', 240000, 3, 6
    UNION ALL SELECT 'DL-26-020', 'diep.nguyen@dienlanh.test', 'Máy lạnh', 'Lắp đặt máy lạnh', 'Máy lạnh phòng khách', 'Khách hàng đổi lịch lắp đặt', 'Khách hàng xin hủy do chưa sắp xếp được thời gian.', 'Phường 9, TP. Trà Vinh', -1, 9, 'low', 'cancelled', NULL, 'unpaid', NULL, NULL, NULL, 3
) AS d
INNER JOIN users AS customer ON customer.email = d.customer_email
INNER JOIN service_categories AS category ON category.name = d.category_name
INNER JOIN services AS service ON service.category_id = category.id AND service.name = d.service_name
LEFT JOIN devices AS device ON device.customer_id = customer.id
    AND device.name = d.device_name
    AND device.note LIKE 'Thông tin:%'
LEFT JOIN users AS technician_user ON technician_user.email = d.technician_email
LEFT JOIN technicians AS technician ON technician.user_id = technician_user.id
ON DUPLICATE KEY UPDATE
    customer_id = VALUES(customer_id),
    service_id = VALUES(service_id),
    device_id = VALUES(device_id),
    title = VALUES(title),
    description = VALUES(description),
    address = VALUES(address),
    preferred_time = VALUES(preferred_time),
    priority = VALUES(priority),
    status = VALUES(status),
    technician_id = VALUES(technician_id),
    payment_status = VALUES(payment_status),
    payment_method = VALUES(payment_method),
    paid_amount = VALUES(paid_amount),
    paid_at = VALUES(paid_at),
    created_at = VALUES(created_at);

INSERT INTO request_logs (request_id, status, note, changed_by, created_at)
SELECT r.id, 'pending', 'Thông tin: yêu cầu được tạo.', r.customer_id, r.created_at
FROM requests AS r
WHERE r.code LIKE 'DL-26-%';

INSERT INTO request_logs (request_id, status, note, changed_by, created_at)
SELECT r.id, r.status, 'Thông tin: cập nhật trạng thái yêu cầu.',
       COALESCE(technician_user.id, admin_user.id),
       DATE_ADD(r.created_at, INTERVAL 30 MINUTE)
FROM requests AS r
LEFT JOIN technicians AS technician ON technician.id = r.technician_id
LEFT JOIN users AS technician_user ON technician_user.id = technician.user_id
INNER JOIN users AS admin_user ON admin_user.email = 'phuc.nguyen@dienlanh.test'
WHERE r.code LIKE 'DL-26-%' AND r.status <> 'pending';

INSERT INTO schedules (technician_id, request_id, start_time, end_time, note)
SELECT r.technician_id, r.id, r.preferred_time,
       DATE_ADD(r.preferred_time, INTERVAL d.duration_minutes MINUTE),
       'Thông tin: lịch hẹn sửa chữa tại nhà.'
FROM (
    SELECT 'DL-26-002' AS code, 60 AS duration_minutes
    UNION ALL SELECT 'DL-26-003', 90
    UNION ALL SELECT 'DL-26-004', 60
    UNION ALL SELECT 'DL-26-005', 90
    UNION ALL SELECT 'DL-26-006', 90
    UNION ALL SELECT 'DL-26-007', 60
    UNION ALL SELECT 'DL-26-008', 60
    UNION ALL SELECT 'DL-26-011', 90
    UNION ALL SELECT 'DL-26-012', 90
    UNION ALL SELECT 'DL-26-013', 60
    UNION ALL SELECT 'DL-26-015', 90
    UNION ALL SELECT 'DL-26-016', 90
    UNION ALL SELECT 'DL-26-017', 60
    UNION ALL SELECT 'DL-26-018', 60
    UNION ALL SELECT 'DL-26-019', 60
) AS d
INNER JOIN requests AS r ON r.code = d.code
WHERE r.technician_id IS NOT NULL;

INSERT INTO repair_reports (request_id, cause, solution, labor_cost, warranty_months, created_at)
SELECT r.id, d.cause, d.solution, d.labor_cost, d.warranty_months,
       DATE_ADD(r.preferred_time, INTERVAL 2 HOUR)
FROM (
    SELECT 'DL-26-007' AS code, 'Lồng giặt bám cặn sau thời gian sử dụng.' AS cause, 'Vệ sinh lồng giặt và kiểm tra chu trình xả.' AS solution, 180000 AS labor_cost, 1 AS warranty_months
    UNION ALL SELECT 'DL-26-008', 'Dàn lạnh bám bụi, gioăng cửa cần căn chỉnh.', 'Vệ sinh thiết bị và căn chỉnh gioăng cửa.', 150000, 1
    UNION ALL SELECT 'DL-26-012', 'Thiết bị cũ cần thay mới.', 'Lắp đặt máy nước nóng và kiểm tra an toàn điện, nước.', 260000, 6
    UNION ALL SELECT 'DL-26-018', 'Thiết bị chống giật cần được kiểm tra định kỳ.', 'Kiểm tra đường điện, dây tiếp đất và thiết bị chống giật.', 220000, 3
    UNION ALL SELECT 'DL-26-019', 'Động cơ quạt bám bụi và bạc đạn hoạt động kém.', 'Vệ sinh động cơ, thay bạc đạn và kiểm tra tốc độ quay.', 180000, 2
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO report_parts (report_id, part_id, qty, unit_price)
SELECT report.id, part.id, d.qty, part.price
FROM (
    SELECT 'DL-26-007' AS code, 'BOM-XA' AS sku, 1 AS qty
    UNION ALL SELECT 'DL-26-008', 'RELAY', 1
    UNION ALL SELECT 'DL-26-012', 'DAY-DIEN', 5
    UNION ALL SELECT 'DL-26-018', 'CB-DIEN', 1
    UNION ALL SELECT 'DL-26-019', 'TU-DIEN', 1
) AS d
INNER JOIN requests AS r ON r.code = d.code
INNER JOIN repair_reports AS report ON report.request_id = r.id
INNER JOIN parts AS part ON part.sku = d.sku;

INSERT INTO quotes (request_id, total_amount, status, created_at)
SELECT r.id, d.total_amount, d.status, DATE_ADD(r.created_at, INTERVAL 1 DAY)
FROM (
    SELECT 'DL-26-006' AS code, 1250000 AS total_amount, 'sent' AS status
    UNION ALL SELECT 'DL-26-007', 380000, 'accepted'
    UNION ALL SELECT 'DL-26-008', 275000, 'accepted'
    UNION ALL SELECT 'DL-26-012', 350000, 'accepted'
    UNION ALL SELECT 'DL-26-018', 320000, 'accepted'
    UNION ALL SELECT 'DL-26-019', 240000, 'accepted'
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO reviews (request_id, customer_id, rating, comment, created_at)
SELECT r.id, r.customer_id, d.rating, d.comment, DATE_ADD(r.preferred_time, INTERVAL 1 DAY)
FROM (
    SELECT 'DL-26-007' AS code, 5 AS rating, 'Kỹ thuật viên làm việc cẩn thận, thiết bị hoạt động tốt.' AS comment
    UNION ALL SELECT 'DL-26-008', 4, 'Được tư vấn rõ ràng và đúng hẹn.'
    UNION ALL SELECT 'DL-26-012', 5, 'Lắp đặt gọn gàng, hướng dẫn sử dụng đầy đủ.'
    UNION ALL SELECT 'DL-26-018', 5, 'Kỹ thuật viên kiểm tra cẩn thận và hướng dẫn an toàn rõ ràng.'
    UNION ALL SELECT 'DL-26-019', 4, 'Quạt hoạt động ổn định hơn sau khi sửa chữa.'
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'open', NOW(), NOW(), NOW()
FROM users WHERE email = 'mai.nguyen@dienlanh.test';
SET @seed_open_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_open_conversation_id, id, 'Tôi muốn hỏi tình trạng yêu cầu vệ sinh máy lạnh.',
       DATE_SUB(NOW(), INTERVAL 18 MINUTE), NULL
FROM users WHERE email = 'mai.nguyen@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_open_conversation_id, id, 'Chúng tôi đã tiếp nhận, kỹ thuật viên sẽ cập nhật tiến độ trong hệ thống.',
       DATE_SUB(NOW(), INTERVAL 12 MINUTE), NOW()
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_open_conversation_id, id, 'Cảm ơn, tôi sẽ theo dõi trong mục yêu cầu của tôi.',
       DATE_SUB(NOW(), INTERVAL 5 MINUTE), NULL
FROM users WHERE email = 'mai.nguyen@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'closed', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'linh.nguyen@dienlanh.test';
SET @seed_closed_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_closed_conversation_id, id, 'Tôi đã nhận được báo giá, xin cảm ơn.',
       DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'linh.nguyen@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_closed_conversation_id, id, 'Rất vui được hỗ trợ quý khách.',
       DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'open', DATE_SUB(NOW(), INTERVAL 18 MINUTE), DATE_SUB(NOW(), INTERVAL 30 MINUTE), DATE_SUB(NOW(), INTERVAL 18 MINUTE)
FROM users WHERE email = 'anh.tran@dienlanh.test';
SET @seed_anh_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_anh_conversation_id, id, 'Máy lạnh nhà tôi chạy nhưng phòng chưa mát, nhờ tư vấn giúp.',
       DATE_SUB(NOW(), INTERVAL 30 MINUTE), NULL
FROM users WHERE email = 'anh.tran@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_anh_conversation_id, id, 'Bộ phận kỹ thuật đã nhận thông tin và sẽ liên hệ xác nhận lịch.',
       DATE_SUB(NOW(), INTERVAL 18 MINUTE), NOW()
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'open', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 5 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR)
FROM users WHERE email = 'khang.le@dienlanh.test';
SET @seed_khang_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_khang_conversation_id, id, 'Tôi muốn hỏi thời gian kiểm tra tủ lạnh trong hôm nay.',
       DATE_SUB(NOW(), INTERVAL 5 HOUR), NULL
FROM users WHERE email = 'khang.le@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_khang_conversation_id, id, 'Kỹ thuật viên dự kiến liên hệ để thống nhất khung giờ phù hợp.',
       DATE_SUB(NOW(), INTERVAL 2 HOUR), NOW()
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'closed', DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM users WHERE email = 'ha.pham@dienlanh.test';
SET @seed_ha_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_ha_conversation_id, id, 'Máy giặt đã hoạt động bình thường sau khi thay linh kiện.',
       DATE_SUB(NOW(), INTERVAL 4 DAY), DATE_SUB(NOW(), INTERVAL 4 DAY)
FROM users WHERE email = 'ha.pham@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_ha_conversation_id, id, 'Cảm ơn quý khách đã xác nhận hoàn thành dịch vụ.',
       DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY)
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'open', DATE_SUB(NOW(), INTERVAL 45 MINUTE), DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 45 MINUTE)
FROM users WHERE email = 'viet.dang@dienlanh.test';
SET @seed_viet_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_viet_conversation_id, id, 'Ổ cắm có mùi khét nhẹ, tôi đã ngắt thiết bị khỏi nguồn điện.',
       DATE_SUB(NOW(), INTERVAL 90 MINUTE), NULL
FROM users WHERE email = 'viet.dang@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_viet_conversation_id, id, 'Anh/chị vui lòng giữ nguồn điện ngắt, kỹ thuật viên sẽ ưu tiên liên hệ.',
       DATE_SUB(NOW(), INTERVAL 45 MINUTE), NOW()
FROM users WHERE email = 'phu.pham@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'closed', DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)
FROM users WHERE email = 'ngan.vo@dienlanh.test';
SET @seed_ngan_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_ngan_conversation_id, id, 'Thiết bị chống giật đã được kiểm tra, cảm ơn kỹ thuật viên.',
       DATE_SUB(NOW(), INTERVAL 7 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)
FROM users WHERE email = 'ngan.vo@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @seed_ngan_conversation_id, id, 'Rất vui được hỗ trợ, quý khách vui lòng kiểm tra thiết bị định kỳ.',
       DATE_SUB(NOW(), INTERVAL 6 DAY), DATE_SUB(NOW(), INTERVAL 6 DAY)
FROM users WHERE email = 'phuc.nguyen@dienlanh.test';

INSERT INTO activity_logs (
    actor_user_id, actor_name, actor_role, event_label, route_path,
    http_method, response_code, created_at
)
SELECT u.id, u.full_name, u.role, d.event_label, d.route_path,
       d.http_method, d.response_code, DATE_SUB(NOW(), INTERVAL d.minutes_ago MINUTE)
FROM (
    SELECT 'anh.tran@dienlanh.test' AS email, 'Dữ liệu mẫu: Tạo yêu cầu sửa chữa' AS event_label, '/request/store' AS route_path, 'POST' AS http_method, 302 AS response_code, 15 AS minutes_ago
    UNION ALL SELECT 'khang.le@dienlanh.test', 'Dữ liệu mẫu: Xem yêu cầu sửa chữa', '/request/mine', 'GET', 200, 35
    UNION ALL SELECT 'ha.pham@dienlanh.test', 'Dữ liệu mẫu: Gửi đánh giá', '/request/review', 'POST', 302, 70
    UNION ALL SELECT 'viet.dang@dienlanh.test', 'Dữ liệu mẫu: Tạo yêu cầu sửa chữa', '/request/store', 'POST', 302, 110
    UNION ALL SELECT 'ngan.vo@dienlanh.test', 'Dữ liệu mẫu: Xác nhận hoàn thành', '/request/confirmCompletion', 'POST', 302, 180
    UNION ALL SELECT 'tung.bui@dienlanh.test', 'Dữ liệu mẫu: Hủy yêu cầu sửa chữa', '/request/cancel', 'POST', 302, 240
    UNION ALL SELECT 'diep.nguyen@dienlanh.test', 'Dữ liệu mẫu: Xem thiết bị', '/device/index', 'GET', 200, 360
    UNION ALL SELECT 'phuc.nguyen@dienlanh.test', 'Dữ liệu mẫu: Phân công kỹ thuật viên', '/admin/requestDetail/15', 'POST', 302, 420
    UNION ALL SELECT 'phuc.nguyen@dienlanh.test', 'Dữ liệu mẫu: Cập nhật dịch vụ', '/admin/services', 'POST', 302, 540
    UNION ALL SELECT 'phuc.nguyen@dienlanh.test', 'Dữ liệu mẫu: Cập nhật linh kiện', '/admin/parts', 'POST', 302, 660
    UNION ALL SELECT 'huy.nguyen@dienlanh.test', 'Dữ liệu mẫu: Cập nhật trạng thái yêu cầu', '/technician/updateStatus', 'POST', 302, 780
    UNION ALL SELECT 'my.le@dienlanh.test', 'Dữ liệu mẫu: Cập nhật lịch làm việc', '/technician/schedule', 'POST', 302, 900
    UNION ALL SELECT 'phu.pham@dienlanh.test', 'Dữ liệu mẫu: Cập nhật hồ sơ kỹ thuật viên', '/technician/profile', 'POST', 302, 1080
    UNION ALL SELECT 'phuc.nguyen@dienlanh.test', 'Dữ liệu mẫu: Trả lời hỗ trợ khách hàng', '/admin/support', 'POST', 302, 1260
    UNION ALL SELECT 'phuc.nguyen@dienlanh.test', 'Dữ liệu mẫu: Xem báo cáo doanh thu', '/admin/reports', 'GET', 200, 1440
) AS d
INNER JOIN users AS u ON u.email = d.email;

COMMIT;
