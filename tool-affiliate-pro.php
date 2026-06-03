<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'GearGao Affiliate Pro — ปลั๊กอิน Affiliate WordPress ครบวงจร | GearGaoPro';
$activePage = 'หน้าแรก';
$pageStyles = <<<'CSS'
* { box-sizing:border-box; }
.tool-hero { padding:60px 20px 40px; background:radial-gradient(ellipse at 50% 0%,rgba(201,168,76,0.08),transparent 60%); border-bottom:1px solid rgba(255,255,255,0.04); }
.tool-hero-inner { max-width:1100px; margin:0 auto; display:grid; grid-template-columns:auto 1fr auto; gap:32px; align-items:center; }
.tool-logo { width:100px; height:100px; border-radius:20px; background:#111; border:1px solid rgba(201,168,76,0.2); display:flex; align-items:center; justify-content:center; overflow:hidden; }
.tool-logo img { width:88px; height:88px; object-fit:contain; }
.tool-meta h1 { font-size:clamp(1.6rem,3vw,2.2rem); font-weight:900; margin:0 0 8px; color:#fff; }
.tool-meta-row { display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin-bottom:12px; }
.tool-badge { font-size:11px; font-weight:700; padding:3px 12px; border-radius:999px; }
.tool-badge.free { background:rgba(34,197,94,0.12); color:#4ade80; }
.tool-badge.paid { background:rgba(201,168,76,0.12); color:#c9a84c; }
.tool-ver { font-size:12px; color:#555; }
.tool-os { font-size:12px; color:#555; }
.tool-desc { color:#888; font-size:0.95rem; line-height:1.7; margin:0; }
.tool-actions { display:flex; flex-direction:column; gap:10px; align-items:flex-end; }
.btn-main { display:inline-block; background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; padding:13px 28px; border-radius:12px; font-weight:800; font-size:0.95rem; white-space:nowrap; transition:opacity 0.15s; }
.btn-main:hover { opacity:0.9; color:#080808; }
.tool-price { font-size:1.4rem; font-weight:900; color:#c9a84c; text-align:right; }
.tool-stats { display:flex; gap:20px; font-size:12px; color:#555; }
.section { padding:60px 20px; }
.section-inner { max-width:1100px; margin:0 auto; }
.section-title { font-size:1.2rem; font-weight:800; color:#fff; margin:0 0 24px; padding-bottom:12px; border-bottom:1px solid rgba(255,255,255,0.05); }
.section-title em { color:#c9a84c; font-style:normal; }
.features-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:14px; }
.feat-item { background:#111; border:1px solid rgba(255,255,255,0.05); border-radius:12px; padding:16px 18px; display:flex; align-items:center; gap:10px; font-size:0.88rem; color:#ccc; }
.feat-item::before { content:'✓'; color:#c9a84c; font-weight:900; flex-shrink:0; }
.guide-list { display:flex; flex-direction:column; gap:16px; }
.guide-step { background:#111; border:1px solid rgba(255,255,255,0.05); border-radius:14px; padding:22px 24px; display:flex; gap:18px; }
.step-num { width:36px; height:36px; border-radius:50%; background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; font-weight:900; font-size:16px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.step-body h3 { font-size:0.95rem; font-weight:700; color:#fff; margin:0 0 6px; }
.step-body p { color:#777; font-size:0.85rem; line-height:1.7; margin:0; }
.seo-section { background:#0d0d0d; border-top:1px solid rgba(255,255,255,0.04); padding:60px 20px; }
.seo-inner { max-width:800px; margin:0 auto; }
.seo-inner h2 { font-size:1.3rem; font-weight:900; color:#fff; margin:0 0 28px; }
.seo-qa { margin-bottom:28px; }
.seo-qa h3 { font-size:1rem; font-weight:700; color:#c9a84c; margin:0 0 10px; }
.seo-qa p { color:#777; font-size:0.9rem; line-height:1.8; margin:0; }
.cta-bar { background:linear-gradient(135deg,#0f0d08,#111); border:1px solid rgba(201,168,76,0.2); border-radius:20px; padding:40px; text-align:center; margin:40px 0; }
.cta-bar h2 { font-size:1.4rem; font-weight:900; color:#fff; margin:0 0 12px; }
.cta-bar p { color:#777; margin:0 0 24px; font-size:0.9rem; }
hr { border:none; border-top:1px solid rgba(255,255,255,0.04); margin:0; }
@media (max-width:700px) { .tool-hero-inner { grid-template-columns:1fr; } .tool-actions { align-items:flex-start; } }
CSS;
require 'includes/header.php';
?>

<div class="tool-hero">
    <div class="tool-hero-inner">
        <div class="tool-logo">
            <img src="<?= url('assets/img/logos/affiliate-pro.svg') ?>" alt="GearGao Affiliate Pro">
        </div>
        <div class="tool-meta">
            <h1>GearGao Affiliate Pro</h1>
            <div class="tool-meta-row">
                <span class="tool-badge paid">💎 PAID</span>
                <span class="tool-ver">v2.0.1</span>
                <span class="tool-os">💻 WordPress 5.0+</span>
                <span class="tool-ver">📅 1 มิ.ย. 2569</span>
            </div>
            <p class="tool-desc">ปลั๊กอิน WordPress ระบบ Affiliate ครบวงจร จัดการตัวแทนจำหน่าย สร้างลิงก์ นับสถิติคลิก พร้อม Dashboard สำหรับตัวแทนและ Admin</p>
        </div>
        <div class="tool-actions">
            <div class="tool-price">$49.99 USD</div>
            <a class="btn-main" href="<?= url('affiliate-plugin.php') ?>">💎 ซื้อเลย $49.99</a>
            <div class="tool-stats">
                <span>⬇️ 42 ดาวน์โหลด</span>
            </div>
        </div>
    </div>
</div>

<main>

<section class="section">
    <div class="section-inner">
        <div class="section-title">✨ ฟีเจอร์<em>หลัก</em></div>
        <div class="features-grid">
            <div class="feat-item">ตัวแทนสมัครผ่าน My Account ได้เลย</div>
<div class="feat-item">Admin อนุมัติ/ปฏิเสธในคลิกเดียว</div>
<div class="feat-item">Dashboard สถิติ Realtime</div>
<div class="feat-item">สร้างลิงก์ Affiliate ไม่จำกัด</div>
<div class="feat-item">ระบบ Auto Update อัตโนมัติ</div>
<div class="feat-item">รองรับ WooCommerce ทุกเวอร์ชัน</div>
        </div>
    </div>
</section>

<hr>

<section class="section">
    <div class="section-inner">
        <div class="section-title">📖 คู่มือ<em>การใช้งาน</em></div>
        <div class="guide-list">
            <div class="guide-step">
                <div class="step-num">1</div>
                <div class="step-body">
                    <h3>ดาวน์โหลดและติดตั้ง</h3>
                    <p>ซื้อ Plugin และรับ License Key ทาง Email จากนั้นเข้า WordPress Admin → Plugins → Add New → Upload Plugin อัปโหลดไฟล์ ZIP แล้วกด Activate</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">2</div>
                <div class="step-body">
                    <h3>กรอก License Key</h3>
                    <p>ไปที่ WordPress Admin → GearGao Affiliate → Settings กรอก License Key ที่ได้รับแล้วกด Save จะขึ้น ✅ Activate สำเร็จทันที</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">3</div>
                <div class="step-body">
                    <h3>ตั้งค่าเริ่มต้น</h3>
                    <p>กำหนด Email รับใบสมัคร และ Earnings Per Click (Baht) ใน Settings จากนั้น flush Permalinks ที่ Settings → Permalinks → Save</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">4</div>
                <div class="step-body">
                    <h3>รับใบสมัคร Affiliate</h3>
                    <p>ลูกค้า Login แล้วไปที่ My Account → แท็บ Affiliate กรอกข้อมูลสมัคร Admin รับแจ้งทาง Email</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">5</div>
                <div class="step-body">
                    <h3>อนุมัติและสร้างลิงก์</h3>
                    <p>ไปที่ GearGao Affiliate → Affiliate Applications กด ✅ อนุมัติ แล้วไปที่ Link Tracker สร้างลิงก์ให้ตัวแทนได้เลย</p>
                </div>
            </div>

        </div>
    </div>
</section>

<hr>

<div class="section">
    <div class="section-inner">
        <div class="cta-bar">
            <h2>พร้อมใช้งาน GearGao Affiliate Pro แล้วหรือยัง?</h2>
            <p>ปลั๊กอิน WordPress ระบบ Affiliate ครบวงจร จัดการตัวแทนจำหน่าย สร้างลิงก์ นับสถิติคลิก พร้อม Dashboard สำหรับตัวแทนและ Admin</p>
            <a class="btn-main" href="<?= url('affiliate-plugin.php') ?>">💎 ซื้อเลย $49.99</a>
        </div>
    </div>
</div>

</main>

<section class="seo-section">
    <div class="seo-inner">
        <h2>📚 บทความ: ปลั๊กอิน Affiliate WordPress คืออะไร?</h2>
        <div class="seo-qa">
            <h3>ปลั๊กอิน Affiliate WordPress คืออะไร?</h3>
            <p>ปลั๊กอิน Affiliate WordPress คือซอฟต์แวร์ที่ช่วยให้เจ้าของเว็บ WooCommerce จัดการระบบ Affiliate Marketing ได้ง่าย โดยไม่ต้องเขียนโค้ดเอง ตัวแทนสามารถสมัครผ่านหน้าเว็บ รับลิงก์แล้วนำไปโปรโมตสินค้าได้ทันที</p>
        </div>
<div class="seo-qa">
            <h3>GearGao Affiliate Pro ต่างจากปลั๊กอินอื่นอย่างไร?</h3>
            <p>ปลั๊กอินส่วนใหญ่เก็บค่า Subscription รายเดือน แต่ GearGao Affiliate Pro จ่ายครั้งเดียว $49.99 ใช้ได้ตลอด พร้อม Auto Update ฟรี, Support ภาษาไทย และ Dashboard สำหรับทั้งตัวแทนและ Admin</p>
        </div>
<div class="seo-qa">
            <h3>ทำไมต้องใช้ระบบ Affiliate Marketing?</h3>
            <p>การมีตัวแทนช่วยขายสินค้าช่วยเพิ่มยอดขายโดยไม่ต้องเพิ่มทีมการตลาด ตัวแทนได้รับ Commission จากการแนะนำสินค้า ทั้งสองฝ่ายได้ประโยชน์ และเจ้าของเว็บจ่ายเฉพาะเมื่อมีผลลัพธ์จริงเท่านั้น</p>
        </div>

    </div>
</section>

<?php require 'includes/footer.php'; ?>
