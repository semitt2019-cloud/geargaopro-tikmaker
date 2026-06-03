<?php
require_once __DIR__ . '/config.php';
session_destroy();
set_flash('success', 'ออกจากระบบเรียบร้อยแล้ว');
header('Location: ' . url('index.php'));
exit;
