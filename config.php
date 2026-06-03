<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'geargao_db');
define('DB_USER', 'geargao_user');
define('DB_PASS', 'GearGao2026!');
define('SITE_URL', 'https://geargaopro.com');

function db_connect() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function sanitize($str) {
    return htmlspecialchars(trim((string)$str), ENT_QUOTES, 'UTF-8');
}

function url($path = '') {
    return SITE_URL . '/' . ltrim($path, '/');
}

function set_flash($key, $msg) {
    $_SESSION['flash'][$key] = $msg;
}

function get_flash($key) {
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

define('ADMIN_EMAIL', 'mister.ken353@gmail.com');
define('FREE_USES', 2);
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');