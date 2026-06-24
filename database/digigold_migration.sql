-- ============================================================
-- DigiGold Module — New Tables (prefix: dg_)
-- Run ONCE. Safe to run on existing DB — no existing table touched.
-- ============================================================

-- 1. Gold rate history (live rate per gram for 22k gold)
CREATE TABLE IF NOT EXISTS dg_gold_rates (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rate_22k        DECIMAL(10,2) NOT NULL COMMENT 'Rate per gram for 22k gold',
    rate_24k        DECIMAL(10,2) NOT NULL,
    effective_date  DATE NOT NULL,
    created_by      INT UNSIGNED NOT NULL COMMENT 'FK → users.id (admin)',
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_date (effective_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. DigiGold scheme templates
CREATE TABLE IF NOT EXISTS dg_schemes (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scheme_name             VARCHAR(120) NOT NULL,
    scheme_code             VARCHAR(30) NOT NULL UNIQUE,
    total_days              SMALLINT UNSIGNED NOT NULL DEFAULT 330,
    min_amount              DECIMAL(12,2) NOT NULL DEFAULT 100.00,
    max_amount              DECIMAL(12,2) NOT NULL DEFAULT 1750000.00,
    lock_in_days            SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    redemption_window_days  SMALLINT UNSIGNED NOT NULL DEFAULT 35
                            COMMENT 'Days after maturity within which redemption must happen',
    -- Benefit tiers (stored as percentages)
    tier1_days              SMALLINT UNSIGNED NOT NULL DEFAULT 75,
    tier1_benefit_pct       DECIMAL(5,2) NOT NULL DEFAULT 5.00,
    tier2_days              SMALLINT UNSIGNED NOT NULL DEFAULT 75,
    tier2_benefit_pct       DECIMAL(5,2) NOT NULL DEFAULT 3.75,
    tier3_days              SMALLINT UNSIGNED NOT NULL DEFAULT 75,
    tier3_benefit_pct       DECIMAL(5,2) NOT NULL DEFAULT 2.00,
    tier4_days              SMALLINT UNSIGNED NOT NULL DEFAULT 75,
    tier4_benefit_pct       DECIMAL(5,2) NOT NULL DEFAULT 0.75,
    no_benefit_start_day    SMALLINT UNSIGNED NOT NULL DEFAULT 301
                            COMMENT 'Payments on day >= this get 0% benefit',
    status                  ENUM('active','archived') NOT NULL DEFAULT 'active',
    description             TEXT,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Customer enrollments
CREATE TABLE IF NOT EXISTS dg_enrollments (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT UNSIGNED NOT NULL COMMENT 'FK → users.id',
    scheme_id               INT UNSIGNED NOT NULL COMMENT 'FK → dg_schemes.id',
    enrollment_date         DATE NOT NULL,
    maturity_date           DATE NOT NULL COMMENT 'enrollment_date + total_days',
    redemption_deadline     DATE NOT NULL COMMENT 'maturity_date + redemption_window_days',
    status                  ENUM('active','matured','redeemed','early_exit') NOT NULL DEFAULT 'active',
    total_invested_inr      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    total_gold_grams        DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
    benefit_gold_grams      DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
    pan_required            TINYINT(1) NOT NULL DEFAULT 0
                            COMMENT '1 if total_invested > 175000',
    pan_submitted           TINYINT(1) NOT NULL DEFAULT 0,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_user (user_id),
    KEY idx_scheme (scheme_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Payments / Installments
CREATE TABLE IF NOT EXISTS dg_payments (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id           INT UNSIGNED NOT NULL COMMENT 'FK → dg_enrollments.id',
    user_id                 INT UNSIGNED NOT NULL,
    payment_date            DATE NOT NULL,
    day_number              SMALLINT UNSIGNED NOT NULL
                            COMMENT 'Day of scheme on which payment was made (1–330)',
    rupee_amount            DECIMAL(12,2) NOT NULL,
    gold_rate_per_gram      DECIMAL(10,2) NOT NULL COMMENT 'Rate at time of payment',
    gold_grams_credited     DECIMAL(12,6) NOT NULL
                            COMMENT 'rupee_amount / gold_rate_per_gram',
    benefit_tier            TINYINT UNSIGNED NOT NULL DEFAULT 0
                            COMMENT '1=tier1,2=tier2,3=tier3,4=tier4,0=no benefit',
    benefit_pct             DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    benefit_grams           DECIMAL(12,6) NOT NULL DEFAULT 0.000000
                            COMMENT 'Credited only on maturity redemption',
    transaction_id          VARCHAR(100),
    payment_method          ENUM('online','manual') NOT NULL DEFAULT 'online',
    cashfree_order_id       VARCHAR(100),
    cashfree_payment_id     VARCHAR(100),
    status                  ENUM('pending','success','failed') NOT NULL DEFAULT 'pending',
    gst_amount              DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_enrollment (enrollment_id),
    KEY idx_user (user_id),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Redemption requests
CREATE TABLE IF NOT EXISTS dg_redemptions (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id           INT UNSIGNED NOT NULL,
    user_id                 INT UNSIGNED NOT NULL,
    request_date            DATE NOT NULL,
    redemption_type         ENUM('maturity','early') NOT NULL DEFAULT 'maturity',
    gold_rate_at_redemption DECIMAL(10,2) NOT NULL,
    total_gold_grams        DECIMAL(12,6) NOT NULL,
    benefit_gold_grams      DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
    total_with_benefit      DECIMAL(12,6) NOT NULL,
    store_id                INT UNSIGNED COMMENT 'Thangamayil store chosen',
    kyc_document_type       ENUM('aadhaar','pan','driving_license','voter_id'),
    kyc_document_number     VARCHAR(50),
    status                  ENUM('pending','approved','completed','rejected') NOT NULL DEFAULT 'pending',
    admin_notes             TEXT,
    processed_at            TIMESTAMP NULL,
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_enrollment (enrollment_id),
    KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. KYC / PAN submissions
CREATE TABLE IF NOT EXISTS dg_kyc_documents (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id                 INT UNSIGNED NOT NULL,
    enrollment_id           INT UNSIGNED,
    doc_type                ENUM('pan','aadhaar','driving_license','voter_id') NOT NULL,
    doc_number              VARCHAR(50) NOT NULL,
    doc_file_path           VARCHAR(255) COMMENT 'Server path to uploaded scan',
    verified                TINYINT(1) NOT NULL DEFAULT 0,
    verified_by             INT UNSIGNED COMMENT 'FK → users.id (admin)',
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Store locations (Thangamayil stores)
CREATE TABLE IF NOT EXISTS dg_stores (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    store_name              VARCHAR(120) NOT NULL,
    city                    VARCHAR(80) NOT NULL,
    address                 TEXT,
    phone                   VARCHAR(20),
    is_active               TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Audit / system log (DigiGold-specific actions)
CREATE TABLE IF NOT EXISTS dg_audit_log (
    id                      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id                INT UNSIGNED NOT NULL COMMENT 'users.id',
    actor_type              ENUM('admin','customer') NOT NULL,
    action                  VARCHAR(100) NOT NULL,
    target_table            VARCHAR(60),
    target_id               INT UNSIGNED,
    details                 TEXT COMMENT 'JSON or plain description',
    ip_address              VARCHAR(45),
    created_at              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_actor (actor_id),
    KEY idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed: Default DigiGold scheme
INSERT IGNORE INTO dg_schemes (
    scheme_name, scheme_code, total_days, min_amount, max_amount,
    lock_in_days, redemption_window_days,
    tier1_days, tier1_benefit_pct,
    tier2_days, tier2_benefit_pct,
    tier3_days, tier3_benefit_pct,
    tier4_days, tier4_benefit_pct,
    no_benefit_start_day, status, description
) VALUES (
    'Thangamayil DigiGold', 'TDGOLD-001', 330, 100.00, 1750000.00,
    30, 35,
    75, 5.00,
    75, 3.75,
    75, 2.00,
    75, 0.75,
    301, 'active',
    'Save 22k gold digitally. Save any amount above Rs.100 at any time during 330 days.'
);

-- Insert default stores (sample data)
INSERT IGNORE INTO dg_stores (store_name, city, address, phone, is_active) VALUES
('Thangamayil Jewellery - Chennai Main', 'Chennai', 'T Nagar, Chennai', '044-23456789', 1),
('Thangamayil Jewellery - Coimbatore', 'Coimbatore', 'RS Puram, Coimbatore', '0422-234567', 1),
('Thangamayil Jewellery - Madurai', 'Madurai', 'Town Hall, Madurai', '0452-234567', 1),
('Thangamayil Jewellery - Salem', 'Salem', 'Busy Market, Salem', '0427-234567', 1),
('Thangamayil Jewellery - Tiruchirappalli', 'Tiruchirappalli', 'Main Guard, Tiruchy', '0431-234567', 1);