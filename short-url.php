<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

// Redirect ถ้าไม่ได้ login (page load เท่านั้น)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && !isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/short-url.php'));
    exit;
}

define('SHORT_URL_FREE_LIMIT', 5);

function su_has_active_plan($pdo, $email) {
    $s = $pdo->prepare("SELECT id FROM short_url_plans WHERE email=? AND status='active' AND (expires_at IS NULL OR expires_at > NOW()) LIMIT 1");
    $s->execute([$email]);
    return $s->fetch() !== false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    header('Content-Type: application/json');
    $action = sanitize($_POST['action'] ?? '');
    $email  = $_SESSION['customer_email'] ?? sanitize($_POST['email'] ?? '');
    $url    = trim($_POST['long_url'] ?? '');
    $plan   = sanitize($_POST['plan'] ?? 'free');

    // ─── สร้าง pending payment record ───
    if ($action === 'init_payment') {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'message' => 'อีเมลไม่ถูกต้อง']);
            exit;
        }
        $valid_plans = ['annual' => 99, 'lifetime' => 200];
        if (!isset($valid_plans[$plan])) {
            echo json_encode(['status' => 'error', 'message' => 'แผนไม่ถูกต้อง']);
            exit;
        }
        try {
            $pdo = db_connect();
            if (su_has_active_plan($pdo, $email)) {
                echo json_encode(['status' => 'has_plan']);
                exit;
            }
            $ref        = 'SU' . strtoupper(bin2hex(random_bytes(4)));
            $amount     = $valid_plans[$plan];
            $expires_at = $plan === 'lifetime' ? null : date('Y-m-d H:i:s', strtotime('+365 days'));
            $pdo->prepare("INSERT INTO short_url_plans (email,plan,status,payment_ref,amount,expires_at) VALUES (?,?,?,?,?,?)")
                ->execute([$email, $plan, 'pending', $ref, $amount, $expires_at]);
            $activate = SITE_URL . '/api/su-activate.php?ref=' . $ref . '&token=' . md5(ADMIN_EMAIL . $ref . 'su2026');
            @mail(ADMIN_EMAIL, "[GearGaoPro] Short URL Payment Pending - {$ref}",
                "อีเมล: {$email}\nแผน: {$plan}\nจำนวน: ฿{$amount}\nRef: {$ref}\n\nอนุมัติ: {$activate}",
                'From: noreply@geargaopro.com');
            echo json_encode(['status' => 'ok', 'payment_ref' => $ref, 'amount' => $amount]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
        }
        exit;
    }

    // ─── สร้างลิงก์สั้น ───
    if ($action === 'create_link') {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            echo json_encode(['status' => 'error', 'message' => 'URL invalid']);
            exit;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['status' => 'error', 'reason' => 'login', 'message' => 'กรุณาเข้าสู่ระบบก่อน']);
            exit;
        }
        try {
            $pdo = db_connect();

            if ($plan === 'free') {
                $count = tg_count($email, 'short-url');
                if ($count >= SHORT_URL_FREE_LIMIT) {
                    echo json_encode(['status' => 'error', 'reason' => 'limit',
                        'message' => 'ครบ ' . SHORT_URL_FREE_LIMIT . ' ลิงก์ฟรีแล้ว กรุณาอัปเกรด']);
                    exit;
                }
            } else {
                if (!su_has_active_plan($pdo, $email)) {
                    $ref = sanitize($_POST['payment_ref'] ?? '');
                    if (!$ref) {
                        echo json_encode(['status' => 'error', 'message' => 'กรุณาทำรายการชำระเงินก่อน']);
                        exit;
                    }
                    $s = $pdo->prepare("SELECT * FROM short_url_plans WHERE payment_ref=? AND email=? LIMIT 1");
                    $s->execute([$ref, $email]);
                    $plan_row = $s->fetch();
                    if (!$plan_row) {
                        echo json_encode(['status' => 'error', 'message' => 'ไม่พบรายการชำระเงิน กรุณาเริ่มใหม่']);
                        exit;
                    }
                    // Activate ทันทีเมื่อลูกค้ายืนยัน
                    $pdo->prepare("UPDATE short_url_plans SET status='active', activated_at=NOW() WHERE payment_ref=?")
                        ->execute([$ref]);
                    $plan_name = $plan === 'lifetime' ? 'ตลอดชีพ (ไม่มีหมดอายุ)' : 'รายปี (1 ปีเต็ม)';
                    $amt = $plan === 'lifetime' ? '200' : '99';
                    // แจ้งลูกค้า
                    @mail($email,
                        '[GearGaoPro] ยืนยันการชำระเงิน Short URL — ' . $plan_name,
                        "สวัสดีครับ\n\nขอบคุณที่ใช้บริการ GearGaoPro!\n\nแผน: Short URL {$plan_name}\nRef: {$ref}\nจำนวน: ฿{$amt}\n\nใช้งานได้เลยที่:\n" . SITE_URL . "/short-url.php\n\nขอบคุณครับ\nทีมงาน GearGaoPro",
                        'From: noreply@geargaopro.com');
                    // แจ้ง Admin (แจ้งทราบเท่านั้น)
                    @mail(ADMIN_EMAIL,
                        "[GearGaoPro] Short URL ชำระเงินแล้ว - {$ref}",
                        "ลูกค้า: {$email}\nแผน: {$plan}\nจำนวน: ฿{$amt}\nRef: {$ref}",
                        'From: noreply@geargaopro.com');
                }
            }

            do {
                $code = strtolower(substr(bin2hex(random_bytes(4)), 0, 7));
                $stmt = $pdo->prepare("SELECT 1 FROM short_urls WHERE short_code = ?");
                $stmt->execute([$code]);
            } while ($stmt->fetch());

            if ($plan === 'lifetime') {
                $expires = '2099-12-31 23:59:59';
            } elseif ($plan === 'annual') {
                $expires = date('Y-m-d H:i:s', strtotime('+365 days'));
            } else {
                $expires = date('Y-m-d H:i:s', strtotime('+15 days'));
            }

            $pdo->prepare("INSERT INTO short_urls (long_url,short_code,user_email,expired_at,status,auto_renew,clicks) VALUES (?,?,?,?,'active',0,0)")
                ->execute([$url, $code, $email, $expires]);

            if ($plan === 'free') tg_record($email, 'short-url');

            echo json_encode([
                'status'    => 'success',
                'short_url' => SITE_URL . '/go/' . $code,
                'expires'   => $expires,
                'plan'      => $plan,
            ]);
        } catch (PDOException $e) {
            echo json_encode(['status' => 'error', 'message' => 'Database error']);
        }
    }
    exit;
}

