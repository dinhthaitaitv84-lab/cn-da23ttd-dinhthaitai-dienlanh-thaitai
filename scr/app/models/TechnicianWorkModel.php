<?php
require_once __DIR__ . '/../../config/database.php';

class TechnicianWorkModel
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

    public function getTechnicianId($userId)
    {
        $statement = $this->conn->prepare(
            "SELECT technicians.id FROM technicians
             INNER JOIN users ON users.id = technicians.user_id
             WHERE technicians.user_id = :user_id AND users.role = 'technician' AND users.status = 1"
        );
        $statement->execute([':user_id' => (int) $userId]);
        $id = $statement->fetchColumn();
        if ($id === false) {
            throw new RuntimeException('Không tìm thấy hồ sơ kỹ thuật viên đang hoạt động.');
        }
        return (int) $id;
    }

    public function getDashboardStats($technicianId)
    {
        $statement = $this->conn->prepare(
            "SELECT
                SUM(CASE WHEN requests.status IN ('received', 'checking', 'waiting_parts', 'repairing', 'quoted')
                    AND requests.preferred_time >= CURRENT_DATE
                    AND requests.preferred_time < DATE_ADD(CURRENT_DATE, INTERVAL 1 DAY)
                    THEN 1 ELSE 0 END) AS today_jobs,
                SUM(CASE WHEN requests.status IN ('checking', 'repairing', 'quoted') THEN 1 ELSE 0 END) AS in_progress,
                SUM(CASE WHEN requests.status = 'waiting_parts' THEN 1 ELSE 0 END) AS waiting_parts,
                (SELECT COUNT(DISTINCT completed_requests.id)
                 FROM requests AS completed_requests
                 INNER JOIN request_logs ON request_logs.request_id = completed_requests.id
                 WHERE completed_requests.technician_id = :completed_technician_id
                   AND completed_requests.status = 'completed'
                   AND request_logs.status = 'completed'
                   AND request_logs.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL WEEKDAY(CURRENT_DATE) DAY)
                   AND request_logs.created_at < DATE_ADD(
                       DATE_SUB(CURRENT_DATE, INTERVAL WEEKDAY(CURRENT_DATE) DAY),
                       INTERVAL 7 DAY
                   )
                ) AS completed_week
             FROM requests WHERE requests.technician_id = :technician_id"
        );
        $statement->execute([
            ':completed_technician_id' => (int) $technicianId,
            ':technician_id' => (int) $technicianId,
        ]);
        $stats = $statement->fetch(PDO::FETCH_ASSOC);
        return [
            'today_jobs' => (int) ($stats['today_jobs'] ?? 0),
            'in_progress' => (int) ($stats['in_progress'] ?? 0),
            'waiting_parts' => (int) ($stats['waiting_parts'] ?? 0),
            'completed_week' => (int) ($stats['completed_week'] ?? 0),
        ];
    }

    public function getRecentJobs($technicianId)
    {
        $statement = $this->conn->prepare(
            'SELECT requests.id, requests.code, requests.title, requests.status, requests.priority,
                    requests.source, requests.preferred_time, requests.created_at,
                    services.name AS service_name,
                    COALESCE(users.full_name, requests.guest_name) AS customer_name
             FROM requests
             INNER JOIN services ON services.id = requests.service_id
             LEFT JOIN users ON users.id = requests.customer_id
             WHERE requests.technician_id = :technician_id
               AND requests.status IN (\'received\', \'checking\', \'waiting_parts\', \'repairing\', \'quoted\')
             ORDER BY FIELD(requests.priority, \'urgent\', \'high\', \'normal\', \'low\'),
                      requests.preferred_time ASC, requests.updated_at DESC
             LIMIT 5'
        );
        $statement->execute([':technician_id' => (int) $technicianId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getUpcomingSchedule($technicianId, $limit = 4)
    {
        $statement = $this->conn->prepare(
            "SELECT schedules.start_time, schedules.end_time, schedules.note,
                    requests.id AS request_id, requests.code, requests.title, requests.status, requests.source,
                    COALESCE(users.full_name, requests.guest_name) AS customer_name
             FROM schedules
             LEFT JOIN requests ON requests.id = schedules.request_id
             LEFT JOIN users ON users.id = requests.customer_id
             WHERE schedules.technician_id = :technician_id
               AND schedules.end_time >= NOW()
               AND (requests.id IS NULL OR requests.status NOT IN ('completed', 'cancelled'))
             ORDER BY schedules.start_time
             LIMIT :limit"
        );
        $statement->bindValue(':technician_id', (int) $technicianId, PDO::PARAM_INT);
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countJobs($technicianId, $status, $search)
    {
        $sql = 'SELECT COUNT(*) FROM requests
                INNER JOIN services ON services.id = requests.service_id
                WHERE technician_id = :technician_id';
        $parameters = [':technician_id' => (int) $technicianId];
        if ($status !== '') {
            $sql .= ' AND requests.status = :status';
            $parameters[':status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND code LIKE :search';
            $parameters[':search'] = '%' . $search . '%';
        }
        $statement = $this->conn->prepare($sql);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function countActiveJobs($technicianId)
    {
        $statement = $this->conn->prepare(
            "SELECT COUNT(*) FROM requests
             WHERE technician_id = :technician_id
               AND status IN ('received', 'checking', 'waiting_parts', 'repairing', 'quoted')"
        );
        $statement->execute([':technician_id' => (int) $technicianId]);
        return (int) $statement->fetchColumn();
    }

    public function getJobs($technicianId, $status, $search, $limit, $offset)
    {
        $sql = 'SELECT requests.id, requests.code, requests.title, requests.status, requests.priority,
                       requests.source, requests.preferred_time, requests.created_at,
                       services.name AS service_name,
                       COALESCE(users.full_name, requests.guest_name) AS customer_name
                FROM requests
                INNER JOIN services ON services.id = requests.service_id
                LEFT JOIN users ON users.id = requests.customer_id
                WHERE requests.technician_id = :technician_id';
        $parameters = [':technician_id' => (int) $technicianId];
        if ($status !== '') {
            $sql .= ' AND requests.status = :status';
            $parameters[':status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND requests.code LIKE :search';
            $parameters[':search'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY requests.updated_at DESC, requests.id DESC LIMIT :limit OFFSET :offset';
        $statement = $this->conn->prepare($sql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findJob($requestId, $technicianId)
    {
        $statement = $this->conn->prepare(
            'SELECT requests.id, requests.code, requests.title, requests.description, requests.address,
                    requests.preferred_time, requests.priority, requests.status, requests.created_at,
                   requests.payment_status, requests.payment_method, requests.paid_amount, requests.paid_at,
                    requests.customer_id, requests.guest_name, requests.guest_phone, requests.source,
                    requests.quoted_amount, requests.tech_accepted_at, requests.location_url,
                    requests.location_updated_at,
                    requests.travel_fee_status, requests.travel_distance_km,
                    requests.travel_fee_amount, requests.customer_location_lat,
                    requests.customer_location_lng, requests.customer_location_accuracy,
                    requests.customer_location_shared_at, requests.technician_location_shared_at,
                    services.name AS service_name,
                    COALESCE(users.full_name, requests.guest_name) AS customer_name,
                    COALESCE(users.phone, requests.guest_phone) AS customer_phone,
                    devices.name AS device_name, devices.brand AS device_brand, devices.model AS device_model
             FROM requests
             INNER JOIN services ON services.id = requests.service_id
             LEFT JOIN users ON users.id = requests.customer_id
             LEFT JOIN devices ON devices.id = requests.device_id
             WHERE requests.id = :id AND requests.technician_id = :technician_id LIMIT 1'
        );
        $statement->execute([
            ':id' => (int) $requestId,
            ':technician_id' => (int) $technicianId,
        ]);
        $job = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$job) {
            return null;
        }

        $images = $this->conn->prepare(
            'SELECT file_path FROM request_images WHERE request_id = :request_id ORDER BY id'
        );
        $images->execute([':request_id' => (int) $requestId]);
        $job['images'] = $images->fetchAll(PDO::FETCH_COLUMN);

        $logs = $this->conn->prepare(
            'SELECT request_logs.status, request_logs.note, request_logs.created_at, users.full_name AS changed_by_name
             FROM request_logs INNER JOIN users ON users.id = request_logs.changed_by
             WHERE request_logs.request_id = :request_id
             ORDER BY request_logs.created_at DESC, request_logs.id DESC'
        );
        $logs->execute([':request_id' => (int) $requestId]);
        $job['logs'] = $logs->fetchAll(PDO::FETCH_ASSOC);

        $schedule = $this->conn->prepare(
            'SELECT start_time, end_time, note FROM schedules
             WHERE request_id = :request_id AND technician_id = :technician_id
             ORDER BY start_time DESC LIMIT 1'
        );
        $schedule->execute([
            ':request_id' => (int) $requestId,
            ':technician_id' => (int) $technicianId,
        ]);
        $job['schedule'] = $schedule->fetch(PDO::FETCH_ASSOC);

        $report = $this->conn->prepare(
            'SELECT id, cause, solution, labor_cost, warranty_months
             FROM repair_reports WHERE request_id = :request_id LIMIT 1'
        );
        $report->execute([':request_id' => (int) $requestId]);
        $job['report'] = $report->fetch(PDO::FETCH_ASSOC);
        $job['report_parts'] = [];
        if ($job['report']) {
            $reportParts = $this->conn->prepare(
                'SELECT report_parts.part_id, report_parts.qty, report_parts.unit_price,
                        parts.name, parts.sku, parts.unit
                 FROM report_parts INNER JOIN parts ON parts.id = report_parts.part_id
                 WHERE report_parts.report_id = :report_id ORDER BY parts.name'
            );
            $reportParts->execute([':report_id' => (int) $job['report']['id']]);
            $job['report_parts'] = $reportParts->fetchAll(PDO::FETCH_ASSOC);
        }

        $parts = $this->conn->prepare(
            'SELECT id, name, sku, unit, price, stock_qty
             FROM parts WHERE status = 1 AND (stock_qty > 0 OR id IN (
                 SELECT report_parts.part_id FROM report_parts
                 INNER JOIN repair_reports ON repair_reports.id = report_parts.report_id
                 WHERE repair_reports.request_id = :request_id
             )) ORDER BY name'
        );
        $parts->execute([':request_id' => (int) $requestId]);
        $job['parts'] = $parts->fetchAll(PDO::FETCH_ASSOC);

        $quote = $this->conn->prepare(
            'SELECT total_amount, status, created_at FROM quotes
             WHERE request_id = :request_id ORDER BY id DESC LIMIT 1'
        );
        $quote->execute([':request_id' => (int) $requestId]);
        $job['quote'] = $quote->fetch(PDO::FETCH_ASSOC);
        $job['collection_amount'] = $this->collectionAmount((int) $requestId);

        return $job;
    }

    public function collectPayment($requestId, $technicianId, $userId, $paymentMethod)
    {
        if (!in_array($paymentMethod, ['cash', 'transfer'], true)) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                'SELECT status, technician_id, payment_status
                 FROM requests WHERE id = :id FOR UPDATE'
            );
            $request->execute([':id' => (int) $requestId]);
            $requestData = $request->fetch(PDO::FETCH_ASSOC);
            if (!$requestData || (int) $requestData['technician_id'] !== (int) $technicianId) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($requestData['status'] !== 'completed') {
                $this->conn->rollBack();
                return 'not_completed';
            }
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
            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'completed',
                ':note' => 'Đã thu tiền ' . number_format((float) $amount, 2, ',', '.') . "\u{00A0}₫ bằng " . $methodLabel . '.',
                ':changed_by' => (int) $userId,
            ]);
            $this->conn->commit();
            return 'paid';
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

    public function updateStatus($requestId, $technicianId, $status, $note, $userId)
    {
        $allowedTransitions = [
            'received' => ['checking'],
            'checking' => ['waiting_parts', 'repairing'],
            'waiting_parts' => ['repairing'],
            'repairing' => ['completed'],
        ];
        if (!in_array($status, ['checking', 'waiting_parts', 'repairing', 'completed'], true)
            || strlen($note) > 5000) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                'SELECT status, source, travel_fee_status FROM requests
                 WHERE id = :id AND technician_id = :technician_id FOR UPDATE'
            );
            $lock->execute([
                ':id' => (int) $requestId,
                ':technician_id' => (int) $technicianId,
            ]);
            $requestData = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$requestData) {
                $this->conn->rollBack();
                return 'missing';
            }
            $currentStatus = $requestData['status'];
            if ($requestData['source'] === 'phone' && $currentStatus === 'received' && $status === 'checking') {
                $this->conn->rollBack();
                return 'phone_accept_required';
            }
            if ($requestData['source'] === 'phone'
                && in_array($status, ['waiting_parts', 'repairing'], true)
                && !in_array($requestData['travel_fee_status'], ['accepted', 'free_first_phone_order'], true)) {
                $this->conn->rollBack();
                return 'travel_fee_required';
            }
            if ($requestData['source'] === 'phone' && $status === 'completed') {
                $this->conn->rollBack();
                return 'phone_completion_required';
            }
            if (!isset($allowedTransitions[$currentStatus])
                || !in_array($status, $allowedTransitions[$currentStatus], true)) {
                $this->conn->rollBack();
                return 'transition';
            }

            if ($status === 'completed') {
                $reportCheck = $this->conn->prepare(
                    'SELECT id FROM repair_reports WHERE request_id = :request_id'
                );
                $reportCheck->execute([':request_id' => (int) $requestId]);
                if ($reportCheck->fetchColumn() === false) {
                    $this->conn->rollBack();
                    return 'report_required';
                }
                $quoteCheck = $this->conn->prepare(
                    "SELECT id FROM quotes WHERE request_id = :request_id AND status = 'accepted'
                     ORDER BY id DESC LIMIT 1"
                );
                $quoteCheck->execute([':request_id' => (int) $requestId]);
                if ($quoteCheck->fetchColumn() === false) {
                    $this->conn->rollBack();
                    return 'quote_required';
                }

                $items = $this->conn->prepare(
                    'SELECT report_parts.part_id, report_parts.qty
                     FROM report_parts INNER JOIN repair_reports
                       ON repair_reports.id = report_parts.report_id
                     WHERE repair_reports.request_id = :request_id'
                );
                $items->execute([':request_id' => (int) $requestId]);
                foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $item) {
                    $stock = $this->conn->prepare(
                        'UPDATE parts SET stock_qty = stock_qty - CEIL(:qty)
                         WHERE id = :id AND status = 1 AND stock_qty >= CEIL(:minimum_qty)'
                    );
                    $stock->execute([
                        ':qty' => (float) $item['qty'],
                        ':id' => (int) $item['part_id'],
                        ':minimum_qty' => (float) $item['qty'],
                    ]);
                    if ($stock->rowCount() !== 1) {
                        $this->conn->rollBack();
                        return 'stock';
                    }
                }
            }

            $update = $this->conn->prepare('UPDATE requests SET status = :status WHERE id = :id');
            $update->execute([':status' => $status, ':id' => (int) $requestId]);
            if ($requestData['source'] === 'phone'
                && $requestData['travel_fee_status'] === 'free_first_phone_order'
                && $currentStatus === 'checking'
                && in_array($status, ['waiting_parts', 'repairing'], true)) {
                $clearLocation = $this->conn->prepare(
                    'UPDATE requests
                     SET location_url = NULL, location_updated_at = NULL,
                         customer_location_lat = NULL, customer_location_lng = NULL,
                         customer_location_accuracy = NULL, travel_last_lat = NULL,
                         travel_last_lng = NULL, travel_last_point_at = NULL,
                         customer_location_shared_at = NULL, technician_location_shared_at = NULL
                     WHERE id = :id'
                );
                $clearLocation->execute([':id' => (int) $requestId]);
            }
            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => $status,
                ':note' => $note !== '' ? $note : null,
                ':changed_by' => (int) $userId,
            ]);

            $busyCheck = $this->conn->prepare(
                "SELECT COUNT(*) FROM requests WHERE technician_id = :technician_id
                 AND status IN ('checking', 'repairing')"
            );
            $busyCheck->execute([':technician_id' => (int) $technicianId]);
            $technicianStatus = (int) $busyCheck->fetchColumn() > 0 ? 'busy' : 'available';
            $setTechnicianStatus = $this->conn->prepare(
                'UPDATE technicians SET status = :status WHERE id = :id'
            );
            $setTechnicianStatus->execute([
                ':status' => $technicianStatus,
                ':id' => (int) $technicianId,
            ]);

            $this->conn->commit();
            return 'updated';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function saveReport($requestId, $technicianId, $userId, $data)
    {
        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                "SELECT status FROM requests
                 WHERE id = :id AND technician_id = :technician_id FOR UPDATE"
            );
            $request->execute([
                ':id' => (int) $requestId,
                ':technician_id' => (int) $technicianId,
            ]);
            $status = $request->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if (in_array($status, ['completed', 'cancelled'], true)) {
                $this->conn->rollBack();
                return 'closed';
            }

            $report = $this->conn->prepare(
                'SELECT id FROM repair_reports WHERE request_id = :request_id FOR UPDATE'
            );
            $report->execute([':request_id' => (int) $requestId]);
            $reportId = $report->fetchColumn();
            if ($reportId === false) {
                $insert = $this->conn->prepare(
                    'INSERT INTO repair_reports (request_id, cause, solution, labor_cost, warranty_months)
                     VALUES (:request_id, :cause, :solution, :labor_cost, :warranty_months)'
                );
                $insert->execute([
                    ':request_id' => (int) $requestId,
                    ':cause' => $data['cause'] !== '' ? $data['cause'] : null,
                    ':solution' => $data['solution'] !== '' ? $data['solution'] : null,
                    ':labor_cost' => $data['labor_cost'],
                    ':warranty_months' => (int) $data['warranty_months'],
                ]);
                $reportId = (int) $this->conn->lastInsertId();
            } else {
                $update = $this->conn->prepare(
                    'UPDATE repair_reports SET cause = :cause, solution = :solution,
                     labor_cost = :labor_cost, warranty_months = :warranty_months WHERE id = :id'
                );
                $update->execute([
                    ':cause' => $data['cause'] !== '' ? $data['cause'] : null,
                    ':solution' => $data['solution'] !== '' ? $data['solution'] : null,
                    ':labor_cost' => $data['labor_cost'],
                    ':warranty_months' => (int) $data['warranty_months'],
                    ':id' => (int) $reportId,
                ]);
            }

            $requested = [];
            foreach ($data['parts'] as $partId => $qty) {
                if ((int) $partId < 1 || !is_numeric($qty) || (float) $qty <= 0
                    || (float) $qty > 99999999.99
                    || number_format((float) $qty, 2, '.', '') !== (string) $qty) {
                    $this->conn->rollBack();
                    return 'invalid_parts';
                }
                $requested[(int) $partId] = (float) $qty;
            }

            foreach ($requested as $partId => $qty) {
                $part = $this->conn->prepare(
                    'SELECT stock_qty, price, status FROM parts WHERE id = :id FOR UPDATE'
                );
                $part->execute([':id' => $partId]);
                $partData = $part->fetch(PDO::FETCH_ASSOC);
                if (!$partData || (int) $partData['status'] !== 1
                    || $qty > (float) $partData['stock_qty']) {
                    $this->conn->rollBack();
                    return 'stock';
                }
            }

            $delete = $this->conn->prepare('DELETE FROM report_parts WHERE report_id = :report_id');
            $delete->execute([':report_id' => (int) $reportId]);
            $insertPart = $this->conn->prepare(
                'INSERT INTO report_parts (report_id, part_id, qty, unit_price)
                 SELECT :report_id, parts.id, :qty, parts.price
                 FROM parts WHERE parts.id = :part_id AND parts.status = 1'
            );
            foreach ($requested as $partId => $qty) {
                $insertPart->execute([
                    ':report_id' => (int) $reportId,
                    ':part_id' => $partId,
                    ':qty' => $qty,
                ]);
            }

            $invalidateQuotes = $this->conn->prepare(
                "UPDATE quotes SET status = 'draft'
                 WHERE request_id = :request_id AND status IN ('sent', 'accepted')"
            );
            $invalidateQuotes->execute([':request_id' => (int) $requestId]);
            $this->conn->commit();
            return 'saved';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function createQuote($requestId, $technicianId, $userId)
    {
        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                'SELECT status FROM requests WHERE id = :id AND technician_id = :technician_id FOR UPDATE'
            );
            $request->execute([
                ':id' => (int) $requestId,
                ':technician_id' => (int) $technicianId,
            ]);
            $status = $request->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if (!in_array($status, ['checking', 'repairing', 'quoted'], true)) {
                $this->conn->rollBack();
                return 'status';
            }

            $report = $this->conn->prepare(
                'SELECT id, labor_cost FROM repair_reports WHERE request_id = :request_id'
            );
            $report->execute([':request_id' => (int) $requestId]);
            $reportData = $report->fetch(PDO::FETCH_ASSOC);
            if (!$reportData) {
                $this->conn->rollBack();
                return 'report';
            }
            $parts = $this->conn->prepare(
                'SELECT COALESCE(SUM(report_parts.qty * report_parts.unit_price), 0)
                 FROM report_parts WHERE report_id = :report_id'
            );
            $parts->execute([':report_id' => (int) $reportData['id']]);
            $total = (float) $reportData['labor_cost'] + (float) $parts->fetchColumn();
            if ($total > 999999999999) {
                $this->conn->rollBack();
                return 'amount';
            }

            $replaceQuotes = $this->conn->prepare(
                "UPDATE quotes SET status = 'draft'
                 WHERE request_id = :request_id AND status IN ('sent', 'accepted')"
            );
            $replaceQuotes->execute([':request_id' => (int) $requestId]);

            $quote = $this->conn->prepare(
                "INSERT INTO quotes (request_id, total_amount, status)
                 VALUES (:request_id, :total_amount, 'sent')"
            );
            $quote->execute([
                ':request_id' => (int) $requestId,
                ':total_amount' => $total,
            ]);
            if ($status !== 'quoted') {
                $update = $this->conn->prepare("UPDATE requests SET status = 'quoted' WHERE id = :id");
                $update->execute([':id' => (int) $requestId]);
            }
            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'quoted',
                ':note' => 'Đã tạo báo giá: ' . number_format($total, 0, ',', '.') . "\u{00A0}₫",
                ':changed_by' => (int) $userId,
            ]);
            $busyCheck = $this->conn->prepare(
                "SELECT COUNT(*) FROM requests WHERE technician_id = :technician_id
                 AND status IN ('checking', 'repairing')"
            );
            $busyCheck->execute([':technician_id' => (int) $technicianId]);
            $technicianStatus = (int) $busyCheck->fetchColumn() > 0 ? 'busy' : 'available';
            $setTechnicianStatus = $this->conn->prepare(
                'UPDATE technicians SET status = :status WHERE id = :id'
            );
            $setTechnicianStatus->execute([
                ':status' => $technicianStatus,
                ':id' => (int) $technicianId,
            ]);
            $this->conn->commit();
            return 'quoted';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function countSchedule($technicianId, $start, $end)
    {
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM schedules
             WHERE technician_id = :technician_id
               AND start_time < :end_time AND end_time > :start_time'
        );
        $statement->execute([
            ':technician_id' => (int) $technicianId,
            ':start_time' => $start,
            ':end_time' => $end,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function getSchedule($technicianId, $start, $end, $limit = 10, $offset = 0)
    {
        $statement = $this->conn->prepare(
            'SELECT schedules.id, schedules.start_time, schedules.end_time, schedules.note,
                    requests.id AS request_id, requests.code, requests.title, requests.status, requests.source,
                    COALESCE(users.full_name, requests.guest_name) AS customer_name
             FROM schedules
             LEFT JOIN requests ON requests.id = schedules.request_id
             LEFT JOIN users ON users.id = requests.customer_id
             WHERE schedules.technician_id = :technician_id
               AND schedules.start_time < :end_time AND schedules.end_time > :start_time
             ORDER BY schedules.start_time LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':technician_id', (int) $technicianId, PDO::PARAM_INT);
        $statement->bindValue(':start_time', $start);
        $statement->bindValue(':end_time', $end);
        $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
