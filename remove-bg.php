<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

$TOOL = 'remove-bg';

if (!isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/remove-bg.php'));
    exit;
}

$access     = tg_check($TOOL);
$message    = null;
$resultUrl  = null;
$origUrl    = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    if (!$access['ok']) {
        $message = ['type' => 'limit'];
    } else {
        $img     = $_FILES['image'];
        $allowed = ['jpg','jpeg','png','webp'];
        $ext     = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));

        if ($img['error'] !== UPLOAD_ERR_OK) {
            $message = ['type' => 'error', 'text' => 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์'];
        } elseif (!in_array($ext, $allowed, true)) {
            $message = ['type' => 'error', 'text' => 'รองรับเฉพาะ JPG, PNG, WEBP เท่านั้น'];
        } elseif ($img['size'] > 10 * 1024 * 1024) {
            $message = ['type' => 'error', 'text' => 'ไฟล์ต้องมีขนาดไม่เกิน 10 MB'];
        } else {
            $dir      = __DIR__ . '/uploads/remove-bg';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name     = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($img['name']));
            $origPath = $dir . '/' . $name;

            if (move_uploaded_file($img['tmp_name'], $origPath)) {
                $origUrl = 'uploads/remove-bg/' . $name;
                $resultPath = $dir . '/nobg_' . $name;

                // ลอง remove.bg API ถ้ามี key
                $removeBgKey = getenv('REMOVEBG_API_KEY') ?: '';
                $done = false;

                if ($removeBgKey) {
                    $ch = curl_init('https://api.remove.bg/v1.0/removebg');
                    curl_setopt_array($ch, [
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POST           => true,
                        CURLOPT_POSTFIELDS     => ['image_file' => new CURLFile($origPath), 'size' => 'auto'],
                        CURLOPT_HTTPHEADER     => ['X-Api-Key: ' . $removeBgKey],
                    ]);
                    $res  = curl_exec($ch);
                    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($code === 200 && $res) {
                        file_put_contents($resultPath, $res);
                        $resultUrl = 'uploads/remove-bg/nobg_' . $name;
                        $done = true;
                    }
                }

                // fallback: PHP GD ลบพื้นหลังสีขาว
                if (!$done && extension_loaded('gd')) {
                    $src = imagecreatefromstring(file_get_contents($origPath));
                    if ($src) {
                        imagepalettetotruecolor($src);
                        imagealphablending($src, false);
                        imagesavealpha($src, true);
                        $w = imagesx($src); $h = imagesy($src);
                        $dst = imagecreatetruecolor($w, $h);
                        imagealphablending($dst, false);
                        imagesavealpha($dst, true);
                        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
                        imagefill($dst, 0, 0, $transparent);

                        $bgR = (imagecolorat($src,0,0) >> 16) & 0xFF;
                        $bgG = (imagecolorat($src,0,0) >> 8)  & 0xFF;
                        $bgB =  imagecolorat($src,0,0)        & 0xFF;
                        $threshold = 30;

                        for ($x=0; $x<$w; $x++) {
                            for ($y=0; $y<$h; $y++) {
                                $c  = imagecolorat($src,$x,$y);
                                $r  = ($c >> 16) & 0xFF;
                                $g  = ($c >> 8)  & 0xFF;
                                $b  =  $c        & 0xFF;
                                $diff = abs($r-$bgR)+abs($g-$bgG)+abs($b-$bgB);
                                if ($diff < $threshold*3) {
                                    imagesetpixel($dst,$x,$y,$transparent);
                                } else {
                                    imagesetpixel($dst,$x,$y,imagecolorallocatealpha($dst,$r,$g,$b,0));
                                }
                            }
                        }
                        $pngPath = $dir . '/nobg_' . pathinfo($name,PATHINFO_FILENAME) . '.png';
                        imagepng($dst, $pngPath, 9);
                        imagedestroy($src); imagedestroy($dst);
                        $resultUrl = 'uploads/remove-bg/nobg_' . pathinfo($name,PATHINFO_FILENAME) . '.png';
                        $done = true;
                    }
                }

                if ($done) {
                    $message = ['type' => 'success', 'text' => 'ลบพื้นหลังสำเร็จ!'];
                    tg_record($_SESSION['customer_email'], $TOOL);
                    $access = tg_check($TOOL);
                } else {
                    $message = ['type' => 'error', 'text' => 'ไม่สามารถลบพื้นหลังได้ในขณะนี้ กรุณาลองอีกครั้ง'];
                }
            } else {
                $message = ['type' => 'error', 'text' => 'ไม่สามารถบันทึกไฟล์ได้'];
            }
        }
    }
}

