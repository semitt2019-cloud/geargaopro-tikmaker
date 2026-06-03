<?php
require_once __DIR__ . '/../config.php';

$page = basename($_SERVER['PHP_SELF']);
$message = get_flash('success') ?? get_flash('error');

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
    set_flash('success', 'ออกจากระบบเรียบร้อยแล้ว');
    header('Location: ' . url('customer/dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'กรุณากรอกอีเมลให้ถูกต้อง';
    } else {
        $_SESSION['customer_email'] = $email;
        set_flash('success', 'เข้าสู่ระบบสำเร็จแล้ว');
        header('Location: ' . url('customer/dashboard.php'));
        exit;
    }
}

$customerEmail = $_SESSION['customer_email'] ?? '';
$customerName = $_SESSION['customer_name'] ?? 'ลูกค้า GearGaoPro';
$licenses = [];

if ($customerEmail !== '') {
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT * FROM licenses WHERE email = :email ORDER BY created_at DESC');
        $stmt->execute(['email' => $customerEmail]);
        $licenses = $stmt->fetchAll();
    } catch (PDOException $e) {
        $licenses = [];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard ลูกค้า | GearGaoPro</title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        body { margin: 0; font-family: 'Noto Sans Thai', Arial, sans-serif; background: #0f0f0f; color: #ffffff; }
        .navbar { background: #0a0a0a; color: #c9a84c; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #cccccc; margin-left: 16px; text-decoration: none; font-weight: 500; transition: color 0.2s ease; }
        .navbar a:hover, .navbar a.active { color: #c9a84c; }
        .brand-logo { display: flex; align-items: center; gap: 10px; }
        .brand-logo svg { height: 40px; width: auto; }
        .container { max-width: 980px; margin: 0 auto; padding: 28px 18px; }
        .card { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 20px; padding: 28px; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45); }
        .button { background: #c9a84c; color: #0a0a0a; border: none; padding: 12px 20px; border-radius: 999px; cursor: pointer; font-size: 1rem; }
        .button:hover { opacity: 0.93; }
        .message { margin-bottom: 20px; padding: 16px 18px; border-radius: 14px; }
        .message.success { background: rgba(201,168,76,0.14); color: #f3ebd3; border: 1px solid rgba(201,168,76,0.4); }
        .message.error { background: rgba(255,25,25,0.12); color: #ffbbbb; border: 1px solid rgba(255,25,25,0.35); }
        .input-group { margin-bottom: 18px; }
        .input-group label { display: block; margin-bottom: 10px; color: #ffffff; font-weight: 600; }
        .input-group input { width: 100%; padding: 14px 16px; border: 1px solid rgba(201,168,76,0.3); border-radius: 12px; background: #111111; color: #ffffff; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid rgba(255,255,255,0.06); text-align: left; color: #cccccc; }
        th { color: #ffffff; }
        .license-key { color: #ffffff; font-weight: 700; }
        .status-active { color: #9df97f; }
        .status-revoked { color: #ff7f7f; }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="brand-logo">
            <svg height="36" viewBox="0 0 200 36" xmlns="http://www.w3.org/2000/svg">
              <circle cx="14" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="3"/>
              <rect x="7" y="14" width="14" height="8" rx="2" fill="#0a0a0a" stroke="#c9a84c" stroke-width="2.5"/>
              <circle cx="34" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="3"/>
              <rect x="27" y="14" width="14" height="8" rx="2" fill="#0a0a0a" stroke="#c9a84c" stroke-width="2.5"/>
              <circle cx="54" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="3"/>
              <rect x="47" y="14" width="14" height="8" rx="2" fill="#0a0a0a" stroke="#c9a84c" stroke-width="2.5"/>
              <text x="72" y="24" font-family="Georgia,serif" font-size="18" font-weight="700" fill="#c9a84c">Gear</text>
              <text x="110" y="24" font-family="Georgia,serif" font-size="18" font-weight="700" fill="#ffffff">Gao</text>
              <text x="140" y="24" font-family="Georgia,serif" font-size="18" font-weight="700" fill="#c9a84c">Pro</text>
            </svg>
        </div>
        <nav>
            <a href="<?= url('index.php') ?>">หน้าแรก</a>
            <a href="<?= url('checkout.php') ?>">สินค้า</a>
            <a href="<?= url('customer/dashboard.php') ?>" class="active">Dashboard ลูกค้า</a>
            <a href="<?= url('admin-dashboard.php') ?>">Admin</a>
        </nav>
    </header>

    <main class="container">
        <div class="card">
            <h1>Dashboard ลูกค้า</h1>
            <?php if ($message): ?>
                <div class="message <?= strpos($message, 'สำเร็จ') !== false ? 'success' : 'error' ?>"><?= sanitize($message) ?></div>
            <?php endif; ?>

            <?php if ($customerEmail === ''): ?>
                <p>กรุณากรอกอีเมลของคุณเพื่อดู License Key และสถานะการสั่งซื้อ</p>
                <form method="post" action="<?= url('customer/dashboard.php') ?>">
                    <div class="input-group">
                        <label for="email">อีเมล</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <button class="button" type="submit">เข้าสู่ระบบ</button>
                </form>
            <?php else: ?>
                <div style="margin-bottom:20px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div>
                        <p>สวัสดี, <?= sanitize($customerName) ?> (<?= sanitize($customerEmail) ?>)</p>
                    </div>
                    <div>
                        <a class="button" href="<?= url('customer/dashboard.php?action=logout') ?>">ออกจากระบบ</a>
                    </div>
                </div>

                <?php if (empty($licenses)): ?>
                    <p>ยังไม่มี License Key ใด ๆ ในระบบ หากชำระเงินแล้วระบบจะอัปเดตให้โดยอัตโนมัติ</p>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>License Key</th>
                                <th>สถานะ</th>
                                <th>โดเมน</th>
                                <th>วันที่สร้าง</th>
                                <th>วันที่ใช้งาน</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($licenses as $license): ?>
                                <tr>
                                    <td class="license-key"><?= sanitize($license['license_key']) ?></td>
                                    <td class="<?= $license['status'] === 'active' ? 'status-active' : 'status-revoked' ?>"><?= sanitize($license['status']) ?></td>
                                    <td><?= sanitize($license['domain'] ?? '-') ?></td>
                                    <td><?= sanitize($license['created_at']) ?></td>
                                    <td><?= sanitize($license['activated_at'] ?? '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
