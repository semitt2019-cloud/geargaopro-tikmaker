<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'ย่อลิงก์ GearGaoPro — URL Shortener พร้อมสถิติคลิกฟรี | GearGaoPro';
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
            <img src="<?= url('assets/img/logos/short-url.svg') ?>" alt="ย่อลิงก์ GearGaoPro">
        </div>
        <div class="tool-meta">
            <h1>ย่อลิงก์ GearGaoPro</h1>
            <div class="tool-meta-row">
                <span class="tool-badge free">FREE</span>
                <span class="tool-ver">v1.0</span>
                <span class="tool-os">💻 ทุกอุปกรณ์</span>
                <span class="tool-ver">📅 1 มิ.ย. 2569</span>
            </div>
            <p class="tool-desc">บริการย่อ URL พร้อมสถิติคลิก ใช้ได้ทันทีไม่ต้องติดตั้ง เหมาะสำหรับทุกคนที่ต้องการแชร์ลิงก์สั้นและติดตามผล</p>
        </div>
        <div class="tool-actions">
            <div style="display:flex;flex-direction:column;gap:6px;text-align:right;">
                <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                    <span style="font-size:0.72rem;font-weight:700;color:#4ade80;background:rgba(34,197,94,0.12);padding:2px 10px;border-radius:999px;">FREE</span>
                    <span style="color:#ccc;font-size:0.85rem;font-weight:600;">15 วัน ฟรี</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                    <span style="font-size:0.72rem;font-weight:700;color:#c9a84c;background:rgba(201,168,76,0.12);padding:2px 10px;border-radius:999px;">รายปี</span>
                    <span style="color:#c9a84c;font-size:1.1rem;font-weight:900;">฿99</span>
                    <span style="color:#666;font-size:0.78rem;">≈ $2.83 USD / ปี</span>
                </div>
                <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                    <span style="font-size:0.72rem;font-weight:700;color:#a78bfa;background:rgba(167,139,250,0.12);padding:2px 10px;border-radius:999px;">ตลอดชีพ</span>
                    <span style="color:#fff;font-size:1.1rem;font-weight:900;">฿200</span>
                    <span style="color:#666;font-size:0.78rem;">≈ $5.71 USD ครั้งเดียว</span>
                </div>
            </div>
            <a class="btn-main" href="<?= url('short-url.php') ?>">🔗 ย่อลิงก์เลย</a>
            <div class="tool-stats">
                <span>⬇️ 186 ดาวน์โหลด</span>
            </div>
        </div>
    </div>
</div>

<main>

<section class="section">
    <div class="section-inner">
        <div class="section-title">✨ ฟีเจอร์<em>หลัก</em></div>
        <div class="features-grid">
            <div class="feat-item">สมัครฟรีด้วยอีเมล</div>
<div class="feat-item">ย่อลิงก์ฟรี 15 วัน</div>
<div class="feat-item">ดูสถิติคลิกได้ทันที</div>
<div class="feat-item">รายปี 99 บาท — ใช้ได้ 1 ปีเต็ม</div>
<div class="feat-item">ตลอดชีพ 200 บาท — ไม่มีหมดอายุ</div>
<div class="feat-item">รองรับทุกอุปกรณ์</div>
        </div>
    </div>
</section>

<hr>

