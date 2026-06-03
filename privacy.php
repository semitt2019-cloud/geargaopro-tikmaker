<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'นโยบายความเป็นส่วนตัว | GearGaoPro';
$activePage = 'นโยบาย';
$pageStyles = <<<'CSS'
.privacy-wrap { max-width: 800px; margin: 60px auto; padding: 0 20px 80px; }
.privacy-wrap h1 { font-size: clamp(1.8rem,3vw,2.5rem); font-weight: 900; margin: 0 0 8px; }
.privacy-wrap h1 em { color: #c9a84c; font-style: normal; }
.updated { color: #555; font-size: 13px; margin-bottom: 40px; display: block; }
.privacy-section { background: #111; border: 1px solid rgba(255,255,255,0.05); border-radius: 16px; padding: 28px; margin-bottom: 20px; }
.privacy-section h2 { font-size: 1.1rem; font-weight: 700; color: #c9a84c; margin: 0 0 14px; }
.privacy-section p { color: #888; font-size: 0.9rem; line-height: 1.8; margin: 0 0 12px; }
.privacy-section p:last-child { margin: 0; }
.privacy-section ul { color: #888; font-size: 0.9rem; line-height: 2; padding-left: 20px; margin: 0; }
CSS;
require 'includes/header.php';
?>
<main>
<div class="privacy-wrap">
    <h1>นโยบาย<em>ความเป็นส่วนตัว</em></h1>
    <span class="updated">อัปเดตล่าสุด: 1 มิถุนายน 2026</span>

    <div class="privacy-section">
        <h2>1. ข้อมูลที่เราเก็บรวบรวม</h2>
        <p>เราเก็บข้อมูลที่คุณให้โดยตรงเมื่อสมัครสมาชิกหรือซื้อสินค้า ได้แก่</p>
        <ul>
            <li>ชื่อ และที่อยู่ Email</li>
            <li>เบอร์โทรศัพท์ (กรณีซื้อสินค้า)</li>
            <li>ข้อมูลการชำระเงิน (ประมวลผลโดย MoneySpace)</li>
            <li>ประวัติการดาวน์โหลดและการใช้งาน</li>
        </ul>
    </div>

    <div class="privacy-section">
        <h2>2. วิธีที่เราใช้ข้อมูล</h2>
        <ul>
            <li>ส่ง License Key และสินค้าที่ซื้อ</li>
            <li>แจ้งอัปเดตและข่าวสารใหม่</li>
            <li>ให้บริการ Support และแก้ปัญหา</li>
            <li>ปรับปรุงบริการของเรา</li>
        </ul>
    </div>

    <div class="privacy-section">
        <h2>3. การแชร์ข้อมูล</h2>
        <p>เราไม่ขายหรือแชร์ข้อมูลส่วนตัวของคุณให้บุคคลภายนอก ยกเว้นในกรณีที่จำเป็นสำหรับการประมวลผลการชำระเงินผ่าน MoneySpace</p>
    </div>

    <div class="privacy-section">
        <h2>4. ความปลอดภัยของข้อมูล</h2>
        <p>เราใช้มาตรการรักษาความปลอดภัยที่เหมาะสมเพื่อปกป้องข้อมูลของคุณ รวมถึงการเข้ารหัสข้อมูลและการควบคุมการเข้าถึงอย่างเข้มงวด</p>
    </div>

    <div class="privacy-section">
        <h2>5. Cookies</h2>
        <p>เว็บไซต์ใช้ Session cookies เพื่อการทำงานของระบบ Login ไม่มีการใช้ cookies สำหรับการติดตามหรือโฆษณาครับ</p>
    </div>

    <div class="privacy-section">
        <h2>6. สิทธิ์ของคุณ</h2>
        <p>คุณมีสิทธิ์ขอดู แก้ไข หรือลบข้อมูลส่วนตัวของคุณได้ทุกเมื่อ ติดต่อเราได้ที่ <a href="mailto:admin@geargaopro.com" style="color:#c9a84c;">admin@geargaopro.com</a></p>
    </div>

    <div class="privacy-section">
        <h2>7. ติดต่อเรา</h2>
        <p>หากมีคำถามเกี่ยวกับนโยบายความเป็นส่วนตัว ติดต่อเราได้ที่ <a href="mailto:admin@geargaopro.com" style="color:#c9a84c;">admin@geargaopro.com</a> หรือ <a href="<?= url('contact.php') ?>" style="color:#c9a84c;">หน้า Contact</a></p>
    </div>
</div>
</main>
<?php require 'includes/footer.php'; ?>
