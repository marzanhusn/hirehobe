<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../classes/UrgentHire.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$user = current_user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please log in to send an urgent hire offer.', 'redirect' => 'login.php']);
    exit;
}

verify_csrf_json();

$requestId  = (int)($_POST['request_id'] ?? 0);
$message    = trim($_POST['message'] ?? '');
$offerInput = trim($_POST['offer_price'] ?? '');
$offerPrice = ($offerInput !== '' && (float)$offerInput > 0) ? (float)$offerInput : null;

if ($requestId <= 0 || mb_strlen($message) < 3 || mb_strlen($message) > 250) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Offer message must be between 3 and 250 characters.']);
    exit;
}

try {
    $urgentRepo = new UrgentHire(Database::getConnection());
    $result     = $urgentRepo->addReply($requestId, (int)$user['id'], $message, $offerPrice);

    if (!$result['ok']) {
        http_response_code(422);
        echo json_encode($result);
        exit;
    }

    echo json_encode([
        'ok'          => true,
        'author'      => e($user['full_name']),
        'offer_price' => $offerPrice !== null ? number_format($offerPrice, 0) : '',
        'message'     => e($message),
        'count'       => $result['count'],
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to send your offer. Please try again.']);
}
