# DigiGold Module — Complete Implementation Plan
# For: clientagold Project (Additive — Does NOT touch existing Fixed Scheme module)

---

## ⚠️ GOLDEN RULES FOR THE AI AGENT
1. **NEVER** modify any existing file unless explicitly listed in this plan.
2. **NEVER** alter `includes/config.php`, existing CSS/JS, Bootstrap setup, or any fixed-scheme page.
3. **ALL** new PHP files must include `includes/config.php` + `includes/session.php` at the top (same pattern as existing pages).
4. **ALL** new DB tables are prefixed `dg_` to avoid collision with existing tables.
5. **ALL** new CSS goes ONLY into `assets/css/digigold.css` — never inline, never in existing stylesheets.
6. **ALL** new pages must inherit the same Bootstrap 5 layout (same `<head>` CDN links, same `navbar.php` include) as existing customer/admin pages.
7. Use **prepared PDO statements** everywhere — no raw SQL concatenation.
8. Add **CSRF tokens** on every POST form (reuse existing `includes/csrf.php`).
9. Use **bcrypt / existing Auth class** — do not build a new auth system.
10. Run the SQL migration script FIRST before touching any PHP file.

---

## PHASE 0 — AUDIT (Do This First, Touch Nothing)

```
TASK: Read and map these existing files before writing any code:
- includes/config.php         → copy DB constants (DB_HOST, DB_NAME, DB_USER, DB_PASS)
- includes/auth.php           → understand Auth::login(), Auth::register() signatures
- includes/session.php        → understand Session::requireCustomer(), Session::requireAdmin()
- includes/csrf.php           → understand csrf_input() and csrf_verify()
- includes/functions.php      → understand sendEmail(), logAction(), sanitizeInput()
- includes/scheme_helper.php  → understand existing helper pattern (DO NOT EDIT)
- customer/dashboard.php      → copy the exact HTML wrapper, navbar include, footer include
- admin/schemes(1).php        → copy the exact admin HTML wrapper pattern
- assets/css/ (list all)      → confirm which CSS files exist — do NOT overwrite any
- database/clinta_chit.sql    → confirm existing table names to avoid collisions
```

---

## PHASE 1 — DATABASE MIGRATION

**File to create:** `database/digigold_migration.sql`

```sql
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

-- 7. Store locations (Thangamayil 58 stores)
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
```

---

## PHASE 2 — BACKEND HELPER (New File, No Edit to Existing Helpers)

**File to create:** `includes/digigold_helper.php`

```
PURPOSE: All DigiGold business logic lives here. DO NOT put any fixed-scheme logic here.

FUNCTIONS TO IMPLEMENT:

1. dg_get_active_schemes($conn)
   → SELECT * FROM dg_schemes WHERE status='active'
   → Returns array of scheme rows

2. dg_get_scheme_by_id($conn, $scheme_id)
   → SELECT single row from dg_schemes WHERE id=?

3. dg_get_current_gold_rate($conn)
   → SELECT rate_22k FROM dg_gold_rates ORDER BY effective_date DESC LIMIT 1
   → Returns float (rate per gram)

4. dg_get_enrollment($conn, $user_id, $scheme_id)
   → SELECT from dg_enrollments WHERE user_id=? AND scheme_id=? AND status='active'
   → Returns row or false

5. dg_get_enrollment_by_id($conn, $enrollment_id, $user_id)
   → SELECT with user_id check for security

6. dg_calculate_day_number($enrollment_date)
   → Return: (today - enrollment_date) in days + 1
   → Cap at total_days (330)

7. dg_get_benefit_tier($scheme, $day_number)
   → Input: scheme row, day_number (1–330)
   → Logic:
      if day_number >= scheme.no_benefit_start_day → return ['tier'=>0, 'pct'=>0.00]
      if day_number <= tier1_days                  → return ['tier'=>1, 'pct'=>tier1_benefit_pct]
      if day_number <= tier1+tier2 days            → return ['tier'=>2, 'pct'=>tier2_benefit_pct]
      if day_number <= tier1+tier2+tier3 days      → return ['tier'=>3, 'pct'=>tier3_benefit_pct]
      else                                          → return ['tier'=>4, 'pct'=>tier4_benefit_pct]
   → Returns ['tier'=>int, 'pct'=>float]

8. dg_calculate_gold_grams($rupee_amount, $rate_per_gram)
   → Returns: round($rupee_amount / $rate_per_gram, 6)

9. dg_calculate_benefit_grams($gold_grams, $benefit_pct)
   → Returns: round($gold_grams * $benefit_pct / 100, 6)

10. dg_validate_pan_requirement($total_invested)
    → Returns true if total_invested > 175000

11. dg_get_user_enrollments($conn, $user_id)
    → SELECT all dg_enrollments for user with JOIN to dg_schemes

12. dg_get_enrollment_payments($conn, $enrollment_id)
    → SELECT all dg_payments WHERE enrollment_id=? ORDER BY payment_date ASC

13. dg_calculate_total_benefit_grams($conn, $enrollment_id)
    → SUM of benefit_grams from dg_payments WHERE enrollment_id=?
    → Only counts payments before no_benefit_start_day

14. dg_check_maturity($enrollment)
    → Returns true if today >= enrollment.maturity_date

15. dg_check_lock_in($enrollment)
    → Returns true if today < (enrollment_date + lock_in_days) → still locked

16. dg_check_redemption_deadline($enrollment)
    → Returns true if today > enrollment.redemption_deadline → expired

17. dg_log_action($conn, $actor_id, $actor_type, $action, $table, $target_id, $details)
    → INSERT INTO dg_audit_log

18. dg_format_grams($grams)
    → Returns: number_format($grams, 4) . ' g'

19. dg_get_all_enrollments_admin($conn, $filters=[])
    → Admin use: SELECT dg_enrollments JOIN users JOIN dg_schemes
    → Supports filter by status, scheme_id, date range

20. dg_update_enrollment_totals($conn, $enrollment_id)
    → Recalculate and UPDATE dg_enrollments.total_invested_inr, total_gold_grams
      from SUM of dg_payments WHERE enrollment_id=? AND status='success'
```

