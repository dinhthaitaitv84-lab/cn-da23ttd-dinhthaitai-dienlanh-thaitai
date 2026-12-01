USE dienlanh_db;
SET NAMES utf8mb4;
SET time_zone = '+07:00';

START TRANSACTION;

UPDATE users
SET full_name = CASE email
        WHEN 'admin.demo@dienlanh.test' THEN 'Nguyễn Hoàng Phúc'
        WHEN 'khachhang.demo@dienlanh.test' THEN 'Nguyễn Hoàng Mai'
        WHEN 'kythuat.demo@dienlanh.test' THEN 'Nguyễn Văn Huy'
        ELSE full_name
    END,
    email = CASE email
        WHEN 'admin.demo@dienlanh.test' THEN 'phuc.nguyen@dienlanh.test'
        WHEN 'khachhang.demo@dienlanh.test' THEN 'mai.nguyen@dienlanh.test'
        WHEN 'linh.demo@dienlanh.test' THEN 'linh.nguyen@dienlanh.test'
        WHEN 'minh.demo@dienlanh.test' THEN 'minh.tran@dienlanh.test'
        WHEN 'hoa.demo@dienlanh.test' THEN 'hoa.le@dienlanh.test'
        WHEN 'kythuat.demo@dienlanh.test' THEN 'huy.nguyen@dienlanh.test'
        WHEN 'bao.tech.demo@dienlanh.test' THEN 'bao.pham@dienlanh.test'
        WHEN 'nam.tech.demo@dienlanh.test' THEN 'nam.vo@dienlanh.test'
        ELSE email
    END
WHERE email IN (
    'admin.demo@dienlanh.test',
    'khachhang.demo@dienlanh.test',
    'linh.demo@dienlanh.test',
    'minh.demo@dienlanh.test',
    'hoa.demo@dienlanh.test',
    'kythuat.demo@dienlanh.test',
    'bao.tech.demo@dienlanh.test',
    'nam.tech.demo@dienlanh.test'
);

UPDATE requests
SET code = REPLACE(code, 'DEMO-26-', 'DL-26-')
WHERE code LIKE 'DEMO-26-%';

UPDATE request_logs
SET note = REPLACE(note, 'Dữ liệu mẫu:', 'Thông tin:')
WHERE note LIKE '%Dữ liệu mẫu%' OR LOWER(note) LIKE '%demo%';

UPDATE request_logs
SET note = REPLACE(note, 'Kỹ thuật viên mẫu', 'Nguyễn Văn Huy')
WHERE note LIKE '%Kỹ thuật viên mẫu%';

UPDATE devices
SET note = 'Thông tin: thiết bị đăng ký tại nhà.'
WHERE note LIKE 'Dữ liệu mẫu:%';

UPDATE schedules
SET note = 'Thông tin: lịch hẹn sửa chữa tại nhà.'
WHERE note LIKE 'Dữ liệu mẫu:%';

UPDATE support_messages
SET message = REPLACE(message, 'Dữ liệu mẫu: ', '')
WHERE message LIKE 'Dữ liệu mẫu:%';

UPDATE activity_logs AS log_entry
INNER JOIN users AS account ON account.id = log_entry.actor_user_id
SET log_entry.actor_name = account.full_name
WHERE account.email IN (
    'phuc.nguyen@dienlanh.test',
    'mai.nguyen@dienlanh.test',
    'linh.nguyen@dienlanh.test',
    'minh.tran@dienlanh.test',
    'hoa.le@dienlanh.test',
    'huy.nguyen@dienlanh.test',
    'bao.pham@dienlanh.test',
    'nam.vo@dienlanh.test'
);

COMMIT;
