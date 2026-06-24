-- Database: clinta_chit
CREATE DATABASE IF NOT EXISTS clinta_chit;
USE clinta_chit;

-- Users table (for both admin and customers)
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('admin', 'customer') DEFAULT 'customer',
    full_name VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    city VARCHAR(50),
    pincode VARCHAR(10),
    aadhar_number VARCHAR(12),
    pan_number VARCHAR(10),
    date_of_birth DATE,
    status ENUM('active', 'inactive', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Gold/Silver rates table
CREATE TABLE gold_rates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    gold_24k DECIMAL(10,2) NOT NULL,
    gold_22k DECIMAL(10,2),
    silver_rate DECIMAL(10,2) NOT NULL,
    making_charges_percent DECIMAL(5,2) DEFAULT 3.00,
    gst_percent DECIMAL(5,2) DEFAULT 3.00,
    effective_date DATE NOT NULL,
    updated_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES users(id)
);

-- Schemes table
CREATE TABLE schemes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    scheme_code VARCHAR(20) UNIQUE NOT NULL,
    scheme_name VARCHAR(100) NOT NULL,
    scheme_type ENUM('monthly', 'quarterly', 'custom', 'silver') DEFAULT 'monthly',
    monthly_amount DECIMAL(10,2) NOT NULL,
    tenure_months INT NOT NULL,
    gold_per_month DECIMAL(8,3), -- in grams
    interest_rate DECIMAL(5,2) DEFAULT 0.00,
    max_customers INT DEFAULT 100,
    description TEXT,
    terms TEXT,
    status ENUM('active', 'inactive', 'archived') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Customer schemes (enrollment)
CREATE TABLE customer_schemes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    scheme_id INT NOT NULL,
    enrollment_date DATE NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    monthly_amount DECIMAL(10,2) NOT NULL,
    tenure_months INT NOT NULL,
    paid_months INT DEFAULT 0,
    total_gold_accumulated DECIMAL(8,3) DEFAULT 0.00,
    status ENUM('active', 'completed', 'cancelled', 'exited') DEFAULT 'active',
    auto_debit BOOLEAN DEFAULT FALSE,
    next_payment_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (scheme_id) REFERENCES schemes(id),
    UNIQUE KEY unique_enrollment (customer_id, scheme_id)
);

-- Payments table
CREATE TABLE payments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    scheme_id INT NOT NULL,
    customer_scheme_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    payment_date DATE NOT NULL,
    due_date DATE NOT NULL,
    payment_method ENUM('cash', 'upi', 'bank_transfer', 'card', 'wallet') NOT NULL,
    transaction_reference VARCHAR(100),
    status ENUM('pending', 'completed', 'failed', 'overdue') DEFAULT 'pending',
    late_fee DECIMAL(10,2) DEFAULT 0.00,
    gst_amount DECIMAL(10,2) DEFAULT 0.00,
    total_amount DECIMAL(10,2) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (scheme_id) REFERENCES schemes(id),
    FOREIGN KEY (customer_scheme_id) REFERENCES customer_schemes(id)
);

-- Notifications table
CREATE TABLE notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    notification_type ENUM('payment', 'scheme', 'system', 'alert') DEFAULT 'system',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Digital signatures table
CREATE TABLE signatures (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    scheme_id INT NOT NULL,
    purpose ENUM('completion', 'early_exit', 'gold_delivery', 'agreement', 'other') NOT NULL,
    signature_data TEXT NOT NULL, -- base64 encoded signature
    signed_by VARCHAR(100),
    signed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (scheme_id) REFERENCES schemes(id)
);

