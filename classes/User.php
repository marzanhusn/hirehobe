<?php
declare(strict_types=1);

// Handles user profile queries, updates, and role counts
class User {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function findById(int $userId): ?array {
        $stmt = $this->db->prepare(
            'SELECT id, full_name, email, role, phone, area, avatar_path, is_verified, created_at
             FROM users WHERE id = ?'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? $row : null;
    }

    public function updateProfile(
        int $userId,
        string $fullName,
        string $phone,
        string $area,
        ?string $avatarPath = null
    ): bool {
        $phoneValue = ($phone !== '') ? $phone : null;

        if ($avatarPath !== null) {
            $stmt = $this->db->prepare(
                'UPDATE users SET full_name = ?, phone = ?, area = ?, avatar_path = ? WHERE id = ?'
            );
            return $stmt->execute([$fullName, $phoneValue, $area, $avatarPath, $userId]);
        }

        $stmt = $this->db->prepare('UPDATE users SET full_name = ?, phone = ?, area = ? WHERE id = ?');
        return $stmt->execute([$fullName, $phoneValue, $area, $userId]);
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function roleBreakdown(): array {
        return $this->db->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role ORDER BY total DESC')->fetchAll();
    }
}
