<?php
require_once __DIR__ . '/config.php';

$code = sanitize($_GET['c'] ?? '');

if ($code === '') {
    header('Location: /');
    exit;
}

try {
    $pdo = db_connect();
    $stmt = $pdo->prepare("SELECT * FROM short_urls WHERE short_code = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$code]);
    $link = $stmt->fetch();

    if (!$link) {
        header('Location: /');
        exit;
    }

    if ($link['expired_at'] && strtotime($link['expired_at']) < time()) {
        $pdo->prepare("UPDATE short_urls SET status = 'expired' WHERE id = ?")->execute([$link['id']]);
        header('Location: /');
        exit;
    }

    $pdo->prepare("UPDATE short_urls SET clicks = clicks + 1 WHERE id = ?")->execute([$link['id']]);

    header('Location: ' . $link['long_url'], true, 301);
    exit;

} catch (PDOException $e) {
    header('Location: /');
    exit;
}