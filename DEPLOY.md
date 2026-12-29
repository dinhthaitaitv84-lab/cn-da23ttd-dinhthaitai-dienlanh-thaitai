# Triển khai đơn hàng hotline

## Cập nhật cơ sở dữ liệu

1. Sao lưu cơ sở dữ liệu trước khi triển khai.
2. Chạy `setup/database.sql` khi cài mới. Với cơ sở dữ liệu hiện có, chạy lần lượt `setup/database_hosting_preserve.sql`, `setup/migration_phone_orders.sql` và `setup/migration_phone_travel.sql`.
3. Trên máy local, mở phpMyAdmin của XAMPP, chọn database dự án, vào **Import**, chọn từng tệp migration và thực thi.
4. Trên hosting, mở phpMyAdmin trong bảng điều khiển hosting, chọn database dự án, vào **Import**, chọn từng tệp migration và thực thi.
5. Các tệp trên có thể chạy lại; không xóa bảng `pending_registrations`.

## Phụ phí đi lại hotline

- Khách bấm đồng ý chia sẻ vị trí trên liên kết theo dõi; kỹ thuật viên bấm bắt đầu hành trình và cấp quyền GPS. Chỉ khi có cả hai vị trí, hệ thống mới tính khoảng cách GPS đường thẳng và phụ phí 6.000 ₫/km. Đơn hotline hoàn thành đầu tiên theo số điện thoại vẫn được miễn phí đi lại.
- Liên kết Google Maps dùng tọa độ đã được hai bên cho phép chia sẻ. Khoảng cách đường thẳng là ước tính, không phải lộ trình đường bộ. GPS yêu cầu HTTPS (hoặc localhost); trang công việc cần mở trong chuyến đi. Tọa độ được xóa khi kỹ thuật viên đến nơi hoặc đơn bị hủy.
- Khách xác nhận phụ phí trên cùng liên kết theo dõi; từ chối sẽ hủy đơn.

## Route mới

- Nhân viên: `/admin/phoneOrders`, `/admin/createPhoneOrder`, `/admin/regeneratePhoneTrackingToken/{id}`, `/admin/respondPhoneOrder/{id}`.
- Theo dõi công khai: `/track/view/{token}`, `/track/respond/{token}`, `/track/status/{token}`, `/track/shareLocation/{token}`, `/track/lookup`, `/track/review/{token}`.
- Kỹ thuật viên: `/technicianWork/acceptPhoneJob/{id}`, `/technicianWork/startPhoneTravel/{id}`, `/technicianWork/recordPhoneTravelPoint/{id}`, `/technicianWork/phoneTravelStatus/{id}`, `/technicianWork/arrivePhoneTravel/{id}`, `/technicianWork/updateLocationLink/{id}`, `/technicianWork/completePhoneJob/{id}`.
