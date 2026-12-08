<?php
declare(strict_types=1);

// Handles urgent hire requests and helper quotes/replies
class UrgentHire {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function listAll(string $category = '', string $urgency = '', string $status = 'open'): array {
        $conditions = [];
        $params = [];

        if ($category !== '') {
            $conditions[] = 'r.category = ?';
            $params[] = $category;
        }
        if (in_array($urgency, ['normal', 'high', 'critical'], true)) {
            $conditions[] = 'r.urgency = ?';
            $params[] = $urgency;
        }
        if ($status === 'open' || $status === 'hired') {
            $conditions[] = 'r.status = ?';
            $params[] = $status;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = "SELECT r.*, u.full_name AS author_name, u.phone AS author_phone
                FROM urgent_requests r
                JOIN users u ON r.user_id = u.id
                {$whereClause}
                ORDER BY FIELD(r.status, 'open', 'hired'),
                         FIELD(r.urgency, 'critical', 'high', 'normal'),
                         r.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        $replyStmt = $this->db->prepare(
            'SELECT rp.*, u.full_name AS author_name
             FROM urgent_replies rp
             JOIN users u ON rp.user_id = u.id
             WHERE rp.request_id = ?
             ORDER BY rp.created_at ASC'
        );

        foreach ($requests as $index => $item) {
            $replyStmt->execute([(int)$item['id']]);
            $requests[$index]['replies'] = $replyStmt->fetchAll();
        }

        return $requests;
    }

    public function forUser(int $userId): array {
        $stmt = $this->db->prepare(
            'SELECT r.*, (SELECT COUNT(*) FROM urgent_replies rp WHERE rp.request_id = r.id) AS reply_count
             FROM urgent_requests r WHERE r.user_id = ? ORDER BY r.created_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function create(
        int $userId,
        string $category,
        string $title,
        string $location,
        float $budget,
        string $neededBy,
        string $contactPhone,
        string $description,
        string $urgency
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO urgent_requests (user_id, category, title, location, budget, needed_by, contact_phone, description, urgency)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $category,
            $title,
            $location,
            $budget,
            $neededBy,
            ($contactPhone !== '') ? $contactPhone : null,
            $description,
            $urgency,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function addReply(int $requestId, int $userId, string $message, ?float $offerPrice = null): array {
        $checkStmt = $this->db->prepare('SELECT status FROM urgent_requests WHERE id = ?');
        $checkStmt->execute([$requestId]);
        $status = $checkStmt->fetchColumn();

        if (!$status) {
            return ['ok' => false, 'error' => 'Urgent hire request not found.'];
        }
        if ($status !== 'open') {
            return ['ok' => false, 'error' => 'This urgent hire request is already marked as hired.'];
        }

        $insertStmt = $this->db->prepare(
            'INSERT INTO urgent_replies (request_id, user_id, offer_price, message) VALUES (?, ?, ?, ?)'
        );
        $insertStmt->execute([$requestId, $userId, $offerPrice, $message]);

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM urgent_replies WHERE request_id = ?');
        $countStmt->execute([$requestId]);

        return ['ok' => true, 'id' => (int)$this->db->lastInsertId(), 'count' => (int)$countStmt->fetchColumn()];
    }

    public function markHired(int $requestId, int $userId, bool $isAdmin = false): bool {
        if ($isAdmin) {
            return $this->db->prepare("UPDATE urgent_requests SET status = 'hired' WHERE id = ?")->execute([$requestId]);
        }
        return $this->db->prepare("UPDATE urgent_requests SET status = 'hired' WHERE id = ? AND user_id = ?")->execute([$requestId, $userId]);
    }

    public function delete(int $requestId, int $userId, bool $isAdmin = false): bool {
        if ($isAdmin) {
            return $this->db->prepare('DELETE FROM urgent_requests WHERE id = ?')->execute([$requestId]);
        }
        return $this->db->prepare('DELETE FROM urgent_requests WHERE id = ? AND user_id = ?')->execute([$requestId, $userId]);
    }

    public function countOpen(): int {
        return (int)$this->db->query("SELECT COUNT(*) FROM urgent_requests WHERE status = 'open'")->fetchColumn();
    }

    public function countReplies(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM urgent_replies')->fetchColumn();
    }
}
