<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$message = '';
$showForm = true;

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim((string)$_POST['email']);
    if (!validate_email($email)) {
        $message = 'กรุณากรอกอีเมลให้ถูกต้อง';
    } else {
        try {
            $pdo = db_connect();
            $licenseCheck = $pdo->prepare('SELECT COUNT(*) FROM licenses WHERE email = :email');
            $licenseCheck->execute(['email' => $email]);
            $count = (int)$licenseCheck->fetchColumn();

            if ($count === 0) {
                $message = 'ไม่พบอีเมลนี้ในระบบ กรุณาตรวจสอบอีกครั้ง';
            } else {
                $token = bin2hex(random_bytes(16));
                $stmt = $pdo->prepare('INSERT INTO login_tokens (email, token, expires_at, created_at, used) VALUES (:email, :token, DATE_ADD(NOW(), INTERVAL 30 MINUTE), NOW(), 0)');
                $stmt->execute(['email' => $email, 'token' => $token]);

                $loginUrl = rtrim(BASE_URL, '/') . '/customer/dashboard.php?token=' . $token;
                $subject = 'GEARGAO Affiliate Login Link';
                $body = "สวัสดีค่ะ/ครับ\n\nคลิกที่ลิงก์ด้านล่างเพื่อเข้าสู่ระบบ Dashboard ของคุณ:\n{$loginUrl}\n\nลิงก์นี้ใช้งานได้ภายใน 30 นาทีเท่านั้น";
                send_email($email, $subject, $body);

                $message = 'เราได้ส่งลิงก์เข้าสู่ระบบไปยังอีเมลของคุณแล้ว กรุณาตรวจสอบกล่องจดหมาย';
            }
        } catch (Throwable $e) {
            log_event('customer_login', $e->getMessage());
            $message = 'เกิดข้อผิดพลาดในระบบ กรุณาลองใหม่อีกครั้ง';
        }
    }
}

if (isset($_GET['token'])) {
    $token = trim((string)$_GET['token']);
    if ($token !== '') {
        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare('SELECT email FROM login_tokens WHERE token = :token AND used = 0 AND expires_at > NOW() LIMIT 1');
            $stmt->execute(['token' => $token]);
            $row = $stmt->fetch();

            if ($row) {
                $_SESSION['customer_email'] = $row['email'];
                $_SESSION['customer_name'] = strstr($row['email'], '@', true) ?: $row['email'];
                $update = $pdo->prepare('UPDATE login_tokens SET used = 1 WHERE token = :token');
                $update->execute(['token' => $token]);
                header('Location: dashboard.php');
                exit;
            }

            $message = 'ลิงก์เข้าสู่ระบบไม่ถูกต้องหรือหมดอายุ';
        } catch (Throwable $e) {
            log_event('customer_login', $e->getMessage());
            $message = 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง';
        }
    }
}

$customerEmail = $_SESSION['customer_email'] ?? '';
if ($customerEmail !== '') {
    $showForm = false;
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT license_key, status, created_at, activated_at, domain FROM licenses WHERE email = :email ORDER BY created_at DESC');
        $stmt->execute(['email' => $customerEmail]);
        $licenses = $stmt->fetchAll();
    } catch (Throwable $e) {
        log_event('customer_dashboard', $e->getMessage());
        $licenses = [];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard ลูกค้า | GearGaoAffiliate</title>
    <style>
        body { margin: 0; font-family: 'Sarabun', sans-serif; background: #f3f8f4; color: #1f2937; }
        .page { max-width: 900px; margin: 0 auto; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .card { background: #ffffff; border-radius: 20px; padding: 24px; box-shadow: 0 20px 45px rgba(15,23,42,.08); }
        .button { display: inline-flex; align-items: center; justify-content: center; background: #28a745; color: #fff; border: 0; border-radius: 999px; padding: 12px 22px; text-decoration: none; cursor: pointer; }
        .button.outline { background: #fff; color: #28a745; border: 1px solid #28a745; }
        input[type="email"] { width: 100%; padding: 14px 16px; border: 1px solid #d1d5db; border-radius: 12px; margin-top: 10px; font-size: 1rem; }
        .message { margin-bottom: 18px; padding: 16px; border-radius: 14px; background: #dcfce7; color: #166534; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        .status-active { color: #047857; font-weight: 700; }
        .status-revoked { color: #b91c1c; font-weight: 700; }
    </style>
    <script>
        function copyToClipboard(value) {
            navigator.clipboard.writeText(value).then(function() {
                alert('คัดลอกคีย์เรียบร้อยแล้ว');
            }, function () {
                alert('ไม่สามารถคัดลอกได้ กรุณาลองใหม่อีกครั้ง');
            });
        }
    </script>
</head>
<body>
    <div class="page">
        <div class="header">
            <div>
                <h1>Dashboard ลูกค้า</h1>
                <p>เข้าสู่ระบบด้วย Magic Link ทางอีเมล เพื่อดู License Key ของคุณ</p>
            </div>
            <?php if ($customerEmail !== ''): ?>
                <a class="button outline" href="dashboard.php?logout=1">ออกจากระบบ</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <?php if ($message): ?>
                <div class="message"><?= sanitize($message) ?></div>
            <?php endif; ?>

            <?php if ($showForm): ?>
                <h2>กรอกอีเมลที่ใช้ซื้อ</h2>
                <form method="post" action="dashboard.php">
                    <label>อีเมล:</label>
                    <input type="email" name="email" placeholder="you@example.com" required>
                    <button class="button" type="submit" style="margin-top: 18px;">ส่งลิงก์เข้าสู่ระบบ</button>
                </form>
            <?php else: ?>
                <h2>สวัสดี, <?= sanitize($_SESSION['customer_name'] ?? $customerEmail) ?></h2>
                <?php if (empty($licenses)): ?>
                    <p>ไม่พบ License Key ในบัญชีของคุณ</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>License Key</th>
                                <th>วันที่ซื้อ</th>
                                <th>สถานะ</th>
                                <th>โดเมน</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($licenses as $license): ?>
                                <tr>
                                    <td><code><?= sanitize($license['license_key']) ?></code></td>
                                    <td><?= sanitize($license['created_at']) ?></td>
                                    <td class="<?= strtolower($license['status']) === 'active' ? 'status-active' : 'status-revoked' ?>"><?= sanitize($license['status']) ?></td>
                                    <td><?= sanitize($license['domain'] ?: '-') ?></td>
                                    <td><button class="button outline" type="button" onclick="copyToClipboard('<?= sanitize($license['license_key']) ?>')">คัดลอกคีย์</button></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
