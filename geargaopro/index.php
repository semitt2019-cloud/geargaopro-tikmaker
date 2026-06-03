<?php
require_once __DIR__ . '/config.php';

$page = basename($_SERVER['PHP_SELF']);
$message = null;
$customerName = '';
$customerEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter'])) {
    $customerName  = sanitize($_POST['name'] ?? '');
    $customerEmail = sanitize($_POST['email'] ?? '');
    if ($customerEmail && filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare("INSERT IGNORE INTO users (name,email,role) VALUES (:n,:e,'customer')");
            $stmt->execute(['n' => $customerName ?: 'สมาชิก', 'e' => $customerEmail]);
            set_flash('success', '✅ สมัครสมาชิกเรียบร้อยแล้ว!');
        } catch (PDOException $e) {
            set_flash('error', 'เกิดข้อผิดพลาด กรุณาลองใหม่');
        }
    } else {
        set_flash('error', 'กรุณากรอก Email ให้ถูกต้อง');
    }
    header('Location: ' . url('index.php') . '#newsletter');
    exit;
}

$success = get_flash('success');
$error   = get_flash('error');

$pageTitle  = 'GearGaoPro — ปลั๊กอิน Affiliate & ระบบจัดการซอฟต์แวร์ WordPress';
$activePage = 'หน้าแรก';
$pageStyles = <<<'CSS'
* { box-sizing: border-box; }

