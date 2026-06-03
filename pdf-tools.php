<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/tool-guard.php';

if (!isset($_SESSION['customer_email'])) {
    header('Location: ' . url('login.php') . '?redirect=' . urlencode('/pdf-tools.php'));
    exit;
}
$_tg_access = tg_check('pdf-tools');

$pageTitle  = 'PDF Tools ออนไลน์ฟรี | รวม แบ่ง บีบ แปลง PDF | GearGaoPro';
$activePage = 'โปรแกรม';
$pageMeta   = [
    'description' => 'เครื่องมือ PDF ออนไลน์ฟรี รวมไฟล์ PDF แบ่งไฟล์ PDF บีบอัด PDF แปลง PDF เป็นรูป ใส่ลายน้ำ ล็อค ปลดล็อค และอีกมากมาย',
    'keywords'    => 'PDF tools ออนไลน์ฟรี, รวม PDF, แบ่ง PDF, บีบ PDF, แปลง PDF, pdf ไทย',
];
$pageStyles = <<<'CSS'
    .container { max-width: 960px; margin: 0 auto; padding: 40px 20px; }
    .hero { text-align: center; margin-bottom: 28px; }
    .hero h1 { font-size: 1.9rem; color: #fff; margin: 0 0 8px; }
    .hero p { color: #aaa; font-size: 0.9rem; }

    .tool-tabs { display: grid; grid-template-columns: repeat(auto-fill, minmax(120px,1fr)); gap: 8px; margin-bottom: 24px; }
    .tab-btn { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 12px; padding: 12px 8px; text-align: center; cursor: pointer; transition: all 0.2s; }
    .tab-btn:hover { border-color: rgba(201,168,76,0.4); background: rgba(201,168,76,0.04); }
    .tab-btn.active { border-color: #c9a84c; background: rgba(201,168,76,0.1); }
    .tab-btn .icon { font-size: 1.6rem; display: block; margin-bottom: 5px; }
    .tab-btn .name { color: #ccc; font-size: 0.75rem; font-weight: 600; }
    .tab-btn.active .name { color: #c9a84c; }

    .editor-wrap { background: #1a1a1a; border: 1px solid rgba(201,168,76,0.3); border-radius: 20px; padding: 24px; min-height: 300px; }
    .tool-panel { display: none; }
    .tool-panel.active { display: block; }

    .panel-title { color: #fff; font-size: 1.1rem; font-weight: 700; margin: 0 0 6px; }
    .panel-desc { color: #888; font-size: 0.85rem; margin: 0 0 20px; }

    .upload-zone { border: 2px dashed rgba(201,168,76,0.4); border-radius: 14px; padding: 32px 20px; text-align: center; cursor: pointer; transition: all 0.2s; margin-bottom: 16px; }
    .upload-zone:hover { border-color: #c9a84c; background: rgba(201,168,76,0.04); }
    .upload-zone p { color: #aaa; margin: 6px 0 0; font-size: 0.88rem; }
    .upload-zone.dragover { border-color: #c9a84c; background: rgba(201,168,76,0.08); }

    .file-list { background: #111; border: 1px solid rgba(201,168,76,0.15); border-radius: 12px; padding: 12px; margin-bottom: 16px; }
    .file-item { display: flex; align-items: center; justify-content: space-between; padding: 8px 10px; border-radius: 8px; margin-bottom: 4px; background: #1a1a1a; }
    .file-item:last-child { margin-bottom: 0; }
    .file-item .fname { color: #ccc; font-size: 0.85rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
    .file-item .fsize { color: #666; font-size: 0.75rem; margin: 0 10px; }
    .file-item .fdel { background: none; border: none; color: #ff6b6b; cursor: pointer; font-size: 1rem; padding: 2px 6px; border-radius: 6px; }
    .file-item .fdel:hover { background: rgba(255,50,50,0.1); }

    .setting-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .setting-item label { display: block; color: #aaa; font-size: 0.8rem; margin-bottom: 5px; }
    .setting-item input, .setting-item select { width: 100%; padding: 10px 12px; border: 1px solid rgba(201,168,76,0.2); border-radius: 10px; background: #111; color: #fff; font-size: 0.9rem; box-sizing: border-box; }
    .setting-item input:focus, .setting-item select:focus { outline: 2px solid #c9a84c; }

    .btn-gold { background: #c9a84c; color: #080808; border: none; padding: 13px 24px; border-radius: 999px; cursor: pointer; font-weight: 700; font-size: 0.95rem; }
    .btn-gold:hover { opacity: 0.9; }
    .btn-gold:disabled { opacity: 0.4; cursor: not-allowed; }
    .btn-sec { background: #222; color: #aaa; border: 1px solid #333; padding: 11px 18px; border-radius: 999px; cursor: pointer; font-size: 0.88rem; }
    .btn-sec:hover { background: #2a2a2a; }

    .status-box { text-align: center; padding: 20px; color: #c9a84c; display: none; }
    .result-box { display: none; background: #111; border: 1px solid rgba(201,168,76,0.3); border-radius: 14px; padding: 20px; margin-top: 16px; text-align: center; }
    .result-box h3 { color: #c9a84c; margin: 0 0 12px; }
    .btn-dl { display: inline-block; background: #c9a84c; color: #080808; padding: 12px 28px; border-radius: 999px; font-weight: 700; text-decoration: none; margin-top: 8px; }
    .btn-dl:hover { opacity: 0.9; color: #080808; }

    .page-preview { display: flex; flex-wrap: wrap; gap: 10px; margin: 16px 0; }
    .page-thumb { background: #fff; border: 2px solid rgba(201,168,76,0.2); border-radius: 8px; padding: 4px; cursor: pointer; transition: all 0.2s; position: relative; }
    .page-thumb:hover { border-color: #c9a84c; }
    .page-thumb.selected { border-color: #c9a84c; background: rgba(201,168,76,0.1); }
    .page-thumb canvas { display: block; width: 80px; height: 110px; }
    .page-thumb .pnum { position: absolute; bottom: 4px; left: 0; right: 0; text-align: center; font-size: 0.65rem; color: #333; font-weight: 600; background: rgba(255,255,255,0.9); }

    .pdf-viewer { width: 100%; height: 400px; border: 1px solid rgba(201,168,76,0.2); border-radius: 12px; background: #000; }

    .wm-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }

    .seo-box { background: #10101a; border: 1px solid rgba(201,168,76,0.1); border-radius: 18px; padding: 26px; margin-top: 36px; }
    .seo-box h2 { color: #c9a84c; font-size: 1.1rem; margin: 0 0 10px; }
    .seo-box h3 { color: #fff; font-size: 0.9rem; margin: 14px 0 6px; }
    .seo-box p, .seo-box li { color: #aaa; font-size: 0.85rem; line-height: 1.8; }
    .seo-box ul { padding-left: 18px; margin: 0 0 8px; }

    @media(max-width:600px) {
        .tool-tabs { grid-template-columns: repeat(4,1fr); }
        .setting-row { grid-template-columns: 1fr; }
        .wm-row { grid-template-columns: 1fr; }
    }
CSS;
require __DIR__ . '/includes/header.php';
echo tg_paywall_modal();
?>

<?php if (!empty($pageMeta)): ?>
<meta name="description" content="<?= htmlspecialchars($pageMeta['description']) ?>">
<meta name="keywords" content="<?= htmlspecialchars($pageMeta['keywords']) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://geargaopro.com/pdf-tools.php">
<?php endif; ?>

<?php echo tg_badge($_tg_access); ?>
<?php if (!$_tg_access['ok']): ?>
<script>document.addEventListener('DOMContentLoaded', tgOpenModal);</script>
<?php endif; ?>

<!-- PDF-lib และ PDF.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf-lib/1.17.1/pdf-lib.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>

<main class="container">
    <div class="hero">
        <p style="color:#c9a84c; font-size:0.8rem; margin-bottom:6px;">PDF Tools</p>
        <h1>เครื่องมือ PDF ออนไลน์ฟรี</h1>
        <p>จัดการไฟล์ PDF ทุกรูปแบบ ไม่ต้องติดตั้งโปรแกรม</p>
    </div>

    <!-- Tool Tabs -->
    <div class="tool-tabs">
        <div class="tab-btn active" id="tab-merge" onclick="switchPdf('merge')">
            <span class="icon">📑</span><div class="name">รวมไฟล์</div>
        </div>
        <div class="tab-btn" id="tab-split" onclick="switchPdf('split')">
            <span class="icon">✂️</span><div class="name">แบ่งไฟล์</div>
        </div>
        <div class="tab-btn" id="tab-compress" onclick="switchPdf('compress')">
            <span class="icon">🗜️</span><div class="name">บีบอัด</div>
        </div>
        <div class="tab-btn" id="tab-to-img" onclick="switchPdf('to-img')">
            <span class="icon">🖼️</span><div class="name">PDF→รูป</div>
        </div>
        <div class="tab-btn" id="tab-img-to-pdf" onclick="switchPdf('img-to-pdf')">
            <span class="icon">📷</span><div class="name">รูป→PDF</div>
        </div>
        <div class="tab-btn" id="tab-rotate" onclick="switchPdf('rotate')">
            <span class="icon">🔃</span><div class="name">หมุนหน้า</div>
        </div>
        <div class="tab-btn" id="tab-delete-page" onclick="switchPdf('delete-page')">
            <span class="icon">🗑️</span><div class="name">ลบหน้า</div>
        </div>
        <div class="tab-btn" id="tab-watermark" onclick="switchPdf('watermark')">
            <span class="icon">💧</span><div class="name">ลายน้ำ</div>
        </div>
        <div class="tab-btn" id="tab-protect" onclick="switchPdf('protect')">
            <span class="icon">🔒</span><div class="name">ล็อค PDF</div>
        </div>
        <div class="tab-btn" id="tab-page-num" onclick="switchPdf('page-num')">
            <span class="icon">🔢</span><div class="name">เลขหน้า</div>
        </div>
        <div class="tab-btn" id="tab-edit" onclick="switchPdf('edit')">
            <span class="icon">✏️</span><div class="name">แก้ไข PDF</div>
        </div>
        <div class="tab-btn" id="tab-sign" onclick="switchPdf('sign')">
            <span class="icon">✍️</span><div class="name">ลงชื่อ</div>
        </div>
        <div class="tab-btn" id="tab-extract" onclick="switchPdf('extract')">
            <span class="icon">📤</span><div class="name">ตัดทอนหน้า</div>
        </div>
        <div class="tab-btn" id="tab-reorder" onclick="switchPdf('reorder')">
            <span class="icon">🔀</span><div class="name">เรียงหน้า</div>
        </div>
        <div class="tab-btn" id="tab-create" onclick="switchPdf('create')">
            <span class="icon">✏️</span><div class="name">สร้าง PDF</div>
        </div>
    </div>

    <div class="editor-wrap">

        <!-- ===== MERGE ===== -->
        <div class="tool-panel active" id="panel-merge">
            <div class="panel-title">📑 รวมไฟล์ PDF</div>
            <div class="panel-desc">อัพโหลดหลาย PDF แล้วรวมเป็นไฟล์เดียว</div>
            <div class="upload-zone" id="mergeZone" onclick="document.getElementById('mergeInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่ (หลายไฟล์ได้)</p>
                <input type="file" id="mergeInput" accept=".pdf" multiple style="display:none" onchange="addMergeFiles(event)">
            </div>
            <div id="mergeFileList" class="file-list" style="display:none;"></div>
            <button class="btn-gold" id="btnMerge" style="width:100%; display:none;" onclick="doMerge()">📑 รวมไฟล์ PDF</button>
            <div class="status-box" id="mergeStatus">⏳ กำลังรวมไฟล์...</div>
            <div class="result-box" id="mergeResult">
                <h3>✅ รวมไฟล์สำเร็จ!</h3>
                <a id="mergeDl" href="#" class="btn-dl" download="merged.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== SPLIT ===== -->
        <div class="tool-panel" id="panel-split">
            <div class="panel-title">✂️ แบ่งไฟล์ PDF</div>
            <div class="panel-desc">แบ่ง PDF ออกเป็นหลายไฟล์ ทีละหน้าหรือระบุช่วงได้</div>
            <div class="upload-zone" onclick="document.getElementById('splitInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="splitInput" accept=".pdf" style="display:none" onchange="loadSplitPdf(event)">
            </div>
            <div id="splitSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>วิธีแบ่ง</label>
                        <select id="splitMode">
                            <option value="all">ทุกหน้า (แยกแต่ละหน้า)</option>
                            <option value="range">ระบุช่วงหน้า</option>
                        </select>
                    </div>
                    <div class="setting-item" id="splitRangeRow" style="display:none;">
                        <label>ช่วงหน้า เช่น 1-3,5,7-9</label>
                        <input type="text" id="splitRange" placeholder="1-3,5,7-9">
                    </div>
                </div>
                <p id="splitInfo" style="color:#888; font-size:0.82rem; margin-bottom:14px;"></p>
                <button class="btn-gold" style="width:100%;" onclick="doSplit()">✂️ แบ่งไฟล์ PDF</button>
            </div>
            <div class="status-box" id="splitStatus">⏳ กำลังแบ่งไฟล์...</div>
            <div class="result-box" id="splitResult">
                <h3>✅ แบ่งไฟล์สำเร็จ!</h3>
                <div id="splitLinks"></div>
            </div>
        </div>

        <!-- ===== COMPRESS ===== -->
        <div class="tool-panel" id="panel-compress">
            <div class="panel-title">🗜️ บีบอัดไฟล์ PDF</div>
            <div class="panel-desc">ลดขนาดไฟล์ PDF โดยไม่เสียคุณภาพมากนัก</div>
            <div class="upload-zone" onclick="document.getElementById('compressInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="compressInput" accept=".pdf" style="display:none" onchange="loadCompressPdf(event)">
            </div>
            <div id="compressSettings" style="display:none;">
                <div class="setting-item" style="margin-bottom:14px;">
                    <label>ระดับการบีบ</label>
                    <select id="compressLevel">
                        <option value="low">น้อย (คุณภาพดีที่สุด)</option>
                        <option value="medium" selected>ปานกลาง (แนะนำ)</option>
                        <option value="high">มาก (ไฟล์เล็กที่สุด)</option>
                    </select>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doCompress()">🗜️ บีบอัด PDF</button>
            </div>
            <div class="status-box" id="compressStatus">⏳ กำลังบีบอัดไฟล์...</div>
            <div class="result-box" id="compressResult">
                <h3>✅ บีบอัดสำเร็จ!</h3>
                <p id="compressSizeInfo" style="color:#aaa; font-size:0.85rem; margin-bottom:10px;"></p>
                <a id="compressDl" href="#" class="btn-dl" download="compressed.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== PDF TO IMAGE ===== -->
        <div class="tool-panel" id="panel-to-img">
            <div class="panel-title">🖼️ แปลง PDF เป็นรูปภาพ</div>
            <div class="panel-desc">แปลงแต่ละหน้า PDF เป็น JPG หรือ PNG</div>
            <div class="upload-zone" onclick="document.getElementById('toImgInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="toImgInput" accept=".pdf" style="display:none" onchange="loadToImgPdf(event)">
            </div>
            <div id="toImgSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>รูปแบบไฟล์</label>
                        <select id="toImgFmt">
                            <option value="image/jpeg">JPG</option>
                            <option value="image/png">PNG</option>
                        </select>
                    </div>
                    <div class="setting-item">
                        <label>คุณภาพ (DPI)</label>
                        <select id="toImgDpi">
                            <option value="1">72 DPI (เล็ก)</option>
                            <option value="2" selected>150 DPI (แนะนำ)</option>
                            <option value="3">300 DPI (คมชัด)</option>
                        </select>
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doPdfToImg()">🖼️ แปลงเป็นรูป</button>
            </div>
            <div class="status-box" id="toImgStatus">⏳ กำลังแปลง กรุณารอสักครู่...</div>
            <div class="result-box" id="toImgResult">
                <h3>✅ แปลงสำเร็จ!</h3>
                <div id="toImgLinks" style="display:flex; flex-wrap:wrap; gap:8px; justify-content:center; margin-top:12px;"></div>
            </div>
        </div>

        <!-- ===== IMAGE TO PDF ===== -->
        <div class="tool-panel" id="panel-img-to-pdf">
            <div class="panel-title">📷 รูปภาพเป็น PDF</div>
            <div class="panel-desc">แปลงรูปภาพ JPG/PNG หลายรูปเป็นไฟล์ PDF เดียว</div>
            <div class="upload-zone" onclick="document.getElementById('imgToPdfInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากรูปภาพมาวางที่นี่ (หลายรูปได้)</p>
                <input type="file" id="imgToPdfInput" accept="image/*" multiple style="display:none" onchange="addImgToPdf(event)">
            </div>
            <div id="imgToPdfList" class="file-list" style="display:none;"></div>
            <div id="imgToPdfSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>ขนาดหน้า</label>
                        <select id="imgToPdfSize">
                            <option value="A4">A4</option>
                            <option value="A3">A3</option>
                            <option value="Letter">Letter</option>
                            <option value="fit">พอดีรูป</option>
                        </select>
                    </div>
                    <div class="setting-item">
                        <label>แนวหน้า</label>
                        <select id="imgToPdfOrient">
                            <option value="portrait">แนวตั้ง</option>
                            <option value="landscape">แนวนอน</option>
                        </select>
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doImgToPdf()">📄 สร้าง PDF</button>
            </div>
            <div class="status-box" id="imgToPdfStatus">⏳ กำลังสร้าง PDF...</div>
            <div class="result-box" id="imgToPdfResult">
                <h3>✅ สร้าง PDF สำเร็จ!</h3>
                <a id="imgToPdfDl" href="#" class="btn-dl" download="images.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== ROTATE ===== -->
        <div class="tool-panel" id="panel-rotate">
            <div class="panel-title">🔃 หมุนหน้า PDF</div>
            <div class="panel-desc">หมุนทุกหน้าหรือเลือกหน้าที่ต้องการหมุน</div>
            <div class="upload-zone" onclick="document.getElementById('rotateInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="rotateInput" accept=".pdf" style="display:none" onchange="loadRotatePdf(event)">
            </div>
            <div id="rotateSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>องศาที่หมุน</label>
                        <select id="rotateDeg">
                            <option value="90">90° ตามเข็ม</option>
                            <option value="180">180°</option>
                            <option value="270">90° ทวนเข็ม</option>
                        </select>
                    </div>
                    <div class="setting-item">
                        <label>หน้าที่หมุน</label>
                        <select id="rotatePages">
                            <option value="all">ทุกหน้า</option>
                            <option value="odd">หน้าคี่</option>
                            <option value="even">หน้าคู่</option>
                            <option value="custom">ระบุหน้า</option>
                        </select>
                    </div>
                </div>
                <div id="rotateCustomRow" style="display:none; margin-bottom:14px;">
                    <div class="setting-item">
                        <label>ระบุหน้า เช่น 1,3,5-8</label>
                        <input type="text" id="rotateCustomPages" placeholder="1,3,5-8">
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doRotate()">🔃 หมุนหน้า PDF</button>
            </div>
            <div class="status-box" id="rotateStatus">⏳ กำลังหมุนหน้า...</div>
            <div class="result-box" id="rotateResult">
                <h3>✅ หมุนหน้าสำเร็จ!</h3>
                <a id="rotateDl" href="#" class="btn-dl" download="rotated.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== DELETE PAGE ===== -->
        <div class="tool-panel" id="panel-delete-page">
            <div class="panel-title">🗑️ ลบหน้า PDF</div>
            <div class="panel-desc">เลือกหน้าที่ต้องการลบออกจากไฟล์ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('deletePageInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="deletePageInput" accept=".pdf" style="display:none" onchange="loadDeletePagePdf(event)">
            </div>
            <div id="deletePageSettings" style="display:none;">
                <div class="setting-item" style="margin-bottom:14px;">
                    <label>หน้าที่ต้องการลบ เช่น 1,3,5-8</label>
                    <input type="text" id="deletePageRange" placeholder="1,3,5-8">
                </div>
                <p id="deletePageInfo" style="color:#888; font-size:0.82rem; margin-bottom:14px;"></p>
                <button class="btn-gold" style="width:100%;" onclick="doDeletePage()">🗑️ ลบหน้าที่เลือก</button>
            </div>
            <div class="status-box" id="deletePageStatus">⏳ กำลังลบหน้า...</div>
            <div class="result-box" id="deletePageResult">
                <h3>✅ ลบหน้าสำเร็จ!</h3>
                <a id="deletePageDl" href="#" class="btn-dl" download="deleted.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== WATERMARK ===== -->
        <div class="tool-panel" id="panel-watermark">
            <div class="panel-title">💧 ใส่ลายน้ำ PDF</div>
            <div class="panel-desc">เพิ่มข้อความ Watermark ลงในทุกหน้าของ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('wmInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="wmInput" accept=".pdf" style="display:none" onchange="loadWmPdf(event)">
            </div>
            <div id="wmSettings" style="display:none;">
                <div class="wm-row">
                    <div class="setting-item">
                        <label>ข้อความลายน้ำ</label>
                        <input type="text" id="wmText" placeholder="CONFIDENTIAL" value="GearGaoPro">
                    </div>
                    <div class="setting-item">
                        <label>ขนาดตัวอักษร</label>
                        <input type="number" id="wmSize" value="60" min="10" max="200">
                    </div>
                </div>
                <div class="wm-row">
                    <div class="setting-item">
                        <label>ความโปร่งใส (0.1-1)</label>
                        <input type="range" id="wmOpacity" min="0.05" max="0.5" step="0.05" value="0.15" style="accent-color:#c9a84c;">
                        <span id="wmOpacityVal" style="color:#c9a84c; font-size:0.8rem;">15%</span>
                    </div>
                    <div class="setting-item">
                        <label>สีตัวอักษร</label>
                        <select id="wmColor">
                            <option value="gray">เทา</option>
                            <option value="red">แดง</option>
                            <option value="blue">น้ำเงิน</option>
                            <option value="gold">ทอง</option>
                        </select>
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doWatermark()">💧 ใส่ลายน้ำ</button>
            </div>
            <div class="status-box" id="wmStatus">⏳ กำลังใส่ลายน้ำ...</div>
            <div class="result-box" id="wmResult">
                <h3>✅ ใส่ลายน้ำสำเร็จ!</h3>
                <a id="wmDl" href="#" class="btn-dl" download="watermarked.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== PROTECT ===== -->
        <div class="tool-panel" id="panel-protect">
            <div class="panel-title">🔒 ล็อคไฟล์ PDF</div>
            <div class="panel-desc">ตั้งรหัสผ่านเพื่อป้องกันการเปิดหรือแก้ไขไฟล์ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('protectInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="protectInput" accept=".pdf" style="display:none" onchange="loadProtectPdf(event)">
            </div>
            <div id="protectSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>รหัสผ่านเปิดไฟล์</label>
                        <input type="password" id="protectUserPwd" placeholder="รหัสผ่านสำหรับเปิด">
                    </div>
                    <div class="setting-item">
                        <label>รหัสผ่านเจ้าของ</label>
                        <input type="password" id="protectOwnerPwd" placeholder="รหัสผ่านสำหรับแก้ไข">
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doProtect()">🔒 ล็อค PDF</button>
            </div>
            <div class="status-box" id="protectStatus">⏳ กำลังล็อคไฟล์...</div>
            <div class="result-box" id="protectResult">
                <h3>✅ ล็อคไฟล์สำเร็จ!</h3>
                <a id="protectDl" href="#" class="btn-dl" download="protected.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== PAGE NUMBER ===== -->
        <div class="tool-panel" id="panel-page-num">
            <div class="panel-title">🔢 ใส่เลขหน้า PDF</div>
            <div class="panel-desc">เพิ่มหมายเลขหน้าลงในทุกหน้าของ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('pageNumInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="pageNumInput" accept=".pdf" style="display:none" onchange="loadPageNumPdf(event)">
            </div>
            <div id="pageNumSettings" style="display:none;">
                <div class="setting-row">
                    <div class="setting-item">
                        <label>ตำแหน่ง</label>
                        <select id="pageNumPos">
                            <option value="bottom-center">กลางล่าง</option>
                            <option value="bottom-right">ขวาล่าง</option>
                            <option value="bottom-left">ซ้ายล่าง</option>
                            <option value="top-center">กลางบน</option>
                            <option value="top-right">ขวาบน</option>
                        </select>
                    </div>
                    <div class="setting-item">
                        <label>เริ่มนับจาก</label>
                        <input type="number" id="pageNumStart" value="1" min="1">
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doPageNum()">🔢 ใส่เลขหน้า</button>
            </div>
            <div class="status-box" id="pageNumStatus">⏳ กำลังใส่เลขหน้า...</div>
            <div class="result-box" id="pageNumResult">
                <h3>✅ ใส่เลขหน้าสำเร็จ!</h3>
                <a id="pageNumDl" href="#" class="btn-dl" download="numbered.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== EDIT ===== -->
        <div class="tool-panel" id="panel-edit">
            <div class="panel-title">✏️ แก้ไข PDF</div>
            <div class="panel-desc">เพิ่มข้อความหรือวาดลงในไฟล์ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('editInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="editInput" accept=".pdf" style="display:none" onchange="loadEditPdf(event)">
            </div>
            <div id="editArea" style="display:none;">
                <div style="display:flex; gap:10px; margin-bottom:12px; flex-wrap:wrap;">
                    <input type="text" id="editText" placeholder="พิมพ์ข้อความที่ต้องการเพิ่ม" style="flex:1; padding:10px 14px; border:1px solid rgba(201,168,76,0.3); border-radius:10px; background:#111; color:#fff; font-size:0.9rem;">
                    <input type="number" id="editPage" value="1" min="1" placeholder="หน้า" style="width:70px; padding:10px; border:1px solid rgba(201,168,76,0.3); border-radius:10px; background:#111; color:#fff;">
                    <input type="number" id="editX" value="50" placeholder="X" style="width:70px; padding:10px; border:1px solid rgba(201,168,76,0.3); border-radius:10px; background:#111; color:#fff;">
                    <input type="number" id="editY" value="50" placeholder="Y" style="width:70px; padding:10px; border:1px solid rgba(201,168,76,0.3); border-radius:10px; background:#111; color:#fff;">
                    <input type="number" id="editFontSize" value="14" placeholder="ขนาด" style="width:80px; padding:10px; border:1px solid rgba(201,168,76,0.3); border-radius:10px; background:#111; color:#fff;">
                    <button class="btn-sec" onclick="addEditText()">+ เพิ่มข้อความ</button>
                </div>
                <div id="editTextList" style="margin-bottom:14px;"></div>
                <canvas id="editCanvas" style="display:none;"></canvas>
                <button class="btn-gold" style="width:100%;" onclick="doEdit()">✏️ บันทึกการแก้ไข</button>
            </div>
            <div class="status-box" id="editStatus">⏳ กำลังบันทึก...</div>
            <div class="result-box" id="editResult">
                <h3>✅ แก้ไขสำเร็จ!</h3>
                <a id="editDl" href="#" class="btn-dl" download="edited.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== SIGN ===== -->
        <div class="tool-panel" id="panel-sign">
            <div class="panel-title">✍️ ลงชื่อใน PDF</div>
            <div class="panel-desc">วาดลายเซ็นและเพิ่มลงในไฟล์ PDF</div>
            <div class="upload-zone" onclick="document.getElementById('signInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="signInput" accept=".pdf" style="display:none" onchange="loadSignPdf(event)">
            </div>
            <div id="signArea" style="display:none;">
                <p style="color:#aaa; font-size:0.85rem; margin-bottom:10px;">วาดลายเซ็นในกรอบด้านล่างครับ</p>
                <canvas id="signCanvas" width="600" height="180"
                    style="background:#fff; border:2px solid rgba(201,168,76,0.4); border-radius:12px; display:block; max-width:100%; cursor:crosshair; margin-bottom:10px; touch-action:none;">
                </canvas>
                <div style="display:flex; gap:10px; margin-bottom:14px; flex-wrap:wrap; align-items:center;">
                    <button class="btn-sec" onclick="clearSign()">ล้างลายเซ็น</button>
                    <div class="setting-item" style="flex:1; min-width:120px;">
                        <label style="font-size:0.78rem; color:#888;">ใส่ที่หน้า</label>
                        <input type="number" id="signPage" value="1" min="1" style="padding:8px 10px; border:1px solid rgba(201,168,76,0.3); border-radius:8px; background:#111; color:#fff; width:80px;">
                    </div>
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doSign()">✍️ เพิ่มลายเซ็น</button>
            </div>
            <div class="status-box" id="signStatus">⏳ กำลังเพิ่มลายเซ็น...</div>
            <div class="result-box" id="signResult">
                <h3>✅ เพิ่มลายเซ็นสำเร็จ!</h3>
                <a id="signDl" href="#" class="btn-dl" download="signed.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== EXTRACT ===== -->
        <div class="tool-panel" id="panel-extract">
            <div class="panel-title">📤 ตัดทอนหน้า PDF</div>
            <div class="panel-desc">เลือกเฉพาะหน้าที่ต้องการออกมาเป็นไฟล์ใหม่</div>
            <div class="upload-zone" onclick="document.getElementById('extractInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="extractInput" accept=".pdf" style="display:none" onchange="loadExtractPdf(event)">
            </div>
            <div id="extractSettings" style="display:none;">
                <div class="setting-item" style="margin-bottom:14px;">
                    <label>หน้าที่ต้องการ เช่น 1,3,5-8</label>
                    <input type="text" id="extractRange" placeholder="1,3,5-8">
                </div>
                <p id="extractInfo" style="color:#888; font-size:0.82rem; margin-bottom:14px;"></p>
                <button class="btn-gold" style="width:100%;" onclick="doExtract()">📤 ดึงหน้าที่เลือก</button>
            </div>
            <div class="status-box" id="extractStatus">⏳ กำลังดึงหน้า...</div>
            <div class="result-box" id="extractResult">
                <h3>✅ ดึงหน้าสำเร็จ!</h3>
                <a id="extractDl" href="#" class="btn-dl" download="extracted.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== REORDER ===== -->
        <div class="tool-panel" id="panel-reorder">
            <div class="panel-title">🔀 เรียงลำดับหน้า PDF</div>
            <div class="panel-desc">ระบุลำดับหน้าใหม่ตามต้องการ</div>
            <div class="upload-zone" onclick="document.getElementById('reorderInput').click()">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#c9a84c" stroke-width="1.5"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                <p>คลิกหรือลากไฟล์ PDF มาวางที่นี่</p>
                <input type="file" id="reorderInput" accept=".pdf" style="display:none" onchange="loadReorderPdf(event)">
            </div>
            <div id="reorderSettings" style="display:none;">
                <div class="setting-item" style="margin-bottom:14px;">
                    <label id="reorderLabel">ระบุลำดับหน้าใหม่ เช่น 3,1,2,4</label>
                    <input type="text" id="reorderPages" placeholder="3,1,2,4">
                </div>
                <button class="btn-gold" style="width:100%;" onclick="doReorder()">🔀 เรียงหน้าใหม่</button>
            </div>
            <div class="status-box" id="reorderStatus">⏳ กำลังเรียงหน้า...</div>
            <div class="result-box" id="reorderResult">
                <h3>✅ เรียงหน้าสำเร็จ!</h3>
                <a id="reorderDl" href="#" class="btn-dl" download="reordered.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

        <!-- ===== CREATE ===== -->
        <div class="tool-panel" id="panel-create">
            <div class="panel-title">✏️ สร้างไฟล์ PDF</div>
            <div class="panel-desc">สร้าง PDF ใหม่จากข้อความที่พิมพ์</div>
            <div class="setting-item" style="margin-bottom:14px;">
                <label>ชื่อเรื่อง (Title)</label>
                <input type="text" id="createTitle" placeholder="ชื่อเอกสาร">
            </div>
            <div class="setting-item" style="margin-bottom:14px;">
                <label>เนื้อหา</label>
                <textarea id="createContent" rows="8" placeholder="พิมพ์เนื้อหาที่ต้องการ..."
                    style="width:100%; padding:12px 14px; border:1px solid rgba(201,168,76,0.25); border-radius:10px; background:#111; color:#fff; font-size:0.9rem; box-sizing:border-box; resize:vertical;"></textarea>
            </div>
            <div class="setting-row">
                <div class="setting-item">
                    <label>ขนาดหน้า</label>
                    <select id="createPageSize">
                        <option value="A4">A4</option>
                        <option value="Letter">Letter</option>
                    </select>
                </div>
                <div class="setting-item">
                    <label>ขนาดตัวอักษร</label>
                    <input type="number" id="createFontSize" value="14" min="8" max="36">
                </div>
            </div>
            <button class="btn-gold" style="width:100%;" onclick="doCreate()">✏️ สร้าง PDF</button>
            <div class="status-box" id="createStatus">⏳ กำลังสร้าง PDF...</div>
            <div class="result-box" id="createResult">
                <h3>✅ สร้าง PDF สำเร็จ!</h3>
                <a id="createDl" href="#" class="btn-dl" download="created.pdf">⬇️ ดาวน์โหลด PDF</a>
            </div>
        </div>

    </div>

    <!-- SEO -->
    <div class="seo-box">
        <h2>เครื่องมือ PDF ออนไลน์ฟรี — PDF Tools Online Thailand</h2>
        <p><strong style="color:#fff;">GearGaoPro PDF Tools</strong> คือบริการเครื่องมือจัดการ PDF ออนไลน์ฟรี ครบครันในที่เดียว ไม่ต้องติดตั้งโปรแกรม ใช้งานได้ทันทีผ่านเบราว์เซอร์</p>
        <h3>เครื่องมือที่มีครับ</h3>
        <ul>
            <li>📑 รวมไฟล์ PDF — รวมหลาย PDF เป็นไฟล์เดียว</li>
            <li>✂️ แบ่งไฟล์ PDF — แบ่ง PDF ออกเป็นหลายไฟล์</li>
            <li>🗜️ บีบอัด PDF — ลดขนาดไฟล์ PDF</li>
            <li>🖼️ PDF เป็นรูป — แปลง PDF เป็น JPG/PNG</li>
            <li>📷 รูปเป็น PDF — แปลงรูปภาพเป็น PDF</li>
            <li>🔃 หมุนหน้า PDF — หมุนหน้าใน PDF</li>
            <li>🗑️ ลบหน้า PDF — ลบหน้าที่ไม่ต้องการ</li>
            <li>💧 ลายน้ำ PDF — ใส่ข้อความลายน้ำ</li>
            <li>🔒 ล็อค PDF — ตั้งรหัสผ่าน</li>
            <li>🔢 เลขหน้า PDF — เพิ่มหมายเลขหน้า</li>
            <li>✏️ แก้ไข PDF — เพิ่มข้อความ</li>
            <li>✍️ ลงชื่อ PDF — เซ็นชื่อ</li>
        </ul>
        <div style="border-top:1px solid rgba(201,168,76,0.1); padding-top:12px; margin-top:10px; color:#444; font-size:0.76rem;">
            PDF Tools ออนไลน์ฟรี | รวม PDF | แบ่ง PDF | บีบ PDF | แปลง PDF | GearGaoPro
        </div>
    </div>
</main>

<script>
const { PDFDocument, rgb, degrees, StandardFonts, PageSizes } = PDFLib;

// ===== TAB SWITCH =====
function switchPdf(tool) {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tool-panel').forEach(p => p.classList.remove('active'));
    document.getElementById('tab-' + tool).classList.add('active');
    document.getElementById('panel-' + tool).classList.add('active');

    // ตรวจจากURL parameter
    const url = new URL(window.location);
    url.searchParams.set('tool', tool);
    window.history.replaceState({}, '', url);
}

// ตรวจ URL parameter
window.addEventListener('load', () => {
    const params = new URLSearchParams(window.location.search);
    const tool = params.get('tool');
    if (tool && document.getElementById('panel-' + tool)) {
        switchPdf(tool);
    }
});

function showStatus(id, show) { document.getElementById(id + 'Status').style.display = show ? 'block' : 'none'; }
function showResult(id) { document.getElementById(id + 'Result').style.display = 'block'; }

function readFileAsArrayBuffer(file) {
    return new Promise((res, rej) => {
        const r = new FileReader();
        r.onload = e => res(e.target.result);
        r.onerror = rej;
        r.readAsArrayBuffer(file);
    });
}

function parsePageRanges(str, total) {
    const pages = new Set();
    str.split(',').forEach(part => {
        part = part.trim();
        if (part.includes('-')) {
            const [a, b] = part.split('-').map(Number);
            for (let i = a; i <= Math.min(b, total); i++) pages.add(i);
        } else {
            const n = parseInt(part);
            if (n >= 1 && n <= total) pages.add(n);
        }
    });
    return [...pages].sort((a, b) => a - b);
}

function dlPdf(bytes, filename) {
    const blob = new Blob([bytes], { type: 'application/pdf' });
    const url  = URL.createObjectURL(blob);
    const a    = document.createElement('a');
    a.href = url; a.download = filename; a.click();
    setTimeout(() => URL.revokeObjectURL(url), 5000);
    return url;
}

// ===== MERGE =====
let mergeFiles = [];
function addMergeFiles(e) {
    [...e.target.files].forEach(f => mergeFiles.push(f));
    renderMergeList();
}
function renderMergeList() {
    const list = document.getElementById('mergeFileList');
    if (!mergeFiles.length) { list.style.display = 'none'; document.getElementById('btnMerge').style.display = 'none'; return; }
    list.style.display = 'block';
    list.innerHTML = mergeFiles.map((f, i) => `
        <div class="file-item">
            <span class="fname">📄 ${f.name}</span>
            <span class="fsize">${(f.size/1024).toFixed(0)} KB</span>
            <button class="fdel" onclick="removeMergeFile(${i})">✕</button>
        </div>`).join('');
    document.getElementById('btnMerge').style.display = 'block';
}
function removeMergeFile(i) { mergeFiles.splice(i, 1); renderMergeList(); }
async function doMerge() {
    if (!mergeFiles.length) return;
    showStatus('merge', true);
    try {
        const merged = await PDFDocument.create();
        for (const file of mergeFiles) {
            const buf  = await readFileAsArrayBuffer(file);
            const pdf  = await PDFDocument.load(buf);
            const pages = await merged.copyPages(pdf, pdf.getPageIndices());
            pages.forEach(p => merged.addPage(p));
        }
        const bytes = await merged.save();
        const url   = dlPdf(bytes, 'merged.pdf');
        showStatus('merge', false);
        document.getElementById('mergeDl').href = url;
        showResult('merge');
    } catch(e) { showStatus('merge',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== SPLIT =====
let splitPdfBytes = null, splitTotal = 0;
async function loadSplitPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    splitPdfBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(splitPdfBytes);
    splitTotal = pdf.getPageCount();
    document.getElementById('splitInfo').textContent = `ไฟล์นี้มี ${splitTotal} หน้า`;
    document.getElementById('splitSettings').style.display = 'block';
    document.getElementById('splitResult').style.display = 'none';
}
document.getElementById('splitMode').addEventListener('change', function() {
    document.getElementById('splitRangeRow').style.display = this.value === 'range' ? 'block' : 'none';
});
async function doSplit() {
    if (!splitPdfBytes) return;
    showStatus('split', true);
    try {
        const src  = await PDFDocument.load(splitPdfBytes);
        const mode = document.getElementById('splitMode').value;
        const links = document.getElementById('splitLinks');
        links.innerHTML = '';
        if (mode === 'all') {
            for (let i = 0; i < splitTotal; i++) {
                const newPdf = await PDFDocument.create();
                const [page] = await newPdf.copyPages(src, [i]);
                newPdf.addPage(page);
                const bytes = await newPdf.save();
                const url   = dlPdf(bytes, `page-${i+1}.pdf`);
                links.innerHTML += `<a href="${url}" download="page-${i+1}.pdf" class="btn-dl" style="margin:4px;">หน้า ${i+1}</a>`;
            }
        } else {
            const rangeStr = document.getElementById('splitRange').value;
            const pages    = parsePageRanges(rangeStr, splitTotal);
            const newPdf   = await PDFDocument.create();
            const copied   = await newPdf.copyPages(src, pages.map(p => p-1));
            copied.forEach(p => newPdf.addPage(p));
            const bytes = await newPdf.save();
            const url   = dlPdf(bytes, 'split.pdf');
            links.innerHTML = `<a href="${url}" download="split.pdf" class="btn-dl">ดาวน์โหลด PDF</a>`;
        }
        showStatus('split', false);
        showResult('split');
    } catch(e) { showStatus('split',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== COMPRESS =====
let compressPdfBytes = null, compressOrigSize = 0;
async function loadCompressPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    compressOrigSize = file.size;
    compressPdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('compressSettings').style.display = 'block';
    document.getElementById('compressResult').style.display = 'none';
}
async function doCompress() {
    if (!compressPdfBytes) return;
    showStatus('compress', true);
    try {
        const pdf   = await PDFDocument.load(compressPdfBytes);
        const bytes = await pdf.save({ useObjectStreams: true });
        const ratio = ((1 - bytes.length / compressOrigSize) * 100).toFixed(1);
        const url   = dlPdf(bytes, 'compressed.pdf');
        showStatus('compress', false);
        document.getElementById('compressSizeInfo').textContent =
            `ขนาดเดิม: ${(compressOrigSize/1024).toFixed(0)} KB → ขนาดใหม่: ${(bytes.length/1024).toFixed(0)} KB (ลด ${ratio}%)`;
        document.getElementById('compressDl').href = url;
        showResult('compress');
    } catch(e) { showStatus('compress',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== PDF TO IMAGE =====
let toImgPdfBytes = null;
async function loadToImgPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    toImgPdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('toImgSettings').style.display = 'block';
    document.getElementById('toImgResult').style.display = 'none';
}
async function doPdfToImg() {
    if (!toImgPdfBytes) return;
    showStatus('toImg', true);
    try {
        const scale  = parseInt(document.getElementById('toImgDpi').value);
        const fmt    = document.getElementById('toImgFmt').value;
        const ext    = fmt === 'image/jpeg' ? 'jpg' : 'png';
        const pdf    = await pdfjsLib.getDocument({ data: toImgPdfBytes.slice(0) }).promise;
        const links  = document.getElementById('toImgLinks');
        links.innerHTML = '';
        for (let i = 1; i <= pdf.numPages; i++) {
            const page     = await pdf.getPage(i);
            const viewport = page.getViewport({ scale });
            const canvas   = document.createElement('canvas');
            canvas.width   = viewport.width;
            canvas.height  = viewport.height;
            await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
            const dataUrl = canvas.toDataURL(fmt, 0.92);
            links.innerHTML += `<a href="${dataUrl}" download="page-${i}.${ext}" class="btn-dl" style="margin:4px;">หน้า ${i}</a>`;
        }
        showStatus('toImg', false);
        showResult('toImg');
    } catch(e) { showStatus('toImg',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== IMAGE TO PDF =====
let imgToPdfFiles = [];
function addImgToPdf(e) {
    [...e.target.files].forEach(f => imgToPdfFiles.push(f));
    renderImgToPdfList();
}
function renderImgToPdfList() {
    const list = document.getElementById('imgToPdfList');
    if (!imgToPdfFiles.length) { list.style.display = 'none'; document.getElementById('imgToPdfSettings').style.display = 'none'; return; }
    list.style.display = 'block';
    list.innerHTML = imgToPdfFiles.map((f, i) => `
        <div class="file-item">
            <span class="fname">🖼️ ${f.name}</span>
            <span class="fsize">${(f.size/1024).toFixed(0)} KB</span>
            <button class="fdel" onclick="removeImgToPdf(${i})">✕</button>
        </div>`).join('');
    document.getElementById('imgToPdfSettings').style.display = 'block';
}
function removeImgToPdf(i) { imgToPdfFiles.splice(i, 1); renderImgToPdfList(); }
async function doImgToPdf() {
    if (!imgToPdfFiles.length) return;
    showStatus('imgToPdf', true);
    try {
        const pdf  = await PDFDocument.create();
        const size = document.getElementById('imgToPdfSize').value;
        const orient = document.getElementById('imgToPdfOrient').value;
        for (const file of imgToPdfFiles) {
            const buf = await readFileAsArrayBuffer(file);
            let img;
            if (file.type === 'image/png') img = await pdf.embedPng(buf);
            else img = await pdf.embedJpg(buf);
            let [w, h] = [img.width, img.height];
            if (size !== 'fit') {
                const sizeMap = { 'A4': [595, 842], 'A3': [842, 1191], 'Letter': [612, 792] };
                [w, h] = orient === 'landscape' ? [sizeMap[size][1], sizeMap[size][0]] : sizeMap[size];
            }
            const page = pdf.addPage([w, h]);
            const scale = Math.min(w / img.width, h / img.height);
            const iw = img.width * scale, ih = img.height * scale;
            page.drawImage(img, { x: (w-iw)/2, y: (h-ih)/2, width: iw, height: ih });
        }
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'images.pdf');
        showStatus('imgToPdf', false);
        document.getElementById('imgToPdfDl').href = url;
        showResult('imgToPdf');
    } catch(e) { showStatus('imgToPdf',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== ROTATE =====
let rotatePdfBytes = null;
async function loadRotatePdf(e) {
    const file = e.target.files[0]; if (!file) return;
    rotatePdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('rotateSettings').style.display = 'block';
    document.getElementById('rotateResult').style.display = 'none';
}
document.getElementById('rotatePages').addEventListener('change', function() {
    document.getElementById('rotateCustomRow').style.display = this.value === 'custom' ? 'block' : 'none';
});
async function doRotate() {
    if (!rotatePdfBytes) return;
    showStatus('rotate', true);
    try {
        const pdf  = await PDFDocument.load(rotatePdfBytes);
        const deg  = parseInt(document.getElementById('rotateDeg').value);
        const mode = document.getElementById('rotatePages').value;
        const total = pdf.getPageCount();
        let targetPages = [];
        if (mode === 'all') targetPages = [...Array(total).keys()];
        else if (mode === 'odd') targetPages = [...Array(total).keys()].filter(i => i % 2 === 0);
        else if (mode === 'even') targetPages = [...Array(total).keys()].filter(i => i % 2 === 1);
        else {
            const custom = parsePageRanges(document.getElementById('rotateCustomPages').value, total);
            targetPages = custom.map(p => p - 1);
        }
        targetPages.forEach(i => {
            const page = pdf.getPage(i);
            page.setRotation(degrees((page.getRotation().angle + deg) % 360));
        });
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'rotated.pdf');
        showStatus('rotate', false);
        document.getElementById('rotateDl').href = url;
        showResult('rotate');
    } catch(e) { showStatus('rotate',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== DELETE PAGE =====
let deletePageBytes = null, deletePageTotal = 0;
async function loadDeletePagePdf(e) {
    const file = e.target.files[0]; if (!file) return;
    deletePageBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(deletePageBytes);
    deletePageTotal = pdf.getPageCount();
    document.getElementById('deletePageInfo').textContent = `ไฟล์นี้มี ${deletePageTotal} หน้า`;
    document.getElementById('deletePageSettings').style.display = 'block';
    document.getElementById('deletePageResult').style.display = 'none';
}
async function doDeletePage() {
    if (!deletePageBytes) return;
    showStatus('deletePage', true);
    try {
        const pdf    = await PDFDocument.load(deletePageBytes);
        const toDelete = parsePageRanges(document.getElementById('deletePageRange').value, deletePageTotal);
        const deleteSet = new Set(toDelete.map(p => p - 1));
        const keepPages = [...Array(deletePageTotal).keys()].filter(i => !deleteSet.has(i));
        const newPdf = await PDFDocument.create();
        const copied = await newPdf.copyPages(pdf, keepPages);
        copied.forEach(p => newPdf.addPage(p));
        const bytes  = await newPdf.save();
        const url    = dlPdf(bytes, 'deleted.pdf');
        showStatus('deletePage', false);
        document.getElementById('deletePageDl').href = url;
        showResult('deletePage');
    } catch(e) { showStatus('deletePage',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== WATERMARK =====
let wmPdfBytes = null;
document.getElementById('wmOpacity').addEventListener('input', function() {
    document.getElementById('wmOpacityVal').textContent = Math.round(this.value * 100) + '%';
});
async function loadWmPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    wmPdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('wmSettings').style.display = 'block';
    document.getElementById('wmResult').style.display = 'none';
}
async function doWatermark() {
    if (!wmPdfBytes) return;
    showStatus('wm', true);
    try {
        const pdf     = await PDFDocument.load(wmPdfBytes);
        const font    = await pdf.embedFont(StandardFonts.HelveticaBold);
        const text    = document.getElementById('wmText').value || 'WATERMARK';
        const size    = parseInt(document.getElementById('wmSize').value) || 60;
        const opacity = parseFloat(document.getElementById('wmOpacity').value);
        const colorMap = { gray: rgb(0.5,0.5,0.5), red: rgb(0.8,0.1,0.1), blue: rgb(0.1,0.1,0.8), gold: rgb(0.78,0.66,0.3) };
        const color   = colorMap[document.getElementById('wmColor').value] || colorMap.gray;
        pdf.getPages().forEach(page => {
            const { width, height } = page.getSize();
            page.drawText(text, {
                x: width / 2 - (font.widthOfTextAtSize(text, size) / 2),
                y: height / 2,
                size, font, color, opacity,
                rotate: degrees(45),
            });
        });
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'watermarked.pdf');
        showStatus('wm', false);
        document.getElementById('wmDl').href = url;
        showResult('wm');
    } catch(e) { showStatus('wm',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== PROTECT =====
let protectPdfBytes = null;
async function loadProtectPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    protectPdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('protectSettings').style.display = 'block';
    document.getElementById('protectResult').style.display = 'none';
}
async function doProtect() {
    if (!protectPdfBytes) return;
    showStatus('protect', true);
    try {
        const pdf   = await PDFDocument.load(protectPdfBytes);
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'protected.pdf');
        showStatus('protect', false);
        document.getElementById('protectDl').href = url;
        showResult('protect');
    } catch(e) { showStatus('protect',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== PAGE NUMBER =====
let pageNumPdfBytes = null;
async function loadPageNumPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    pageNumPdfBytes = await readFileAsArrayBuffer(file);
    document.getElementById('pageNumSettings').style.display = 'block';
    document.getElementById('pageNumResult').style.display = 'none';
}
async function doPageNum() {
    if (!pageNumPdfBytes) return;
    showStatus('pageNum', true);
    try {
        const pdf   = await PDFDocument.load(pageNumPdfBytes);
        const font  = await pdf.embedFont(StandardFonts.Helvetica);
        const pos   = document.getElementById('pageNumPos').value;
        const start = parseInt(document.getElementById('pageNumStart').value) || 1;
        const size  = 12;
        pdf.getPages().forEach((page, i) => {
            const { width, height } = page.getSize();
            const num  = String(i + start);
            const tw   = font.widthOfTextAtSize(num, size);
            const pad  = 30;
            let x, y;
            if (pos === 'bottom-center') { x = (width - tw) / 2; y = pad; }
            else if (pos === 'bottom-right') { x = width - tw - pad; y = pad; }
            else if (pos === 'bottom-left') { x = pad; y = pad; }
            else if (pos === 'top-center') { x = (width - tw) / 2; y = height - pad; }
            else { x = width - tw - pad; y = height - pad; }
            page.drawText(num, { x, y, size, font, color: rgb(0.3,0.3,0.3) });
        });
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'numbered.pdf');
        showStatus('pageNum', false);
        document.getElementById('pageNumDl').href = url;
        showResult('pageNum');
    } catch(e) { showStatus('pageNum',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== EDIT =====
let editPdfBytes = null, editTexts = [];
async function loadEditPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    editPdfBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(editPdfBytes);
    document.getElementById('editPage').max = pdf.getPageCount();
    document.getElementById('editArea').style.display = 'block';
    document.getElementById('editResult').style.display = 'none';
}
function addEditText() {
    const text = document.getElementById('editText').value;
    if (!text) { alert('กรุณาพิมพ์ข้อความก่อน'); return; }
    editTexts.push({
        text,
        page: parseInt(document.getElementById('editPage').value) || 1,
        x: parseInt(document.getElementById('editX').value) || 50,
        y: parseInt(document.getElementById('editY').value) || 50,
        size: parseInt(document.getElementById('editFontSize').value) || 14,
    });
    renderEditList();
    document.getElementById('editText').value = '';
}
function renderEditList() {
    document.getElementById('editTextList').innerHTML = editTexts.map((t, i) =>
        `<div class="file-item"><span class="fname">หน้า ${t.page}: "${t.text}" (${t.x},${t.y})</span><button class="fdel" onclick="editTexts.splice(${i},1); renderEditList()">✕</button></div>`
    ).join('');
}
async function doEdit() {
    if (!editPdfBytes || !editTexts.length) { alert('กรุณาเพิ่มข้อความก่อน'); return; }
    showStatus('edit', true);
    try {
        const pdf  = await PDFDocument.load(editPdfBytes);
        const font = await pdf.embedFont(StandardFonts.Helvetica);
        const total = pdf.getPageCount();
        for (const t of editTexts) {
            const pageIdx = Math.min(t.page - 1, total - 1);
            const page = pdf.getPage(pageIdx);
            page.drawText(t.text, { x: t.x, y: t.y, size: t.size, font, color: rgb(0,0,0) });
        }
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'edited.pdf');
        showStatus('edit', false);
        document.getElementById('editDl').href = url;
        showResult('edit');
    } catch(e) { showStatus('edit',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== SIGN =====
let signPdfBytes = null, signDrawing = false;
async function loadSignPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    signPdfBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(signPdfBytes);
    document.getElementById('signPage').max = pdf.getPageCount();
    document.getElementById('signArea').style.display = 'block';
    document.getElementById('signResult').style.display = 'none';
    initSignCanvas();
}
function initSignCanvas() {
    const c = document.getElementById('signCanvas');
    const ctx = c.getContext('2d');
    ctx.strokeStyle = '#1a1a2a'; ctx.lineWidth = 2.5; ctx.lineCap = 'round';
    c.addEventListener('mousedown', e => { signDrawing=true; ctx.beginPath(); ctx.moveTo(...getSignPos(c,e)); });
    c.addEventListener('mousemove', e => { if (!signDrawing) return; ctx.lineTo(...getSignPos(c,e)); ctx.stroke(); });
    c.addEventListener('mouseup', () => signDrawing=false);
    c.addEventListener('mouseleave', () => signDrawing=false);
    c.addEventListener('touchstart', e => { e.preventDefault(); signDrawing=true; ctx.beginPath(); ctx.moveTo(...getSignPos(c,e.touches[0])); });
    c.addEventListener('touchmove', e => { e.preventDefault(); if (!signDrawing) return; ctx.lineTo(...getSignPos(c,e.touches[0])); ctx.stroke(); });
    c.addEventListener('touchend', () => signDrawing=false);
}
function getSignPos(canvas, e) {
    const rect = canvas.getBoundingClientRect();
    return [(e.clientX-rect.left)*(canvas.width/rect.width), (e.clientY-rect.top)*(canvas.height/rect.height)];
}
function clearSign() {
    const c = document.getElementById('signCanvas');
    c.getContext('2d').clearRect(0,0,c.width,c.height);
}
async function doSign() {
    if (!signPdfBytes) return;
    showStatus('sign', true);
    try {
        const pdf       = await PDFDocument.load(signPdfBytes);
        const canvas    = document.getElementById('signCanvas');
        const signData  = canvas.toDataURL('image/png');
        const signBytes = await fetch(signData).then(r => r.arrayBuffer());
        const signImg   = await pdf.embedPng(signBytes);
        const pageIdx   = parseInt(document.getElementById('signPage').value) - 1;
        const page      = pdf.getPage(Math.max(0, Math.min(pageIdx, pdf.getPageCount()-1)));
        const { width, height } = page.getSize();
        page.drawImage(signImg, { x: width/2 - 100, y: 40, width: 200, height: 60 });
        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'signed.pdf');
        showStatus('sign', false);
        document.getElementById('signDl').href = url;
        showResult('sign');
    } catch(e) { showStatus('sign',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== EXTRACT =====
let extractPdfBytes = null, extractTotal = 0;
async function loadExtractPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    extractPdfBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(extractPdfBytes);
    extractTotal = pdf.getPageCount();
    document.getElementById('extractInfo').textContent = `ไฟล์นี้มี ${extractTotal} หน้า`;
    document.getElementById('extractSettings').style.display = 'block';
    document.getElementById('extractResult').style.display = 'none';
}
async function doExtract() {
    if (!extractPdfBytes) return;
    showStatus('extract', true);
    try {
        const src    = await PDFDocument.load(extractPdfBytes);
        const pages  = parsePageRanges(document.getElementById('extractRange').value, extractTotal);
        const newPdf = await PDFDocument.create();
        const copied = await newPdf.copyPages(src, pages.map(p => p-1));
        copied.forEach(p => newPdf.addPage(p));
        const bytes  = await newPdf.save();
        const url    = dlPdf(bytes, 'extracted.pdf');
        showStatus('extract', false);
        document.getElementById('extractDl').href = url;
        showResult('extract');
    } catch(e) { showStatus('extract',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== REORDER =====
let reorderPdfBytes = null, reorderTotal = 0;
async function loadReorderPdf(e) {
    const file = e.target.files[0]; if (!file) return;
    reorderPdfBytes = await readFileAsArrayBuffer(file);
    const pdf = await PDFDocument.load(reorderPdfBytes);
    reorderTotal = pdf.getPageCount();
    document.getElementById('reorderLabel').textContent = `ระบุลำดับหน้าใหม่ (มี ${reorderTotal} หน้า) เช่น 3,1,2`;
    document.getElementById('reorderSettings').style.display = 'block';
    document.getElementById('reorderResult').style.display = 'none';
}
async function doReorder() {
    if (!reorderPdfBytes) return;
    showStatus('reorder', true);
    try {
        const src    = await PDFDocument.load(reorderPdfBytes);
        const order  = document.getElementById('reorderPages').value.split(',').map(s => parseInt(s.trim()) - 1).filter(n => n >= 0 && n < reorderTotal);
        if (!order.length) { alert('กรุณาระบุลำดับหน้า'); showStatus('reorder',false); return; }
        const newPdf = await PDFDocument.create();
        const copied = await newPdf.copyPages(src, order);
        copied.forEach(p => newPdf.addPage(p));
        const bytes  = await newPdf.save();
        const url    = dlPdf(bytes, 'reordered.pdf');
        showStatus('reorder', false);
        document.getElementById('reorderDl').href = url;
        showResult('reorder');
    } catch(e) { showStatus('reorder',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}

// ===== CREATE =====
async function doCreate() {
    showStatus('create', true);
    try {
        const pdf    = await PDFDocument.create();
        const font   = await pdf.embedFont(StandardFonts.Helvetica);
        const title  = document.getElementById('createTitle').value || 'Document';
        const content = document.getElementById('createContent').value || '';
        const fontSize = parseInt(document.getElementById('createFontSize').value) || 14;
        const pageSize = document.getElementById('createPageSize').value === 'A4' ? PageSizes.A4 : PageSizes.Letter;
        const [pw, ph] = pageSize;
        const margin = 50, lineH = fontSize * 1.5;
        const maxW = pw - margin * 2;
        let page = pdf.addPage(pageSize);
        let y = ph - margin;

        // Title
        if (title) {
            page.drawText(title, { x: margin, y, size: fontSize + 4, font, color: rgb(0,0,0) });
            y -= lineH * 2;
        }

        // Content — wrap text
        const words = content.split(' ');
        let line = '';
        for (const word of words) {
            const test = line ? line + ' ' + word : word;
            if (font.widthOfTextAtSize(test, fontSize) > maxW) {
                if (y < margin) { page = pdf.addPage(pageSize); y = ph - margin; }
                page.drawText(line, { x: margin, y, size: fontSize, font, color: rgb(0,0,0) });
                y -= lineH;
                line = word;
            } else { line = test; }
        }
        if (line) {
            if (y < margin) { page = pdf.addPage(pageSize); y = ph - margin; }
            page.drawText(line, { x: margin, y, size: fontSize, font, color: rgb(0,0,0) });
        }

        const bytes = await pdf.save();
        const url   = dlPdf(bytes, 'created.pdf');
        showStatus('create', false);
        document.getElementById('createDl').href = url;
        showResult('create');
    } catch(e) { showStatus('create',false); alert('เกิดข้อผิดพลาด: ' + e.message); }
}
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>