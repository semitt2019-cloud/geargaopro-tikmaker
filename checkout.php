<?php
require_once __DIR__ . '/config.php';

$page = basename($_SERVER['PHP_SELF']);
$orderId = 0;
$paymentOrder = null;
$message = get_flash('success') ?? get_flash('error');
$customerEmail = $_SESSION['customer_email'] ?? '';
$customerName = $_SESSION['customer_name'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = sanitize($_POST['name'] ?? '');
    $customerEmail = sanitize($_POST['email'] ?? '');
    $customerPhone = sanitize($_POST['phone'] ?? '');

    if ($customerName === '' || $customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || $customerPhone === '') {
        $message = 'กรุณากรอกชื่อ อีเมล และเบอร์โทรให้ครบถ้วน';
    } else {
        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $customerEmail]);
            $user = $stmt->fetch();

            if ($user === false) {
                $stmt = $pdo->prepare('INSERT INTO users (name, email, role) VALUES (:name, :email, :role)');
                $stmt->execute(['name' => $customerName, 'email' => $customerEmail, 'role' => 'customer']);
                $userId = (int)$pdo->lastInsertId();
            } else {
                $userId = (int)$user['id'];
            }

            $paymentRef = strtoupper(bin2hex(random_bytes(5)));
            $amount = 49.99;
            $stmt = $pdo->prepare('INSERT INTO orders (email, amount, payment_ref, status) VALUES (:email, :amount, :payment_ref, :status)');
            $stmt->execute([
                'email'       => $customerEmail,
                'amount'      => $amount,
                'payment_ref' => $paymentRef,
                'status'      => 'pending',
            ]);

            $orderId = (int)$pdo->lastInsertId();
            $_SESSION['customer_id']    = $userId;
            $_SESSION['customer_name']  = $customerName;
            $_SESSION['customer_email'] = $customerEmail;

            set_flash('success', 'สร้างคำสั่งซื้อเรียบร้อยแล้ว กรุณาชำระเงินผ่าน MoneySpace เพื่อรับ License Key');
            header('Location: ' . url('checkout.php') . '?order_id=' . $orderId);
            exit;
        } catch (PDOException $e) {
            $message = 'เกิดข้อผิดพลาดในการสร้างคำสั่งซื้อ โปรดตรวจสอบระบบฐานข้อมูล';
        }
    }
}

