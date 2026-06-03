<?php
require_once __DIR__ . '/config.php';

define('CREDIT_PER_IMAGE', 0.50);
define('MIN_TOPUP', 50.00);
define('FREE_QUOTA', 2);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $email = sanitize($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Email ไม่ถูกต้อง']);
            exit;
        }
        try {
            $pdo = db_connect();
            $pdo->prepare("INSERT IGNORE INTO users (name, email, role) VALUES (?, ?, 'customer')")->execute([$email, $email]);
            $pdo->prepare("INSERT IGNORE INTO credits (email, balance) VALUES (?, 0)")->execute([$email]);
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM credit_transactions WHERE email = ? AND type = 'free'");
            $stmt->execute([$email]);
            $freeUsed = (int)$stmt->fetch()['cnt'];
            $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
            $stmt->execute([$email]);
            $balance = (float)($stmt->fetch()['balance'] ?? 0);
            $freeLeft = max(0, FREE_QUOTA - $freeUsed);
            echo json_encode([
                'status'    => 'ok',
                'email'     => $email,
                'balance'   => $balance,
                'free_used' => $freeUsed,
                'free_left' => $freeLeft,
                'can_use'   => $freeLeft > 0 || $balance >= CREDIT_PER_IMAGE,
            ]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'DB Error']);
        }
        exit;
    }

    if ($action === 'inpaint') {
        $email = sanitize($_POST['email'] ?? '');
        $image = $_POST['image'] ?? '';
        $mask  = $_POST['mask'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || empty($image) || empty($mask)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบ']);
            exit;
        }

        try {
            $pdo = db_connect();
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM credit_transactions WHERE email = ? AND type = 'free'");
            $stmt->execute([$email]);
            $freeUsed = (int)$stmt->fetch()['cnt'];
            $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
            $stmt->execute([$email]);
            $balance = (float)($stmt->fetch()['balance'] ?? 0);
            $isFree = $freeUsed < FREE_QUOTA;

            if (!$isFree && $balance < CREDIT_PER_IMAGE) {
                echo json_encode(['status' => 'need_topup', 'message' => 'หมดสิทธิ์ฟรี กรุณาเติมเครดิต', 'balance' => $balance]);
                exit;
            }

            // ตัดเครดิต
            if ($isFree) {
                $pdo->prepare("INSERT INTO credit_transactions (email, type, amount, description) VALUES (?, 'free', 0, ?)")->execute([$email, 'ฟรี รูปที่ ' . ($freeUsed + 1)]);
            } else {
                $pdo->prepare("UPDATE credits SET balance = balance - ? WHERE email = ?")->execute([CREDIT_PER_IMAGE, $email]);
                $pdo->prepare("INSERT INTO credit_transactions (email, type, amount, description) VALUES (?, 'use', ?, 'ลบวัตถุออกจากรูป')")->execute([$email, CREDIT_PER_IMAGE]);
            }

            // แปลง base64 เป็น binary
            $imageData = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $image));
            $maskData  = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $mask));

            // เรียก OpenAI API
            $boundary = uniqid();
            $body = "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"model\"\r\n\r\ngpt-image-1\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"image\"; filename=\"image.png\"\r\n";
            $body .= "Content-Type: image/png\r\n\r\n" . $imageData . "\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"mask\"; filename=\"mask.png\"\r\n";
            $body .= "Content-Type: image/png\r\n\r\n" . $maskData . "\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"prompt\"\r\n\r\nRemove the selected object and fill with natural background\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"n\"\r\n\r\n1\r\n";
            $body .= "--{$boundary}\r\n";
            $body .= "Content-Disposition: form-data; name=\"size\"\r\n\r\n1024x1024\r\n";
            $body .= "--{$boundary}--\r\n";

            $ch = curl_init('https://api.openai.com/v1/images/edits');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . OPENAI_API_KEY,
                    'Content-Type: multipart/form-data; boundary=' . $boundary,
                ],
                CURLOPT_TIMEOUT => 60,
            ]);
            $response = curl_exec($ch);
            curl_close($ch);
            $data = json_decode($response, true);

            if (isset($data['data'][0]['url'])) {
                $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
                $stmt->execute([$email]);
                $newBalance  = (float)($stmt->fetch()['balance'] ?? 0);
                $newFreeUsed = $isFree ? $freeUsed + 1 : $freeUsed;
                echo json_encode([
                    'status'      => 'done',
                    'output'      => $data['data'][0]['url'],
                    'new_balance' => $newBalance,
                    'free_left'   => max(0, FREE_QUOTA - $newFreeUsed),
                    'was_free'    => $isFree,
                ]);
            } elseif (isset($data['data'][0]['b64_json'])) {
                $imgUrl = 'data:image/png;base64,' . $data['data'][0]['b64_json'];
                $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
                $stmt->execute([$email]);
                $newBalance  = (float)($stmt->fetch()['balance'] ?? 0);
                $newFreeUsed = $isFree ? $freeUsed + 1 : $freeUsed;
                echo json_encode([
                    'status'      => 'done',
                    'output'      => $imgUrl,
                    'new_balance' => $newBalance,
                    'free_left'   => max(0, FREE_QUOTA - $newFreeUsed),
                    'was_free'    => $isFree,
                ]);
            } else {
                if (!$isFree) {
                    $pdo->prepare("UPDATE credits SET balance = balance + ? WHERE email = ?")->execute([CREDIT_PER_IMAGE, $email]);
                }
                $errMsg = $data['error']['message'] ?? 'API Error';
                echo json_encode(['status' => 'error', 'message' => $errMsg]);
            }
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'DB Error']);
        }
        exit;
    }

    if ($action === 'topup_test') {
        $email  = sanitize($_POST['email'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $amount < MIN_TOPUP) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ถูกต้อง']);
            exit;
        }
        try {
            $pdo = db_connect();
            $pdo->prepare("INSERT INTO credits (email, balance) VALUES (?, ?) ON DUPLICATE KEY UPDATE balance = balance + ?")->execute([$email, $amount, $amount]);
            $pdo->prepare("INSERT INTO credit_transactions (email, type, amount, description) VALUES (?, 'topup', ?, ?)")->execute([$email, $amount, 'เติมเครดิต ' . $amount . ' บาท']);
            $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
            $stmt->execute([$email]);
            $balance = (float)($stmt->fetch()['balance'] ?? 0);
            echo json_encode(['status' => 'ok', 'balance' => $balance]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'DB Error']);
        }
        exit;
    }
    exit;
}