---

## PHASE 3 — CUSTOMER PAGES

### 3.1 `customer/dg_scheme_list.php`
```
PURPOSE: List all active DigiGold schemes. Customer can click "Enroll" or "View My Scheme".

TEMPLATE: Copy HTML wrapper from customer/scheme_list.php (navbar, footer, Bootstrap 5 head).
          Add <link rel="stylesheet" href="../assets/css/digigold.css"> after existing CSS links.

LOGIC:
1. Session::requireCustomer()
2. csrf_input() on any form
3. $schemes = dg_get_active_schemes($conn)
4. For each scheme: $enrollment = dg_get_enrollment($conn, $_SESSION['user_id'], $scheme['id'])
5. $gold_rate = dg_get_current_gold_rate($conn)

UI ELEMENTS:
- Page title: "DigiGold Savings Scheme"
- Info banner: "Save 22k gold from Rs. 100 anytime in 330 days"
- For each scheme card:
  - Scheme name, code
  - Min amount: Rs. 100
  - Period: 330 days
  - Current gold rate: Rs. X/gram (22k)
  - Benefit tiers table (5% → 3.75% → 2% → 0.75%)
  - Button: If enrolled → "View My Scheme" (link to dg_scheme_detail.php?id=ENROLLMENT_ID)
             If not → "Enroll Now" (link to dg_scheme_enroll.php?scheme_id=ID)
- "Why DigiGold?" info section (feature cards: Easy savings, Flexibility, Safety, Real-time tracking)
```

### 3.2 `customer/dg_scheme_enroll.php`
```
PURPOSE: Enrollment form. Customer picks initial deposit amount and confirms.

GET: scheme_id
POST action: enroll

SECURITY:
- Session::requireCustomer()
- CSRF verify on POST
- Validate scheme_id exists and is active
- Validate amount: >= min_amount (100) and <= max_amount (1750000)
- Check: customer NOT already enrolled in this scheme (status='active')

ENROLLMENT LOGIC (POST handler):
1. $scheme = dg_get_scheme_by_id($conn, $scheme_id)  → 404 if not found/inactive
2. $rate = dg_get_current_gold_rate($conn)
3. $enrollment_date = date('Y-m-d')
4. $maturity_date = date('Y-m-d', strtotime("+{$scheme['total_days']} days"))
5. $redemption_deadline = date('Y-m-d', strtotime($maturity_date . " +{$scheme['redemption_window_days']} days"))
6. INSERT INTO dg_enrollments (user_id, scheme_id, enrollment_date, maturity_date, redemption_deadline, status)
7. Store $enrollment_id in session
8. Build CashFree order (reuse existing cashfree_request.php pattern):
   - order_id: 'DG-' . $enrollment_id . '-' . time()
   - amount: $rupee_amount
   - return_url: customer/dg_payment_response.php
9. Redirect to CashFree OR (if manual/demo mode) directly insert dg_payments and redirect to dg_scheme_detail.php

UI:
- Scheme summary card (name, period, benefit tiers)
- Current gold rate display
- Amount input (min=100, step=1)
- Live calculator: "You will get X grams of gold" (JS calculation: amount/rate)
- Benefit tier indicator: show which tier applies today (always tier1 = 5% on day 1)
- Compliance notice: "Savings over Rs. 1.75 Lakhs require PAN"
- Enroll & Pay button
- Terms notice: "Amount paid is non-refundable"
```

