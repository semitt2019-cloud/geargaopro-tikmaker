<?php
require_once __DIR__ . '/../config.php';

$ref   = sanitize($_GET['ref']   ?? '');
$token = sanitize($_GET['token'] ?? '');

if (!$ref || !$token || md5(ADMIN_EMAIL . $ref . 'su2026') !== $token) {
    http_response_code(403);
    echo '<h2 style="color:red;font-family:sans-serif;">❌ Unauthorized — token ไม่ถูกต้อง</h2>';
    exit;
}

try {
    $pdo  = db_connect();
    $stmt = $pdo->prepare("SELECT * FROM short_url_plans WHERE payment_ref=? LIMIT 1");
    $stmt->execute([$ref]);
    $row  = $stmt->fetch();

    if (!$row) {
        echo '<h2 style="color:red;font-family:sans-serif;">❌ ไม่พบรายการ Ref: ' . htmlspecialchars($ref) . '</h2>';
        exit;
    }

    if ($row['status'] === 'active') {
        echo '<div style="font-family:sans-serif;padding:40px;">
            <h2 style="color:green;">✅ อนุมัติแล้ว</h2>
            <p>Ref: <strong>' . htmlspecialchars($ref) . '</strong></p>
            <p>อีเมล: ' . htmlspecialchars($row['email']) . '</p>
            <p>แผน: ' . htmlspecialchars($row['plan']) . '</p>
            <p>อนุมัติเมื่อ: ' . htmlspecialchars($row['activated_at']) . '</p>
        </div>';
        exit;
    }

    $pdo->prepare("UPDATE short_url_plans SET status='active', activated_at=NOW() WHERE payment_ref=?")
        ->execute([$ref]);

    $email    = $row['email'];
    $planName = $row['plan'] === 'lifetime' ? 'ตลอดชีพ (ไม่มีหมดอายุ)' : 'รายปี (1 ปีเต็ม)';
    $body = "สวัสดีครับ\n\nการชำระเงินของคุณได้รับการยืนยันแล้ว!\n\n"
          . "แผน: Short URL {$planName}\nRef: {$ref}\n\n"
          . "ใช้งานได้เลยที่:\n" . SITE_URL . "/short-url.php\n\n"
          . "ขอบคุณครับ\nทีมงาน GearGaoPro";
    @mail($email, '[GearGaoPro] ยืนยันการชำระเงิน Short URL — ' . $planName, $body, 'From: noreply@geargaopro.com');

    echo '<div style="font-family:sans-serif;padding:40px;background:#f9f9f9;">
        <h2 style="color:green;">✅ อนุมัติสำเร็จ!</h2>
        <table style="border-collapse:collapse;margin-top:16px;">
            <tr><td style="padding:6px 16px 6px 0;color:#666;">Ref</td><td><strong>' . htmlspecialchars($ref) . '</strong></td></tr>
            <tr><td style="padding:6px 16px 6px 0;color:#666;">อีเมลลูกค้า</td><td>' . htmlspecialchars($email) . '</td></tr>
            <tr><td style="padding:6px 16px 6px 0;color:#666;">แผน</td><td>' . htmlspecialchars($row['plan']) . '</td></tr>
            <tr><td style="padding:6px 16px 6px 0;color:#666;">จำนวนเงิน</td><td>฿' . htmlspecialchars((string)$row['amount']) . '</td></tr>
        </table>
        <p style="margin-top:20px;color:#555;">ส่งอีเมลแจ้งลูกค้าแล้ว</p>
    </div>';

} catch (PDOException $e) {
    echo '<h2 style="color:red;font-family:sans-serif;">Error: ' . htmlspecialchars($e->getMessage()) . '</h2>';
}