-- Early exit requests
CREATE TABLE early_exit_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    scheme_id INT NOT NULL,
    customer_scheme_id INT NOT NULL,
    exit_date DATE NOT NULL,
    total_payments_made DECIMAL(10,2),
    exit_charges DECIMAL(10,2),
    gold_value DECIMAL(10,2),
    refund_amount DECIMAL(10,2),
    status ENUM('pending', 'approved', 'rejected', 'processed') DEFAULT 'pending',
    reason TEXT,
    approved_by INT,
    approved_at TIMESTAMP NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (scheme_id) REFERENCES schemes(id),
    FOREIGN KEY (customer_scheme_id) REFERENCES customer_schemes(id),
    FOREIGN KEY (approved_by) REFERENCES users(id)
);

-- Reports table
CREATE TABLE reports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    report_type VARCHAR(50) NOT NULL,
    report_name VARCHAR(200) NOT NULL,
    generated_by INT NOT NULL,
    file_path VARCHAR(500),
    parameters TEXT,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (generated_by) REFERENCES users(id)
);

-- System settings table
CREATE TABLE system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    category VARCHAR(50),
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default admin user (username: admin, password: admin123)
INSERT INTO users (username, email, password, user_type, full_name, phone, status) 
VALUES ('admin', 'admin@clintadigigold.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator', '9876543210', 'active');

-- Insert default gold rates
INSERT INTO gold_rates (gold_24k, gold_22k, silver_rate, making_charges_percent, gst_percent, effective_date) 
VALUES (6245.00, 6050.00, 71.50, 3.00, 3.00, CURDATE());

-- Insert sample schemes
INSERT INTO schemes (scheme_code, scheme_name, scheme_type, monthly_amount, tenure_months, gold_per_month, interest_rate, max_customers, description, status) VALUES
('SG-001', 'Monthly Gold Plan', 'monthly', 2500.00, 12, 1.000, 2.50, 100, 'Basic gold savings plan for beginners', 'active'),
('SG-002', 'Quarterly Gold Plan', 'quarterly', 7000.00, 24, 3.000, 3.50, 100, 'Premium savings with higher returns', 'active'),
('SG-003', 'Custom Gold Plan', 'custom', 5000.00, 36, 2.083, 4.00, 50, 'Flexible gold savings plan', 'active'),
('SG-004', 'Silver Savings', 'silver', 1000.00, 12, 0.000, 1.50, 200, 'Silver savings scheme', 'active');

-- Insert system settings
INSERT INTO system_settings (setting_key, setting_value, setting_type, category, description) VALUES
('company_name', 'CLINTA DIGI-GOLD', 'string', 'general', 'Company name'),
('payment_reminder_days', '3', 'number', 'payment', 'Days before due date to send reminders'),
('late_payment_grace_period', '7', 'number', 'payment', 'Grace period for late payments'),
('exit_charge_percent', '5', 'number', 'scheme', 'Early exit charges percentage'),
('auto_archive_schemes', 'true', 'boolean', 'scheme', 'Auto archive completed schemes'),
('email_notifications', 'true', 'boolean', 'email', 'Enable email notifications'),
('sms_notifications', 'true', 'boolean', 'sms', 'Enable SMS notifications');

-- Login attempts table (for rate limiting)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identifier VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_identifier_time (identifier, attempted_at)
);

-- Gold investments table
CREATE TABLE IF NOT EXISTS gold_investments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    rupee_amount DECIMAL(10,2) NOT NULL,
    gold_rate_per_gram DECIMAL(12,4) NOT NULL,
    gold_grams_credited DECIMAL(12,4) NOT NULL,
    payment_status ENUM('pending','completed','failed') DEFAULT 'pending',
    payment_order_id VARCHAR(100) NULL,
    payment_ref VARCHAR(100) NULL,
    notes VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_status (payment_status),
    INDEX idx_created (created_at),
    CONSTRAINT fk_gi_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Add gold_balance and total_invested columns to users (if not exists)
ALTER TABLE users ADD COLUMN IF NOT EXISTS gold_balance DECIMAL(12,4) NOT NULL DEFAULT 0.0000 COMMENT 'Total gold accumulated in grams';
ALTER TABLE users ADD COLUMN IF NOT EXISTS total_invested DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Total rupees invested in DigiGold';