### 3.3 `customer/dg_payment.php`
```
PURPOSE: Pay next installment into an existing enrollment.

GET: enrollment_id

SECURITY:
- Session::requireCustomer()
- Verify enrollment belongs to this user
- Check lock-in: if dg_check_lock_in($enrollment) still false (after 30 days), allow redemption — but payment always allowed
- Check scheme not matured

LOGIC:
1. $enrollment = dg_get_enrollment_by_id($conn, $enrollment_id, $user_id)
2. $day_number = dg_calculate_day_number($enrollment['enrollment_date'])
3. $tier = dg_get_benefit_tier($scheme, $day_number)
4. $rate = dg_get_current_gold_rate($conn)
5. On POST: validate amount, build CashFree order with return_url = dg_payment_response.php

UI:
- Enrollment summary: total invested so far, total gold grams, maturity date
- Current day: "Day X of 330"
- Current gold rate: Rs. X/gram
- Today's benefit tier: X% (or "No benefit — last 30 days")
- Amount input
- Live preview: gold grams + benefit grams for this payment
- Pay Now button
```

### 3.4 `customer/dg_payment_response.php`
```
PURPOSE: CashFree callback handler after payment (success/failure).

LOGIC:
1. Verify CashFree signature (reuse existing payment_response.php pattern exactly)
2. On SUCCESS:
   a. $enrollment = fetch from session/GET
   b. $day_number = dg_calculate_day_number($enrollment['enrollment_date'])
   c. $tier = dg_get_benefit_tier($scheme, $day_number)
   d. $grams = dg_calculate_gold_grams($amount, $rate)
   e. $benefit_grams = dg_calculate_benefit_grams($grams, $tier['pct'])
   f. INSERT INTO dg_payments (enrollment_id, user_id, payment_date, day_number, rupee_amount,
      gold_rate_per_gram, gold_grams_credited, benefit_tier, benefit_pct, benefit_grams,
      transaction_id, cashfree_order_id, cashfree_payment_id, status='success')
   g. dg_update_enrollment_totals($conn, $enrollment_id)
   h. Check PAN requirement: if total > 175000 → UPDATE dg_enrollments SET pan_required=1
   i. Check maturity: if day_number >= total_days → UPDATE status='matured'
   j. dg_log_action(...)
   k. Redirect → dg_scheme_detail.php with success flash
3. On FAILURE:
   - Log failed payment
   - Redirect → dg_payment.php with error flash
```

### 3.5 `customer/dg_scheme_detail.php`
```
PURPOSE: Full dashboard for a single enrollment.

GET: id (enrollment_id)

SECURITY:
- Session::requireCustomer()
- Verify enrollment.user_id == $_SESSION['user_id']

DATA TO DISPLAY:
1. Scheme name & code
2. Enrollment date, maturity date, redemption deadline
3. Status badge (active / matured / redeemed)
4. Day counter: "Day X of 330" with progress bar
5. Total invested: Rs. X
6. Total gold saved: X.XXXX grams
7. Benefit gold (shown only after maturity): X.XXXX grams
8. Total gold with benefit: X.XXXX grams
9. Current gold rate (22k)
10. Estimated value: total_grams × current_rate
11. Payment history table (date, amount, grams credited, tier, benefit grams, status)
12. Benefit tier timeline visual (Bootstrap progress/steps)
13. Action buttons:
    - "Make a Payment" → dg_payment.php (disabled if matured/redeemed)
    - "Redeem" → dg_redeem.php (enabled only after lock-in, before redemption deadline)
14. PAN required notice if pan_required=1 and pan_submitted=0
```

