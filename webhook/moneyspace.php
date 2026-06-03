<?php
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed']);
    exit;
}

$email       = sanitize($_POST['email'] ?? '');
$amount      = (float)($_POST['amount'] ?? 0);
$payment_ref = sanitize($_POST['payment_ref'] ?? '');
$order_id    = (int)($_POST['order_id'] ?? 0);

if ($email === '' || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน']);
    exit;
}

try {
    $pdo = db_connect();

    $license_key = 'GEARGAO-PRO-' . strtoupper(bin2hex(random_bytes(6)));

    $stmt = $pdo->prepare("
        INSERT INTO licenses (license_key, email, status, created_at) 
        VALUES (?, ?, 'active', NOW())
    ");
    $stmt->execute([$license_key, $email]);

    if ($order_id > 0) {
        $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
        $stmt->execute([$order_id]);
    }

    $subject = 'License Key GearGaoPro Pro ของคุณ';
    $body  = "สวัสดีครับ\n\n";
    $body .= "ขอบคุณที่ซื้อ GearGaoPro Pro\n\n";
    $body .= "License Key ของคุณคือ:\n";
    $body .= $license_key . "\n\n";
    $body .= "เข้าดูคีย์ได้ที่:\n";
    $body .= "https://geargaopro.com/customer/dashboard.php\n\n";
    $body .= "วิธีใช้งาน:\n";
    $body .= "1. ติดตั้งปลั๊กอิน GearGaoAffiliate บนเว็บ WordPress\n";
    $body .= "2. ไปที่เมนู GearGao Affiliate -> Dashboard\n";
    $body .= "3. กรอก License Key แล้วกดเปิดใช้งาน\n\n";
    $body .= "ขอบคุณครับ\nทีมงาน GearGaoPro";

    mail($email, $subject, $body, 'From: noreply@geargaopro.com');

    echo json_encode([
        'status'      => 'success',
        'message'     => 'สร้าง License Key สำเร็จ',
        'license_key' => $license_key
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
    ]);
}