<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

$TOOL = 'qr-generator';

if (!isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/qr-generator.php'));
    exit;
}

$access  = tg_check($TOOL);
$message = null;
$qrSrc   = null;
$qrText  = sanitize($_POST['qr_text'] ?? 'https://geargaopro.com');
$qrColor = preg_replace('/[^0-9a-fA-F]/', '', $_POST['qr_color'] ?? '000000');
$qrBg    = preg_replace('/[^0-9a-fA-F]/', '', $_POST['qr_bg'] ?? 'ffffff');
$qrSize  = in_array((int)($_POST['qr_size'] ?? 300), [200,300,400,600]) ? (int)$_POST['qr_size'] : 300;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    if (!$access['ok']) {
        $message = ['type' => 'limit'];
    } elseif (trim($qrText) === '') {
        $message = ['type' => 'error', 'text' => 'กรุณากรอกข้อความหรือ URL'];
    } else {
        $encoded = urlencode($qrText);
        $qrSrc   = "https://chart.googleapis.com/chart?chs={$qrSize}x{$qrSize}&cht=qr&chl={$encoded}&chco={$qrColor}&choe=UTF-8";
        $message = ['type' => 'success', 'text' => 'สร้าง QR Code สำเร็จ!'];
        tg_record($_SESSION['customer_email'], $TOOL);
        $access = tg_check($TOOL);
    }
}

$pageTitle  = 'QR Code Generator ฟรี | GearGaoPro';
$activePage = 'โปรแกรม';
$pageStyles = '
.tool-wrap { max-width:800px; margin:40px auto; padding:0 20px; }
.tool-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
@media(max-width:600px){ .tool-grid{grid-template-columns:1fr;} }
.tool-card { background:#111; border:1px solid rgba(201,168,76,0.25); border-radius:20px; padding:28px; }
.tool-card h1 { font-size:1.5rem; color:#fff; margin:0 0 6px; }
.tool-card .sub { color:#888; font-size:0.88rem; margin:0 0 20px; }
label { display:block; font-size:13px; color:#aaa; font-weight:600; margin-bottom:6px; }
.form-group { margin-bottom:16px; }
textarea,input[type=text],input[type=number],select { background:#0d0d0d; border:1.5px solid rgba(255,255,255,0.08); border-radius:10px; color:#fff; padding:11px 14px; font-size:14px; transition:border-color 0.2s; }
textarea:focus,input:focus,select:focus { outline:none; border-color:#c9a84c; }
.color-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
.btn-gold { width:100%; background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; border:none; padding:13px; border-radius:12px; font-size:0.95rem; font-weight:800; cursor:pointer; }
.btn-gold:hover { opacity:0.9; }
.qr-preview { display:flex; flex-direction:column; align-items:center; justify-content:center; min-height:300px; background:#0d0d0d; border:1px solid rgba(201,168,76,0.15); border-radius:16px; padding:20px; }
.qr-placeholder { color:#333; font-size:5rem; }
.qr-img { border-radius:12px; max-width:100%; }
.msg { padding:12px 16px; border-radius:10px; font-size:0.88rem; margin-bottom:14px; }
.msg.error { background:rgba(255,25,25,0.08); color:#ffb6b6; border:1px solid rgba(255,25,25,0.25); }
.btn-dl { display:inline-block; background:#c9a84c; color:#080808; padding:10px 24px; border-radius:999px; font-weight:700; text-decoration:none; margin-top:14px; font-size:0.88rem; }
.btn-dl:hover { opacity:0.9; color:#080808; }
';
require 'includes/header.php';
echo tg_paywall_modal();
?>

<div class="tool-wrap">
    <h1 style="color:#fff;font-size:1.6rem;margin-bottom:4px;">🔲 QR Code Generator</h1>
    <p style="color:#888;margin:0 0 20px;font-size:0.9rem;">สร้าง QR Code ฟรี • ปรับสีและขนาดได้ • ดาวน์โหลดได้ทันที</p>

    <?= tg_badge($access) ?>

    <?php if ($message && $message['type'] === 'limit'): ?>
        <script>document.addEventListener('DOMContentLoaded', tgOpenModal);</script>
    <?php elseif ($message && $message['type'] === 'error'): ?>
        <div class="msg error"><?= sanitize($message['text']) ?></div>
    <?php endif; ?>

    <div class="tool-grid">
        <!-- Form -->
        <div class="tool-card">
            <form method="post">
                <div class="form-group">
                    <label>ข้อความหรือ URL</label>
                    <textarea name="qr_text" rows="4" style="width:100%;" placeholder="https://example.com หรือข้อความใดก็ได้"><?= sanitize($qrText) ?></textarea>
                </div>
                <div class="color-row form-group">
                    <div>
                        <label>สี QR Code</label>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <input type="color" id="qr_color_picker" value="#<?= $qrColor ?: '000000' ?>" oninput="document.getElementById('qr_color').value=this.value.replace('#','')" style="width:40px;height:40px;padding:2px;cursor:pointer;">
                            <input type="text" id="qr_color" name="qr_color" value="<?= $qrColor ?: '000000' ?>" maxlength="6" style="flex:1;" oninput="document.getElementById('qr_color_picker').value='#'+this.value">
                        </div>
                    </div>
                    <div>
                        <label>ขนาด (px)</label>
                        <select name="qr_size" style="width:100%;">
                            <option value="200" <?= $qrSize===200?'selected':'' ?>>200 × 200</option>
                            <option value="300" <?= $qrSize===300?'selected':'' ?>>300 × 300</option>
                            <option value="400" <?= $qrSize===400?'selected':'' ?>>400 × 400</option>
                            <option value="600" <?= $qrSize===600?'selected':'' ?>>600 × 600 (HD)</option>
                        </select>
                    </div>
                </div>
                <?php if ($access['ok']): ?>
                    <button class="btn-gold" type="submit" name="generate" value="1">สร้าง QR Code</button>
                <?php else: ?>
                    <button class="btn-gold" type="button" onclick="tgOpenModal()">🔒 อัปเกรดเพื่อใช้งาน</button>
                <?php endif; ?>
            </form>
        </div>

        <!-- Preview -->
        <div class="tool-card">
            <div class="qr-preview">
                <?php if ($qrSrc): ?>
                    <img src="<?= sanitize($qrSrc) ?>" alt="QR Code" class="qr-img" id="qr-img">
                    <a class="btn-dl" href="<?= sanitize($qrSrc) ?>" download="qrcode.png" target="_blank">⬇️ ดาวน์โหลด QR</a>
                <?php else: ?>
                    <div class="qr-placeholder">🔲</div>
                    <p style="color:#444;font-size:0.85rem;margin-top:12px;">QR Code จะแสดงที่นี่</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