### 3.6 `customer/dg_redeem.php`
```
PURPOSE: Redemption request form.

GET: enrollment_id

VALIDATIONS:
- Session::requireCustomer()
- Enrollment belongs to user
- NOT already redeemed
- Lock-in check: dg_check_lock_in() must return false (30 days passed)
- Redemption deadline: dg_check_redemption_deadline() must return false (within 35 days of maturity)

REDEMPTION TYPE:
- If matured (status='matured'): full benefit gold given
- If still active (early exit): no benefit gold, only principal gold

FORM FIELDS:
- Select store (dropdown from dg_stores WHERE is_active=1, grouped by city)
- KYC document type (Aadhaar / PAN / Driving License / Voter ID)
- KYC document number
- Upload scan (file input, server-side validate: JPG/PNG/PDF, max 2MB)
- Declaration checkbox

ON SUBMIT:
1. Validate all fields
2. Upload KYC file to uploads/dg_kyc/ (create dir if not exists, restrict direct web access via .htaccess)
3. INSERT INTO dg_kyc_documents
4. $total = enrollment.total_gold_grams
5. $benefit = 0
   If status='matured': $benefit = dg_calculate_total_benefit_grams($conn, $enrollment_id)
6. $rate = dg_get_current_gold_rate($conn)
7. INSERT INTO dg_redemptions (enrollment_id, user_id, total_gold_grams, benefit_gold_grams,
   total_with_benefit, gold_rate_at_redemption, store_id, kyc_document_type, kyc_document_number,
   status='pending')
8. UPDATE dg_enrollments SET status='redeemed' (or keep as matured until admin approves)
9. dg_log_action(...)
10. Show confirmation page with summary
```

### 3.7 `customer/dg_dashboard_widget.php` (Include Fragment)
```
PURPOSE: Small widget to embed into EXISTING customer/dashboard.php
         WITHOUT modifying existing dashboard structure.

HOW TO EMBED (ONLY ADD — DO NOT RESTRUCTURE EXISTING dashboard.php):
- Add this ONE line into customer/dashboard.php at the bottom of the main content div,
  AFTER all existing content:
  <?php include 'dg_dashboard_widget.php'; ?>

WIDGET CONTENT:
- Section heading: "My DigiGold Savings"
- If no enrollments: "Start your DigiGold journey → Explore Schemes" button
- If enrollments: Summary cards for each (scheme name, gold balance, next action button)
- Link: "View All DigiGold" → dg_my_schemes.php
```

### 3.8 `customer/dg_my_schemes.php`
```
PURPOSE: List all user's DigiGold enrollments (active, matured, redeemed).

LOGIC:
- dg_get_user_enrollments($conn, $user_id)
- Show in tabs: Active | Matured | Redeemed | All

TABLE COLUMNS:
- Scheme Name | Enrolled On | Maturity Date | Invested (INR) | Gold (grams) | Status | Actions
```

---

## PHASE 4 — ADMIN PAGES

### 4.1 `admin/dg_schemes.php`
```
PURPOSE: CRUD for DigiGold scheme templates.

SECURITY:
- Session::requireAdmin()
- CSRF on all POST forms

LIST VIEW:
- DataTables table of dg_schemes
- Columns: ID, Name, Code, Min Amount, Period, Benefit Tiers, Active Customers (COUNT), Status, Actions

ADD SCHEME (Bootstrap Modal):
- Fields: scheme_name, scheme_code (auto-generate suggestion), total_days, min_amount, max_amount,
          tier1..4 days and pcts, no_benefit_start_day, description
- POST action=add → INSERT INTO dg_schemes

EDIT SCHEME (Bootstrap Modal):
- Pre-fill from scheme row
- POST action=edit&id=X → UPDATE dg_schemes
- Validation: If active enrollments exist, prevent changing total_days or benefit tiers
              (show warning: "X customers enrolled — tier changes not allowed")

ARCHIVE SCHEME:
- GET action=archive&id=X
- Check: SELECT COUNT(*) FROM dg_enrollments WHERE scheme_id=? AND status='active'
- If count > 0: show error "Cannot archive — X active customers"
- Else: UPDATE dg_schemes SET status='archived'
```

### 4.2 `admin/dg_gold_rates.php`
```
PURPOSE: Manage daily gold rates.

LIST: DataTables of dg_gold_rates (date, 22k rate, 24k rate, added by)

ADD RATE (Modal):
- Fields: effective_date (default today), rate_22k, rate_24k
- POST → INSERT INTO dg_gold_rates (upsert on effective_date)
- created_by = $_SESSION['user_id']

NOTE: "Today's rate is used for all new payments. Rate cannot be backdated more than 7 days."
```

