<?php
declare(strict_types=1);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/service_grid.php';
require_once __DIR__ . '/../classes/Service.php';

header('Content-Type: application/json; charset=utf-8');

$keyword  = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$status   = trim($_GET['status'] ?? '');
$page     = max(1, (int)($_GET['page'] ?? 1));

try {
    $serviceRepo = new Service(Database::getConnection());
    $result      = $serviceRepo->search($keyword, $category, $status, $page, 6);

    ob_start();
    render_service_grid($result, $keyword, $category, $status);
    $html = ob_get_clean();

    echo json_encode(['ok' => true, 'total' => $result['total'], 'page' => $result['page'], 'pages' => $result['pages'], 'html' => $html]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to load services right now.']);
}