<section class="section">
    <div class="section-inner">
        <div class="section-title">💎 แผน<em>ราคา</em></div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;">
            <div style="background:#111;border:1px solid rgba(255,255,255,0.07);border-radius:16px;padding:28px 24px;text-align:center;">
                <div style="font-size:0.8rem;font-weight:700;color:#4ade80;letter-spacing:1px;margin-bottom:12px;">FREE</div>
                <div style="font-size:2.2rem;font-weight:900;color:#fff;margin-bottom:4px;">฿0</div>
                <div style="font-size:0.85rem;color:#666;margin-bottom:20px;">/ 15 วัน</div>
                <ul style="list-style:none;padding:0;margin:0 0 24px;text-align:left;">
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;สมัครฟรีด้วยอีเมล</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;ย่อลิงก์ได้ทันที</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;">✓ &nbsp;ดูสถิติคลิกพื้นฐาน</li>
                </ul>
                <a class="btn-main" href="<?= url('short-url.php') ?>" style="display:block;text-align:center;">เริ่มใช้ฟรี</a>
            </div>
            <div style="background:#111;border:2px solid #c9a84c;border-radius:16px;padding:28px 24px;text-align:center;position:relative;">
                <div style="position:absolute;top:-13px;left:50%;transform:translateX(-50%);background:#c9a84c;color:#080808;font-size:0.72rem;font-weight:800;padding:3px 16px;border-radius:999px;white-space:nowrap;">แนะนำ</div>
                <div style="font-size:0.8rem;font-weight:700;color:#c9a84c;letter-spacing:1px;margin-bottom:12px;">ANNUAL</div>
                <div style="font-size:2.2rem;font-weight:900;color:#c9a84c;margin-bottom:2px;">฿99</div>
                <div style="font-size:0.8rem;color:#888;margin-bottom:2px;">~$2.83 USD</div>
                <div style="font-size:0.85rem;color:#666;margin-bottom:20px;">/ 1 ปี</div>
                <ul style="list-style:none;padding:0;margin:0 0 24px;text-align:left;">
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;ใช้งานลิงก์ได้ 1 ปีเต็ม</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;สถิติคลิกละเอียด</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;">✓ &nbsp;รองรับทุกอุปกรณ์</li>
                </ul>
                <a class="btn-main" href="<?= url('short-url.php') ?>" style="display:block;text-align:center;">เลือกแผนนี้</a>
            </div>
            <div style="background:#111;border:1px solid rgba(255,255,255,0.07);border-radius:16px;padding:28px 24px;text-align:center;">
                <div style="font-size:0.8rem;font-weight:700;color:#a78bfa;letter-spacing:1px;margin-bottom:12px;">LIFETIME</div>
                <div style="font-size:2.2rem;font-weight:900;color:#fff;margin-bottom:2px;">฿200</div>
                <div style="font-size:0.8rem;color:#888;margin-bottom:2px;">~$5.71 USD</div>
                <div style="font-size:0.85rem;color:#666;margin-bottom:20px;">/ จ่ายครั้งเดียว</div>
                <ul style="list-style:none;padding:0;margin:0 0 24px;text-align:left;">
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;ลิงก์ไม่มีวันหมดอายุ</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;border-bottom:1px solid rgba(255,255,255,0.04);">✓ &nbsp;จ่ายครั้งเดียวตลอดชีพ</li>
                    <li style="color:#ccc;font-size:0.85rem;padding:6px 0;">✓ &nbsp;คุ้มค่าที่สุด</li>
                </ul>
                <a class="btn-main" href="<?= url('short-url.php') ?>" style="display:block;text-align:center;">เลือกแผนนี้</a>
            </div>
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
                    <h3>เข้าหน้าย่อลิงก์</h3>
                    <p>เปิดหน้าย่อลิงก์ กรอก URL ที่ต้องการย่อ แล้วเลือกแผนที่เหมาะกับคุณ (ฟรี / ฿99/ปี / ฿200 ตลอดชีพ)</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">2</div>
                <div class="step-body">
                    <h3>วาง URL และย่อ</h3>
                    <p>วาง URL ยาวในช่องที่กำหนด แล้วกดปุ่ม "ย่อลิงก์" ระบบสร้างลิงก์สั้นให้ทันที</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">3</div>
                <div class="step-body">
                    <h3>คัดลอกและแชร์</h3>
                    <p>คัดลอกลิงก์สั้นที่ได้แล้วนำไปแชร์บน Social Media, Line, Email ได้เลย</p>
                </div>
            </div>
<div class="guide-step">
                <div class="step-num">4</div>
                <div class="step-body">
                    <h3>ดูสถิติคลิก</h3>
                    <p>Login เข้าระบบแล้วดูได้ว่าลิงก์มีคนคลิกไปแล้วกี่ครั้ง</p>
                </div>
            </div>

        </div>
    </div>
</section>

<hr>

<div class="section">
    <div class="section-inner">
        <div class="cta-bar">
            <h2>พร้อมใช้งาน ย่อลิงก์ GearGaoPro แล้วหรือยัง?</h2>
            <p>บริการย่อ URL พร้อมสถิติคลิก ใช้ได้ทันทีไม่ต้องติดตั้ง เหมาะสำหรับทุกคนที่ต้องการแชร์ลิงก์สั้นและติดตามผล</p>
            <a class="btn-main" href="<?= url('short-url.php') ?>">🔗 ย่อลิงก์เลย</a>
        </div>
    </div>
</div>

</main>

<section class="seo-section">
    <div class="seo-inner">
        <h2>📚 บทความ: ย่อลิงก์คืออะไร?</h2>
        <div class="seo-qa">
            <h3>ย่อลิงก์คืออะไร?</h3>
            <p>การย่อลิงก์ (URL Shortener) คือการแปลง URL ยาวๆ ให้สั้นลง เพื่อให้จำง่าย แชร์ได้สะดวก และดูเป็นระเบียบมากขึ้น เหมาะสำหรับการแชร์บน Social Media ที่มีจำกัดตัวอักษร</p>
        </div>
<div class="seo-qa">
            <h3>ประโยชน์ของการย่อลิงก์</h3>
            <p>นอกจากลิงก์จะสั้นลงแล้ว ยังสามารถติดตามสถิติได้ว่ามีคนคลิกกี่ครั้ง จากช่องทางไหน ทำให้รู้ว่าการตลาดของเราได้ผลหรือไม่ เหมาะสำหรับการวัดผล Campaign</p>
        </div>
<div class="seo-qa">
            <h3>เหมาะสำหรับใคร?</h3>
            <p>เหมาะสำหรับ นักการตลาด, Influencer, เจ้าของธุรกิจ หรือใครก็ตามที่ต้องการแชร์ลิงก์และวัดผลว่ามีคนสนใจมากแค่ไหน</p>
        </div>

    </div>
</section>

<?php require 'includes/footer.php'; ?>
