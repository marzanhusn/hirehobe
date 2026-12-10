<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');

function env_value(string $key, string $default): string
{
    $v = getenv($key);
    return ($v !== false && $v !== '') ? $v : $default;
}

define('APP_DEBUG', env_value('APP_DEBUG', '0') === '1');
define('DB_HOST', env_value('DB_HOST', 'localhost'));
define('DB_PORT', env_value('DB_PORT', '3306'));
define('DB_NAME', env_value('DB_NAME', 'hirehobe'));
define('DB_USER', env_value('DB_USER', 'root'));
define('DB_PASS', env_value('DB_PASS', ''));
define('GOOGLE_CLIENT_ID', env_value('GOOGLE_CLIENT_ID', '73489199026-mge4c3a8vh7ukccsnv3dp40co10flmkn.apps.googleusercontent.com'));

const BASE_URL          = '/hirehobe';
const UPLOAD_DIR        = __DIR__ . '/../uploads/';
const MAX_UPLOAD        = 2 * 1024 * 1024;
const UPLOAD_AVATAR_DIR = UPLOAD_DIR . 'avatars/';
const UPLOAD_AVATAR_URL = 'uploads/avatars/';
const UPLOAD_CERT_DIR   = UPLOAD_DIR . 'certifications/';
const UPLOAD_CERT_URL   = 'uploads/certifications/';

const SERVICE_CATEGORIES = [
    'Plumbing',
    'Electrical',
    'Tutoring',
    'Cleaning',
    'Appliance Repair',
    'Carpentry',
    'Delivery',
    'Other',
];

const BOOKING_SLOTS = [
    '09:00 - 11:00',
    '11:00 - 13:00',
    '14:00 - 16:00',
    '16:00 - 18:00',
    '18:00 - 20:00',
];

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

ini_set('display_errors', APP_DEBUG ? '1' : '0');

require_once __DIR__ . '/../includes/security.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    exit(APP_DEBUG ? htmlspecialchars((string) $e) : 'Something went wrong. Please try again.');
});
