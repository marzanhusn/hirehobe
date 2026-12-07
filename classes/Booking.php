<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

// Handles bookings, slot lookups, earnings, and double-booking prevention
class Booking {
    private PDO $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function create(int $serviceId, int $seekerId, string $date, string $slot, string $notes = ''): array {
 
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) {
            return ['ok' => false, 'error' => 'Please choose today or a future date.'];
        }
        if (!in_array($slot, BOOKING_SLOTS, true)) {
            return ['ok' => false, 'error' => 'Please choose a valid time slot.'];
        }

        try {
            $this->db->beginTransaction();

       
            $serviceStmt = $this->db->prepare('SELECT helper_id, status FROM services WHERE id = ? FOR UPDATE');
            $serviceStmt->execute([$serviceId]);
            $serviceRow = $serviceStmt->fetch();

            if (!$serviceRow) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Service does not exist.'];
            }
            $helperId = (int)$serviceRow['helper_id'];
            if ($helperId === $seekerId) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'You cannot book your own service listing.'];
            }
            if ($serviceRow['status'] === 'busy') {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'This helper is currently busy and unavailable.'];
            }

            $checkService = $this->db->prepare(
                "SELECT id FROM bookings WHERE service_id = ? AND booking_date = ? AND time_slot = ? AND status IN ('pending', 'confirmed')"
            );
            $checkService->execute([$serviceId, $date, $slot]);
            if ($checkService->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Double-booking prevented: this date and time slot is already reserved.'];
            }

            $checkHelper = $this->db->prepare(
                "SELECT b.id FROM bookings b JOIN services s ON b.service_id = s.id
                 WHERE s.helper_id = ? AND b.booking_date = ? AND b.time_slot = ? AND b.status IN ('pending', 'confirmed')"
            );
            $checkHelper->execute([$helperId, $date, $slot]);
            if ($checkHelper->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'This helper already has another active booking in that time slot.'];
            }

            $checkSeeker = $this->db->prepare(
                "SELECT id FROM bookings WHERE seeker_id = ? AND booking_date = ? AND time_slot = ? AND status IN ('pending', 'confirmed')"
            );
            $checkSeeker->execute([$seekerId, $date, $slot]);
            if ($checkSeeker->fetch()) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'You already have an active booking during that date and time slot.'];
            }

        
            $this->db->prepare(
                "DELETE FROM bookings WHERE service_id = ? AND booking_date = ? AND time_slot = ? AND status = 'cancelled'"
            )->execute([$serviceId, $date, $slot]);

            $notesValue = ($notes !== '') ? $notes : null;
            $insertStmt = $this->db->prepare(
                "INSERT INTO bookings (service_id, seeker_id, booking_date, time_slot, notes, status)
                 VALUES (?, ?, ?, ?, ?, 'pending')"
            );
            $insertStmt->execute([$serviceId, $seekerId, $date, $slot, $notesValue]);
            $bookingId = (int)$this->db->lastInsertId();

            $this->db->commit();
            return ['ok' => true, 'id' => $bookingId];
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
      
            if ($e->getCode() === '23000') {
                return ['ok' => false, 'error' => 'Double-booking prevented: that slot was just taken.'];
            }
            throw $e;
        }
    }

    public function getBookedSlots(int $serviceId, string $date): array {
        $serviceStmt = $this->db->prepare('SELECT helper_id FROM services WHERE id = ?');
        $serviceStmt->execute([$serviceId]);
        $helperId = $serviceStmt->fetchColumn();
        if (!$helperId) {
            return [];
        }

        $stmt = $this->db->prepare(
            "SELECT DISTINCT b.time_slot FROM bookings b JOIN services s ON b.service_id = s.id
             WHERE (b.service_id = ? OR s.helper_id = ?) AND b.booking_date = ? AND b.status IN ('pending', 'confirmed')"
        );
        $stmt->execute([$serviceId, (int)$helperId, $date]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function forSeeker(int $seekerId): array {
        $stmt = $this->db->prepare(
            'SELECT b.*, s.title AS service_title, s.price, u.full_name AS helper_name
             FROM bookings b JOIN services s ON b.service_id = s.id JOIN users u ON s.helper_id = u.id
             WHERE b.seeker_id = ? ORDER BY b.created_at DESC'
        );
        $stmt->execute([$seekerId]);
        return $stmt->fetchAll();
    }

    public function forHelper(int $helperId): array {
        $stmt = $this->db->prepare(
            'SELECT b.*, s.title AS service_title, s.price, u.full_name AS seeker_name
             FROM bookings b JOIN services s ON b.service_id = s.id JOIN users u ON b.seeker_id = u.id
             WHERE s.helper_id = ? ORDER BY b.created_at DESC'
        );
        $stmt->execute([$helperId]);
        return $stmt->fetchAll();
    }

    public function allBookings(): array {
        return $this->db->query(
            'SELECT b.*, s.title AS service_title, s.price, seeker.full_name AS seeker_name, helper.full_name AS helper_name
             FROM bookings b JOIN services s ON b.service_id = s.id
             JOIN users seeker ON b.seeker_id = seeker.id JOIN users helper ON s.helper_id = helper.id
             ORDER BY b.created_at DESC LIMIT 50'
        )->fetchAll();
    }

    public function helperEarnings(int $helperId): array {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(s.price), 0) AS total_earned, COUNT(b.id) AS completed_jobs
             FROM bookings b JOIN services s ON b.service_id = s.id
             WHERE s.helper_id = ? AND b.status = 'completed'"
        );
        $stmt->execute([$helperId]);
        $row = $stmt->fetch();
        return [
            'total_earned'   => $row ? (float)$row['total_earned'] : 0.0,
            'completed_jobs' => $row ? (int)$row['completed_jobs'] : 0,
        ];
    }

    public function updateStatus(int $bookingId, string $newStatus, int $userId, string $role): bool {
        if (!in_array($newStatus, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            return false;
        }
        if ($role === 'admin') {
            return $this->db->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$newStatus, $bookingId]);
        }
        if ($role === 'helper') {
            return $this->db->prepare(
                'UPDATE bookings b JOIN services s ON b.service_id = s.id SET b.status = ? WHERE b.id = ? AND s.helper_id = ?'
            )->execute([$newStatus, $bookingId, $userId]);
        }
        if ($role === 'seeker' && $newStatus === 'cancelled') {
            return $this->db->prepare(
                "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND seeker_id = ? AND status = 'pending'"
            )->execute([$bookingId, $userId]);
        }
        return false;
    }

    public function statusBreakdown(): array {
        return $this->db->query('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY status')->fetchAll();
    }
}
