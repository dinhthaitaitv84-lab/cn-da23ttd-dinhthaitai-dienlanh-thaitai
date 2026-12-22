<?php
require_once __DIR__ . '/../../config/database.php';

class AdminRequestModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
        if (!($this->conn instanceof PDO)) {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
        }
    }

    private function conditions($filters)
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        foreach (['status', 'priority', 'category_id', 'technician_id'] as $field) {
            $value = $filters[$field] ?? '';
            if ($value === '' || (in_array($field, ['category_id', 'technician_id'], true) && (int) $value <= 0)) {
                continue;
            }
            $column = $field === 'category_id' ? 's.category_id' : 'r.' . $field;
            $conditions[] = $column . ' = :' . $field;
            $parameters[':' . $field] = in_array($field, ['category_id', 'technician_id'], true)
                ? (int) $value
                : $value;
        }
        if (($filters['search'] ?? '') !== '') {
            $conditions[] = '(r.code LIKE :code_search OR COALESCE(u.full_name, r.guest_name) LIKE :name_search)';
            $parameters[':code_search'] = '%' . $filters['search'] . '%';
            $parameters[':name_search'] = '%' . $filters['search'] . '%';
        }
        return [$conditions, $parameters];
    }

    private function phoneOrderConditions($filters)
    {
        $conditions = ["r.source = 'phone'"];
        $parameters = [];
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $conditions[] = 'r.status = :status';
            $parameters[':status'] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $conditions[] = '(r.code LIKE :code_search
                OR COALESCE(u.full_name, r.guest_name) LIKE :name_search
                OR COALESCE(u.phone, r.guest_phone) LIKE :phone_search)';
            $pattern = '%' . $search . '%';
            $parameters[':code_search'] = $pattern;
            $parameters[':name_search'] = $pattern;
            $parameters[':phone_search'] = $pattern;
        }
        return [$conditions, $parameters];
    }

    public function countPhoneOrders($filters)
    {
        list($conditions, $parameters) = $this->phoneOrderConditions($filters);
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM requests r
             LEFT JOIN users u ON u.id = r.customer_id
             WHERE ' . implode(' AND ', $conditions)
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function getPhoneOrders($filters, $limit, $offset)
    {
        list($conditions, $parameters) = $this->phoneOrderConditions($filters);
        $statement = $this->conn->prepare(
            'SELECT r.id, r.code, r.guest_name, r.guest_phone, r.priority, r.status,
                    r.quoted_amount, r.technician_id, r.created_at,
                    COALESCE(u.full_name, r.guest_name) AS customer_name,
                    COALESCE(u.phone, r.guest_phone) AS customer_phone,
                    s.name AS service_name, tu.full_name AS technician_name
             FROM requests r
             LEFT JOIN users u ON u.id = r.customer_id
             INNER JOIN services s ON s.id = r.service_id
             LEFT JOIN technicians t ON t.id = r.technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY r.created_at DESC, r.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countAll($filters)
    {
        list($conditions, $parameters) = $this->conditions($filters);
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM requests r
             LEFT JOIN users u ON u.id = r.customer_id
             INNER JOIN services s ON s.id = r.service_id
            INNER JOIN service_categories c ON c.id = s.category_id
            WHERE ' . implode(' AND ', $conditions)
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function getAll($filters, $limit, $offset)
    {
        list($conditions, $parameters) = $this->conditions($filters);
        $statement = $this->conn->prepare(
            'SELECT r.id, r.code, r.priority, r.status, r.created_at,
                    COALESCE(u.full_name, r.guest_name) AS customer_name,
                    COALESCE(u.phone, r.guest_phone) AS customer_phone,
                    r.source, s.name AS service_name,
                    t.id AS technician_id, tu.full_name AS technician_name,
                    c.name AS category_name
             FROM requests r
             LEFT JOIN users u ON u.id = r.customer_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN technicians t ON t.id = r.technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY r.created_at DESC, r.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find($id)
    {
        $statement = $this->conn->prepare(
            'SELECT r.id, r.code, r.customer_id, r.guest_name, r.guest_phone, r.source, r.created_by,
                    r.service_id, r.device_id, r.title, r.description,
                    r.address, r.preferred_time, r.priority, r.status, r.technician_id, r.created_at,
                    r.payment_status, r.payment_method, r.paid_amount, r.paid_at, r.quoted_amount,
                    r.tech_accepted_at, r.location_url, r.location_updated_at,
                    r.travel_fee_status, r.travel_distance_km, r.travel_fee_amount,
                    r.token_expires_at, r.confirm_expires_at, r.customer_confirmed_at, r.confirmed_via,
                    COALESCE(u.full_name, r.guest_name) AS customer_name, u.email AS customer_email,
                    COALESCE(u.phone, r.guest_phone) AS customer_phone,
                    s.name AS service_name, s.est_minutes, c.name AS category_name,
                    d.name AS device_name, d.brand AS device_brand, d.model AS device_model,
                    t.status AS technician_status, tu.full_name AS technician_name
             FROM requests r
             LEFT JOIN users u ON u.id = r.customer_id
             INNER JOIN services s ON s.id = r.service_id
             INNER JOIN service_categories c ON c.id = s.category_id
             LEFT JOIN devices d ON d.id = r.device_id
             LEFT JOIN technicians t ON t.id = r.technician_id
             LEFT JOIN users tu ON tu.id = t.user_id
             WHERE r.id = :id LIMIT 1'
        );
        $statement->execute([':id' => (int) $id]);
        $request = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            return null;
        }

        $images = $this->conn->prepare(
            'SELECT file_path FROM request_images WHERE request_id = :request_id ORDER BY id'
        );
        $images->execute([':request_id' => (int) $id]);
        $request['images'] = $images->fetchAll(PDO::FETCH_COLUMN);

        $logs = $this->conn->prepare(
            'SELECT request_logs.status, request_logs.note, request_logs.created_at,
                    users.full_name AS changed_by_name
             FROM request_logs
             INNER JOIN users ON users.id = request_logs.changed_by
             WHERE request_logs.request_id = :request_id
             ORDER BY request_logs.created_at DESC, request_logs.id DESC'
        );
        $logs->execute([':request_id' => (int) $id]);
        $request['logs'] = $logs->fetchAll(PDO::FETCH_ASSOC);

        $report = $this->conn->prepare(
            'SELECT id, cause, solution, labor_cost, warranty_months
             FROM repair_reports WHERE request_id = :request_id LIMIT 1'
        );
        $report->execute([':request_id' => (int) $id]);
        $request['report'] = $report->fetch(PDO::FETCH_ASSOC);
        $request['report_parts'] = [];
        if ($request['report']) {
            $reportParts = $this->conn->prepare(
                'SELECT parts.name, parts.unit, report_parts.qty, report_parts.unit_price
                 FROM report_parts INNER JOIN parts ON parts.id = report_parts.part_id
                 WHERE report_parts.report_id = :report_id ORDER BY parts.name'
            );
            $reportParts->execute([':report_id' => (int) $request['report']['id']]);
            $request['report_parts'] = $reportParts->fetchAll(PDO::FETCH_ASSOC);
        }

        $quote = $this->conn->prepare(
            'SELECT id, total_amount, status, created_at
             FROM quotes WHERE request_id = :request_id ORDER BY id DESC LIMIT 1'
        );
        $quote->execute([':request_id' => (int) $id]);
        $request['quote'] = $quote->fetch(PDO::FETCH_ASSOC);
        $request['collection_amount'] = $this->collectionAmount((int) $id);

        $review = $this->conn->prepare(
            'SELECT reviews.rating, reviews.comment, reviews.created_at,
                    COALESCE(users.full_name, requests.guest_name) AS reviewer_name, technician_users.full_name AS technician_name
             FROM reviews
             LEFT JOIN users ON users.id = reviews.customer_id
             LEFT JOIN requests ON requests.id = reviews.request_id
             LEFT JOIN technicians ON technicians.id = requests.technician_id
             LEFT JOIN users AS technician_users ON technician_users.id = technicians.user_id
             WHERE reviews.request_id = :request_id LIMIT 1'
        );
        $review->execute([':request_id' => (int) $id]);
        $request['review'] = $review->fetch(PDO::FETCH_ASSOC);

        return $request;
    }

    public function setPaymentStatus($requestId, $paymentStatus, $paymentMethod, $adminId)
    {
        if (!in_array($paymentStatus, ['paid', 'unpaid'], true)
            || ($paymentStatus === 'paid' && !in_array($paymentMethod, ['cash', 'transfer'], true))) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                'SELECT status, payment_status, payment_method, paid_amount
                 FROM requests WHERE id = :id FOR UPDATE'
            );
            $request->execute([':id' => (int) $requestId]);
            $requestData = $request->fetch(PDO::FETCH_ASSOC);
            if (!$requestData) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($requestData['status'] !== 'completed') {
                $this->conn->rollBack();
                return 'not_completed';
            }

            if ($paymentStatus === 'paid') {
                if ($requestData['payment_status'] === 'paid') {
                    $this->conn->rollBack();
                    return 'already_paid';
                }
                $amount = $this->collectionAmount((int) $requestId);
                if ($amount === null || !is_numeric($amount) || (float) $amount > 9999999999.99) {
                    $this->conn->rollBack();
                    return 'amount';
                }
                $update = $this->conn->prepare(
                    "UPDATE requests
                     SET payment_status = 'paid', payment_method = :payment_method,
                         paid_amount = :paid_amount, paid_at = NOW(), updated_at = updated_at
                     WHERE id = :id AND payment_status = 'unpaid'"
                );
                $update->execute([
                    ':payment_method' => $paymentMethod,
                    ':paid_amount' => $amount,
                    ':id' => (int) $requestId,
                ]);
                if ($update->rowCount() !== 1) {
                    $this->conn->rollBack();
                    return 'already_paid';
                }
                $methodLabel = $paymentMethod === 'cash' ? 'tiền mặt' : 'chuyển khoản';
                $note = 'Admin xác nhận đã thu tiền ' . number_format((float) $amount, 2, ',', '.')
                    . "\u{00A0}₫ bằng " . $methodLabel . '.';
            } else {
                if ($requestData['payment_status'] !== 'paid') {
                    $this->conn->rollBack();
                    return 'already_unpaid';
                }
                $update = $this->conn->prepare(
                    "UPDATE requests
                     SET payment_status = 'unpaid', payment_method = NULL,
                         paid_amount = NULL, paid_at = NULL, updated_at = updated_at
                     WHERE id = :id AND payment_status = 'paid'"
                );
                $update->execute([':id' => (int) $requestId]);
                if ($update->rowCount() !== 1) {
                    $this->conn->rollBack();
                    return 'already_unpaid';
                }
                $note = 'Admin hủy xác nhận đã thu tiền.';
            }

            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'completed',
                ':note' => $note,
                ':changed_by' => (int) $adminId,
            ]);
            $this->conn->commit();
            return $paymentStatus;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function collectionAmount($requestId)
    {
        $phoneOrder = $this->conn->prepare(
            "SELECT quoted_amount FROM requests WHERE id = :request_id AND source = 'phone'"
        );
        $phoneOrder->execute([':request_id' => (int) $requestId]);
        $phoneAmount = $phoneOrder->fetchColumn();
        if ($phoneAmount !== false) {
            return $phoneAmount === null ? null : (string) $phoneAmount;
        }

        $quote = $this->conn->prepare(
            "SELECT total_amount FROM quotes
             WHERE request_id = :request_id AND status = 'accepted'
             ORDER BY id DESC LIMIT 1"
        );
        $quote->execute([':request_id' => (int) $requestId]);
        $amount = $quote->fetchColumn();
        if ($amount !== false) {
            return (string) $amount;
        }

        $report = $this->conn->prepare(
            'SELECT repair_reports.labor_cost
                    + COALESCE(SUM(report_parts.qty * report_parts.unit_price), 0) AS total_amount
             FROM repair_reports
             LEFT JOIN report_parts ON report_parts.report_id = repair_reports.id
             WHERE repair_reports.request_id = :request_id
             GROUP BY repair_reports.id, repair_reports.labor_cost
             LIMIT 1'
        );
        $report->execute([':request_id' => (int) $requestId]);
        $amount = $report->fetchColumn();
        return $amount === false ? null : (string) $amount;
    }

    public function countReviews($rating, $technicianId)
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        if ($rating > 0) {
            $conditions[] = 'reviews.rating = :rating';
            $parameters[':rating'] = (int) $rating;
        }
        if ($technicianId > 0) {
            $conditions[] = 'requests.technician_id = :technician_id';
            $parameters[':technician_id'] = (int) $technicianId;
        }
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM reviews
             INNER JOIN requests ON requests.id = reviews.request_id
             WHERE ' . implode(' AND ', $conditions)
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function getReviews($rating, $technicianId, $limit, $offset)
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        if ($rating > 0) {
            $conditions[] = 'reviews.rating = :rating';
            $parameters[':rating'] = (int) $rating;
        }
        if ($technicianId > 0) {
            $conditions[] = 'requests.technician_id = :technician_id';
            $parameters[':technician_id'] = (int) $technicianId;
        }
        $statement = $this->conn->prepare(
            'SELECT reviews.id, reviews.request_id, reviews.rating, reviews.comment, reviews.created_at,
                    COALESCE(customer_users.full_name, requests.guest_name) AS customer_name, requests.code,
                    technician_users.full_name AS technician_name
             FROM reviews
             INNER JOIN requests ON requests.id = reviews.request_id
             LEFT JOIN users AS customer_users ON customer_users.id = reviews.customer_id
             LEFT JOIN technicians ON technicians.id = requests.technician_id
             LEFT JOIN users AS technician_users ON technician_users.id = technicians.user_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY reviews.created_at DESC, reviews.id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_INT);
        }
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function suggestTechnicians($requestId)
    {
        $requestId = (int) $requestId;
        if ($requestId <= 0) {
            return [];
        }

        $requestStatement = $this->conn->prepare(
            'SELECT requests.preferred_time, services.est_minutes
             FROM requests
             INNER JOIN services ON services.id = requests.service_id
             WHERE requests.id = :request_id LIMIT 1'
        );
        $requestStatement->execute([':request_id' => $requestId]);
        $request = $requestStatement->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            return [];
        }

        $preferredTimestamp = !empty($request['preferred_time']) ? strtotime($request['preferred_time']) : false;
        $hasPreferredTime = $preferredTimestamp !== false;
        $scheduleStart = $hasPreferredTime ? date('Y-m-d H:i:s', $preferredTimestamp) : null;
        $scheduleEnd = $hasPreferredTime
            ? date('Y-m-d H:i:s', $preferredTimestamp + max(1, (int) $request['est_minutes']) * 60)
            : null;

        $statement = $this->conn->prepare(
            "SELECT t.id, t.specialty, t.experience_years, t.status AS technician_status,
                    u.full_name,
                    categories.name AS category_name,
                    COALESCE(workload.active_requests, 0) AS active_requests,
                    CASE
                        WHEN :has_schedule = 1 AND EXISTS (
                            SELECT 1
                            FROM schedules scheduled
                            WHERE scheduled.technician_id = t.id
                              AND scheduled.start_time < :schedule_end
                              AND scheduled.end_time > :schedule_start
                              AND (scheduled.request_id IS NULL OR scheduled.request_id <> :schedule_request_id)
                        ) THEN 1
                        ELSE 0
                    END AS schedule_conflict
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             INNER JOIN requests request_row ON request_row.id = :request_category_id
             INNER JOIN services ON services.id = request_row.service_id
             INNER JOIN service_categories categories ON categories.id = services.category_id
             LEFT JOIN (
                 SELECT technician_id, COUNT(*) AS active_requests
                 FROM requests
                 WHERE status IN ('received', 'checking', 'waiting_parts', 'repairing')
                   AND id <> :workload_request_id
                 GROUP BY technician_id
             ) workload ON workload.technician_id = t.id
             WHERE u.role = 'technician' AND u.status = 1 AND t.status <> 'off'"
        );
        $statement->execute([
            ':has_schedule' => $hasPreferredTime ? 1 : 0,
            ':schedule_end' => $scheduleEnd,
            ':schedule_start' => $scheduleStart,
            ':schedule_request_id' => $requestId,
            ':request_category_id' => $requestId,
            ':workload_request_id' => $requestId,
        ]);
        $technicians = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($technicians as &$technician) {
            $activeRequests = (int) $technician['active_requests'];
            $experienceYears = max(0, (int) $technician['experience_years']);
            $specialty = $this->normalizeSuggestionText($technician['specialty'] ?? '');
            $category = $this->normalizeSuggestionText($technician['category_name'] ?? '');
            $specialtyMatch = $specialty !== '' && $category !== ''
                && (strpos($specialty, $category) !== false || strpos($category, $specialty) !== false);
            $technician['active_requests'] = $activeRequests;
            $technician['experience_years'] = $experienceYears;
            $technician['suggestion_score'] =
                ($specialtyMatch ? 50 : 0)
                + ($technician['technician_status'] === 'available'
                    ? 20
                    : ($technician['technician_status'] === 'busy' ? 10 : 0))
                + 20 - ($activeRequests * 5)
                + ($hasPreferredTime ? ((int) $technician['schedule_conflict'] === 1 ? -100 : 15) : 0)
                + min(10, $experienceYears);
        }
        unset($technician);

        usort($technicians, static function ($first, $second) {
            if ($first['suggestion_score'] !== $second['suggestion_score']) {
                return $second['suggestion_score'] <=> $first['suggestion_score'];
            }
            if ($first['active_requests'] !== $second['active_requests']) {
                return $first['active_requests'] <=> $second['active_requests'];
            }
            if ($first['experience_years'] !== $second['experience_years']) {
                return $second['experience_years'] <=> $first['experience_years'];
            }
            return strcasecmp($first['full_name'], $second['full_name']);
        });

        return $technicians;
    }

    private function normalizeSuggestionText($value)
    {
        $value = mb_strtolower(trim((string) $value), 'UTF-8');
        $value = strtr($value, [
            'à' => 'a', 'á' => 'a', 'ả' => 'a', 'ã' => 'a', 'ạ' => 'a',
            'ă' => 'a', 'ằ' => 'a', 'ắ' => 'a', 'ẳ' => 'a', 'ẵ' => 'a', 'ặ' => 'a',
            'â' => 'a', 'ầ' => 'a', 'ấ' => 'a', 'ẩ' => 'a', 'ẫ' => 'a', 'ậ' => 'a',
            'è' => 'e', 'é' => 'e', 'ẻ' => 'e', 'ẽ' => 'e', 'ẹ' => 'e',
            'ê' => 'e', 'ề' => 'e', 'ế' => 'e', 'ể' => 'e', 'ễ' => 'e', 'ệ' => 'e',
            'ì' => 'i', 'í' => 'i', 'ỉ' => 'i', 'ĩ' => 'i', 'ị' => 'i',
            'ò' => 'o', 'ó' => 'o', 'ỏ' => 'o', 'õ' => 'o', 'ọ' => 'o',
            'ô' => 'o', 'ồ' => 'o', 'ố' => 'o', 'ổ' => 'o', 'ỗ' => 'o', 'ộ' => 'o',
            'ơ' => 'o', 'ờ' => 'o', 'ớ' => 'o', 'ở' => 'o', 'ỡ' => 'o', 'ợ' => 'o',
            'ù' => 'u', 'ú' => 'u', 'ủ' => 'u', 'ũ' => 'u', 'ụ' => 'u',
            'ư' => 'u', 'ừ' => 'u', 'ứ' => 'u', 'ử' => 'u', 'ữ' => 'u', 'ự' => 'u',
            'ỳ' => 'y', 'ý' => 'y', 'ỷ' => 'y', 'ỹ' => 'y', 'ỵ' => 'y',
            'đ' => 'd',
        ]);
        return preg_replace('/\p{Mn}+/u', '', $value);
    }

    public function updatePriority($id, $priority)
    {
        $statement = $this->conn->prepare(
            "UPDATE requests
             SET priority = :priority,
                 updated_at = CASE WHEN status = 'completed' THEN updated_at ELSE CURRENT_TIMESTAMP END
             WHERE id = :id"
        );
        $statement->execute([':priority' => $priority, ':id' => (int) $id]);
        if ($statement->rowCount() > 0) {
            return true;
        }
        $check = $this->conn->prepare('SELECT id FROM requests WHERE id = :id');
        $check->execute([':id' => (int) $id]);
        return $check->fetchColumn() !== false;
    }

    public function assign($requestId, $technicianId, $startTime, $endTime, $adminId)
    {
        $this->conn->beginTransaction();
        try {
            $requestStatement = $this->conn->prepare(
                'SELECT requests.status, requests.source, requests.technician_id,
                        requests.travel_fee_status, services.est_minutes
                 FROM requests INNER JOIN services ON services.id = requests.service_id
                 WHERE requests.id = :id FOR UPDATE'
            );
            $requestStatement->execute([':id' => (int) $requestId]);
            $request = $requestStatement->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if (in_array($request['status'], ['completed', 'cancelled'], true)) {
                $this->conn->rollBack();
                return 'closed';
            }
            if ($request['source'] === 'phone' && $request['status'] === 'awaiting_customer') {
                $this->conn->rollBack();
                return 'awaiting_customer';
            }
            if ($request['source'] === 'phone'
                && in_array($request['travel_fee_status'], ['tracking', 'awaiting_customer', 'accepted'], true)) {
                $this->conn->rollBack();
                return 'travel_active';
            }

            $technician = $this->conn->prepare(
                "SELECT t.id, u.full_name FROM technicians t
                 INNER JOIN users u ON u.id = t.user_id
                 WHERE t.id = :id AND t.status <> 'off' AND u.status = 1 AND u.role = 'technician'
                 FOR UPDATE"
            );
            $technician->execute([':id' => (int) $technicianId]);
            $technicianData = $technician->fetch(PDO::FETCH_ASSOC);
            if (!$technicianData) {
                $this->conn->rollBack();
                return 'technician';
            }

            $start = is_string($startTime) ? DateTime::createFromFormat('Y-m-d\TH:i', $startTime) : false;
            $startErrors = DateTime::getLastErrors();
            $end = is_string($endTime) ? DateTime::createFromFormat('Y-m-d\TH:i', $endTime) : false;
            $endErrors = DateTime::getLastErrors();
            $validStart = $start && ($startErrors === false || ($startErrors['warning_count'] === 0 && $startErrors['error_count'] === 0))
                && $start->format('Y-m-d\TH:i') === $startTime;
            $validEnd = $end && ($endErrors === false || ($endErrors['warning_count'] === 0 && $endErrors['error_count'] === 0))
                && $end->format('Y-m-d\TH:i') === $endTime;
            if (!$validStart || !$validEnd || $end <= $start) {
                $this->conn->rollBack();
                return 'time';
            }

            $overlap = $this->conn->prepare(
                'SELECT COUNT(*) FROM schedules
                 WHERE technician_id = :technician_id AND start_time < :end_time AND end_time > :start_time
                   AND (request_id IS NULL OR request_id <> :request_id)'
            );
            $overlap->execute([
                ':technician_id' => (int) $technicianId,
                ':start_time' => $start->format('Y-m-d H:i:s'),
                ':end_time' => $end->format('Y-m-d H:i:s'),
                ':request_id' => (int) $requestId,
            ]);
            if ((int) $overlap->fetchColumn() > 0) {
                $this->conn->rollBack();
                return 'overlap';
            }

            $deleteSchedule = $this->conn->prepare('DELETE FROM schedules WHERE request_id = :request_id');
            $deleteSchedule->execute([':request_id' => (int) $requestId]);
            $schedule = $this->conn->prepare(
                'INSERT INTO schedules (technician_id, request_id, start_time, end_time, note)
                 VALUES (:technician_id, :request_id, :start_time, :end_time, :note)'
            );
            $schedule->execute([
                ':technician_id' => (int) $technicianId,
                ':request_id' => (int) $requestId,
                ':start_time' => $start->format('Y-m-d H:i:s'),
                ':end_time' => $end->format('Y-m-d H:i:s'),
                ':note' => 'Lịch phân công yêu cầu',
            ]);

            $newStatus = $request['status'] === 'pending' ? 'received' : $request['status'];
            $oldTechnicianId = (int) ($request['technician_id'] ?? 0);
            $technicianChanged = $oldTechnicianId !== (int) $technicianId;
            $updateSql = 'UPDATE requests SET technician_id = :technician_id, status = :status';
            if ($request['source'] === 'phone' && $technicianChanged) {
                $updateSql .= ',
                    location_url = NULL, location_updated_at = NULL,
                    customer_location_lat = NULL, customer_location_lng = NULL,
                    customer_location_accuracy = NULL, customer_location_shared_at = NULL,
                    technician_location_shared_at = NULL, travel_start_lat = NULL,
                    travel_start_lng = NULL, travel_last_lat = NULL,
                    travel_last_lng = NULL, travel_last_point_at = NULL';
            }
            $update = $this->conn->prepare($updateSql . ' WHERE id = :id');
            $update->execute([
                ':technician_id' => (int) $technicianId,
                ':status' => $newStatus,
                ':id' => (int) $requestId,
            ]);
            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => $newStatus,
                ':note' => 'Đã phân công kỹ thuật viên: ' . $technicianData['full_name'],
                ':changed_by' => (int) $adminId,
            ]);
            if ($oldTechnicianId > 0 && $oldTechnicianId !== (int) $technicianId) {
                $this->syncTechnicianStatus($oldTechnicianId);
            }
            $this->syncTechnicianStatus((int) $technicianId);
            $this->conn->commit();
            return 'assigned';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function cancel($requestId, $reason, $adminId)
    {
        $this->conn->beginTransaction();
        try {
            $check = $this->conn->prepare(
                'SELECT status, technician_id FROM requests WHERE id = :id FOR UPDATE'
            );
            $check->execute([':id' => (int) $requestId]);
            $request = $check->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] === 'completed' || $request['status'] === 'cancelled') {
                $this->conn->rollBack();
                return 'closed';
            }
            $update = $this->conn->prepare(
                "UPDATE requests
                 SET status = 'cancelled', location_url = NULL, location_updated_at = NULL,
                     customer_location_lat = NULL, customer_location_lng = NULL,
                     customer_location_accuracy = NULL, customer_location_shared_at = NULL,
                     technician_location_shared_at = NULL, travel_start_lat = NULL,
                     travel_start_lng = NULL, travel_last_lat = NULL,
                     travel_last_lng = NULL, travel_last_point_at = NULL
                 WHERE id = :id"
            );
            $update->execute([':id' => (int) $requestId]);
            $schedule = $this->conn->prepare('DELETE FROM schedules WHERE request_id = :request_id');
            $schedule->execute([':request_id' => (int) $requestId]);
            $log = $this->conn->prepare(
                "INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, 'cancelled', :note, :changed_by)"
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':note' => 'Admin hủy yêu cầu: ' . $reason,
                ':changed_by' => (int) $adminId,
            ]);
            if ((int) $request['technician_id'] > 0) {
                $this->syncTechnicianStatus((int) $request['technician_id']);
            }
            $this->conn->commit();
            return 'cancelled';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function syncTechnicianStatus($technicianId)
    {
        $busyCheck = $this->conn->prepare(
            "SELECT COUNT(*) FROM requests
             WHERE technician_id = :technician_id AND status IN ('checking', 'repairing')"
        );
        $busyCheck->execute([':technician_id' => (int) $technicianId]);
        $status = (int) $busyCheck->fetchColumn() > 0 ? 'busy' : 'available';
        $update = $this->conn->prepare(
            "UPDATE technicians SET status = :status
             WHERE id = :id AND status <> 'off'"
        );
        $update->execute([
            ':status' => $status,
            ':id' => (int) $technicianId,
        ]);
    }
}
