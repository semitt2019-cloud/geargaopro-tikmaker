<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'Contact | GearGaoPro';
$activePage = 'Contact';
$message = get_flash('success') ?? get_flash('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = sanitize($_POST['name'] ?? '');
    $email   = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $msg     = sanitize($_POST['message'] ?? '');
    if ($name && $email && $subject && $msg) {
        $settings = get_option('geargao_affiliate_settings', []) ?? [];
        $to = 'admin@geargaopro.com';
        $body = "ชื่อ: $name\nEmail: $email\nเรื่อง: $subject\n\nข้อความ:\n$msg";
        @mail($to, "Contact Form: $subject", $body, "From: $email");
        set_flash('success', '✅ ส่งข้อความเรียบร้อยแล้ว เราจะติดต่อกลับภายใน 24 ชั่วโมงครับ');
        header('Location: ' . url('contact.php'));
        exit;
    } else {
        $message = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    }
}

$pageStyles = <<<'CSS'
.contact-wrap { max-width: 800px; margin: 60px auto; padding: 0 20px; }
.contact-hero { text-align: center; margin-bottom: 48px; }
.contact-hero h1 { font-size: clamp(2rem,4vw,2.8rem); font-weight: 900; margin: 0 0 12px; }
.contact-hero h1 em { color: #c9a84c; font-style: normal; }
.contact-hero p { color: #777; font-size: 1rem; }
.contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; }
.contact-info { display: flex; flex-direction: column; gap: 20px; }
.contact-item { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 16px; padding: 24px; }
.contact-item .icon { font-size: 28px; margin-bottom: 10px; }
.contact-item h3 { font-size: 0.95rem; font-weight: 700; color: #fff; margin: 0 0 6px; }
.contact-item p { color: #666; font-size: 0.88rem; margin: 0; }
.contact-item a { color: #c9a84c; }
.contact-form { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 20px; padding: 32px; }
.contact-form h2 { font-size: 1.2rem; font-weight: 800; color: #fff; margin: 0 0 24px; }
.form-group { margin-bottom: 18px; }
.form-group label { display: block; font-size: 13px; font-weight: 600; color: #ccc; margin-bottom: 6px; }
.form-group input, .form-group textarea, .form-group select { background: #0d0d0d; border: 1.5px solid rgba(255,255,255,0.06); border-radius: 10px; color: #fff; padding: 11px 14px; font-size: 14px; transition: border-color 0.2s; }
.form-group input:focus, .form-group textarea:focus, .form-group select:focus { outline: none; border-color: #c9a84c; }
.form-group textarea { min-height: 120px; resize: vertical; }
.contact-btn { width: 100%; background: linear-gradient(135deg,#c9a84c,#d6b76a); color: #080808; border: none; padding: 14px; border-radius: 10px; font-weight: 800; font-size: 0.95rem; cursor: pointer; transition: opacity 0.15s; margin-top: 4px; }
.contact-btn:hover { opacity: 0.9; }
.msg { padding: 12px 16px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
.msg.success { background: rgba(201,168,76,0.12); color: #f3e6b2; border: 1px solid rgba(201,168,76,0.3); }
.msg.error { background: rgba(255,25,25,0.1); color: #ffb6b6; border: 1px solid rgba(255,25,25,0.3); }
@media (max-width: 600px) { .contact-grid { grid-template-columns: 1fr; } }
CSS;
require 'includes/header.php';
?>
<main>
<div class="contact-wrap">
    <div class="contact-hero">
        <h1>ติดต่อ<em>เรา</em></h1>
        <p>มีคำถาม? เราพร้อมช่วยเหลือทุกวัน ตอบกลับภายใน 24 ชั่วโมง</p>
    </div>
    <?php if ($message): ?>
    <div class="msg <?= strpos($message,'✅')!==false?'success':'error' ?>"><?= sanitize($message) ?></div>
    <?php endif; ?>
    <div class="contact-grid">
        <div class="contact-info">
            <div class="contact-item">
                <div class="icon">📧</div>
                <h3>Email</h3>
                <p><a href="mailto:admin@geargaopro.com">admin@geargaopro.com</a></p>
                <p style="margin-top:4px;">ตอบกลับภายใน 24 ชั่วโมง</p>
            </div>
            <div class="contact-item">
                <div class="icon">🌐</div>
                <h3>เว็บไซต์</h3>
                <p><a href="https://geargaopro.com">geargaopro.com</a></p>
            </div>
            <div class="contact-item">
                <div class="icon">⏰</div>
                <h3>เวลาทำการ</h3>
                <p>ทุกวัน 9:00 — 21:00 น.</p>
            </div>
            <div class="contact-item">
                <div class="icon">🇹🇭</div>
                <h3>ภาษา</h3>
                <p>Support ภาษาไทยและอังกฤษ</p>
            </div>
        </div>
        <div class="contact-form">
            <h2>ส่งข้อความหาเรา</h2>
            <form method="post">
                <div class="form-group">
                    <label>ชื่อ *</label>
                    <input type="text" name="name" required placeholder="ชื่อของคุณ">
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="your@email.com">
                </div>
                <div class="form-group">
                    <label>เรื่อง *</label>
                    <select name="subject" required>
                        <option value="">เลือกหัวข้อ</option>
                        <option value="ถามเรื่อง Plugin">ถามเรื่อง Plugin</option>
                        <option value="ปัญหาการใช้งาน">ปัญหาการใช้งาน</option>
                        <option value="License Key">License Key</option>
                        <option value="อื่นๆ">อื่นๆ</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>ข้อความ *</label>
                    <textarea name="message" required placeholder="เล่าปัญหาหรือคำถามของคุณ..."></textarea>
                </div>
                <button class="contact-btn" type="submit">📧 ส่งข้อความ →</button>
            </form>
        </div>
    </div>
</div>
</main>
<?php require 'includes/footer.php'; ?>