/* Hero */
.hero {
    min-height: 92vh;
    display: flex; align-items: center; justify-content: center;
    text-align: center;
    padding: 80px 20px;
    background: radial-gradient(ellipse at 50% 0%, rgba(201,168,76,0.12) 0%, transparent 60%);
    position: relative; overflow: hidden;
}
.hero::before {
    content: '';
    position: absolute; inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c9a84c' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    pointer-events: none;
}
.hero-inner { position: relative; max-width: 800px; margin: 0 auto; }
.hero-badge {
    display: inline-block;
    background: rgba(201,168,76,0.12);
    border: 1px solid rgba(201,168,76,0.35);
    color: #c9a84c; padding: 6px 20px; border-radius: 999px;
    font-size: 13px; font-weight: 700; letter-spacing: 1px;
    margin-bottom: 28px;
}
.hero h1 {
    font-size: clamp(2.4rem,6vw,4.5rem);
    font-weight: 900; line-height: 1.08;
    margin: 0 0 24px; color: #fff;
}
.hero h1 em { color: #c9a84c; font-style: normal; }
.hero-sub {
    font-size: clamp(1rem,2vw,1.2rem);
    color: #999; max-width: 560px; margin: 0 auto 40px; line-height: 1.7;
}
.hero-cta { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; margin-bottom: 56px; }
.btn-gold {
    background: linear-gradient(135deg,#c9a84c,#d6b76a);
    color: #080808; padding: 16px 40px; border-radius: 999px;
    font-weight: 800; font-size: 1rem; display: inline-block;
    transition: transform 0.15s, box-shadow 0.15s;
    box-shadow: 0 4px 24px rgba(201,168,76,0.3);
}
.btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(201,168,76,0.4); color: #080808; }
.btn-ghost {
    background: transparent; color: #aaa;
    padding: 15px 32px; border-radius: 999px;
    font-weight: 600; font-size: 1rem; display: inline-block;
    border: 1px solid rgba(255,255,255,0.12);
    transition: all 0.15s;
}
.btn-ghost:hover { border-color: #c9a84c; color: #c9a84c; }
.hero-trust { display: flex; gap: 28px; justify-content: center; flex-wrap: wrap; }
.trust-item { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #666; }
.trust-item span { color: #c9a84c; font-weight: 700; }

/* Products section */
.section { padding: 100px 20px; }
.section-inner { max-width: 1100px; margin: 0 auto; }
.section-label {
    display: inline-block; font-size: 12px; font-weight: 700;
    color: #c9a84c; letter-spacing: 2px; text-transform: uppercase;
    margin-bottom: 16px;
}
.section-title { font-size: clamp(1.8rem,3.5vw,2.8rem); font-weight: 900; margin: 0 0 16px; }
.section-title em { color: #c9a84c; font-style: normal; }
.section-sub { color: #777; font-size: 1rem; max-width: 560px; line-height: 1.7; }

/* Product cards */
.products-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(320px,1fr)); gap: 24px; margin-top: 56px; }
.product-card {
    background: #111; border: 1px solid rgba(255,255,255,0.06);
    border-radius: 24px; padding: 36px; display: flex; flex-direction: column;
    transition: border-color 0.2s, transform 0.2s;
}
.product-card:hover { border-color: rgba(201,168,76,0.3); transform: translateY(-4px); }
.product-card.featured { border-color: rgba(201,168,76,0.4); background: linear-gradient(135deg,#131008,#111); }
.product-tag {
    display: inline-block; font-size: 11px; font-weight: 800;
    padding: 4px 14px; border-radius: 999px; margin-bottom: 20px; letter-spacing: 1px;
}
.product-tag.gold { background: #c9a84c; color: #080808; }
.product-tag.outline { background: transparent; color: #c9a84c; border: 1px solid rgba(201,168,76,0.4); }
.product-card h3 { font-size: 1.4rem; font-weight: 800; color: #fff; margin: 0 0 12px; }
.product-card .desc { color: #777; font-size: 0.9rem; line-height: 1.7; margin: 0 0 24px; }
.product-price { font-size: 2.4rem; font-weight: 900; color: #c9a84c; margin-bottom: 4px; }
.product-period { font-size: 12px; color: #555; margin-bottom: 28px; }
.product-features { list-style: none; padding: 0; margin: 0 0 32px; }
.product-features li { padding: 9px 0; border-bottom: 1px solid rgba(255,255,255,0.04); color: #888; font-size: 0.88rem; display: flex; align-items: center; gap: 10px; }
.product-features li::before { content: '✓'; color: #c9a84c; font-weight: 900; flex-shrink: 0; }
.product-btn-wrap { margin-top: auto; }
.btn-primary {
    display: block; text-align: center;
    background: linear-gradient(135deg,#c9a84c,#d6b76a);
    color: #080808; padding: 14px; border-radius: 12px;
    font-weight: 800; font-size: 0.95rem; transition: opacity 0.15s;
}
.btn-primary:hover { opacity: 0.9; color: #080808; }
.btn-secondary {
    display: block; text-align: center; margin-top: 10px;
    background: transparent; color: #c9a84c;
    padding: 13px; border-radius: 12px;
    font-weight: 700; font-size: 0.9rem;
    border: 1px solid rgba(201,168,76,0.3); transition: all 0.15s;
}
.btn-secondary:hover { background: rgba(201,168,76,0.08); color: #c9a84c; }

/* Why us */
.why-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap: 20px; margin-top: 56px; }
.why-card { background: #0d0d0d; border: 1px solid rgba(255,255,255,0.05); border-radius: 18px; padding: 28px; }
.why-icon { font-size: 32px; margin-bottom: 14px; }
.why-card h4 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0 0 8px; }
.why-card p { color: #666; font-size: 0.85rem; line-height: 1.6; margin: 0; }

/* Newsletter */
.newsletter {
    background: linear-gradient(135deg,#0f0d08,#080808);
    border-top: 1px solid rgba(201,168,76,0.15);
    border-bottom: 1px solid rgba(201,168,76,0.15);
    padding: 80px 20px; text-align: center;
}
.nl-form { display: flex; gap: 12px; max-width: 440px; margin: 28px auto 0; flex-wrap: wrap; justify-content: center; }
.nl-input { flex: 1; min-width: 180px; padding: 13px 18px; border-radius: 999px; border: 1px solid rgba(201,168,76,0.25); background: #0d0d0d; color: #fff; font-size: 14px; }
.nl-input:focus { outline: none; border-color: #c9a84c; }
.nl-btn { background: #c9a84c; color: #080808; border: none; padding: 13px 28px; border-radius: 999px; font-weight: 800; cursor: pointer; font-size: 14px; white-space: nowrap; }
.nl-btn:hover { background: #d6b76a; }

/* CTA */
.cta-section { padding: 100px 20px; text-align: center; background: #080808; }

/* Divider */
.divider { border: none; border-top: 1px solid rgba(255,255,255,0.04); margin: 0; }

/* Msg */
.flash-msg { padding: 14px 20px; border-radius: 12px; max-width: 500px; margin: 0 auto 24px; font-size: 14px; }
.flash-msg.success { background: rgba(201,168,76,0.12); color: #f3e6b2; border: 1px solid rgba(201,168,76,0.3); }
.flash-msg.error { background: rgba(255,25,25,0.1); color: #ffb6b6; border: 1px solid rgba(255,25,25,0.3); }

@media (max-width:600px) {
    .hero-trust { gap: 16px; flex-direction: column; align-items: center; }
}
CSS;
require 'includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-badge">⚡ WORDPRESS PLUGIN & TOOLS PLATFORM</div>
        <h1>ระบบ <em>Affiliate</em> ครบวงจร<br>สำหรับ WooCommerce</h1>
        <p class="hero-sub">จัดการตัวแทน สร้างลิงก์ นับสถิติ — ในปลั๊กอินเดียว จ่ายครั้งเดียว ใช้ได้ตลอด</p>
        <div class="hero-cta">
            <a class="btn-gold" href="<?= url('affiliate-plugin.php') ?>">🔗 ดูปลั๊กอิน Affiliate</a>
            <a class="btn-ghost" href="<?= url('checkout.php') ?>">💎 ซื้อเลย $49.99</a>
        </div>
        <div class="hero-trust">
            <div class="trust-item"><span>✓</span> จ่ายครั้งเดียวใช้ได้ตลอด</div>
            <div class="trust-item"><span>✓</span> Auto Update ฟรี</div>
            <div class="trust-item"><span>✓</span> รับ License Key ทันที</div>
            <div class="trust-item"><span>✓</span> Support ทาง Email</div>
        </div>
    </div>
</section>

<main>

<?php if ($success || $error): ?>
<div style="padding:20px 20px 0;">
    <?php if ($success): ?><div class="flash-msg success"><?= sanitize($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="flash-msg error"><?= sanitize($error) ?></div><?php endif; ?>
</div>
<?php endif; ?>

<!-- ===== PRODUCTS ===== -->
<section class="section">
    <div class="section-inner">
        <div class="section-label">สินค้าและบริการ</div>
        <h2 class="section-title">ทุกอย่างที่ธุรกิจ<em>ออนไลน์ต้องการ</em></h2>
        <p class="section-sub">ปลั๊กอิน WordPress และเครื่องมือดิจิทัลสำหรับเจ้าของธุรกิจ E-commerce</p>

        <div class="products-grid">

            <!-- Plugin -->
            <div class="product-card featured">
                <span class="product-tag gold">🔥 BEST SELLER</span>
                <h3>GearGao Affiliate Pro</h3>
                <p class="desc">ปลั๊กอิน WordPress ระบบ Affiliate ครบวงจร จัดการตัวแทน สร้างลิงก์ นับคลิก พร้อม Dashboard ทั้งฝั่ง Admin และลูกค้า</p>
                <div class="product-price">$49.99</div>
                <div class="product-period">USD · จ่ายครั้งเดียว · ใช้ได้ตลอด</div>
                <ul class="product-features">
                    <li>ตัวแทนสมัครผ่าน My Account ได้เลย</li>
                    <li>Admin อนุมัติ/ปฏิเสธในคลิกเดียว</li>
                    <li>Dashboard สถิติแบบ Realtime</li>
                    <li>สร้างลิงก์ Affiliate ไม่จำกัด</li>
                    <li>ระบบ Auto Update อัตโนมัติ</li>
                    <li>รองรับ WooCommerce ทุกเวอร์ชัน</li>
                </ul>
                <div class="product-btn-wrap">
                    <a class="btn-primary" href="<?= url('affiliate-plugin.php') ?>">ดูรายละเอียด →</a>
                    <a class="btn-secondary" href="<?= url('checkout.php') ?>">💎 ซื้อเลย $49.99</a>
                </div>
            </div>

            <!-- Short URL -->
            <div class="product-card">
                <span class="product-tag outline">FREE / PRO</span>
                <h3>ย่อลิงก์ GearGaoPro</h3>
                <p class="desc">บริการย่อลิงก์พร้อมสถิติคลิก ใช้ได้ทันทีไม่ต้องติดตั้ง เหมาะสำหรับทุกคนที่ต้องการแชร์ลิงก์สั้นและติดตามผล</p>
                <div class="product-price" style="font-size:2rem;">ฟรี</div>
                <div class="product-period">30 วัน หรือ Pro 1 ปี เพียง $6.99 USD</div>
                <ul class="product-features">
                    <li>ย่อลิงก์ฟรี 30 วัน</li>
                    <li>ดูสถิติคลิกได้ทันที</li>
                    <li>Pro: ใช้งาน 1 ปีเต็ม</li>
                    <li>ไม่ต้องติดตั้งอะไรเพิ่ม</li>
                    <li>รองรับทุกอุปกรณ์</li>
                </ul>
                <div class="product-btn-wrap">
                    <a class="btn-primary" href="<?= url('short-url.php') ?>">ใช้งานฟรี →</a>
                    <a class="btn-secondary" href="<?= url('short-url.php') ?>">ดูแพ็กเกจ Pro $6.99</a>
                </div>
            </div>

        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== WHY US ===== -->
<section class="section" style="padding-top:80px;">
    <div class="section-inner">
        <div class="section-label">ทำไมต้องเรา</div>
        <h2 class="section-title">เชื่อถือได้ · <em>ใช้งานง่าย</em> · คุ้มราคา</h2>
        <div class="why-grid">
            <div class="why-card">
                <div class="why-icon">💎</div>
                <h4>จ่ายครั้งเดียว</h4>
                <p>ไม่มีค่า subscription รายเดือน ซื้อครั้งเดียวใช้ได้ตลอดชีพ</p>
            </div>
            <div class="why-card">
                <div class="why-icon">⚡</div>
                <h4>ติดตั้งง่ายใน 5 นาที</h4>
                <p>Upload zip → Activate → ใส่ License Key พร้อมใช้งานได้ทันที</p>
            </div>
            <div class="why-card">
                <div class="why-icon">🔄</div>
                <h4>Auto Update ฟรี</h4>
                <p>เมื่อมีเวอร์ชันใหม่ WordPress แจ้งเตือนให้กด Update ได้เลย</p>
            </div>
            <div class="why-card">
                <div class="why-icon">🛡️</div>
                <h4>ปลอดภัยได้มาตรฐาน</h4>
                <p>โค้ดตามมาตรฐาน WordPress ป้องกัน XSS, CSRF ครบ</p>
            </div>
            <div class="why-card">
                <div class="why-icon">📧</div>
                <h4>Support ทาง Email</h4>
                <p>ทีมตอบคำถามภายใน 24 ชั่วโมง ทุกวัน</p>
            </div>
            <div class="why-card">
                <div class="why-icon">🇹🇭</div>
                <h4>ทีมคนไทย</h4>
                <p>พัฒนาและ Support โดยคนไทย เข้าใจปัญหาธุรกิจไทย</p>
            </div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== NEWSLETTER ===== -->
<section class="newsletter" id="newsletter">
    <div class="section-inner" style="max-width:600px;">
        <?php if ($success): ?><div class="flash-msg success" style="margin-bottom:16px;"><?= sanitize($success) ?></div><?php endif; ?>
        <div class="section-label">NEWSLETTER</div>
        <h2 class="section-title" style="margin-bottom:12px;">รับข่าวสาร<em>ก่อนใคร</em></h2>
        <p style="color:#666;font-size:14px;">อัปเดตฟีเจอร์ใหม่ โปรโมชั่น และเคล็ดลับสำหรับ WooCommerce ส่งตรงถึง Email คุณ</p>
        <form method="post" action="<?= url('index.php') ?>#newsletter" class="nl-form">
            <input type="hidden" name="newsletter" value="1">
            <input class="nl-input" type="text" name="name" placeholder="ชื่อของคุณ">
            <input class="nl-input" type="email" name="email" placeholder="Email ของคุณ" required>
            <button class="nl-btn" type="submit">สมัครฟรี →</button>
        </form>
        <p style="color:#444;font-size:12px;margin-top:14px;">ไม่มี Spam · ยกเลิกได้ทุกเมื่อ</p>
    </div>
</section>

<!-- ===== CTA ===== -->
<section class="cta-section">
    <div class="section-inner" style="max-width:700px;">
        <div class="section-label">เริ่มต้นวันนี้</div>
        <h2 class="section-title">พร้อมสร้างระบบ<em> Affiliate</em> แล้วหรือยัง?</h2>
        <p style="color:#666;margin:0 0 40px;font-size:1rem;">จ่ายครั้งเดียว $49.99 · รับ License Key ทันที · Auto Update ฟรีตลอด</p>
        <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
            <a class="btn-gold" href="<?= url('affiliate-plugin.php') ?>" style="font-size:1rem;padding:16px 36px;">🔗 ดูรายละเอียดปลั๊กอิน</a>
            <a class="btn-ghost" href="<?= url('checkout.php') ?>" style="font-size:1rem;padding:15px 36px;">💎 ซื้อเลย $49.99</a>
        </div>
        <p style="color:#444;font-size:13px;margin-top:20px;">มีคำถาม? <a href="mailto:admin@geargaopro.com" style="color:#c9a84c;">admin@geargaopro.com</a></p>
    </div>
</section>

</main>
<?php require 'includes/footer.php'; ?>
