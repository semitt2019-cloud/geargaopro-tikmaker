<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . url('index.php'));
    exit;
}

$paymentId = isset($_POST['payment_id']) ? (int)$_POST['payment_id'] : 0;
$simulate = isset($_POST['simulate']);

if ($paymentId <= 0) {
    set_flash('error', 'ไม่พบรหัสคำสั่งชำระเงินที่ถูกต้อง');
    header('Location: ' . url('checkout.php'));
    exit;
}

try {
    $pdo = db_connect();
    $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $paymentId]);
    $payment = $stmt->fetch();

    if (!$payment) {
        set_flash('error', 'ไม่พบข้อมูลคำสั่งชำระเงิน');
        header('Location: ' . url('checkout.php'));
        exit;
    }

    if ($payment['status'] !== 'Pending') {
        set_flash('error', 'รายการนี้ไม่สามารถจำลองการชำระเงินได้ เนื่องจากสถานะไม่ใช่ Pending');
        header('Location: ' . url('checkout.php'));
        exit;
    }

    $paymentReference = 'SIMULATED-' . time();
    $pdo->prepare('UPDATE payments SET status = :status, payment_reference = :payment_reference, updated_at = NOW() WHERE id = :id')
        ->execute(['status' => 'Paid', 'payment_reference' => $paymentReference, 'id' => $paymentId]);

    $email = $payment['user_email'];
    $serviceType = $payment['service_type'];
    $notification = [];

    if (stripos($serviceType, 'คีย์ปลั๊กอิน') !== false || stripos($serviceType, 'Plugin') !== false) {
        $licenseKey = strtoupper(bin2hex(random_bytes(10)));
        $expirationDate = date('Y-m-d', strtotime('+1 year'));

        $stmt = $pdo->prepare('INSERT INTO licenses (license_key, user_email, purchase_date, expired_date, status, service_type, amount) VALUES (:license_key, :user_email, NOW(), :expired_date, :status, :service_type, :amount)');
        $stmt->execute([
            'license_key' => $licenseKey,
            'user_email' => $email,
            'expired_date' => $expirationDate,
            'status' => 'Active',
            'service_type' => $serviceType,
            'amount' => $payment['amount'],
        ]);

        $notification[] = "สร้าง License Key ใหม่: {$licenseKey} (หมดอายุ {$expirationDate})";
    }

    if (stripos($serviceType, 'ลิงก์สั้น') !== false || stripos($serviceType, 'Short URL') !== false) {
        $expirationDate = date('Y-m-d H:i:s', strtotime('+1 year'));
        $stmt = $pdo->prepare('UPDATE short_urls SET expired_at = :expired_at, status = :status WHERE user_email = :email');
        $stmt->execute(['expired_at' => $expirationDate, 'status' => 'Active', 'email' => $email]);
        $updatedRows = $stmt->rowCount();

        if ($updatedRows === 0) {
            $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            $stmt = $pdo->prepare('INSERT INTO short_urls (long_url, short_code, user_email, created_at, expired_at, clicks, status) VALUES (:long_url, :short_code, :user_email, NOW(), :expired_at, 0, :status)');
            $stmt->execute([
                'long_url' => 'https://geargaopro.com',
                'short_code' => $code,
                'user_email' => $email,
                'expired_at' => $expirationDate,
                'status' => 'Active',
            ]);
            $notification[] = "ปรับอายุลิงก์สั้นสำเร็จ และสร้างตัวอย่างลิงก์สั้นใหม่";
        } else {
            $notification[] = "ปรับอายุลิงก์สั้นให้เป็น 1 ปีเรียบร้อยแล้ว";
        }
    }

    $notification[] = "สถานะการชำระเงิน: Paid";
    $notification[] = "หมายเลขอ้างอิง: {$paymentReference}";

    $emailBody = "สวัสดี,\n\nเราได้รับการชำระเงินเรียบร้อยแล้วสำหรับบริการ: {$serviceType}\n\n";
    $emailBody .= implode("\n", $notification);
    $emailBody .= "\n\nขอบคุณที่ใช้บริการ GearGaoPro";

    send_email($email, 'ยืนยันการชำระเงิน GearGaoPro', $emailBody);
    set_flash('success', 'จำลองการชำระเงินสำเร็จแล้ว ระบบอัปเดตข้อมูลและส่งอีเมลแจ้งเตือนไปยังลูกค้าเรียบร้อย');

    header('Location: ' . url('checkout.php'));
    exit;
} catch (PDOException $e) {
    log_event('webhook_errors', $e->getMessage());
    set_flash('error', 'เกิดข้อผิดพลาดในการประมวลผล webhook โปรดลองใหม่');
    header('Location: ' . url('checkout.php'));
    exit;
}
