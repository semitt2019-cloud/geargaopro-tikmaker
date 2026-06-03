<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'Remove Background ฟรี — ลบพื้นหลังรูปด้วย AI | GearGaoPro';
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
            <img src="<?= url('assets/img/logos/remove-bg.svg') ?>" alt="Remove Background">
        </div>
        <div class="tool-meta">
            <h1>Remove Background</h1>
            <div class="tool-meta-row">
                <span class="tool-badge free">FREE</span>
                <span class="tool-ver">v1.0</span>
                <span class="tool-os">💻 ทุกอุปกรณ์</span>
                <span class="tool-ver">📅 31 พ.ค. 2569</span>
            </div>
            <p class="tool-desc">ลบพื้นหลังรูปภาพด้วย AI อัปโหลดรูปและรับผลลัพธ์ได้ทันที รองรับ JPG, PNG, WEBP ฟรี 100%</p>
        </div>
        <div class="tool-actions">
            <div class="tool-price">ฟรี</div>
            <a class="btn-main" href="<?= url('remove-bg.php') ?>">🚀 ลบพื้นหลัง</a>
            <div class="tool-stats">
                <span>⬇️ 198 ดาวน์โหลด</span>
            </div>
        </div>
    </div>
</div>

<main>

<section class="section">
    <div class="section-inner">
        <div class="section-title">✨ ฟีเจอร์<em>หลัก</em></div>
        <div class="features-grid">
            <div class="feat-item">ลบพื้นหลังด้วย AI</div>
<div class="feat-item">ฟรีไม่มีค่าใช้จ่าย</div>
<div class="feat-item">รองรับ JPG, PNG, WEBP</div>
<div class="feat-item">ผลลัพธ์รวดเร็ว</div>
<div class="feat-item">ไม่ต้องติดตั้งโปรแกรม</div>
<div class="feat-item">พื้นหลังโปร่งใส PNG</div>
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
                    <h3>เลือกรูปภาพ</h3>
                    <p>กดปุ่ม "เลือกไฟล์" แล้วเลือกรูปภาพที่ต้องการลบพื้นหลัง รองรับ JPG, PNG, WEBP</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">2</div>
                <div class="step-body">
                    <h3>อัปโหลดและประมวลผล</h3>
                    <p>กดปุ่ม "อัปโหลดและประมวลผล" AI จะวิเคราะห์และลบพื้นหลังให้อัตโนมัติ</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">3</div>
                <div class="step-body">
                    <h3>ดาวน์โหลดผลลัพธ์</h3>
                    <p>ดาวน์โหลดรูปภาพที่ลบพื้นหลังแล้วในรูปแบบ PNG พื้นหลังโปร่งใส นำไปใช้งานได้เลย</p>
                </div>
            </div>

        </div>
    </div>
</section>

<hr>

<div class="section">
    <div class="section-inner">
        <div class="cta-bar">
            <h2>พร้อมใช้งาน Remove Background แล้วหรือยัง?</h2>
            <p>ลบพื้นหลังรูปภาพด้วย AI อัปโหลดรูปและรับผลลัพธ์ได้ทันที รองรับ JPG, PNG, WEBP ฟรี 100%</p>
            <a class="btn-main" href="<?= url('remove-bg.php') ?>">🚀 ลบพื้นหลัง</a>
        </div>
    </div>
</div>

</main>

<section class="seo-section">
    <div class="seo-inner">
        <h2>📚 บทความ: ลบพื้นหลังรูปภาพทำอะไรได้บ้าง?</h2>
        <div class="seo-qa">
            <h3>ลบพื้นหลังรูปภาพทำอะไรได้บ้าง?</h3>
            <p>ลบพื้นหลังรูปภาพช่วยให้นำรูปไปวางบนพื้นหลังอื่นได้ เช่น ทำรูปโปรไฟล์, รูปสินค้าพื้นหลังขาว, สื่อการตลาด หรือนำไปตัดต่อกับรูปอื่น</p>
        </div>
<div class="seo-qa">
            <h3>AI ลบพื้นหลังแม่นยำแค่ไหน?</h3>
            <p>AI ปัจจุบันสามารถลบพื้นหลังได้แม่นยำมาก โดยเฉพาะรูปที่มีพื้นหลังชัดเจน เหมาะสำหรับรูปสินค้า รูปบุคคล และโลโก้</p>
        </div>
<div class="seo-qa">
            <h3>เหมาะสำหรับใคร?</h3>
            <p>เจ้าของร้านค้าออนไลน์ที่ต้องการรูปสินค้าพื้นหลังขาว, กราฟิกดีไซเนอร์, นักการตลาดที่ต้องการสื่อสวยงามโดยไม่ต้องใช้ Photoshop</p>
        </div>

    </div>
</section>

<?php require 'includes/footer.php'; ?>