$pageTitle  = 'ย่อลิงก์ฟรี พร้อมสถิติคลิก | GearGaoPro - Free URL Shortener';
$activePage = 'บริการ';
$pageMeta   = [
    'description' => 'ย่อลิงก์ฟรี ไม่ต้องสมัคร พร้อมสถิติยอดคลิกแบบเรียลไทม์ Free URL Shortener with click statistics. ย่อ URL ยาวให้สั้น ใช้งานง่าย รองรับทุกอุปกรณ์',
    'keywords'    => 'ย่อลิงก์ฟรี, ย่อ URL, short url ฟรี, url shortener ไทย, ย่อลิงก์พร้อมสถิติ, free url shortener thailand',
];

$pageStyles = <<<'CSS'
    .container { max-width: 720px; margin: 0 auto; padding: 48px 20px; }
    .hero { text-align: center; margin-bottom: 40px; }
    .hero h1 { font-size: 2.2rem; color: #fff; margin: 0 0 10px; }
    .hero p { color: #ccc; font-size: 1rem; margin: 0; }
    .url-box { display: flex; gap: 12px; }
    .url-box input { flex: 1; padding: 16px 20px; border: 1px solid rgba(201,168,76,0.4); border-radius: 14px; background: #111; color: #fff; font-size: 1rem; }
    .url-box input:focus { outline: 2px solid #c9a84c; }
    .btn-gold { background: #c9a84c; color: #080808; border: none; padding: 16px 28px; border-radius: 14px; cursor: pointer; font-weight: 700; font-size: 1rem; white-space: nowrap; }
    .btn-gold:hover { opacity: 0.9; }
    .overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.8); z-index: 999; align-items: center; justify-content: center; padding: 20px; }
    .overlay.show { display: flex; }
    .modal { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.35); border-radius: 24px; padding: 32px; width: 100%; max-width: 460px; position: relative; animation: fadeIn 0.2s ease; }
    @keyframes fadeIn { from { opacity:0; transform: scale(0.95); } to { opacity:1; transform: scale(1); } }
    .modal-close { position: absolute; top: 16px; right: 20px; background: none; border: none; color: #aaa; font-size: 1.5rem; cursor: pointer; line-height: 1; }
    .modal-close:hover { color: #fff; }
    .modal h2 { color: #fff; margin: 0 0 6px; font-size: 1.3rem; }
    .modal p { color: #aaa; margin: 0 0 20px; font-size: 0.9rem; }
    .step { display: none; }
    .step.show { display: block; }
    .plan-row { display: grid; grid-template-columns: repeat(3,1fr); gap: 8px; margin-bottom: 16px; }
    .plan-card { border: 2px solid rgba(201,168,76,0.2); border-radius: 14px; padding: 12px 8px; cursor: pointer; text-align: center; transition: all 0.2s; }
    .plan-card:hover { border-color: #c9a84c; background: rgba(201,168,76,0.05); }
    .plan-card.picked { border-color: #c9a84c; background: rgba(201,168,76,0.1); }
    .plan-card h3 { color: #fff; margin: 0 0 4px; font-size: 0.88rem; }
    .plan-card .price { color: #c9a84c; font-size: 1.2rem; font-weight: 700; margin: 4px 0; }
    .plan-card .price small { font-size: 0.72rem; color: #aaa; font-weight: 400; }
    .plan-card ul { list-style: none; padding: 0; margin: 6px 0 0; text-align: left; }
    .plan-card ul li { color: #ccc; font-size: 0.75rem; padding: 2px 0; }
    .plan-card ul li::before { content: '✓ '; color: #c9a84c; }
    .badge { display: inline-block; background: #c9a84c; color: #080808; font-size: 0.68rem; font-weight: 700; padding: 2px 10px; border-radius: 999px; margin-bottom: 4px; }
    .field { margin-bottom: 14px; }
    .field label { display: block; color: #fff; font-size: 0.9rem; margin-bottom: 6px; font-weight: 600; }
    .field input { width: 100%; padding: 13px 16px; border: 1px solid rgba(201,168,76,0.3); border-radius: 12px; background: #111; color: #fff; font-size: 0.95rem; box-sizing: border-box; }
    .field input:focus { outline: 2px solid #c9a84c; }
    .field input.err { border-color: #ff6b6b; }
    .pay-info { background: #0f0f0f; border: 1px solid rgba(201,168,76,0.25); border-radius: 12px; padding: 16px; margin-bottom: 16px; }
    .pay-info p { color: #c9a84c; font-weight: 600; margin: 0 0 6px; font-size: 0.9rem; }
    .pay-info small { color: #aaa; font-size: 0.82rem; }
    .qr-wrap { text-align: center; background: #fff; border-radius: 14px; padding: 16px; margin-bottom: 14px; }
    .qr-wrap img { width: 180px; height: 180px; }
    .amount-tag { text-align: center; font-size: 1.6rem; font-weight: 700; color: #c9a84c; margin-bottom: 6px; }
    .qr-hint { text-align: center; color: #aaa; font-size: 0.82rem; margin-bottom: 16px; }
    .result-wrap { margin-top: 14px; }
    .copy-row { display: flex; gap: 10px; margin-top: 10px; }
    .copy-row input { flex: 1; padding: 12px 14px; border: 1px solid rgba(201,168,76,0.4); border-radius: 10px; background: #0a0a0a; color: #c9a84c; font-size: 0.9rem; font-weight: 600; }
    .btn-copy { background: #c9a84c; color: #080808; border: none; padding: 12px 18px; border-radius: 10px; cursor: pointer; font-weight: 700; white-space: nowrap; }
    .success-icon { font-size: 2.8rem; text-align: center; margin-bottom: 10px; }
    .expire-note { text-align: center; color: #888; font-size: 0.82rem; margin-top: 10px; }
    .btn-main { width: 100%; padding: 14px; background: #c9a84c; color: #080808; border: none; border-radius: 12px; font-size: 1rem; font-weight: 700; cursor: pointer; margin-top: 4px; }
    .btn-main:hover { opacity: 0.9; }
    .btn-main:disabled { opacity: 0.45; cursor: not-allowed; }
    .btn-secondary { width: 100%; padding: 12px; background: #222; color: #ccc; border: 1px solid #333; border-radius: 12px; font-size: 0.95rem; cursor: pointer; margin-top: 8px; }
    .btn-secondary:hover { background: #2a2a2a; }
    .spinner { text-align: center; padding: 24px; color: #c9a84c; font-size: 1rem; }
    .seo-box { background: #10101a; border: 1px solid rgba(201,168,76,0.2); border-radius: 22px; padding: 32px; margin-top: 48px; }
    .seo-box h2 { color: #c9a84c; font-size: 1.3rem; margin: 0 0 14px; }
    .seo-box h3 { color: #fff; font-size: 1rem; margin: 20px 0 10px; }
    .seo-box p { color: #ccc; line-height: 1.8; margin: 0 0 12px; }
    .seo-box ul, .seo-box ol { color: #ccc; line-height: 2; padding-left: 20px; margin: 0 0 12px; }
    .seo-box li strong { color: #fff; }
    .seo-tags { border-top: 1px solid rgba(201,168,76,0.15); padding-top: 16px; margin-top: 8px; color: #555; font-size: 0.8rem; }
CSS;
require 'includes/header.php';
?>

<?php
// SEO Meta tags
if (!empty($pageMeta)):
?>
<meta name="description" content="<?= htmlspecialchars($pageMeta['description']) ?>">
<meta name="keywords" content="<?= htmlspecialchars($pageMeta['keywords']) ?>">
<meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
<meta property="og:description" content="<?= htmlspecialchars($pageMeta['description']) ?>">
<meta property="og:url" content="https://geargaopro.com/short-url.php">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://geargaopro.com/short-url.php">
<?php endif; ?>

<main class="container">
    <div class="hero">
        <p style="color:#c9a84c; font-size:0.9rem; margin-bottom:8px;">บริการย่อลิงก์ฟรี | Free URL Shortener</p>
        <h1>ย่อลิงก์ฟรี พร้อมสถิติคลิก</h1>
        <p>Free URL Shortener — ย่อ URL ยาวให้สั้น ใช้งานง่าย ดูสถิติคลิกได้ทันที</p>
    </div>

    <div class="url-box">
        <input type="url" id="longUrl" placeholder="https://วางลิงก์ยาวของคุณที่นี่...">
        <button class="btn-gold" onclick="startFlow()">ย่อลิงก์ →</button>
    </div>

    <!-- SEO Article -->
    <div class="seo-box">
        <h2>ย่อลิงก์ฟรี พร้อมสถิติคลิก — Free URL Shortener with Analytics</h2>

        <p>
            <strong style="color:#fff;">GearGaoPro</strong> คือบริการ
            <strong style="color:#c9a84c;">ย่อลิงก์ฟรี</strong>
            ที่ช่วยให้คุณแปลง URL ยาวๆ ให้กลายเป็นลิงก์สั้นที่จำง่าย แชร์ง่าย
            และติดตามยอดคลิกได้แบบเรียลไทม์
            เหมาะสำหรับนักการตลาด เจ้าของธุรกิจออนไลน์
            และทุกคนที่ต้องการเครื่องมือย่อ URL ที่ใช้งานง่าย
        </p>

        <h3>ทำไมต้องใช้บริการย่อลิงก์ของ GearGaoPro?</h3>
        <ul>
            <li>✅ <strong>ย่อลิงก์ฟรี</strong> — ไม่ต้องสมัครสมาชิก ใช้ได้ทันที</li>
            <li>✅ <strong>สถิติยอดคลิก</strong> — ดูได้แบบเรียลไทม์ รู้ว่าใครคลิกลิงก์คุณบ้าง</li>
            <li>✅ <strong>ลิงก์สั้นใช้ชื่อโดเมนของเรา</strong> — ดูน่าเชื่อถือ ปลอดภัย</li>
            <li>✅ <strong>รองรับทุกอุปกรณ์</strong> — มือถือ แท็บเล็ต คอมพิวเตอร์</li>
            <li>✅ <strong>แพ็กเกจ Pro</strong> — รายปี ฿99/ปี หรือ ตลอดชีพ ฿200 จ่ายครั้งเดียว</li>
        </ul>

        <h3>วิธีย่อลิงก์ฟรี — How to Shorten a URL for Free</h3>
        <ol>
            <li>วาง URL ยาวของคุณในช่องด้านบน</li>
            <li>กดปุ่ม <strong style="color:#c9a84c;">"ย่อลิงก์ →"</strong></li>
            <li>เลือกแพ็กเกจ — ฟรี 15 วัน, รายปี ฿99 หรือ ตลอดชีพ ฿200</li>
            <li>กรอกอีเมล แล้วรับลิงก์สั้นได้ทันที</li>
        </ol>

        <h3>เปรียบเทียบแพ็กเกจ — Free vs Pro</h3>
        <ul>
            <li><strong>Free (ฟรี)</strong> — สมัครด้วยอีเมล ย่อลิงก์ได้ทันที ใช้งาน 15 วัน ดูสถิติพื้นฐาน</li>
            <li><strong>รายปี (฿99/ปี)</strong> — ลิงก์อยู่ได้ 1 ปีเต็ม สถิติละเอียด</li>
            <li><strong>ตลอดชีพ (฿200)</strong> — จ่ายครั้งเดียว ลิงก์ไม่มีวันหมดอายุ คุ้มที่สุด</li>
        </ul>

        <div class="seo-tags">
            Free URL Shortener Thailand | ย่อลิงก์ฟรี | Short URL ฟรี |
            ย่อ URL พร้อมสถิติ | URL Shortener ไทย | GearGaoPro Short URL
        </div>
    </div>

</main>

<div class="overlay" id="overlay">
    <div class="modal">
        <button class="modal-close" onclick="closeModal()">×</button>

        <div class="step show" id="s1">
            <h2>เลือกแพ็กเกจ</h2>
            <p>เลือกระยะเวลาที่ต้องการใช้งานลิงก์สั้น</p>
            <div class="plan-row">
                <div class="plan-card" id="pFree" onclick="pickPlan('free')">
                    <h3>ฟรี</h3>
                    <div class="price">฿0 <small>/ 15 วัน</small></div>
                    <ul>
                        <li>สมัครด้วยอีเมล</li>
                        <li>ใช้งาน 15 วัน</li>
                        <li>ดูสถิติคลิก</li>
                    </ul>
                </div>
                <div class="plan-card" id="pAnnual" onclick="pickPlan('annual')">
                    <div class="badge">แนะนำ</div>
                    <h3>รายปี</h3>
                    <div class="price">฿99 <small>/ ปี</small></div>
                    <div style="color:#888;font-size:0.7rem;margin-bottom:4px;">~$2.83 USD</div>
                    <ul>
                        <li>ใช้งาน 1 ปีเต็ม</li>
                        <li>สถิติละเอียด</li>
                        <li>คุ้มค่า</li>
                    </ul>
                </div>
                <div class="plan-card" id="pLifetime" onclick="pickPlan('lifetime')">
                    <h3>ตลอดชีพ</h3>
                    <div class="price">฿200 <small>/ ครั้งเดียว</small></div>
                    <div style="color:#888;font-size:0.7rem;margin-bottom:4px;">~$5.71 USD</div>
                    <ul>
                        <li>ไม่มีหมดอายุ</li>
                        <li>จ่ายครั้งเดียว</li>
                        <li>คุ้มที่สุด</li>
                    </ul>
                </div>
            </div>
            <button class="btn-main" id="btnS1" onclick="goS2()" disabled>ถัดไป →</button>
        </div>

        <div class="step" id="s2">
            <h2 id="s2h">กรอกอีเมลของคุณ</h2>
            <p id="s2p">เพื่อรับลิงก์สั้นและการแจ้งเตือน</p>
            <div class="field">
                <label>อีเมล</label>
                <input type="email" id="emailIn" placeholder="your@email.com">
            </div>
            <div class="pay-info" id="proNote" style="display:none;">
                <p id="proNoteText">💳 ชำระเงิน ฿99 — รายปี (1 ปี)</p>
                <small id="proNoteDesc">ชำระผ่าน PromptPay / QR Code</small>
            </div>
            <button class="btn-main" onclick="goS3()">ยืนยัน →</button>
            <button class="btn-secondary" onclick="goStep('s1')">← ย้อนกลับ</button>
        </div>

        <div class="step" id="s3free">
            <div class="spinner">⏳ กำลังสร้างลิงก์สั้น...</div>
        </div>

        <div class="step" id="s3paid">
            <div class="spinner">⏳ กำลังเตรียมรายการชำระเงิน...</div>
        </div>

        <div class="step" id="s4">
            <div class="success-icon">🎉</div>
            <h2>สร้างลิงก์สำเร็จ!</h2>
            <p id="s4desc" style="color:#aaa; font-size:0.9rem;"></p>
            <div class="result-wrap">
                <div class="copy-row">
                    <input type="text" id="resultIn" readonly>
                    <button class="btn-copy" onclick="doCopy()">คัดลอก</button>
                </div>
                <p class="expire-note" id="expNote"></p>
            </div>
            <button class="btn-secondary" onclick="closeModal()">ปิด</button>
        </div>

    </div>
</div>

<script>
let plan = '', longUrl = '', paymentRef = '', payEmail = '';

function startFlow() {
    const inp = document.getElementById('longUrl');
    longUrl = inp.value.trim();
    if (!longUrl.startsWith('http')) {
        inp.style.borderColor = '#ff6b6b';
        inp.placeholder = 'กรุณาวาง URL ที่ถูกต้อง เช่น https://...';
        return;
    }
    inp.style.borderColor = '';
    goStep('s1');
    document.getElementById('overlay').classList.add('show');
}

function closeModal() {
    document.getElementById('overlay').classList.remove('show');
    plan = ''; paymentRef = ''; payEmail = '';
    ['pFree','pAnnual','pLifetime'].forEach(id => document.getElementById(id).classList.remove('picked'));
    document.getElementById('btnS1').disabled = true;
    document.getElementById('s3paid').innerHTML = '<div class="spinner">⏳ กำลังเตรียมรายการชำระเงิน...</div>';
    goStep('s1');
}

function pickPlan(p) {
    plan = p;
    document.getElementById('pFree').classList.toggle('picked', p === 'free');
    document.getElementById('pAnnual').classList.toggle('picked', p === 'annual');
    document.getElementById('pLifetime').classList.toggle('picked', p === 'lifetime');
    document.getElementById('btnS1').disabled = false;
}

function goS2() {
    if (!plan) return;
    const isPaid = plan !== 'free';
    document.getElementById('s2h').textContent = 'กรอกอีเมลของคุณ';
    document.getElementById('s2p').textContent = isPaid ? 'ระบบจะส่งรายละเอียดการชำระเงินทางอีเมล' : 'เพื่อรับลิงก์สั้นและการแจ้งเตือน';
    if (isPaid) {
        const amount = plan === 'lifetime' ? '฿200 (~$5.71 USD)' : '฿99 (~$2.83 USD)';
        const planName = plan === 'lifetime' ? 'ตลอดชีพ — จ่ายครั้งเดียว ไม่มีหมดอายุ' : 'รายปี — ใช้งาน 1 ปีเต็ม';
        document.getElementById('proNoteText').textContent = '💳 ชำระเงิน ' + amount + ' — ' + planName;
        document.getElementById('proNoteDesc').textContent = 'ชำระผ่าน PromptPay / QR Code';
    }
    document.getElementById('proNote').style.display = isPaid ? 'block' : 'none';
    goStep('s2');
}

function goS3() {
    const email = document.getElementById('emailIn').value.trim();
    const inp = document.getElementById('emailIn');
    if (!email || !email.includes('@')) { inp.classList.add('err'); return; }
    inp.classList.remove('err');
    payEmail = email;
    if (plan === 'free') {
        goStep('s3free');
        createLink(email, 'free', '');
    } else {
        goStep('s3paid');
        initPayment(email, plan);
    }
}

function initPayment(email, p) {
    const fd = new FormData();
    fd.append('ajax', '1');
    fd.append('action', 'init_payment');
    fd.append('email', email);
    fd.append('plan', p);
    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'ok' || data.status === 'has_plan') {
                paymentRef = data.payment_ref || '';
                renderQR(p, data.amount || (p === 'lifetime' ? 200 : 99));
            } else {
                alert(data.message || 'เกิดข้อผิดพลาด');
                goStep('s2');
            }
        })
        .catch(() => { alert('เกิดข้อผิดพลาดการเชื่อมต่อ'); goStep('s2'); });
}

function renderQR(p, amount) {
    const usdAmt = p === 'lifetime' ? '$5.71' : '$2.83';
    const planLabel = p === 'lifetime' ? 'ตลอดชีพ — จ่ายครั้งเดียว' : 'รายปี — ใช้งาน 1 ปีเต็ม';
    const qrData = encodeURIComponent('GearGaoPro Short URL ' + planLabel + ' ' + amount + 'THB Ref:' + paymentRef);
    document.getElementById('s3paid').innerHTML =
        '<h2>สแกนชำระเงิน</h2>' +
        '<p style="color:#aaa;font-size:0.88rem;margin:0 0 10px;">' + planLabel + '</p>' +
        '<div class="amount-tag">฿' + amount + ' <span style="font-size:0.9rem;color:#aaa;">~' + usdAmt + ' USD</span></div>' +
        '<div style="text-align:center;margin-bottom:10px;">' +
        '  <span style="font-size:0.75rem;color:#888;">หมายเลขอ้างอิง: </span>' +
        '  <strong style="color:#c9a84c;font-size:0.9rem;letter-spacing:1px;">' + paymentRef + '</strong>' +
        '</div>' +
        '<div class="qr-wrap"><img src="https://chart.googleapis.com/chart?chs=180x180&cht=qr&chl=' + qrData + '&choe=UTF-8" alt="QR"></div>' +
        '<p class="qr-hint">1. สแกน QR / โอน PromptPay<br>2. ระบุ Ref <strong>' + paymentRef + '</strong> ในช่องหมายเหตุ<br>3. กด "ยืนยันชำระเงิน" — <strong style="color:#4ade80;">ลิงก์สร้างให้ทันที</strong></p>' +
        '<button class="btn-main" onclick="doPaidPay()">ยืนยันชำระเงิน ✓</button>' +
        '<button class="btn-secondary" onclick="goStep(\'s2\')">← ย้อนกลับ</button>';
}

function doPaidPay() {
    createLink(payEmail, plan, paymentRef);
}

function createLink(email, p, ref) {
    const fd = new FormData();
    fd.append('ajax', '1');
    fd.append('action', 'create_link');
    fd.append('long_url', longUrl);
    fd.append('email', email);
    fd.append('plan', p);
    if (ref) fd.append('payment_ref', ref);

    fetch(window.location.href, { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'success') {
                document.getElementById('resultIn').value = data.short_url;
                const desc = p === 'lifetime' ? 'ตลอดชีพ — ไม่มีหมดอายุ ✅'
                           : p === 'annual'   ? 'รายปี 1 ปีเต็ม ✅'
                           : 'ฟรี 15 วัน ✅';
                document.getElementById('s4desc').textContent = desc;
                document.getElementById('expNote').textContent = p === 'lifetime'
                    ? 'ลิงก์นี้ไม่มีวันหมดอายุ'
                    : 'หมดอายุ: ' + data.expires;
                goStep('s4');
            } else {
                alert(data.message || 'เกิดข้อผิดพลาด');
                goStep('s2');
            }
        })
        .catch(() => { alert('เกิดข้อผิดพลาดการเชื่อมต่อ'); goStep('s2'); });
}

function doCopy() {
    const inp = document.getElementById('resultIn');
    inp.select();
    document.execCommand('copy');
    const btn = document.querySelector('.btn-copy');
    btn.textContent = 'คัดลอกแล้ว ✓';
    setTimeout(() => btn.textContent = 'คัดลอก', 2000);
}

function goStep(id) {
    document.querySelectorAll('.step').forEach(s => s.classList.remove('show'));
    document.getElementById(id).classList.add('show');
}
</script>

<?php require 'includes/footer.php'; ?>