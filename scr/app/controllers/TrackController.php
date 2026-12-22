<?php
class TrackController extends Controller
{
    private function applyPrivacyHeaders()
    {
        header('X-Robots-Tag: noindex');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store, private');
    }

    private function renderNotFound()
    {
        http_response_code(404);
        $this->view('track/not-found', [
            'title' => 'Không tìm thấy đơn',
            'noIndex' => true,
        ]);
    }

    private function renderOrder($request, $token, $lookupMode)
    {
        $confirmExpiresAt = !empty($request['confirm_expires_at'])
            ? strtotime($request['confirm_expires_at'])
            : 0;
        $travelConfirmExpiresAt = !empty($request['travel_confirm_expires_at'])
            ? strtotime($request['travel_confirm_expires_at'])
            : 0;
        $this->view('track/view', [
            'title' => 'Theo dõi đơn ' . $request['code'],
            'request' => $request,
            'trackingToken' => $token,
            'lookupMode' => $lookupMode,
            'canRespond' => !$lookupMode
                && $request['status'] === 'awaiting_customer'
                && $confirmExpiresAt > time(),
            'canRespondTravelFee' => !$lookupMode
                && $request['status'] === 'checking'
                && ($request['travel_fee_status'] ?? '') === 'awaiting_customer'
                && $travelConfirmExpiresAt > time(),
            'travelFeeConfirmExpired' => ($request['travel_fee_status'] ?? '') === 'awaiting_customer'
                && $travelConfirmExpiresAt <= time(),
            'canReview' => !$lookupMode
                && $request['status'] === 'completed'
                && empty($request['review']),
            'phoneMasked' => $this->maskPhone($request['customer_phone'] ?? ''),
            'noIndex' => true,
        ]);
    }