### 4.3 `admin/dg_enrollments.php`
```
PURPOSE: View and manage all customer DigiGold enrollments.

FILTERS: status, scheme_id, date range, user search

TABLE COLUMNS:
- Customer Name | Email | Scheme | Enrolled On | Maturity | Total Invested | Gold Grams | Status | PAN Required | Actions

ACTIONS:
- View Detail (modal or linked page)
- Add Manual Payment (for cash/offline payments)
- Mark Matured (if date passed but status still 'active')
- View Payments (link to dg_admin_payments.php filtered by enrollment)
```

### 4.4 `admin/dg_payments.php`
```
PURPOSE: View all DigiGold payments.

TABLE: JOIN dg_payments + dg_enrollments + users + dg_schemes
COLUMNS: Date | Customer | Scheme | Day# | Amount | Gold Rate | Grams | Benefit Tier | Benefit Grams | Method | Status | TXN ID

ACTIONS:
- Manual payment entry: POST → INSERT dg_payments (status='success', method='manual')
  → dg_update_enrollment_totals()
- Export CSV
```

### 4.5 `admin/dg_redemptions.php`
```
PURPOSE: Manage redemption requests.

TABLE: dg_redemptions JOIN dg_enrollments JOIN users
COLUMNS: Request Date | Customer | Scheme | Type | Gold Grams | Benefit Grams | Total | Store | KYC | Status | Actions

ACTIONS:
- Approve: UPDATE dg_redemptions SET status='approved' → send email notification
- Complete: UPDATE dg_redemptions SET status='completed', processed_at=NOW()
- Reject: UPDATE status='rejected', admin_notes=? → send email
- View KYC document (secure download via admin/dg_kyc_download.php with session check)
```

### 4.6 `admin/dg_kyc_download.php`
```
PURPOSE: Secure file server for KYC documents (never expose uploads/ directly).

SECURITY:
- Session::requireAdmin()
- SELECT doc_file_path FROM dg_kyc_documents WHERE id=?
- Validate file path starts with allowed uploads/dg_kyc/ directory
- readfile() with correct Content-Type header
- Never allow path traversal (realpath() check)
```

### 4.7 `admin/dg_reports.php`
```
PURPOSE: DigiGold reporting.

REPORTS AVAILABLE:
1. Total gold saved (by scheme, by date range)
2. Total INR invested
3. Customers by enrollment status
4. Upcoming maturities (next 30 days)
5. Redemptions processed
6. Benefit gold issued

EXPORT: CSV button (same pattern as existing admin/reportss.php)
```

### 4.8 Admin Sidebar Link Addition
```
ONLY ADDITION TO EXISTING ADMIN FILE:
In admin/sidebar.php (or whichever file contains admin nav):
ADD this nav group AFTER the existing "Schemes" or "Payments" nav item:

<li class="nav-item">
  <a class="nav-link" href="dg_schemes.php">
    <i class="fas fa-coins"></i> DigiGold Schemes
  </a>
</li>
<li class="nav-item">
  <a class="nav-link" href="dg_gold_rates.php">
    <i class="fas fa-chart-line"></i> Gold Rates
  </a>
</li>
<li class="nav-item">
  <a class="nav-link" href="dg_enrollments.php">
    <i class="fas fa-users"></i> DG Enrollments
  </a>
</li>
<li class="nav-item">
  <a class="nav-link" href="dg_redemptions.php">
    <i class="fas fa-gem"></i> DG Redemptions
  </a>
</li>
<li class="nav-item">
  <a class="nav-link" href="dg_reports.php">
    <i class="fas fa-file-chart-line"></i> DG Reports
  </a>
</li>
```

### Customer Navbar Addition
```
In customer/navbar.php (or equivalent):
ADD after existing scheme nav link:

<li class="nav-item">
  <a class="nav-link" href="dg_scheme_list.php">
    <i class="fas fa-coins"></i> DigiGold
  </a>
</li>
```

---

## PHASE 5 — CSS (New File Only)

**File to create:** `assets/css/digigold.css`

