CREATE DATABASE IF NOT EXISTS grainvault;
USE grainvault;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS withdrawals;
DROP TABLE IF EXISTS deposits;
DROP TABLE IF EXISTS chambers;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'farmer') NOT NULL DEFAULT 'farmer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE chambers (
    chamber_id INT AUTO_INCREMENT PRIMARY KEY,
    chamber_name VARCHAR(80) NOT NULL,
    storage_type VARCHAR(60) NOT NULL,
    capacity_kg DECIMAL(10,2) NOT NULL,
    current_temp DECIMAL(5,2) NOT NULL DEFAULT 18.00,
    max_safe_temp DECIMAL(5,2) NOT NULL DEFAULT 25.00,
    current_humidity DECIMAL(5,2) NOT NULL DEFAULT 55.00,
    rate_per_kg_month DECIMAL(8,2) NOT NULL
);

CREATE TABLE deposits (
    deposit_id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(30) NOT NULL UNIQUE,
    farmer_id INT NOT NULL,
    chamber_id INT NOT NULL,
    crop_name VARCHAR(80) NOT NULL,
    quality_grade ENUM('Grade A (Premium)', 'Grade B (Standard)', 'Grade C (Moisture High)') DEFAULT 'Grade A (Premium)',
    quantity_kg DECIMAL(10,2) NOT NULL,
    verified_weight_kg DECIMAL(10,2) DEFAULT NULL,
    deposit_date DATE NOT NULL,
    status ENUM('Pending Deposit', 'Stored', 'Pending Withdrawal', 'Withdrawn', 'Rejected') DEFAULT 'Pending Deposit',
    FOREIGN KEY (farmer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (chamber_id) REFERENCES chambers(chamber_id) ON DELETE CASCADE
);

CREATE TABLE withdrawals (
    withdrawal_id INT AUTO_INCREMENT PRIMARY KEY,
    deposit_id INT NOT NULL,
    withdrawal_date DATE NOT NULL,
    final_rent_paid DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (deposit_id) REFERENCES deposits(deposit_id) ON DELETE CASCADE
);

-- Default Chambers
INSERT INTO chambers (chamber_name, storage_type, capacity_kg, current_temp, max_safe_temp, current_humidity, rate_per_kg_month) VALUES
('Chamber A1 - Dry Silo', 'Dry Grain Storage', 50000.00, 21.50, 28.00, 52.00, 0.45),
('Chamber B2 - Cold Vault', 'Cold Storage', 30000.00, 4.20, 8.00, 68.00, 0.85),
('Chamber C3 - Controlled Atmosphere', 'Multi-Crop Vault', 40000.00, 14.80, 20.00, 58.00, 0.65);

-- Default Demo Accounts (Password for both: 123456)
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Warehouse Manager', 'admin@grainvault.com', '9876543210', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Ramesh Kumar', 'farmer@grainvault.com', '9123456780', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'farmer');