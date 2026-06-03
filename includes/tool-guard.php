<?php
/**
 * Tool Guard — ระบบ auth + usage limit สำหรับทุก tool
 * include ไฟล์นี้หลัง config.php
 */

if (!defined('FREE_USES')) define('FREE_USES', 2);

$TOOL_PLANS = [
    'monthly'   => ['label' => '1 เดือน',  'price' => 50,  'days' => 30,  'badge' => ''],
    'quarterly' => ['label' => '3 เดือน',  'price' => 100, 'days' => 90,  'badge' => 'ยอดนิยม'],
    'yearly'    => ['label' => '1 ปี',      'price' => 500, 'days' => 365, 'badge' => 'คุ้มสุด'],
];

// ตรวจสอบ subscription ที่ยังใช้งานได้
function tg_has_sub($email) {
    try {
        $s = db_connect()->prepare("SELECT id FROM subscriptions WHERE email=? AND status='active' AND expires_at>NOW() LIMIT 1");
        $s->execute([$email]);
        return $s->fetch() !== false;
    } catch (PDOException $e) { return false; }
}

// นับจำนวนครั้งที่ใช้ tool
function tg_count($email, $tool) {
    try {
        $s = db_connect()->prepare("SELECT COUNT(*) FROM tool_usage WHERE email=? AND tool=?");
        $s->execute([$email, $tool]);
        return (int)$s->fetchColumn();
    } catch (PDOException $e) { return 0; }
}

// บันทึกการใช้งาน
function tg_record($email, $tool) {
    if (!$email || $email === ADMIN_EMAIL) return;
    try {
        $s = db_connect()->prepare("INSERT INTO tool_usage (email, tool) VALUES (?,?)");
        $s->execute([$email, $tool]);
    } catch (PDOException $e) {}
}

/**
 * ตรวจสอบสิทธิ์การใช้งาน tool
 * คืนค่า array: ['ok'=>bool, 'reason'=>string, 'uses'=>int, 'free_left'=>int]
 */
function tg_check($tool) {
    $email = $_SESSION['customer_email'] ?? null;
    if (!$email) return ['ok' => false, 'reason' => 'login'];
    if ($email === ADMIN_EMAIL) return ['ok' => true, 'role' => 'admin', 'uses' => 0, 'free_left' => 999];
    if (tg_has_sub($email)) return ['ok' => true, 'role' => 'pro', 'uses' => 0, 'free_left' => 999];
    $uses = tg_count($email, $tool);
    $left = FREE_USES - $uses;
    if ($left > 0) return ['ok' => true, 'role' => 'free', 'uses' => $uses, 'free_left' => $left];
    return ['ok' => false, 'reason' => 'limit', 'uses' => $uses, 'free_left' => 0];
}

/**
 * ใช้สำหรับ tool ที่เป็น AJAX POST
 * ถ้าไม่ผ่านจะ echo JSON และ exit
 */
function tg_ajax($tool) {
    $r = tg_check($tool);
    if (!$r['ok']) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'reason' => $r['reason'],
            'message' => $r['reason'] === 'login' ? 'กรุณาเข้าสู่ระบบก่อนใช้งาน' : 'ครบ ' . FREE_USES . ' ครั้งแล้ว กรุณาอัปเกรด']);
        exit;
    }
    return $r;
}

