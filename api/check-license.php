<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'status'  => 'invalid',
        'message' => 'Method not allowed'
    ]);
    exit;
}

$license_key = sanitize($_POST['license_key'] ?? '');
$domain      = sanitize($_POST['domain'] ?? '');

if ($license_key === '') {
    http_response_code(400);
    echo json_encode([
        'status'  => 'invalid',
        'message' => 'ไม่พบ License Key'
    ]);
    exit;
}

try {
    $pdo = db_connect();

    $stmt = $pdo->prepare("
        SELECT * FROM licenses 
        WHERE license_key = ? 
        LIMIT 1
    ");
    $stmt->execute([$license_key]);
    $license = $stmt->fetch();

    if (!$license) {
        echo json_encode([
            'status'  => 'invalid',
            'message' => 'ไม่พบ License Key นี้ในระบบ'
        ]);
        exit;
    }

    if ($license['status'] === 'revoked') {
        echo json_encode([
            'status'  => 'revoked',
            'message' => 'License Key นี้ถูกยกเลิกแล้ว'
        ]);
        exit;
    }

    if ($domain !== '' && empty($license['domain'])) {
        $stmt = $pdo->prepare("
            UPDATE licenses 
            SET domain = ?, activated_at = NOW() 
            WHERE license_key = ?
        ");
        $stmt->execute([$domain, $license_key]);
    }

    echo json_encode([
        'status'  => 'active',
        'message' => 'License Key ถูกต้อง ปลดล็อกสำเร็จ',
        'email'   => $license['email'],
        'domain'  => $license['domain'] ?? $domain
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'เกิดข้อผิดพลาดในระบบ'
    ]);
}