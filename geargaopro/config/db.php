<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ปรับค่าต่อไปนี้ตามการตั้งค่า MySQL ของคุณ
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'geargaopro');
define('DB_USER', 'root');
define('DB_PASS', '');

define('BASE_URL', 'http://localhost/geargaopro');

define('MONEYSPACE_SECRET', 'YOUR_MONEYSPACE_SECRET_HERE');

define('ADMIN_USERNAME', 'admin');
define('ADMIN_PASSWORD', 'gearGAO123');

define('ALLOWED_CORS_ORIGINS', [
    'https://geargaopro.com',
    'http://localhost',
    'http://127.0.0.1',
]);

function db_connect(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function sanitize(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function json_response(array $payload, int $statusCode = 200): void
{
    header('Content-Type: application/json; charset=UTF-8');
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function allow_cors(): void
{
    if (!empty($_SERVER['HTTP_ORIGIN'])) {
        $origin = $_SERVER['HTTP_ORIGIN'];
        if (in_array($origin, ALLOWED_CORS_ORIGINS, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }
    }
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
}

function validate_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function generate_random_string(int $length = 8): string
{
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $result = '';
    for ($i = 0; $i < $length; $i++) {
        $result .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $result;
}

function generate_license_key(): string
{
    return 'GEARGAO-PRO-' . generate_random_string(8);
}

function log_event(string $type, string $message): void
{
    $directory = __DIR__ . '/../logs';
    if (!is_dir($directory)) {
        mkdir($directory, 0777, true);
    }
    $file = $directory . '/' . preg_replace('/[^a-z0-9_\-\.]/i', '_', $type) . '.log';
    $entry = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
    file_put_contents($file, $entry, FILE_APPEND | LOCK_EX);
}

function send_email(string $to, string $subject, string $body): bool
{
    $headers = "From: no-reply@geargaopro.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    $sent = false;
    if (function_exists('mail')) {
        $sent = mail($to, $subject, $body, $headers);
    }

    if (!$sent) {
        log_event('email', sprintf('To=%s | Subject=%s | Body=%s', $to, $subject, $body));
    }

    return $sent;
}