```
PURPOSE: ALL DigiGold visual styling. Uses the existing Bootstrap 5 + custom CSS variable system.
         Never overrides global styles — all selectors scoped to .dg-* classes.

SECTIONS TO IMPLEMENT:

1. Gold color variables (use :root additions — additive only, no override)
   --dg-gold: #C9A84C;
   --dg-gold-light: #F5E6C8;
   --dg-gold-dark: #8B6914;
   --dg-text-on-gold: #1a1a1a;

2. .dg-hero-banner — top banner on scheme list page
   Background: linear-gradient using --dg-gold-dark to --dg-gold

3. .dg-scheme-card — Bootstrap card extension for scheme listing
   Border-top: 3px solid var(--dg-gold)
   Hover: subtle gold shadow

4. .dg-benefit-tier-bar — visual tier progress indicator
   4 colored segments showing 75-day tiers with percentage labels

5. .dg-gold-rate-badge — live gold rate display badge
   Background: var(--dg-gold), rounded pill, pulsing animation

6. .dg-stat-card — summary stat cards (total gold, total invested, etc.)
   Icon area with gold gradient background

7. .dg-progress-circle — day counter circular progress
   CSS-only SVG ring showing "Day X of 330"

8. .dg-payment-history-table — styled table for payment history
   Alternating gold-tinted rows

9. .dg-tier-badge-* — colored badges for tier 1/2/3/4/none
   Tier 1: #2ecc71 (green), Tier 2: #f39c12 (orange), Tier 3: #e67e22, Tier 4: #e74c3c, None: #95a5a6

10. .dg-kyc-upload-zone — file upload drag area

11. .dg-store-select — styled store selection with city grouping

12. .dg-maturity-countdown — countdown display to maturity date

13. Responsive: All .dg-* classes mobile-first, Bootstrap grid used throughout
```

---

## PHASE 6 — JAVASCRIPT

**File to create:** `assets/js/digigold.js`

```
PURPOSE: Client-side helpers for DigiGold pages only.

FUNCTIONS:

1. dgGoldCalculator(amount, rate)
   → Returns: { grams: float, display: string }
   → Called live on amount input change in enroll/payment pages

2. dgBenefitCalculator(grams, tierPct)
   → Returns: { benefitGrams: float, totalGrams: float }

3. dgUpdateLivePreview(amount, rate, tierPct)
   → Updates DOM elements: #dg-preview-grams, #dg-preview-benefit, #dg-preview-total
   → Called on input[name=amount] keyup/change

4. dgInitBenefitTierBar(dayNumber)
   → Animates .dg-benefit-tier-bar to highlight current tier

5. dgCountdown(targetDateStr)
   → Updates #dg-countdown every second (days:hours:mins:secs to maturity)

6. dgInitPaymentHistory()
   → Initialize DataTable on #dg-payment-table with sorting, search

7. dgValidateAmount(min, max)
   → Real-time input validation with Bootstrap feedback classes

8. dgKycUploadValidation()
   → Validate file type (jpg/png/pdf) and size (< 2MB) before submit

USAGE: Include this file ONLY on DigiGold pages:
<script src="../assets/js/digigold.js"></script>
```

---

## PHASE 7 — SECURITY ADDITIONS

### 7.1 `uploads/dg_kyc/.htaccess`
```apache
# Block all direct web access to KYC uploads
Order Deny,Allow
Deny from all
```

### 7.2 CSRF on All DigiGold POST Forms
```
Every POST form must include: <?php echo csrf_input(); ?>
Every POST handler must start with: csrf_verify();
(Reuse existing includes/csrf.php — no changes needed)
```

### 7.3 File Upload Security (in dg_redeem.php)
```php
// Allowed MIME types
$allowed = ['image/jpeg', 'image/png', 'application/pdf'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['kyc_doc']['tmp_name']);
if (!in_array($mime, $allowed)) { die('Invalid file type'); }

// Max size: 2MB
if ($_FILES['kyc_doc']['size'] > 2097152) { die('File too large'); }

// Randomize filename
$ext = pathinfo($_FILES['kyc_doc']['name'], PATHINFO_EXTENSION);
$filename = bin2hex(random_bytes(16)) . '.' . $ext;
$dest = __DIR__ . '/../uploads/dg_kyc/' . $filename;
move_uploaded_file($_FILES['kyc_doc']['tmp_name'], $dest);
```

### 7.4 Input Validation Pattern (All DigiGold PHP)
```php
// Amount
$amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
if (!$amount || $amount < $scheme['min_amount'] || $amount > $scheme['max_amount']) {
    $_SESSION['error'] = 'Invalid amount';
    header('Location: dg_scheme_enroll.php?scheme_id=' . $scheme_id);
    exit;
}

// IDs
$enrollment_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$enrollment_id) { http_response_code(400); die('Invalid request'); }
```

