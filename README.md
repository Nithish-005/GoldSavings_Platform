# DigiGold — Thanga Roja Jewellers

**Digital gold savings platform** allowing customers to invest in gold‑backed schemes with daily benefit tiers, maturity tracking, and email notifications.

---

## ✨ Tech Stack

- **Backend:** PHP 8+ (vanilla, no framework) 
- **Database:** MySQL (PDO with prepared statements) 
- **Email:** PHPMailer via SMTP 
- **Auth:** Session‑based with CSRF protection 
- **Frontend:** Bootstrap 5, Font Awesome 6, Google Fonts (Playfair Display + Inter) 

---

## 📦 Prerequisites

- PHP 8.0+ (with `pdo_mysql`, `openssl`, `mbstring` extensions) 
- MySQL 5.7+ 
- Composer 
- Apache / Nginx (or XAMPP/WAMP for local dev) 

---

## 🚀 Setup

1. **Clone / download**
   ```bash
   git clone <repo-url>
   cd clientagold
   ```
2. **Install dependencies**
   ```bash
   composer install
   ```
3. **Environment variables**
   ```bash
   cp .env.example .env
   # Edit .env with your DB, CashFree, and SMTP credentials
   ```
   The required variables are listed below.
4. **Database migration**
   ```bash
   mysql -u <user> -p <database_name> < database/digigold_migration.sql
   ```
   or import `database/digigold_migration.sql` via phpMyAdmin.
5. **Web server configuration**
   - Point your document root to the project folder (e.g., `htdocs/clientagold` for XAMPP). 
   - Ensure `mod_rewrite`/`AllowOverride All` is enabled if you want clean URLs.

---

## 🔑 Environment Variables

| Variable | Description |
|---|---|
| `DB_HOST` | MySQL host |
| `DB_PORT` | MySQL port |
| `DB_USER` | MySQL username |
| `DB_PASS` | MySQL password |
| `DB_NAME` | Database name |
| `CASHFREE_APP_ID` | CashFree application ID |
| `CASHFREE_SECRET_KEY` | CashFree secret key |
| `SMTP_HOST` | SMTP server hostname |
| `SMTP_PORT` | SMTP server port |
| `SMTP_USERNAME` | SMTP auth username |
| `SMTP_PASSWORD` | SMTP auth password |
| `SMTP_SECURE` | TLS/SSL method (`tls` or `ssl`) |
| `SMTP_FROM_EMAIL` | Sender address |
| `APP_URL` | Base URL of the app (e.g., `http://localhost/clientagold`) |
| `APP_ENV` | `development` or `production` |

---

## 🗂️ Project Structure

```
clientagold/
├── admin/                     # Admin panel pages
├── api/                       # Public API endpoints
│   ├── auth_guard.php
│   ├── get_gold_rate.php
│   └── ...
├── cron/                      # Scheduled jobs
│   └── dg_cron.php
├── customer/                  # Customer‑facing UI
│   ├── dashboard.php
│   ├── dg_scheme_list.php
│   ├── dg_scheme_enroll.php
│   ├── dg_payment.php
│   └── ...
├── database/                  # Migration script
│   └── digigold_migration.sql
├── includes/                  # Core logic & helpers
│   ├── config.php
│   ├── auth.php
│   ├── session.php
│   ├── csrf.php
│   ├── digigold_helper.php
│   └── email.php
├── assets/
│   ├── css/digigold.css       # DigiGold‑specific styles
│   └── js/digigold.js
├── tests/                     # PHPUnit tests
│   ├── Unit/
│   └── Integration/
├── vendor/                    # Composer packages
├── .env.example               # Example env file
├── composer.json
├── phpunit.xml
└── README.md                  # ← **this file**
```

---

## 📊 Database Schema (summary)

| Table | Purpose |
|---|---|
| `dg_gold_rates` | Historical gold rates (22k & 24k) with effective date |
| `dg_schemes` | Scheme definitions, benefit tiers, limits |
| `dg_enrollments` | Customer enrollment per scheme, totals, PAN flag |
| `dg_payments` | Individual installments, credited grams, benefit tier |
| `dg_redemptions` | Redemption requests (maturity / early) |
| `dg_kyc_documents` | Uploaded PAN/Aadhaar etc. for verification |
| `dg_stores` | Physical store locations for redemption |
| `dg_audit_log` | System‑wide audit trail for admin/customer actions |

