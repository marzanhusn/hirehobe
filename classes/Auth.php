<?php
declare(strict_types=1);

// Handles registration, login, password updates, and 15-minute brute-force lockouts
class Auth {
    private PDO $db;
    private const MAX_FAILED_ATTEMPTS = 5;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function isRateLimited(string $email, string $ipAddress): bool {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE (email = ? OR ip_address = ?)
               AND attempted_at > (NOW() - INTERVAL 15 MINUTE)'
        );
        $stmt->execute([$email, $ipAddress]);
        return (int)$stmt->fetchColumn() >= self::MAX_FAILED_ATTEMPTS;
    }

    public function recordFailedAttempt(string $email, string $ipAddress): void {
        $stmt = $this->db->prepare('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)');
        $stmt->execute([$email, $ipAddress]);
    }

    public function clearFailedAttempts(string $email): void {
        $stmt = $this->db->prepare('DELETE FROM login_attempts WHERE email = ?');
        $stmt->execute([$email]);
    }

    public function register(
        string $fullName,
        string $email,
        string $password,
        string $role = 'seeker',
        string $phone = '',
        string $area = 'Sylhet'
    ): array {
        $email = strtolower(trim($email));
        if ($role !== 'seeker' && $role !== 'helper') {
            $role = 'seeker';
        }
        if (strlen($password) < 6) {
            return ['ok' => false, 'error' => 'Password must be at least 6 characters.'];
        }
        if (mb_strlen(trim($fullName)) < 2) {
            return ['ok' => false, 'error' => 'Please enter your full name.'];
        }

        $checkStmt = $this->db->prepare('SELECT id FROM users WHERE email = ?');
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            return ['ok' => false, 'error' => 'An account with this email is already registered.'];
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $phoneValue = ($phone !== '') ? $phone : null;

        $insertStmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, phone, area)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insertStmt->execute([$fullName, $email, $passwordHash, $role, $phoneValue, $area]);

        return [
            'ok'   => true,
            'user' => [
                'id'          => (int)$this->db->lastInsertId(),
                'full_name'   => $fullName,
                'email'       => $email,
                'role'        => $role,
                'phone'       => $phone,
                'area'        => $area,
                'avatar_path' => null,
                'is_verified' => 0,
            ],
        ];
    }

    public function login(string $email, string $password, string $ipAddress): array {
        $email = strtolower(trim($email));
        if ($this->isRateLimited($email, $ipAddress)) {
            return ['ok' => false, 'error' => 'Too many failed login attempts. Wait 15 minutes and try again.'];
        }

        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, password_hash, role, phone, area, avatar_path, is_verified
             FROM users WHERE email = ?'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordFailedAttempt($email, $ipAddress);
            return ['ok' => false, 'error' => 'Invalid email or password.'];
        }

        $this->clearFailedAttempts($email);
        unset($user['password_hash']);
        $user['id'] = (int)$user['id'];
        $user['is_verified'] = (int)$user['is_verified'];

        return ['ok' => true, 'user' => $user];
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): array {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $storedHash = $stmt->fetchColumn();

        if (!$storedHash || !password_verify($currentPassword, (string)$storedHash)) {
            return ['ok' => false, 'error' => 'Current password is incorrect.'];
        }
        if (strlen($newPassword) < 6) {
            return ['ok' => false, 'error' => 'New password must be at least 6 characters.'];
        }

        $updateStmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $updateStmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
        return ['ok' => true];
    }
}
