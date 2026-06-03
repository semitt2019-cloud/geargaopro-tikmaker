<?php
require_once __DIR__ . '/config.php';

// ต้อง Login ก่อน
if (!isset($_SESSION['customer_id'])) {
    $currentUrl = url('download.php') . '?' . http_build_query($_GET);
    header('Location: ' . url('login.php') . '?redirect=' . urlencode($currentUrl));
    exit;
}

$fileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// รายการไฟล์ (เพิ่มได้ภายหลัง)
$files = [
    1 => ['name'=>'GearGao Affiliate Pro v2.0.1','file'=>'downloads/geargao-affiliate-latest.zip','size'=>'24 KB','type'=>'plugin'],
];

if (!$fileId || !isset($files[$fileId])) {
    header('Location: ' . url('programs.php'));
    exit;
}

$file = $files[$fileId];
$filePath = __DIR__ . '/' . $file['file'];

if (!file_exists($filePath)) {
    set_flash('error', 'ไฟล์ไม่พบในระบบ กรุณาติดต่อ Admin');
    header('Location: ' . url('programs.php'));
    exit;
}

// Log การดาวน์โหลด
try {
    $pdo = db_connect();
    $pdo->prepare("INSERT INTO downloads (user_email, file_id, file_name, downloaded_at) VALUES (?,?,?,NOW())")
        ->execute([$_SESSION['customer_email'] ?? '', $fileId, $file['name']]);
} catch (Exception $e) {}

// ส่งไฟล์
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['file']) . '"');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: no-cache');
readfile($filePath);
exit;
