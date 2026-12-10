<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/security.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

verify_csrf();

$credential = trim((string)($_POST['credential'] ?? ''));
$requestedRole = ($_POST['role'] ?? 'seeker') === 'helper' ? 'helper' : 'seeker';

if ($credential === '' || GOOGLE_CLIENT_ID === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing Google sign-in token.']);
    exit;
}

$verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($credential);
$context   = stream_context_create([
    'http' => [
        'method'  => 'GET',
        'timeout' => 8,
    ],
]);

$rawResponse = @file_get_contents($verifyUrl, false, $context);
if ($rawResponse === false) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Could not verify token with Google.']);
    exit;
}

$payload = json_decode($rawResponse, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid response from Google.']);
    exit;
}

$aud           = (string)($payload['aud'] ?? '');
$email         = strtolower(trim((string)($payload['email'] ?? '')));
$emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
$fullName      = trim((string)($payload['name'] ?? ''));

if ($aud !== GOOGLE_CLIENT_ID || !$emailVerified || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Google account verification failed.']);
    exit;
}

if ($fullName === '') {
    $fullName = strstr($email, '@', true) ?: 'HireHobe User';
}

$db   = Database::getConnection();
$stmt = $db->prepare(
    'SELECT id, full_name, email, role, phone, area, avatar_path, is_verified
     FROM users
     WHERE email = :email
     LIMIT 1'
);
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    $randomHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
    $insert = $db->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, is_verified)
         VALUES (:full_name, :email, :password_hash, :role, 1)'
    );
    $insert->execute([
        ':full_name'     => mb_substr($fullName, 0, 100),
        ':email'         => $email,
        ':password_hash' => $randomHash,
        ':role'          => $requestedRole,
    ]);

    $newId = (int)$db->lastInsertId();
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'          => (int)$user['id'],
    'full_name'   => $user['full_name'],
    'email'       => $user['email'],
    'role'        => $user['role'],
    'phone'       => $user['phone'],
    'area'        => $user['area'],
    'avatar_path' => $user['avatar_path'],
    'is_verified' => (int)$user['is_verified'],
];

set_flash('Welcome, ' . $user['full_name'] . '.', 'success');
echo json_encode(['ok' => true, 'redirect' => 'dashboard.php']);
