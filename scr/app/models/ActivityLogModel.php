<?php
require_once __DIR__ . '/../../config/database.php';

class ActivityLogModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function record($actorId, $actorName, $actorRole, $controller, $action, $route, $method, $responseCode)
    {
        $statement = $this->conn->prepare(
            'INSERT INTO activity_logs
                (actor_user_id, actor_name, actor_role, event_label, route_path, http_method, response_code)
             VALUES
                (:actor_user_id, :actor_name, :actor_role, :event_label, :route_path, :http_method, :response_code)'
        );
        $statement->execute([
            ':actor_user_id' => $actorId,
            ':actor_name' => mb_substr($actorName, 0, 150, 'UTF-8'),
            ':actor_role' => $actorRole,
            ':event_label' => $this->eventLabel($controller, $action),
            ':route_path' => mb_substr('/' . ltrim($route, '/'), 0, 255, 'UTF-8'),
            ':http_method' => mb_substr($method, 0, 10, 'UTF-8'),
            ':response_code' => max(100, min(599, (int) $responseCode)),
        ]);
    }

    public function countAll($filters)
    {
        list($where, $parameters) = $this->buildFilterQuery($filters);
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM activity_logs WHERE ' . $where
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function getAll($filters, $limit, $offset)
    {
        list($where, $parameters) = $this->buildFilterQuery($filters);
        $statement = $this->conn->prepare(
            'SELECT id, actor_user_id, actor_name, actor_role, event_label, route_path,
                    http_method, response_code, created_at
             FROM activity_logs
             WHERE ' . $where . '
             ORDER BY id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', max(1, (int) $limit), PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, (int) $offset), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildFilterQuery($filters)
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $pattern = '%' . $search . '%';
            $conditions[] = '(actor_name LIKE :search_actor OR event_label LIKE :search_event OR route_path LIKE :search_route)';
            $parameters[':search_actor'] = $pattern;
            $parameters[':search_event'] = $pattern;
            $parameters[':search_route'] = $pattern;
        }

        $role = (string) ($filters['role'] ?? '');
        if ($role !== '') {
            $conditions[] = 'actor_role = :actor_role';
            $parameters[':actor_role'] = $role;
        }
        if (!empty($filters['from'])) {
            $conditions[] = 'created_at >= :date_from';
            $parameters[':date_from'] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $conditions[] = 'created_at < :date_to';
            $parameters[':date_to'] = date('Y-m-d', strtotime($filters['to'] . ' +1 day')) . ' 00:00:00';
        }

        return [implode(' AND ', $conditions), $parameters];
    }

    private function eventLabel($controller, $action)
    {
        $route = strtolower($controller . '/' . $action);
        $labels = [
            'auth/login' => 'Đăng nhập',
            'auth/logout' => 'Đăng xuất',
            'auth/register' => 'Đăng ký tài khoản',
            'auth/verify' => 'Xác minh tài khoản',
            'auth/resend' => 'Gửi lại mã xác minh',
            'request/store' => 'Tạo yêu cầu sửa chữa',
            'request/acceptquote' => 'Chấp nhận báo giá',
            'request/rejectquote' => 'Từ chối báo giá',
            'request/review' => 'Gửi đánh giá',
            'request/confirmcompletion' => 'Xác nhận hoàn thành',
            'request/cancel' => 'Hủy yêu cầu sửa chữa',
            'device/store' => 'Thêm thiết bị',
            'device/update' => 'Cập nhật thiết bị',
            'device/delete' => 'Xóa thiết bị',
            'profile/update' => 'Cập nhật hồ sơ cá nhân',
            'profile/changepassword' => 'Đổi mật khẩu',
            'admin/requestpriority' => 'Cập nhật độ ưu tiên yêu cầu',
            'admin/requestassign' => 'Phân công kỹ thuật viên',
            'admin/requestpayment' => 'Cập nhật thanh toán',
            'admin/requestcancel' => 'Hủy yêu cầu',
            'admin/categorycreate' => 'Thêm nhóm dịch vụ',
            'admin/categoryedit' => 'Cập nhật nhóm dịch vụ',
            'admin/categorytoggle' => 'Thay đổi trạng thái nhóm dịch vụ',
            'admin/categorydelete' => 'Xóa nhóm dịch vụ',
            'admin/servicecreate' => 'Thêm dịch vụ',
            'admin/serviceedit' => 'Cập nhật dịch vụ',
            'admin/servicetoggle' => 'Thay đổi trạng thái dịch vụ',
            'admin/servicedelete' => 'Xóa dịch vụ',
            'technician/create' => 'Thêm kỹ thuật viên',
            'technician/edit' => 'Cập nhật kỹ thuật viên',
            'technician/status' => 'Cập nhật trạng thái kỹ thuật viên',
            'technician/accountstatus' => 'Thay đổi trạng thái tài khoản kỹ thuật viên',
            'technician/resetpassword' => 'Đặt lại mật khẩu kỹ thuật viên',
            'technician/delete' => 'Xóa kỹ thuật viên',
            'customer/status' => 'Cập nhật trạng thái khách hàng',
            'customer/resetpassword' => 'Đặt lại mật khẩu khách hàng',
            'customer/delete' => 'Xóa tài khoản khách hàng',
            'part/create' => 'Thêm linh kiện',
            'part/edit' => 'Cập nhật linh kiện',
            'part/status' => 'Thay đổi trạng thái linh kiện',
            'part/stock' => 'Cập nhật tồn kho linh kiện',
            'part/delete' => 'Xóa linh kiện',
            'technicianwork/updatestatus' => 'Cập nhật trạng thái công việc',
            'technicianwork/savereport' => 'Lưu biên bản sửa chữa',
            'technicianwork/createquote' => 'Tạo báo giá',
            'technicianwork/collectpayment' => 'Ghi nhận thanh toán',
            'technicianwork/schedule' => 'Cập nhật lịch làm việc',
            'support/start' => 'Bắt đầu trò chuyện hỗ trợ',
            'support/send' => 'Gửi tin nhắn hỗ trợ',
            'support/close' => 'Kết thúc trò chuyện hỗ trợ',
        ];
        if (isset($labels[$route])) {
            return $labels[$route];
        }

        $controllerLabels = [
            'admin' => 'Quản trị',
            'auth' => 'Tài khoản',
            'customer' => 'Khách hàng',
            'device' => 'Thiết bị',
            'part' => 'Linh kiện',
            'profile' => 'Hồ sơ cá nhân',
            'request' => 'Yêu cầu sửa chữa',
            'support' => 'Hỗ trợ',
            'technician' => 'Kỹ thuật viên',
            'technicianwork' => 'Công việc kỹ thuật viên',
        ];
        $controllerKey = strtolower($controller);
        $controllerLabel = $controllerLabels[$controllerKey] ?? 'Website';
        $actionLabel = trim((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $action));
        return $controllerLabel . ': ' . $actionLabel;
    }
}