---

## PHASE 8 — CASHFREE INTEGRATION

```
DigiGold payments reuse the EXISTING CashFree integration pattern.

IN dg_scheme_enroll.php and dg_payment.php:
- Build order array identical to existing scheme_pay.php
- Set order_id prefix to 'DG-' to distinguish DigiGold transactions:
  $order_id = 'DG-' . $enrollment_id . '-' . time();
- Set return_url to: APP_URL . '/customer/dg_payment_response.php'
- Pass $enrollment_id in the order metadata / session

IN dg_payment_response.php:
- Copy verification logic from existing payment_response.php
- After verification, run DigiGold-specific DB inserts (dg_payments table)
- Do NOT touch the existing payments table

This ensures:
✓ No change to existing CashFree config
✓ No change to existing payment_response.php
✓ DigiGold payments are tracked separately in dg_payments
```

---

## PHASE 9 — EMAIL NOTIFICATIONS

```
Reuse existing includes/functions.php sendEmail() or PHPMailer wrapper.
DO NOT modify functions.php — just call it from new DigiGold files.

TRIGGER POINTS:

1. Enrollment Confirmed → send to customer
   Subject: "DigiGold Enrollment Confirmed — [Scheme Name]"
   Body: Enrollment date, maturity date, first payment details

2. Payment Success → send to customer
   Subject: "DigiGold Payment Received — Rs. X | X.XXXX grams credited"
   Body: Day number, tier, gold rate, grams, benefit grams (preview)

3. Maturity Alert (run via cron or on-login check)
   → SELECT dg_enrollments WHERE maturity_date = CURDATE() AND status='active'
   → Send: "Your DigiGold scheme has matured! Redeem within 35 days."

4. Redemption Request Submitted → send to customer
   Subject: "Redemption Request Received"

5. Redemption Approved/Completed → send to customer

6. Admin: Redemption Pending → send to admin email (from system_settings)
```

---

## PHASE 10 — CRON JOB (Optional Automation)

**File to create:** `cron/dg_cron.php`
```
Run daily via cron: php /path/to/cron/dg_cron.php

TASKS:
1. Check enrollments where maturity_date <= today AND status='active'
   → UPDATE dg_enrollments SET status='matured'
   → Send maturity email

2. Check enrollments where redemption_deadline < today AND status='matured'
   → Log as expired (optional: notify admin)

3. Check enrollments where pan_required=1 AND pan_submitted=0 AND total_invested > 175000
   → Send PAN reminder email

SECURITY: Add IP/CLI check at top:
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
```

---

## PHASE 11 — FILE CHECKLIST

### New Files to Create (Never Edit Existing):
```
database/
  digigold_migration.sql          ← Run first

includes/
  digigold_helper.php             ← All business logic

customer/
  dg_scheme_list.php
  dg_scheme_enroll.php
  dg_payment.php
  dg_payment_response.php
  dg_scheme_detail.php
  dg_redeem.php
  dg_my_schemes.php
  dg_dashboard_widget.php

admin/
  dg_schemes.php
  dg_gold_rates.php
  dg_enrollments.php
  dg_payments.php
  dg_redemptions.php
  dg_kyc_download.php
  dg_reports.php

assets/css/
  digigold.css

assets/js/
  digigold.js

uploads/
  dg_kyc/
  dg_kyc/.htaccess                ← Blocks direct web access

cron/
  dg_cron.php
```

### Existing Files — ONLY These 3 Lines Added (Minimal Touch):
```
customer/dashboard.php
  → ADD at end of main content: <?php include 'dg_dashboard_widget.php'; ?>

customer/navbar.php (or equivalent nav include)
  → ADD nav item: DigiGold link → dg_scheme_list.php

admin/sidebar.php (or equivalent nav include)
  → ADD nav group: DigiGold Schemes, Gold Rates, DG Enrollments, DG Redemptions, DG Reports
```

---

## PHASE 12 — IMPLEMENTATION ORDER FOR AI AGENT

