USE dienlanh_db;

START TRANSACTION;

INSERT INTO users (full_name, email, phone, password, role, address, status)
VALUES (
    'Khách hàng mẫu',
    'khachhang.demo@dienlanh.test',
    '0900000001',
    '$2y$10$BsflqdcWw4psVWBGu7c4g.6X7NaLUef.Qz3gPbESbv4vsngFbXc4W',
    'customer',
    'Phường 1, TP. Trà Vinh',
    1
)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    phone = VALUES(phone),
    password = VALUES(password),
    role = 'customer',
    address = VALUES(address),
    status = 1;

INSERT INTO users (full_name, email, phone, password, role, address, status)
VALUES (
    'Kỹ thuật viên mẫu',
    'kythuat.demo@dienlanh.test',
    '0900000002',
    '$2y$10$PEb4sxDuVxZ3GQ/Fgq3FgOwUouZns7Nq/4yMMyLeg3f7yLggZTLBm',
    'technician',
    'Phường 2, TP. Trà Vinh',
    1
)
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    phone = VALUES(phone),
    password = VALUES(password),
    role = 'technician',
    address = VALUES(address),
    status = 1;

INSERT INTO technicians (user_id, specialty, experience_years, status)
SELECT id, 'Điện dân dụng, máy lạnh', 3, 'available'
FROM users
WHERE email = 'kythuat.demo@dienlanh.test'
ON DUPLICATE KEY UPDATE
    specialty = VALUES(specialty),
    experience_years = VALUES(experience_years),
    status = 'available';

COMMIT;
