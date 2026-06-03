<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'PDF Tools ออนไลน์ฟรี — จัดการ PDF ครบชุด | GearGaoPro';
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
            <img src="<?= url('assets/img/logos/pdf-tools.svg') ?>" alt="PDF Tools Suite">
        </div>
        <div class="tool-meta">
            <h1>PDF Tools Suite</h1>
            <div class="tool-meta-row">
                <span class="tool-badge free">FREE</span>
                <span class="tool-ver">v1.0</span>
                <span class="tool-os">💻 ทุกอุปกรณ์</span>
                <span class="tool-ver">📅 31 พ.ค. 2569</span>
            </div>
            <p class="tool-desc">เครื่องมือจัดการ PDF ครบชุด รวม แบ่ง บีบ แปลง ใส่ลายน้ำ Merge และอีกมากมาย ฟรีทั้งหมด</p>
        </div>
        <div class="tool-actions">
            <div class="tool-price">ฟรี</div>
            <a class="btn-main" href="<?= url('pdf-tools.php') ?>">🚀 ใช้งานฟรี</a>
            <div class="tool-stats">
                <span>⬇️ 267 ดาวน์โหลด</span>
            </div>
        </div>
    </div>
</div>

<main>

<section class="section">
    <div class="section-inner">
        <div class="section-title">✨ ฟีเจอร์<em>หลัก</em></div>
        <div class="features-grid">
            <div class="feat-item">Merge PDF รวมหลายไฟล์</div>
<div class="feat-item">Split PDF แบ่งไฟล์</div>
<div class="feat-item">Compress PDF บีบอัด</div>
<div class="feat-item">แปลง PDF เป็น Word</div>
<div class="feat-item">ใส่ลายน้ำ PDF</div>
<div class="feat-item">ฟรีไม่มีค่าใช้จ่าย</div>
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
                    <h3>เลือกเครื่องมือ PDF</h3>
                    <p>เลือกเครื่องมือที่ต้องการ เช่น Merge, Split, Compress หรือ Convert</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">2</div>
                <div class="step-body">
                    <h3>อัปโหลดไฟล์ PDF</h3>
                    <p>อัปโหลดไฟล์ PDF รองรับหลายไฟล์พร้อมกัน</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">3</div>
                <div class="step-body">
                    <h3>ประมวลผลและดาวน์โหลด</h3>
                    <p>กดปุ่มประมวลผล รอสักครู่แล้วดาวน์โหลดไฟล์ผลลัพธ์ได้เลย</p>
                </div>
            </div>

        </div>
    </div>
</section>

<hr>

<div class="section">
    <div class="section-inner">
        <div class="cta-bar">
            <h2>พร้อมใช้งาน PDF Tools Suite แล้วหรือยัง?</h2>
            <p>เครื่องมือจัดการ PDF ครบชุด รวม แบ่ง บีบ แปลง ใส่ลายน้ำ Merge และอีกมากมาย ฟรีทั้งหมด</p>
            <a class="btn-main" href="<?= url('pdf-tools.php') ?>">🚀 ใช้งานฟรี</a>
        </div>
    </div>
</div>

</main>

<section class="seo-section">
    <div class="seo-inner">
        <h2>📚 บทความ: PDF Tools ออนไลน์คืออะไร?</h2>
        <div class="seo-qa">
            <h3>PDF Tools ออนไลน์คืออะไร?</h3>
            <p>PDF Tools ออนไลน์คือชุดเครื่องมือจัดการไฟล์ PDF ที่ใช้งานได้ทันทีผ่าน Browser ไม่ต้องติดตั้ง Adobe Acrobat หรือโปรแกรมราคาแพง</p>
        </div>
<div class="seo-qa">
            <h3>ทำอะไรได้บ้าง?</h3>
            <p>รวมหลาย PDF เป็นไฟล์เดียว, แบ่ง PDF ออกเป็นหลายไฟล์, บีบอัดขนาด, แปลงเป็น Word, Excel หรือรูปภาพ และใส่ลายน้ำ</p>
        </div>
<div class="seo-qa">
            <h3>ทำไมถึงฟรี?</h3>
            <p>GearGaoPro เชื่อว่าเครื่องมือพื้นฐานควรเข้าถึงได้ฟรี เราให้บริการฟรีเพื่อช่วยให้ทุกคนทำงานได้สะดวกขึ้น</p>
        </div>

    </div>
</section>

<?php require 'includes/footer.php'; ?>
