<?php
require_once __DIR__ . '/config.php';

$page = basename($_SERVER['PHP_SELF']);
$message = get_flash('success') ?? get_flash('error');
$customerEmail = $_SESSION['customer_email'] ?? '';
$customerName  = $_SESSION['customer_name'] ?? '';

// Handle newsletter signup
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['newsletter_signup'])) {
    $nlEmail = sanitize($_POST['nl_email'] ?? '');
    $nlName  = sanitize($_POST['nl_name'] ?? '');
    if ($nlEmail && filter_var($nlEmail, FILTER_VALIDATE_EMAIL)) {
        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare("INSERT IGNORE INTO users (name, email, role) VALUES (:name, :email, 'customer')");
            $stmt->execute(['name' => $nlName ?: 'สมาชิก', 'email' => $nlEmail]);
            set_flash('success', 'สมัครสมาชิกเรียบร้อยแล้ว! ขอบคุณที่สนใจครับ 🎉');
        } catch (PDOException $e) {
            set_flash('error', 'เกิดข้อผิดพลาด กรุณาลองใหม่');
        }
    } else {
        set_flash('error', 'กรุณากรอก Email ให้ถูกต้อง');
    }
    header('Location: ' . url('affiliate-plugin.php') . '#newsletter');
    exit;
}

