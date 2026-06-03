<?php
require_once __DIR__ . '/config.php';
$pageTitle  = 'GearGaoPro — รวมโปรแกรม เครื่องมือดิจิทัล & WordPress Plugin';
$activePage = 'หน้าแรก';
$success = get_flash('success');
$error   = get_flash('error');

// รายการโปรแกรม (เพิ่มได้ภายหลัง)
$programs = [
    // === เพิ่มโปรแกรมใหม่ที่นี่ ===
    // ['id'=>8,'img'=>'assets/img/logos/xxx.svg','name'=>'ชื่อโปรแกรม','version'=>'v1.0','desc'=>'คำอธิบาย','type'=>'free','downloads'=>0,'date'=>'วันที่','link'=>url('tool-xxx.php'),'os'=>'Online','tag'=>'Tool'],
    // ================================
    ['id'=>1,'img'=>'assets/img/logos/affiliate-pro.svg','name'=>'GearGao Affiliate Pro','version'=>'v2.0.1','desc'=>'ปลั๊กอิน WordPress ระบบ Affiliate ครบวงจร จัดการตัวแทน สร้างลิงก์ นับคลิก พร้อม Dashboard','type'=>'paid','price'=>'$49.99','downloads'=>42,'date'=>'1 มิ.ย. 2569','link'=>url('tool-affiliate-pro.php'),'os'=>'WordPress','tag'=>'WordPress Plugin'],
    ['id'=>2,'img'=>'assets/img/logos/short-url.svg','name'=>'ย่อลิงก์ GearGaoPro','version'=>'v1.0','desc'=>'บริการย่อ URL พร้อมสถิติคลิก ใช้ได้ทันทีไม่ต้องติดตั้ง ฟรี 30 วัน หรือ Pro 1 ปี $6.99','type'=>'free','downloads'=>186,'date'=>'1 มิ.ย. 2569','link'=>url('tool-short-url.php'),'os'=>'Online','tag'=>'Online Tool'],
    ['id'=>3,'img'=>'assets/img/logos/compress-pdf.svg','name'=>'Compress PDF','version'=>'v1.0','desc'=>'บีบอัดไฟล์ PDF ออนไลน์ฟรี ลดขนาดไฟล์โดยไม่เสียคุณภาพ ใช้ได้ทันทีไม่ต้องติดตั้ง','type'=>'free','downloads'=>324,'date'=>'31 พ.ค. 2569','link'=>url('tool-compress-pdf.php'),'os'=>'Online','tag'=>'PDF Tool'],
    ['id'=>4,'img'=>'assets/img/logos/qr-generator.svg','name'=>'QR Code Generator','version'=>'v1.0','desc'=>'สร้าง QR Code พร้อมโลโก้ได้ฟรี รองรับทุกขนาด ดาวน์โหลดได้ทันที','type'=>'free','downloads'=>215,'date'=>'31 พ.ค. 2569','link'=>url('tool-qr-generator.php'),'os'=>'Online','tag'=>'Online Tool'],
    ['id'=>5,'img'=>'assets/img/logos/remove-bg.svg','name'=>'Remove Background','version'=>'v1.0','desc'=>'ลบพื้นหลังรูปภาพด้วย AI อัปโหลดรูปและรับผลลัพธ์ได้ทันที','type'=>'free','downloads'=>198,'date'=>'31 พ.ค. 2569','link'=>url('tool-remove-bg.php'),'os'=>'Online','tag'=>'Image Tool'],
    ['id'=>6,'img'=>'assets/img/logos/image-tools.svg','name'=>'Image Tools','version'=>'v1.0','desc'=>'เครื่องมือแก้ไขรูปภาพออนไลน์ครบชุด ปรับขนาด ครอป แปลงฟอร์แมต และอื่นๆ','type'=>'free','downloads'=>143,'date'=>'31 พ.ค. 2569','link'=>url('tool-image-tools.php'),'os'=>'Online','tag'=>'Image Tool'],
    ['id'=>7,'img'=>'assets/img/logos/pdf-tools.svg','name'=>'PDF Tools','version'=>'v1.0','desc'=>'เครื่องมือจัดการ PDF ครบชุด รวม แบ่ง บีบ แปลง ใส่ลายน้ำ และอีกมากมาย','type'=>'free','downloads'=>267,'date'=>'31 พ.ค. 2569','link'=>url('tool-pdf-tools.php'),'os'=>'Online','tag'=>'PDF Tool'],
];

$pageStyles = <<<'CSS'
* { box-sizing:border-box; }

