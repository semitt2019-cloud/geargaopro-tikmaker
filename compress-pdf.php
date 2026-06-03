<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

$TOOL = 'compress-pdf';

// Redirect ถ้ายังไม่ login
if (!isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/compress-pdf.php'));
    exit;
}

$access  = tg_check($TOOL);
$message = null;
$downloadLink = null;
$originalSize = null;
$compressedSize = null;
$savedPct = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['pdf_file'])) {
    if (!$access['ok']) {
        $message = ['type' => 'limit'];
    } else {
        $pdf = $_FILES['pdf_file'];
        $ext = strtolower(pathinfo($pdf['name'], PATHINFO_EXTENSION));

        if ($pdf['error'] !== UPLOAD_ERR_OK) {
            $message = ['type' => 'error', 'text' => 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์'];
        } elseif ($ext !== 'pdf') {
            $message = ['type' => 'error', 'text' => 'รองรับเฉพาะไฟล์ PDF เท่านั้น'];
        } else {
            $uploadDir = __DIR__ . '/uploads/compress';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $safeName      = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($pdf['name']));
            $originalPath  = $uploadDir . '/' . $safeName;
            $compressedName = 'compressed_' . $safeName;
            $compressedPath = $uploadDir . '/' . $compressedName;

            if (move_uploaded_file($pdf['tmp_name'], $originalPath)) {
                $compressed = false;

                // ลอง Ghostscript (ใช้งานได้บน server ส่วนใหญ่)
                if (function_exists('exec')) {
                    $gs = trim(shell_exec('which gs 2>/dev/null') ?: '');
                    if ($gs) {
                        $cmd = escapeshellcmd($gs) . ' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook -dNOPAUSE -dQUIET -dBATCH '
                             . '-sOutputFile=' . escapeshellarg($compressedPath) . ' ' . escapeshellarg($originalPath) . ' 2>/dev/null';
                        exec($cmd, $out, $code);
                        if ($code === 0 && file_exists($compressedPath)) $compressed = true;
                    }
                }

                // fallback: optimize PDF streams ด้วย PHP
                if (!$compressed) {
                    $raw = file_get_contents($originalPath);
                    // บีบ uncompressed streams
                    $optimized = preg_replace_callback(
                        '/stream\r?\n((?!.*FlateDecode)[\s\S]*?)\r?\nendstream/U',
                        function ($m) {
                            $data = $m[1];
                            if (strlen($data) < 20) return $m[0];
                            $gz = @gzcompress($data, 6);
                            return $gz ? "stream\r\n" . $gz . "\r\nendstream" : $m[0];
                        },
                        $raw
                    );
                    file_put_contents($compressedPath, $optimized ?? $raw);
                    $compressed = true;
                }

                if ($compressed && file_exists($compressedPath)) {
                    $originalSize   = filesize($originalPath);
                    $compressedSize = filesize($compressedPath);

                    // ถ้าไม่เล็กลงให้ใช้ต้นฉบับ
                    if ($compressedSize >= $originalSize) {
                        copy($originalPath, $compressedPath);
                        $compressedSize = $originalSize;
                    }

                    $savedPct    = $originalSize > 0 ? round((1 - $compressedSize / $originalSize) * 100, 1) : 0;
                    $downloadLink = 'uploads/compress/' . $compressedName;
                    $message     = ['type' => 'success', 'text' => "บีบอัดสำเร็จ! ลดขนาด {$savedPct}%"];

                    // บันทึกการใช้งาน
                    tg_record($_SESSION['customer_email'], $TOOL);
                    // อัปเดต access หลัง record
                    $access = tg_check($TOOL);
                } else {
                    $message = ['type' => 'error', 'text' => 'ไม่สามารถบีบอัดไฟล์ได้ โปรดลองอีกครั้ง'];
                }
                @unlink($originalPath);
            } else {
                $message = ['type' => 'error', 'text' => 'ไม่สามารถบันทึกไฟล์ได้'];
            }
        }
    }
}