*All tables are prefixed with `dg_` to avoid collisions with existing tables.*

---

## 🏗️ Architecture Overview

```mermaid
flowchart LR
    subgraph UI[Presentation Layer]
        A1[Customer pages] -->|POST/GET| B1[Auth / CSRF]
        A2[Admin pages] -->|POST/GET| B1
    end
    subgraph Business[Business Logic]
        B1 --> C1[digigold_helper.php]
        C1 --> D1[MySQL (PDO)]
        C1 --> E1[EmailService (PHPMailer)]
        C1 --> F1[CashFree SDK]
    end
    subgraph Data[Data Layer]
        D1 --> G1[dg_* tables]
    end
    subgraph Jobs[Cron]
        H1[dg_cron.php] --> D1
    end
    UI --> Business
    Business --> Data
    Jobs --> Business
```

---

## 📡 API Endpoints (quick reference)

| Method | Endpoint | Description |
|---|---|---|
| `GET` | `/api/get_gold_rate.php` | Returns latest 22k gold rate and effective date |
| `POST` | `/api/process_gold_investment.php` | Handles payment callback from CashFree, records installment |
| `GET` | `/api/notifications.php` | Retrieves unread notifications for the logged‑in user |
| `POST` | `/api/check-subscription.php` | Validates a customer's CashFree subscription status |
| *(others…)* | See the `api/` folder for full list |

All API files include `auth_guard.php` which ensures the user is authenticated via session.

---

## ⏰ Cron Jobs

The daily job `cron/dg_cron.php` performs:
- **Maturity check** – marks enrollments as `matured` when the maturity date is reached.
- **Email alerts** – sends maturity and PAN reminder emails.
- **Redemption deadline enforcement** – flags overdue redemptions.

Add to your scheduler:
```bash
# Linux (crontab -e)
0 0 * * * php /path/to/clientagold/cron/dg_cron.php

# Windows Task Scheduler
php C:\path\to\clientagold\cron\dg_cron.php
```
---

## 📧 Email Notifications

`includes/email.php` defines `EmailService` with the following templates:
- **Welcome Email** – sent after account creation.
- **Payment Received** – receipt with transaction ID and amount.
- **Payment Pending** – informs the user the payment is under review.
- **Redemption Confirmation** – (added later) informs about successful gold redemption.

All emails are sent via PHPMailer using the SMTP settings from `.env`.

---

## 🧪 Testing

The test suite uses an **in‑memory SQLite** database, so no live MySQL connection is required.
```bash
# Run all tests
vendor/bin/phpunit

# Unit tests only
vendor/bin/phpunit --testsuite Unit

# Integration tests only
vendor/bin/phpunit --testsuite Integration

# With coverage (requires Xdebug)
vendor/bin/phpunit --coverage-text
```

---

## 🔐 Security Features

- **CSRF tokens** on every POST form (`includes/csrf.php`).
- **Prepared statements** for all DB interactions – no raw SQL concatenation.
- **Rate limiting** on enrollment and payment endpoints (max 5 attempts / 5 min).
- **Session hardening** (`includes/session_config.php`).
- **Secrets** are stored only in `.env`; never committed to source.
- **Audit log** (`dg_audit_log`) records admin and customer actions.

---

## 🤝 Contributing

1. Fork the repository.
2. Create a feature branch: `git checkout -b feature/your-feature`.
3. Write or update tests for your change.
4. Ensure all tests pass: `vendor/bin/phpunit`.
5. Commit with a clear message.
6. Open a Pull Request.

---

## 📄 License

*Specify the license here (e.g., MIT).*

---

## 📞 Contact / Support

- Open an issue on the repository for bugs or feature requests.
- For security concerns, email `security@thangarojajewellers.com`.

---

*Happy coding and welcome to the DigiGold ecosystem!*