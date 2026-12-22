<?php
class TrackingController extends Controller
{
    public function show($token = '')
    {
        $request = is_string($token)
            ? $this->model('RequestModel')->findByTrackingToken($token)
            : null;
        if (!$request) {
            http_response_code(404);
            $this->view('tracking/not-found', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        $confirmExpiresAt = !empty($request['confirm_expires_at'])
            ? strtotime($request['confirm_expires_at'])
            : 0;
        $this->view('tracking/show', [
            'title' => 'Theo dõi đơn ' . $request['code'],
            'request' => $request,
            'trackingToken' => $token,
            'canRespond' => $request['source'] === 'phone'
                && $request['status'] === 'awaiting_customer'
                && $confirmExpiresAt > time(),
            'statusLabels' => [
                'pending' => 'Chờ tiếp nhận',
                'awaiting_customer' => 'Chờ khách xác nhận',
                'received' => 'Đã tiếp nhận',
                'checking' => 'Đang kiểm tra',
                'waiting_parts' => 'Chờ linh kiện',
                'repairing' => 'Đang sửa chữa',
                'quoted' => 'Đã báo giá',
                'completed' => 'Hoàn thành',
                'cancelled' => 'Đã hủy',
            ],
        ]);
    }

    public function respond($token = '')
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->setFlash('error', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
            $this->redirect(url('/tracking/show/' . rawurlencode((string) $token)));
        }

        $request = is_string($token)
            ? $this->model('RequestModel')->findByTrackingToken($token)
            : null;
        if (!$request || (int) ($request['created_by'] ?? 0) < 1) {
            http_response_code(404);
            $this->view('tracking/not-found', ['title' => 'Không tìm thấy đơn hàng']);
            return;
        }

        $decision = $_POST['decision'] ?? '';
        $result = $this->model('RequestModel')->customerRespond(
            (int) $request['id'],
            is_string($decision) ? $decision : '',
            'link',
            (int) $request['created_by'],
            $token
        );
        $messages = [
            'accepted' => ['success', 'Bạn đã xác nhận hóa đơn. Chúng tôi sẽ sắp xếp kỹ thuật viên.'],
            'declined' => ['success', 'Đã ghi nhận bạn từ chối hóa đơn.'],
            'expired' => ['error', 'Thời hạn xác nhận đã hết. Vui lòng liên hệ nhân viên để được hỗ trợ.'],
            'invalid_status' => ['error', 'Đơn hàng không còn chờ xác nhận.'],
            'missing' => ['error', 'Không tìm thấy đơn hàng.'],
            'invalid' => ['error', 'Lựa chọn xác nhận không hợp lệ.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật xác nhận hóa đơn.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/tracking/show/' . rawurlencode($token)));
    }
}
