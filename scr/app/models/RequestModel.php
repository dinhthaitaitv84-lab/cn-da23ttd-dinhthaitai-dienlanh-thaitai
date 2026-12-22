<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/AdminRequestModel.php';

class RequestModel
{
    private const COMPLETION_CONFIRMATION_NOTE = 'Khách hàng xác nhận hoàn thành dịch vụ';

    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
        if (!($this->conn instanceof PDO)) {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
        }
    }

    public function getCustomerAddress($customerId)
    {
        $statement = $this->conn->prepare('SELECT address FROM users WHERE id = :id AND role = :role');
        $statement->execute([':id' => (int) $customerId, ':role' => 'customer']);
        return $statement->fetchColumn();
    }

    private function normalizePhone($phone)
    {
        $normalized = preg_replace('/\s+/', '', trim((string) $phone));
        if (strncmp($normalized, '+84', 3) === 0) {
            $normalized = '0' . substr($normalized, 3);
        }
        return $normalized;
    }

    private function insertRequestLog($requestId, $status, $note, $actorId)
    {
        $statement = $this->conn->prepare(
            'INSERT INTO request_logs (request_id, status, note, changed_by)
             VALUES (:request_id, :status, :note, :changed_by)'
        );
        $statement->execute([
            ':request_id' => (int) $requestId,
            ':status' => $status,
            ':note' => $note,
            ':changed_by' => (int) $actorId,
        ]);
    }

    public function createPhoneOrder(array $data, int $staffId)
    {
        $guestName = trim((string) ($data['guest_name'] ?? ''));
        $guestPhone = $this->normalizePhone($data['guest_phone'] ?? '');
        $title = trim((string) ($data['title'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $address = trim((string) ($data['address'] ?? ''));
        $preferredTime = (string) ($data['preferred_time'] ?? '');
        $serviceId = (int) ($data['service_id'] ?? 0);

        if ($staffId < 1 || $guestName === '' || mb_strlen($guestName) > 150
            || !preg_match('/^(?:0[35789]\d{8}|02\d{8,9})$/', $guestPhone) || strlen($guestPhone) > 30
            || $title === '' || mb_strlen($title) > 200
            || $address === '' || mb_strlen($address) > 500
            || strlen($description) > 65535
            || $serviceId < 1 || $preferredTime === ''
            || ($data['privacy_notice'] ?? '') !== '1') {
            throw new InvalidArgumentException('Thông tin đơn hotline không hợp lệ.');
        }

        $this->conn->beginTransaction();
        try {
            $service = $this->conn->prepare(
                'SELECT services.base_price
                 FROM services
                 INNER JOIN service_categories ON service_categories.id = services.category_id
                 WHERE services.id = :service_id AND services.status = 1 AND service_categories.status = 1
                 LIMIT 1'
            );
            $service->execute([':service_id' => $serviceId]);
            $basePrice = $service->fetchColumn();
            if ($basePrice === false) {
                throw new InvalidArgumentException('Dịch vụ đã chọn hiện không khả dụng.');
            }

            $quotedAmount = (int) $basePrice;
            $priorPhoneOrders = $this->conn->prepare(
                "SELECT COUNT(*) FROM requests
                 WHERE source = 'phone' AND guest_phone = :guest_phone AND status = 'completed'"
            );
            $priorPhoneOrders->execute([':guest_phone' => $guestPhone]);
            $travelFeeStatus = (int) $priorPhoneOrders->fetchColumn() > 0
                ? 'not_started'
                : 'free_first_phone_order';

            $code = $this->uniqueCode();
            $token = bin2hex(random_bytes(32));
            $statement = $this->conn->prepare(
                "INSERT INTO requests
                    (code, customer_id, service_id, device_id, guest_name, guest_phone, source, created_by,
                     title, description, address, preferred_time, priority, status, quoted_amount,
                     travel_fee_status,
                     tracking_token_hash, token_expires_at, confirm_expires_at)
                 VALUES
                    (:code, NULL, :service_id, NULL, :guest_name, :guest_phone, 'phone', :created_by,
                     :title, :description, :address, :preferred_time, 'normal', 'awaiting_customer', :quoted_amount,
                     :travel_fee_status,
                     :tracking_token_hash, DATE_ADD(NOW(), INTERVAL 60 DAY), DATE_ADD(NOW(), INTERVAL 24 HOUR))"
            );
            $statement->execute([
                ':code' => $code,
                ':service_id' => $serviceId,
                ':guest_name' => $guestName,
                ':guest_phone' => $guestPhone,
                ':created_by' => $staffId,
                ':title' => $title,
                ':description' => $description !== '' ? $description : null,
                ':address' => $address,
                ':preferred_time' => $preferredTime,
                ':quoted_amount' => $quotedAmount,
                ':travel_fee_status' => $travelFeeStatus,
                ':tracking_token_hash' => hash('sha256', $token),
            ]);
            $requestId = (int) $this->conn->lastInsertId();
            $this->insertRequestLog(
                $requestId,
                'awaiting_customer',
                'Nhân viên tạo đơn qua hotline; đã thông báo khách về việc lưu thông tin để xử lý đơn',
                $staffId
            );
            $this->conn->commit();
            return ['id' => $requestId, 'code' => $code, 'token' => $token];
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function regenerateTrackingToken(int $requestId, int $staffId)
    {
        if ($requestId < 1 || $staffId < 1) {
            return false;
        }

        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                "SELECT status, source FROM requests WHERE id = :id FOR UPDATE"
            );
            $request->execute([':id' => $requestId]);
            $data = $request->fetch(PDO::FETCH_ASSOC);
            if (!$data || $data['source'] !== 'phone' || $data['status'] !== 'awaiting_customer') {
                $this->conn->rollBack();
                return false;
            }

            $token = bin2hex(random_bytes(32));
            $update = $this->conn->prepare(
                'UPDATE requests
                 SET tracking_token_hash = :tracking_token_hash,
                     token_expires_at = DATE_ADD(NOW(), INTERVAL 60 DAY),
                     confirm_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                 WHERE id = :id'
            );
            $update->execute([
                ':tracking_token_hash' => hash('sha256', $token),
                ':id' => $requestId,
            ]);
            $this->insertRequestLog(
                $requestId,
                'awaiting_customer',
                'Nhân viên cấp lại liên kết theo dõi',
                $staffId
            );
            $this->conn->commit();
            return $token;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function fetchPhoneOrder($condition, array $parameters)
    {
        $statement = $this->conn->prepare(
            "SELECT requests.id, requests.code, requests.customer_id, requests.guest_name,
                    requests.guest_phone, requests.source, requests.created_by, requests.service_id,
                    requests.title, requests.description, requests.address, requests.preferred_time,
                    requests.priority, requests.status, requests.quoted_amount, requests.payment_status,
                    requests.payment_method, requests.paid_amount, requests.paid_at,
                    requests.token_expires_at, requests.confirm_expires_at, requests.customer_confirmed_at,
                    requests.confirmed_via, requests.tech_accepted_at, requests.location_url,
                    requests.location_updated_at, requests.travel_fee_status,
                    requests.travel_distance_km, requests.travel_fee_amount,
                    requests.customer_location_lat, requests.customer_location_lng,
                    requests.customer_location_accuracy, requests.customer_location_shared_at,
                    requests.technician_location_shared_at,
                    requests.travel_started_at, requests.travel_arrived_at,
                    requests.travel_confirm_expires_at, requests.created_at, requests.updated_at,
                    COALESCE(users.full_name, requests.guest_name) AS customer_name,
                    COALESCE(users.phone, requests.guest_phone) AS customer_phone,
                    services.name AS service_name, technicians.id AS technician_id,
                    technician_users.full_name AS technician_name,
                    technician_users.phone AS technician_phone, technicians.specialty AS technician_specialty
             FROM requests
             LEFT JOIN users ON users.id = requests.customer_id
             INNER JOIN services ON services.id = requests.service_id
             LEFT JOIN technicians ON technicians.id = requests.technician_id
             LEFT JOIN users AS technician_users ON technician_users.id = technicians.user_id
             WHERE requests.source = 'phone' AND " . $condition . '
             LIMIT 1'
        );
        $statement->execute($parameters);
        $request = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            return null;
        }

        $logs = $this->conn->prepare(
            'SELECT request_logs.status, request_logs.note, request_logs.created_at,
                    users.full_name AS changed_by_name
             FROM request_logs
             INNER JOIN users ON users.id = request_logs.changed_by
             WHERE request_logs.request_id = :request_id
             ORDER BY request_logs.created_at DESC, request_logs.id DESC'
        );
        $logs->execute([':request_id' => (int) $request['id']]);
        $request['logs'] = $logs->fetchAll(PDO::FETCH_ASSOC);
        $review = $this->conn->prepare(
            'SELECT rating, comment, created_at FROM reviews WHERE request_id = :request_id LIMIT 1'
        );
        $review->execute([':request_id' => (int) $request['id']]);
        $request['review'] = $review->fetch(PDO::FETCH_ASSOC);
        return $request;
    }

    public function findByTrackingToken(string $token)
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }
        return $this->fetchPhoneOrder(
            'requests.tracking_token_hash = :token_hash AND requests.token_expires_at > NOW()',
            [':token_hash' => hash('sha256', $token)]
        );
    }

    public function findPhoneOrderById(int $requestId)
    {
        if ($requestId < 1) {
            return null;
        }
        return $this->fetchPhoneOrder('requests.id = :request_id', [':request_id' => $requestId]);
    }

    public function getPhoneOrderStatusByToken(string $token)
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }
        $statement = $this->conn->prepare(
            "SELECT status, updated_at, location_url, location_updated_at, travel_fee_status,
                    travel_distance_km, travel_fee_amount, travel_confirm_expires_at,
                    customer_location_shared_at, technician_location_shared_at,
                    travel_last_lat, travel_last_lng
             FROM requests
             WHERE source = 'phone' AND tracking_token_hash = :token_hash
               AND token_expires_at > NOW()
             LIMIT 1"
        );
        $statement->execute([':token_hash' => hash('sha256', $token)]);
        $status = $statement->fetch(PDO::FETCH_ASSOC);
        return $status ?: null;
    }

    public function sharePhoneCustomerLocation(
        string $token,
        float $latitude,
        float $longitude,
        float $accuracy
    ) {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)
            || !$this->validTravelPoint($latitude, $longitude, $accuracy)) {
            return 'invalid_location';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT id, technician_id, status, travel_fee_status, customer_location_shared_at
                 FROM requests
                 WHERE source = 'phone' AND tracking_token_hash = :token_hash
                   AND token_expires_at > NOW()
                 FOR UPDATE"
            );
            $lock->execute([':token_hash' => hash('sha256', $token)]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if (!in_array($request['status'], ['received', 'checking'], true)
                || (int) $request['technician_id'] < 1
                || !in_array($request['travel_fee_status'], ['not_started', 'tracking', 'free_first_phone_order'], true)) {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            if ($request['travel_fee_status'] === 'tracking'
                && !empty($request['customer_location_shared_at'])) {
                $this->conn->rollBack();
                return 'already_shared';
            }

            $update = $this->conn->prepare(
                'UPDATE requests
                 SET customer_location_lat = :latitude, customer_location_lng = :longitude,
                     customer_location_accuracy = :accuracy, customer_location_shared_at = NOW()
                 WHERE id = :id'
            );
            $update->execute([
                ':latitude' => $latitude,
                ':longitude' => $longitude,
                ':accuracy' => $accuracy,
                ':id' => (int) $request['id'],
            ]);
            $this->conn->commit();
            return 'shared';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function getPhoneTravelStatusForTechnician(int $requestId, int $technicianId)
    {
        if ($requestId < 1 || $technicianId < 1) {
            return null;
        }
        $statement = $this->conn->prepare(
            "SELECT status, travel_fee_status, travel_distance_km, travel_fee_amount,
                    customer_location_lat, customer_location_lng, customer_location_shared_at,
                    technician_location_shared_at, location_url, location_updated_at
             FROM requests
             WHERE id = :id AND technician_id = :technician_id AND source = 'phone'
             LIMIT 1"
        );
        $statement->execute([
            ':id' => $requestId,
            ':technician_id' => $technicianId,
        ]);
        $status = $statement->fetch(PDO::FETCH_ASSOC);
        return $status ?: null;
    }

    public function lookupByCodeAndPhone(string $code, string $phone)
    {
        $statement = $this->conn->prepare(
            'SELECT requests.*, users.phone AS account_phone
             FROM requests
             LEFT JOIN users ON users.id = requests.customer_id
             WHERE requests.source = :source AND requests.code = :code
             LIMIT 1'
        );
        $statement->execute([':source' => 'phone', ':code' => trim($code)]);
        $request = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            return null;
        }

        $lookupPhone = $this->normalizePhone($phone);
        $guestPhone = $this->normalizePhone($request['guest_phone'] ?? '');
        $accountPhone = $this->normalizePhone($request['account_phone'] ?? '');
        if ($lookupPhone === ''
            || ($lookupPhone !== $guestPhone && $lookupPhone !== $accountPhone)) {
            return null;
        }

        return $this->findPhoneOrderById((int) $request['id']);
    }

    public function customerRespond(
        int $requestId,
        string $decision,
        string $via,
        int $actorId,
        ?string $trackingToken = null
    )
    {
        if ($requestId < 1 || $actorId < 1 || !in_array($decision, ['accept', 'decline'], true)
            || !in_array($via, ['link', 'staff'], true)
            || ($via === 'link' && ($trackingToken === null || !preg_match('/^[a-f0-9]{64}$/i', $trackingToken)))) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                'SELECT status, source, confirm_expires_at, tracking_token_hash, token_expires_at,
                        (confirm_expires_at > NOW()) AS confirm_is_valid,
                        (token_expires_at > NOW()) AS token_is_valid
                 FROM requests WHERE id = :id FOR UPDATE'
            );
            $lock->execute([':id' => $requestId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request || $request['source'] !== 'phone') {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($via === 'link'
                && (empty($request['tracking_token_hash'])
                    || (int) $request['token_is_valid'] !== 1
                    || !hash_equals((string) $request['tracking_token_hash'], hash('sha256', $trackingToken)))) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'awaiting_customer') {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            if ($via !== 'staff' && (int) $request['confirm_is_valid'] !== 1) {
                $this->conn->rollBack();
                return 'expired';
            }

            if ($decision === 'decline') {
                $update = $this->conn->prepare(
                    "UPDATE requests SET status = 'cancelled' WHERE id = :id"
                );
                $update->execute([':id' => $requestId]);
                $this->insertRequestLog(
                    $requestId,
                    'cancelled',
                    $via === 'link'
                        ? 'Khách từ chối hóa đơn qua liên kết'
                        : 'Nhân viên ghi nhận khách từ chối qua điện thoại',
                    $actorId
                );
                $this->conn->commit();
                return 'declined';
            }

            $update = $this->conn->prepare(
                'UPDATE requests
                 SET customer_confirmed_at = NOW(), confirmed_via = :confirmed_via
                 WHERE id = :id'
            );
            $update->execute([':confirmed_via' => $via, ':id' => $requestId]);
            $this->autoAssignTechnician($requestId, $actorId);

            $status = $this->conn->prepare('SELECT status FROM requests WHERE id = :id');
            $status->execute([':id' => $requestId]);
            $currentStatus = (string) $status->fetchColumn();
            $this->insertRequestLog(
                $requestId,
                $currentStatus,
                $via === 'link'
                    ? 'Khách xác nhận qua liên kết'
                    : 'Nhân viên xác nhận thay khách qua điện thoại',
                $actorId
            );
            $this->conn->commit();
            return 'accepted';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function autoAssignTechnician(int $requestId, int $actorId)
    {
        if ($requestId < 1 || $actorId < 1) {
            return 'invalid';
        }

        $ownsTransaction = !$this->conn->inTransaction();
        if ($ownsTransaction) {
            $this->conn->beginTransaction();
        }
        try {
            $requestStatement = $this->conn->prepare(
                'SELECT requests.status, requests.technician_id, requests.preferred_time,
                        services.est_minutes
                 FROM requests
                 INNER JOIN services ON services.id = requests.service_id
                 WHERE requests.id = :id
                 FOR UPDATE'
            );
            $requestStatement->execute([':id' => $requestId]);
            $request = $requestStatement->fetch(PDO::FETCH_ASSOC);
            if (!$request || $request['status'] !== 'awaiting_customer') {
                if ($ownsTransaction) {
                    $this->conn->rollBack();
                }
                return 'invalid_status';
            }

            $start = new DateTimeImmutable($request['preferred_time']);
            $end = $start->modify('+' . max(1, (int) $request['est_minutes']) . ' minutes');
            $suggestions = (new AdminRequestModel())->suggestTechnicians($requestId);
            $selected = null;
            foreach ($suggestions as $suggestion) {
                if ((int) ($suggestion['schedule_conflict'] ?? 0) === 1) {
                    continue;
                }
                $technicianLock = $this->conn->prepare(
                    "SELECT t.id, users.full_name
                     FROM technicians t
                     INNER JOIN users ON users.id = t.user_id
                     WHERE t.id = :id AND t.status <> 'off'
                       AND users.status = 1 AND users.role = 'technician'
                     FOR UPDATE"
                );
                $technicianLock->execute([':id' => (int) $suggestion['id']]);
                $technician = $technicianLock->fetch(PDO::FETCH_ASSOC);
                if (!$technician) {
                    continue;
                }

                $overlap = $this->conn->prepare(
                    'SELECT COUNT(*) FROM schedules
                     WHERE technician_id = :technician_id
                       AND start_time < :end_time AND end_time > :start_time
                       AND (request_id IS NULL OR request_id <> :request_id)'
                );
                $overlap->execute([
                    ':technician_id' => (int) $suggestion['id'],
                    ':end_time' => $end->format('Y-m-d H:i:s'),
                    ':start_time' => $start->format('Y-m-d H:i:s'),
                    ':request_id' => $requestId,
                ]);
                if ((int) $overlap->fetchColumn() > 0) {
                    continue;
                }
                $selected = ['id' => (int) $suggestion['id'], 'full_name' => $technician['full_name']];
                break;
            }

            if (!$selected) {
                $update = $this->conn->prepare(
                    "UPDATE requests SET status = 'pending', technician_id = NULL WHERE id = :id"
                );
                $update->execute([':id' => $requestId]);
                $this->insertRequestLog(
                    $requestId,
                    'pending',
                    'Chưa tìm được kỹ thuật viên, chờ quản trị viên phân công',
                    $actorId
                );
                if ($ownsTransaction) {
                    $this->conn->commit();
                }
                return 'pending';
            }

            $schedule = $this->conn->prepare(
                'INSERT INTO schedules (technician_id, request_id, start_time, end_time, note)
                 VALUES (:technician_id, :request_id, :start_time, :end_time, :note)'
            );
            $schedule->execute([
                ':technician_id' => $selected['id'],
                ':request_id' => $requestId,
                ':start_time' => $start->format('Y-m-d H:i:s'),
                ':end_time' => $end->format('Y-m-d H:i:s'),
                ':note' => 'Lịch phân công yêu cầu hotline',
            ]);
            $update = $this->conn->prepare(
                "UPDATE requests SET technician_id = :technician_id, status = 'received' WHERE id = :id"
            );
            $update->execute([':technician_id' => $selected['id'], ':id' => $requestId]);
            $this->insertRequestLog(
                $requestId,
                'received',
                'Đã phân công kỹ thuật viên: ' . $selected['full_name'],
                $actorId
            );
            $sync = $this->conn->prepare(
                "UPDATE technicians
                 SET status = CASE WHEN EXISTS (
                     SELECT 1 FROM requests
                     WHERE requests.technician_id = technicians.id
                       AND requests.status IN ('checking', 'repairing')
                 ) THEN 'busy' ELSE 'available' END
                 WHERE id = :id AND status <> 'off'"
            );
            $sync->execute([':id' => $selected['id']]);
            if ($ownsTransaction) {
                $this->conn->commit();
            }
            return 'assigned';
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function acceptPhoneJob(int $requestId, int $technicianId)
    {
        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT requests.status, technicians.user_id
                 FROM requests
                 INNER JOIN technicians ON technicians.id = requests.technician_id
                 WHERE requests.id = :id AND requests.technician_id = :technician_id
                   AND requests.source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'received') {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            $update = $this->conn->prepare(
                "UPDATE requests
                 SET status = 'checking', tech_accepted_at = NOW(),
                     location_url = NULL, location_updated_at = NULL,
                     technician_location_shared_at = NULL, travel_start_lat = NULL,
                     travel_start_lng = NULL, travel_last_lat = NULL,
                     travel_last_lng = NULL, travel_last_point_at = NULL
                 WHERE id = :id"
            );
            $update->execute([':id' => $requestId]);
            $this->insertRequestLog(
                $requestId,
                'checking',
                'Kỹ thuật viên đã nhận việc qua hệ thống',
                (int) $request['user_id']
            );
            $technicianStatus = $this->conn->prepare(
                "UPDATE technicians SET status = 'busy' WHERE id = :id AND status <> 'off'"
            );
            $technicianStatus->execute([':id' => $technicianId]);
            $this->conn->commit();
            return 'accepted';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function startPhoneTravel(int $requestId, int $technicianId, float $latitude, float $longitude, float $accuracy)
    {
        if (!$this->validTravelPoint($latitude, $longitude, $accuracy)) {
            return 'invalid_location';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT requests.status, requests.travel_fee_status, technicians.user_id,
                        requests.customer_location_lat, requests.customer_location_lng,
                        requests.customer_location_shared_at
                 FROM requests
                 INNER JOIN technicians ON technicians.id = requests.technician_id
                 WHERE requests.id = :id AND requests.technician_id = :technician_id
                   AND requests.source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'checking' || $request['travel_fee_status'] !== 'not_started') {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            if ($request['customer_location_shared_at'] === null
                || $request['customer_location_lat'] === null
                || $request['customer_location_lng'] === null) {
                $this->conn->rollBack();
                return 'customer_location_required';
            }

            $distance = round($this->travelDistanceKm(
                (float) $latitude,
                (float) $longitude,
                (float) $request['customer_location_lat'],
                (float) $request['customer_location_lng']
            ), 3);
            $feeAmount = (int) round($distance * 6000);
            $locationUrl = 'https://www.google.com/maps?q='
                . rawurlencode(number_format($latitude, 7, '.', '') . ',' . number_format($longitude, 7, '.', ''));
            $update = $this->conn->prepare(
                "UPDATE requests
                 SET travel_fee_status = 'tracking', travel_distance_km = :distance,
                     travel_fee_amount = :fee_amount, travel_start_lat = :start_latitude,
                     travel_start_lng = :start_longitude, travel_last_lat = :last_latitude,
                     travel_last_lng = :last_longitude, travel_last_point_at = NOW(),
                     travel_started_at = NOW(), travel_arrived_at = NULL,
                     travel_confirm_expires_at = NULL, location_url = :location_url,
                     location_updated_at = NOW(), technician_location_shared_at = NOW()
                 WHERE id = :id"
            );
            $update->execute([
                ':distance' => number_format($distance, 3, '.', ''),
                ':fee_amount' => $feeAmount,
                ':start_latitude' => $latitude,
                ':start_longitude' => $longitude,
                ':last_latitude' => $latitude,
                ':last_longitude' => $longitude,
                ':location_url' => $locationUrl,
                ':id' => $requestId,
            ]);
            $this->insertRequestLog(
                $requestId,
                'checking',
                'Hai bên đã chia sẻ vị trí; khoảng cách GPS đường thẳng '
                    . number_format($distance, 3, ',', '.') . ' km, phụ phí '
                    . number_format($feeAmount, 0, ',', '.') . ' đồng',
                (int) $request['user_id']
            );
            $this->conn->commit();
            return 'started';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function recordPhoneTravelPoint(
        int $requestId,
        int $technicianId,
        float $latitude,
        float $longitude,
        float $accuracy
    ) {
        if (!$this->validTravelPoint($latitude, $longitude, $accuracy)) {
            return 'invalid_location';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT requests.status, requests.travel_fee_status
                 FROM requests
                 WHERE requests.id = :id AND requests.technician_id = :technician_id
                   AND requests.source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'checking' || $request['travel_fee_status'] !== 'tracking') {
                $this->conn->rollBack();
                return 'invalid_status';
            }

            $locationUrl = 'https://www.google.com/maps?q='
                . rawurlencode(number_format($latitude, 7, '.', '') . ',' . number_format($longitude, 7, '.', ''));
            $update = $this->conn->prepare(
                'UPDATE requests
                 SET travel_last_lat = :latitude, travel_last_lng = :longitude,
                     travel_last_point_at = NOW(), location_url = :location_url,
                     location_updated_at = NOW(), updated_at = updated_at
                 WHERE id = :id'
            );
            $update->execute([
                ':latitude' => $latitude,
                ':longitude' => $longitude,
                ':location_url' => $locationUrl,
                ':id' => $requestId,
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

    public function arrivePhoneTravel(int $requestId, int $technicianId)
    {
        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT requests.status, requests.travel_fee_status, requests.travel_distance_km,
                       requests.travel_fee_amount, requests.customer_location_shared_at,
                       requests.travel_start_lat, requests.travel_start_lng,
                        technicians.user_id
                 FROM requests
                 INNER JOIN technicians ON technicians.id = requests.technician_id
                 WHERE requests.id = :id AND requests.technician_id = :technician_id
                   AND requests.source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'checking' || $request['travel_fee_status'] !== 'tracking'
                || $request['customer_location_shared_at'] === null
                || $request['travel_start_lat'] === null || $request['travel_start_lng'] === null) {
                $this->conn->rollBack();
                return 'invalid_status';
            }

            $distance = round((float) $request['travel_distance_km'], 3);
            $feeAmount = (int) $request['travel_fee_amount'];
            $update = $this->conn->prepare(
                'UPDATE requests
                 SET travel_fee_status = \'awaiting_customer\', travel_fee_amount = :fee_amount,
                     travel_last_lat = NULL, travel_last_lng = NULL, travel_last_point_at = NULL,
                     travel_start_lat = NULL, travel_start_lng = NULL,
                     customer_location_lat = NULL, customer_location_lng = NULL,
                     customer_location_accuracy = NULL, customer_location_shared_at = NULL,
                     technician_location_shared_at = NULL, location_url = NULL,
                     location_updated_at = NULL, travel_arrived_at = NOW(),
                     travel_confirm_expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)
                 WHERE id = :id'
            );
            $update->execute([
                ':fee_amount' => $feeAmount,
                ':id' => $requestId,
            ]);
            $note = 'Kỹ thuật viên đã đến, quãng đường ' . number_format($distance, 3, ',', '.')
                . ' km; chờ khách xác nhận phụ phí';
            $this->insertRequestLog(
                $requestId,
                'checking',
                $note,
                (int) $request['user_id']
            );
            $this->conn->commit();
            return 'awaiting_customer';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function respondPhoneTravelFee(int $requestId, string $decision, string $token, int $actorId)
    {
        if ($requestId < 1 || $actorId < 1 || !in_array($decision, ['accept', 'decline'], true)
            || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT status, travel_fee_status, travel_confirm_expires_at, created_by,
                        tracking_token_hash, token_expires_at,
                        (travel_confirm_expires_at > NOW()) AS confirm_is_valid,
                        (token_expires_at > NOW()) AS token_is_valid
                 FROM requests
                 WHERE id = :id AND source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request || (int) $request['token_is_valid'] !== 1
                || !hash_equals((string) $request['tracking_token_hash'], hash('sha256', $token))) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'checking' || $request['travel_fee_status'] !== 'awaiting_customer') {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            if ((int) $request['confirm_is_valid'] !== 1) {
                $this->conn->rollBack();
                return 'expired';
            }

            if ($decision === 'accept') {
                $update = $this->conn->prepare(
                    "UPDATE requests
                     SET travel_fee_status = 'accepted', travel_confirm_expires_at = NULL
                     WHERE id = :id"
                );
                $update->execute([':id' => $requestId]);
                $this->insertRequestLog(
                    $requestId,
                    'checking',
                    'Khách đồng ý phụ phí đi lại qua liên kết',
                    (int) $request['created_by']
                );
                $this->conn->commit();
                return 'accepted';
            }

            $update = $this->conn->prepare(
                "UPDATE requests
                 SET status = 'cancelled', travel_fee_status = 'declined',
                     travel_confirm_expires_at = NULL, location_url = NULL,
                     location_updated_at = NULL, travel_last_lat = NULL, travel_last_lng = NULL,
                     travel_last_point_at = NULL, travel_start_lat = NULL, travel_start_lng = NULL,
                     customer_location_lat = NULL, customer_location_lng = NULL,
                     customer_location_accuracy = NULL, customer_location_shared_at = NULL,
                     technician_location_shared_at = NULL
                 WHERE id = :id"
            );
            $update->execute([':id' => $requestId]);
            $deleteSchedule = $this->conn->prepare('DELETE FROM schedules WHERE request_id = :request_id');
            $deleteSchedule->execute([':request_id' => $requestId]);
            $this->insertRequestLog(
                $requestId,
                'cancelled',
                'Khách từ chối phụ phí đi lại qua liên kết; đơn đã hủy',
                (int) $request['created_by']
            );
            $technician = $this->conn->prepare(
                "SELECT technician_id FROM requests WHERE id = :id"
            );
            $technician->execute([':id' => $requestId]);
            $technicianId = (int) $technician->fetchColumn();
            if ($technicianId > 0) {
                $sync = $this->conn->prepare(
                    "UPDATE technicians
                     SET status = CASE WHEN EXISTS (
                         SELECT 1 FROM requests
                         WHERE requests.technician_id = technicians.id
                           AND requests.status IN ('checking', 'repairing')
                     ) THEN 'busy' ELSE 'available' END
                     WHERE id = :id AND status <> 'off'"
                );
                $sync->execute([':id' => $technicianId]);
            }
            $this->conn->commit();
            return 'declined';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function validTravelPoint(float $latitude, float $longitude, float $accuracy)
    {
        return is_finite($latitude) && is_finite($longitude) && is_finite($accuracy)
            && $latitude >= -90 && $latitude <= 90
            && $longitude >= -180 && $longitude <= 180
            && $accuracy >= 0 && $accuracy <= 100;
    }

    private function travelDistanceKm(float $latitude1, float $longitude1, float $latitude2, float $longitude2)
    {
        $latitudeDelta = deg2rad($latitude2 - $latitude1);
        $longitudeDelta = deg2rad($longitude2 - $longitude1);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitude1)) * cos(deg2rad($latitude2))
            * sin($longitudeDelta / 2) ** 2;
        $a = max(0.0, min(1.0, $a));
        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function updateLocationLink(int $requestId, int $technicianId, string $url)
    {
        $url = trim($url);
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return 'invalid_url';
        }
        $host = strtolower((string) ($parts['host'] ?? ''));
        $allowed = in_array($host, ['maps.app.goo.gl', 'goo.gl', 'maps.google.com', 'zalo.me'], true)
            || ($host === 'www.google.com'
                && (($parts['path'] ?? '') === '/maps' || strpos((string) ($parts['path'] ?? ''), '/maps/') === 0));
        if (strtolower((string) ($parts['scheme'] ?? '')) !== 'https'
            || !$allowed || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
            || strlen($url) > 500) {
            return 'invalid_url';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                'SELECT source, status, travel_fee_status, customer_location_shared_at FROM requests
                 WHERE id = :id AND technician_id = :technician_id FOR UPDATE'
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request || $request['source'] !== 'phone') {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($request['status'] !== 'checking'
                || $request['travel_fee_status'] !== 'free_first_phone_order'
                || $request['customer_location_shared_at'] === null) {
                $this->conn->rollBack();
                return 'invalid_status';
            }

            $update = $this->conn->prepare(
                'UPDATE requests
                 SET location_url = :url, location_updated_at = NOW(),
                     technician_location_shared_at = COALESCE(technician_location_shared_at, NOW())
                 WHERE id = :id AND technician_id = :technician_id'
            );
            $update->execute([
                ':url' => $url,
                ':id' => $requestId,
                ':technician_id' => $technicianId,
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

    public function completePhoneJob(int $requestId, int $technicianId, string $method)
    {
        if (!in_array($method, ['cash', 'transfer'], true)) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $lock = $this->conn->prepare(
                "SELECT requests.status, requests.quoted_amount, requests.travel_fee_status,
                        requests.travel_fee_amount, technicians.user_id
                 FROM requests
                 INNER JOIN technicians ON technicians.id = requests.technician_id
                 WHERE requests.id = :id AND requests.technician_id = :technician_id
                   AND requests.source = 'phone'
                 FOR UPDATE"
            );
            $lock->execute([':id' => $requestId, ':technician_id' => $technicianId]);
            $request = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$request) {
                $this->conn->rollBack();
                return 'missing';
            }
            if (!in_array($request['status'], ['checking', 'repairing', 'waiting_parts'], true)) {
                $this->conn->rollBack();
                return 'invalid_status';
            }
            if (!in_array($request['travel_fee_status'], ['accepted', 'free_first_phone_order'], true)) {
                $this->conn->rollBack();
                return 'travel_fee_required';
            }
            if ($request['quoted_amount'] === null) {
                $this->conn->rollBack();
                return 'amount';
            }
            $update = $this->conn->prepare(
                "UPDATE requests
                 SET status = 'completed', payment_status = 'paid', payment_method = :payment_method,
                     paid_amount = quoted_amount + IF(travel_fee_status = 'accepted', travel_fee_amount, 0),
                     paid_at = NOW(), location_url = NULL, location_updated_at = NULL,
                     travel_last_lat = NULL, travel_last_lng = NULL, travel_last_point_at = NULL,
                     travel_start_lat = NULL, travel_start_lng = NULL,
                     customer_location_lat = NULL, customer_location_lng = NULL,
                     customer_location_accuracy = NULL, customer_location_shared_at = NULL,
                     technician_location_shared_at = NULL,
                     token_expires_at = DATE_ADD(NOW(), INTERVAL 30 DAY)
                 WHERE id = :id"
            );
            $update->execute([':payment_method' => $method, ':id' => $requestId]);
            $this->insertRequestLog(
                $requestId,
                'completed',
                'Kỹ thuật viên xác nhận đã nhận tiền và hoàn thành',
                (int) $request['user_id']
            );
            $sync = $this->conn->prepare(
                "UPDATE technicians
                 SET status = CASE WHEN EXISTS (
                     SELECT 1 FROM requests
                     WHERE requests.technician_id = technicians.id
                       AND requests.status IN ('checking', 'repairing')
                 ) THEN 'busy' ELSE 'available' END
                 WHERE id = :id AND status <> 'off'"
            );
            $sync->execute([':id' => $technicianId]);
            $this->conn->commit();
            return 'completed';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function countMine($customerId, $status, $search)
    {
        $conditions = ['r.customer_id = :customer_id'];
        $parameters = [':customer_id' => (int) $customerId];
        if ($status !== '') {
            $conditions[] = 'r.status = :status';
            $parameters[':status'] = $status;
        }
        if ($search !== '') {
            $conditions[] = 'r.code LIKE :search';
            $parameters[':search'] = '%' . $search . '%';
        }

        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM requests r
             INNER JOIN services s ON s.id = r.service_id
             WHERE ' . implode(' AND ', $conditions)
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function getMine($customerId, $status, $search, $limit, $offset)
    {
        $conditions = ['r.customer_id = :customer_id'];
        $parameters = [':customer_id' => (int) $customerId];
        if ($status !== '') {
            $conditions[] = 'r.status = :status';
            $parameters[':status'] = $status;
        }
        if ($search !== '') {
            $conditions[] = 'r.code LIKE :search';
            $parameters[':search'] = '%' . $search . '%';
        }

        $statement = $this->conn->prepare(
            'SELECT r.id, r.code, r.created_at, r.status, s.name AS service_name
             FROM requests r
             INNER JOIN services s ON s.id = r.service_id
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

    public function findMine($requestId, $customerId)
    {
        $statement = $this->conn->prepare(
            'SELECT r.id, r.code, r.title, r.description, r.address, r.preferred_time,
                    r.priority, r.status, r.created_at, r.payment_status, r.payment_method,
                    r.paid_amount, r.paid_at, s.name AS service_name,
                    d.name AS device_name, d.brand AS device_brand, d.model AS device_model,
                    c.name AS category_name, u.full_name AS technician_name, u.phone AS technician_phone
             FROM requests r
             INNER JOIN services s ON s.id = r.service_id
             LEFT JOIN devices d ON d.id = r.device_id
             LEFT JOIN service_categories c ON c.id = d.category_id
             LEFT JOIN technicians t ON t.id = r.technician_id
             LEFT JOIN users u ON u.id = t.user_id
             WHERE r.id = :id AND r.customer_id = :customer_id
             LIMIT 1'
        );
        $statement->execute([
            ':id' => (int) $requestId,
            ':customer_id' => (int) $customerId,
        ]);
        $request = $statement->fetch(PDO::FETCH_ASSOC);
        if (!$request) {
            return null;
        }

        $imageStatement = $this->conn->prepare(
            'SELECT file_path FROM request_images WHERE request_id = :request_id ORDER BY id'
        );
        $imageStatement->execute([':request_id' => (int) $requestId]);
        $request['images'] = $imageStatement->fetchAll(PDO::FETCH_COLUMN);

        $logStatement = $this->conn->prepare(
            'SELECT status, note, created_at, changed_by FROM request_logs
             WHERE request_id = :request_id ORDER BY created_at DESC, id DESC'
        );
        $logStatement->execute([':request_id' => (int) $requestId]);
        $request['logs'] = $logStatement->fetchAll(PDO::FETCH_ASSOC);

        $confirmationStatement = $this->conn->prepare(
            'SELECT created_at FROM request_logs
             WHERE request_id = :request_id AND status = :status
               AND changed_by = :customer_id AND note = :note
             ORDER BY id DESC LIMIT 1'
        );
        $confirmationStatement->execute([
            ':request_id' => (int) $requestId,
            ':status' => 'completed',
            ':customer_id' => (int) $customerId,
            ':note' => self::COMPLETION_CONFIRMATION_NOTE,
        ]);
        $confirmationDate = $confirmationStatement->fetchColumn();
        $request['completion_confirmed_at'] = $confirmationDate === false ? null : $confirmationDate;

        $reportStatement = $this->conn->prepare(
            'SELECT id, cause, solution, labor_cost, warranty_months
             FROM repair_reports WHERE request_id = :request_id LIMIT 1'
        );
        $reportStatement->execute([':request_id' => (int) $requestId]);
        $request['report'] = $reportStatement->fetch(PDO::FETCH_ASSOC);
        $request['report_parts'] = [];
        if ($request['report']) {
            $partStatement = $this->conn->prepare(
                'SELECT parts.name, parts.unit, report_parts.qty, report_parts.unit_price
                 FROM report_parts INNER JOIN parts ON parts.id = report_parts.part_id
                 WHERE report_parts.report_id = :report_id ORDER BY parts.name'
            );
            $partStatement->execute([':report_id' => (int) $request['report']['id']]);
            $request['report_parts'] = $partStatement->fetchAll(PDO::FETCH_ASSOC);
        }

        $quoteStatement = $this->conn->prepare(
            'SELECT id, total_amount, status, created_at
             FROM quotes WHERE request_id = :request_id AND status <> :draft
             ORDER BY id DESC LIMIT 1'
        );
        $quoteStatement->execute([
            ':request_id' => (int) $requestId,
            ':draft' => 'draft',
        ]);
        $request['quote'] = $quoteStatement->fetch(PDO::FETCH_ASSOC);
        $request['collection_amount'] = null;
        $acceptedQuoteStatement = $this->conn->prepare(
            "SELECT total_amount FROM quotes
             WHERE request_id = :request_id AND status = 'accepted'
             ORDER BY id DESC LIMIT 1"
        );
        $acceptedQuoteStatement->execute([':request_id' => (int) $requestId]);
        $acceptedQuote = $acceptedQuoteStatement->fetchColumn();
        if ($acceptedQuote !== false) {
            $request['collection_amount'] = (string) $acceptedQuote;
        } elseif ($request['report']) {
            $request['collection_amount'] = (float) $request['report']['labor_cost'];
            foreach ($request['report_parts'] as $part) {
                $request['collection_amount'] += (float) $part['qty'] * (float) $part['unit_price'];
            }
        }

        $reviewStatement = $this->conn->prepare(
            'SELECT rating, comment, created_at FROM reviews
             WHERE request_id = :request_id AND customer_id = :customer_id LIMIT 1'
        );
        $reviewStatement->execute([
            ':request_id' => (int) $requestId,
            ':customer_id' => (int) $customerId,
        ]);
        $request['review'] = $reviewStatement->fetch(PDO::FETCH_ASSOC);

        return $request;
    }

    public function quoteDecision($requestId, $customerId, $decision, $reason)
    {
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            return 'invalid';
        }
        $this->conn->beginTransaction();
        try {
            $requestStatement = $this->conn->prepare(
                'SELECT status FROM requests
                 WHERE id = :id AND customer_id = :customer_id FOR UPDATE'
            );
            $requestStatement->execute([
                ':id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
            ]);
            $status = $requestStatement->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($status !== 'quoted') {
                $this->conn->rollBack();
                return 'invalid_status';
            }

            $quote = $this->conn->prepare(
                "SELECT id FROM quotes
                 WHERE request_id = :request_id AND status = 'sent'
                 ORDER BY id DESC LIMIT 1 FOR UPDATE"
            );
            $quote->execute([':request_id' => (int) $requestId]);
            $quoteId = $quote->fetchColumn();
            if ($quoteId === false) {
                $this->conn->rollBack();
                return 'no_quote';
            }

            $updateQuote = $this->conn->prepare(
                'UPDATE quotes SET status = :status WHERE id = :id AND status = :current_status'
            );
            $updateQuote->execute([
                ':status' => $decision,
                ':id' => (int) $quoteId,
                ':current_status' => 'sent',
            ]);
            if ($updateQuote->rowCount() !== 1) {
                $this->conn->rollBack();
                return 'no_quote';
            }

            $newStatus = $decision === 'accepted' ? 'repairing' : 'checking';
            $updateRequest = $this->conn->prepare('UPDATE requests SET status = :status WHERE id = :id');
            $updateRequest->execute([
                ':status' => $newStatus,
                ':id' => (int) $requestId,
            ]);
            $note = $decision === 'accepted'
                ? 'Khách chấp nhận báo giá'
                : 'Khách từ chối báo giá: ' . $reason;
            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => $newStatus,
                ':note' => $note,
                ':changed_by' => (int) $customerId,
            ]);
            $technicianStatement = $this->conn->prepare(
                'SELECT technician_id FROM requests WHERE id = :id'
            );
            $technicianStatement->execute([':id' => (int) $requestId]);
            $technicianId = $technicianStatement->fetchColumn();
            if ($technicianId !== false && $technicianId !== null) {
                $technicianStatus = $this->conn->prepare(
                    'UPDATE technicians SET status = :status WHERE id = :id'
                );
                $technicianStatus->execute([
                    ':status' => 'busy',
                    ':id' => (int) $technicianId,
                ]);
            }
            $this->conn->commit();
            return $decision;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function createReview($requestId, $customerId, $rating, $comment)
    {
        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                'SELECT status FROM requests
                 WHERE id = :id AND customer_id = :customer_id FOR UPDATE'
            );
            $request->execute([
                ':id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
            ]);
            $status = $request->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($status !== 'completed') {
                $this->conn->rollBack();
                return 'not_completed';
            }

            $confirmation = $this->conn->prepare(
                'SELECT id FROM request_logs
                 WHERE request_id = :request_id AND status = :status
                   AND changed_by = :customer_id AND note = :note
                 LIMIT 1'
            );
            $confirmation->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'completed',
                ':customer_id' => (int) $customerId,
                ':note' => self::COMPLETION_CONFIRMATION_NOTE,
            ]);
            if ($confirmation->fetchColumn() === false) {
                $this->conn->rollBack();
                return 'not_confirmed';
            }

            $existing = $this->conn->prepare('SELECT id FROM reviews WHERE request_id = :request_id');
            $existing->execute([':request_id' => (int) $requestId]);
            if ($existing->fetchColumn() !== false) {
                $this->conn->rollBack();
                return 'exists';
            }
            $insert = $this->conn->prepare(
                'INSERT INTO reviews (request_id, customer_id, rating, comment)
                 VALUES (:request_id, :customer_id, :rating, :comment)'
            );
            $insert->execute([
                ':request_id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
                ':rating' => (int) $rating,
                ':comment' => $comment !== '' ? $comment : null,
            ]);
            $this->conn->commit();
            return 'created';
        } catch (PDOException $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($exception->getCode() === '23000') {
                return 'exists';
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function createGuestReview(int $requestId, int $rating, string $comment, string $token)
    {
        $comment = trim($comment);
        if ($requestId < 1 || $rating < 1 || $rating > 5 || mb_strlen($comment, 'UTF-8') > 2000
            || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return 'invalid';
        }

        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                "SELECT status, source, tracking_token_hash,
                        (token_expires_at > NOW()) AS token_is_valid
                 FROM requests WHERE id = :id FOR UPDATE"
            );
            $request->execute([':id' => $requestId]);
            $data = $request->fetch(PDO::FETCH_ASSOC);
            if (!$data || $data['source'] !== 'phone'
                || empty($data['tracking_token_hash'])
                || (int) $data['token_is_valid'] !== 1
                || !hash_equals((string) $data['tracking_token_hash'], hash('sha256', $token))) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($data['status'] !== 'completed') {
                $this->conn->rollBack();
                return 'not_completed';
            }

            $existing = $this->conn->prepare('SELECT id FROM reviews WHERE request_id = :request_id LIMIT 1');
            $existing->execute([':request_id' => $requestId]);
            if ($existing->fetchColumn() !== false) {
                $this->conn->rollBack();
                return 'exists';
            }

            $insert = $this->conn->prepare(
                'INSERT INTO reviews (request_id, customer_id, rating, comment)
                 VALUES (:request_id, NULL, :rating, :comment)'
            );
            $insert->execute([
                ':request_id' => $requestId,
                ':rating' => $rating,
                ':comment' => $comment !== '' ? $comment : null,
            ]);
            $this->conn->commit();
            return 'created';
        } catch (PDOException $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($exception->getCode() === '23000') {
                return 'exists';
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function confirmCompletion($requestId, $customerId)
    {
        $this->conn->beginTransaction();
        try {
            $request = $this->conn->prepare(
                'SELECT status FROM requests
                 WHERE id = :id AND customer_id = :customer_id FOR UPDATE'
            );
            $request->execute([
                ':id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
            ]);
            $status = $request->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($status !== 'completed') {
                $this->conn->rollBack();
                return 'not_completed';
            }

            $existing = $this->conn->prepare(
                'SELECT id FROM request_logs
                 WHERE request_id = :request_id AND status = :status
                   AND changed_by = :customer_id AND note = :note
                 LIMIT 1'
            );
            $existing->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'completed',
                ':customer_id' => (int) $customerId,
                ':note' => self::COMPLETION_CONFIRMATION_NOTE,
            ]);
            if ($existing->fetchColumn() !== false) {
                $this->conn->commit();
                return 'already_confirmed';
            }

            $log = $this->conn->prepare(
                'INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, :status, :note, :changed_by)'
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':status' => 'completed',
                ':note' => self::COMPLETION_CONFIRMATION_NOTE,
                ':changed_by' => (int) $customerId,
            ]);
            $this->conn->commit();
            return 'confirmed';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function cancelMine($requestId, $customerId)
    {
        $this->conn->beginTransaction();
        try {
            $check = $this->conn->prepare(
                'SELECT status FROM requests WHERE id = :id AND customer_id = :customer_id FOR UPDATE'
            );
            $check->execute([
                ':id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
            ]);
            $status = $check->fetchColumn();
            if ($status === false) {
                $this->conn->rollBack();
                return 'missing';
            }
            if ($status !== 'pending') {
                $this->conn->rollBack();
                return 'not_pending';
            }

            $update = $this->conn->prepare(
                "UPDATE requests SET status = 'cancelled'
                 WHERE id = :id AND customer_id = :customer_id AND status = 'pending'"
            );
            $update->execute([
                ':id' => (int) $requestId,
                ':customer_id' => (int) $customerId,
            ]);
            if ($update->rowCount() !== 1) {
                throw new RuntimeException('Không thể cập nhật trạng thái yêu cầu.');
            }

            $log = $this->conn->prepare(
                "INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, 'cancelled', 'Khách hủy yêu cầu', :changed_by)"
            );
            $log->execute([
                ':request_id' => (int) $requestId,
                ':changed_by' => (int) $customerId,
            ]);
            $this->conn->commit();
            return 'cancelled';
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    public function store($data, $images)
    {
        $this->conn->beginTransaction();
        try {
            $serviceCheck = $this->conn->prepare(
                'SELECT s.category_id FROM services s
                 INNER JOIN service_categories c ON c.id = s.category_id
                 WHERE s.id = :id AND s.status = 1 AND c.status = 1'
            );
            $serviceCheck->execute([':id' => (int) $data['service_id']]);
            $categoryId = $serviceCheck->fetchColumn();
            if ($categoryId === false) {
                throw new InvalidArgumentException('Dịch vụ đã chọn hiện không khả dụng.');
            }

            $deviceId = null;
            if ($data['device_id'] !== '') {
                $deviceCheck = $this->conn->prepare(
                    'SELECT id FROM devices WHERE id = :id AND customer_id = :customer_id'
                );
                $deviceCheck->execute([
                    ':id' => (int) $data['device_id'],
                    ':customer_id' => (int) $data['customer_id'],
                ]);
                $deviceId = $deviceCheck->fetchColumn();
                if ($deviceId === false) {
                    throw new InvalidArgumentException('Thiết bị đã chọn không hợp lệ.');
                }
            } elseif ($data['device_name'] !== '') {
                $deviceStatement = $this->conn->prepare(
                    'INSERT INTO devices (customer_id, category_id, name, brand, model)
                     VALUES (:customer_id, :category_id, :name, :brand, :model)'
                );
                $deviceStatement->execute([
                    ':customer_id' => (int) $data['customer_id'],
                    ':category_id' => (int) $categoryId,
                    ':name' => $data['device_name'],
                    ':brand' => $data['device_brand'] !== '' ? $data['device_brand'] : null,
                    ':model' => $data['device_model'] !== '' ? $data['device_model'] : null,
                ]);
                $deviceId = (int) $this->conn->lastInsertId();
            }

            $code = $this->uniqueCode();
            $statement = $this->conn->prepare(
                "INSERT INTO requests
                    (code, customer_id, service_id, device_id, title, description, address, preferred_time, priority, status)
                 VALUES
                    (:code, :customer_id, :service_id, :device_id, :title, :description, :address, :preferred_time, 'normal', 'pending')"
            );
            $statement->execute([
                ':code' => $code,
                ':customer_id' => (int) $data['customer_id'],
                ':service_id' => (int) $data['service_id'],
                ':device_id' => $deviceId,
                ':title' => $data['title'],
                ':description' => $data['description'] !== '' ? $data['description'] : null,
                ':address' => $data['address'],
                ':preferred_time' => $data['preferred_time'],
            ]);
            $requestId = (int) $this->conn->lastInsertId();

            $imageStatement = $this->conn->prepare(
                'INSERT INTO request_images (request_id, file_path) VALUES (:request_id, :file_path)'
            );
            foreach ($images as $imagePath) {
                $imageStatement->execute([
                    ':request_id' => $requestId,
                    ':file_path' => $imagePath,
                ]);
            }

            $logStatement = $this->conn->prepare(
                "INSERT INTO request_logs (request_id, status, note, changed_by)
                 VALUES (:request_id, 'pending', 'Khách gửi yêu cầu', :changed_by)"
            );
            $logStatement->execute([
                ':request_id' => $requestId,
                ':changed_by' => (int) $data['customer_id'],
            ]);

            $this->conn->commit();
            return $code;
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function uniqueCode()
    {
        $check = $this->conn->prepare('SELECT 1 FROM requests WHERE code = :code LIMIT 1');
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $code = 'DL' . date('ymd') . sprintf('%04d', random_int(0, 9999));
            $check->execute([':code' => $code]);
            if ($check->fetchColumn() === false) {
                return $code;
            }
        }

        throw new RuntimeException('Không thể tạo mã yêu cầu duy nhất.');
    }
}
