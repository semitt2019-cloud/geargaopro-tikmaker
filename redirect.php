<?php
require_once __DIR__ . '/config.php';

$code = sanitize($_GET['c'] ?? '');
$error = null;
$redirectUrl = null;

if ($code === '') {
    $error = 'ไม่พบลิงก์สั้นที่ต้องการ';
} else {
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT * FROM short_urls WHERE short_code = :code LIMIT 1');
        $stmt->execute(['code' => $code]);
        $link = $stmt->fetch();

        if (!$link) {
            $error = 'ลิงก์สั้นไม่ถูกต้องหรือถูกลบแล้ว';
        } else {
            $expiredAt = $link['expired_at'];
            $status = $link['status'];
            $now = date('Y-m-d H:i:s');

            if ($expiredAt !== null && $now > $expiredAt) {
                $pdo->prepare('UPDATE short_urls SET status = :status WHERE id = :id')
                    ->execute(['status' => 'Expired', 'id' => $link['id']]);
                $error = 'ลิงก์สั้นหมดอายุแล้ว';
            } else {
                $redirectUrl = $link['long_url'];
                if (!preg_match('#^https?://#i', $redirectUrl)) {
                    $redirectUrl = 'https://' . ltrim($redirectUrl, '/');
                }
                $pdo->prepare('UPDATE short_urls SET clicks = clicks + 1 WHERE id = :id')->execute(['id' => $link['id']]);
            }
        }
    } catch (PDOException $e) {
        $error = 'เกิดข้อผิดพลาดในการค้นหาลิงก์';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redirecting | geargaopro.com</title>
    <?php if ($redirectUrl): ?>
        <meta http-equiv="refresh" content="5;url=<?= sanitize($redirectUrl) ?>">
    <?php endif; ?>
    <style>
        body { margin: 0; font-family: 'Noto Sans Thai', Arial, sans-serif; background: #f8fafc; color: #111827; display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .box { background: #fff; border-radius: 20px; padding: 30px; max-width: 560px; width: 100%; box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08); }
        .button { display: inline-block; margin-top: 18px; background: #2563eb; color: #fff; padding: 12px 20px; border-radius: 999px; text-decoration: none; }
        .ad-slot { margin-top: 28px; padding: 20px; border: 1px dashed #9ca3af; border-radius: 16px; background: #f8fafc; }
    </style>
</head>
<body>
    <div class="box">
        <?php if ($error): ?>
            <h1>ไม่สามารถไปยังลิงก์ปลายทางได้</h1>
            <p><?= sanitize($error) ?></p>
            <p><a class="button" href="<?= url('short-url.php') ?>">กลับไปยังหน้าบริการ Short URL</a></p>
        <?php else: ?>
            <h1>กำลังพาไปยังลิงก์ปลายทาง</h1>
            <p>กรุณารอสักครู่ ระบบจะพาคุณไปยังปลายทางภายใน 5 วินาที</p>
            <p>หากไม่เปลี่ยนทางอัตโนมัติ <a href="<?= sanitize($redirectUrl) ?>">คลิกที่นี่</a></p>
            <div class="ad-slot">
                <!-- Ad Slot: วางโค้ด Google AdSense หรือโฆษณาอื่นๆ ที่นี่ -->
                <p style="margin:0;">โฆษณา / AdSense จะอยู่ที่ส่วนนี้ในอนาคต</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
