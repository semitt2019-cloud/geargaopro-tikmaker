<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: licenses.php');
    exit;
}

$loginError = '';
if (!isset($_SESSION['admin_authenticated']) || $_SESSION['admin_authenticated'] !== true) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {
        $username = trim((string)$_POST['username']);
        $password = trim((string)$_POST['password']);

        if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_authenticated'] = true;
            header('Location: licenses.php');
            exit;
        }

        $loginError = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}

if (isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true) {
    try {
        $pdo = db_connect();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['license_id'])) {
            $licenseId = (int)$_POST['license_id'];
            $action = $_POST['action'] === 'reactivate' ? 'active' : 'revoked';
            $stmt = $pdo->prepare('UPDATE licenses SET status = :status WHERE id = :id');
            $stmt->execute(['status' => $action, 'id' => $licenseId]);
        }

        $stmt = $pdo->query('SELECT id, license_key, email, status, created_at, activated_at, domain FROM licenses ORDER BY created_at DESC');
        $licenses = $stmt->fetchAll();
    } catch (Throwable $e) {
        log_event('admin_licenses', $e->getMessage());
        $licenses = [];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Licenses | GearGaoAffiliate</title>
    <style>
        body { margin: 0; font-family: 'Sarabun', sans-serif; background: #f4f8f4; color: #111827; }
        .container { max-width: 1200px; margin: 0 auto; padding: 24px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
        .card { background: #ffffff; border-radius: 20px; padding: 24px; box-shadow: 0 20px 45px rgba(15,23,42,.08); }
        .button { display: inline-flex; align-items: center; justify-content: center; background: #28a745; color: #fff; border: 0; border-radius: 999px; padding: 12px 20px; text-decoration: none; cursor: pointer; }
        .button.secondary { background: #111827; }
        .button.danger { background: #dc2626; }
        input[type="text"], input[type="password"] { width: 100%; padding: 14px 16px; border: 1px solid #d1d5db; border-radius: 12px; margin-top: 10px; }
        .login-form { max-width: 420px; margin: 0 auto; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        .status-active { color: #047857; font-weight: 700; }
        .status-revoked { color: #b91c1c; font-weight: 700; }
        .message { margin-bottom: 18px; padding: 16px; border-radius: 14px; background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>Admin Licenses</h1>
                <p>จัดการรายการ License Key ทั้งหมด</p>
            </div>
            <?php if (isset($_SESSION['admin_authenticated']) && $_SESSION['admin_authenticated'] === true): ?>
                <a class="button secondary" href="licenses.php?logout=1">ออกจากระบบ</a>
            <?php endif; ?>
        </div>

        <div class="card">
            <?php if (!isset($_SESSION['admin_authenticated']) || $_SESSION['admin_authenticated'] !== true): ?>
                <?php if ($loginError): ?>
                    <div class="message"><?= sanitize($loginError) ?></div>
                <?php endif; ?>
                <form class="login-form" method="post" action="licenses.php">
                    <label>ชื่อผู้ใช้</label>
                    <input type="text" name="username" required>
                    <label style="margin-top:16px;">รหัสผ่าน</label>
                    <input type="password" name="password" required>
                    <button class="button" type="submit" style="margin-top:18px;">เข้าสู่ระบบ</button>
                </form>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Email</th>
                            <th>License Key</th>
                            <th>โดเมน</th>
                            <th>วันที่สร้าง</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($licenses as $license): ?>
                            <tr>
                                <td><?= sanitize((string)$license['id']) ?></td>
                                <td><?= sanitize($license['email']) ?></td>
                                <td><code><?= sanitize($license['license_key']) ?></code></td>
                                <td><?= sanitize($license['domain'] ?: '-') ?></td>
                                <td><?= sanitize($license['created_at']) ?></td>
                                <td class="<?= strtolower($license['status']) === 'active' ? 'status-active' : 'status-revoked' ?>"><?= sanitize($license['status']) ?></td>
                                <td>
                                    <form method="post" action="licenses.php" style="display:inline-block; margin-right:6px;">
                                        <input type="hidden" name="license_id" value="<?= sanitize((string)$license['id']) ?>">
                                        <input type="hidden" name="action" value="<?= strtolower($license['status']) === 'active' ? 'revoke' : 'reactivate' ?>">
                                        <button class="button <?= strtolower($license['status']) === 'active' ? 'danger' : '' ?>" type="submit">
                                            <?= strtolower($license['status']) === 'active' ? 'Revoke' : 'Reactivate' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
