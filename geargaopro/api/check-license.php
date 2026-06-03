<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
allow_cors();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['status' => 'invalid', 'message' => 'Only POST allowed'], 405);
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!is_array($data)) {
    $data = $_POST;
}

$licenseKey = trim((string)($data['license_key'] ?? ''));
$domain = trim((string)($data['domain'] ?? ''));

if ($licenseKey === '' || $domain === '') {
    json_response(['status' => 'invalid', 'message' => 'Missing license_key or domain'], 400);
}

if (!preg_match('/^[A-Z0-9\-]{10,}$/', $licenseKey) || strlen($domain) > 255) {
    json_response(['status' => 'invalid', 'message' => 'Invalid input format'], 400);
}

try {
    $pdo = db_connect();
    $stmt = $pdo->prepare('SELECT id, license_key, status, domain, activated_at FROM licenses WHERE license_key = :license_key LIMIT 1');
    $stmt->execute(['license_key' => $licenseKey]);
    $license = $stmt->fetch();

    if (!$license || strtolower($license['status']) !== 'active') {
        json_response(['status' => 'invalid']);
    }

    if ($license['domain'] !== '' && strcasecmp($license['domain'], $domain) !== 0) {
        json_response(['status' => 'invalid']);
    }

    if ($license['domain'] === '') {
        $update = $pdo->prepare('UPDATE licenses SET domain = :domain, activated_at = NOW() WHERE id = :id');
        $update->execute(['domain' => $domain, 'id' => $license['id']]);
    } elseif ($license['activated_at'] === null) {
        $update = $pdo->prepare('UPDATE licenses SET activated_at = NOW() WHERE id = :id');
        $update->execute(['id' => $license['id']]);
    }

    json_response(['status' => 'active']);
} catch (Throwable $exception) {
    log_event('api_check_license', $exception->getMessage());
    json_response(['status' => 'invalid']);
}
