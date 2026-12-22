<?php
class AdminController extends Controller
{
    private function authorize()
    {
        $this->requireRole('admin');
    }

    private function verifyPost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->setFlash('error', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
            $this->redirect(url('/admin/dashboard'));
        }
    }

    public function dashboard()
    {
        $this->authorize();
        $database = new Database();
        $connection = $database->getConnection();
        if (!($connection instanceof PDO)) {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu để tải dashboard.');
        }

        $statement = $connection->prepare(
            "SELECT COUNT(*) AS total,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN source = 'phone' AND technician_id IS NULL
                    AND status NOT IN ('pending', 'completed', 'cancelled')
                    THEN 1 ELSE 0 END) AS unassigned_phone
             FROM requests"
        );
        $statement->execute();
        $requests = $statement->fetch(PDO::FETCH_ASSOC);
        $stats = [
            'requests' => (int) ($requests['total'] ?? 0),
            'pending' => (int) ($requests['pending'] ?? 0),
            'completed' => (int) ($requests['completed'] ?? 0),
            'unassigned_phone' => (int) ($requests['unassigned_phone'] ?? 0),
        ];

        $statement = $connection->prepare("SELECT COUNT(*) FROM users WHERE role = 'customer'");
        $statement->execute();
        $stats['customers'] = (int) $statement->fetchColumn();

        $today = new DateTimeImmutable('today');
        $start = $today->modify('-6 days')->format('Y-m-d');
        $end = $today->format('Y-m-d');
        $reportModel = $this->model('ReportModel');
        $this->view('admin/dashboard', [
            'title' => 'Dashboard',
            'stats' => $stats,
            'dashboardRevenue' => $reportModel->dashboardRevenue($start, $end),
            'topTechnicians' => $reportModel->topTechnicians($start, $end),
        ]);
    }

    public function requests()
    {
        $this->authorize();
        $statuses = [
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
        $priorities = ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'];
        $filters = [
            'status' => $this->queryString('status', 30),
            'priority' => $this->queryString('priority', 30),
            'category_id' => $this->queryInt('category_id'),
            'technician_id' => $this->queryInt('technician_id'),
            'search' => $this->queryString('search', 100),
        ];
        if (!array_key_exists($filters['status'], $statuses)) {
            $filters['status'] = '';
        }
        if (!array_key_exists($filters['priority'], $priorities)) {
            $filters['priority'] = '';
        }
        $model = $this->model('AdminRequestModel');
        $pagination = $this->paginationData($model->countAll($filters));
        $this->view('admin/requests/index', [
            'title' => 'Quản lý yêu cầu',
            'requests' => $model->getAll($filters, $pagination['perPage'], $pagination['offset']),
            'filters' => $filters,
            'statuses' => $statuses,
            'priorities' => $priorities,
            'categories' => $this->model('CategoryModel')->getAll(),
            'technicians' => $this->model('TechnicianModel')->getForFilter(),
        ] + $pagination);
    }

    public function phoneOrders()
    {
        $this->authorize();
        $statuses = [
            'awaiting_customer' => 'Chờ khách xác nhận',
            'pending' => 'Chờ tiếp nhận',
            'received' => 'Đã tiếp nhận',
            'checking' => 'Đang kiểm tra',
            'waiting_parts' => 'Chờ linh kiện',
            'repairing' => 'Đang sửa chữa',
            'quoted' => 'Đã báo giá',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ];
        $filters = [
            'search' => $this->queryString('search', 100),
            'status' => $this->queryString('status', 30),
        ];
        if (!array_key_exists($filters['status'], $statuses)) {
            $filters['status'] = '';
        }
        $model = $this->model('AdminRequestModel');
        $pagination = $this->paginationData($model->countPhoneOrders($filters));
        $this->view('admin/requests/phone-index', [
            'title' => 'Đơn qua hotline',
            'requests' => $model->getPhoneOrders($filters, $pagination['perPage'], $pagination['offset']),
            'filters' => $filters,
            'statuses' => $statuses,
        ] + $pagination);
    }

    public function createPhoneOrder()
    {
        $this->authorize();
        $formData = [
            'guest_name' => '',
            'guest_phone' => '',
            'category_id' => '',
            'service_id' => '',
            'description' => '',
            'address' => '',
            'preferred_time' => '',
            'privacy_notice' => '',
        ];
        $error = '';
        $serviceModel = $this->model('ServiceModel');
        $services = $serviceModel->getPublicList();
        $categories = $this->model('CategoryModel')->getActive();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPost();
            foreach ($formData as $field => $default) {
                $value = $_POST[$field] ?? $default;
                $formData[$field] = is_string($value) ? trim($value) : '';
            }
            $serviceId = filter_var($formData['service_id'], FILTER_VALIDATE_INT);
            $categoryId = filter_var($formData['category_id'], FILTER_VALIDATE_INT);
            $phone = preg_replace('/\s+/', '', $formData['guest_phone']);
            if (strncmp($phone, '+84', 3) === 0) {
                $phone = '0' . substr($phone, 3);
            }
            $validPhone = preg_match('/^(?:0[35789]\d{8}|02\d{8,9})$/', $phone) === 1;
            $preferredTime = DateTime::createFromFormat('Y-m-d\TH:i', $formData['preferred_time']);
            $dateErrors = DateTime::getLastErrors();
            $validTime = $preferredTime
                && ($dateErrors === false || ($dateErrors['warning_count'] === 0 && $dateErrors['error_count'] === 0))
                && $preferredTime->format('Y-m-d\TH:i') === $formData['preferred_time']
                && $formData['preferred_time'] >= date('Y-m-d\TH:i');
            $selectedService = $serviceId !== false && $serviceId > 0
                ? $serviceModel->findActive($serviceId)
                : false;
            if ($serviceId === false || $serviceId < 1
                || $categoryId === false || $categoryId < 1
                || !$selectedService || (int) $selectedService['category_id'] !== (int) $categoryId
                || !$validPhone || !$validTime
                || $formData['privacy_notice'] !== '1'
                || $formData['guest_name'] === '' || mb_strlen($formData['guest_name']) > 150
                || strlen($phone) > 30
                || strlen($formData['description']) > 65535
                || $formData['address'] === '' || mb_strlen($formData['address']) > 500) {
                $error = 'Vui lòng kiểm tra thông tin khách hàng, dịch vụ, địa chỉ, thời gian hẹn và xác nhận đã thông báo khách.';
            } else {
                try {
                    $created = $this->model('RequestModel')->createPhoneOrder([
                        'guest_name' => $formData['guest_name'],
                        'guest_phone' => $phone,
                        'privacy_notice' => $formData['privacy_notice'],
                        'service_id' => $serviceId,
                        'title' => $selectedService['name'],
                        'description' => $formData['description'],
                        'address' => $formData['address'],
                        'preferred_time' => $preferredTime->format('Y-m-d H:i:s'),
                    ], (int) $_SESSION['user']['id']);
                    $_SESSION['new_phone_tracking_urls'][(int) $created['id']]
                        = preg_replace('/^http:/i', 'https:', url('/track/view/' . $created['token']));
                    $this->setFlash('success', 'Đã tạo đơn hotline. Gửi liên kết theo dõi cho khách hàng.');
                    $this->redirect(url('/admin/requestDetail/' . (int) $created['id']));
                } catch (InvalidArgumentException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }

        $this->view('admin/requests/phone-order', [
            'title' => 'Tạo đơn qua hotline',
            'services' => $services,
            'categories' => $categories,
            'formData' => $formData,
            'error' => $error,
        ]);
    }

    public function requestDetail($id = 0)
    {
        $this->authorize();
        $model = $this->model('AdminRequestModel');
        $request = $model->find((int) $id);
        if (!$request) {
            $this->setFlash('error', 'Không tìm thấy yêu cầu.');
            $this->redirect(url('/admin/requests'));
        }
        $preferred = strtotime($request['preferred_time']);
        $trackingUrl = $_SESSION['new_phone_tracking_urls'][(int) $id] ?? '';
        unset($_SESSION['new_phone_tracking_urls'][(int) $id]);
        $this->view('admin/requests/detail', [
            'title' => 'Yêu cầu ' . $request['code'],
            'request' => $request,
            'trackingUrl' => is_string($trackingUrl) ? $trackingUrl : '',
            'technicians' => $this->model('TechnicianModel')->getAssignable(),
            'technicianSuggestions' => $model->suggestTechnicians((int) $id),
            'defaultStart' => date('Y-m-d\TH:i', $preferred),
            'defaultEnd' => date('Y-m-d\TH:i', $preferred + ((int) $request['est_minutes'] * 60)),
            'statusLabels' => [
                'pending' => 'Chờ tiếp nhận', 'awaiting_customer' => 'Chờ khách xác nhận',
                'received' => 'Đã tiếp nhận',
                'checking' => 'Đang kiểm tra', 'waiting_parts' => 'Chờ linh kiện',
                'repairing' => 'Đang sửa chữa', 'quoted' => 'Đã báo giá',
                'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy',
            ],
            'priorityLabels' => ['low' => 'Thấp', 'normal' => 'Bình thường', 'high' => 'Cao', 'urgent' => 'Khẩn cấp'],
        ]);
    }

    public function regeneratePhoneTrackingToken($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $token = $this->model('RequestModel')->regenerateTrackingToken(
            (int) $id,
            (int) $_SESSION['user']['id']
        );
        if ($token === false) {
            $this->setFlash('error', 'Chỉ có thể cấp lại liên kết khi đơn hotline đang chờ khách xác nhận.');
        } else {
            $_SESSION['new_phone_tracking_urls'][(int) $id]
                = preg_replace('/^http:/i', 'https:', url('/track/view/' . $token));
            $this->setFlash('success', 'Đã cấp liên kết theo dõi mới; liên kết cũ đã bị vô hiệu.');
        }
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function respondPhoneOrder($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $decision = $_POST['decision'] ?? '';
        $result = $this->model('RequestModel')->customerRespond(
            (int) $id,
            is_string($decision) ? $decision : '',
            'staff',
            (int) $_SESSION['user']['id']
        );
        $messages = [
            'accepted' => ['success', 'Đã xác nhận đơn thay khách và tiếp tục xử lý.'],
            'declined' => ['success', 'Đã ghi nhận khách từ chối hóa đơn.'],
            'invalid_status' => ['error', 'Đơn không còn chờ khách xác nhận.'],
            'missing' => ['error', 'Không tìm thấy đơn hotline.'],
            'invalid' => ['error', 'Lựa chọn xác nhận không hợp lệ.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật xác nhận đơn hotline.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function reviews()
    {
        $this->authorize();
        $rating = min(5, $this->queryInt('rating'));
        $technicianId = $this->queryInt('technician_id');
        $model = $this->model('AdminRequestModel');
        $pagination = $this->paginationData($model->countReviews($rating, $technicianId));
        $this->view('admin/reviews', [
            'title' => 'Đánh giá khách hàng',
            'reviews' => $model->getReviews($rating, $technicianId, $pagination['perPage'], $pagination['offset']),
            'rating' => $rating,
            'technicianId' => $technicianId,
            'technicians' => $this->model('TechnicianModel')->getForFilter(),
        ] + $pagination);
    }

    public function schedule()
    {
        $this->authorize();
        $weekInput = $_GET['week'] ?? '';
        $date = is_string($weekInput) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $weekInput)
            ? DateTimeImmutable::createFromFormat('!Y-m-d', $weekInput)
            : false;
        if ($date && $date->format('Y-m-d') !== $weekInput) {
            $date = false;
        }
        $monday = ($date ?: new DateTimeImmutable('today'))->modify('monday this week');
        $weekStart = $monday->format('Y-m-d 00:00:00');
        $weekEnd = $monday->modify('+1 week')->format('Y-m-d 00:00:00');
        $technicianId = $this->queryInt('technician_id');
        $model = $this->model('AdminScheduleModel');
        $pagination = $this->paginationData($model->countWeek($weekStart, $weekEnd, $technicianId));
        $schedules = $model->getWeek($weekStart, $weekEnd, $technicianId, $pagination['perPage'], $pagination['offset']);
        $this->view('admin/schedule', [
            'title' => 'Lịch kỹ thuật viên',
            'schedules' => $schedules,
            'technicians' => $this->model('TechnicianModel')->getForFilter(),
            'technicianId' => $technicianId,
            'weekStart' => $monday,
            'weekEnd' => $monday->modify('+6 days'),
            'previousWeek' => $monday->modify('-1 week')->format('Y-m-d'),
            'nextWeek' => $monday->modify('+1 week')->format('Y-m-d'),
        ] + $pagination);
    }

    public function requestPriority($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $priority = $_POST['priority'] ?? '';
        if (!in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            $this->setFlash('error', 'Mức ưu tiên không hợp lệ.');
        } elseif (!$this->model('AdminRequestModel')->updatePriority((int) $id, $priority)) {
            $this->setFlash('error', 'Không tìm thấy yêu cầu hoặc mức ưu tiên không thay đổi.');
        } else {
            $this->setFlash('success', 'Đã cập nhật mức ưu tiên.');
        }
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function requestAssign($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $technicianId = max(0, (int) ($_POST['technician_id'] ?? 0));
        $startTime = trim($_POST['start_time'] ?? '');
        $endTime = trim($_POST['end_time'] ?? '');
        $result = $this->model('AdminRequestModel')->assign(
            (int) $id,
            $technicianId,
            $startTime,
            $endTime,
            (int) $_SESSION['user']['id']
        );
        $messages = [
            'assigned' => ['success', 'Đã phân công kỹ thuật viên và cập nhật lịch.'],
            'overlap' => ['error', 'Kỹ thuật viên đã có lịch trùng trong khung giờ này.'],
            'technician' => ['error', 'Kỹ thuật viên không khả dụng hoặc tài khoản đã bị khóa.'],
            'time' => ['error', 'Khung giờ phân công không hợp lệ.'],
            'closed' => ['error', 'Không thể phân công yêu cầu đã hoàn thành hoặc đã hủy.'],
            'awaiting_customer' => ['error', 'Chỉ phân công sau khi khách xác nhận hóa đơn.'],
            'travel_active' => ['error', 'Không thể đổi kỹ thuật viên khi hành trình hoặc phụ phí đang được xử lý.'],
            'missing' => ['error', 'Không tìm thấy yêu cầu.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể phân công yêu cầu.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function requestPayment($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $paymentAction = $_POST['payment_action'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? '';
        $result = $this->model('AdminRequestModel')->setPaymentStatus(
            (int) $id,
            is_string($paymentAction) ? $paymentAction : '',
            is_string($paymentMethod) ? $paymentMethod : '',
            (int) $_SESSION['user']['id']
        );
        $messages = [
            'paid' => ['success', 'Đã xác nhận thu tiền.'],
            'unpaid' => ['success', 'Đã hủy xác nhận thu tiền.'],
            'already_paid' => ['success', 'Khoản thu đã được xác nhận trước đó.'],
            'already_unpaid' => ['success', 'Khoản thu hiện chưa được xác nhận.'],
            'not_completed' => ['error', 'Chỉ có thể cập nhật thu tiền cho yêu cầu đã hoàn thành.'],
            'amount' => ['error', 'Không thể xác định số tiền cần thu hợp lệ.'],
            'invalid' => ['error', 'Thông tin thanh toán không hợp lệ.'],
            'missing' => ['error', 'Không tìm thấy yêu cầu.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật trạng thái thu tiền.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function requestCancel($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $reason = trim($_POST['reason'] ?? '');
        if ($reason === '' || mb_strlen($reason) > 1000) {
            $this->setFlash('error', 'Vui lòng nhập lý do hủy (tối đa 1000 ký tự).');
            $this->redirect(url('/admin/requestDetail/' . (int) $id));
        }
        $result = $this->model('AdminRequestModel')->cancel(
            (int) $id,
            $reason,
            (int) $_SESSION['user']['id']
        );
        if ($result === 'cancelled') {
            $this->setFlash('success', 'Đã hủy yêu cầu.');
        } else {
            $this->setFlash('error', $result === 'closed'
                ? 'Yêu cầu đã hoàn thành hoặc đã hủy.'
                : 'Không tìm thấy yêu cầu.');
        }
        $this->redirect(url('/admin/requestDetail/' . (int) $id));
    }

    public function categories()
    {
        $this->authorize();
        $model = $this->model('CategoryModel');
        $pagination = $this->paginationData($model->countAll());
        $this->view('admin/categories', [
            'title' => 'Nhóm dịch vụ',
            'categories' => $model->getAll($pagination['perPage'], $pagination['offset']),
        ] + $pagination);
    }

    public function categoryCreate()
    {
        $this->authorize();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPost();
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($name === '') {
                $this->setFlash('error', 'Vui lòng nhập tên nhóm dịch vụ.');
            } else {
                $this->model('CategoryModel')->create($name, $description);
                $this->setFlash('success', 'Đã thêm nhóm dịch vụ.');
            }
            $this->redirect(url('/admin/categories'));
        }
        $this->view('admin/category-form', ['title' => 'Thêm nhóm dịch vụ', 'category' => null]);
    }

    public function categoryEdit($id = 0)
    {
        $this->authorize();
        $model = $this->model('CategoryModel');
        $category = $model->find((int) $id);
        if (!$category) {
            $this->setFlash('error', 'Không tìm thấy nhóm dịch vụ.');
            $this->redirect(url('/admin/categories'));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPost();
            $name = trim($_POST['name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            if ($name === '') {
                $this->setFlash('error', 'Vui lòng nhập tên nhóm dịch vụ.');
            } else {
                $model->update((int) $id, $name, $description);
                $this->setFlash('success', 'Đã cập nhật nhóm dịch vụ.');
            }
            $this->redirect(url('/admin/categories'));
        }
        $this->view('admin/category-form', ['title' => 'Sửa nhóm dịch vụ', 'category' => $category]);
    }

    public function categoryToggle($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $this->model('CategoryModel')->toggle((int) $id);
        $this->setFlash('success', 'Đã cập nhật trạng thái nhóm dịch vụ.');
        $this->redirect(url('/admin/categories'));
    }

    public function categoryDelete($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $deleted = $this->model('CategoryModel')->delete((int) $id);
        $this->setFlash($deleted ? 'success' : 'error', $deleted
            ? 'Đã xóa nhóm dịch vụ.'
            : 'Không thể xóa nhóm đang có dịch vụ.');
        $this->redirect(url($this->paginationReturnUrl('/admin/categories')));
    }

    public function services()
    {
        $this->authorize();
        $categoryId = $this->queryInt('category_id');
        $search = $this->queryString('search', 100);
        $model = $this->model('ServiceModel');
        $total = $model->countAll($categoryId, $search);
        $pagination = $this->paginationData($total);

        $this->view('admin/services', [
            'title' => 'Dịch vụ',
            'services' => $model->getAll($categoryId, $search, $pagination['perPage'], $pagination['offset']),
            'categories' => $this->model('CategoryModel')->getAll(),
            'categoryId' => $categoryId,
            'search' => $search,
        ] + $pagination);
    }

    public function serviceCreate()
    {
        $this->authorize();
        $model = $this->model('ServiceModel');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPost();
            $data = $this->serviceData();
            if ($data === false) {
                $this->setFlash('error', 'Vui lòng kiểm tra các thông tin dịch vụ.');
                $this->redirect(url('/admin/serviceCreate'));
            }
            $model->create($data);
            $this->setFlash('success', 'Đã thêm dịch vụ.');
            $this->redirect(url('/admin/services'));
        }
        $this->view('admin/service-form', [
            'title' => 'Thêm dịch vụ',
            'service' => null,
            'categories' => $this->model('CategoryModel')->getAll(),
        ]);
    }

    public function serviceEdit($id = 0)
    {
        $this->authorize();
        $model = $this->model('ServiceModel');
        $service = $model->find((int) $id);
        if (!$service) {
            $this->setFlash('error', 'Không tìm thấy dịch vụ.');
            $this->redirect(url('/admin/services'));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->verifyPost();
            $data = $this->serviceData();
            if ($data === false) {
                $this->setFlash('error', 'Vui lòng kiểm tra các thông tin dịch vụ.');
                $this->redirect(url('/admin/serviceEdit/' . (int) $id));
            }
            $model->update((int) $id, $data);
            $this->setFlash('success', 'Đã cập nhật dịch vụ.');
            $this->redirect(url('/admin/services'));
        }
        $this->view('admin/service-form', [
            'title' => 'Sửa dịch vụ',
            'service' => $service,
            'categories' => $this->model('CategoryModel')->getAll(),
        ]);
    }

    public function serviceToggle($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $this->model('ServiceModel')->toggle((int) $id);
        $this->setFlash('success', 'Đã cập nhật trạng thái dịch vụ.');
        $this->redirect(url('/admin/services'));
    }

    public function serviceDelete($id = 0)
    {
        $this->authorize();
        $this->verifyPost();
        $deleted = $this->model('ServiceModel')->delete((int) $id);
        $this->setFlash($deleted ? 'success' : 'error', $deleted
            ? 'Đã xóa dịch vụ.'
            : 'Không thể xóa dịch vụ đã có yêu cầu.');
        $this->redirect(url($this->paginationReturnUrl('/admin/services')));
    }

    private function serviceData()
    {
        $name = trim($_POST['name'] ?? '');
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $price = $_POST['base_price'] ?? '';
        $minutes = $_POST['est_minutes'] ?? '';
        if ($name === '' || $categoryId < 1 || !is_numeric($price) || $price < 0 || !ctype_digit((string) $minutes) || (int) $minutes < 1) {
            return false;
        }

        return [
            'name' => $name,
            'category_id' => $categoryId,
            'description' => $description,
            'base_price' => (float) $price,
            'est_minutes' => (int) $minutes,
        ];
    }
}