    private function maskPhone($phone)
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) <= 7) {
            return str_repeat('*', strlen($digits));
        }
        return substr($digits, 0, 3) . '***' . substr($digits, -4);
    }

    private function allowLookupAttempt()
    {
        $now = time();
        $cutoff = $now - 600;
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $ipKey = hash('sha256', $ip);
        $rate = $_SESSION['track_lookup_rate'] ?? ['session' => [], 'ips' => []];
        if (!is_array($rate)) {
            $rate = ['session' => [], 'ips' => []];
        }
        $storedIpRates = is_array($rate['ips'] ?? null) ? $rate['ips'] : [];
        $ipRates = [];
        foreach ($storedIpRates as $storedIpKey => $timestamps) {
            if (!is_array($timestamps)) {
                continue;
            }
            $activeTimestamps = array_values(array_filter(
                $timestamps,
                static function ($timestamp) use ($cutoff) {
                    return is_int($timestamp) && $timestamp > $cutoff;
                }
            ));
            if ($activeTimestamps) {
                $ipRates[$storedIpKey] = $activeTimestamps;
            }
        }
        $sessionAttempts = array_values(array_filter(
            is_array($rate['session'] ?? null) ? $rate['session'] : [],
            static function ($timestamp) use ($cutoff) {
                return is_int($timestamp) && $timestamp > $cutoff;
            }
        ));
        $ipAttempts = array_values(array_filter(
            is_array($ipRates[$ipKey] ?? null) ? $ipRates[$ipKey] : [],
            static function ($timestamp) use ($cutoff) {
                return is_int($timestamp) && $timestamp > $cutoff;
            }
        ));
        if (count($sessionAttempts) >= 10 || count($ipAttempts) >= 10) {
            $_SESSION['track_lookup_rate'] = [
                'session' => $sessionAttempts,
                'ips' => $ipRates,
            ];
            return false;
        }

        $sessionAttempts[] = $now;
        $ipAttempts[] = $now;
        $ipRates[$ipKey] = $ipAttempts;
        $_SESSION['track_lookup_rate'] = [
            'session' => $sessionAttempts,
            'ips' => $ipRates,
        ];
        return true;
    }

    public function show($token = '')
    {
        $this->applyPrivacyHeaders();
        $request = is_string($token)
            ? $this->model('RequestModel')->findByTrackingToken($token)
            : null;
        if (!$request) {
            $this->renderNotFound();
            return;
        }
        $this->renderOrder($request, $token, false);
    }

    public function respond($token = '')
    {
        $this->applyPrivacyHeaders();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->setFlash('error', 'Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
            $this->redirect(url('/track/view/' . rawurlencode((string) $token)));
        }

        $request = is_string($token)
            ? $this->model('RequestModel')->findByTrackingToken($token)
            : null;
        if (!$request || (int) ($request['created_by'] ?? 0) < 1) {
            $this->renderNotFound();
            return;
        }

        $decision = $_POST['decision'] ?? '';
        $responseType = $_POST['response_type'] ?? '';
        if ($responseType === 'travel_fee') {
            $result = $this->model('RequestModel')->respondPhoneTravelFee(
                (int) $request['id'],
                is_string($decision) ? $decision : '',
                $token,
                (int) $request['created_by']
            );
        } else {
            $result = $this->model('RequestModel')->customerRespond(
                (int) $request['id'],
                is_string($decision) ? $decision : '',
                'link',
                (int) $request['created_by'],
                $token
            );
        }
        $messages = [
            'accepted' => ['success', $responseType === 'travel_fee'
                ? 'Đã ghi nhận bạn đồng ý phụ phí đi lại.'
                : 'Bạn đã xác nhận hóa đơn. Chúng tôi sẽ sắp xếp kỹ thuật viên.'],
            'declined' => ['success', $responseType === 'travel_fee'
                ? 'Đã ghi nhận bạn từ chối phụ phí; đơn hàng đã được hủy.'
                : 'Đã ghi nhận bạn từ chối hóa đơn.'],
            'expired' => ['error', 'Thời hạn xác nhận đã hết. Vui lòng liên hệ hotline.'],
            'invalid_status' => ['error', 'Đơn hàng không còn chờ xác nhận.'],
            'missing' => ['error', 'Không tìm thấy đơn.'],
            'invalid' => ['error', 'Lựa chọn không hợp lệ.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể cập nhật xác nhận hóa đơn.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/track/view/' . rawurlencode($token)));
    }

    public function status($token = '')
    {
        $this->applyPrivacyHeaders();
        header('Content-Type: application/json; charset=utf-8');
        $status = is_string($token)
            ? $this->model('RequestModel')->getPhoneOrderStatusByToken($token)
            : null;
        if (!$status) {
            http_response_code(404);
            echo json_encode(['error' => 'not_found']);
            return;
        }
        $sharingAllowed = in_array($status['status'], ['received', 'checking'], true)
            && in_array($status['travel_fee_status'], ['not_started', 'tracking', 'free_first_phone_order'], true);
        $customerShared = $sharingAllowed
            && $status['customer_location_shared_at'] !== null;
        $canViewTechnician = $customerShared
            && $status['status'] === 'checking'
            && $status['technician_location_shared_at'] !== null
            && in_array($status['travel_fee_status'], ['tracking', 'free_first_phone_order'], true);
        echo json_encode([
            'status' => $status['status'],
            'updated_at' => $status['updated_at'],
            'location_url' => $canViewTechnician ? $status['location_url'] : null,
            'location_updated_at' => $canViewTechnician ? $status['location_updated_at'] : null,
            'travel_fee_status' => $status['travel_fee_status'],
            'travel_distance_km' => $status['travel_distance_km'],
            'travel_fee_amount' => $status['travel_fee_amount'],
            'customer_location_shared' => $customerShared,
        ]);
    }

    private function locationCoordinate($key)
    {
        $value = $_POST[$key] ?? null;
        if (!is_scalar($value) || !is_numeric($value)) {
            return null;
        }
        $number = (float) $value;
        return is_finite($number) ? $number : null;
    }

    public function shareLocation($token = '')
    {
        $this->applyPrivacyHeaders();
        header('Content-Type: application/json; charset=utf-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            http_response_code(400);
            echo json_encode(['result' => 'csrf']);
            return;
        }

        $latitude = $this->locationCoordinate('latitude');
        $longitude = $this->locationCoordinate('longitude');
        $accuracy = $this->locationCoordinate('accuracy');
        if (!is_string($token) || $latitude === null || $longitude === null || $accuracy === null) {
            http_response_code(422);
            echo json_encode(['result' => 'invalid_location']);
            return;
        }

        $result = $this->model('RequestModel')->sharePhoneCustomerLocation(
            $token,
            $latitude,
            $longitude,
            $accuracy
        );
        $statusCodes = [
            'shared' => 200,
            'already_shared' => 200,
            'invalid_location' => 422,
            'invalid_status' => 409,
            'missing' => 404,
        ];
        http_response_code($statusCodes[$result] ?? 500);
        echo json_encode(['result' => $result]);
    }

    public function review($token = '')
    {
        $this->applyPrivacyHeaders();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->setFlash('error', 'Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
            $this->redirect(url('/track/view/' . rawurlencode((string) $token)));
        }
        $request = is_string($token)
            ? $this->model('RequestModel')->findByTrackingToken($token)
            : null;
        if (!$request) {
            $this->renderNotFound();
            return;
        }

        $ratingValue = $_POST['rating'] ?? '';
        $commentValue = $_POST['comment'] ?? '';
        $rating = is_string($ratingValue) && preg_match('/^[1-5]$/', $ratingValue)
            ? (int) $ratingValue
            : 0;
        $comment = is_string($commentValue) ? trim($commentValue) : '';
        $result = $this->model('RequestModel')->createGuestReview(
            (int) $request['id'],
            $rating,
            $comment,
            $token
        );
        $messages = [
            'created' => ['success', 'Cảm ơn bạn đã gửi đánh giá.'],
            'exists' => ['error', 'Đơn này đã được đánh giá.'],
            'not_completed' => ['error', 'Chỉ có thể đánh giá đơn đã hoàn thành.'],
            'invalid' => ['error', 'Vui lòng chọn số sao hợp lệ và giới hạn nhận xét trong 2.000 ký tự.'],
            'missing' => ['error', 'Không tìm thấy đơn.'],
        ];
        $message = $messages[$result] ?? ['error', 'Không thể lưu đánh giá.'];
        $this->setFlash($message[0], $message[1]);
        $this->redirect(url('/track/view/' . rawurlencode($token)));
    }

    public function lookup()
    {
        $this->applyPrivacyHeaders();
        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf()) {
                $error = 'Không tìm thấy đơn.';
            } elseif (!$this->allowLookupAttempt()) {
                $error = 'Không tìm thấy đơn.';
            } else {
                $codeValue = $_POST['code'] ?? '';
                $phoneValue = $_POST['phone'] ?? '';
                $code = is_string($codeValue) ? mb_substr(trim($codeValue), 0, 40) : '';
                $phone = is_string($phoneValue) ? mb_substr(trim($phoneValue), 0, 30) : '';
                $request = $code !== '' && $phone !== ''
                    ? $this->model('RequestModel')->lookupByCodeAndPhone($code, $phone)
                    : null;
                if ($request) {
                    if (!isset($_SESSION['track_lookup_permissions'])
                        || !is_array($_SESSION['track_lookup_permissions'])) {
                        $_SESSION['track_lookup_permissions'] = [];
                    }
                    foreach ($_SESSION['track_lookup_permissions'] as $allowedId => $expiresAt) {
                        if ((int) $expiresAt <= time()) {
                            unset($_SESSION['track_lookup_permissions'][$allowedId]);
                        }
                    }
                    $_SESSION['track_lookup_permissions'][(int) $request['id']] = time() + 600;
                    $this->redirect(url('/track/lookup?id=' . (int) $request['id']));
                }
                $error = 'Không tìm thấy đơn.';
            }
        }

        $requestId = $this->queryInt('id');
        if ($requestId > 0) {
            $permissions = $_SESSION['track_lookup_permissions'] ?? [];
            $expiresAt = is_array($permissions)
                ? (int) ($permissions[$requestId] ?? 0)
                : 0;
            if ($expiresAt > time()) {
                $request = $this->model('RequestModel')->findPhoneOrderById($requestId);
                if ($request) {
                    $this->renderOrder($request, '', true);
                    return;
                }
            }
            $error = 'Không tìm thấy đơn.';
        }

        $this->view('track/lookup', [
            'title' => 'Tra cứu đơn',
            'error' => $error,
            'noIndex' => true,
        ]);
    }
}
