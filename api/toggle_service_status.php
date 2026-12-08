<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/Service.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$user = current_user();
if ($user === null || !in_array($user['role'], ['helper', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Only helpers or admins can change service availability.']);
    exit;
}

verify_csrf_json();

$serviceId = (int)($_POST['service_id'] ?? 0);
if ($serviceId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid service ID.']);
    exit;
}

try {
    $serviceRepo = new Service(Database::getConnection());
    $newStatus   = $serviceRepo->toggleStatus($serviceId, (int)$user['id'], $user['role'] === 'admin');

    if ($newStatus === null) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'You are not authorized to update this service.']);
        exit;
    }

    echo json_encode(['ok' => true, 'status' => $newStatus]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to toggle status right now.']);
}
