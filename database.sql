-- GearGaoPro Database Schema
CREATE DATABASE IF NOT EXISTS geargaopro CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE geargaopro;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_ref VARCHAR(100) NOT NULL,
    status ENUM('pending','paid') NOT NULL DEFAULT 'pending',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (email),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS licenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    license_key VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL,
    status ENUM('active','revoked') NOT NULL DEFAULT 'active',
    domain VARCHAR(200) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activated_at DATETIME DEFAULT NULL,
    INDEX (email),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS short_urls (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    long_url TEXT NOT NULL,
    short_code VARCHAR(20) NOT NULL UNIQUE,
    user_email VARCHAR(255) NOT NULL,
    clicks INT UNSIGNED NOT NULL DEFAULT 0,
    status ENUM('active','expired') NOT NULL DEFAULT 'active',
    auto_renew TINYINT(1) NOT NULL DEFAULT 0,
    expired_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (short_code),
    INDEX (user_email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- การนับการใช้งานแต่ละ tool แต่ละ email
CREATE TABLE IF NOT EXISTS tool_usage (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    tool VARCHAR(50) NOT NULL,
    used_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_tool (email, tool)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- subscription แบบรายเดือน/ปี
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    plan ENUM('monthly','quarterly','yearly') NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at DATETIME NOT NULL,
    status ENUM('active','expired') NOT NULL DEFAULT 'active',
    payment_ref VARCHAR(100) DEFAULT NULL,
    INDEX idx_email (email),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admin users
INSERT INTO users (name, email, role) VALUES
('Administrator', 'admin@geargaopro.com', 'admin'),
('Admin', 'mister.ken353@gmail.com', 'admin')
ON DUPLICATE KEY UPDATE role = 'admin';
