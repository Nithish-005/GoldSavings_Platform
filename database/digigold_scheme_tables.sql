-- Run this SQL in phpMyAdmin to add new tables for DigiGold Scheme module
-- IMPORTANT: Run gold_schemes table FIRST (it has no FK dependencies)

-- ============================================
-- Table 1: gold_schemes (Scheme Templates) - CREATE THIS FIRST
-- ============================================
CREATE TABLE IF NOT EXISTS gold_schemes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scheme_name VARCHAR(150) NOT NULL,
    total_days INT DEFAULT 330,
    min_monthly_amount DECIMAL(10,2) NOT NULL,
    max_monthly_amount DECIMAL(10,2) NOT NULL,
    benefit_tier_1_pct DECIMAL(5,2) DEFAULT 5.00 COMMENT 'Days 1-75 benefit %',
    benefit_tier_2_pct DECIMAL(5,2) DEFAULT 3.75 COMMENT 'Days 76-150 benefit %',
    benefit_tier_3_pct DECIMAL(5,2) DEFAULT 2.00 COMMENT 'Days 151-225 benefit %',
    benefit_tier_4_pct DECIMAL(5,2) DEFAULT 0.75 COMMENT 'Days 226-300 benefit %',
    benefit_tier_5_pct DECIMAL(5,2) DEFAULT 0.00 COMMENT 'Days 301-330 benefit %',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_active (is_active)
);

-- ============================================
-- Table 2: user_scheme_enrollments - CREATE AFTER gold_schemes
-- ============================================
CREATE TABLE IF NOT EXISTS user_scheme_enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    scheme_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    maturity_date DATE NOT NULL,
    monthly_amount DECIMAL(10,2) NOT NULL,
    status ENUM('active', 'matured', 'redeemed', 'cancelled') DEFAULT 'active',
    total_paid_inr DECIMAL(12,2) DEFAULT 0,
    total_gold_grams DECIMAL(10,4) DEFAULT 0,
    benefit_gold_grams DECIMAL(10,4) DEFAULT 0,
    redeemed_at TIMESTAMP NULL,
    redemption_type ENUM('jewellery', 'cash') NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_scheme (scheme_id),
    INDEX idx_status (status),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (scheme_id) REFERENCES gold_schemes(id) ON DELETE CASCADE
);

-- ============================================
-- Table 3: scheme_installments - CREATE AFTER user_scheme_enrollments
-- ============================================
CREATE TABLE IF NOT EXISTS scheme_installments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    user_id INT NOT NULL,
    installment_number INT NOT NULL,
    payment_date DATE NOT NULL,
    day_number INT NOT NULL,
    rupee_amount DECIMAL(10,2) NOT NULL,
    gold_rate_per_gram DECIMAL(10,2) NOT NULL,
    gold_grams_credited DECIMAL(10,4) NOT NULL,
    benefit_tier TINYINT COMMENT '1-5 (tier 5 = no benefit)',
    benefit_pct DECIMAL(5,2),
    payment_status ENUM('completed', 'pending', 'failed') DEFAULT 'completed',
    payment_order_id VARCHAR(100) NULL,
    payment_ref VARCHAR(100) NULL,
    source ENUM('online', 'manual') DEFAULT 'online',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_user (user_id),
    INDEX idx_status (payment_status),
    FOREIGN KEY (enrollment_id) REFERENCES user_scheme_enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- Table 4: scheme_redemptions - CREATE LAST
-- ============================================
CREATE TABLE IF NOT EXISTS scheme_redemptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    user_id INT NOT NULL,
    request_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_gold_grams DECIMAL(10,4),
    benefit_gold_grams DECIMAL(10,4) DEFAULT 0,
    total_gold_with_benefit DECIMAL(10,4),
    gold_rate_at_redemption DECIMAL(10,2),
    redemption_type ENUM('jewellery', 'cash') NOT NULL,
    status ENUM('pending', 'approved', 'dispatched', 'completed', 'rejected') DEFAULT 'pending',
    admin_notes TEXT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_enrollment (enrollment_id),
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    FOREIGN KEY (enrollment_id) REFERENCES user_scheme_enrollments(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ============================================
-- ALTER: Add columns to users table
-- ============================================
ALTER TABLE users ADD COLUMN IF NOT EXISTS scheme_gold_balance DECIMAL(10,4) DEFAULT 0 COMMENT 'Total scheme gold in grams';
ALTER TABLE users ADD COLUMN IF NOT EXISTS total_scheme_invested DECIMAL(12,2) DEFAULT 0 COMMENT 'Total rupees in schemes';

-- ============================================
-- Insert default schemes (sample data)
-- Run AFTER gold_schemes table is created
-- ============================================
INSERT INTO gold_schemes (scheme_name, total_days, min_monthly_amount, max_monthly_amount, benefit_tier_1_pct, benefit_tier_2_pct, benefit_tier_3_pct, benefit_tier_4_pct, benefit_tier_5_pct, is_active) VALUES 
('Monthly Gold Plan', 330, 1000, 50000, 5.00, 3.75, 2.00, 0.75, 0.00, 1),
('Quarterly Gold Plan', 330, 3000, 150000, 5.00, 3.75, 2.00, 0.75, 0.00, 1),
('Premium Gold Plan', 330, 5000, 100000, 5.00, 3.75, 2.00, 0.75, 0.00, 1);