```
Execute in this exact order:

STEP 1:  Run database/digigold_migration.sql on the MySQL DB
STEP 2:  Create includes/digigold_helper.php (all helper functions)
STEP 3:  Create assets/css/digigold.css
STEP 4:  Create assets/js/digigold.js
STEP 5:  Create customer/dg_scheme_list.php (test listing works)
STEP 6:  Create customer/dg_scheme_enroll.php (test enrollment flow)
STEP 7:  Create customer/dg_payment_response.php (test payment callback)
STEP 8:  Create customer/dg_scheme_detail.php
STEP 9:  Create customer/dg_payment.php
STEP 10: Create customer/dg_redeem.php
STEP 11: Create customer/dg_my_schemes.php
STEP 12: Create customer/dg_dashboard_widget.php
STEP 13: Add widget include to customer/dashboard.php (1 line)
STEP 14: Add nav link to customer navbar (1 line)
STEP 15: Create admin/dg_gold_rates.php
STEP 16: Create admin/dg_schemes.php
STEP 17: Create admin/dg_enrollments.php
STEP 18: Create admin/dg_payments.php
STEP 19: Create admin/dg_redemptions.php
STEP 20: Create admin/dg_kyc_download.php
STEP 21: Create admin/dg_reports.php
STEP 22: Add nav links to admin sidebar (5 lines)
STEP 23: Create uploads/dg_kyc/.htaccess
STEP 24: Create cron/dg_cron.php
STEP 25: Full end-to-end test: enroll → pay → detail → redeem → admin approve
```

---

## PHASE 13 — TESTING CHECKLIST

```
CUSTOMER SIDE:
[ ] Can view DigiGold scheme list without errors
[ ] Can enroll with Rs. 100 minimum
[ ] Cannot enroll twice in same scheme
[ ] Payment creates dg_payments row with correct grams calculation
[ ] Day number calculates correctly (Day 1 on enrollment day)
[ ] Benefit tier shows correctly (5% on days 1-75)
[ ] No benefit shown for payments on day 301+
[ ] Lock-in: Redeem button disabled for first 30 days
[ ] After 330 days: status auto-updates to 'matured'
[ ] Redemption form requires KYC document
[ ] KYC file blocked from direct URL access (uploads/dg_kyc/.htaccess)
[ ] PAN notice appears when total > Rs. 1.75 Lakhs
[ ] Dashboard widget shows DigiGold summary
[ ] All pages use same Bootstrap 5 design as existing site
[ ] digigold.css loaded correctly, no existing styles broken

ADMIN SIDE:
[ ] Can add/edit DigiGold scheme
[ ] Cannot archive scheme with active customers
[ ] Can add daily gold rate
[ ] Can view all enrollments with filters
[ ] Can add manual payment
[ ] Can approve/reject redemptions
[ ] KYC download works (session-protected)
[ ] Reports generate correct totals

SECURITY:
[ ] All POST forms have CSRF token
[ ] Cannot access other user's enrollment by guessing ID
[ ] Admin pages redirect non-admin to login
[ ] Customer pages redirect non-customer to login
[ ] KYC uploads blocked from direct web access
[ ] No SQL injection possible (all prepared statements)
[ ] Amount cannot be set below min or above max

EXISTING SYSTEM:
[ ] Fixed scheme pages unchanged and working
[ ] Existing CSS/styling unchanged
[ ] Existing admin workflows unchanged
[ ] Database: no existing tables modified
```

---

## KEY BUSINESS RULES SUMMARY (For AI Agent Reference)

| Rule | Implementation |
|------|---------------|
| Min save: Rs. 100 | Validate in enroll + payment forms |
| Period: 330 days | `maturity_date = enrollment_date + 330 days` |
| Day 1-75: 5% benefit | `dg_get_benefit_tier()` logic |
| Day 76-150: 3.75% | Same function |
| Day 151-225: 2% | Same function |
| Day 226-300: 0.75% | Same function |
| Day 301-330: 0% benefit | `no_benefit_start_day = 301` |
| Benefit only on maturity redemption | `benefit_gold_grams` credited only in `dg_redemptions` when `type='maturity'` |
| Lock-in: 30 days | `dg_check_lock_in()` blocks redeem form |
| Redemption window: 35 days post-maturity | `redemption_deadline = maturity_date + 35 days` |
| PAN required > Rs. 1.75L | Check in `dg_update_enrollment_totals()` |
| PAN required at redemption > Rs. 2L | Check in `dg_redeem.php` |
| No refunds | Show notice; no refund flow implemented |
| KYC at redemption | Required fields in `dg_redeem.php` |
| Only registered person can redeem | `enrollment.user_id == session user_id` check |

---

*End of DigiGold Implementation Plan — v1.0*
*Project: clientagold | Module: DigiGold (Additive) | Existing: Fixed Scheme (Untouched)*