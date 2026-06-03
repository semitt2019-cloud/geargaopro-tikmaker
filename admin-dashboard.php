<?php
require_once __DIR__ . '/config.php';

$page = basename($_SERVER['PHP_SELF']);
$adminEmail = $_SESSION['admin_email'] ?? null;
$message = get_flash('success') ?? get_flash('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $email = sanitize($_POST['email'] ?? '');
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email AND role = :role LIMIT 1');
        $stmt->execute(['email' => $email, 'role' => 'admin']);
        $admin = $stmt->fetch();

        if ($admin) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_email'] = $admin['email'];
            $_SESSION['admin_name'] = $admin['name'];
            set_flash('success', 'เข้าสู่ระบบแอดมินเรียบร้อยแล้ว');
            header('Location: ' . url('admin-dashboard.php'));
            exit;
        }

        $message = 'ไม่พบบัญชีผู้ดูแลระบบ กรุณาตรวจสอบอีเมล';
    } catch (PDOException $e) {
        $message = 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้';
    }
}

if (isset($_SESSION['admin_id']) && isset($_GET['action']) && in_array($_GET['action'], ['revoke', 'reactivate'], true) && isset($_GET['license_id']) && ctype_digit($_GET['license_id'])) {
    try {
        $licenseId = (int)$_GET['license_id'];
        $status = $_GET['action'] === 'revoke' ? 'revoked' : 'active';
        $pdo = db_connect();
        $stmt = $pdo->prepare('UPDATE licenses SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $licenseId]);
        set_flash('success', 'อัปเดตสถานะ License เรียบร้อยแล้ว');
        header('Location: ' . url('admin-dashboard.php'));
        exit;
    } catch (PDOException $e) {
        $message = 'ไม่สามารถอัปเดตสถานะ License ได้';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    unset($_SESSION['admin_id'], $_SESSION['admin_email'], $_SESSION['admin_name']);
    set_flash('success', 'ออกจากระบบแอดมินเรียบร้อยแล้ว');
    header('Location: ' . url('admin-dashboard.php'));
    exit;
}

$licenses = [];
if (isset($_SESSION['admin_id'])) {
    try {
        $pdo = db_connect();
        $stmt = $pdo->query('SELECT * FROM licenses ORDER BY created_at DESC');
        $licenses = $stmt->fetchAll();
    } catch (PDOException $e) {
        $licenses = [];
    }
}
?>
<?php
$pageTitle = 'Admin Dashboard | GearGaoPro';
$activePage = 'Admin';
$pageStyles = <<<'CSS'
        body { margin: 0; font-family: 'Noto Sans Thai', Arial, sans-serif; background: #0f0f0f; color: #ffffff; }
        .navbar { background: #0a0a0a; color: #c9a84c; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
        .navbar a { color: #cccccc; margin-left: 16px; text-decoration: none; font-weight: 500; transition: color 0.2s ease; }
        .navbar a:hover, .navbar a.active { color: #c9a84c; }
        .brand-logo { display: flex; align-items: center; gap: 10px; }
        .brand-logo svg { height: 40px; width: auto; }
        .container { max-width: 1080px; margin: 0 auto; padding: 28px 18px; }
        .card { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 18px; padding: 28px; box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45); }
        .button { background: #c9a84c; color: #0a0a0a; border: none; padding: 12px 20px; border-radius: 999px; cursor: pointer; }
        .button:hover { opacity: 0.93; }
        .danger { background: #ff5c00; }
        .danger:hover { background: #e05d00; }
        .message { margin-bottom: 20px; padding: 16px 18px; border-radius: 14px; }
        .message.success { background: rgba(201,168,76,0.14); color: #f3ebd3; border: 1px solid rgba(201,168,76,0.35); }
        .message.error { background: rgba(255,25,25,0.12); color: #ffbbbb; border: 1px solid rgba(255,25,25,0.35); }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid rgba(255,255,255,0.06); text-align: left; color: #cccccc; }
        th { color: #ffffff; }
        .ad-slot { margin: 32px 0; padding: 24px; border: 1px dashed rgba(201,168,76,0.3); border-radius: 16px; background: #111111; color: #cccccc; }
        input[type="email"] { width: 100%; padding: 12px; border-radius: 12px; border: 1px solid rgba(201,168,76,0.3); background: #111111; color: #ffffff; }
CSS;
require 'includes/header.php';
?>

    <main class="container">
        <div class="card">
            <h1>แดชบอร์ดแอดมิน</h1>
            <?php if ($message): ?>
                <div class="message <?= strpos($message, 'สำเร็จ') !== false ? 'success' : 'error' ?>"><?= sanitize($message) ?></div>
            <?php endif; ?>

            <?php if (!isset($_SESSION['admin_id'])): ?>
                <p>กรุณาเข้าสู่ระบบด้วยอีเมลแอดมินเพื่อจัดการ License Key ทั้งหมด</p>
                <form method="post" action="<?= url('admin-dashboard.php') ?>">
                    <div style="margin-bottom: 16px;">
                        <label for="email">อีเมลแอดมิน</label><br>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <button class="button" type="submit" name="admin_login" value="1">เข้าสู่ระบบ</button>
                </form>
            <?php else: ?>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <div>
                        <p>สวัสดี, <?= sanitize($_SESSION['admin_name'] ?? $_SESSION['admin_email']) ?></p>
                    </div>
                    <div style="display:flex; gap:12px;">
                        <a class="button danger" href="<?= url('admin-dashboard.php?action=logout') ?>">ออกจากระบบ</a>
                    </div>
                </div>

                <section style="margin-top:24px;">
                    <h2>รายการ License Key</h2>
                    <table>
                        <thead>
                            <tr>
                                <th>License Key</th>
                                <th>อีเมล</th>
                                <th>สถานะ</th>
                                <th>โดเมน</th>
                                <th>วันที่สร้าง</th>
                                <th>วันที่ใช้งาน</th>
                                <th>การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($licenses)): ?>
                                <tr><td colspan="7">ไม่มี License Key ในระบบ</td></tr>
                            <?php else: ?>
                                <?php foreach ($licenses as $license): ?>
                                    <tr>
                                        <td><?= sanitize($license['license_key']) ?></td>
                                        <td><?= sanitize($license['email']) ?></td>
                                        <td><?= sanitize($license['status']) ?></td>
                                        <td><?= sanitize($license['domain'] ?? '-') ?></td>
                                        <td><?= sanitize($license['created_at']) ?></td>
                                        <td><?= sanitize($license['activated_at'] ?? '-') ?></td>
                                        <td>
                                            <?php if ($license['status'] === 'active'): ?>
                                                <a class="button danger" href="<?= url('admin-dashboard.php?action=revoke&license_id=' . $license['id']) ?>">Revoke</a>
                                            <?php else: ?>
                                                <a class="button" href="<?= url('admin-dashboard.php?action=reactivate&license_id=' . $license['id']) ?>">Reactivate</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            <?php endif; ?>

            <div class="ad-slot">
                <p style="margin:0;">โฆษณา / AdSense จะอยู่ที่ส่วนนี้ในอนาคต</p>
            </div>
        </div>
    </main>
<?php require 'includes/footer.php'; ?>