/* Hero */
.hero { min-height:85vh; display:flex; align-items:center; justify-content:center; text-align:center; padding:80px 20px; background:radial-gradient(ellipse at 50% 0%,rgba(201,168,76,0.1) 0%,transparent 55%); }
.hero-inner { max-width:760px; margin:0 auto; }
.hero-badge { display:inline-block; background:rgba(201,168,76,0.1); border:1px solid rgba(201,168,76,0.3); color:#c9a84c; padding:6px 20px; border-radius:999px; font-size:12px; font-weight:700; letter-spacing:1.5px; margin-bottom:28px; }
.hero h1 { font-size:clamp(2.2rem,5vw,4rem); font-weight:900; line-height:1.08; margin:0 0 20px; }
.hero h1 em { color:#c9a84c; font-style:normal; }
.hero p { font-size:1.05rem; color:#888; max-width:520px; margin:0 auto 36px; line-height:1.7; }
.hero-btns { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; margin-bottom:48px; }
.btn-gold { background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; padding:14px 36px; border-radius:999px; font-weight:800; font-size:0.95rem; display:inline-block; transition:transform 0.15s,box-shadow 0.15s; box-shadow:0 4px 20px rgba(201,168,76,0.25); }
.btn-gold:hover { transform:translateY(-2px); box-shadow:0 8px 28px rgba(201,168,76,0.35); color:#080808; }
.btn-ghost { background:transparent; color:#aaa; padding:13px 32px; border-radius:999px; font-weight:600; font-size:0.95rem; display:inline-block; border:1px solid rgba(255,255,255,0.1); transition:all 0.15s; }
.btn-ghost:hover { border-color:#c9a84c; color:#c9a84c; }
.hero-trust { display:flex; gap:32px; justify-content:center; flex-wrap:wrap; }
.trust-item { font-size:13px; color:#555; display:flex; align-items:center; gap:6px; }
.trust-item span { color:#c9a84c; font-weight:700; }

/* Programs section */
.section { padding:70px 20px; }
.section-inner { max-width:1100px; margin:0 auto; }
.section-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:32px; flex-wrap:wrap; gap:12px; }
.section-head h2 { font-size:1.5rem; font-weight:900; color:#fff; margin:0; }
.section-head h2 em { color:#c9a84c; font-style:normal; }

/* Program cards grid */
.prog-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(340px,1fr)); gap:20px; }
.prog-card { background:#111; border:1px solid rgba(255,255,255,0.06); border-radius:18px; padding:24px; display:flex; gap:18px; transition:border-color 0.2s,transform 0.2s; }
.prog-card:hover { border-color:rgba(201,168,76,0.3); transform:translateY(-3px); }
.prog-card.featured { border-color:rgba(201,168,76,0.25); background:linear-gradient(135deg,#121008,#111); }
.prog-thumb { width:72px; height:72px; border-radius:14px; background:#0d0d0d; display:flex; align-items:center; justify-content:center; flex-shrink:0; overflow:hidden; border:1px solid rgba(255,255,255,0.06); }
.prog-body { flex:1; min-width:0; }
.prog-top { display:flex; align-items:flex-start; justify-content:space-between; gap:8px; margin-bottom:6px; }
.prog-name { font-size:1rem; font-weight:700; color:#fff; margin:0; line-height:1.3; }
.prog-type-badge { font-size:10px; font-weight:700; padding:3px 10px; border-radius:999px; white-space:nowrap; flex-shrink:0; }
.prog-type-badge.free { background:rgba(34,197,94,0.12); color:#4ade80; }
.prog-type-badge.paid { background:rgba(201,168,76,0.12); color:#c9a84c; }
.prog-ver { font-size:11px; color:#555; margin-bottom:8px; }
.prog-desc { font-size:0.82rem; color:#666; line-height:1.6; margin:0 0 14px; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
.prog-footer { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; }
.prog-meta { display:flex; align-items:center; gap:14px; }
.prog-meta-item { font-size:11px; color:#555; display:flex; align-items:center; gap:4px; }
.prog-os { display:inline-block; background:rgba(59,130,246,0.1); color:#60a5fa; font-size:10px; font-weight:700; padding:2px 8px; border-radius:4px; }
.prog-tag-label { font-size:10px; color:#666; }
.prog-btn { font-size:12px; font-weight:700; padding:7px 16px; border-radius:8px; white-space:nowrap; transition:all 0.15s; }
.prog-btn.free { background:rgba(34,197,94,0.1); color:#4ade80; border:1px solid rgba(34,197,94,0.2); }
.prog-btn.free:hover { background:rgba(34,197,94,0.2); color:#4ade80; }
.prog-btn.paid { background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; }
.prog-btn.paid:hover { opacity:0.9; color:#080808; }

/* Products cards (สินค้าและบริการ) */
.products-section { padding:70px 20px; background:#0a0a0a; border-top:1px solid rgba(255,255,255,0.04); border-bottom:1px solid rgba(255,255,255,0.04); }
.products-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(320px,1fr)); gap:24px; margin-top:40px; }
.product-card { background:#111; border:1px solid rgba(201,168,76,0.15); border-radius:22px; padding:32px; display:flex; flex-direction:column; transition:border-color 0.2s,transform 0.2s; }
.product-card:hover { border-color:rgba(201,168,76,0.35); transform:translateY(-4px); }
.product-card.featured { background:linear-gradient(135deg,#131008,#111); border-color:rgba(201,168,76,0.3); }
.product-tag-bar { background:linear-gradient(135deg,rgba(201,168,76,0.25),rgba(201,168,76,0.1)); border-radius:999px; padding:6px 20px; display:inline-block; font-size:12px; font-weight:700; color:#c9a84c; margin-bottom:20px; }
.product-tag-bar.muted { background:rgba(255,255,255,0.05); color:#888; }
.product-card h3 { font-size:1.3rem; font-weight:900; color:#fff; margin:0 0 12px; }
.product-card p { color:#777; font-size:0.88rem; line-height:1.7; margin:0 0 24px; flex:1; }
.product-price { font-size:2.4rem; font-weight:900; color:#c9a84c; margin-bottom:4px; }
.product-period { font-size:12px; color:#555; margin-bottom:24px; }
.product-features { list-style:none; padding:0; margin:0 0 28px; }
.product-features li { padding:8px 0; border-bottom:1px solid rgba(255,255,255,0.04); color:#888; font-size:0.85rem; display:flex; align-items:center; gap:8px; }
.product-features li::before { content:'✓'; color:#c9a84c; font-weight:900; flex-shrink:0; }
.product-cta { display:block; text-align:center; padding:13px; border-radius:12px; font-weight:700; font-size:0.9rem; transition:all 0.15s; margin-top:auto; }
.product-cta.primary { background:linear-gradient(135deg,#c9a84c,#d6b76a); color:#080808; }
.product-cta.primary:hover { opacity:0.9; color:#080808; }
.product-cta.secondary { background:transparent; color:#c9a84c; border:1px solid rgba(201,168,76,0.3); margin-top:10px; }
.product-cta.secondary:hover { background:rgba(201,168,76,0.08); color:#c9a84c; }

/* Divider */
hr { border:none; border-top:1px solid rgba(255,255,255,0.04); margin:0; }

/* Flash */
.flash { padding:14px 20px; border-radius:12px; max-width:600px; margin:20px auto; font-size:14px; }
.flash.s { background:rgba(201,168,76,0.1); color:#f3e6b2; border:1px solid rgba(201,168,76,0.25); }
.flash.e { background:rgba(255,25,25,0.08); color:#ffb6b6; border:1px solid rgba(255,25,25,0.25); }

@media (max-width:600px) {
    .prog-grid { grid-template-columns:1fr; }
    .hero-trust { gap:16px; }
}
CSS;
require 'includes/header.php';
?>

<!-- HERO -->
<section class="hero">
    <div class="hero-inner">
        <div class="hero-badge">🔧 TOOLS · PLUGINS · PROGRAMS</div>
        <h1>รวม<em>เครื่องมือดิจิทัล</em><br>ครบในที่เดียว</h1>
        <p>เครื่องมือออนไลน์ฟรี WordPress Plugin และโปรแกรมสำหรับธุรกิจออนไลน์ไทย</p>
        <div class="hero-btns">
            <a class="btn-gold" href="#programs">🔧 ดูโปรแกรมทั้งหมด</a>
            <a class="btn-ghost" href="#products">💎 สินค้าและบริการ</a>
        </div>
        <div class="hero-trust">
            <div class="trust-item"><span>✓</span> เครื่องมือส่วนใหญ่ฟรี</div>
            <div class="trust-item"><span>✓</span> ไม่ต้องติดตั้ง</div>
            <div class="trust-item"><span>✓</span> ใช้งานได้ทันที</div>
            <div class="trust-item"><span>✓</span> Support ภาษาไทย</div>
        </div>
    </div>
</section>

<?php if ($success||$error): ?>
<div style="padding:0 20px;">
    <?php if($success):?><div class="flash s"><?=sanitize($success)?></div><?php endif;?>
    <?php if($error):?><div class="flash e"><?=sanitize($error)?></div><?php endif;?>
</div>
<?php endif; ?>

<main>

<!-- PROGRAMS LIST -->
<section class="section" id="programs">
    <div class="section-inner">
        <div class="section-head">
            <h2>โปรแกรม<em>และเครื่องมือ</em></h2>
        </div>
        <div class="prog-grid">
            <?php foreach ($programs as $prog): ?>
            <a href="<?= sanitize($prog['link']) ?>" class="prog-card <?= $prog['type']==='paid'?'featured':'' ?>">
                <div class="prog-thumb">
                    <img src="<?= url(sanitize($prog['img'])) ?>" alt="<?= sanitize($prog['name']) ?>" style="width:64px;height:64px;object-fit:contain;border-radius:10px;">
                </div>
                <div class="prog-body">
                    <div class="prog-top">
                        <h3 class="prog-name"><?= sanitize($prog['name']) ?></h3>
                        <span class="prog-type-badge <?= $prog['type'] ?>"><?= $prog['type']==='paid'?'💎 PAID':'FREE' ?></span>
                    </div>
                    <div class="prog-ver"><?= sanitize($prog['version']) ?> · <span class="prog-tag-label"><?= sanitize($prog['tag']) ?></span></div>
                    <p class="prog-desc"><?= sanitize($prog['desc']) ?></p>
                    <div class="prog-footer">
                        <div class="prog-meta">
                            <div class="prog-meta-item">⬇️ <?= number_format($prog['downloads']) ?></div>
                            <div class="prog-meta-item">📅 <?= sanitize($prog['date']) ?></div>
                            <span class="prog-os"><?= sanitize($prog['os']) ?></span>
                        </div>
                        <span class="prog-btn <?= $prog['type'] ?>"><?= $prog['type']==='paid'?'ดูรายละเอียด →':'ใช้งาน →' ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<hr>

<!-- PRODUCTS & SERVICES -->
<section class="products-section" id="products">
    <div class="section-inner">
        <div class="section-head">
            <h2><em>สินค้า</em>และบริการ</h2>
        </div>
        <div class="products-grid">

            <!-- WordPress Plugin -->
            <div class="product-card featured">
                <span class="product-tag-bar">WordPress Plugin</span>
                <h3>GearGaoAffiliate Pro</h3>
                <p>ปลั๊กอิน WordPress ระบบ Affiliate ครบวงจร จัดการตัวแทนจำหน่าย ย่อลิงก์ นับสถิติคลิก พร้อม Dashboard สำหรับตัวแทน</p>
                <div class="product-price">$49.99 USD</div>
                <div class="product-period">จ่ายครั้งเดียว ใช้ได้ตลอด (One-time payment)</div>
                <ul class="product-features">
                    <li>ย่อลิงก์ Affiliate ไม่จำกัด</li>
                    <li>Dashboard ตัวแทนจำหน่าย</li>
                    <li>นับสถิติคลิกแม่นยำ</li>
                    <li>ระบบตั้งค่าคอมมิชชัน %</li>
                    <li>License Key + Auto Update ฟรี</li>
                </ul>
                <a class="product-cta primary" href="<?= url('affiliate-plugin.php') ?>">ดูรายละเอียด →</a>
                <a class="product-cta secondary" href="<?= url('checkout.php') ?>">💎 ซื้อเลย $49.99</a>
            </div>

            <!-- Short URL -->
            <div class="product-card">
                <span class="product-tag-bar muted">บริการย่อลิงก์</span>
                <h3>ย่อลิงก์ GearGaoPro</h3>
                <p>บริการย่อลิงก์พร้อมสถิติคลิก ใช้ได้ทันทีไม่ต้องติดตั้ง เหมาะสำหรับทุกคนที่ต้องการแชร์ลิงก์สั้นและติดตามผล</p>
                <div class="product-price" style="font-size:2rem;">ฟรี</div>
                <div class="product-period">30 วัน หรือ Pro 1 ปี เพียง $6.99 USD</div>
                <ul class="product-features">
                    <li>ย่อลิงก์ฟรี 30 วัน</li>
                    <li>ดูสถิติคลิกได้ทันที</li>
                    <li>Pro: ใช้งาน 1 ปีเต็ม</li>
                    <li>ไม่ต้องติดตั้งอะไรเพิ่ม</li>
                    <li>รองรับทุกอุปกรณ์</li>
                </ul>
                <a class="product-cta primary" href="<?= url('short-url.php') ?>">ใช้ฟรีเลย →</a>
                <a class="product-cta secondary" href="<?= url('short-url.php') ?>">ดูแพ็กเกจ Pro $6.99</a>
            </div>

        </div>
    </div>
</section>

</main>
<?php require 'includes/footer.php'; ?>