if (isset($_GET['order_id']) && ctype_digit($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
    try {
        $pdo = db_connect();
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND email = :email LIMIT 1');
        $stmt->execute(['id' => $orderId, 'email' => $customerEmail]);
        $paymentOrder = $stmt->fetch();
    } catch (PDOException $e) {
        $paymentOrder = null;
    }
}
?>
<?php
$pageTitle = 'Checkout | GearGaoPro';
$activePage = 'สินค้า';
$pageStyles = <<<'CSS'
    body { margin: 0; font-family: 'Noto Sans Thai', Arial, sans-serif; background: #0f0f0f; color: #ffffff; }
    .navbar { background: #0a0a0a; color: #c9a84c; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; }
    .navbar a { color: #cccccc; margin-left: 16px; text-decoration: none; font-weight: 500; transition: color 0.2s ease; }
    .navbar a:hover, .navbar a.active { color: #c9a84c; }
    .brand-logo { display: flex; align-items: center; gap: 10px; }
    .brand-logo svg { height: 40px; width: auto; }
    .container { max-width: 980px; margin: 0 auto; padding: 28px 18px; }
    .card { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 20px; padding: 28px; box-shadow: 0 18px 40px rgba(0,0,0,0.45); }
    .button { background: #c9a84c; color: #0a0a0a; border: none; padding: 12px 20px; border-radius: 999px; cursor: pointer; font-size: 1rem; }
    .button:hover { opacity: 0.93; }
    .message { margin-bottom: 20px; padding: 16px 18px; border-radius: 14px; }
    .message.success { background: rgba(201,168,76,0.14); color: #f3ebd3; border: 1px solid rgba(201,168,76,0.4); }
    .message.error { background: rgba(255,25,25,0.12); color: #ffbbbb; border: 1px solid rgba(255,25,25,0.35); }
    .input-group { margin-bottom: 18px; }
    .input-group label { display: block; margin-bottom: 10px; color: #ffffff; font-weight: 600; }
    .input-group input { width: 100%; padding: 14px 16px; border: 1px solid rgba(201,168,76,0.3); border-radius: 12px; background: #111111; color: #ffffff; }
    .price-badge { display: inline-block; background: linear-gradient(135deg, #c9a84c, #d6b76a); color: #080808; font-size: 2rem; font-weight: 700; padding: 10px 28px; border-radius: 999px; margin-bottom: 20px; }
    .summary { display: grid; gap: 16px; margin-top: 20px; }
    .summary-item { background: #121212; border: 1px solid rgba(201,168,76,0.2); border-radius: 16px; padding: 18px; }
    .result-box { margin-top: 22px; padding: 20px; background: #111111; border: 1px solid rgba(201,168,76,0.25); border-radius: 16px; }
    .result-box strong { color: #ffffff; }
CSS;
require 'includes/header.php';
?>

<main class="container">
    <?php if ($message): ?>
        <div class="message <?= strpos($message, 'สำเร็จ') !== false ? 'success' : 'error' ?>">
            <?= sanitize($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h1>GearGaoPro Pro</h1>
        <div class="price-badge">$49.99 USD</div>
        <p>กรอกข้อมูลด้านล่างเพื่อสร้างคำสั่งซื้อ และชำระเงินผ่าน MoneySpace เพื่อรับ License Key อัตโนมัติ</p>

        <form method="post" action="<?= url('checkout.php') ?>">
            <div class="input-group">
                <label for="name">ชื่อ</label>
                <input type="text" id="name" name="name" value="<?= sanitize($customerName) ?>" required>
            </div>
            <div class="input-group">
                <label for="email">อีเมล</label>
                <input type="email" id="email" name="email" value="<?= sanitize($customerEmail) ?>" required>
            </div>
            <div class="input-group">
                <label for="phone">เบอร์โทร</label>
                <input type="text" id="phone" name="phone" value="<?= sanitize($_POST['phone'] ?? '') ?>" required>
            </div>
            <button class="button" type="submit">ชำระเงินผ่าน MoneySpace ($49.99)</button>
        </form>

        <?php if ($paymentOrder): ?>
            <div class="result-box">
                <strong>คำสั่งซื้อถูกสร้างแล้ว</strong>
                <p>Order ID: <?= sanitize((string)$paymentOrder['id']) ?></p>
                <p>อีเมล: <?= sanitize($paymentOrder['email']) ?></p>
                <p>สถานะ: <?= sanitize($paymentOrder['status']) ?></p>
                <p>จำนวน: $<?= number_format((float)$paymentOrder['amount'], 2) ?> USD</p>
                <p>Payment Ref: <?= sanitize($paymentOrder['payment_ref']) ?></p>
                <button class="button" id="payButton">จำลองชำระเงินผ่าน MoneySpace</button>
                <div id="paymentResult" style="margin-top:14px;color:#cccccc;"></div>
            </div>
            <script>
                document.getElementById('payButton').addEventListener('click', async function () {
                    const button = this;
                    button.disabled = true;
                    button.textContent = 'กำลังประมวลผล...';
                    const formData = new URLSearchParams();
                    formData.append('email', '<?= sanitize($paymentOrder['email']) ?>');
                    formData.append('amount', '<?= sanitize((string)$paymentOrder['amount']) ?>');
                    formData.append('payment_ref', '<?= sanitize($paymentOrder['payment_ref']) ?>');
                    formData.append('order_id', '<?= sanitize((string)$paymentOrder['id']) ?>');
                    formData.append('domain', window.location.hostname);
                    try {
                        const response = await fetch('<?= url('webhook/moneyspace.php') ?>', {
                            method: 'POST',
                            body: formData,
                        });
                        const data = await response.json();
                        document.getElementById('paymentResult').textContent = data.message || JSON.stringify(data);
                    } catch (error) {
                        document.getElementById('paymentResult').textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                    } finally {
                        button.disabled = false;
                        button.textContent = 'จำลองชำระเงินผ่าน MoneySpace';
                    }
                });
            </script>
        <?php endif; ?>

        <div class="summary">
            <div class="summary-item">
                <strong>รายละเอียดสินค้า</strong>
                <p>GearGaoPro Pro — $49.99 USD (จ่ายครั้งเดียว ใช้ได้ตลอด)</p>
            </div>
            <div class="summary-item">
                <strong>สิ่งที่ได้รับ</strong>
                <p>License Key สำหรับปลั๊กอิน GearGaoAffiliate Pro ปลดล็อกการใช้งานไม่จำกัด พร้อม Dashboard และ API</p>
            </div>
            <div class="summary-item">
                <strong>วิธีรับสินค้า</strong>
                <p>เมื่อชำระเงินสำเร็จ ระบบจะส่ง License Key ทางอีเมล และแสดงในหน้า Dashboard ลูกค้าทันที</p>
            </div>
        </div>
    </div>
</main>
<?php require 'includes/footer.php'; ?>