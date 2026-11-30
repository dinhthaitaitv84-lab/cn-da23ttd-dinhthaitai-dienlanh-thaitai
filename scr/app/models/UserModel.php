<?php
require_once __DIR__ . '/../../config/database.php';

class UserModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    public function isActive($userId)
    {
        $statement = $this->conn->prepare(
            'SELECT id FROM users WHERE id = :id AND status = 1 LIMIT 1'
        );
        $statement->execute([':id' => (int) $userId]);
        return $statement->fetchColumn() !== false;
    }

    public function findProfile($userId)
    {
        $statement = $this->conn->prepare(
            'SELECT id, full_name, email, phone, address FROM users WHERE id = :id AND status = 1 LIMIT 1'
        );
        $statement->execute([':id' => (int) $userId]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile($userId, $fullName, $phone, $address)
    {
        $statement = $this->conn->prepare(
            'UPDATE users SET full_name = :full_name, phone = :phone, address = :address
             WHERE id = :id AND status = 1'
        );
        $statement->execute([
            ':full_name' => $fullName,
            ':phone' => $phone !== '' ? $phone : null,
            ':address' => $address !== '' ? $address : null,
            ':id' => (int) $userId,
        ]);
        return $this->isActive($userId);
    }

    public function changePassword($userId, $currentPassword, $newPassword)
    {
        $statement = $this->conn->prepare(
            'SELECT password FROM users WHERE id = :id AND status = 1 LIMIT 1'
        );
        $statement->execute([':id' => (int) $userId]);
        $currentHash = $statement->fetchColumn();
        if ($currentHash === false || !password_verify($currentPassword, $currentHash)) {
            return 'invalid_current';
        }
        if (password_verify($newPassword, $currentHash)) {
            return 'same_password';
        }
        $update = $this->conn->prepare(
            'UPDATE users SET password = :password WHERE id = :id AND status = 1 AND password = :current_hash'
        );
        $update->execute([
            ':password' => password_hash($newPassword, PASSWORD_DEFAULT),
            ':id' => (int) $userId,
            ':current_hash' => $currentHash,
        ]);
        return $update->rowCount() > 0 ? 'success' : 'failed';
    }

    public function register($fullName, $email, $password, $phone, $address)
    {
        if (!($this->conn instanceof PDO)) {
            return false;
        }

        $sql = 'INSERT INTO users (full_name, email, password, phone, address, role, status)
                VALUES (:full_name, :email, :password, :phone, :address, :role, 1)';

        try {
            $statement = $this->conn->prepare($sql);
            $statement->execute([
                ':full_name' => $fullName,
                ':email' => $email,
                ':password' => password_hash($password, PASSWORD_DEFAULT),
                ':phone' => $phone,
                ':address' => $address,
                ':role' => 'customer',
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                return false;
            }
            throw $exception;
        }

        return [
            'id' => (int) $this->conn->lastInsertId(),
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'role' => 'customer',
        ];
    }

    public function emailExists($email)
    {
        $statement = $this->conn->prepare(
            'SELECT id FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        return $statement->fetchColumn() !== false;
    }

    public function deleteExpiredPendingRegistrations($now)
    {
        $statement = $this->conn->prepare(
            'DELETE FROM pending_registrations WHERE expires_at <= :now'
        );
        $statement->execute([':now' => $now]);
    }

    public function createPendingRegistration($registration)
    {
        $sql = 'INSERT INTO pending_registrations
                    (email, full_name, phone, address, password_hash, code_hash, expires_at,
                     attempts, last_sent_at, ip, created_at, resend_count, resend_window_started_at)
                VALUES
                    (:email, :full_name, :phone, :address, :password_hash, :code_hash, :expires_at,
                     0, :last_sent_at, :ip, :created_at, 0, :resend_window_started_at)
                ON DUPLICATE KEY UPDATE
                    full_name = VALUES(full_name),
                    phone = VALUES(phone),
                    address = VALUES(address),
                    password_hash = VALUES(password_hash),
                    code_hash = VALUES(code_hash),
                    expires_at = VALUES(expires_at),
                    attempts = 0,
                    last_sent_at = VALUES(last_sent_at),
                    ip = VALUES(ip),
                    created_at = VALUES(created_at),
                    resend_count = 0,
                    resend_window_started_at = VALUES(resend_window_started_at)';
        $statement = $this->conn->prepare($sql);
        $statement->execute([
            ':email' => $registration['email'],
            ':full_name' => $registration['full_name'],
            ':phone' => $registration['phone'],
            ':address' => $registration['address'],
            ':password_hash' => $registration['password_hash'],
            ':code_hash' => $registration['code_hash'],
            ':expires_at' => $registration['expires_at'],
            ':last_sent_at' => $registration['last_sent_at'],
            ':ip' => $registration['ip'],
            ':created_at' => $registration['created_at'],
            ':resend_window_started_at' => $registration['resend_window_started_at'],
        ]);
        return true;
    }

    public function findPendingRegistration($email)
    {
        $statement = $this->conn->prepare(
            'SELECT email, full_name, phone, address, password_hash, code_hash, expires_at,
                    attempts, last_sent_at, resend_count, resend_window_started_at
             FROM pending_registrations
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function deletePendingRegistration($email)
    {
        $statement = $this->conn->prepare(
            'DELETE FROM pending_registrations WHERE email = :email'
        );
        $statement->execute([':email' => $email]);
    }

    public function incrementPendingRegistrationAttempts($email)
    {
        $update = $this->conn->prepare(
            'UPDATE pending_registrations
             SET attempts = attempts + 1
             WHERE email = :email AND attempts < 255'
        );
        $update->execute([':email' => $email]);

        $statement = $this->conn->prepare(
            'SELECT attempts FROM pending_registrations WHERE email = :email LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        $attempts = $statement->fetchColumn();
        if ($attempts === false) {
            return 0;
        }

        $attempts = (int) $attempts;
        if ($attempts > 5) {
            $this->deletePendingRegistration($email);
        }
        return $attempts;
    }

    public function updatePendingRegistrationForResend(
        $email,
        $expectedLastSentAt,
        $codeHash,
        $expiresAt,
        $now,
        $resendCount,
        $resendWindowStartedAt
    ) {
        $statement = $this->conn->prepare(
            'UPDATE pending_registrations
             SET code_hash = :code_hash,
                 expires_at = :expires_at,
                 attempts = 0,
                 last_sent_at = :last_sent_at,
                 resend_count = :resend_count,
                 resend_window_started_at = :resend_window_started_at
             WHERE email = :email
               AND last_sent_at = :expected_last_sent_at
               AND expires_at > :checked_at'
        );
        $statement->execute([
            ':code_hash' => $codeHash,
            ':expires_at' => $expiresAt,
            ':last_sent_at' => $now,
            ':resend_count' => $resendCount,
            ':resend_window_started_at' => $resendWindowStartedAt,
            ':email' => $email,
            ':expected_last_sent_at' => $expectedLastSentAt,
            ':checked_at' => $now,
        ]);
        return $statement->rowCount() === 1;
    }

    public function restorePendingRegistrationAfterResendFailure(
        $email,
        $newCodeHash,
        $oldCodeHash,
        $oldExpiresAt,
        $oldAttempts
    ) {
        $statement = $this->conn->prepare(
            'UPDATE pending_registrations
             SET code_hash = :old_code_hash,
                 expires_at = :old_expires_at,
                 attempts = :old_attempts
             WHERE email = :email AND code_hash = :new_code_hash'
        );
        $statement->execute([
            ':old_code_hash' => $oldCodeHash,
            ':old_expires_at' => $oldExpiresAt,
            ':old_attempts' => (int) $oldAttempts,
            ':email' => $email,
            ':new_code_hash' => $newCodeHash,
        ]);
    }

    public function completePendingRegistration($email, $expectedCodeHash)
    {
        if (!($this->conn instanceof PDO)) {
            return false;
        }

        try {
            $this->conn->beginTransaction();
            $statement = $this->conn->prepare(
                'SELECT full_name, email, phone, address, password_hash, code_hash, expires_at
                 FROM pending_registrations
                 WHERE email = :email
                 LIMIT 1
                 FOR UPDATE'
            );
            $statement->execute([':email' => $email]);
            $pending = $statement->fetch(PDO::FETCH_ASSOC);
            if (!$pending
                || $pending['expires_at'] <= date('Y-m-d H:i:s')
                || !hash_equals((string) $pending['code_hash'], (string) $expectedCodeHash)) {
                $this->conn->rollBack();
                return false;
            }

            $insert = $this->conn->prepare(
                'INSERT INTO users (full_name, email, password, phone, address, role, status)
                 VALUES (:full_name, :email, :password, :phone, :address, :role, 1)'
            );
            $insert->execute([
                ':full_name' => $pending['full_name'],
                ':email' => $pending['email'],
                ':password' => $pending['password_hash'],
                ':phone' => $pending['phone'],
                ':address' => $pending['address'],
                ':role' => 'customer',
            ]);
            $userId = (int) $this->conn->lastInsertId();
            if ($userId < 1) {
                $this->conn->rollBack();
                return false;
            }

            $delete = $this->conn->prepare(
                'DELETE FROM pending_registrations WHERE email = :email'
            );
            $delete->execute([':email' => $email]);
            if ($delete->rowCount() !== 1) {
                $this->conn->rollBack();
                return false;
            }

            $user = [
                'id' => $userId,
                'full_name' => $pending['full_name'],
                'email' => $pending['email'],
                'phone' => $pending['phone'],
                'address' => $pending['address'],
                'role' => 'customer',
            ];
            $this->conn->commit();
            return $user;
        } catch (PDOException $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if ($exception->getCode() === '23000') {
                return false;
            }
            throw $exception;
        }
    }

    public function login($email, $password)
    {
        if (!($this->conn instanceof PDO)) {
            return false;
        }

        $sql = 'SELECT id, full_name, email, password, phone, role, address, status
                FROM users
            WHERE email = :email AND status = 1
                LIMIT 1';

        $statement = $this->conn->prepare($sql);
        $statement->execute([':email' => $email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        unset($user['password']);
        return $user;
    }
}