$pageTitle  = 'Remove Background ฟรี | GearGaoPro';
$activePage = 'โปรแกรม';
$pageStyles = '
.tool-wrap { max-width:860px; margin:40px auto; padding:0 20px; }
.tool-grid { display:grid; grid-template-columns:1fr 1fr; gap:24px; }
@media(max-width:640px){ .tool-grid{grid-template-columns:1fr;} }
.card { background:#111; border:1px solid rgba(201,168,76,0.25); border-radius:20px; padding:28px; }
.upload-zone { border:2px dashed rgba(201,168,76,0.4); border-radius:14px; padding:40px 20px; text-align:center; cursor:pointer; transition:all 0.2s; }
.upload-zone:hover,.upload-zone.dragover { border-color:#c9a84c; background:rgba(201,168,76,0.04); }
.upload-zone .icon { font-size:2.5rem; margin-bottom:8px; }
.upload-zone p { color:#888; font-size:0.88rem; margin:4px 0; }
.btn-gold { width:100%; background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; border:none; padding:13px; border-radius:12px; font-size:0.95rem; font-weight:800; cursor:pointer; margin-top:14px; }
.btn-gold:hover { opacity:0.9; }
.preview-box { border-radius:12px; overflow:hidden; background:repeating-conic-gradient(#1a1a1a 0% 25%,#222 0% 50%) 0 0/20px 20px; min-height:200px; display:flex; align-items:center; justify-content:center; }
.preview-box img { max-width:100%; max-height:360px; object-fit:contain; }
.msg { padding:12px 16px; border-radius:10px; font-size:0.88rem; margin-bottom:14px; }
.msg.success { background:rgba(201,168,76,0.1); color:#f3e6b2; border:1px solid rgba(201,168,76,0.3); }
.msg.error { background:rgba(255,25,25,0.08); color:#ffb6b6; border:1px solid rgba(255,25,25,0.25); }
.btn-dl { display:inline-block; background:#c9a84c; color:#080808; padding:10px 24px; border-radius:999px; font-weight:700; text-decoration:none; margin-top:12px; font-size:0.88rem; }
.btn-dl:hover { opacity:0.9; color:#080808; }
';
require 'includes/header.php';
echo tg_paywall_modal();
?>

<div class="tool-wrap">
    <h1 style="color:#fff;font-size:1.6rem;margin-bottom:4px;">✂️ Remove Background</h1>
    <p style="color:#888;margin:0 0 20px;font-size:0.9rem;">ลบพื้นหลังรูปภาพอัตโนมัติ • รองรับ JPG, PNG, WEBP • ฟรี <?= FREE_USES ?> ครั้ง/Email</p>

    <?= tg_badge($access) ?>

    <?php if ($message && $message['type'] === 'limit'): ?>
        <script>document.addEventListener('DOMContentLoaded', tgOpenModal);</script>
    <?php elseif ($message): ?>
        <div class="msg <?= $message['type'] ?>"><?= sanitize($message['text']) ?></div>
    <?php endif; ?>

    <div class="tool-grid">
        <div class="card">
            <h2 style="color:#fff;font-size:1.1rem;margin:0 0 16px;">อัปโหลดรูปภาพ</h2>
            <form method="post" enctype="multipart/form-data" id="bg-form">
                <div class="upload-zone" id="drop-zone" onclick="document.getElementById('img-input').click()">
                    <input type="file" id="img-input" name="image" accept="image/jpeg,image/png,image/webp" style="display:none;" onchange="previewFile(this)" required>
                    <div class="icon">🖼️</div>
                    <p><strong>คลิกหรือลากรูปมาวาง</strong></p>
                    <p>JPG, PNG, WEBP • สูงสุด 10 MB</p>
                    <p id="file-info" style="color:#c9a84c;display:none;font-size:0.85rem;margin-top:8px;"></p>
                </div>
                <?php if ($access['ok']): ?>
                    <button class="btn-gold" type="submit" id="submit-btn">ลบพื้นหลัง</button>
                <?php else: ?>
                    <button class="btn-gold" type="button" onclick="tgOpenModal()">🔒 อัปเกรดเพื่อใช้งาน</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h2 style="color:#fff;font-size:1.1rem;margin:0 0 16px;">ผลลัพธ์</h2>
            <div class="preview-box">
                <?php if ($resultUrl): ?>
                    <img src="<?= sanitize($resultUrl) ?>" alt="Result">
                <?php elseif ($origUrl): ?>
                    <img src="<?= sanitize($origUrl) ?>" alt="Original" style="opacity:0.5;">
                <?php else: ?>
                    <p style="color:#333;font-size:3rem;">🖼️</p>
                <?php endif; ?>
            </div>
            <?php if ($resultUrl): ?>
                <div style="text-align:center;">
                    <a class="btn-dl" href="<?= sanitize($resultUrl) ?>" download>⬇️ ดาวน์โหลด PNG</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function previewFile(input) {
    if (!input.files[0]) return;
    document.getElementById('file-info').style.display='block';
    document.getElementById('file-info').textContent='📎 '+input.files[0].name;
    var reader = new FileReader();
    reader.onload = function(e) {
        var prev = document.querySelector('.preview-box');
        prev.innerHTML = '<img src="'+e.target.result+'" style="max-width:100%;max-height:360px;object-fit:contain;">';
    };
    reader.readAsDataURL(input.files[0]);
}
var dz = document.getElementById('drop-zone');
['dragover','dragenter'].forEach(function(e){ dz.addEventListener(e,function(ev){ev.preventDefault();dz.classList.add('dragover');}); });
['dragleave','drop'].forEach(function(e){ dz.addEventListener(e,function(ev){ev.preventDefault();dz.classList.remove('dragover');}); });
dz.addEventListener('drop',function(ev){
    var files=ev.dataTransfer.files;
    if(files[0]){document.getElementById('img-input').files=files;previewFile(document.getElementById('img-input'));}
});
var form=document.getElementById('bg-form');
if(form) form.addEventListener('submit',function(){
    var btn=document.getElementById('submit-btn');
    if(btn){btn.disabled=true;btn.textContent='กำลังประมวลผล...';}
});
</script>
<?php require 'includes/footer.php'; ?>
