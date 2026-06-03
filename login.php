<?php
require_once __DIR__ . '/config.php';

if (isset($_SESSION['customer_id'])) {
    header('Location: ' . url('index.php'));
    exit;
}

$message = get_flash('success') ?? get_flash('error');
$redirect = isset($_GET['redirect']) ? sanitize($_GET['redirect']) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'กรุณากรอก Email ให้ถูกต้อง';
    } else {
        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            if (!$user) {
                // สมัครอัตโนมัติถ้ายังไม่มี account
                $name = sanitize($_POST['name'] ?? explode('@', $email)[0]);
                $stmt = $pdo->prepare('INSERT INTO users (name, email, role) VALUES (:name, :email, :role)');
                $stmt->execute(['name' => $name, 'email' => $email, 'role' => 'customer']);
                $userId = (int)$pdo->lastInsertId();
                $userName = $name;
            } else {
                $userId = (int)$user['id'];
                $userName = $user['name'];
            }
            $_SESSION['customer_id']    = $userId;
            $_SESSION['customer_name']  = $userName;
            $_SESSION['customer_email'] = $email;
            if ($email === ADMIN_EMAIL || ($user && $user['role'] === 'admin')) {
                $_SESSION['admin_id']   = $userId;
                $_SESSION['admin_name'] = $userName;
            }
            set_flash('success', 'เข้าสู่ระบบสำเร็จ! ยินดีต้อนรับครับ 👋');
            $redirectTo = $redirect ?: url('index.php');
            header('Location: ' . $redirectTo);
            exit;
        } catch (PDOException $e) {
            $message = 'เกิดข้อผิดพลาด กรุณาลองใหม่';
        }
    }
}

$pageTitle  = 'เข้าสู่ระบบ | GearGaoPro';
$activePage = 'Login';
$pageStyles = <<<'CSS'
.login-wrap { min-height: calc(100vh - 64px); display: flex; align-items: center; justify-content: center; padding: 40px 20px; background: radial-gradient(ellipse at 50% 0%, rgba(201,168,76,0.08) 0%, transparent 60%); }
.login-card { background: #111; border: 1px solid rgba(201,168,76,0.2); border-radius: 24px; padding: 48px 40px; width: 100%; max-width: 420px; box-shadow: 0 24px 60px rgba(0,0,0,0.5); }
.login-logo { text-align: center; margin-bottom: 32px; }
.login-logo h1 { font-size: 1.6rem; font-weight: 900; color: #fff; margin: 16px 0 8px; }
.login-logo p { color: #666; font-size: 14px; }
.form-group { margin-bottom: 20px; }
.form-group label { display: block; font-size: 14px; font-weight: 600; color: #ccc; margin-bottom: 8px; }
.form-group input { background: #0d0d0d; border: 1.5px solid rgba(255,255,255,0.08); border-radius: 12px; color: #fff; padding: 13px 16px; font-size: 15px; transition: border-color 0.2s; }
.form-group input:focus { outline: none; border-color: #c9a84c; box-shadow: 0 0 0 3px rgba(201,168,76,0.1); }
.login-btn { width: 100%; background: linear-gradient(135deg,#c9a84c,#d6b76a); color: #080808; border: none; padding: 15px; border-radius: 12px; font-size: 1rem; font-weight: 800; cursor: pointer; transition: transform 0.15s, box-shadow 0.15s; box-shadow: 0 4px 16px rgba(201,168,76,0.25); margin-top: 8px; }
.login-btn:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(201,168,76,0.35); }
.login-note { text-align: center; margin-top: 20px; font-size: 13px; color: #555; }
.msg { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
.msg.success { background: rgba(201,168,76,0.12); color: #f3e6b2; border: 1px solid rgba(201,168,76,0.3); }
.msg.error { background: rgba(255,25,25,0.1); color: #ffb6b6; border: 1px solid rgba(255,25,25,0.3); }
CSS;
require 'includes/header.php';
?>
<div class="login-wrap">
    <div class="login-card">
        <div class="login-logo">
            <svg viewBox="0 0 220 36" height="36" xmlns="http://www.w3.org/2000/svg">
                <circle cx="14" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="8" y="13" width="12" height="10" rx="3" fill="#111" stroke="#c9a84c" stroke-width="2"/>
                <circle cx="36" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="30" y="13" width="12" height="10" rx="3" fill="#111" stroke="#c9a84c" stroke-width="2"/>
                <circle cx="58" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="52" y="13" width="12" height="10" rx="3" fill="#111" stroke="#c9a84c" stroke-width="2"/>
                <text x="76" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Gear</text>
                <text x="118" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#f5f5f7">Gao</text>
                <text x="152" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Pro</text>
            </svg>
            <h1>เข้าสู่ระบบ</h1>
            <p>ใส่ Email เพื่อเข้าใช้งานและดาวน์โหลดโปรแกรม</p>
        </div>

        <?php if ($message): ?>
        <div class="msg <?= strpos($message,'สำเร็จ')!==false||strpos($message,'👋')!==false?'success':'error' ?>"><?= sanitize($message) ?></div>
        <?php endif; ?>

        <form method="post">
            <?php if ($redirect): ?>
            <input type="hidden" name="redirect" value="<?= sanitize($redirect) ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>ชื่อ (ไม่บังคับสำหรับสมาชิกใหม่)</label>
                <input type="text" name="name" placeholder="ชื่อของคุณ">
            </div>
            <div class="form-group">
                <label>Email <span style="color:#ef4444;">*</span></label>
                <input type="email" name="email" placeholder="your@email.com" required autofocus>
            </div>
            <button class="login-btn" type="submit">เข้าสู่ระบบ / สมัครสมาชิก →</button>
        </form>
        <p class="login-note">ไม่มีบัญชี? ระบบจะสร้างให้อัตโนมัติ · ปลอดภัย ไม่มีรหัสผ่าน</p>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
