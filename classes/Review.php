<?php
declare(strict_types=1);

// Handles 1-5 star review
class Review {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function create(int $bookingId, int $seekerId, int $rating, string $comment = ''): array {
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'error' => 'Rating must be between 1 and 5 stars.'];
        }

        $stmt = $this->db->prepare(
            'SELECT b.id, b.service_id, b.seeker_id, b.status, s.helper_id
             FROM bookings b JOIN services s ON b.service_id = s.id WHERE b.id = ?'
        );
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch();

        if (!$booking || (int)$booking['seeker_id'] !== $seekerId) {
            return ['ok' => false, 'error' => 'Booking not found for your account.'];
        }
        if ($booking['status'] !== 'completed') {
            return ['ok' => false, 'error' => 'Only completed bookings can be reviewed.'];
        }

        $existsStmt = $this->db->prepare('SELECT id FROM reviews WHERE booking_id = ?');
        $existsStmt->execute([$bookingId]);
        if ($existsStmt->fetch()) {
            return ['ok' => false, 'error' => 'You have already reviewed this booking.'];
        }

        try {
            $insertStmt = $this->db->prepare(
                'INSERT INTO reviews (booking_id, service_id, seeker_id, helper_id, rating, comment) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insertStmt->execute([
                $bookingId,
                (int)$booking['service_id'],
                $seekerId,
                (int)$booking['helper_id'],
                $rating,
                ($comment !== '') ? $comment : null,
            ]);
            return ['ok' => true, 'id' => (int)$this->db->lastInsertId()];
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'This booking has already been reviewed.'];
            }
            throw $e;
        }
    }

    public function forService(int $serviceId): array {
        $stmt = $this->db->prepare(
            'SELECT r.*, u.full_name AS seeker_name, u.area AS seeker_area
             FROM reviews r JOIN users u ON r.seeker_id = u.id
             WHERE r.service_id = ? ORDER BY r.created_at DESC'
        );
        $stmt->execute([$serviceId]);
        return $stmt->fetchAll();
    }

    public function reviewedBookingIds(int $seekerId): array {
        $stmt = $this->db->prepare('SELECT booking_id FROM reviews WHERE seeker_id = ?');
        $stmt->execute([$seekerId]);
        $reviewed = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            $reviewed[(int)$id] = true;
        }
        return $reviewed;
    }
}
