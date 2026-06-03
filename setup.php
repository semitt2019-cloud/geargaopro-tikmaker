<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = db_connect();

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        role ENUM('admin','customer') DEFAULT 'customer',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS licenses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        license_key VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(100) NOT NULL,
        status ENUM('active','revoked') DEFAULT 'active',
        domain VARCHAR(200),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        activated_at DATETIME
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(100) NOT NULL,
        name VARCHAR(100),
        phone VARCHAR(20),
        amount DECIMAL(10,2) DEFAULT 49.99,
        payment_ref VARCHAR(100),
        status ENUM('pending','paid') DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS short_urls (
        id INT AUTO_INCREMENT PRIMARY KEY,
        long_url TEXT NOT NULL,
        short_code VARCHAR(20) UNIQUE NOT NULL,
        user_email VARCHAR(100) NOT NULL,
        clicks INT DEFAULT 0,
        status ENUM('active','expired') DEFAULT 'active',
        auto_renew TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        expired_at DATETIME
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS short_url_plans (
        id INT AUTO_INCREMENT PRIMARY KEY,
        email VARCHAR(255) NOT NULL,
        plan ENUM('annual','lifetime') NOT NULL,
        status ENUM('pending','active','expired') DEFAULT 'pending',
        payment_ref VARCHAR(20) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        expires_at DATETIME NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        activated_at DATETIME NULL,
        INDEX idx_email (email),
        INDEX idx_ref (payment_ref)
    )");

    $stmt = $pdo->prepare("INSERT IGNORE INTO users (name, email, role) VALUES (?, ?, ?)");
    $stmt->execute(['Admin', 'admin@geargaopro.com', 'admin']);

    echo "<h2 style='color:green; font-family:sans-serif;'>
        Setup complete!<br><br>
        Tables created: users, licenses, orders, short_urls<br>
        Admin: admin@geargaopro.com<br><br>
        <a href='/admin-dashboard.php'>Go to Admin</a>
    </h2>";

} catch (PDOException $e) {
    echo "<h2 style='color:red; font-family:sans-serif;'>
        Error: " . $e->getMessage() . "
    </h2>";
}