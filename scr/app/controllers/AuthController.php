<?php
require_once __DIR__ . '/../helpers/Mailer.php';

class AuthController extends Controller
{
    public function login()
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf()) {
                $error = 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.';
            } else {
                $emailInput = $_POST['email'] ?? '';
                $password = $_POST['password'] ?? '';
                if (!is_string($emailInput) || !is_string($password)) {
                    $email = '';
                    $error = 'Email hoặc mật khẩu không chính xác.';
                } else {
                    $email = mb_strtolower(trim($emailInput));
                    $lock = $this->loginLock($email);
                    if ($lock > time()) {
                        $error = 'Đăng nhập tạm khóa. Vui lòng thử lại sau ' . (int) ceil(($lock - time()) / 60) . ' phút.';
                    } else {
                        $user = $this->model('UserModel')->login($email, $password);
                        if ($user !== false) {
                            unset($_SESSION['login_attempts'], $_SESSION['csrf_token']);
                            session_regenerate_id(true);
                            $_SESSION['user'] = $user;
                            $role = $user['role'] ?? '';
                            $destination = $role === 'admin'
                                ? url('/admin/dashboard')
                                : ($role === 'technician' ? url('/technicianWork/dashboard') : url('/home'));
                            $this->redirect($destination);
                        }

                        $error = 'Email hoặc mật khẩu không chính xác.';
                        $this->recordLoginFailure($email);
                    }
                }
            }
        }

        $this->view('auth/login', ['error' => $error]);
    }

    private function loginLock($email)
    {
        $key = hash('sha256', $email);
        $attempt = $_SESSION['login_attempts'][$key] ?? [];
        return is_array($attempt) ? (int) ($attempt['locked_until'] ?? 0) : 0;
    }

    private function recordLoginFailure($email)
    {
        $now = time();
        $key = hash('sha256', $email);
        $attempt = $_SESSION['login_attempts'][$key] ?? ['failures' => []];
        if (!is_array($attempt)) {
            $attempt = ['failures' => []];
        }
        $failures = array_filter(
            (array) ($attempt['failures'] ?? []),
            function ($timestamp) use ($now) {
                return (int) $timestamp > $now - 600;
            }
        );
        $failures[] = $now;
        $_SESSION['login_attempts'][$key] = [
            'failures' => array_values($failures),
            'locked_until' => count($failures) >= 5 ? $now + 600 : 0,
        ];
    }

    public function register()
    {
        $error = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf()) {
                $error = 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.';
            } else {
                $fullNameInput = $_POST['full_name'] ?? $_POST['fullname'] ?? null;
                $emailInput = $_POST['email'] ?? null;
                $password = $_POST['password'] ?? null;
                $phoneInput = $_POST['phone'] ?? null;
                $addressInput = $_POST['address'] ?? null;

                if (!is_string($fullNameInput) || !is_string($emailInput)
                    || !is_string($password) || !is_string($phoneInput) || !is_string($addressInput)) {
                    $error = 'Vui lòng kiểm tra thông tin đăng ký.';
                } else {
                    $fullName = trim($fullNameInput);
                    $email = mb_strtolower(trim($emailInput));
                    $phone = trim($phoneInput);
                    $address = trim($addressInput);

                    if ($fullName === '' || mb_strlen($fullName) > 150
                        || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191
                        || strlen($password) < 8 || strlen($password) > 255
                        || $phone === '' || mb_strlen($phone) > 30
                        || $address === '' || mb_strlen($address) > 500) {
                        $error = 'Vui lòng kiểm tra họ tên, email, mật khẩu, số điện thoại và địa chỉ.';
                    } else {
                        $userModel = $this->model('UserModel');
                        $nowTimestamp = time();
                        $now = date('Y-m-d H:i:s', $nowTimestamp);
                        $userModel->deleteExpiredPendingRegistrations($now);

                        if ($userModel->emailExists($email)) {
                            $error = 'Email đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
                        } elseif ($this->registrationRateLimited()) {
                            $error = 'Bạn đã gửi quá nhiều yêu cầu đăng ký. Vui lòng thử lại sau một giờ.';
                        } elseif (strlen(MAIL_CODE_HASH_KEY) < 32) {
                            app_log('Email verification is unavailable because MAIL_CODE_HASH_KEY is missing or too short.');
                            $error = 'Không gửi được email, vui lòng thử lại sau';
                        } else {
                            $code = (string) random_int(100000, 999999);
                            $codeHash = hash_hmac('sha256', $code, MAIL_CODE_HASH_KEY);
                            $expiresAt = date(
                                'Y-m-d H:i:s',
                                $nowTimestamp + MAIL_CODE_TTL_MINUTES * 60
                            );
                            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                            $ip = is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : null;

                            $userModel->createPendingRegistration([
                                'email' => $email,
                                'full_name' => $fullName,
                                'phone' => $phone,
                                'address' => $address,
                                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                                'code_hash' => $codeHash,
                                'expires_at' => $expiresAt,
                                'last_sent_at' => $now,
                                'ip' => $ip,
                                'created_at' => $now,
                                'resend_window_started_at' => $now,
                            ]);

                            $sent = Mailer::send(
                                $email,
                                $fullName,
                                'Mã xác thực đăng ký tài khoản',
                                Mailer::verificationEmailHtml($code, MAIL_CODE_TTL_MINUTES)
                            );
                            if (!$sent) {
                                $userModel->deletePendingRegistration($email);
                                $error = 'Không gửi được email, vui lòng thử lại sau';
                            } else {
                                $_SESSION['pending_registration_email'] = $email;
                                $this->setFlash('success', 'Mã xác thực đã được gửi đến email của bạn.');
                                $this->redirect(url('/auth/verify'));
                            }
                        }
                    }
                }
            }
        }

        $this->view('auth/register', ['error' => $error]);
    }

    public function verify()
    {
        $email = $this->pendingRegistrationEmail();
        if ($email === '') {
            $this->setFlash('error', 'Phiên xác thực không còn hợp lệ. Vui lòng đăng ký lại.');
            $this->redirect(url('/auth/register'));
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $pending = $this->model('UserModel')->findPendingRegistration($email);
            if (!$pending) {
                $this->clearPendingSession();
                $this->setFlash('error', 'Phiên xác thực không còn hợp lệ. Vui lòng đăng ký lại.');
                $this->redirect(url('/auth/register'));
            }
            if (strtotime($pending['expires_at']) <= time()) {
                $this->model('UserModel')->deletePendingRegistration($email);
                $this->clearPendingSession();
                $this->setFlash('error', 'Mã xác thực đã hết hạn. Vui lòng đăng ký lại.');
                $this->redirect(url('/auth/register'));
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->verifyCsrf()) {
                $this->renderVerification('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
                return;
            }

            $code = $_POST['code'] ?? '';
            if (!is_string($code) || !preg_match('/^\d{6}$/', $code)) {
                $this->renderVerification('Vui lòng nhập mã xác thực gồm 6 chữ số.');
                return;
            }

            $userModel = $this->model('UserModel');
            $pending = $userModel->findPendingRegistration($email);
            if (!$pending) {
                $this->clearPendingSession();
                $this->setFlash('error', 'Phiên xác thực không còn hợp lệ. Vui lòng đăng ký lại.');
                $this->redirect(url('/auth/register'));
            }
            if (strtotime($pending['expires_at']) <= time()) {
                $userModel->deletePendingRegistration($email);
                $this->clearPendingSession();
                $this->setFlash('error', 'Mã xác thực đã hết hạn. Vui lòng đăng ký lại.');
                $this->redirect(url('/auth/register'));
            }

            if (strlen(MAIL_CODE_HASH_KEY) < 32) {
                app_log('Email verification is unavailable because MAIL_CODE_HASH_KEY is missing or too short.');
                $this->renderVerification('Không thể xác thực mã. Vui lòng thử lại sau.');
                return;
            }

            $submittedHash = hash_hmac('sha256', $code, MAIL_CODE_HASH_KEY);
            if (!hash_equals((string) $pending['code_hash'], $submittedHash)) {
                $attempts = $userModel->incrementPendingRegistrationAttempts($email);
                if ($attempts > 5) {
                    $this->clearPendingSession();
                    $this->setFlash('error', 'Bạn đã nhập sai quá 5 lần. Vui lòng đăng ký lại.');
                    $this->redirect(url('/auth/register'));
                }
                $this->renderVerification('Mã xác thực không chính xác.');
                return;
            }

            $user = $userModel->completePendingRegistration($email, $pending['code_hash']);
            if ($user === false) {
                if ($userModel->emailExists($email)) {
                    $userModel->deletePendingRegistration($email);
                    $this->clearPendingSession();
                    $this->setFlash('error', 'Email đã được sử dụng. Vui lòng đăng nhập.');
                    $this->redirect(url('/auth/login'));
                }
                $this->renderVerification('Không thể xác thực mã. Vui lòng thử lại.');
                return;
            }

            $this->clearPendingSession();
            unset($_SESSION['csrf_token']);
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            $this->redirect(url('/home'));
        }

        $this->renderVerification('');
    }

    public function resend()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->verifyCsrf()) {
            $this->renderVerification('Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn.');
            return;
        }

        $email = $this->pendingRegistrationEmail();
        if ($email === '') {
            $this->setFlash('error', 'Phiên xác thực không còn hợp lệ. Vui lòng đăng ký lại.');
            $this->redirect(url('/auth/register'));
        }

        $userModel = $this->model('UserModel');
        $pending = $userModel->findPendingRegistration($email);
        if (!$pending) {
            $this->clearPendingSession();
            $this->setFlash('error', 'Phiên xác thực không còn hợp lệ. Vui lòng đăng ký lại.');
            $this->redirect(url('/auth/register'));
        }

        $nowTimestamp = time();
        if (strtotime($pending['expires_at']) <= $nowTimestamp) {
            $userModel->deletePendingRegistration($email);
            $this->clearPendingSession();
            $this->setFlash('error', 'Mã xác thực đã hết hạn. Vui lòng đăng ký lại.');
            $this->redirect(url('/auth/register'));
        }

        $lastSentTimestamp = strtotime($pending['last_sent_at']);
        if ($lastSentTimestamp > $nowTimestamp - 60) {
            $waitSeconds = max(1, 60 - ($nowTimestamp - $lastSentTimestamp));
            $this->renderVerification('Vui lòng đợi ' . $waitSeconds . ' giây trước khi gửi lại mã.');
            return;
        }

        $windowStartedTimestamp = strtotime($pending['resend_window_started_at']);
        $resendCount = (int) $pending['resend_count'];
        if ($windowStartedTimestamp <= $nowTimestamp - 3600) {
            $resendCount = 1;
            $resendWindowStartedAt = date('Y-m-d H:i:s', $nowTimestamp);
        } elseif ($resendCount >= 5) {
            $this->renderVerification('Bạn đã gửi lại mã tối đa 5 lần trong một giờ. Vui lòng thử lại sau.');
            return;
        } else {
            $resendCount++;
            $resendWindowStartedAt = $pending['resend_window_started_at'];
        }

        if (strlen(MAIL_CODE_HASH_KEY) < 32) {
            app_log('Email verification resend is unavailable because MAIL_CODE_HASH_KEY is missing or too short.');
            $this->renderVerification('Không gửi được email, vui lòng thử lại sau');
            return;
        }

        $code = (string) random_int(100000, 999999);
        $codeHash = hash_hmac('sha256', $code, MAIL_CODE_HASH_KEY);
        $expiresAt = date(
            'Y-m-d H:i:s',
            $nowTimestamp + MAIL_CODE_TTL_MINUTES * 60
        );
        $now = date('Y-m-d H:i:s', $nowTimestamp);
        if (!$userModel->updatePendingRegistrationForResend(
            $email,
            $pending['last_sent_at'],
            $codeHash,
            $expiresAt,
            $now,
            $resendCount,
            $resendWindowStartedAt
        )) {
            $this->renderVerification('Vui lòng đợi trước khi gửi lại mã.');
            return;
        }

        $sent = Mailer::send(
            $email,
            $pending['full_name'],
            'Mã xác thực đăng ký tài khoản',
            Mailer::verificationEmailHtml($code, MAIL_CODE_TTL_MINUTES)
        );
        if (!$sent) {
            $userModel->restorePendingRegistrationAfterResendFailure(
                $email,
                $codeHash,
                $pending['code_hash'],
                $pending['expires_at'],
                $pending['attempts']
            );
            $this->renderVerification('Không gửi được email, vui lòng thử lại sau');
            return;
        }

        $this->setFlash('success', 'Mã xác thực mới đã được gửi đến email của bạn.');
        $this->redirect(url('/auth/verify'));
    }

    private function registrationRateLimited()
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = hash('sha256', is_string($ip) ? $ip : 'unknown');
        $now = time();
        $attempts = $_SESSION['registration_ip_attempts'][$key] ?? [];
        if (!is_array($attempts)) {
            $attempts = [];
        }

        $attempts = array_values(array_filter($attempts, function ($timestamp) use ($now) {
            return is_int($timestamp) && $timestamp > $now - 3600;
        }));
        if (count($attempts) >= 10) {
            $_SESSION['registration_ip_attempts'][$key] = $attempts;
            return true;
        }

        $attempts[] = $now;
        $_SESSION['registration_ip_attempts'][$key] = $attempts;
        return false;
    }

    private function pendingRegistrationEmail()
    {
        $email = $_SESSION['pending_registration_email'] ?? '';
        return is_string($email) ? $email : '';
    }

    private function clearPendingSession()
    {
        unset($_SESSION['pending_registration_email']);
    }

    private function renderVerification($error)
    {
        $email = $this->pendingRegistrationEmail();
        $pending = $email !== ''
            ? $this->model('UserModel')->findPendingRegistration($email)
            : false;
        if (!$pending) {
            $this->view('auth/verify', [
                'title' => 'Xác thực email',
                'error' => $error,
                'maskedEmail' => '',
                'secondsRemaining' => 0,
            ]);
            return;
        }

        $separator = strrpos($email, '@');
        $localPart = substr($email, 0, $separator);
        $domain = substr($email, $separator);
        $maskedEmail = substr($localPart, 0, min(2, strlen($localPart))) . '***' . $domain;
        $secondsRemaining = max(0, strtotime($pending['expires_at']) - time());
        $this->view('auth/verify', [
            'title' => 'Xác thực email',
            'error' => $error,
            'maskedEmail' => $maskedEmail,
            'secondsRemaining' => $secondsRemaining,
        ]);
    }

    public function logout()
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            session_destroy();
        }
        header('Location: ' . url('/home'));
        exit;
    }
}