$pageTitle  = 'ลบวัตถุออกจากรูปด้วย AI ฟรี 2 รูป | GearGaoPro Inpaint Online';
$activePage = 'บริการ';
$pageMeta   = [
    'description' => 'ลบวัตถุออกจากรูปด้วย AI ออนไลน์ฟรี 2 รูปแรก ไม่ต้องติดตั้งโปรแกรม รูปละ 0.50 บาท เติมขั้นต่ำ 50 บาท',
    'keywords'    => 'ลบวัตถุออกจากรูป, ลบคนออกจากรูป, inpaint online ฟรี, แต่งรูปออนไลน์ฟรี',
];
$pageStyles = <<<'CSS'
    .container { max-width: 900px; margin: 0 auto; padding: 40px 20px; }
    .hero { text-align: center; margin-bottom: 28px; }
    .hero h1 { font-size: 1.9rem; color: #fff; margin: 0 0 8px; }
    .hero p { color: #aaa; font-size: 0.92rem; margin: 0; }
    .editor-wrap { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 20px; padding: 24px; }
    .credit-bar { display: flex; align-items: center; justify-content: space-between; background: #111; border: 1px solid rgba(201,168,76,0.2); border-radius: 12px; padding: 12px 18px; margin-bottom: 18px; flex-wrap: wrap; gap: 8px; }
    .credit-info { display: flex; gap: 20px; flex-wrap: wrap; }
    .credit-item .label { color: #888; font-size: 0.78rem; }
    .credit-item .val { color: #c9a84c; font-weight: 700; font-size: 1rem; }
    .credit-item .val.free { color: #4ade80; }
    .upload-zone { border: 2px dashed rgba(201,168,76,0.4); border-radius: 14px; padding: 36px 20px; text-align: center; cursor: pointer; transition: all 0.2s; margin-bottom: 16px; }
    .upload-zone:hover { border-color: #c9a84c; background: rgba(201,168,76,0.04); }
    .upload-zone p { color: #aaa; margin: 8px 0 0; font-size: 0.88rem; }
    .canvas-wrap { position: relative; display: none; margin-bottom: 16px; }
    .canvas-wrap canvas { border-radius: 12px; display: block; max-width: 100%; cursor: crosshair; }
    #maskCanvas { position: absolute; top: 0; left: 0; cursor: crosshair; border-radius: 12px; }
    .tools { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; flex-wrap: wrap; }
    .tools label { color: #aaa; font-size: 0.82rem; }
    .tools input[type=range] { width: 110px; accent-color: #c9a84c; }
    .btn-gold { background: #c9a84c; color: #080808; border: none; padding: 13px 24px; border-radius: 999px; cursor: pointer; font-weight: 700; font-size: 0.95rem; }
    .btn-gold:hover { opacity: 0.9; }
    .btn-gold:disabled { opacity: 0.4; cursor: not-allowed; }
    .btn-sec { background: #222; color: #aaa; border: 1px solid #333; padding: 11px 18px; border-radius: 999px; cursor: pointer; font-size: 0.88rem; }
    .btn-sec:hover { background: #2a2a2a; }
    .status-box { text-align: center; padding: 18px; color: #c9a84c; display: none; font-size: 0.95rem; }
    .result-wrap { display: none; margin-top: 18px; text-align: center; }
    .result-wrap img { max-width: 100%; border-radius: 12px; border: 1px solid rgba(201,168,76,0.3); }
    .result-wrap h3 { color: #c9a84c; margin: 0 0 10px; }
    .btn-dl { display: inline-block; background: #c9a84c; color: #080808; padding: 11px 24px; border-radius: 999px; font-weight: 700; text-decoration: none; margin-top: 12px; }
    .btn-dl:hover { opacity: 0.9; color: #080808; }
    .modal-overlay { display: flex; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
    .modal-box { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.4); border-radius: 20px; padding: 32px; width: 100%; max-width: 420px; text-align: center; }
    .modal-box h2 { color: #fff; margin: 0 0 8px; font-size: 1.3rem; }
    .modal-box p { color: #aaa; margin: 0 0 20px; font-size: 0.88rem; }
    .modal-input { width: 100%; padding: 14px 16px; border: 1px solid rgba(201,168,76,0.3); border-radius: 12px; background: #111; color: #fff; font-size: 1rem; box-sizing: border-box; margin-bottom: 12px; }
    .modal-input:focus { outline: 2px solid #c9a84c; }
    .free-badge { display: inline-block; background: rgba(74,222,128,0.15); color: #4ade80; border: 1px solid rgba(74,222,128,0.3); padding: 4px 14px; border-radius: 999px; font-size: 0.8rem; margin-bottom: 16px; }
    .topup-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
    .topup-modal.show { display: flex; }
    .topup-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 8px; margin-bottom: 14px; }
    .topup-btn { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.25); color: #fff; padding: 10px 6px; border-radius: 10px; cursor: pointer; text-align: center; font-size: 0.88rem; transition: all 0.2s; }
    .topup-btn:hover, .topup-btn.selected { border-color: #c9a84c; background: rgba(201,168,76,0.1); color: #c9a84c; }
    .topup-btn small { display: block; color: #888; font-size: 0.72rem; margin-top: 2px; }
    .seo-box { background: #10101a; border: 1px solid rgba(201,168,76,0.15); border-radius: 18px; padding: 26px; margin-top: 36px; }
    .seo-box h2 { color: #c9a84c; font-size: 1.15rem; margin: 0 0 10px; }
    .seo-box h3 { color: #fff; font-size: 0.92rem; margin: 16px 0 8px; }
    .seo-box p, .seo-box li { color: #aaa; font-size: 0.86rem; line-height: 1.8; }
    .seo-box ul, .seo-box ol { padding-left: 18px; margin: 0 0 8px; }
CSS;
require 'includes/header.php';
?>

<?php if (!empty($pageMeta)): ?>
<meta name="description" content="<?= htmlspecialchars($pageMeta['description']) ?>">
<meta name="keywords" content="<?= htmlspecialchars($pageMeta['keywords']) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://geargaopro.com/inpaint.php">
<?php endif; ?>

<div class="modal-overlay" id="emailModal">
    <div class="modal-box">
        <div style="font-size:2.5rem; margin-bottom:12px;">🎨</div>
        <div class="free-badge">✨ ฟรี 2 รูปแรก</div>
        <h2>ลบวัตถุออกจากรูปด้วย AI</h2>
        <p>กรอกอีเมลเพื่อเริ่มใช้งานฟรี 2 รูปแรก<br>ไม่ต้องสมัครสมาชิก ไม่มีค่าใช้จ่าย</p>
        <input type="email" class="modal-input" id="modalEmail" placeholder="your@email.com">
        <button class="btn-gold" style="width:100%;" onclick="registerEmail()">เริ่มใช้งานฟรี →</button>
        <p style="margin-top:12px; font-size:0.78rem; color:#555;">หลังใช้ครบ 2 รูปฟรี รูปละ 0.50 บาท เติมขั้นต่ำ 50 บาท</p>
    </div>
</div>

<div class="topup-modal" id="topupModal">
    <div class="modal-box">
        <h2>💳 เติมเครดิต</h2>
        <p>เลือกจำนวนที่ต้องการเติม ขั้นต่ำ 50 บาท</p>
        <div class="topup-grid">
            <div class="topup-btn selected" onclick="selTopup(50,this)">50 บาท<small>100 รูป</small></div>
            <div class="topup-btn" onclick="selTopup(100,this)">100 บาท<small>200 รูป</small></div>
            <div class="topup-btn" onclick="selTopup(200,this)">200 บาท<small>400 รูป</small></div>
            <div class="topup-btn" onclick="selTopup(500,this)">500 บาท<small>1,000 รูป</small></div>
        </div>
        <button class="btn-gold" style="width:100%; margin-bottom:10px;" onclick="doTopup()">เติมเครดิต (จำลองทดสอบ)</button>
        <button class="btn-sec" style="width:100%;" onclick="closeTopup()">ยกเลิก</button>
    </div>
</div>

<main class="container">
    <div class="hero">
        <p style="color:#c9a84c; font-size:0.8rem; margin-bottom:6px;">AI Image Inpainting</p>
        <h1>ลบวัตถุออกจากรูปด้วย AI</h1>
        <p>วาดทับบริเวณที่ต้องการลบ AI จะเติมพื้นหลังให้สมจริง • ฟรี 2 รูปแรก • รูปละ 0.50 บาท</p>
    </div>

    <div class="editor-wrap">
        <div class="credit-bar">
            <div class="credit-info">
                <div class="credit-item">
                    <div class="label">สิทธิ์ฟรีคงเหลือ</div>
                    <div class="val free" id="freeLeft">2 รูป</div>
                </div>
                <div class="credit-item">
                    <div class="label">เครดิต</div>
                    <div class="val" id="creditAmt">0.00 บาท</div>
                </div>
                <div class="credit-item">
                    <div class="label">อีเมล</div>
                    <div class="val" id="userEmailDisplay" style="font-size:0.82rem; color:#aaa;"></div>
                </div>
            </div>
            <button class="btn-sec" onclick="openTopup()">+ เติมเครดิต</button>
        </div>

        <div class="upload-zone" id="uploadZone" onclick="document.getElementById('fileInput').click()">
            <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
            <p>คลิกหรือลากรูปมาวางที่นี่<br>รองรับ JPG, PNG, WEBP ขนาดไม่เกิน 10MB</p>
            <input type="file" id="fileInput" accept="image/*" style="display:none" onchange="loadImage(event)">
        </div>

        <div class="canvas-wrap" id="canvasWrap">
            <canvas id="imgCanvas"></canvas>
            <canvas id="maskCanvas"
                onmousedown="startDraw(event)" onmousemove="draw(event)"
                onmouseup="stopDraw()" onmouseleave="stopDraw()"
                ontouchstart="startDraw(event)" ontouchmove="draw(event)"
                ontouchend="stopDraw()">
            </canvas>
        </div>

        <div class="tools" id="toolsBar" style="display:none;">
            <label>พู่กัน</label>
            <input type="range" id="brushSize" min="5" max="80" value="20">
            <span id="brushVal" style="color:#c9a84c; font-size:0.82rem;">20px</span>
            <button class="btn-sec" onclick="clearMask()">ล้าง</button>
            <button class="btn-sec" onclick="resetAll()">เปลี่ยนรูป</button>
        </div>

        <button class="btn-gold" id="btnInpaint" style="display:none; width:100%;" onclick="runInpaint()">
            ✨ ลบวัตถุ (ฟรี เหลือ 2 รูป)
        </button>

        <div class="status-box" id="statusBox">
            ⏳ AI กำลังประมวลผล กรุณารอ 15-30 วินาที...
        </div>

        <div class="result-wrap" id="resultWrap">
            <h3>✅ ลบวัตถุสำเร็จ!</h3>
            <img id="resultImg" src="" alt="Result">
            <br>
            <a id="btnDl" href="#" class="btn-dl" download="result.png">⬇️ ดาวน์โหลดรูป</a>
            <br><br>
            <button class="btn-sec" onclick="resetAll()">ลบวัตถุอีกครั้ง</button>
        </div>
    </div>

    <div class="seo-box">
        <h2>ลบวัตถุออกจากรูปด้วย AI ออนไลน์ฟรี — AI Inpainting Online Thailand</h2>
        <p><strong style="color:#fff;">GearGaoPro Inpaint</strong> คือบริการ <strong style="color:#c9a84c;">ลบวัตถุออกจากรูปด้วย AI</strong> ออนไลน์ฟรี 2 รูปแรก จากนั้นรูปละ 0.50 บาท เติมขั้นต่ำ 50 บาท</p>
        <h3>ทำไมต้องใช้ GearGaoPro Inpaint?</h3>
        <ul>
            <li>✅ <strong style="color:#fff;">ฟรี 2 รูปแรก</strong> ไม่ต้องสมัครสมาชิก</li>
            <li>✅ <strong style="color:#fff;">ราคาถูก</strong> รูปละ 0.50 บาท จ่ายตามใช้จริง</li>
            <li>✅ <strong style="color:#fff;">ไม่ต้องติดตั้งโปรแกรม</strong> ใช้ผ่านเบราว์เซอร์ได้เลย</li>
            <li>✅ <strong style="color:#fff;">AI คุณภาพสูง</strong> powered by OpenAI</li>
        </ul>
        <h3>วิธีใช้งาน</h3>
        <ol>
            <li>กรอกอีเมลเพื่อรับสิทธิ์ฟรี 2 รูป</li>
            <li>อัพโหลดรูปภาพที่ต้องการแก้ไข</li>
            <li>วาดทับบริเวณที่ต้องการลบ</li>
            <li>กดปุ่ม "ลบวัตถุ" รอ 15-30 วินาที</li>
            <li>ดาวน์โหลดรูปที่เสร็จแล้วได้เลย</li>
        </ol>
        <div style="border-top:1px solid rgba(201,168,76,0.12); padding-top:12px; margin-top:8px; color:#444; font-size:0.76rem;">
            ลบวัตถุออกจากรูป | AI Inpainting Online | ลบคนออกจากรูป | GearGaoPro
        </div>
    </div>
</main>

<script>
let isDrawing = false, imgData = null, currentEmail = '', topupAmount = 50, freeLeft = 2;
const brushSize = document.getElementById('brushSize');
const brushVal  = document.getElementById('brushVal');
brushSize.addEventListener('input', () => brushVal.textContent = brushSize.value + 'px');

function registerEmail() {
    const email = document.getElementById('modalEmail').value.trim();
    if (!email || !email.includes('@')) { document.getElementById('modalEmail').style.borderColor = '#ff6b6b'; return; }
    document.getElementById('modalEmail').style.borderColor = '';
    const fd = new FormData();
    fd.append('ajax','1'); fd.append('action','register'); fd.append('email',email);
    fetch(window.location.href, {method:'POST',body:fd})
        .then(r=>r.json())
        .then(data => {
            if (data.status === 'ok') {
                currentEmail = email; freeLeft = data.free_left;
                updateCreditBar(data.balance, data.free_left, email);
                document.getElementById('emailModal').style.display = 'none';
            } else { alert(data.message || 'เกิดข้อผิดพลาด'); }
        });
}
document.getElementById('modalEmail').addEventListener('keydown', e => { if (e.key==='Enter') registerEmail(); });

function updateCreditBar(balance, fl, email) {
    document.getElementById('creditAmt').textContent       = balance.toFixed(2) + ' บาท';
    document.getElementById('freeLeft').textContent        = fl + ' รูป';
    document.getElementById('freeLeft').style.color        = fl > 0 ? '#4ade80' : '#c9a84c';
    document.getElementById('userEmailDisplay').textContent = email || currentEmail;
    document.getElementById('btnInpaint').textContent      = fl > 0 ? '✨ ลบวัตถุ (ฟรี เหลือ ' + fl + ' รูป)' : '✨ ลบวัตถุ — ใช้ 0.50 บาท';
}

function openTopup()  { document.getElementById('topupModal').classList.add('show'); }
function closeTopup() { document.getElementById('topupModal').classList.remove('show'); }
function selTopup(amt, el) {
    topupAmount = amt;
    document.querySelectorAll('.topup-btn').forEach(b => b.classList.remove('selected'));
    el.classList.add('selected');
}
function doTopup() {
    const fd = new FormData();
    fd.append('ajax','1'); fd.append('action','topup_test'); fd.append('email',currentEmail); fd.append('amount',topupAmount);
    fetch(window.location.href, {method:'POST',body:fd})
        .then(r=>r.json())
        .then(data => {
            if (data.status === 'ok') {
                updateCreditBar(data.balance, freeLeft, currentEmail);
                closeTopup();
                alert('เติมเครดิตสำเร็จ! ยอดคงเหลือ: ' + data.balance.toFixed(2) + ' บาท');
            }
        });
}

function loadImage(e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
            const maxW = 800;
            let w = img.width, h = img.height;
            if (w > maxW) { h = Math.round(h * maxW / w); w = maxW; }
            const ic = document.getElementById('imgCanvas');
            const mc = document.getElementById('maskCanvas');
            ic.width = mc.width = w; ic.height = mc.height = h;
            ic.getContext('2d').drawImage(img, 0, 0, w, h);
            mc.getContext('2d').clearRect(0, 0, w, h);
            imgData = ic.toDataURL('image/png');
            document.getElementById('uploadZone').style.display = 'none';
            document.getElementById('canvasWrap').style.display = 'block';
            document.getElementById('toolsBar').style.display   = 'flex';
            document.getElementById('btnInpaint').style.display = 'block';
            document.getElementById('resultWrap').style.display = 'none';
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}

function getPos(canvas, e) {
    const rect = canvas.getBoundingClientRect();
    const src  = e.touches ? e.touches[0] : e;
    return { x: (src.clientX-rect.left)*(canvas.width/rect.width), y: (src.clientY-rect.top)*(canvas.height/rect.height) };
}
function startDraw(e) {
    e.preventDefault(); isDrawing = true;
    const c = document.getElementById('maskCanvas'), ctx = c.getContext('2d');
    ctx.strokeStyle = 'rgba(255,80,80,0.75)'; ctx.lineWidth = parseInt(brushSize.value);
    ctx.lineCap = ctx.lineJoin = 'round'; ctx.beginPath();
    const p = getPos(c, e); ctx.moveTo(p.x, p.y);
}
function draw(e) {
    e.preventDefault(); if (!isDrawing) return;
    const c = document.getElementById('maskCanvas'), ctx = c.getContext('2d');
    const p = getPos(c, e); ctx.lineTo(p.x, p.y); ctx.stroke();
}
function stopDraw() { isDrawing = false; }
function clearMask() { const c = document.getElementById('maskCanvas'); c.getContext('2d').clearRect(0,0,c.width,c.height); }
function resetAll() {
    ['canvasWrap','toolsBar','btnInpaint','resultWrap','statusBox'].forEach(id => document.getElementById(id).style.display='none');
    document.getElementById('uploadZone').style.display = 'block';
    document.getElementById('fileInput').value = ''; imgData = null;
}
function getMaskData() {
    const mc = document.getElementById('maskCanvas');
    const tmp = document.createElement('canvas');
    tmp.width = mc.width; tmp.height = mc.height;
    const ctx = tmp.getContext('2d');
    ctx.fillStyle = '#000'; ctx.fillRect(0,0,mc.width,mc.height);
    const pix = mc.getContext('2d').getImageData(0,0,mc.width,mc.height).data;
    ctx.fillStyle = '#fff';
    for (let i=0;i<pix.length;i+=4) {
        if (pix[i+3]>0) { const x=(i/4)%mc.width, y=Math.floor((i/4)/mc.width); ctx.fillRect(x-1,y-1,3,3); }
    }
    return tmp.toDataURL('image/png');
}

function runInpaint() {
    if (!currentEmail) { alert('กรุณากรอกอีเมลก่อน'); return; }
    const btn = document.getElementById('btnInpaint');
    btn.disabled = true;
    document.getElementById('statusBox').style.display  = 'block';
    document.getElementById('resultWrap').style.display = 'none';
    const fd = new FormData();
    fd.append('ajax','1'); fd.append('action','inpaint');
    fd.append('email',currentEmail); fd.append('image',imgData); fd.append('mask',getMaskData());
    fetch(window.location.href, {method:'POST',body:fd})
        .then(r=>r.json())
        .then(data => {
            btn.disabled = false;
            document.getElementById('statusBox').style.display = 'none';
            if (data.status === 'done') {
                freeLeft = data.free_left;
                updateCreditBar(data.new_balance, data.free_left, currentEmail);
                document.getElementById('resultWrap').style.display = 'block';
                document.getElementById('resultImg').src  = data.output;
                document.getElementById('btnDl').href     = data.output;
            } else if (data.status === 'need_topup') {
                openTopup();
            } else {
                alert(data.message || 'เกิดข้อผิดพลาด');
            }
        })
        .catch(() => {
            btn.disabled = false;
            document.getElementById('statusBox').style.display = 'none';
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        });
}
</script>

<?php require 'includes/footer.php'; ?>