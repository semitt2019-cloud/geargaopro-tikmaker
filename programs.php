<?php
require_once __DIR__ . '/config.php';

$pageTitle  = 'รวมโปรแกรมและเครื่องมือออนไลน์ | GearGaoPro';
$activePage = 'โปรแกรม';

// หมวดหมู่และโปรแกรม (เพิ่มได้ภายหลัง)
$categories = [
    'เครื่องมือออนไลน์' => [
        ['name'=>'Compress PDF','desc'=>'บีบอัดไฟล์ PDF ให้เล็กลง ฟรี','icon'=>'📄','link'=>url('compress-pdf.php'),'type'=>'free','tag'=>'Online Tool'],
        ['name'=>'ย่อลิงก์','desc'=>'ย่อ URL พร้อมนับสถิติคลิก','icon'=>'🔗','link'=>url('short-url.php'),'type'=>'free','tag'=>'Online Tool'],
        ['name'=>'QR Generator','desc'=>'สร้าง QR Code พร้อมโลโก้','icon'=>'📱','link'=>url('qr-generator.php'),'type'=>'free','tag'=>'Online Tool'],
        ['name'=>'Remove Background','desc'=>'ลบพื้นหลังรูปภาพด้วย AI','icon'=>'🖼️','link'=>url('remove-bg.php'),'type'=>'free','tag'=>'Online Tool'],
        ['name'=>'Image Tools','desc'=>'แก้ไขและจัดการรูปภาพออนไลน์','icon'=>'🎨','link'=>url('image-tools.php'),'type'=>'free','tag'=>'Online Tool'],
        ['name'=>'PDF Tools','desc'=>'เครื่องมือจัดการ PDF ครบชุด','icon'=>'📋','link'=>url('pdf-tools.php'),'type'=>'free','tag'=>'Online Tool'],
    ],
    'WordPress Plugin' => [
        ['name'=>'GearGao Affiliate Pro','desc'=>'ระบบ Affiliate ครบวงจรสำหรับ WooCommerce','icon'=>'⚡','link'=>url('affiliate-plugin.php'),'type'=>'paid','price'=>'$49.99','tag'=>'WP Plugin'],
    ],
    'E-Books' => [
        ['name'=>'Coming Soon','desc'=>'กำลังเพิ่มเนื้อหา รอติดตามครับ','icon'=>'📚','link'=>'#','type'=>'soon','tag'=>'E-Book'],
    ],
    'Courses' => [
        ['name'=>'Coming Soon','desc'=>'กำลังเพิ่มเนื้อหา รอติดตามครับ','icon'=>'🎓','link'=>'#','type'=>'soon','tag'=>'Course'],
    ],
    'Windows Tools' => [
        ['name'=>'Coming Soon','desc'=>'กำลังเพิ่มเนื้อหา รอติดตามครับ','icon'=>'💻','link'=>'#','type'=>'soon','tag'=>'Windows'],
    ],
];

