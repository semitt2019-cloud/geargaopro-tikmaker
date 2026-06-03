<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

define('CREDIT_PER_IMAGE', 0.50);
define('MIN_TOPUP', 50.00);
define('FREE_QUOTA', FREE_USES);

// Login required for page load
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/image-tools.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $email = $_SESSION['customer_email'] ?? sanitize($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'Email ไม่ถูกต้อง']);
            exit;
        }
        // ใช้ unified usage tracking
        $acc = tg_check('image-tools');
        try {
            $pdo = db_connect();
            $pdo->prepare("INSERT IGNORE INTO users (name, email, role) VALUES (?, ?, 'customer')")->execute([$email, $email]);
            $freeUsed = tg_count($email, 'image-tools');
            $freeLeft = max(0, FREE_QUOTA - $freeUsed);
            echo json_encode(['status' => 'ok', 'balance' => 999, 'free_left' => $freeLeft, 'free_used' => $freeUsed,
                'subscribed' => tg_has_sub($email)]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'DB Error']);
        }
        exit;
    }

    if ($action === 'use_credit') {
        $email = $_SESSION['customer_email'] ?? sanitize($_POST['email'] ?? '');
        $tool  = sanitize($_POST['tool'] ?? 'tool');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'reason' => 'login', 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
            exit;
        }
        // unified usage check
        $acc = tg_check('image-tools');
        if (!$acc['ok']) {
            echo json_encode(['status' => 'need_topup', 'reason' => $acc['reason'], 'balance' => 0]);
            exit;
        }
        try {
            $pdo = db_connect();
            $freeUsed = tg_count($email, 'image-tools');
            $isFree   = $acc['ok'];
            tg_record($email, 'image-tools');
            $newFreeUsed = $freeUsed + 1;
            if (false) { // placeholder to keep structure intact
            }
            $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
            $stmt->execute([$email]);
            echo json_encode(['status' => 'ok', 'new_balance' => 999, 'free_left' => max(0, FREE_QUOTA - $newFreeUsed), 'was_free' => true]);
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
            $isFree  = $freeUsed < FREE_QUOTA;
            if (!$isFree && $balance < CREDIT_PER_IMAGE) {
                echo json_encode(['status' => 'need_topup', 'balance' => $balance]);
                exit;
            }
            if ($isFree) {
                $pdo->prepare("INSERT INTO credit_transactions (email, type, amount, description) VALUES (?, 'free', 0, ?)")->execute([$email, 'ฟรี รูปที่ ' . ($freeUsed + 1)]);
            } else {
                $pdo->prepare("UPDATE credits SET balance = balance - ? WHERE email = ?")->execute([CREDIT_PER_IMAGE, $email]);
                $pdo->prepare("INSERT INTO credit_transactions (email, type, amount, description) VALUES (?, 'use', ?, 'ลบวัตถุออกจากรูป')")->execute([$email, CREDIT_PER_IMAGE]);
            }
            $imageData = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $image));
            $maskData  = base64_decode(preg_replace('/^data:image\/\w+;base64,/', '', $mask));
            $boundary  = uniqid();
            $body  = "--{$boundary}\r\nContent-Disposition: form-data; name=\"model\"\r\n\r\ngpt-image-1\r\n";
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"image\"; filename=\"image.png\"\r\nContent-Type: image/png\r\n\r\n" . $imageData . "\r\n";
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"mask\"; filename=\"mask.png\"\r\nContent-Type: image/png\r\n\r\n" . $maskData . "\r\n";
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"prompt\"\r\n\r\nRemove the selected object and fill with natural background\r\n";
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"n\"\r\n\r\n1\r\n";
            $body .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"size\"\r\n\r\n1024x1024\r\n";
            $body .= "--{$boundary}--\r\n";
            $ch = curl_init('https://api.openai.com/v1/images/edits');
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . OPENAI_API_KEY, 'Content-Type: multipart/form-data; boundary=' . $boundary]]);
            $response = curl_exec($ch); curl_close($ch);
            $data   = json_decode($response, true);
            $output = $data['data'][0]['url'] ?? ('data:image/png;base64,' . ($data['data'][0]['b64_json'] ?? ''));
            if (!empty($output) && $output !== 'data:image/png;base64,') {
                $stmt = $pdo->prepare("SELECT balance FROM credits WHERE email = ?");
                $stmt->execute([$email]);
                $newBalance  = (float)($stmt->fetch()['balance'] ?? 0);
                $newFreeUsed = $isFree ? $freeUsed + 1 : $freeUsed;
                echo json_encode(['status' => 'done', 'output' => $output, 'new_balance' => $newBalance, 'free_left' => max(0, FREE_QUOTA - $newFreeUsed)]);
            } else {
                if (!$isFree) $pdo->prepare("UPDATE credits SET balance = balance + ? WHERE email = ?")->execute([CREDIT_PER_IMAGE, $email]);
                echo json_encode(['status' => 'error', 'message' => $data['error']['message'] ?? 'API Error']);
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
            echo json_encode(['status' => 'ok', 'balance' => (float)($stmt->fetch()['balance'] ?? 0)]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'DB Error']);
        }
        exit;
    }
    exit;
}

