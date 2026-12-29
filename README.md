# ĐỒ ÁN CHUYÊN NGÀNH

## Website quản lý dịch vụ sửa chữa điện, điện lạnh tại nhà

| Thông tin | Nội dung |
| --- | --- |
| Người thực hiện | Đinh Thái Tài |
| MSSV | 110123170 |
| Lớp | DA23TTD |
| Email | dinhthaitaitv84@gmail.com |
| Điện thoại | 0355527497 |
| Giảng viên hướng dẫn | ThS. Dương Ngọc Vân Khanh |
| Website chạy thử | <https://dienlanhtainha.wuaze.com/> |

## 1. Giới thiệu

Đề tài xây dựng một ứng dụng web hỗ trợ tiếp nhận và quản lý dịch vụ sửa chữa điện, điện lạnh tại nhà. Hệ thống kết nối khách hàng, kỹ thuật viên và quản trị viên trong quy trình từ chọn dịch vụ, gửi yêu cầu, phân công xử lý đến cập nhật kết quả và đánh giá.

Ứng dụng hướng đến việc thay thế các thao tác tiếp nhận, theo dõi thủ công bằng một quy trình tập trung; giúp khách hàng tra cứu tiến độ, kỹ thuật viên quản lý công việc và quản trị viên theo dõi hoạt động dịch vụ.

## 2. Mục tiêu và phạm vi

- Xây dựng website giao diện tiếng Việt, responsive trên máy tính và thiết bị di động.
- Quản lý danh mục, dịch vụ, khách hàng, kỹ thuật viên, yêu cầu sửa chữa, lịch làm việc và vật tư.
- Hỗ trợ theo dõi tiến độ xử lý, báo giá, báo cáo sửa chữa và đánh giá sau dịch vụ.
- Hỗ trợ tiếp nhận đơn qua hotline và theo dõi đơn bằng liên kết.
- Với đơn hotline, chỉ chia sẻ vị trí khi khách hàng và kỹ thuật viên đồng ý; khoảng cách đường thẳng và phụ phí được tính dựa trên dữ liệu vị trí đã chia sẻ. Khoảng cách này không phải quãng đường di chuyển thực tế.

## 3. Đối tượng sử dụng và chức năng

### Khách hàng

- Đăng ký, đăng nhập và cập nhật hồ sơ cá nhân.
- Xem dịch vụ theo nhóm, quản lý thiết bị và gửi yêu cầu sửa chữa.
- Theo dõi lịch sử, trạng thái yêu cầu; xem và phản hồi báo giá.
- Đánh giá dịch vụ sau khi hoàn tất và trao đổi với bộ phận hỗ trợ.

### Kỹ thuật viên

- Xem công việc được phân công, lịch làm việc và thông tin yêu cầu.
- Cập nhật tiến độ, lập báo cáo sửa chữa, ghi nhận vật tư và báo giá.
- Với đơn hotline, có thể chia sẻ vị trí trong quá trình di chuyển sau khi cấp quyền định vị.

### Quản trị viên

- Quản lý tài khoản, khách hàng, kỹ thuật viên, nhóm dịch vụ và dịch vụ.
- Tiếp nhận, phân công và theo dõi yêu cầu; quản lý đơn hotline.
- Quản lý vật tư, lịch làm việc, hỗ trợ khách hàng, đánh giá và nhật ký hoạt động.
- Xem các báo cáo về dịch vụ, vật tư, kỹ thuật viên và trạng thái yêu cầu.

## 4. Công nghệ sử dụng

| Thành phần | Công nghệ |
| --- | --- |
| Giao diện | HTML, CSS, JavaScript thuần |
| Máy chủ | PHP 7.4 trở lên, mô hình MVC tự triển khai |
| Cơ sở dữ liệu | MySQL hoặc MariaDB |
| Kết nối dữ liệu | PDO và câu lệnh chuẩn bị |
| Môi trường phát triển | Apache, PHP và MySQL qua XAMPP |

Dự án không yêu cầu Composer hoặc thư viện PHP bên ngoài.

## 5. Kiến trúc và cấu trúc thư mục

`scr/index.php` là front controller, tiếp nhận URL và chuyển yêu cầu đến controller tương ứng. Controller xử lý nghiệp vụ, model thao tác dữ liệu qua PDO, view hiển thị giao diện và dùng layout chung.