$pageTitle  = 'Compress PDF ออนไลน์ฟรี | GearGaoPro';
$activePage = 'โปรแกรม';
$pageStyles = '
.tool-wrap { max-width:720px; margin:40px auto; padding:0 20px; }
.tool-card { background:#111; border:1px solid rgba(201,168,76,0.25); border-radius:20px; padding:32px; }
.tool-card h1 { font-size:1.6rem; color:#fff; margin:0 0 8px; }
.tool-card .sub { color:#888; font-size:0.9rem; margin:0 0 24px; }
.upload-zone { border:2px dashed rgba(201,168,76,0.4); border-radius:14px; padding:40px 20px; text-align:center; cursor:pointer; transition:all 0.2s; margin-bottom:16px; }
.upload-zone:hover,.upload-zone.dragover { border-color:#c9a84c; background:rgba(201,168,76,0.05); }
.upload-zone input[type=file] { display:none; }
.upload-zone .icon { font-size:2.5rem; margin-bottom:8px; }
.upload-zone p { color:#888; font-size:0.9rem; margin:4px 0; }
.upload-zone .fname { color:#c9a84c; font-size:0.88rem; margin-top:8px; display:none; }
.btn-gold { width:100%; background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; border:none; padding:14px; border-radius:12px; font-size:1rem; font-weight:800; cursor:pointer; transition:opacity 0.2s; }
.btn-gold:hover { opacity:0.9; }
.btn-gold:disabled { opacity:0.4; cursor:not-allowed; }
.msg { padding:14px 18px; border-radius:12px; margin-bottom:16px; font-size:0.9rem; }
.msg.success { background:rgba(201,168,76,0.1); color:#f3e6b2; border:1px solid rgba(201,168,76,0.3); }
.msg.error { background:rgba(255,25,25,0.08); color:#ffb6b6; border:1px solid rgba(255,25,25,0.3); }
.result { background:#0d0d0d; border:1px solid rgba(201,168,76,0.25); border-radius:14px; padding:20px; margin-top:16px; }
.result h3 { color:#c9a84c; margin:0 0 12px; font-size:1.1rem; }
.stat-row { display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-bottom:16px; }
.stat-item { text-align:center; background:#111; border-radius:10px; padding:12px; }
.stat-item .val { color:#fff; font-size:1.1rem; font-weight:700; }
.stat-item .lbl { color:#555; font-size:11px; margin-top:4px; }
.btn-dl { display:inline-block; background:#c9a84c; color:#080808; padding:12px 28px; border-radius:999px; font-weight:700; text-decoration:none; }
.btn-dl:hover { opacity:0.9; color:#080808; }
';
require 'includes/header.php';
echo tg_paywall_modal();
?>

<div class="tool-wrap">
    <div class="tool-card">
        <h1>📦 Compress PDF</h1>
        <p class="sub">บีบอัดไฟล์ PDF ลดขนาดโดยไม่เสียคุณภาพ • ฟรี <?= FREE_USES ?> ครั้ง/Email</p>

        <?= tg_badge($access) ?>

        <?php if ($message && $message['type'] === 'limit'): ?>
            <script>document.addEventListener('DOMContentLoaded', tgOpenModal);</script>
        <?php elseif ($message && $message['type'] !== 'limit'): ?>
            <div class="msg <?= $message['type'] ?>"><?= sanitize($message['text']) ?></div>
        <?php endif; ?>

        <?php if (!$access['ok'] && $access['reason'] === 'limit'): ?>
            <div class="msg error">ครบ <?= FREE_USES ?> ครั้งฟรีแล้ว — <a href="#" onclick="tgOpenModal();return false;" style="color:#c9a84c;">อัปเกรดเพื่อใช้งานต่อ</a></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" id="compress-form">
            <div class="upload-zone" id="drop-zone" onclick="document.getElementById('pdf-input').click()">
                <input type="file" id="pdf-input" name="pdf_file" accept="application/pdf" required onchange="showFile(this)">
                <div class="icon">📄</div>
                <p><strong>คลิกหรือลากไฟล์ PDF มาวาง</strong></p>
                <p>รองรับไฟล์ PDF ทุกขนาด</p>
                <p class="fname" id="file-name"></p>
            </div>
            <?php if ($access['ok']): ?>
                <button class="btn-gold" type="submit" id="submit-btn">บีบอัดไฟล์ PDF</button>
            <?php else: ?>
                <button class="btn-gold" type="button" onclick="tgOpenModal()">🔒 อัปเกรดเพื่อใช้งาน</button>
            <?php endif; ?>
        </form>

        <?php if ($downloadLink): ?>
        <div class="result">
            <h3>✅ บีบอัดสำเร็จ!</h3>
            <div class="stat-row">
                <div class="stat-item">
                    <div class="val"><?= number_format($originalSize/1024, 0) ?> KB</div>
                    <div class="lbl">ขนาดเดิม</div>
                </div>
                <div class="stat-item">
                    <div class="val"><?= number_format($compressedSize/1024, 0) ?> KB</div>
                    <div class="lbl">หลังบีบอัด</div>
                </div>
                <div class="stat-item">
                    <div class="val" style="color:#4ade80;"><?= $savedPct ?>%</div>
                    <div class="lbl">ลดลง</div>
                </div>
            </div>
            <a class="btn-dl" href="<?= sanitize($downloadLink) ?>" download>⬇️ ดาวน์โหลด PDF</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
var dropZone = document.getElementById('drop-zone');
function showFile(input) {
    if (input.files[0]) {
        document.getElementById('file-name').style.display = 'block';
        document.getElementById('file-name').textContent = '📎 ' + input.files[0].name + ' (' + (input.files[0].size/1024).toFixed(0) + ' KB)';
    }
}
['dragover','dragenter'].forEach(function(e){ dropZone.addEventListener(e, function(ev){ ev.preventDefault(); dropZone.classList.add('dragover'); }); });
['dragleave','drop'].forEach(function(e){ dropZone.addEventListener(e, function(ev){ ev.preventDefault(); dropZone.classList.remove('dragover'); }); });
dropZone.addEventListener('drop', function(ev) {
    var files = ev.dataTransfer.files;
    if (files[0]) { document.getElementById('pdf-input').files = files; showFile(document.getElementById('pdf-input')); }
});
document.getElementById('compress-form').addEventListener('submit', function() {
    var btn = document.getElementById('submit-btn');
    if (btn) { btn.disabled = true; btn.textContent = 'กำลังบีบอัด...'; }
});
</script>
<?php require 'includes/footer.php'; ?>