$pageTitle = 'เครื่องมือแต่งรูปออนไลน์ฟรี | Resize แปลงไฟล์ ลบวัตถุ Watermark | GearGaoPro';
$activePage = 'โปรแกรม';
$pageMeta = [
    'description' => 'เครื่องมือแต่งรูปออนไลน์ฟรี ครบในที่เดียว ลบวัตถุด้วย AI, Resize ปรับขนาดรูป, แปลงไฟล์ JPG PNG WEBP, ใส่ Watermark ฟรี 2 รูปแรก รูปละ 0.50 บาท',
    'keywords'    => 'แต่งรูปออนไลน์ฟรี, ลบวัตถุออกจากรูป, resize รูปออนไลน์, แปลงไฟล์รูปภาพ, ใส่ watermark ฟรี, image tools ไทย',
];
$pageStyles = <<<'CSS'
    .container { max-width: 960px; margin: 0 auto; padding: 40px 20px; }
    .hero { text-align: center; margin-bottom: 32px; }
    .hero h1 { font-size: 1.9rem; color: #fff; margin: 0 0 8px; }
    .hero p { color: #aaa; font-size: 0.92rem; }
    .tool-nav { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px,1fr)); gap: 14px; margin-bottom: 28px; }
    .tool-btn { background: #1a1a1a; border: 2px solid rgba(201,168,76,0.2); border-radius: 16px; padding: 20px 14px; text-align: center; cursor: pointer; transition: all 0.2s; }
    .tool-btn:hover { border-color: #c9a84c; background: rgba(201,168,76,0.05); }
    .tool-btn.active { border-color: #c9a84c; background: rgba(201,168,76,0.1); }
    .tool-btn .icon { font-size: 2rem; margin-bottom: 8px; }
    .tool-btn h3 { color: #fff; margin: 0 0 4px; font-size: 0.95rem; }
    .tool-btn p { color: #888; font-size: 0.78rem; margin: 0; }
    .tool-badge { display: inline-block; font-size: 0.65rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; margin-top: 6px; }
    .tool-badge.credit { background: rgba(201,168,76,0.15); color: #c9a84c; border: 1px solid rgba(201,168,76,0.3); }
    .editor-wrap { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 20px; padding: 24px; }
    .credit-bar { display: flex; align-items: center; justify-content: space-between; background: #111; border: 1px solid rgba(201,168,76,0.2); border-radius: 12px; padding: 12px 18px; margin-bottom: 18px; flex-wrap: wrap; gap: 8px; }
    .credit-info { display: flex; gap: 20px; flex-wrap: wrap; }
    .credit-item .label { color: #888; font-size: 0.75rem; }
    .credit-item .val { color: #c9a84c; font-weight: 700; font-size: 0.95rem; }
    .credit-item .val.free { color: #4ade80; }
    .tool-panel { display: none; }
    .tool-panel.active { display: block; }
    .upload-zone { border: 2px dashed rgba(201,168,76,0.4); border-radius: 14px; padding: 32px 20px; text-align: center; cursor: pointer; transition: all 0.2s; margin-bottom: 16px; }
    .upload-zone:hover { border-color: #c9a84c; background: rgba(201,168,76,0.04); }
    .upload-zone p { color: #aaa; margin: 8px 0 0; font-size: 0.88rem; }
    .canvas-wrap { position: relative; display: none; margin-bottom: 16px; }
    .canvas-wrap canvas { border-radius: 12px; display: block; max-width: 100%; cursor: crosshair; }
    #maskCanvas { position: absolute; top: 0; left: 0; cursor: crosshair; border-radius: 12px; }
    .tools-bar { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; flex-wrap: wrap; }
    .tools-bar label { color: #aaa; font-size: 0.82rem; }
    .tools-bar input[type=range] { width: 110px; accent-color: #c9a84c; }
    .setting-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px; }
    .setting-item label { display: block; color: #aaa; font-size: 0.82rem; margin-bottom: 6px; }
    .setting-item input, .setting-item select { width: 100%; padding: 10px 14px; border: 1px solid rgba(201,168,76,0.25); border-radius: 10px; background: #111; color: #fff; font-size: 0.9rem; box-sizing: border-box; }
    .btn-gold { background: #c9a84c; color: #080808; border: none; padding: 13px 24px; border-radius: 999px; cursor: pointer; font-weight: 700; font-size: 0.95rem; }
    .btn-gold:hover { opacity: 0.9; }
    .btn-gold:disabled { opacity: 0.4; cursor: not-allowed; }
    .btn-sec { background: #222; color: #aaa; border: 1px solid #333; padding: 11px 18px; border-radius: 999px; cursor: pointer; font-size: 0.88rem; }
    .btn-sec:hover { background: #2a2a2a; }
    .status-box { text-align: center; padding: 18px; color: #c9a84c; display: none; }
    .result-wrap { display: none; margin-top: 18px; text-align: center; }
    .result-wrap img { max-width: 100%; border-radius: 12px; border: 1px solid rgba(201,168,76,0.3); }
    .result-wrap h3 { color: #c9a84c; margin: 0 0 10px; }
    .btn-dl { display: inline-block; background: #c9a84c; color: #080808; padding: 11px 24px; border-radius: 999px; font-weight: 700; text-decoration: none; margin-top: 12px; }
    .btn-dl:hover { opacity: 0.9; color: #080808; }
    .modal-overlay { display: flex; position: fixed; inset: 0; background: rgba(0,0,0,0.88); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
    .modal-box { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.4); border-radius: 20px; padding: 32px; width: 100%; max-width: 420px; text-align: center; }
    .modal-box h2 { color: #fff; margin: 0 0 8px; font-size: 1.3rem; }
    .modal-box p { color: #aaa; margin: 0 0 20px; font-size: 0.88rem; }
    .modal-input { width: 100%; padding: 14px 16px; border: 1px solid rgba(201,168,76,0.3); border-radius: 12px; background: #111; color: #fff; font-size: 1rem; box-sizing: border-box; margin-bottom: 12px; }
    .modal-input:focus { outline: 2px solid #c9a84c; }
    .free-badge { display: inline-block; background: rgba(74,222,128,0.15); color: #4ade80; border: 1px solid rgba(74,222,128,0.3); padding: 4px 14px; border-radius: 999px; font-size: 0.8rem; margin-bottom: 16px; }
    .topup-modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.88); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
    .topup-modal.show { display: flex; }
    .topup-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 8px; margin-bottom: 14px; }
    .topup-btn { background: #111; border: 1px solid rgba(201,168,76,0.25); color: #fff; padding: 10px 6px; border-radius: 10px; cursor: pointer; text-align: center; font-size: 0.85rem; transition: all 0.2s; }
    .topup-btn:hover, .topup-btn.selected { border-color: #c9a84c; background: rgba(201,168,76,0.1); color: #c9a84c; }
    .topup-btn small { display: block; color: #888; font-size: 0.7rem; margin-top: 2px; }
    .seo-box { background: #10101a; border: 1px solid rgba(201,168,76,0.12); border-radius: 18px; padding: 28px; margin-top: 36px; }
    .seo-box h2 { color: #c9a84c; font-size: 1.15rem; margin: 0 0 12px; }
    .seo-box h3 { color: #fff; font-size: 0.92rem; margin: 18px 0 8px; }
    .seo-box p, .seo-box li { color: #aaa; font-size: 0.86rem; line-height: 1.8; }
    .seo-box ul, .seo-box ol { padding-left: 18px; margin: 0 0 10px; }
    .preview-img { max-width: 100%; border-radius: 12px; margin-top: 16px; border: 1px solid rgba(201,168,76,0.2); }

    /* Convert UI */
    .fmt-selector { background: #111; border: 1px solid rgba(201,168,76,0.2); border-radius: 14px; padding: 20px; margin-bottom: 16px; }
    .fmt-row { display: flex; align-items: center; justify-content: center; gap: 16px; flex-wrap: wrap; }
    .fmt-current { background: #1a1a1a; border: 2px solid #c9a84c; border-radius: 10px; padding: 12px 24px; color: #c9a84c; font-size: 1.2rem; font-weight: 700; text-align: center; min-width: 80px; }
    .fmt-current small { display: block; color: #888; font-size: 0.7rem; font-weight: 400; margin-bottom: 4px; }
    .fmt-arrow { font-size: 1.8rem; color: #c9a84c; }
    .fmt-targets { display: flex; gap: 8px; flex-wrap: wrap; justify-content: center; }
    .fmt-btn { background: #1a1a1a; border: 2px solid rgba(201,168,76,0.2); color: #aaa; padding: 10px 20px; border-radius: 10px; cursor: pointer; font-size: 1rem; font-weight: 700; transition: all 0.2s; }
    .fmt-btn:hover { border-color: #c9a84c; color: #c9a84c; }
    .fmt-btn.selected { border-color: #c9a84c; color: #c9a84c; background: rgba(201,168,76,0.1); }
    .quality-row { display: flex; align-items: center; gap: 10px; background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 10px; padding: 12px 16px; margin-bottom: 14px; }
    .quality-row label { color: #aaa; font-size: 0.82rem; white-space: nowrap; }

    /* Watermark Editor */
    .wm-editor { display: grid; grid-template-columns: 1fr 260px; gap: 18px; }
    .wm-settings { background: #111; border: 1px solid rgba(201,168,76,0.2); border-radius: 14px; padding: 16px; display: flex; flex-direction: column; gap: 14px; }
    .wm-label { display: block; color: #888; font-size: 0.75rem; margin-bottom: 5px; }
    .wm-input { width: 100%; padding: 9px 12px; border: 1px solid rgba(201,168,76,0.25); border-radius: 9px; background: #1a1a1a; color: #fff; font-size: 0.9rem; box-sizing: border-box; }
    .wm-input:focus { outline: 2px solid #c9a84c; }
    .color-presets { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; }
    .color-preset { width: 28px; height: 28px; border-radius: 6px; border: 2px solid transparent; cursor: pointer; transition: all 0.2s; }
    .color-preset:hover { transform: scale(1.15); border-color: #c9a84c; }
    .pos-grid { display: grid; grid-template-columns: repeat(3,1fr); gap: 5px; }
    .pos-btn { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.2); color: #888; padding: 7px; border-radius: 7px; cursor: pointer; font-size: 1rem; text-align: center; transition: all 0.2s; }
    .pos-btn:hover { border-color: #c9a84c; color: #c9a84c; }
    .pos-btn.active { border-color: #c9a84c; color: #c9a84c; background: rgba(201,168,76,0.12); }
    @media(max-width:640px) { .wm-editor { grid-template-columns: 1fr; } }
CSS;
require __DIR__ . '/includes/header.php';
?>

<?php if (!empty($pageMeta)): ?>
<meta name="description" content="<?= htmlspecialchars($pageMeta['description']) ?>">
<meta name="keywords" content="<?= htmlspecialchars($pageMeta['keywords']) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://geargaopro.com/image-tools.php">
<?php endif; ?>

<!-- Email Modal -->
<div class="modal-overlay" id="emailModal">
    <div class="modal-box">
        <div style="font-size:2.5rem; margin-bottom:12px;">🛠️</div>
        <div class="free-badge">✨ ฟรี 2 รูปแรก</div>
        <h2>เครื่องมือแต่งรูปออนไลน์</h2>
        <p>กรอกอีเมลเพื่อเริ่มใช้งาน<br>ฟรี 2 รูปแรก ทุกเครื่องมือ</p>
        <input type="email" class="modal-input" id="modalEmail" placeholder="your@email.com">
        <button class="btn-gold" style="width:100%;" onclick="registerEmail()">เริ่มใช้งานฟรี →</button>
    </div>
</div>

<!-- Topup Modal -->
<div class="topup-modal" id="topupModal">
    <div class="modal-box">
        <h2>💳 เติมเครดิต</h2>
        <p>ใช้ได้ทุกเครื่องมือ • รูปละ 0.50 บาท</p>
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
        <p style="color:#c9a84c; font-size:0.8rem; margin-bottom:6px;">Image Tools</p>
        <h1>เครื่องมือแต่งรูปออนไลน์ครบในที่เดียว</h1>
        <p>ลบวัตถุด้วย AI • Resize • แปลงไฟล์ • Watermark • ฟรี 2 รูปแรก</p>
    </div>

    <div class="tool-nav">
        <div class="tool-btn active" id="nav-inpaint" onclick="switchTool('inpaint')">
            <div class="icon">🎨</div>
            <h3>ลบวัตถุ AI</h3>
            <p>ลบวัตถุออกจากรูปด้วย AI</p>
            <span class="tool-badge credit">0.50 บาท/รูป</span>
        </div>
        <div class="tool-btn" id="nav-resize" onclick="switchTool('resize')">
            <div class="icon">📐</div>
            <h3>Resize รูป</h3>
            <p>ปรับขนาดรูปได้ทันที</p>
            <span class="tool-badge credit">0.50 บาท/รูป</span>
        </div>
        <div class="tool-btn" id="nav-convert" onclick="switchTool('convert')">
            <div class="icon">🔄</div>
            <h3>แปลงไฟล์</h3>
            <p>JPG ↔ PNG ↔ WEBP</p>
            <span class="tool-badge credit">0.50 บาท/รูป</span>
        </div>
        <div class="tool-btn" id="nav-watermark" onclick="switchTool('watermark')">
            <div class="icon">💧</div>
            <h3>Watermark</h3>
            <p>ใส่ข้อความลงรูป</p>
            <span class="tool-badge credit">0.50 บาท/รูป</span>
        </div>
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
                    <div class="val" id="userEmailDisplay" style="font-size:0.78rem; color:#888;"></div>
                </div>
            </div>
            <button class="btn-sec" onclick="openTopup()">+ เติมเครดิต</button>
        </div>

        <!-- ===== INPAINT ===== -->
        <div class="tool-panel active" id="panel-inpaint">
            <div class="upload-zone" id="inpaintUpload" onclick="document.getElementById('inpaintFile').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากรูปมาวางที่นี่ (JPG, PNG, WEBP)<br><small style="color:#666;">วาดทับบริเวณที่ต้องการลบ AI จะเติมให้สมจริง</small></p>
                <input type="file" id="inpaintFile" accept="image/*" style="display:none" onchange="loadInpaintImage(event)">
            </div>
            <div class="canvas-wrap" id="inpaintCanvas">
                <canvas id="imgCanvas"></canvas>
                <canvas id="maskCanvas" onmousedown="startDraw(event)" onmousemove="draw(event)" onmouseup="stopDraw()" onmouseleave="stopDraw()" ontouchstart="startDraw(event)" ontouchmove="draw(event)" ontouchend="stopDraw()"></canvas>
            </div>
            <div class="tools-bar" id="inpaintTools" style="display:none;">
                <label>พู่กัน</label>
                <input type="range" id="brushSize" min="5" max="80" value="20">
                <span id="brushVal" style="color:#c9a84c; font-size:0.82rem;">20px</span>
                <button class="btn-sec" onclick="clearMask()">ล้าง</button>
                <button class="btn-sec" onclick="resetInpaint()">เปลี่ยนรูป</button>
            </div>
            <button class="btn-gold" id="btnInpaint" style="display:none; width:100%;" onclick="runInpaint()">✨ ลบวัตถุ</button>
            <div class="status-box" id="inpaintStatus">⏳ AI กำลังประมวลผล กรุณารอ 15-30 วินาที...</div>
            <div class="result-wrap" id="inpaintResult">
                <h3>✅ ลบวัตถุสำเร็จ!</h3>
                <img id="inpaintResultImg" src="" alt="Result">
                <br><a id="inpaintDl" href="#" class="btn-dl" download="inpaint-result.png">⬇️ ดาวน์โหลดรูป</a>
                <br><br><button class="btn-sec" onclick="resetInpaint()">ลบวัตถุอีกครั้ง</button>
            </div>
        </div>

        <!-- ===== RESIZE ===== -->
        <div class="tool-panel" id="panel-resize">
            <div class="upload-zone" onclick="document.getElementById('resizeFile').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากรูปมาวางที่นี่</p>
                <input type="file" id="resizeFile" accept="image/*" style="display:none" onchange="loadResizeImage(event)">
            </div>
            <img id="resizePreview" class="preview-img" style="display:none;" alt="Preview">
            <div id="resizeSettings" style="display:none; margin-top:16px;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>ความกว้าง (px)</label>
                        <input type="number" id="resizeW" placeholder="800" min="1" max="4000">
                    </div>
                    <div class="setting-item">
                        <label>ความสูง (px)</label>
                        <input type="number" id="resizeH" placeholder="600" min="1" max="4000">
                    </div>
                </div>
                <div style="margin-bottom:14px;">
                    <label style="color:#aaa; font-size:0.82rem; display:flex; align-items:center; gap:8px; cursor:pointer;">
                        <input type="checkbox" id="resizeKeepRatio" checked style="accent-color:#c9a84c; width:auto;"> รักษาสัดส่วนอัตโนมัติ
                    </label>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doResizeWithCredit()">📐 Resize รูป</button>
            </div>
            <div class="result-wrap" id="resizeResult">
                <h3>✅ Resize สำเร็จ!</h3>
                <img id="resizeResultImg" src="" alt="Result">
                <br><a id="resizeDl" href="#" class="btn-dl" download="resized.png">⬇️ ดาวน์โหลดรูป</a>
                <br><br><button class="btn-sec" onclick="resetResize()">Resize อีกครั้ง</button>
            </div>
        </div>

        <!-- ===== CONVERT ===== -->
        <div class="tool-panel" id="panel-convert">
            <div class="upload-zone" id="convertUploadZone" onclick="document.getElementById('convertFile').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากรูปมาวางที่นี่<br><small style="color:#666;">ระบบจะตรวจจับฟอร์แมตปัจจุบันอัตโนมัติ</small></p>
                <input type="file" id="convertFile" accept="image/*" style="display:none" onchange="loadConvertImage(event)">
            </div>
            <div id="convertMain" style="display:none;">
                <div class="fmt-selector">
                    <div class="fmt-row">
                        <div class="fmt-current">
                            <small>ฟอร์แมตปัจจุบัน</small>
                            <span id="currentFmtLabel">JPG</span>
                        </div>
                        <div class="fmt-arrow">→</div>
                        <div>
                            <div style="color:#888; font-size:0.75rem; margin-bottom:8px; text-align:center;">แปลงเป็น</div>
                            <div class="fmt-targets" id="fmtTargets"></div>
                        </div>
                    </div>
                </div>
                <div class="quality-row" id="convertQualityRow" style="display:none;">
                    <label>คุณภาพ</label>
                    <input type="range" id="convertQuality" min="0.1" max="1" step="0.1" value="0.9" style="flex:1; accent-color:#c9a84c;">
                    <span id="convertQualityVal" style="color:#c9a84c; font-size:0.82rem;">90%</span>
                </div>
                <img id="convertPreview" class="preview-img" alt="Preview">
                <button class="btn-gold" id="btnConvert" style="width:100%; margin-top:14px; display:none;" onclick="doConvertWithCredit()">🔄 แปลงไฟล์เลย</button>
            </div>
            <div class="result-wrap" id="convertResult">
                <h3>✅ แปลงไฟล์สำเร็จ!</h3>
                <img id="convertResultImg" src="" alt="Result">
                <br><a id="convertDl" href="#" class="btn-dl">⬇️ ดาวน์โหลดรูป</a>
                <br><br><button class="btn-sec" onclick="resetConvert()">แปลงไฟล์อีกครั้ง</button>
            </div>
        </div>

        <!-- ===== WATERMARK ===== -->
        <div class="tool-panel" id="panel-watermark">
            <div class="upload-zone" id="wmUploadZone" onclick="document.getElementById('watermarkFile').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากรูปมาวางที่นี่</p>
                <input type="file" id="watermarkFile" accept="image/*" style="display:none" onchange="loadWatermarkImage(event)">
            </div>
            <div id="wmEditor" style="display:none;">
                <div class="wm-editor">
                    <canvas id="watermarkCanvas" style="max-width:100%; border-radius:12px; border:1px solid rgba(201,168,76,0.2);"></canvas>
                    <div class="wm-settings">
                        <div>
                            <span class="wm-label">✏️ ข้อความ</span>
                            <input type="text" class="wm-input" id="wmText" placeholder="© GearGaoPro" oninput="previewWatermark()">
                        </div>
                        <div>
                            <span class="wm-label">📏 ขนาด</span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="range" id="wmSize" min="10" max="200" value="40" oninput="previewWatermark(); document.getElementById('wmSizeVal').textContent=this.value+'px'" style="flex:1; accent-color:#c9a84c;">
                                <span id="wmSizeVal" style="color:#c9a84c; font-size:0.8rem;">40px</span>
                            </div>
                        </div>
                        <div>
                            <span class="wm-label">🎨 สี</span>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <input type="color" id="wmColor" value="#ffffff" oninput="previewWatermark()" style="width:36px; height:32px; border:none; border-radius:6px; cursor:pointer; padding:2px; background:none;">
                                <div class="color-presets">
                                    <div class="color-preset" style="background:#ffffff;" onclick="setWmColor('#ffffff')" title="ขาว"></div>
                                    <div class="color-preset" style="background:#000000; border:1px solid #444;" onclick="setWmColor('#000000')" title="ดำ"></div>
                                    <div class="color-preset" style="background:#c9a84c;" onclick="setWmColor('#c9a84c')" title="ทอง"></div>
                                    <div class="color-preset" style="background:#ff4444;" onclick="setWmColor('#ff4444')" title="แดง"></div>
                                    <div class="color-preset" style="background:#4ade80;" onclick="setWmColor('#4ade80')" title="เขียว"></div>
                                    <div class="color-preset" style="background:#60a5fa;" onclick="setWmColor('#60a5fa')" title="ฟ้า"></div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <span class="wm-label">👁️ ความโปร่งใส</span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="range" id="wmOpacity" min="0.1" max="1" step="0.1" value="0.6" oninput="previewWatermark(); document.getElementById('wmOpacityVal').textContent=Math.round(this.value*100)+'%'" style="flex:1; accent-color:#c9a84c;">
                                <span id="wmOpacityVal" style="color:#c9a84c; font-size:0.8rem;">60%</span>
                            </div>
                        </div>
                        <div>
                            <span class="wm-label">📍 ตำแหน่ง</span>
                            <div class="pos-grid">
                                <button class="pos-btn" onclick="setWmPos('top-left',this)" title="ซ้ายบน">↖</button>
                                <button class="pos-btn" onclick="setWmPos('top-center',this)" title="กลางบน">↑</button>
                                <button class="pos-btn" onclick="setWmPos('top-right',this)" title="ขวาบน">↗</button>
                                <button class="pos-btn" onclick="setWmPos('center-left',this)" title="ซ้ายกลาง">←</button>
                                <button class="pos-btn" onclick="setWmPos('center',this)" title="กลาง">⊙</button>
                                <button class="pos-btn" onclick="setWmPos('center-right',this)" title="ขวากลาง">→</button>
                                <button class="pos-btn active" onclick="setWmPos('bottom-left',this)" title="ซ้ายล่าง">↙</button>
                                <button class="pos-btn" onclick="setWmPos('bottom-center',this)" title="กลางล่าง">↓</button>
                                <button class="pos-btn" onclick="setWmPos('bottom-right',this)" title="ขวาล่าง">↘</button>
                            </div>
                        </div>
                        <button class="btn-gold" style="width:100%;" onclick="doWatermarkWithCredit()">💧 ใส่ Watermark</button>
                    </div>
                </div>
            </div>
            <div class="result-wrap" id="watermarkResult">
                <h3>✅ ใส่ Watermark สำเร็จ!</h3>
                <img id="watermarkResultImg" src="" alt="Result">
                <br><a id="watermarkDl" href="#" class="btn-dl" download="watermark.png">⬇️ ดาวน์โหลดรูป</a>
                <br><br><button class="btn-sec" onclick="resetWatermark()">ใส่ Watermark อีกครั้ง</button>
            </div>
        </div>
    </div>

    <div class="seo-box">
        <h2>เครื่องมือแต่งรูปออนไลน์ฟรี ครบในที่เดียว — Online Image Tools Thailand</h2>
        <p><strong style="color:#fff;">GearGaoPro Image Tools</strong> คือแพลตฟอร์ม <strong style="color:#c9a84c;">แต่งรูปออนไลน์</strong> ที่รวมเครื่องมือครบครันไว้ในที่เดียว ฟรี 2 รูปแรก จากนั้นรูปละ 0.50 บาท เติมขั้นต่ำ 50 บาท ใช้ได้ทุกเครื่องมือ</p>
        <h3>🎨 ลบวัตถุออกจากรูปด้วย AI</h3>
        <p>ใช้เทคโนโลยี AI จาก OpenAI วาดทับบริเวณที่ต้องการลบ ระบบเติมพื้นหลังให้สมจริงภายใน 15-30 วินาที</p>
        <h3>📐 Resize ปรับขนาดรูปออนไลน์</h3>
        <p>ปรับขนาดรูปภาพได้ตามต้องการ รองรับการรักษาสัดส่วนอัตโนมัติ รองรับ JPG, PNG, WEBP</p>
        <h3>🔄 แปลงไฟล์รูปภาพออนไลน์</h3>
        <p>แปลงไฟล์รูปภาพระหว่าง JPG, PNG, WEBP ได้ทันที ระบบตรวจจับฟอร์แมตปัจจุบันอัตโนมัติ แสดงตัวเลือกที่แปลงได้ชัดเจน</p>
        <h3>💧 ใส่ Watermark ลงรูป</h3>
        <p>เพิ่มข้อความ Watermark พร้อมเมนูตั้งค่าด้านข้าง เลือกสี ขนาด ความโปร่งใส และตำแหน่งได้ทันที Preview แบบ Realtime</p>
        <h3>ราคา — ทุกเครื่องมือราคาเดียวกัน</h3>
        <ul>
            <li>✅ <strong style="color:#fff;">ฟรี 2 รูปแรก</strong> — ใช้ได้ทุกเครื่องมือ ไม่ต้องสมัครสมาชิก</li>
            <li>✅ <strong style="color:#fff;">รูปละ 0.50 บาท</strong> — จ่ายตามใช้จริง ไม่เสียเปล่า</li>
            <li>✅ <strong style="color:#fff;">เติมขั้นต่ำ 50 บาท</strong> — ได้ 100 รูป ใช้ได้ทุกเครื่องมือ</li>
        </ul>
        <div style="border-top:1px solid rgba(201,168,76,0.12); padding-top:12px; margin-top:10px; color:#444; font-size:0.76rem;">
            แต่งรูปออนไลน์ฟรี | ลบวัตถุออกจากรูป AI | Resize รูปออนไลน์ | แปลงไฟล์รูปภาพ | ใส่ Watermark | GearGaoPro
        </div>
    </div>
</main>

<script>
let currentEmail = '', freeLeft = 2, topupAmount = 50;
let isDrawing = false, imgData = null;
let resizeImg = null, convertImg = null, watermarkImg = null;
let currentFmt = 'JPG', targetFmt = 'PNG', wmPos = 'bottom-left';

const brushSize = document.getElementById('brushSize');
const brushVal  = document.getElementById('brushVal');
brushSize.addEventListener('input', () => brushVal.textContent = brushSize.value + 'px');
document.getElementById('convertQuality').addEventListener('input', function() {
    document.getElementById('convertQualityVal').textContent = Math.round(this.value * 100) + '%';
});

// ===== EMAIL =====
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
    document.getElementById('creditAmt').textContent        = balance.toFixed(2) + ' บาท';
    document.getElementById('freeLeft').textContent         = fl + ' รูป';
    document.getElementById('freeLeft').style.color         = fl > 0 ? '#4ade80' : '#c9a84c';
    document.getElementById('userEmailDisplay').textContent = email || currentEmail;
    freeLeft = fl;
    const btn = document.getElementById('btnInpaint');
    if (btn) btn.textContent = fl > 0 ? '✨ ลบวัตถุ (ฟรี เหลือ ' + fl + ' รูป)' : '✨ ลบวัตถุ';
}

// ===== TOPUP =====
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

// ===== TOOL SWITCH =====
function switchTool(tool) {
    document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tool-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('nav-' + tool).classList.add('active');
    document.getElementById('panel-' + tool).classList.add('active');
}

// ===== CREDIT SYSTEM =====
function useCredit(toolName, callback) {
    if (!currentEmail) { alert('กรุณากรอกอีเมลก่อน'); return; }
    const fd = new FormData();
    fd.append('ajax','1'); fd.append('action','use_credit'); fd.append('email',currentEmail); fd.append('tool',toolName);
    fetch(window.location.href, {method:'POST',body:fd})
        .then(r=>r.json())
        .then(data => {
            if (data.status === 'ok') {
                updateCreditBar(data.new_balance, data.free_left, currentEmail);
                callback();
            } else if (data.status === 'need_topup') {
                openTopup();
            } else { alert(data.message || 'เกิดข้อผิดพลาด'); }
        });
}

// ===== INPAINT =====
function loadInpaintImage(e) {
    const file = e.target.files[0]; if (!file) return;
    const reader = new FileReader();
    reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
            const maxW = 800; let w = img.width, h = img.height;
            if (w > maxW) { h = Math.round(h*maxW/w); w = maxW; }
            const ic = document.getElementById('imgCanvas'), mc = document.getElementById('maskCanvas');
            ic.width = mc.width = w; ic.height = mc.height = h;
            ic.getContext('2d').drawImage(img,0,0,w,h);
            mc.getContext('2d').clearRect(0,0,w,h);
            imgData = ic.toDataURL('image/png');
            document.getElementById('inpaintUpload').style.display = 'none';
            document.getElementById('inpaintCanvas').style.display = 'block';
            document.getElementById('inpaintTools').style.display  = 'flex';
            document.getElementById('btnInpaint').style.display    = 'block';
            document.getElementById('inpaintResult').style.display = 'none';
        };
        img.src = ev.target.result;
    };
    reader.readAsDataURL(file);
}
function getPos(canvas, e) {
    const rect = canvas.getBoundingClientRect(), src = e.touches ? e.touches[0] : e;
    return { x: (src.clientX-rect.left)*(canvas.width/rect.width), y: (src.clientY-rect.top)*(canvas.height/rect.height) };
}
function startDraw(e) {
    e.preventDefault(); isDrawing = true;
    const c = document.getElementById('maskCanvas'), ctx = c.getContext('2d');
    ctx.strokeStyle='rgba(255,80,80,0.75)'; ctx.lineWidth=parseInt(brushSize.value);
    ctx.lineCap=ctx.lineJoin='round'; ctx.beginPath();
    const p=getPos(c,e); ctx.moveTo(p.x,p.y);
}
function draw(e) {
    e.preventDefault(); if (!isDrawing) return;
    const c=document.getElementById('maskCanvas'), ctx=c.getContext('2d'), p=getPos(c,e);
    ctx.lineTo(p.x,p.y); ctx.stroke();
}
function stopDraw() { isDrawing=false; }
function clearMask() { const c=document.getElementById('maskCanvas'); c.getContext('2d').clearRect(0,0,c.width,c.height); }
function resetInpaint() {
    document.getElementById('inpaintUpload').style.display = 'block';
    document.getElementById('inpaintCanvas').style.display = 'none';
    document.getElementById('inpaintTools').style.display  = 'none';
    document.getElementById('btnInpaint').style.display    = 'none';
    document.getElementById('inpaintResult').style.display = 'none';
    document.getElementById('inpaintFile').value = ''; imgData = null;
}
function getMaskData() {
    const mc=document.getElementById('maskCanvas'), tmp=document.createElement('canvas');
    tmp.width=mc.width; tmp.height=mc.height;
    const ctx=tmp.getContext('2d');
    ctx.fillStyle='#000'; ctx.fillRect(0,0,mc.width,mc.height);
    const pix=mc.getContext('2d').getImageData(0,0,mc.width,mc.height).data;
    ctx.fillStyle='#fff';
    for(let i=0;i<pix.length;i+=4) {
        if(pix[i+3]>0) { const x=(i/4)%mc.width,y=Math.floor((i/4)/mc.width); ctx.fillRect(x-1,y-1,3,3); }
    }
    return tmp.toDataURL('image/png');
}
function runInpaint() {
    if (!currentEmail) { alert('กรุณากรอกอีเมลก่อน'); return; }
    const btn = document.getElementById('btnInpaint');
    btn.disabled = true;
    document.getElementById('inpaintStatus').style.display = 'block';
    document.getElementById('inpaintResult').style.display = 'none';
    const fd = new FormData();
    fd.append('ajax','1'); fd.append('action','inpaint');
    fd.append('email',currentEmail); fd.append('image',imgData); fd.append('mask',getMaskData());
    fetch(window.location.href,{method:'POST',body:fd})
        .then(r=>r.json())
        .then(data => {
            btn.disabled=false;
            document.getElementById('inpaintStatus').style.display='none';
            if(data.status==='done') {
                updateCreditBar(data.new_balance, data.free_left, currentEmail);
                document.getElementById('inpaintResult').style.display='block';
                document.getElementById('inpaintResultImg').src=data.output;
                document.getElementById('inpaintDl').href=data.output;
            } else if(data.status==='need_topup') {
                openTopup();
            } else { alert(data.message||'เกิดข้อผิดพลาด'); }
        })
        .catch(()=>{ btn.disabled=false; document.getElementById('inpaintStatus').style.display='none'; alert('เกิดข้อผิดพลาด'); });
}

// ===== RESIZE =====
function loadResizeImage(e) {
    const file=e.target.files[0]; if(!file) return;
    const reader=new FileReader();
    reader.onload=(ev)=>{
        resizeImg=new Image();
        resizeImg.onload=()=>{
            document.getElementById('resizePreview').src=ev.target.result;
            document.getElementById('resizePreview').style.display='block';
            document.getElementById('resizeW').value=resizeImg.width;
            document.getElementById('resizeH').value=resizeImg.height;
            document.getElementById('resizeSettings').style.display='block';
            document.getElementById('resizeResult').style.display='none';
        };
        resizeImg.src=ev.target.result;
    };
    reader.readAsDataURL(file);
}
document.getElementById('resizeW').addEventListener('input',function(){
    if(document.getElementById('resizeKeepRatio').checked && resizeImg)
        document.getElementById('resizeH').value=Math.round(this.value*(resizeImg.height/resizeImg.width));
});
document.getElementById('resizeH').addEventListener('input',function(){
    if(document.getElementById('resizeKeepRatio').checked && resizeImg)
        document.getElementById('resizeW').value=Math.round(this.value*(resizeImg.width/resizeImg.height));
});
function doResize() {
    const w=parseInt(document.getElementById('resizeW').value);
    const h=parseInt(document.getElementById('resizeH').value);
    if(!w||!h||!resizeImg) { alert('กรุณากรอกขนาดที่ต้องการ'); return; }
    const tmp=document.createElement('canvas');
    tmp.width=w; tmp.height=h;
    tmp.getContext('2d').drawImage(resizeImg,0,0,w,h);
    const out=tmp.toDataURL('image/png');
    document.getElementById('resizeResult').style.display='block';
    document.getElementById('resizeResultImg').src=out;
    document.getElementById('resizeDl').href=out;
    document.getElementById('resizeDl').download='resized-'+w+'x'+h+'.png';
}
function doResizeWithCredit() { useCredit('Resize รูป', doResize); }
function resetResize() {
    document.getElementById('resizePreview').style.display='none';
    document.getElementById('resizeSettings').style.display='none';
    document.getElementById('resizeResult').style.display='none';
    document.getElementById('resizeFile').value=''; resizeImg=null;
}

// ===== CONVERT =====
function loadConvertImage(e) {
    const file=e.target.files[0]; if(!file) return;
    const reader=new FileReader();
    reader.onload=(ev)=>{
        convertImg=new Image();
        convertImg.onload=()=>{
            const type = file.type;
            currentFmt = type.includes('png') ? 'PNG' : type.includes('webp') ? 'WEBP' : 'JPG';
            document.getElementById('currentFmtLabel').textContent = currentFmt;

            const targets = document.getElementById('fmtTargets');
            targets.innerHTML = '';
            const allFmts = ['JPG','PNG','WEBP'];
            allFmts.filter(f => f !== currentFmt).forEach((fmt, i) => {
                const btn = document.createElement('button');
                btn.className = 'fmt-btn' + (i === 0 ? ' selected' : '');
                btn.textContent = fmt;
                btn.onclick = () => {
                    targetFmt = fmt;
                    document.querySelectorAll('.fmt-btn').forEach(b => b.classList.remove('selected'));
                    btn.classList.add('selected');
                    document.getElementById('convertQualityRow').style.display = (fmt==='JPG'||fmt==='WEBP') ? 'flex' : 'none';
                    document.getElementById('btnConvert').textContent = '🔄 แปลงจาก ' + currentFmt + ' → ' + fmt;
                };
                targets.appendChild(btn);
                if (i === 0) {
                    targetFmt = fmt;
                    document.getElementById('convertQualityRow').style.display = (fmt==='JPG'||fmt==='WEBP') ? 'flex' : 'none';
                }
            });

            document.getElementById('convertPreview').src = ev.target.result;
            document.getElementById('convertPreview').style.display = 'block';
            document.getElementById('convertUploadZone').style.display = 'none';
            document.getElementById('convertMain').style.display = 'block';
            document.getElementById('btnConvert').style.display = 'block';
            document.getElementById('btnConvert').textContent = '🔄 แปลงจาก ' + currentFmt + ' → ' + targetFmt;
            document.getElementById('convertResult').style.display = 'none';
        };
        convertImg.src=ev.target.result;
    };
    reader.readAsDataURL(file);
}
function doConvert() {
    if(!convertImg) return;
    const fmtMap = {'JPG':'image/jpeg','PNG':'image/png','WEBP':'image/webp'};
    const fmt = fmtMap[targetFmt];
    const q = parseFloat(document.getElementById('convertQuality').value);
    const tmp = document.createElement('canvas');
    tmp.width=convertImg.width; tmp.height=convertImg.height;
    tmp.getContext('2d').drawImage(convertImg,0,0);
    const out = tmp.toDataURL(fmt, q);
    const ext = targetFmt.toLowerCase();
    document.getElementById('convertMain').style.display='none';
    document.getElementById('convertResult').style.display='block';
    document.getElementById('convertResultImg').src=out;
    document.getElementById('convertDl').href=out;
    document.getElementById('convertDl').download='converted.'+ext;
}
function doConvertWithCredit() { useCredit('แปลงไฟล์', doConvert); }
function resetConvert() {
    document.getElementById('convertUploadZone').style.display='block';
    document.getElementById('convertMain').style.display='none';
    document.getElementById('convertResult').style.display='none';
    document.getElementById('convertFile').value=''; convertImg=null;
}

// ===== WATERMARK =====
function loadWatermarkImage(e) {
    const file=e.target.files[0]; if(!file) return;
    const reader=new FileReader();
    reader.onload=(ev)=>{
        watermarkImg=new Image();
        watermarkImg.onload=()=>{
            document.getElementById('wmUploadZone').style.display='none';
            document.getElementById('wmEditor').style.display='block';
            document.getElementById('watermarkResult').style.display='none';
            previewWatermark();
        };
        watermarkImg.src=ev.target.result;
    };
    reader.readAsDataURL(file);
}
function setWmColor(color) {
    document.getElementById('wmColor').value = color;
    previewWatermark();
}
function setWmPos(pos, el) {
    wmPos = pos;
    document.querySelectorAll('.pos-btn').forEach(b => b.classList.remove('active'));
    el.classList.add('active');
    previewWatermark();
}
function getWmXY(ctx, w, h, text, size) {
    const tw = ctx.measureText(text).width;
    const pad = Math.max(20, size * 0.4);
    const map = {
        'top-left':      { x: pad, y: size+pad },
        'top-center':    { x: (w-tw)/2, y: size+pad },
        'top-right':     { x: w-tw-pad, y: size+pad },
        'center-left':   { x: pad, y: (h+size)/2 },
        'center':        { x: (w-tw)/2, y: (h+size)/2 },
        'center-right':  { x: w-tw-pad, y: (h+size)/2 },
        'bottom-left':   { x: pad, y: h-pad },
        'bottom-center': { x: (w-tw)/2, y: h-pad },
        'bottom-right':  { x: w-tw-pad, y: h-pad },
    };
    return map[wmPos] || map['bottom-left'];
}
function drawWM(canvas, w, h) {
    const ctx = canvas.getContext('2d');
    ctx.drawImage(watermarkImg, 0, 0, w, h);
    const text    = document.getElementById('wmText').value || '© GearGaoPro';
    const size    = parseInt(document.getElementById('wmSize').value) || 40;
    const color   = document.getElementById('wmColor').value;
    const opacity = parseFloat(document.getElementById('wmOpacity').value);
    ctx.globalAlpha = opacity;
    ctx.font = `bold ${size}px Arial`;
    ctx.fillStyle = color;
    ctx.shadowColor = 'rgba(0,0,0,0.6)'; ctx.shadowBlur = 5;
    const {x, y} = getWmXY(ctx, w, h, text, size);
    ctx.fillText(text, x, y);
    ctx.globalAlpha = 1;
}
function previewWatermark() {
    if(!watermarkImg) return;
    const c = document.getElementById('watermarkCanvas');
    const maxW = 680; let w = watermarkImg.width, h = watermarkImg.height;
    if(w > maxW) { h = Math.round(h*maxW/w); w = maxW; }
    c.width=w; c.height=h;
    drawWM(c, w, h);
}
function doWatermark() {
    if(!watermarkImg) return;
    const c = document.createElement('canvas');
    c.width=watermarkImg.width; c.height=watermarkImg.height;
    drawWM(c, c.width, c.height);
    const out = c.toDataURL('image/png');
    document.getElementById('wmEditor').style.display='none';
    document.getElementById('watermarkResult').style.display='block';
    document.getElementById('watermarkResultImg').src=out;
    document.getElementById('watermarkDl').href=out;
}
function doWatermarkWithCredit() { useCredit('ใส่ Watermark', doWatermark); }
function resetWatermark() {
    document.getElementById('wmUploadZone').style.display='block';
    document.getElementById('wmEditor').style.display='none';
    document.getElementById('watermarkResult').style.display='none';
    document.getElementById('watermarkFile').value=''; watermarkImg=null;
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>