$pageTitle  = 'GearGao Affiliate Pro — ปลั๊กอิน Affiliate WordPress ครบวงจร | GearGaoPro';
$activePage = 'สินค้า';
$pageStyles = <<<'CSS'
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Noto Sans Thai', Arial, sans-serif; background: #0f0f0f; color: #ffffff; }
.navbar { background: #0a0a0a; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid rgba(201,168,76,0.2); position: sticky; top: 0; z-index: 100; }
.navbar a { color: #cccccc; margin-left: 16px; text-decoration: none; font-weight: 500; transition: color 0.2s; }
.navbar a:hover, .navbar a.active { color: #c9a84c; }
.brand-logo { display: flex; align-items: center; gap: 10px; }
.brand-logo svg { height: 40px; width: auto; }

/* Hero */
.hero { background: linear-gradient(135deg, #0a0a0a 0%, #1a1208 50%, #0a0a0a 100%); padding: 80px 20px; text-align: center; border-bottom: 1px solid rgba(201,168,76,0.2); }
.hero-badge { display: inline-block; background: rgba(201,168,76,0.15); border: 1px solid rgba(201,168,76,0.4); color: #c9a84c; padding: 6px 18px; border-radius: 999px; font-size: 13px; font-weight: 700; margin-bottom: 24px; letter-spacing: 1px; }
.hero h1 { font-size: clamp(2rem,5vw,3.5rem); font-weight: 900; margin: 0 0 20px; line-height: 1.1; }
.hero h1 span { color: #c9a84c; }
.hero p { font-size: 1.15rem; color: #aaa; max-width: 640px; margin: 0 auto 36px; line-height: 1.7; }
.hero-cta { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
.btn-gold { background: linear-gradient(135deg,#c9a84c,#d6b76a); color: #0a0a0a; padding: 16px 36px; border-radius: 999px; font-weight: 800; font-size: 1rem; text-decoration: none; transition: transform 0.15s, box-shadow 0.15s; box-shadow: 0 4px 20px rgba(201,168,76,0.3); display: inline-block; }
.btn-gold:hover { transform: translateY(-2px); box-shadow: 0 8px 28px rgba(201,168,76,0.4); color: #0a0a0a; }
.btn-outline-gold { background: transparent; color: #c9a84c; padding: 15px 36px; border-radius: 999px; font-weight: 700; font-size: 1rem; text-decoration: none; border: 2px solid #c9a84c; display: inline-block; transition: all 0.15s; }
.btn-outline-gold:hover { background: rgba(201,168,76,0.1); color: #c9a84c; }
.hero-price { margin-top: 24px; font-size: 0.9rem; color: #888; }
.hero-price strong { color: #c9a84c; font-size: 1.4rem; }

/* Stats bar */
.stats-bar { background: #111; border-bottom: 1px solid rgba(201,168,76,0.15); padding: 24px 20px; }
.stats-inner { max-width: 1080px; margin: 0 auto; display: grid; grid-template-columns: repeat(4,1fr); gap: 20px; text-align: center; }
.stat-item .num { font-size: 2rem; font-weight: 800; color: #c9a84c; }
.stat-item .label { font-size: 12px; color: #888; margin-top: 4px; }

/* Sections */
.section { padding: 80px 20px; }
.section-inner { max-width: 1080px; margin: 0 auto; }
.section-title { font-size: clamp(1.6rem,3vw,2.4rem); font-weight: 800; margin: 0 0 12px; text-align: center; }
.section-sub { color: #888; text-align: center; font-size: 1rem; margin: 0 0 56px; }
.section-title span { color: #c9a84c; }

/* Features grid */
.features-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(300px,1fr)); gap: 24px; }
.feature-card { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.2); border-radius: 20px; padding: 28px; transition: border-color 0.2s, transform 0.2s; }
.feature-card:hover { border-color: rgba(201,168,76,0.5); transform: translateY(-4px); }
.feature-icon { font-size: 36px; margin-bottom: 16px; }
.feature-card h3 { font-size: 1.1rem; font-weight: 700; margin: 0 0 10px; color: #fff; }
.feature-card p { color: #888; font-size: 0.9rem; line-height: 1.7; margin: 0; }

/* How it works */
.steps { display: grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap: 24px; }
.step { text-align: center; padding: 32px 20px; }
.step-num { width: 56px; height: 56px; border-radius: 50%; background: linear-gradient(135deg,#c9a84c,#d6b76a); color: #0a0a0a; font-size: 1.4rem; font-weight: 900; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; }
.step h3 { font-size: 1rem; font-weight: 700; margin: 0 0 10px; }
.step p { color: #888; font-size: 0.88rem; line-height: 1.6; margin: 0; }

/* Screenshots */
.screenshots { display: grid; grid-template-columns: repeat(auto-fit,minmax(280px,1fr)); gap: 20px; }
.screenshot-card { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.2); border-radius: 16px; overflow: hidden; }
.screenshot-mockup { background: #111; padding: 24px; min-height: 180px; display: flex; align-items: center; justify-content: center; }
.screenshot-label { padding: 16px 20px; }
.screenshot-label strong { display: block; font-size: 0.95rem; color: #fff; margin-bottom: 4px; }
.screenshot-label span { font-size: 0.82rem; color: #888; }

/* Mockup UI */
.mockup-dashboard { background: #0f0f0f; border-radius: 12px; padding: 16px; width: 100%; }
.mockup-header { background: #1a1a1a; border-radius: 8px; padding: 10px 14px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: center; }
.mockup-header span { font-size: 12px; color: #c9a84c; font-weight: 700; }
.mockup-stats { display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; margin-bottom: 12px; }
.mockup-stat { background: #1a1a1a; border-radius: 8px; padding: 10px; text-align: center; }
.mockup-stat .mn { font-size: 18px; font-weight: 800; color: #c9a84c; }
.mockup-stat .ml { font-size: 10px; color: #666; }
.mockup-row { background: #1a1a1a; border-radius: 8px; padding: 10px 12px; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center; }
.mockup-row span { font-size: 11px; color: #aaa; }
.mockup-badge { background: rgba(201,168,76,0.2); color: #c9a84c; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: 700; }
.mockup-badge.green { background: rgba(34,197,94,0.15); color: #4ade80; }

/* Pricing */
.pricing-card { background: #1a1a1a; border: 2px solid #c9a84c; border-radius: 24px; padding: 40px; max-width: 500px; margin: 0 auto; text-align: center; box-shadow: 0 0 60px rgba(201,168,76,0.15); }
.pricing-badge { display: inline-block; background: #c9a84c; color: #0a0a0a; padding: 4px 16px; border-radius: 999px; font-size: 12px; font-weight: 800; margin-bottom: 20px; letter-spacing: 1px; }
.pricing-price { font-size: 4rem; font-weight: 900; color: #c9a84c; line-height: 1; margin: 16px 0 4px; }
.pricing-period { color: #888; font-size: 0.9rem; margin-bottom: 32px; }
.pricing-features { list-style: none; padding: 0; margin: 0 0 36px; text-align: left; }
.pricing-features li { padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.05); color: #ccc; font-size: 0.92rem; display: flex; align-items: center; gap: 10px; }
.pricing-features li::before { content: '✓'; color: #c9a84c; font-weight: 900; flex-shrink: 0; }
.pricing-guarantee { margin-top: 20px; font-size: 0.82rem; color: #888; }

/* Testimonials */
.testimonials { display: grid; grid-template-columns: repeat(auto-fit,minmax(280px,1fr)); gap: 20px; }
.testimonial { background: #1a1a1a; border: 1px solid rgba(255,255,255,0.06); border-radius: 16px; padding: 24px; }
.testimonial-text { font-size: 0.9rem; color: #ccc; line-height: 1.7; margin-bottom: 16px; font-style: italic; }
.testimonial-author { display: flex; align-items: center; gap: 12px; }
.testimonial-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg,#c9a84c,#8b6914); display: flex; align-items: center; justify-content: center; font-weight: 800; color: #0a0a0a; font-size: 16px; }
.testimonial-name { font-size: 0.88rem; font-weight: 700; color: #fff; }
.testimonial-role { font-size: 0.78rem; color: #888; }
.stars { color: #c9a84c; font-size: 12px; margin-bottom: 2px; }

/* FAQ */
.faq-list { max-width: 720px; margin: 0 auto; }
.faq-item { border-bottom: 1px solid rgba(255,255,255,0.06); padding: 20px 0; }
.faq-q { font-size: 1rem; font-weight: 700; color: #fff; cursor: pointer; display: flex; justify-content: space-between; align-items: center; }
.faq-q::after { content: '+'; color: #c9a84c; font-size: 1.4rem; font-weight: 300; }
.faq-a { color: #888; font-size: 0.9rem; line-height: 1.7; margin-top: 12px; }

/* SEO Article */
.article { max-width: 800px; margin: 0 auto; }
.article h2 { font-size: 1.5rem; color: #fff; margin: 40px 0 16px; }
.article h3 { font-size: 1.1rem; color: #c9a84c; margin: 28px 0 12px; }
.article p { color: #aaa; line-height: 1.8; margin-bottom: 16px; }
.article ul { color: #aaa; line-height: 2; padding-left: 20px; }

/* Newsletter */
.newsletter-section { background: linear-gradient(135deg,#1a1208,#0f0f0f); border-top: 1px solid rgba(201,168,76,0.2); border-bottom: 1px solid rgba(201,168,76,0.2); padding: 80px 20px; text-align: center; }
.newsletter-form { display: flex; gap: 12px; max-width: 480px; margin: 32px auto 0; flex-wrap: wrap; justify-content: center; }
.nl-input { flex: 1; min-width: 200px; padding: 14px 18px; border-radius: 999px; border: 1px solid rgba(201,168,76,0.3); background: #111; color: #fff; font-size: 0.95rem; }
.nl-input:focus { outline: none; border-color: #c9a84c; }
.nl-btn { background: #c9a84c; color: #0a0a0a; border: none; padding: 14px 28px; border-radius: 999px; font-weight: 800; cursor: pointer; font-size: 0.95rem; white-space: nowrap; }
.nl-btn:hover { opacity: 0.9; }

/* CTA Bottom */
.cta-bottom { background: #0a0a0a; padding: 80px 20px; text-align: center; }
.cta-bottom h2 { font-size: clamp(1.8rem,4vw,3rem); font-weight: 900; margin: 0 0 16px; }
.cta-bottom p { color: #888; margin: 0 0 40px; font-size: 1rem; }

/* Message */
.msg { padding: 14px 20px; border-radius: 12px; margin-bottom: 24px; font-size: 0.9rem; }
.msg.success { background: rgba(201,168,76,0.12); color: #f3e6b2; border: 1px solid rgba(201,168,76,0.3); }
.msg.error { background: rgba(255,25,25,0.1); color: #ffb6b6; border: 1px solid rgba(255,25,25,0.3); }

/* Divider */
.divider { border: none; border-top: 1px solid rgba(255,255,255,0.05); margin: 0; }

@media (max-width: 600px) {
    .stats-inner { grid-template-columns: repeat(2,1fr); }
    .hero h1 { font-size: 2rem; }
}
CSS;

require 'includes/header.php';
?>

<!-- ===== HERO ===== -->
<section class="hero">
    <div class="hero-badge">🔗 WORDPRESS PLUGIN — AFFILIATE PRO</div>
    <h1>ระบบ <span>Affiliate</span> ครบวงจร<br>สำหรับ WooCommerce</h1>
    <p>จัดการตัวแทนจำหน่าย สร้างลิงก์ย่อ นับสถิติคลิก พร้อม Dashboard สำหรับลูกค้าและ Admin — ติดตั้งง่าย พร้อมใช้ทันที</p>
    <div class="hero-cta">
        <a class="btn-gold" href="<?= url('checkout.php') ?>">💎 ซื้อเลย — $49.99 USD</a>
        <a class="btn-outline-gold" href="#features">ดูฟีเจอร์ทั้งหมด →</a>
    </div>
    <div class="hero-price">จ่ายครั้งเดียว · <strong>$49.99</strong> · ใช้ได้ตลอด · อัปเดตฟรี</div>
</section>

<!-- ===== STATS ===== -->
<div class="stats-bar">
    <div class="stats-inner">
        <div class="stat-item"><div class="num">10+</div><div class="label">ลูกค้าที่ใช้งาน</div></div>
        <div class="stat-item"><div class="num">100%</div><div class="label">WordPress Compatible</div></div>
        <div class="stat-item"><div class="num">v2.0</div><div class="label">เวอร์ชันล่าสุด</div></div>
        <div class="stat-item"><div class="num">24/7</div><div class="label">Support ทาง Email</div></div>
    </div>
</div>

<main>

<?php if ($message): ?>
<div class="section-inner" style="padding: 20px;">
    <div class="msg <?= strpos($message, 'เรียบร้อย') !== false || strpos($message, '🎉') !== false ? 'success' : 'error' ?>"><?= sanitize($message) ?></div>
</div>
<?php endif; ?>

<!-- ===== FEATURES ===== -->
<section class="section" id="features">
    <div class="section-inner">
        <h2 class="section-title">ฟีเจอร์ที่ <span>ครบครัน</span></h2>
        <p class="section-sub">ทุกอย่างที่คุณต้องการสำหรับระบบ Affiliate บน WordPress</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🔗</div>
                <h3>ย่อลิงก์ Affiliate อัตโนมัติ</h3>
                <p>สร้างลิงก์สั้นสำหรับแต่ละตัวแทนได้ไม่จำกัด พร้อมระบบ redirect ที่รวดเร็วและแม่นยำ</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Dashboard ตัวแทนแบบ Realtime</h3>
                <p>ตัวแทนดูยอดคลิก ลิงก์ที่แชร์ และรายได้โดยประมาณได้เองในหน้า My Account</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">👥</div>
                <h3>จัดการตัวแทนสะดวก</h3>
                <p>Admin รับใบสมัคร อนุมัติ หรือปฏิเสธได้ในคลิกเดียว พร้อมดูรายงานรายบุคคล</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">💰</div>
                <h3>ตั้งค่า Commission ยืดหยุ่น</h3>
                <p>กำหนด % Commission ให้แต่ละลิงก์ได้อิสระ คำนวณรายได้อัตโนมัติ</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📧</div>
                <h3>ส่งอีเมลแจ้งเตือนอัตโนมัติ</h3>
                <p>แจ้งผลอนุมัติ/ปฏิเสธใบสมัครทางอีเมลอัตโนมัติ ลด workload Admin</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔑</div>
                <h3>ระบบ License Key</h3>
                <p>ปลดล็อกฟีเจอร์ Pro ด้วย License Key ง่ายๆ พร้อมระบบ Auto Update จาก geargaopro.com</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📱</div>
                <h3>รองรับมือถือ 100%</h3>
                <p>UI ทุกหน้าออกแบบ Responsive ใช้งานได้ดีทั้งบน Desktop และ Mobile</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛡️</div>
                <h3>ปลอดภัยตามมาตรฐาน WordPress</h3>
                <p>ใช้ Nonce, sanitize, escape ครบ ป้องกัน XSS, CSRF และ SQL Injection</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">⚡</div>
                <h3>ติดตั้งง่ายใน 5 นาที</h3>
                <p>Upload zip ผ่าน WordPress Admin แล้ว Activate ได้เลย ไม่ต้องแก้โค้ด</p>
            </div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== HOW IT WORKS ===== -->
<section class="section" id="how-it-works">
    <div class="section-inner">
        <h2 class="section-title">วิธีการ<span>ทำงาน</span></h2>
        <p class="section-sub">เริ่มต้นได้ง่ายๆ ใน 4 ขั้นตอน</p>
        <div class="steps">
            <div class="step">
                <div class="step-num">1</div>
                <h3>ลูกค้าสมัคร</h3>
                <p>ลูกค้า Login เว็บแล้วกดแท็บ "Affiliate" ใน My Account กรอกข้อมูลและอัปโหลดเอกสาร</p>
            </div>
            <div class="step">
                <div class="step-num">2</div>
                <h3>Admin อนุมัติ</h3>
                <p>Admin ตรวจเอกสาร กด ✅ อนุมัติ ระบบส่งอีเมลแจ้งผลให้ลูกค้าอัตโนมัติ</p>
            </div>
            <div class="step">
                <div class="step-num">3</div>
                <h3>สร้างลิงก์</h3>
                <p>Admin สร้างลิงก์ Affiliate ให้ลูกค้า กำหนด URL สินค้าและ % Commission</p>
            </div>
            <div class="step">
                <div class="step-num">4</div>
                <h3>แชร์และรับเงิน</h3>
                <p>ลูกค้าเห็นลิงก์ใน Dashboard คัดลอกแชร์ได้เลย ระบบนับคลิกและคำนวณรายได้อัตโนมัติ</p>
            </div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== SCREENSHOTS / MOCKUP ===== -->
<section class="section" id="demo">
    <div class="section-inner">
        <h2 class="section-title">หน้าตา<span>ของระบบ</span></h2>
        <p class="section-sub">UI สวยงาม ใช้งานง่าย ทั้งฝั่ง Admin และลูกค้า</p>
        <div class="screenshots">

            <div class="screenshot-card">
                <div class="screenshot-mockup">
                    <div class="mockup-dashboard" style="width:100%;">
                        <div class="mockup-header">
                            <span>🔗 GearGao Affiliate</span>
                            <span style="color:#4ade80;font-size:11px;">✅ PRO ACTIVE</span>
                        </div>
                        <div class="mockup-stats">
                            <div class="mockup-stat"><div class="mn">12</div><div class="ml">Affiliates</div></div>
                            <div class="mockup-stat"><div class="mn">847</div><div class="ml">คลิก</div></div>
                            <div class="mockup-stat"><div class="mn">34</div><div class="ml">ลิงก์</div></div>
                        </div>
                        <div class="mockup-row"><span>📋 ใบสมัครใหม่</span><span class="mockup-badge">3 ราย</span></div>
                        <div class="mockup-row"><span>⚡ Quick Actions</span><span style="color:#c9a84c;font-size:11px;">→</span></div>
                    </div>
                </div>
                <div class="screenshot-label">
                    <strong>Admin Dashboard</strong>
                    <span>ดูภาพรวมและจัดการได้ทันที</span>
                </div>
            </div>

            <div class="screenshot-card">
                <div class="screenshot-mockup">
                    <div class="mockup-dashboard" style="width:100%;">
                        <div class="mockup-header">
                            <span>👤 สมชาย ใจดี</span>
                            <span class="mockup-badge green">✅ อนุมัติแล้ว</span>
                        </div>
                        <div class="mockup-stats">
                            <div class="mockup-stat"><div class="mn">5</div><div class="ml">ลิงก์</div></div>
                            <div class="mockup-stat"><div class="mn">234</div><div class="ml">คนดู</div></div>
                            <div class="mockup-stat"><div class="mn">฿580</div><div class="ml">รายได้</div></div>
                        </div>
                        <div class="mockup-row"><span>geargao.com/go/abc123</span><span class="mockup-badge">📋</span></div>
                        <div class="mockup-row"><span>geargao.com/go/xyz456</span><span class="mockup-badge">📋</span></div>
                    </div>
                </div>
                <div class="screenshot-label">
                    <strong>Affiliate Dashboard (ลูกค้า)</strong>
                    <span>ดูลิงก์ คนดู และรายได้ของตัวเอง</span>
                </div>
            </div>

            <div class="screenshot-card">
                <div class="screenshot-mockup">
                    <div class="mockup-dashboard" style="width:100%;">
                        <div class="mockup-header">
                            <span>📋 ใบสมัคร Affiliate</span>
                            <span style="color:#aaa;font-size:11px;">5 รายการ</span>
                        </div>
                        <div class="mockup-row">
                            <span>สมชาย ใจดี</span>
                            <span class="mockup-badge green">✅ อนุมัติ</span>
                        </div>
                        <div class="mockup-row">
                            <span>สมหญิง รักดี</span>
                            <span class="mockup-badge" style="background:rgba(251,191,36,0.2);color:#fbbf24;">⏳ รอ</span>
                        </div>
                        <div class="mockup-row">
                            <span>มานพ ขยัน</span>
                            <span style="display:flex;gap:4px;"><span class="mockup-badge green">✅</span><span class="mockup-badge" style="background:rgba(239,68,68,0.15);color:#f87171;">❌</span></span>
                        </div>
                    </div>
                </div>
                <div class="screenshot-label">
                    <strong>จัดการใบสมัคร</strong>
                    <span>อนุมัติหรือปฏิเสธได้ในคลิกเดียว</span>
                </div>
            </div>

        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== PRICING ===== -->
<section class="section" id="pricing">
    <div class="section-inner">
        <h2 class="section-title">ราคา<span>ที่คุ้มค่า</span></h2>
        <p class="section-sub">จ่ายครั้งเดียว ใช้ได้ตลอด ไม่มีค่ารายเดือน</p>
        <div class="pricing-card">
            <div class="pricing-badge">🔥 BEST VALUE</div>
            <h3 style="margin:0;font-size:1.3rem;">GearGao Affiliate Pro</h3>
            <div class="pricing-price">$49.99</div>
            <div class="pricing-period">USD · จ่ายครั้งเดียว · ใช้ได้ตลอด</div>
            <ul class="pricing-features">
                <li>ระบบ Affiliate ครบวงจรสำหรับ WooCommerce</li>
                <li>ตัวแทนสมัครผ่าน My Account ได้เลย</li>
                <li>Dashboard สำหรับตัวแทนและ Admin</li>
                <li>อนุมัติ/ปฏิเสธใบสมัครได้ในคลิกเดียว</li>
                <li>สร้างลิงก์ Affiliate ไม่จำกัด (Pro)</li>
                <li>ระบบนับคลิกและคำนวณ Commission</li>
                <li>ส่งอีเมลแจ้งเตือนอัตโนมัติ</li>
                <li>Auto Update จาก geargaopro.com</li>
                <li>รองรับ WordPress 5.0+ และ WooCommerce</li>
                <li>Support ทาง Email ตลอด</li>
            </ul>
            <a class="btn-gold" href="<?= url('checkout.php') ?>" style="display:block;text-align:center;font-size:1.1rem;padding:18px;">
                💎 ซื้อเลย $49.99 USD
            </a>
            <div class="pricing-guarantee">🔒 ปลอดภัย · ชำระผ่าน MoneySpace · รับ License Key ทันที</div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== TESTIMONIALS ===== -->
<section class="section" id="reviews">
    <div class="section-inner">
        <h2 class="section-title">ความ<span>คิดเห็น</span>ลูกค้า</h2>
        <p class="section-sub">จากผู้ใช้งานจริง</p>
        <div class="testimonials">
            <div class="testimonial">
                <div class="stars">★★★★★</div>
                <div class="testimonial-text">"ติดตั้งง่ายมาก แค่ upload zip แล้ว activate ก็ใช้ได้เลย ระบบสมัคร Affiliate ผ่าน My Account นี่สะดวกมากครับ ลูกค้าไม่งง"</div>
                <div class="testimonial-author">
                    <div class="testimonial-avatar">ก</div>
                    <div>
                        <div class="testimonial-name">กฤษณ์ เทคโนบิส</div>
                        <div class="testimonial-role">เจ้าของร้าน WooCommerce</div>
                    </div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars">★★★★★</div>
                <div class="testimonial-text">"ราคาคุ้มมาก จ่ายครั้งเดียวใช้ได้ตลอด ระบบ Dashboard ตัวแทนนี่ลูกค้าชอบมาก เห็นสถิติของตัวเองได้ชัดเจน"</div>
                <div class="testimonial-author">
                    <div class="testimonial-avatar">ส</div>
                    <div>
                        <div class="testimonial-name">สิริมา ออนไลน์</div>
                        <div class="testimonial-role">Digital Marketing Manager</div>
                    </div>
                </div>
            </div>
            <div class="testimonial">
                <div class="stars">★★★★☆</div>
                <div class="testimonial-text">"Support ตอบเร็ว มีปัญหาตอนติดตั้งครั้งแรก แต่ทีมช่วยแก้ให้ได้ภายใน 1 ชั่วโมง ระบบ Auto Update ก็ดีมาก"</div>
                <div class="testimonial-author">
                    <div class="testimonial-avatar">ว</div>
                    <div>
                        <div class="testimonial-name">วิชัย ขายดี</div>
                        <div class="testimonial-role">เจ้าของ E-commerce</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== FAQ ===== -->
<section class="section" id="faq">
    <div class="section-inner">
        <h2 class="section-title">คำถาม<span>ที่พบบ่อย</span></h2>
        <p class="section-sub">มีข้อสงสัย? เราตอบไว้แล้ว</p>
        <div class="faq-list">
            <div class="faq-item">
                <div class="faq-q">ต้องใช้ WooCommerce ไหม?</div>
                <div class="faq-a">ใช่ครับ Plugin นี้ออกแบบมาให้ทำงานร่วมกับ WooCommerce โดยเฉพาะ รองรับ WooCommerce 5.0 ขึ้นไปครับ</div>
            </div>
            <div class="faq-item">
                <div class="faq-q">ซื้อแล้วได้รับ License Key ยังไง?</div>
                <div class="faq-a">หลังชำระเงินผ่าน MoneySpace สำเร็จ ระบบจะส่ง License Key ทาง Email ที่กรอกไว้ทันทีครับ จากนั้นเอาไปกรอกใน WordPress Admin → GearGao Affiliate → Settings ได้เลยครับ</div>
            </div>
            <div class="faq-item">
                <div class="faq-q">อัปเดตเวอร์ชันใหม่ต้องจ่ายเพิ่มไหม?</div>
                <div class="faq-a">ไม่ต้องครับ ซื้อครั้งเดียวได้รับ Update ฟรีตลอด เมื่อมีเวอร์ชันใหม่จะขึ้นแจ้งเตือนใน WordPress Admin ให้กด Update ได้เลยครับ</div>
            </div>
            <div class="faq-item">
                <div class="faq-q">ตัวแทนต้องสมัครสมาชิกเว็บแยกไหม?</div>
                <div class="faq-a">ไม่ต้องครับ ตัวแทนใช้ account WooCommerce เดิมของเว็บคุณได้เลย Login แล้วไปที่แท็บ "Affiliate" ใน My Account แล้วกรอกข้อมูลสมัครได้ทันทีครับ</div>
            </div>
            <div class="faq-item">
                <div class="faq-q">ใช้กับ WordPress หลายเว็บได้ไหม?</div>
                <div class="faq-a">License Key 1 ใบใช้ได้กับ 1 โดเมนครับ หากต้องการใช้หลายเว็บ กรุณาซื้อเพิ่มหรือติดต่อเราเพื่อขอแพ็กเกจพิเศษครับ</div>
            </div>
            <div class="faq-item">
                <div class="faq-q">มี Support ไหม?</div>
                <div class="faq-a">มีครับ Support ทาง Email ตลอด ติดต่อได้ที่ admin@geargaopro.com ทีมตอบภายใน 24 ชั่วโมงครับ</div>
            </div>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== SEO ARTICLE ===== -->
<section class="section" id="article" style="background:#0d0d0d;">
    <div class="section-inner">
        <div class="article">
            <h2 class="section-title" style="text-align:left;">ปลั๊กอิน Affiliate WordPress <span>คืออะไร?</span></h2>

            <h3>ระบบ Affiliate Marketing บน WordPress คืออะไร</h3>
            <p>Affiliate Marketing หรือการตลาดแบบพันธมิตร คือรูปแบบที่เจ้าของเว็บอนุญาตให้บุคคลภายนอก (ตัวแทน/Affiliate) นำลิงก์สินค้าไปโปรโมต เมื่อมีคนคลิกลิงก์และซื้อสินค้า ตัวแทนจะได้รับ Commission ตามที่ตกลงไว้</p>

            <h3>ทำไมต้องใช้ GearGao Affiliate Pro?</h3>
            <p>Plugin ส่วนใหญ่ในตลาดมีราคาแพง หรือเก็บค่า subscription รายเดือน GearGao Affiliate Pro จ่ายครั้งเดียว $49.99 ใช้ได้ตลอด ครบทุกฟีเจอร์ที่ธุรกิจ E-commerce ต้องการ ไม่ว่าจะเป็นระบบสมัคร, Dashboard, การนับคลิก หรือการจัดการ Commission</p>

            <h3>ฟีเจอร์ที่ทำให้แตกต่าง</h3>
            <ul>
                <li>ตัวแทนสมัครผ่าน My Account ได้เลย ไม่ต้องมีหน้าแยก</li>
                <li>Admin อนุมัติ/ปฏิเสธได้ในคลิกเดียวพร้อมส่ง Email อัตโนมัติ</li>
                <li>Dashboard ตัวแทนแสดงสถิติแบบ Realtime</li>
                <li>ระบบ Auto Update ไม่ต้องลบ Plugin ทิ้งทุกครั้ง</li>
                <li>รองรับ WordPress + WooCommerce ทุกเวอร์ชัน</li>
            </ul>

            <h3>เหมาะกับธุรกิจแบบไหน?</h3>
            <p>เหมาะกับธุรกิจ E-commerce บน WooCommerce ที่ต้องการขยายช่องทางการขายผ่านตัวแทน ไม่ว่าจะเป็นร้านค้าออนไลน์, ธุรกิจดิจิทัล, หรือบริการ Subscription ที่ต้องการระบบ Referral ที่จัดการได้ง่ายและโปร่งใส</p>

            <h3>ติดตั้งยากไหม?</h3>
            <p>ง่ายมากครับ แค่ดาวน์โหลด ZIP → Upload ใน WordPress Admin → กด Activate แล้วกรอก License Key ใน Settings ก็พร้อมใช้งานทันทีครับ ไม่ต้องแก้โค้ดเลยสักบรรทัด</p>
        </div>
    </div>
</section>

<hr class="divider">

<!-- ===== NEWSLETTER ===== -->
<section class="newsletter-section" id="newsletter">
    <div class="section-inner">
        <?php if ($message): ?>
        <div class="msg <?= strpos($message,'🎉') !== false ? 'success' : 'error' ?>" style="max-width:480px;margin:0 auto 20px;"><?= sanitize($message) ?></div>
        <?php endif; ?>
        <h2 class="section-title">สมัคร<span>สมาชิก</span>ฟรี</h2>
        <p style="color:#888;max-width:480px;margin:0 auto;">รับข่าวสาร อัปเดตฟีเจอร์ใหม่ และโปรโมชั่นพิเศษก่อนใคร</p>
        <form method="post" action="<?= url('affiliate-plugin.php') ?>#newsletter" class="newsletter-form">
            <input type="hidden" name="newsletter_signup" value="1">
            <input class="nl-input" type="text" name="nl_name" placeholder="ชื่อของคุณ">
            <input class="nl-input" type="email" name="nl_email" placeholder="Email ของคุณ" required>
            <button class="nl-btn" type="submit">สมัครฟรี →</button>
        </form>
        <p style="color:#555;font-size:12px;margin-top:16px;">ไม่มี Spam · ยกเลิกได้ทุกเมื่อ</p>
    </div>
</section>

<!-- ===== CTA BOTTOM ===== -->
<section class="cta-bottom">
    <div class="section-inner">
        <h2>พร้อมเริ่มระบบ<span style="color:#c9a84c;"> Affiliate</span> แล้วหรือยัง?</h2>
        <p>จ่ายครั้งเดียว $49.99 · ใช้ได้ตลอด · รับ License Key ทันทีหลังชำระเงิน</p>
        <a class="btn-gold" href="<?= url('checkout.php') ?>" style="font-size:1.1rem;padding:18px 48px;">💎 ซื้อเลยตอนนี้ — $49.99 USD</a>
        <p style="color:#555;font-size:13px;margin-top:20px;">มีคำถาม? ติดต่อ <a href="mailto:admin@geargaopro.com" style="color:#c9a84c;">admin@geargaopro.com</a></p>
    </div>
</section>

</main>

<?php require 'includes/footer.php'; ?>
