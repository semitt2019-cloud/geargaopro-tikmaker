<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'About Us | GearGaoPro';
$activePage = 'About';
$pageStyles = <<<'CSS'
.about-hero { padding: 80px 20px; text-align: center; background: radial-gradient(ellipse at 50% 0%, rgba(201,168,76,0.08), transparent 60%); }
.about-hero h1 { font-size: clamp(2rem,4vw,3rem); font-weight: 900; margin: 0 0 16px; }
.about-hero h1 em { color: #c9a84c; font-style: normal; }
.about-hero p { color: #777; max-width: 560px; margin: 0 auto; font-size: 1rem; line-height: 1.8; }
.about-section { padding: 80px 20px; }
.about-inner { max-width: 900px; margin: 0 auto; }
.about-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(260px,1fr)); gap: 24px; margin: 48px 0; }
.about-card { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 20px; padding: 32px; text-align: center; }
.about-card .icon { font-size: 40px; margin-bottom: 16px; }
.about-card h3 { font-size: 1.1rem; font-weight: 700; color: #fff; margin: 0 0 10px; }
.about-card p { color: #666; font-size: 0.88rem; line-height: 1.7; margin: 0; }
.about-story { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 20px; padding: 40px; margin-bottom: 40px; }
.about-story h2 { font-size: 1.4rem; font-weight: 800; color: #c9a84c; margin: 0 0 16px; }
.about-story p { color: #888; line-height: 1.8; margin-bottom: 16px; }
.about-story p:last-child { margin: 0; }
CSS;
require 'includes/header.php';
?>
<div class="about-hero">
    <h1>เกี่ยวกับ <em>GearGaoPro</em></h1>
    <p>แพลตฟอร์มเครื่องมือดิจิทัลและ WordPress Plugin สำหรับธุรกิจออนไลน์ไทย</p>
</div>
<main>
<section class="about-section">
    <div class="about-inner">
        <div class="about-story">
            <h2>เรื่องราวของเรา</h2>
            <p>GearGaoPro เกิดจากความต้องการของนักพัฒนาและเจ้าของธุรกิจออนไลน์ไทยที่ต้องการเครื่องมือดิจิทัลที่ใช้งานง่าย ราคาคุ้มค่า และมี Support ภาษาไทย</p>
            <p>เราพัฒนา WordPress Plugin ระบบ Affiliate ที่ครบวงจร พร้อมเครื่องมือออนไลน์ฟรีอย่าง ย่อลิงก์ บีบอัด PDF และ QR Generator ทั้งหมดในแพลตฟอร์มเดียว</p>
            <p>ทีมงานของเราเป็นคนไทย เข้าใจปัญหาและความต้องการของธุรกิจไทย พร้อม Support ทุกวันผ่านทาง Email ครับ</p>
        </div>

        <div class="about-grid">
            <div class="about-card">
                <div class="icon">🇹🇭</div>
                <h3>ทีมคนไทย</h3>
                <p>พัฒนาและ Support โดยคนไทย เข้าใจปัญหาธุรกิจไทยอย่างแท้จริง</p>
            </div>
            <div class="about-card">
                <div class="icon">💎</div>
                <h3>จ่ายครั้งเดียว</h3>
                <p>ไม่มีค่า Subscription รายเดือน ซื้อครั้งเดียวใช้ได้ตลอด</p>
            </div>
            <div class="about-card">
                <div class="icon">⚡</div>
                <h3>ใช้งานง่าย</h3>
                <p>ออกแบบมาให้ติดตั้งและใช้งานได้ง่าย ไม่ต้องมีความรู้เทคนิค</p>
            </div>
            <div class="about-card">
                <div class="icon">📧</div>
                <h3>Support ดี</h3>
                <p>ทีมตอบคำถามภายใน 24 ชั่วโมง ทุกวัน ไม่ทอดทิ้งลูกค้า</p>
            </div>
            <div class="about-card">
                <div class="icon">🔄</div>
                <h3>Auto Update</h3>
                <p>อัปเดตฟีเจอร์ใหม่ให้ฟรีตลอด ผ่านระบบ Auto Update อัตโนมัติ</p>
            </div>
            <div class="about-card">
                <div class="icon">🛡️</div>
                <h3>ปลอดภัย</h3>
                <p>โค้ดตามมาตรฐาน WordPress ป้องกันภัยคุกคามครบทุกรูปแบบ</p>
            </div>
        </div>

        <div style="text-align:center;padding:40px 0;">
            <a href="<?= url('contact.php') ?>" style="display:inline-block;background:linear-gradient(135deg,#c9a84c,#d6b76a);color:#080808;padding:14px 36px;border-radius:999px;font-weight:800;font-size:1rem;">📧 ติดต่อเรา</a>
        </div>
    </div>
</section>
</main>
<?php require 'includes/footer.php'; ?>
