<?php
class TechnicianWorkController extends Controller
{
    private function workContext()
    {
        $this->requireRole('technician');
        $model = $this->model('TechnicianWorkModel');
        return [$model, $model->getTechnicianId((int) $_SESSION['user']['id'])];
    }

    private function verifyPost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->setFlash('error', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
            $this->redirect(url('/technicianWork/dashboard'));
        }
    }

    private function findOwnedJob($model, $requestId, $technicianId)
    {
        $job = $model->findJob((int) $requestId, (int) $technicianId);
        if (!$job) {
            $this->setFlash('error', 'Không tìm thấy công việc được phân công.');
            $this->redirect(url('/technicianWork/jobs'));
        }
        return $job;
    }

    public function dashboard()
    {
        list($model, $technicianId) = $this->workContext();
        $this->view('technician/dashboard', [
            'title' => 'Trang chủ kỹ thuật viên',
            'stats' => $model->getDashboardStats($technicianId),
            'jobs' => $model->getRecentJobs($technicianId),
            'upcomingEvents' => $model->getUpcomingSchedule($technicianId),
            'assignedJobCount' => $model->countActiveJobs($technicianId),
            'statusLabels' => $this->statusLabels(),
        ]);
    }

    public function parts()
    {
        list($workModel, $technicianId) = $this->workContext();
        $search = $this->queryString('search', 100);
        $partModel = $this->model('PartModel');
        $pagination = $this->paginationData($partModel->countInventory($search));
        $this->view('technician/parts', [
            'title' => 'Kho linh kiện',
            'parts' => $partModel->getInventory($search, $pagination['perPage'], $pagination['offset']),
            'search' => $search,
            'assignedJobCount' => $workModel->countActiveJobs($technicianId),
        ] + $pagination);
    }

    public function jobs()
    {
        list($model, $technicianId) = $this->workContext();
        $statusInput = $_GET['status'] ?? '';
        $status = is_string($statusInput) ? trim($statusInput) : '';
        $statuses = $this->statusLabels();
        if (!array_key_exists($status, $statuses)) {
            $status = '';
        }
        $searchInput = $_GET['search'] ?? '';
        $search = mb_substr(is_string($searchInput) ? trim($searchInput) : '', 0, 40);
        $pagination = $this->paginationData($model->countJobs($technicianId, $status, $search));
        $this->view('technician/jobs', [
            'title' => 'Việc của tôi',
            'jobs' => $model->getJobs($technicianId, $status, $search, $pagination['perPage'], $pagination['offset']),
            'statuses' => $statuses,
            'selectedStatus' => $status,
            'search' => $search,
            'assignedJobCount' => $model->countActiveJobs($technicianId),
        ] + $pagination);
    }

    public function detail($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $job = $this->findOwnedJob($model, $id, $technicianId);
        $job['csrf_token'] = $this->csrfToken();
        $this->view('technician/detail', [
            'title' => 'Công việc ' . $job['code'],
            'job' => $job,
            'assignedJobCount' => $model->countActiveJobs($technicianId),
            'statusLabels' => $this->statusLabels(),
            'transitions' => [
                'received' => ['checking' => 'Bắt đầu kiểm tra'],
                'checking' => ['waiting_parts' => 'Chờ linh kiện', 'repairing' => 'Bắt đầu sửa chữa'],
                'waiting_parts' => ['repairing' => 'Bắt đầu sửa chữa'],
                'repairing' => ['completed' => 'Hoàn thành sửa chữa'],
                'quoted' => [],
            ],
        ]);
    }

    public function updateStatus($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $status = $_POST['status'] ?? '';
        $noteInput = $_POST['note'] ?? '';
        $note = is_string($noteInput) ? trim($noteInput) : '';
        $result = $model->updateStatus(
            (int) $id,
            $technicianId,
            is_string($status) ? $status : '',
            is_string($note) ? $note : '',
            (int) $_SESSION['user']['id']
        );
        $messages = [
            'updated' => ['success', 'Đã cập nhật trạng thái công việc.'],
            'transition' => ['error', 'Không thể chuyển trạng thái theo thứ tự này.'],
            'phone_accept_required' => ['error', 'Vui lòng dùng nút nhận việc cho đơn hotline.'],
            'travel_fee_required' => ['error', 'Hãy ghi nhận quãng đường và chờ khách xác nhận phụ phí trước khi tiếp tục sửa chữa.'],
            'phone_completion_required' => ['error', 'Vui lòng dùng xác nhận thu tiền để hoàn thành đơn hotline.'],
            'report_required' => ['error', 'Cần lưu biên bản sửa chữa trước khi hoàn thành.'],
            'quote_required' => ['error', 'Cần tạo báo giá trước khi hoàn thành.'],
            'stock' => ['error', 'Tồn kho không đủ để hoàn tất công việc.'],
            'missing' => ['error', 'Không tìm thấy công việc được phân công.'],
            'invalid' => ['error', 'Thông tin trạng thái không hợp lệ.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật trạng thái.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function acceptPhoneJob($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $result = $this->model('RequestModel')->acceptPhoneJob((int) $id, $technicianId);
        $messages = [
            'accepted' => ['success', 'Đã nhận công việc hotline. Khi khách đồng ý chia sẻ vị trí, bạn có thể bắt đầu hành trình.'],
            'invalid_status' => ['error', 'Công việc không còn ở trạng thái chờ nhận.'],
            'missing' => ['error', 'Không tìm thấy công việc được phân công.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể nhận công việc.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    private function travelJsonResponse($result, $httpStatus = 200)
    {
        http_response_code($httpStatus);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['result' => $result]);
    }

    private function travelCoordinate($key)
    {
        $value = $_POST[$key] ?? null;
        if (!is_scalar($value) || !is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }

    public function startPhoneTravel($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->travelJsonResponse('csrf', 400);
            return;
        }
        $latitude = $this->travelCoordinate('latitude');
        $longitude = $this->travelCoordinate('longitude');
        $accuracy = $this->travelCoordinate('accuracy');
        if ($latitude === null || $longitude === null || $accuracy === null) {
            $this->travelJsonResponse('invalid_location', 422);
            return;
        }
        $result = $this->model('RequestModel')->startPhoneTravel(
            (int) $id,
            $technicianId,
            $latitude,
            $longitude,
            $accuracy
        );
        $this->travelJsonResponse($result, $result === 'started' ? 200 : 422);
    }

    public function recordPhoneTravelPoint($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->travelJsonResponse('csrf', 400);
            return;
        }
        $latitude = $this->travelCoordinate('latitude');
        $longitude = $this->travelCoordinate('longitude');
        $accuracy = $this->travelCoordinate('accuracy');
        if ($latitude === null || $longitude === null || $accuracy === null) {
            $this->travelJsonResponse('invalid_location', 422);
            return;
        }
        $result = $this->model('RequestModel')->recordPhoneTravelPoint(
            (int) $id,
            $technicianId,
            $latitude,
            $longitude,
            $accuracy
        );
        $this->travelJsonResponse($result, $result === 'updated' ? 200 : 422);
    }

    public function arrivePhoneTravel($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->travelJsonResponse('csrf', 400);
            return;
        }
        $result = $this->model('RequestModel')->arrivePhoneTravel((int) $id, $technicianId);
        $this->travelJsonResponse($result, $result === 'awaiting_customer' ? 200 : 422);
    }

    public function phoneTravelStatus($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $status = $this->model('RequestModel')->getPhoneTravelStatusForTechnician(
            (int) $id,
            $technicianId
        );
        if (!$status) {
            http_response_code(404);
            echo json_encode(['error' => 'missing']);
            return;
        }

        $canShare = $status['status'] === 'checking'
            && in_array($status['travel_fee_status'], ['not_started', 'tracking', 'free_first_phone_order'], true)
            && $status['customer_location_shared_at'] !== null
            && $status['customer_location_lat'] !== null
            && $status['customer_location_lng'] !== null;
        $technicianLocationShared = $canShare
            && $status['technician_location_shared_at'] !== null;
        $customerMapUrl = $canShare
            ? 'https://www.google.com/maps/dir/?api=1&destination='
                . rawurlencode(
                    number_format((float) $status['customer_location_lat'], 7, '.', '')
                    . ',' . number_format((float) $status['customer_location_lng'], 7, '.', '')
                )
            : null;
        echo json_encode([
            'status' => $status['status'],
            'travel_fee_status' => $status['travel_fee_status'],
            'travel_distance_km' => $status['travel_distance_km'],
            'travel_fee_amount' => $status['travel_fee_amount'],
            'customer_location_shared' => $canShare,
            'customer_map_url' => $customerMapUrl,
            'location_url' => $technicianLocationShared ? $status['location_url'] : null,
            'location_updated_at' => $technicianLocationShared ? $status['location_updated_at'] : null,
        ]);
    }

    public function updateLocationLink($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $isAjax = ($_POST['ajax'] ?? '') === '1';
        if ($isAjax) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
                $this->travelJsonResponse('csrf', 400);
                return;
            }
        } else {
            $this->verifyPost();
        }
        $locationInput = $_POST['location_url'] ?? '';
        $result = $this->model('RequestModel')->updateLocationLink(
            (int) $id,
            $technicianId,
            is_string($locationInput) ? $locationInput : ''
        );
        if ($isAjax) {
            $httpStatus = $result === 'updated' ? 200 : 422;
            $this->travelJsonResponse($result, $httpStatus);
            return;
        }
        $messages = [
            'updated' => ['success', 'Đã cập nhật liên kết vị trí cho khách.'],
            'invalid_url' => ['error', 'Chỉ chấp nhận liên kết HTTPS từ Google Maps hoặc Zalo.'],
            'invalid_status' => ['error', 'Chỉ có thể cập nhật vị trí sau khi đã nhận việc.'],
            'missing' => ['error', 'Không tìm thấy công việc được phân công.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật liên kết vị trí.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function completePhoneJob($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $paymentMethod = $_POST['payment_method'] ?? '';
        $result = $this->model('RequestModel')->completePhoneJob(
            (int) $id,
            $technicianId,
            is_string($paymentMethod) ? $paymentMethod : ''
        );
        $messages = [
            'completed' => ['success', 'Đã xác nhận thu tiền và hoàn thành đơn hotline.'],
            'invalid_status' => ['error', 'Trạng thái công việc chưa thể hoàn thành.'],
            'amount' => ['error', 'Đơn chưa có số tiền báo giá hợp lệ.'],
            'travel_fee_required' => ['error', 'Chưa thể hoàn thành khi phụ phí đi lại chưa được khách xác nhận.'],
            'invalid' => ['error', 'Vui lòng chọn hình thức thanh toán hợp lệ.'],
            'missing' => ['error', 'Không tìm thấy công việc được phân công.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể hoàn thành đơn hotline.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function saveReport($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $causeInput = $_POST['cause'] ?? '';
        $solutionInput = $_POST['solution'] ?? '';
        $cause = is_string($causeInput) ? trim($causeInput) : '';
        $solution = is_string($solutionInput) ? trim($solutionInput) : '';
        $laborInput = $_POST['labor_cost'] ?? '';
        $warranty = filter_var($_POST['warranty_months'] ?? null, FILTER_VALIDATE_INT);
        $partIds = $_POST['part_ids'] ?? [];
        $quantities = $_POST['quantities'] ?? [];
        $validLabor = is_scalar($laborInput) && is_numeric($laborInput)
            && (float) $laborInput >= 0 && (float) $laborInput <= 999999999999;
        $parts = [];
        if (is_array($partIds) && is_array($quantities) && count($partIds) === count($quantities)) {
            foreach ($partIds as $index => $partId) {
                if (!is_scalar($partId) || !isset($quantities[$index]) || !is_scalar($quantities[$index])) {
                    $parts = false;
                    break;
                }
                $quantity = (string) $quantities[$index];
                if (!ctype_digit((string) $partId) || (int) $partId < 1
                    || !preg_match('/^\d+(?:\.\d{1,2})?$/', $quantity) || (float) $quantity <= 0) {
                    $parts = false;
                    break;
                }
                $parts[(string) $partId] = number_format(
                    (float) ($parts[(string) $partId] ?? 0) + (float) $quantity,
                    2,
                    '.',
                    ''
                );
            }
        } else {
            $parts = false;
        }
        if (!$validLabor || $warranty === false || $warranty < 0 || $warranty > 65535
            || strlen($cause) > 65535 || strlen($solution) > 65535 || $parts === false) {
            $this->setFlash('error', 'Vui lòng kiểm tra nội dung biên bản, tiền công và thời gian bảo hành.');
            $this->redirect(url('/technicianWork/detail/' . (int) $id));
        }
        $result = $model->saveReport((int) $id, $technicianId, (int) $_SESSION['user']['id'], [
            'cause' => $cause,
            'solution' => $solution,
            'labor_cost' => (float) $laborInput,
            'warranty_months' => $warranty,
            'parts' => $parts,
        ]);
        if ($result === 'saved') {
            $this->setFlash('success', 'Đã lưu biên bản sửa chữa và linh kiện.');
        } elseif ($result === 'stock') {
            $this->setFlash('error', 'Tồn kho không đủ hoặc linh kiện đã ngừng hoạt động.');
        } elseif ($result === 'invalid_parts') {
            $this->setFlash('error', 'Số lượng linh kiện không hợp lệ.');
        } elseif ($result === 'closed') {
            $this->setFlash('error', 'Không thể sửa biên bản của công việc đã đóng.');
        } else {
            $this->setFlash('error', 'Không tìm thấy công việc được phân công.');
        }
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function createQuote($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $result = $model->createQuote(
            (int) $id,
            $technicianId,
            (int) $_SESSION['user']['id']
        );
        if ($result === 'quoted') {
            $this->setFlash('success', 'Đã tạo báo giá.');
        } elseif ($result === 'report') {
            $this->setFlash('error', 'Vui lòng lưu biên bản sửa chữa trước khi tạo báo giá.');
        } elseif ($result === 'status') {
            $this->setFlash('error', 'Chỉ có thể tạo báo giá khi yêu cầu đang kiểm tra, sửa chữa hoặc đã báo giá.');
        } elseif ($result === 'amount') {
            $this->setFlash('error', 'Tổng báo giá vượt quá giới hạn lưu trữ.');
        } else {
            $this->setFlash('error', 'Không tìm thấy công việc được phân công.');
        }
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function collectPayment($id = 0)
    {
        list($model, $technicianId) = $this->workContext();
        $this->verifyPost();
        $paymentMethod = $_POST['payment_method'] ?? '';
        $result = $model->collectPayment(
            (int) $id,
            $technicianId,
            (int) $_SESSION['user']['id'],
            is_string($paymentMethod) ? $paymentMethod : ''
        );
        $messages = [
            'paid' => ['success', 'Đã xác nhận thu tiền.'],
            'already_paid' => ['success', 'Khoản thu đã được xác nhận trước đó.'],
            'not_completed' => ['error', 'Chỉ có thể thu tiền sau khi yêu cầu hoàn thành.'],
            'amount' => ['error', 'Không thể xác định số tiền cần thu hợp lệ.'],
            'invalid' => ['error', 'Vui lòng chọn hình thức thu tiền hợp lệ.'],
            'missing' => ['error', 'Không tìm thấy công việc được phân công.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể xác nhận thu tiền.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/technicianWork/detail/' . (int) $id));
    }

    public function schedule()
    {
        list($model, $technicianId) = $this->workContext();
        $periodInput = $_GET['period'] ?? 'week';
        $period = is_string($periodInput) ? $periodInput : 'week';
        if (!in_array($period, ['day', 'week'], true)) {
            $period = 'week';
        }
        $dateValue = $_GET['date'] ?? date('Y-m-d');
        $dateInput = is_string($dateValue) ? trim($dateValue) : date('Y-m-d');
        $date = DateTime::createFromFormat('!Y-m-d', $dateInput);
        $dateErrors = DateTime::getLastErrors();
        if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateInput) {
            $date = new DateTime('today');
            $dateInput = $date->format('Y-m-d');
        }

        if ($period === 'day') {
            $start = clone $date;
            $end = (clone $date)->modify('+1 day');
        } else {
            $start = clone $date;
            $start->modify('monday this week');
            $end = (clone $start)->modify('+7 days');
        }
        $pagination = $this->paginationData($model->countSchedule(
            $technicianId,
            $start->format('Y-m-d H:i:s'),
            $end->format('Y-m-d H:i:s')
        ));
        $this->view('technician/schedule', [
            'title' => 'Lịch làm việc',
            'events' => $model->getSchedule($technicianId, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $pagination['perPage'], $pagination['offset']),
            'date' => $dateInput,
            'period' => $period,
            'start' => $start->format('d/m/Y'),
            'end' => (clone $end)->modify('-1 second')->format('d/m/Y'),
            'assignedJobCount' => $model->countActiveJobs($technicianId),
            'statusLabels' => $this->statusLabels(),
        ] + $pagination);
    }

    private function statusLabels()
    {
        return [
            'pending' => 'Chờ tiếp nhận',
            'awaiting_customer' => 'Chờ khách xác nhận',
            'received' => 'Đã tiếp nhận',
            'checking' => 'Đang kiểm tra',
            'waiting_parts' => 'Chờ linh kiện',
            'repairing' => 'Đang sửa chữa',
            'quoted' => 'Đã báo giá',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
    }
}
