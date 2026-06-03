<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['status' => 'error', 'message' => 'Method not allowed'], 405);
}

$secret = $_SERVER['HTTP_X_MONEYSPACE_SECRET'] ?? $_POST['secret'] ?? '';
if ($secret !== MONEYSPACE_SECRET) {
    log_event('moneyspace_webhook', 'Invalid secret key attempt');
    json_response(['status' => 'error', 'message' => 'Unauthorized'], 403);
}

$body = file_get_contents('php://input');
$data = json_decode($body, true);
if (!is_array($data)) {
    $data = $_POST;
}

$email = trim((string)($data['email'] ?? ''));
$domain = trim((string)($data['domain'] ?? ''));

if (!validate_email($email)) {
    json_response(['status' => 'error', 'message' => 'Invalid email address'], 400);
}

$licenseKey = generate_license_key();

try {
    $pdo = db_connect();
    $stmt = $pdo->prepare('INSERT INTO licenses (license_key, email, status, created_at, activated_at, domain) VALUES (:license_key, :email, :status, NOW(), NULL, :domain)');
    $stmt->execute([
        'license_key' => $licenseKey,
        'email' => $email,
        'status' => 'active',
        'domain' => $domain,
    ]);

    $dashboardUrl = rtrim(BASE_URL, '/') . '/customer/dashboard.php';
    $subject = 'GEARGAO Affiliate: อีเมลแจ้งสิทธิ์ใช้งานและ License Key';
    $message = "สวัสดีค่ะ/ครับ\n\nขอบคุณที่ซื้อ GEARGAO Affiliate\n\nLicense Key ของคุณคือ:\n{$licenseKey}\n\nสามารถเข้าใช้งานหน้า Dashboard ได้ที่:\n{$dashboardUrl}\n\nหากคุณมีคำถามเพิ่มเติม กรุณาติดต่อทีมงาน\n";

    $emailSent = send_email($email, $subject, $message);
    if (!$emailSent) {
        log_event('moneyspace_webhook', 'Failed to send email for ' . $email);
    }

    json_response(['status' => 'success', 'license_key' => $licenseKey, 'email_sent' => $emailSent]);
} catch (Throwable $exception) {
    log_event('moneyspace_webhook', $exception->getMessage());
    json_response(['status' => 'error', 'message' => 'Cannot create license'], 500);
}