```text
scr/
├── app/
│   ├── controllers/   # Điều phối yêu cầu và nghiệp vụ
│   ├── helpers/       # Các tiện ích dùng chung
│   ├── models/        # Truy vấn và xử lý dữ liệu
│   └── views/         # Giao diện và layout
├── config/            # Cấu hình ứng dụng và kết nối
├── public/
│   ├── css/
│   ├── js/
│   └── uploads/       # Tệp tải lên
├── logs/              # Nhật ký lỗi ứng dụng
└── index.php          # Front controller

setup/
├── database.sql                    # Khởi tạo cơ sở dữ liệu trên máy cục bộ
├── database_hosting.sql            # Khởi tạo mới trên hosting (xóa bảng cũ nếu có)
├── database_hosting_preserve.sql   # Bổ sung bảng, cột còn thiếu và giữ dữ liệu cũ
├── migration_phone_*.sql           # Bổ sung cấu trúc cho đơn hotline
├── seed_parts.sql                  # Dữ liệu mẫu linh kiện
└── seed_service_data.sql           # Dữ liệu mẫu tài khoản, dịch vụ và yêu cầu

progress-report/       # Báo cáo tiến độ theo từng giai đoạn

thesis/
├── doc/               # Đề cương chi tiết và báo cáo (.docx)
├── pdf/               # Đề cương chi tiết và báo cáo (.pdf)
├── html/              # Đề cương chi tiết dạng web
├── abs/               # Bài thuyết trình (.pptx) và poster (.pptx, .pdf)
└── refs/              # Danh mục tài liệu tham khảo
```

Các nhóm dữ liệu chính gồm tài khoản và vai trò, danh mục và dịch vụ, thiết bị, yêu cầu và lịch sử trạng thái, kỹ thuật viên và lịch làm việc, báo cáo sửa chữa, vật tư, báo giá, đánh giá và hỗ trợ.

## 6. Cài đặt và chạy trên XAMPP

### Yêu cầu

- PHP 7.4 trở lên, bật extension `pdo_mysql`.
- MySQL hoặc MariaDB.
- Apache có bật `mod_rewrite` và cho phép xử lý `.htaccess`.

### Các bước

1. Đặt mã nguồn vào thư mục web của XAMPP, ví dụ `D:\xampp\htdocs\DoAn_DienLanh`.
2. Khởi động Apache và MySQL trong XAMPP.
3. Mở phpMyAdmin và import `setup/database.sql`. Tệp này tạo cơ sở dữ liệu `dienlanh_db` cùng cấu trúc và dữ liệu dịch vụ khởi tạo.
4. Sao chép `scr/config/config.local.php.example` thành `scr/config/config.local.php` nếu tệp cấu hình cục bộ chưa tồn tại. Cập nhật `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` và `DB_PORT` theo môi trường MySQL.
5. Để `BASE_URL` trống khi chạy cục bộ để ứng dụng tự xác định địa chỉ từ máy chủ; nếu cấu hình thủ công, đặt URL đến thư mục `scr`.
6. Truy cập `http://localhost/DoAn_DienLanh/scr/`.

Không ghi thông tin kết nối hoặc khóa dịch vụ thật vào mã nguồn công khai. Thư mục `scr/config/config.local.php` đã được loại khỏi quản lý phiên bản.

## 7. Cơ sở dữ liệu và triển khai

- Cài đặt mới: import `setup/database.sql`.
- Dữ liệu mẫu để chạy thử: import tiếp `setup/seed_parts.sql`, rồi `setup/seed_service_data.sql`. Chỉ dùng trên máy cục bộ vì tệp này làm mới dữ liệu mẫu.
- Cơ sở dữ liệu đang hoạt động: sao lưu trước, sau đó chỉ chạy các migration cần thiết theo hướng dẫn trong [DEPLOY.md](DEPLOY.md).
- Không import lại toàn bộ schema lên cơ sở dữ liệu đang có nếu chưa xác định rõ ảnh hưởng đến dữ liệu.
- Khi triển khai hosting (ví dụ InfinityFree), cập nhật thông tin kết nối, `BASE_URL`, quyền ghi của `scr/public/uploads` và `scr/logs`, đồng thời bật HTTPS.

## 8. An toàn và quyền riêng tư

- Mật khẩu được lưu bằng `password_hash` và xác minh bằng `password_verify`.
- Các thao tác ghi dữ liệu sử dụng CSRF token; truy vấn cơ sở dữ liệu sử dụng PDO prepared statements.
- Nội dung hiển thị cần được escape; chức năng được giới hạn theo vai trò tài khoản.
- Trình duyệt chỉ cung cấp vị trí khi người dùng cấp quyền. GPS yêu cầu HTTPS trên hosting; dữ liệu vị trí phục vụ tính khoảng cách và điều phối đơn, không được xem là lộ trình đường bộ.

## 9. Ghi chú sử dụng

Ứng dụng phục vụ quy trình quản lý dịch vụ sửa chữa tại nhà trong phạm vi đề tài. Dữ liệu và tài khoản khởi tạo trong các tệp SQL chỉ dành cho thiết lập hoặc trình diễn; cần rà soát và thay đổi thông tin bảo mật trước khi vận hành thực tế.
