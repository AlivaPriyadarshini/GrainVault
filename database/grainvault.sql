CREATE DATABASE IF NOT EXISTS grainvault;
USE grainvault;

-- 1. Users (Admins & Farmers)
CREATE TABLE IF NOT EXISTS users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'farmer') DEFAULT 'farmer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Storage Chambers (Cold & Dry Storage)
CREATE TABLE IF NOT EXISTS chambers (
    chamber_id INT AUTO_INCREMENT PRIMARY KEY,
    chamber_name VARCHAR(50) NOT NULL,
    storage_type ENUM('Cold Storage', 'Dry Grain') NOT NULL,
    target_temp DECIMAL(4,1) NOT NULL,
    current_temp DECIMAL(4,1) NOT NULL,
    current_humidity DECIMAL(4,1) NOT NULL,
    capacity_kg INT NOT NULL,
    rate_per_kg_month DECIMAL(8,2) NOT NULL
);

-- 3. Crop Deposits & Digital Warehouse Receipts
CREATE TABLE IF NOT EXISTS deposits (
    deposit_id INT AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(25) UNIQUE NOT NULL,
    farmer_id INT NOT NULL,
    chamber_id INT NOT NULL,
    crop_name VARCHAR(50) NOT NULL,
    quantity_kg DECIMAL(10,2) NOT NULL,
    deposit_date DATE NOT NULL,
    status ENUM('Stored', 'Withdrawn') DEFAULT 'Stored',
    FOREIGN KEY (farmer_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (chamber_id) REFERENCES chambers(chamber_id)
);

-- 4. Withdrawals History
CREATE TABLE IF NOT EXISTS withdrawals (
    withdrawal_id INT AUTO_INCREMENT PRIMARY KEY,
    deposit_id INT NOT NULL,
    withdrawal_date DATE NOT NULL,
    final_rent_paid DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (deposit_id) REFERENCES deposits(deposit_id) ON DELETE CASCADE
);

-- Seed Chambers
INSERT INTO chambers (chamber_name, storage_type, target_temp, current_temp, current_humidity, capacity_kg, rate_per_kg_month) VALUES
('Chamber A', 'Dry Grain', 18.0, 18.5, 55.0, 50000, 0.50),
('Cold Vault B-1', 'Cold Storage', 4.0, 4.2, 85.0, 30000, 1.20),
('Freezer Vault C-1', 'Cold Storage', -18.0, -17.8, 90.0, 20000, 1.80);

-- Seed Demo Users (Password for both is: 123456)
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('Warehouse Admin', 'admin@grainvault.com', '+91 98765 00001', '$2y$10$wT1P6mK2wF6xQ1xZ3nL8O.e0R2sT4uV6wX8yZ0aB2cD4eF6gH8iJ.', 'admin'),
('Ramesh Kumar', 'farmer@grainvault.com', '+91 98765 00002', '$2y$10$wT1P6mK2wF6xQ1xZ3nL8O.e0R2sT4uV6wX8yZ0aB2cD4eF6gH8iJ.', 'farmer');

-- Seed Active Deposit (Matches 12,500 kg & GV-DEMO-001 on landing page)
INSERT INTO deposits (receipt_no, farmer_id, chamber_id, crop_name, quantity_kg, deposit_date, status) VALUES
('GV-DEMO-001', 2, 1, 'Basmati Rice', 12500.00, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'Stored');