// HTML ของ paywall modal
function tg_paywall_modal() {
    global $TOOL_PLANS;
    ob_start(); ?>
<div id="tg-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.85);z-index:9998;backdrop-filter:blur(6px);"></div>
<div id="tg-modal" style="display:none;position:fixed;top:50%;left:50%;transform:translate(-50%,-50%);z-index:9999;width:min(520px,95vw);background:#111;border:1px solid rgba(201,168,76,0.35);border-radius:24px;padding:36px;box-shadow:0 32px 80px rgba(0,0,0,0.7);">
    <div style="text-align:center;margin-bottom:28px;">
        <div style="font-size:2.5rem;margin-bottom:12px;">🔒</div>
        <h2 style="color:#fff;font-size:1.5rem;font-weight:900;margin:0 0 8px;">ครบ <?= FREE_USES ?> ครั้งฟรีแล้ว</h2>
        <p style="color:#888;font-size:0.9rem;margin:0;">เลือกแพ็กเกจเพื่อใช้งานต่อได้ไม่จำกัด</p>
    </div>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px;">
        <?php foreach ($TOOL_PLANS as $id => $p): ?>
        <div onclick="tgSelectPlan('<?= $id ?>')" id="plan-<?= $id ?>" style="border:2px solid rgba(201,168,76,0.2);border-radius:16px;padding:18px 12px;text-align:center;cursor:pointer;transition:all 0.2s;position:relative;" onmouseover="this.style.borderColor='#c9a84c'" onmouseout="if(this.id!==tgSelectedPlan){this.style.borderColor='rgba(201,168,76,0.2)'}">
            <?php if ($p['badge']): ?>
            <div style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:#c9a84c;color:#080808;font-size:10px;font-weight:800;padding:2px 10px;border-radius:999px;white-space:nowrap;"><?= $p['badge'] ?></div>
            <?php endif; ?>
            <div style="color:#c9a84c;font-size:1.5rem;font-weight:900;margin-bottom:4px;"><?= $p['price'] ?>฿</div>
            <div style="color:#fff;font-size:0.85rem;font-weight:700;"><?= $p['label'] ?></div>
            <div style="color:#555;font-size:11px;margin-top:4px;"><?= round($p['price']/$p['days'],1) ?>฿/วัน</div>
        </div>
        <?php endforeach; ?>
    </div>
    <div id="tg-payment-note" style="background:rgba(201,168,76,0.08);border:1px solid rgba(201,168,76,0.2);border-radius:12px;padding:14px;margin-bottom:20px;text-align:center;display:none;">
        <p style="color:#c9a84c;font-size:0.88rem;margin:0 0 6px;font-weight:700;">ระบบชำระเงินกำลังเปิดให้บริการเร็วๆ นี้</p>
        <p style="color:#666;font-size:0.8rem;margin:0;">ติดต่อ admin เพื่อสมัคร: <a href="mailto:mister.ken353@gmail.com" style="color:#c9a84c;">mister.ken353@gmail.com</a></p>
    </div>
    <button onclick="tgSubmitPlan()" style="width:100%;background:linear-gradient(135deg,#c9a84c,#d6b76a);color:#080808;border:none;padding:15px;border-radius:12px;font-size:1rem;font-weight:800;cursor:pointer;margin-bottom:10px;">อัปเกรดแพ็กเกจที่เลือก</button>
    <button onclick="tgCloseModal()" style="width:100%;background:transparent;color:#555;border:1px solid rgba(255,255,255,0.08);padding:12px;border-radius:12px;font-size:0.9rem;cursor:pointer;">ปิด (ใช้งานฟรีได้ <?= FREE_USES ?> ครั้ง)</button>
</div>
<script>
var tgSelectedPlan = '';
function tgSelectPlan(id) {
    if (tgSelectedPlan) { var p=document.getElementById('plan-'+tgSelectedPlan); if(p) p.style.borderColor='rgba(201,168,76,0.2)'; }
    tgSelectedPlan = id;
    var el=document.getElementById('plan-'+id);
    if(el) el.style.borderColor='#c9a84c';
    document.getElementById('tg-payment-note').style.display='block';
}
function tgOpenModal() {
    document.getElementById('tg-overlay').style.display='block';
    document.getElementById('tg-modal').style.display='block';
    document.body.style.overflow='hidden';
}
function tgCloseModal() {
    document.getElementById('tg-overlay').style.display='none';
    document.getElementById('tg-modal').style.display='none';
    document.body.style.overflow='';
}
function tgSubmitPlan() {
    if(!tgSelectedPlan){alert('กรุณาเลือกแพ็กเกจก่อน');return;}
    document.getElementById('tg-payment-note').style.display='block';
    document.getElementById('tg-payment-note').innerHTML='<p style="color:#c9a84c;font-size:0.88rem;margin:0 0 6px;font-weight:700;">กรุณาติดต่อ Admin เพื่อชำระเงิน</p><p style="color:#aaa;font-size:0.85rem;margin:0;">📧 <a href="mailto:mister.ken353@gmail.com?subject=สมัครแพ็กเกจ '+tgSelectedPlan+'" style="color:#c9a84c;">mister.ken353@gmail.com</a></p>';
}
document.getElementById('tg-overlay').addEventListener('click', tgCloseModal);
</script>
    <?php return ob_get_clean();
}

// Badge แสดงจำนวน free uses เหลือ
function tg_badge($access) {
    if (!isset($access['role']) || $access['role'] === 'admin' || $access['role'] === 'pro') return '';
    $left = $access['free_left'] ?? 0;
    return '<div style="display:inline-flex;align-items:center;gap:6px;background:rgba(201,168,76,0.1);border:1px solid rgba(201,168,76,0.3);border-radius:8px;padding:6px 14px;font-size:13px;color:#c9a84c;margin-bottom:16px;">
        ⚡ ใช้งานฟรีเหลืออีก <strong>' . $left . '</strong> ครั้ง — <a href="#" onclick="tgOpenModal();return false;" style="color:#c9a84c;font-weight:700;">อัปเกรด</a>
    </div>';
}
