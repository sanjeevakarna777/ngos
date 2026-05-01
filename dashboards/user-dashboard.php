-- Complete database setup for Rashtriya Sahayata
-- Run this entire script to set up your database

CREATE DATABASE IF NOT EXISTS rashtriya_sahayata;
USE rashtriya_sahayata;

-- ============================================
-- 1. USERS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pin_code VARCHAR(10),
    role ENUM('admin', 'user', 'donor', 'volunteer') DEFAULT 'user',
    is_active BOOLEAN DEFAULT TRUE,
    is_verified BOOLEAN DEFAULT FALSE,
    profile_image VARCHAR(500),
    donation_tier ENUM('bronze', 'silver', 'gold', 'platinum') DEFAULT 'bronze',
    total_donated DECIMAL(12,2) DEFAULT 0.00,
    donation_count INT DEFAULT 0,
    last_donation_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. HELP REQUESTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS help_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('medical', 'education', 'disaster', 'food', 'shelter', 'livelihood', 'other') NOT NULL,
    amount_needed DECIMAL(12,2) NOT NULL,
    amount_raised DECIMAL(12,2) DEFAULT 0.00,
    priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('pending', 'approved', 'in_progress', 'completed', 'rejected', 'paused') DEFAULT 'pending',
    location VARCHAR(200),
    city VARCHAR(100),
    state VARCHAR(100),
    pin_code VARCHAR(10),
    beneficiary_name VARCHAR(100),
    beneficiary_age INT,
    beneficiary_gender ENUM('male', 'female', 'other'),
    admin_remarks TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    view_count INT DEFAULT 0,
    share_count INT DEFAULT 0,
    days_remaining INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (approved_by) REFERENCES users(id),
    INDEX idx_status (status),
    INDEX idx_category (category),
    INDEX idx_priority (priority)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. DONATIONS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS donations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id VARCHAR(50) NOT NULL UNIQUE,
    request_id INT NOT NULL,
    donor_id INT,
    donor_name VARCHAR(100) NOT NULL,
    donor_email VARCHAR(100) NOT NULL,
    donor_phone VARCHAR(20),
    amount DECIMAL(12,2) NOT NULL,
    payment_method ENUM('card', 'upi', 'netbanking', 'bank_transfer', 'cash') NOT NULL,
    transaction_id VARCHAR(100) UNIQUE,
    payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
    message TEXT,
    is_anonymous BOOLEAN DEFAULT FALSE,
    payment_details JSON,
    payment_date TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES help_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (donor_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_donor_email (donor_email),
    INDEX idx_request_id (request_id),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. DONATION RECEIPTS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS donation_receipts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    receipt_number VARCHAR(50) NOT NULL UNIQUE,
    pdf_path VARCHAR(500),
    emailed_at TIMESTAMP NULL,
    downloaded_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE,
    INDEX idx_receipt_number (receipt_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. IMPACT TRACKING TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS impact_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    donation_id INT NOT NULL,
    request_id INT NOT NULL,
    impact_description TEXT,
    lives_impacted INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (donation_id) REFERENCES donations(id) ON DELETE CASCADE,
    FOREIGN KEY (request_id) REFERENCES help_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. ADMIN LOGS TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS admin_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    target_type VARCHAR(50),
    target_id INT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_admin_id (admin_id),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. REQUEST UPDATES TABLE
-- ============================================
CREATE TABLE IF NOT EXISTS request_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    update_text TEXT NOT NULL,
    update_type ENUM('progress', 'milestone', 'urgent', 'general') DEFAULT 'general',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (request_id) REFERENCES help_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. VIEWS FOR DASHBOARDS
-- ============================================

-- Dashboard statistics view
CREATE OR REPLACE VIEW dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM users WHERE role != 'admin') as total_users,
    (SELECT COUNT(*) FROM users WHERE role = 'donor') as total_donors,
    (SELECT COUNT(*) FROM help_requests) as total_requests,
    (SELECT COUNT(*) FROM help_requests WHERE status = 'pending') as pending_requests,
    (SELECT COUNT(*) FROM help_requests WHERE status = 'approved') as approved_requests,
    (SELECT COUNT(*) FROM help_requests WHERE status = 'completed') as completed_requests,
    (SELECT COUNT(*) FROM donations WHERE payment_status = 'completed') as total_donations_count,
    (SELECT COALESCE(SUM(amount), 0) FROM donations WHERE payment_status = 'completed') as total_donations_amount,
    (SELECT COALESCE(SUM(amount_needed), 0) FROM help_requests WHERE status IN ('approved', 'in_progress')) as total_fund_needed,
    (SELECT COALESCE(SUM(amount_raised), 0) FROM help_requests WHERE status IN ('approved', 'in_progress')) as total_fund_raised;

-- Donor dashboard statistics view
CREATE OR REPLACE VIEW donor_dashboard_stats AS
SELECT 
    d.donor_id,
    d.donor_name,
    d.donor_email,
    COUNT(d.id) as total_donations,
    SUM(d.amount) as total_amount,
    COUNT(DISTINCT d.request_id) as unique_causes,
    COALESCE(SUM(it.lives_impacted), 0) as total_lives_impacted,
    MAX(d.created_at) as last_donation_date
FROM donations d
LEFT JOIN impact_tracking it ON d.id = it.donation_id
WHERE d.payment_status = 'completed'
GROUP BY d.donor_id, d.donor_name, d.donor_email;

-- ============================================
-- 9. SAMPLE DATA
-- ============================================

-- Admin user (password: Admin@123)
INSERT INTO users (username, email, password, full_name, phone, role, is_verified, is_active) VALUES 
('admin', 'admin@rashtriyasahayata.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', '9876543210', 'admin', TRUE, TRUE);

-- Sample donor users
INSERT INTO users (username, email, password, full_name, phone, role, is_verified, donation_tier) VALUES 
('priya_s', 'priya@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Priya Sharma', '9876543210', 'donor', TRUE, 'silver'),
('rajesh_k', 'rajesh@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Rajesh Kumar', '9876543211', 'donor', TRUE, 'bronze');

-- Sample help requests
INSERT INTO help_requests (request_id, user_id, title, description, category, amount_needed, amount_raised, status, priority, location, days_remaining) VALUES
('REQ001', 1, 'Emergency Medical Treatment - Heart Surgery', 'Urgent funds needed for critical heart surgery for a 45-year-old patient', 'medical', 500000, 250000, 'approved', 'critical', 'Mumbai, Maharashtra', 15),
('REQ002', 1, 'Education for 100 Underprivileged Children', 'Supporting 100 children with school supplies, uniforms, and fees', 'education', 300000, 150000, 'in_progress', 'high', 'Pune, Maharashtra', 45),
('REQ003', 1, 'Flood Relief Campaign - Kerala', 'Providing food, water, and medical supplies to flood victims', 'disaster', 1000000, 450000, 'approved', 'critical', 'Kerala', 7),
('REQ004', 2, 'Food Distribution for 500 Families', 'Monthly ration support for families in slum areas', 'food', 500000, 0, 'pending', 'high', 'Delhi', 30);

-- Sample donations
INSERT INTO donations (donation_id, request_id, donor_id, donor_name, donor_email, amount, payment_method, transaction_id, payment_status, message) VALUES
('DON001', 1, 2, 'Priya Sharma', 'priya@example.com', 25000, 'card', 'TXN100001', 'completed', 'Stay strong! Praying for recovery 🙏'),
('DON002', 2, 2, 'Priya Sharma', 'priya@example.com', 15000, 'upi', 'TXN100002', 'completed', 'Education changes lives!'),
('DON003', 3, 2, 'Priya Sharma', 'priya@example.com', 50000, 'netbanking', 'TXN100003', 'completed', 'Help them rebuild their homes'),
('DON004', 1, 3, 'Rajesh Kumar', 'rajesh@example.com', 10000, 'card', 'TXN100004', 'completed', 'Get well soon'),
('DON005', 2, 3, 'Rajesh Kumar', 'rajesh@example.com', 5000, 'upi', 'TXN100005', 'completed', 'Great initiative!');

-- Sample impact tracking
INSERT INTO impact_tracking (donation_id, request_id, impact_description, lives_impacted) VALUES
(1, 1, 'Contributed to life-saving heart surgery', 1),
(2, 2, 'Provided school supplies for 15 children', 15),
(3, 3, 'Helped distribute food packets to 100 families', 500),
(4, 1, 'Supported medical treatment costs', 1),
(5, 2, 'Sponsored education for 5 children', 5);

-- Sample donation receipts
INSERT INTO donation_receipts (donation_id, receipt_number) VALUES
(1, 'REC/2024/000001'),
(2, 'REC/2024/000002'),
(3, 'REC/2024/000003'),
(4, 'REC/2024/000004'),
(5, 'REC/2024/000005');

-- Update donor statistics
UPDATE users SET total_donated = 90000, donation_count = 3, last_donation_at = NOW() WHERE id = 2;
UPDATE users SET total_donated = 15000, donation_count = 2, last_donation_at = NOW() WHERE id = 3;

-- Update help request amounts
UPDATE help_requests SET amount_raised = 285000 WHERE id = 1;
UPDATE help_requests SET amount_raised = 170000 WHERE id = 2;
UPDATE help_requests SET amount_raised = 500000 WHERE id = 3;
