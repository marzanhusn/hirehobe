<?php
declare(strict_types=1);
class Service { 
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function search(
        string $keyword = '',
        string $category = '',
        string $status = '',
        int $page = 1,
        int $perPage = 6
    ): array {
        $conditions = [];
        $params = [];

        if ($keyword !== '') {
            $conditions[] = '(s.title LIKE ? OR s.description LIKE ? OR u.full_name LIKE ? OR s.category LIKE ? OR u.area LIKE ?)';
            $like = '%' . $keyword . '%';
            for ($i = 0; $i < 5; $i++) {
                $params[] = $like;
            }
        }
        if ($category !== '') {
            $conditions[] = 's.category = ?';
            $params[] = $category;
        }
        if ($status === 'available' || $status === 'busy') {
            $conditions[] = 's.status = ?';
            $params[] = $status;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) FROM services s JOIN users u ON s.helper_id = u.id {$whereClause}");
        $countStmt->execute($params);
        $totalItems = (int)$countStmt->fetchColumn();

        $totalPages  = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = min(max(1, $page), $totalPages);
        $offset      = ($currentPage - 1) * $perPage;

        $sql = "SELECT s.*, u.full_name AS helper_name, u.area AS helper_area,
                       u.phone AS helper_phone, u.is_verified AS helper_verified,
                       COALESCE(rv.avg_rating, 0) AS avg_rating,
                       COALESCE(rv.review_count, 0) AS review_count
                FROM services s
                JOIN users u ON s.helper_id = u.id
                LEFT JOIN (
                    SELECT service_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews GROUP BY service_id
                ) rv ON rv.service_id = s.id
                {$whereClause}
                ORDER BY s.id ASC
                LIMIT ? OFFSET ?";

        $stmt = $this->db->prepare($sql);
        $index = 1;
        foreach ($params as $value) {
            $stmt->bindValue($index++, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue($index++, $perPage, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $totalItems, 'pages' => $totalPages, 'page' => $currentPage];
    }

    public function find(int $serviceId): ?array {
        $sql = 'SELECT s.*, u.full_name AS helper_name, u.phone AS helper_phone,
                       u.area AS helper_area, u.is_verified AS helper_verified,
                       COALESCE(rv.avg_rating, 0) AS avg_rating,
                       COALESCE(rv.review_count, 0) AS review_count
                FROM services s
                JOIN users u ON s.helper_id = u.id
                LEFT JOIN (
                    SELECT service_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
                    FROM reviews GROUP BY service_id
                ) rv ON rv.service_id = s.id
                WHERE s.id = ?';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$serviceId]);
        $row = $stmt->fetch();
        return $row ? $row : null;
    }

    public function byHelper(int $helperId): array {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE helper_id = ? ORDER BY created_at DESC');
        $stmt->execute([$helperId]);
        return $stmt->fetchAll();
    }

    public function create(
        int $helperId,
        string $title,
        string $category,
        string $description,
        float $price,
        string $status = 'available',
        ?string $certPath = null
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO services (helper_id, title, category, description, price, status, certification_path)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$helperId, $title, $category, $description, $price, $status, $certPath]);
        return (int)$this->db->lastInsertId();
    }

    public function update(
        int $serviceId,
        int $helperId,
        string $title,
        string $category,
        string $description,
        float $price,
        string $status,
        ?string $certPath = null
    ): bool {
        if ($certPath !== null) {
            $stmt = $this->db->prepare(
                'UPDATE services SET title = ?, category = ?, description = ?, price = ?, status = ?, certification_path = ?
                 WHERE id = ? AND helper_id = ?'
            );
            return $stmt->execute([$title, $category, $description, $price, $status, $certPath, $serviceId, $helperId]);
        }

        $stmt = $this->db->prepare(
            'UPDATE services SET title = ?, category = ?, description = ?, price = ?, status = ?
             WHERE id = ? AND helper_id = ?'
        );
        return $stmt->execute([$title, $category, $description, $price, $status, $serviceId, $helperId]);
    }

    public function toggleStatus(int $serviceId, int $userId, bool $isAdmin = false): ?string {
        $stmt = $this->db->prepare('SELECT helper_id, status FROM services WHERE id = ?');
        $stmt->execute([$serviceId]);
        $row = $stmt->fetch();

        if (!$row || (!$isAdmin && (int)$row['helper_id'] !== $userId)) {
            return null;
        }

        $nextStatus = ($row['status'] === 'available') ? 'busy' : 'available';
        $this->db->prepare('UPDATE services SET status = ? WHERE id = ?')->execute([$nextStatus, $serviceId]);
        return $nextStatus;
    }

    public function delete(int $serviceId, int $userId, bool $isAdmin = false): bool {
        if ($isAdmin) {
            return $this->db->prepare('DELETE FROM services WHERE id = ?')->execute([$serviceId]);
        }
        return $this->db->prepare('DELETE FROM services WHERE id = ? AND helper_id = ?')->execute([$serviceId, $userId]);
    }

    public function categories(): array {
        return $this->db->query('SELECT DISTINCT category FROM services ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countAll(): int {
        return (int)$this->db->query('SELECT COUNT(*) FROM services')->fetchColumn();
    }

    public function categoryBreakdown(): array {
        return $this->db->query('SELECT category, COUNT(*) AS total FROM services GROUP BY category ORDER BY total DESC')->fetchAll();
    }
}
