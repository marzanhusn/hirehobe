<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    $https = !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . ltrim($path, '/'));
    exit;
}

function set_flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $message];
}

function get_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function current_user(): ?array
{
    $u = $_SESSION['user'] ?? null;
    return is_array($u) ? $u : null;
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        set_flash('Please log in to continue.', 'danger');
        header('Location: login.php');
        exit;
    }
    return $u;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(bool $json = false): void
{
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (is_string($sent) && hash_equals(csrf_token(), $sent)) {
        return;
    }
    if ($json) {
        json_response(['ok' => false, 'error' => 'Security token expired. Refresh the page.'], 419);
    }
    http_response_code(419);
    exit('Invalid or missing security token. Go back, refresh and try again.');
}

function verify_csrf_json(): void
{
    verify_csrf(true);
}

function store_uploaded_file(array $file, array $allowed, string $dir, string $urlBase, string $prefix = 'file'): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        return ['ok' => false, 'error' => 'Please choose a file to upload.'];
    }
    if ((int) $file['size'] > MAX_UPLOAD) {
        return ['ok' => false, 'error' => 'The file must be 2 MB or smaller.'];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
    if ($finfo) {
        finfo_close($finfo);
    }
    if ($mime === false || !isset($allowed[$mime])) {
        return ['ok' => false, 'error' => 'Unsupported file type.'];
    }

    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        return ['ok' => false, 'error' => 'Upload folder is not writable.'];
    }

    $safePrefix = preg_replace('/[^a-z0-9_]/i', '', $prefix);
    $name = ($safePrefix !== '' ? $safePrefix . '_' : '') . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];

    if (!move_uploaded_file($file['tmp_name'], rtrim($dir, '/') . '/' . $name)) {
        return ['ok' => false, 'error' => 'Could not save the file (check folder permissions).'];
    }

    return ['ok' => true, 'path' => rtrim($urlBase, '/') . '/' . $name];
}

function rating_stars(float $rating): string
{
    $full = (int) round($rating);
    return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
}
