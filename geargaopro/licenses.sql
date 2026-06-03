-- SQL script สำหรับตาราง licenses ของระบบ GearGaoAffiliate

CREATE DATABASE IF NOT EXISTS geargaopro CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE geargaopro;

CREATE TABLE IF NOT EXISTS licenses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    license_key VARCHAR(64) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL,
    status ENUM('active','revoked') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activated_at DATETIME DEFAULT NULL,
    domain VARCHAR(255) DEFAULT NULL,
    INDEX (email),
    INDEX (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used TINYINT(1) NOT NULL DEFAULT 0,
    INDEX (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