$pageStyles = <<<'CSS'
* { box-sizing: border-box; }
.page-hero { background: linear-gradient(135deg,#0a0a0a,#111); border-bottom: 1px solid rgba(201,168,76,0.15); padding: 60px 20px 40px; text-align: center; }
.page-hero h1 { font-size: clamp(1.8rem,4vw,3rem); font-weight: 900; margin: 0 0 12px; }
.page-hero h1 em { color: #c9a84c; font-style: normal; }
.page-hero p { color: #777; font-size: 1rem; max-width: 500px; margin: 0 auto; }
.section { padding: 60px 20px; }
.section-inner { max-width: 1100px; margin: 0 auto; }
.cat-label { display: flex; align-items: center; gap: 10px; margin-bottom: 24px; }
.cat-label h2 { font-size: 1.2rem; font-weight: 800; color: #fff; margin: 0; }
.cat-line { flex: 1; height: 1px; background: rgba(255,255,255,0.05); }
.programs-grid { display: grid; grid-template-columns: repeat(auto-fill,minmax(260px,1fr)); gap: 20px; margin-bottom: 56px; }
.prog-card { background: #111; border: 1px solid rgba(255,255,255,0.06); border-radius: 18px; padding: 24px; display: flex; flex-direction: column; transition: border-color 0.2s, transform 0.2s; position: relative; overflow: hidden; }
.prog-card:hover { border-color: rgba(201,168,76,0.3); transform: translateY(-3px); }
.prog-card.soon { opacity: 0.5; }
.prog-tag { position: absolute; top: 16px; right: 16px; font-size: 10px; font-weight: 700; padding: 3px 10px; border-radius: 999px; letter-spacing: 0.5px; }
.prog-tag.free { background: rgba(34,197,94,0.15); color: #4ade80; }
.prog-tag.paid { background: rgba(201,168,76,0.15); color: #c9a84c; }
.prog-tag.soon { background: rgba(100,100,100,0.2); color: #666; }
.prog-icon { font-size: 36px; margin-bottom: 14px; }
.prog-card h3 { font-size: 1rem; font-weight: 700; color: #fff; margin: 0 0 8px; }
.prog-card p { color: #666; font-size: 0.85rem; line-height: 1.6; margin: 0 0 20px; flex: 1; }
.prog-price { font-size: 1.1rem; font-weight: 800; color: #c9a84c; margin-bottom: 12px; }
.prog-btn { display: block; text-align: center; padding: 10px 16px; border-radius: 10px; font-weight: 700; font-size: 13px; transition: all 0.15s; }
.prog-btn.free { background: rgba(34,197,94,0.1); color: #4ade80; border: 1px solid rgba(34,197,94,0.2); }
.prog-btn.free:hover { background: rgba(34,197,94,0.2); color: #4ade80; }
.prog-btn.paid { background: linear-gradient(135deg,#c9a84c,#d6b76a); color: #080808; }
.prog-btn.paid:hover { opacity: 0.9; color: #080808; }
.prog-btn.soon { background: rgba(100,100,100,0.1); color: #555; border: 1px solid rgba(100,100,100,0.2); cursor: not-allowed; }
CSS;
require 'includes/header.php';
?>

<div class="page-hero">
    <h1>รวม<em>โปรแกรม</em>และเครื่องมือ</h1>
    <p>เครื่องมือออนไลน์ฟรี, WordPress Plugin, E-Books, Courses และ Windows Tools ครบในที่เดียว</p>
</div>

<main>
<section class="section">
    <div class="section-inner">
        <?php foreach ($categories as $catName => $programs): ?>
        <div class="cat-label">
            <h2><?= sanitize($catName) ?></h2>
            <div class="cat-line"></div>
        </div>
        <div class="programs-grid">
            <?php foreach ($programs as $prog): ?>
            <div class="prog-card <?= $prog['type'] === 'soon' ? 'soon' : '' ?>">
                <span class="prog-tag <?= $prog['type'] ?>"><?= sanitize($prog['tag']) ?></span>
                <div class="prog-icon"><?= $prog['icon'] ?></div>
                <h3><?= sanitize($prog['name']) ?></h3>
                <p><?= sanitize($prog['desc']) ?></p>
                <?php if (!empty($prog['price'])): ?>
                <div class="prog-price"><?= sanitize($prog['price']) ?></div>
                <?php endif; ?>
                <a href="<?= $prog['type'] === 'soon' ? '#' : sanitize($prog['link']) ?>" class="prog-btn <?= $prog['type'] ?>">
                    <?php if ($prog['type'] === 'free'): ?>🚀 ใช้งานฟรี
                    <?php elseif ($prog['type'] === 'paid'): ?>💎 ดูรายละเอียด
                    <?php else: ?>🕐 Coming Soon
                    <?php endif; ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>
</main>

<?php require 'includes/footer.php'; ?>
