<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/Booking.php';

header('Content-Type: application/json; charset=utf-8');

$serviceId = (int)($_GET['service_id'] ?? 0);
$date      = trim($_GET['date'] ?? '');

if ($serviceId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Valid service_id and YYYY-MM-DD date are required.']);
    exit;
}

try {
    $bookingRepo = new Booking(Database::getConnection());
    echo json_encode(['ok' => true, 'date' => $date, 'booked' => $bookingRepo->getBookedSlots($serviceId, $date)]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not inspect slot availability.']);
}
