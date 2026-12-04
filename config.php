<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Dhaka');

const BASE_URL = '/hirehobe_app';
const DB_HOST = 'localhost';
const DB_NAME = 'hirehobe';
const DB_USER = 'root';
const DB_PASS = '';
const UPLOAD_DIR = __DIR__ . '/../uploads/';
const MAX_UPLOAD = 2 * 1024 * 1024;

spl_autoload_register(function (string $class): void {
    $file = __DIR__ . '/../classes/' . $class . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require __DIR__ . '/../includes/security.php';

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    http_response_code(500);
    exit('Something went wrong. Please try again.');
});
