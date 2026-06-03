<?php
if (!isset($pageTitle)) $pageTitle = 'GearGaoPro';
if (!isset($activePage)) $activePage = '';
if (!isset($pageStyles)) $pageStyles = '';
$isLoggedIn = isset($_SESSION['customer_id']) || isset($_SESSION['admin_id']);
$userName = $_SESSION['customer_name'] ?? $_SESSION['admin_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <style>
        :root { --bg:#080808; --surface:#111; --gold:#c9a84c; --gold2:#d6b76a; --text:#f5f5f7; --muted:#999; --border:rgba(201,168,76,0.18); }
        * { box-sizing:border-box; margin:0; padding:0; }
        html,body { background:var(--bg); color:var(--text); font-family:'Noto Sans Thai',Arial,sans-serif; line-height:1.6; }
        body { display:flex; flex-direction:column; min-height:100vh; }
        a { color:var(--muted); text-decoration:none; transition:color 0.2s; }
        a:hover { color:var(--gold); }
        .navbar { position:sticky; top:0; z-index:100; background:rgba(8,8,8,0.97); border-bottom:1px solid var(--border); backdrop-filter:blur(12px); padding:0 32px; height:64px; display:flex; align-items:center; justify-content:space-between; gap:16px; }
        .nav-brand a { display:flex; align-items:center; }
        .nav-links { display:flex; align-items:center; gap:4px; }
        .nav-links a { font-size:14px; font-weight:500; color:#aaa; padding:7px 14px; border-radius:8px; transition:all 0.2s; }
        .nav-links a:hover { color:var(--gold); background:rgba(201,168,76,0.08); }
        .nav-links a.active { color:var(--gold); }
        .nav-right { display:flex; align-items:center; gap:10px; }
        .nav-login-btn { background:transparent; color:#aaa !important; padding:7px 18px; border-radius:8px; font-size:14px; border:1px solid rgba(255,255,255,0.1); transition:all 0.2s; }
        .nav-login-btn:hover { border-color:var(--gold); color:var(--gold) !important; }
        .nav-user { display:flex; align-items:center; gap:8px; font-size:13px; color:#aaa; }
        .nav-avatar { width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg,#c9a84c,#8b6914); display:flex; align-items:center; justify-content:center; font-weight:800; color:#080808; font-size:13px; }
        .nav-hamburger { display:none; background:none; border:none; cursor:pointer; color:#aaa; padding:8px; }
        .button { display:inline-flex; align-items:center; justify-content:center; padding:12px 24px; border-radius:999px; border:none; cursor:pointer; background:var(--gold); color:#080808; font-weight:700; transition:opacity 0.2s,transform 0.15s; }
        .button:hover { opacity:0.9; transform:translateY(-1px); color:#080808; }
        .card { background:#111; border:1px solid var(--border); border-radius:20px; padding:28px; }
        .message { padding:14px 18px; border-radius:12px; margin-bottom:20px; }
        .message.success { background:rgba(201,168,76,0.12); color:#f3e6b2; border:1px solid rgba(201,168,76,0.3); }
        .message.error { background:rgba(255,25,25,0.1); color:#ffb6b6; border:1px solid rgba(255,25,25,0.3); }
        input,textarea,select,button { font:inherit; }
        input,textarea,select { width:100%; border-radius:12px; border:1px solid rgba(255,255,255,0.08); background:#0d0d0d; color:var(--text); padding:12px 14px; }
        input:focus,textarea:focus,select:focus { outline:2px solid rgba(201,168,76,0.5); outline-offset:2px; }
        .container { width:min(1100px,calc(100% - 40px)); margin:0 auto; padding:32px 0 56px; flex:1; }
        @media (max-width:768px) {
            .navbar { padding:0 16px; }
            .nav-hamburger { display:flex; }
            .nav-links { display:none; position:absolute; top:64px; left:0; right:0; background:rgba(8,8,8,0.98); border-bottom:1px solid var(--border); flex-direction:column; padding:12px 16px 20px; gap:4px; }
            .nav-links.open { display:flex; }
            .nav-links a { width:100%; }
        }
    </style>
    <?php if (!empty($pageStyles)): ?><style><?= $pageStyles ?></style><?php endif; ?>
</head>
<body>
<header class="navbar">
    <div class="nav-brand">
        <a href="<?= url('index.php') ?>">
            <svg viewBox="0 0 220 36" height="34" xmlns="http://www.w3.org/2000/svg">
                <circle cx="14" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="8" y="13" width="12" height="10" rx="3" fill="#080808" stroke="#c9a84c" stroke-width="2"/>
                <circle cx="36" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="30" y="13" width="12" height="10" rx="3" fill="#080808" stroke="#c9a84c" stroke-width="2"/>
                <circle cx="58" cy="18" r="10" fill="none" stroke="#c9a84c" stroke-width="2.5"/>
                <rect x="52" y="13" width="12" height="10" rx="3" fill="#080808" stroke="#c9a84c" stroke-width="2"/>
                <text x="76" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Gear</text>
                <text x="118" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#f5f5f7">Gao</text>
                <text x="152" y="24" font-family="Georgia,serif" font-size="16" font-weight="700" fill="#c9a84c">Pro</text>
            </svg>
        </a>
    </div>
    <button class="nav-hamburger" onclick="document.querySelector('.nav-links').classList.toggle('open')" aria-label="เมนู">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
    </button>
    <nav class="nav-links">
        <a href="<?= url('index.php') ?>" class="<?= $activePage==='หน้าแรก'?'active':'' ?>">หน้าแรก</a>
        <a href="<?= url('about.php') ?>" class="<?= $activePage==='About'?'active':'' ?>">About Us</a>
        <a href="<?= url('contact.php') ?>" class="<?= $activePage==='Contact'?'active':'' ?>">Contact</a>
        <a href="<?= url('privacy.php') ?>" class="<?= $activePage==='นโยบาย'?'active':'' ?>">นโยบายความเป็นส่วนตัว</a>
    </nav>
    <div class="nav-right">
        <?php if ($isLoggedIn): ?>
            <div class="nav-user">
                <div class="nav-avatar"><?= strtoupper(substr($userName,0,1))?:'U' ?></div>
                <span><?= sanitize(explode(' ',$userName)[0]) ?></span>
                <a href="<?= url('logout.php') ?>" style="font-size:12px;color:#555;padding:4px 8px;">ออก</a>
            </div>
        <?php else: ?>
            <a href="<?= url('login.php') ?>" class="nav-login-btn">เข้าสู่ระบบ</a>
        <?php endif; ?>
        <?php if (isset($_SESSION['admin_id'])): ?>
        <a href="<?= url('admin-dashboard.php') ?>" style="width:32px;height:32px;border-radius:50%;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:#777;" title="Admin">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-7 8-7s8 3 8 7"/></svg>
        </a>
        <?php endif; ?>
    </div>
</header>
