-- Dữ liệu thử nghiệm local, chạy sau setup/database.sql và các migration.
-- Có thể chạy lại; làm mới tài khoản/catalog mẫu và các bản ghi DEMO-26 hoặc ghi chú "Dữ liệu mẫu:".
USE dienlanh_db;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

START TRANSACTION;

DELETE FROM support_conversations
WHERE id IN (
    SELECT conversation_id
    FROM support_messages
    WHERE message LIKE 'Dữ liệu mẫu:%'
);

DELETE FROM schedules WHERE note LIKE 'Dữ liệu mẫu:%';
DELETE FROM requests WHERE code LIKE 'DEMO-26-%';
DELETE FROM devices WHERE note LIKE 'Dữ liệu mẫu:%';

INSERT INTO users (full_name, email, phone, password, role, address, status)
VALUES
    ('Quản trị viên mẫu', 'admin.demo@dienlanh.test', '0900000000',
     '$2y$10$vlZjxrGfDA13rP.FmPYdOOILfTviWKDMzzxTwwea0SDr178giOI7a',
     'admin', 'TP. Trà Vinh', 1),
    ('Khách hàng mẫu', 'khachhang.demo@dienlanh.test', '0900000001',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 1, TP. Trà Vinh', 1),
    ('Nguyễn Thị Linh', 'linh.demo@dienlanh.test', '0900000003',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 3, TP. Trà Vinh', 1),
    ('Trần Minh', 'minh.demo@dienlanh.test', '0900000004',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 8, TP. Trà Vinh', 1),
    ('Lê Thị Hoa', 'hoa.demo@dienlanh.test', '0900000005',
     '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
     'customer', 'Phường 5, TP. Trà Vinh', 1),
    ('Kỹ thuật viên mẫu', 'kythuat.demo@dienlanh.test', '0900000002',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 2, TP. Trà Vinh', 1),
    ('Phạm Quốc Bảo', 'bao.tech.demo@dienlanh.test', '0900000006',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 6, TP. Trà Vinh', 1),
    ('Võ Thành Nam', 'nam.tech.demo@dienlanh.test', '0900000007',
     '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
     'technician', 'Phường 9, TP. Trà Vinh', 1)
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
    SELECT 'kythuat.demo@dienlanh.test' AS email, 'Điện dân dụng, máy lạnh' AS specialty, 5 AS experience_years, 'available' AS status
    UNION ALL SELECT 'bao.tech.demo@dienlanh.test', 'Máy giặt, tủ lạnh', 4, 'busy'
    UNION ALL SELECT 'nam.tech.demo@dienlanh.test', 'Máy nước nóng, thiết bị gia dụng', 3, 'available'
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
    ('Relay', 'RELAY', 'cái', 125000, 25, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    unit = VALUES(unit),
    price = VALUES(price),
    stock_qty = VALUES(stock_qty),
    status = 1;

INSERT INTO devices (customer_id, category_id, name, brand, model, note)
SELECT u.id, c.id, d.name, d.brand, d.model, 'Dữ liệu mẫu: thiết bị phục vụ kiểm thử.'
FROM (
    SELECT 'khachhang.demo@dienlanh.test' AS email, 'Máy lạnh phòng khách' AS name, 'Daikin' AS brand, 'FTKC25' AS model, 'Máy lạnh' AS category_name
    UNION ALL SELECT 'khachhang.demo@dienlanh.test', 'Máy nước nóng phòng tắm', 'Panasonic', 'DH-4RP1', 'Máy nước nóng'
    UNION ALL SELECT 'khachhang.demo@dienlanh.test', 'Tủ lạnh mini', 'Aqua', 'AQR-95', 'Tủ lạnh'
    UNION ALL SELECT 'khachhang.demo@dienlanh.test', 'Bảng điện nhà bếp', 'Schneider', 'HOME-02', 'Điện dân dụng'
    UNION ALL SELECT 'linh.demo@dienlanh.test', 'Máy giặt cửa trước', 'Electrolux', 'EWF1024', 'Máy giặt'
    UNION ALL SELECT 'linh.demo@dienlanh.test', 'Máy lạnh phòng ngủ', 'LG', 'V10API', 'Máy lạnh'
    UNION ALL SELECT 'linh.demo@dienlanh.test', 'Máy bơm nước', 'Panasonic', 'GP-200', 'Thiết bị gia dụng khác'
    UNION ALL SELECT 'minh.demo@dienlanh.test', 'Bảng điện phòng khách', 'Schneider', 'HOME-01', 'Điện dân dụng'
    UNION ALL SELECT 'minh.demo@dienlanh.test', 'Máy giặt cửa trên', 'Toshiba', 'AW-DUK', 'Máy giặt'
    UNION ALL SELECT 'minh.demo@dienlanh.test', 'Máy lạnh phòng khách', 'Daikin', 'FTKY35', 'Máy lạnh'
    UNION ALL SELECT 'hoa.demo@dienlanh.test', 'Tủ lạnh inverter', 'Samsung', 'RT38', 'Tủ lạnh'
    UNION ALL SELECT 'hoa.demo@dienlanh.test', 'Tủ lạnh gia đình', 'Panasonic', 'NR-BX', 'Tủ lạnh'
    UNION ALL SELECT 'hoa.demo@dienlanh.test', 'Máy nước nóng', 'Ariston', 'AN2', 'Máy nước nóng'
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
    SELECT 'DEMO-26-001' AS code, 'khachhang.demo@dienlanh.test' AS customer_email, 'Máy lạnh' AS category_name, 'Vệ sinh máy lạnh' AS service_name, 'Máy lạnh phòng khách' AS device_name, 'Vệ sinh máy lạnh phòng khách' AS title, 'Máy lạnh hoạt động yếu, cần vệ sinh và kiểm tra.' AS description, 'Phường 1, TP. Trà Vinh' AS address, 1 AS preferred_offset, 9 AS preferred_hour, 'normal' AS priority, 'pending' AS status, NULL AS technician_email, 'unpaid' AS payment_status, NULL AS payment_method, NULL AS paid_amount, NULL AS paid_days_ago, 0 AS created_days_ago
    UNION ALL SELECT 'DEMO-26-002', 'linh.demo@dienlanh.test', 'Máy giặt', 'Sửa chữa máy giặt', 'Máy giặt cửa trước', 'Máy giặt không xả nước', 'Máy giặt dừng ở bước xả, cần kiểm tra.', 'Phường 3, TP. Trà Vinh', 0, 9, 'high', 'received', 'kythuat.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DEMO-26-003', 'minh.demo@dienlanh.test', 'Điện dân dụng', 'Sửa chữa điện dân dụng tại nhà', 'Bảng điện phòng khách', 'Kiểm tra aptomat thường xuyên ngắt', 'Aptomat khu vực phòng khách bị ngắt khi sử dụng.', 'Phường 8, TP. Trà Vinh', 0, 10, 'urgent', 'checking', 'bao.tech.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 1
    UNION ALL SELECT 'DEMO-26-004', 'hoa.demo@dienlanh.test', 'Tủ lạnh', 'Sửa chữa tủ lạnh', 'Tủ lạnh inverter', 'Tủ lạnh làm lạnh kém', 'Ngăn mát không đủ lạnh, cần kiểm tra.', 'Phường 5, TP. Trà Vinh', 0, 13, 'normal', 'waiting_parts', 'kythuat.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 3
    UNION ALL SELECT 'DEMO-26-005', 'khachhang.demo@dienlanh.test', 'Máy nước nóng', 'Sửa chữa máy nước nóng', 'Máy nước nóng phòng tắm', 'Máy nước nóng không lên nhiệt', 'Thiết bị bật nhưng nước không nóng.', 'Phường 1, TP. Trà Vinh', 0, 15, 'urgent', 'repairing', 'bao.tech.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DEMO-26-006', 'linh.demo@dienlanh.test', 'Máy lạnh', 'Sửa chữa máy lạnh', 'Máy lạnh phòng ngủ', 'Máy lạnh phát tiếng ồn', 'Máy lạnh có tiếng ồn khi khởi động.', 'Phường 3, TP. Trà Vinh', 1, 10, 'high', 'quoted', 'nam.tech.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 1
    UNION ALL SELECT 'DEMO-26-007', 'minh.demo@dienlanh.test', 'Máy giặt', 'Vệ sinh máy giặt', 'Máy giặt cửa trên', 'Vệ sinh lồng giặt định kỳ', 'Lồng giặt có mùi và cặn bám.', 'Phường 8, TP. Trà Vinh', -2, 9, 'normal', 'completed', 'kythuat.demo@dienlanh.test', 'paid', 'transfer', 380000, 1, 4
    UNION ALL SELECT 'DEMO-26-008', 'hoa.demo@dienlanh.test', 'Tủ lạnh', 'Bảo dưỡng tủ lạnh', 'Tủ lạnh gia đình', 'Bảo dưỡng tủ lạnh', 'Tủ lạnh cần vệ sinh và kiểm tra định kỳ.', 'Phường 5, TP. Trà Vinh', -5, 14, 'low', 'completed', 'bao.tech.demo@dienlanh.test', 'paid', 'cash', 275000, 4, 6
    UNION ALL SELECT 'DEMO-26-009', 'khachhang.demo@dienlanh.test', 'Điện dân dụng', 'Lắp đặt đèn và thiết bị điện', 'Bảng điện nhà bếp', 'Đã hủy lịch khảo sát điện', 'Khách hàng thay đổi kế hoạch, xin hủy yêu cầu.', 'Phường 1, TP. Trà Vinh', -8, 8, 'low', 'cancelled', NULL, 'unpaid', NULL, NULL, NULL, 10
    UNION ALL SELECT 'DEMO-26-010', 'linh.demo@dienlanh.test', 'Thiết bị gia dụng khác', 'Sửa chữa thiết bị gia dụng', 'Máy bơm nước', 'Máy bơm nước chạy yếu', 'Máy bơm hoạt động không ổn định.', 'Phường 3, TP. Trà Vinh', 2, 11, 'normal', 'pending', NULL, 'unpaid', NULL, NULL, NULL, 0
    UNION ALL SELECT 'DEMO-26-011', 'minh.demo@dienlanh.test', 'Máy lạnh', 'Sửa chữa máy lạnh', 'Máy lạnh phòng khách', 'Máy lạnh chảy nước', 'Nước nhỏ giọt từ dàn lạnh trong nhà.', 'Phường 8, TP. Trà Vinh', 0, 16, 'high', 'repairing', 'nam.tech.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 2
    UNION ALL SELECT 'DEMO-26-012', 'hoa.demo@dienlanh.test', 'Máy nước nóng', 'Lắp đặt máy nước nóng', 'Máy nước nóng', 'Lắp đặt máy nước nóng mới', 'Khách hàng cần lắp đặt thiết bị tại phòng tắm.', 'Phường 5, TP. Trà Vinh', -12, 9, 'normal', 'completed', 'kythuat.demo@dienlanh.test', 'paid', 'transfer', 350000, 10, 14
    UNION ALL SELECT 'DEMO-26-013', 'khachhang.demo@dienlanh.test', 'Tủ lạnh', 'Sửa chữa tủ lạnh', 'Tủ lạnh mini', 'Tủ lạnh mini không lạnh', 'Thiết bị không duy trì được nhiệt độ.', 'Phường 1, TP. Trà Vinh', 1, 10, 'normal', 'received', 'bao.tech.demo@dienlanh.test', 'unpaid', NULL, NULL, NULL, 0
) AS d
INNER JOIN users AS customer ON customer.email = d.customer_email
INNER JOIN service_categories AS category ON category.name = d.category_name
INNER JOIN services AS service ON service.category_id = category.id AND service.name = d.service_name
LEFT JOIN devices AS device ON device.customer_id = customer.id
    AND device.name = d.device_name
    AND device.note LIKE 'Dữ liệu mẫu:%'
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
SELECT r.id, 'pending', 'Dữ liệu mẫu: yêu cầu được tạo.', r.customer_id, r.created_at
FROM requests AS r
WHERE r.code LIKE 'DEMO-26-%';

INSERT INTO request_logs (request_id, status, note, changed_by, created_at)
SELECT r.id, r.status, 'Dữ liệu mẫu: cập nhật trạng thái yêu cầu.',
       COALESCE(technician_user.id, admin_user.id),
       DATE_ADD(r.created_at, INTERVAL 30 MINUTE)
FROM requests AS r
LEFT JOIN technicians AS technician ON technician.id = r.technician_id
LEFT JOIN users AS technician_user ON technician_user.id = technician.user_id
INNER JOIN users AS admin_user ON admin_user.email = 'admin.demo@dienlanh.test'
WHERE r.code LIKE 'DEMO-26-%' AND r.status <> 'pending';

INSERT INTO schedules (technician_id, request_id, start_time, end_time, note)
SELECT r.technician_id, r.id, r.preferred_time,
       DATE_ADD(r.preferred_time, INTERVAL d.duration_minutes MINUTE),
       'Dữ liệu mẫu: lịch hẹn kiểm thử.'
FROM (
    SELECT 'DEMO-26-002' AS code, 60 AS duration_minutes
    UNION ALL SELECT 'DEMO-26-003', 90
    UNION ALL SELECT 'DEMO-26-004', 60
    UNION ALL SELECT 'DEMO-26-005', 90
    UNION ALL SELECT 'DEMO-26-006', 90
    UNION ALL SELECT 'DEMO-26-007', 60
    UNION ALL SELECT 'DEMO-26-008', 60
    UNION ALL SELECT 'DEMO-26-011', 90
    UNION ALL SELECT 'DEMO-26-012', 90
    UNION ALL SELECT 'DEMO-26-013', 60
) AS d
INNER JOIN requests AS r ON r.code = d.code
WHERE r.technician_id IS NOT NULL;

INSERT INTO repair_reports (request_id, cause, solution, labor_cost, warranty_months, created_at)
SELECT r.id, d.cause, d.solution, d.labor_cost, d.warranty_months,
       DATE_ADD(r.preferred_time, INTERVAL 2 HOUR)
FROM (
    SELECT 'DEMO-26-007' AS code, 'Lồng giặt bám cặn sau thời gian sử dụng.' AS cause, 'Vệ sinh lồng giặt và kiểm tra chu trình xả.' AS solution, 180000 AS labor_cost, 1 AS warranty_months
    UNION ALL SELECT 'DEMO-26-008', 'Dàn lạnh bám bụi, gioăng cửa cần căn chỉnh.', 'Vệ sinh thiết bị và căn chỉnh gioăng cửa.', 150000, 1
    UNION ALL SELECT 'DEMO-26-012', 'Thiết bị cũ cần thay mới.', 'Lắp đặt máy nước nóng và kiểm tra an toàn điện, nước.', 260000, 6
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO report_parts (report_id, part_id, qty, unit_price)
SELECT report.id, part.id, d.qty, part.price
FROM (
    SELECT 'DEMO-26-007' AS code, 'BOM-XA' AS sku, 1 AS qty
    UNION ALL SELECT 'DEMO-26-008', 'RELAY', 1
    UNION ALL SELECT 'DEMO-26-012', 'DAY-DIEN', 5
) AS d
INNER JOIN requests AS r ON r.code = d.code
INNER JOIN repair_reports AS report ON report.request_id = r.id
INNER JOIN parts AS part ON part.sku = d.sku;

INSERT INTO quotes (request_id, total_amount, status, created_at)
SELECT r.id, d.total_amount, d.status, DATE_ADD(r.created_at, INTERVAL 1 DAY)
FROM (
    SELECT 'DEMO-26-006' AS code, 1250000 AS total_amount, 'sent' AS status
    UNION ALL SELECT 'DEMO-26-007', 380000, 'accepted'
    UNION ALL SELECT 'DEMO-26-008', 275000, 'accepted'
    UNION ALL SELECT 'DEMO-26-012', 350000, 'accepted'
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO reviews (request_id, customer_id, rating, comment, created_at)
SELECT r.id, r.customer_id, d.rating, d.comment, DATE_ADD(r.preferred_time, INTERVAL 1 DAY)
FROM (
    SELECT 'DEMO-26-007' AS code, 5 AS rating, 'Kỹ thuật viên làm việc cẩn thận, thiết bị hoạt động tốt.' AS comment
    UNION ALL SELECT 'DEMO-26-008', 4, 'Được tư vấn rõ ràng và đúng hẹn.'
    UNION ALL SELECT 'DEMO-26-012', 5, 'Lắp đặt gọn gàng, hướng dẫn sử dụng đầy đủ.'
) AS d
INNER JOIN requests AS r ON r.code = d.code;

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'open', NOW(), NOW(), NOW()
FROM users WHERE email = 'khachhang.demo@dienlanh.test';
SET @demo_open_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @demo_open_conversation_id, id, 'Dữ liệu mẫu: Tôi muốn hỏi tình trạng yêu cầu sửa máy lạnh.',
       DATE_SUB(NOW(), INTERVAL 18 MINUTE), NULL
FROM users WHERE email = 'khachhang.demo@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @demo_open_conversation_id, id, 'Dữ liệu mẫu: Chúng tôi đã tiếp nhận, kỹ thuật viên sẽ cập nhật tiến độ trong hệ thống.',
       DATE_SUB(NOW(), INTERVAL 12 MINUTE), NOW()
FROM users WHERE email = 'admin.demo@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @demo_open_conversation_id, id, 'Dữ liệu mẫu: Cảm ơn, tôi sẽ theo dõi trong mục yêu cầu của tôi.',
       DATE_SUB(NOW(), INTERVAL 5 MINUTE), NULL
FROM users WHERE email = 'khachhang.demo@dienlanh.test';

INSERT INTO support_conversations (customer_id, status, last_message_at, created_at, updated_at)
SELECT id, 'closed', DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 3 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'linh.demo@dienlanh.test';
SET @demo_closed_conversation_id = LAST_INSERT_ID();

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @demo_closed_conversation_id, id, 'Dữ liệu mẫu: Tôi đã nhận được báo giá, xin cảm ơn.',
       DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'linh.demo@dienlanh.test';

INSERT INTO support_messages (conversation_id, sender_id, message, created_at, read_at)
SELECT @demo_closed_conversation_id, id, 'Dữ liệu mẫu: Rất vui được hỗ trợ quý khách.',
       DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 2 DAY)
FROM users WHERE email = 'admin.demo@dienlanh.test';

COMMIT;
