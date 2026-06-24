# 💰 AurumSave

> Enterprise Digital Gold Savings & Investment Management Platform

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge\&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge\&logo=mysql)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5-7952B3?style=for-the-badge\&logo=bootstrap)
![Security](https://img.shields.io/badge/Security-CSRF%20Protected-success?style=for-the-badge)
![Status](https://img.shields.io/badge/Status-Production%20Ready-brightgreen?style=for-the-badge)

AurumSave is a modern digital gold investment platform that enables customers to invest in gold-backed savings schemes, track maturity progress, manage installments, receive automated notifications, and redeem accumulated gold through an intuitive self-service portal.

Designed for jewellery businesses, financial institutions, and digital gold providers seeking a scalable and secure investment management solution.

---

## ✨ Features

### 👤 Customer Portal

* Digital Gold Investment Enrollment
* Gold Savings Scheme Management
* Installment Tracking
* Maturity Progress Monitoring
* Gold Rate Tracking
* Investment History
* Redemption Requests
* Email Notifications
* KYC Management
* Multi-Device Access

### ⚙️ Administration Dashboard

* Customer Management
* Scheme Configuration
* Gold Rate Management
* Investment Monitoring
* Redemption Processing
* KYC Verification
* Audit Logs
* Reporting Dashboard
* Notification Management

### 📈 Investment Engine

* Daily Gold Rate Tracking
* Benefit Tier Calculation
* Automatic Maturity Tracking
* Installment Management
* Reward Computation
* Redemption Workflow

---

## 🚀 Why AurumSave?

Traditional gold savings schemes are often managed manually, resulting in operational overhead and limited transparency.

AurumSave digitizes the entire lifecycle:

* Customer Enrollment
* Installment Collection
* Gold Rate Calculation
* Benefit Management
* Maturity Processing
* Redemption Handling

All through a centralized platform.

---

## 🏗️ Architecture

```text
Customer Portal
       │
       ▼
Authentication Layer
       │
       ▼
Business Logic Engine
       │
 ┌─────┴─────┐
 ▼           ▼
Database   Email Service
       │
       ▼
Cron Automation
```

---

## 🛠️ Technology Stack

### Backend

* PHP 8+
* PDO
* MySQL

### Frontend

* Bootstrap 5
* JavaScript
* HTML5
* CSS3

### Integrations

* PHPMailer
* SMTP
* Payment Gateway Integration
* Scheduled Cron Jobs

### Security

* CSRF Protection
* Session Security
* Prepared Statements
* Input Validation

---

## 📂 Project Structure

```text
aurumsave/
│
├── admin/
├── api/
├── customer/
├── cron/
├── includes/
├── database/
├── tests/
├── vendor/
├── assets/
│
├── composer.json
├── phpunit.xml
├── .env.example
└── README.md
```

---

## 🔥 Core Modules

### Gold Savings Schemes

Supports:

* Fixed-Term Plans
* Benefit-Based Plans
* Daily Savings Models
* Flexible Contribution Plans

### Investment Tracking

Track:

* Total Deposits
* Gold Accumulation
* Installments Paid
* Pending Payments
* Maturity Progress

### KYC Verification

Manage:

* PAN Verification
* Aadhaar Verification
* Document Uploads
* Approval Workflows

### Redemption Management

* Gold Redemption Requests
* Maturity Claims
* Early Closure Requests
* Store Collection Tracking

---

## 📡 API Services

| Endpoint                           | Purpose                 |
| ---------------------------------- | ----------------------- |
| `/api/get_gold_rate.php`           | Latest Gold Rates       |
| `/api/process_gold_investment.php` | Investment Processing   |
| `/api/notifications.php`           | Customer Notifications  |
| `/api/check-subscription.php`      | Subscription Validation |

REST-style APIs power all customer interactions.

---

## 📊 Database Design

Core Tables:

| Table            |
| ---------------- |
| dg_gold_rates    |
| dg_schemes       |
| dg_enrollments   |
| dg_payments      |
| dg_redemptions   |
| dg_kyc_documents |
| dg_stores        |
| dg_audit_log     |

Designed with scalability and auditability in mind.

---

## ⏰ Automation Engine

Scheduled background jobs handle:

* Maturity Detection
* Benefit Calculation
* Payment Reminders
* Redemption Monitoring
* Email Notifications

This minimizes manual intervention and ensures operational consistency.

---

## 📧 Notification System

Automated email workflows include:

* Welcome Emails
* Payment Confirmations
* Payment Reminders
* Maturity Alerts
* Redemption Updates
* Account Notifications

Powered through SMTP and PHPMailer.

---

## 🔐 Security Features

### Authentication

* Session-Based Login
* Secure Logout
* Access Control

### Data Protection

* CSRF Protection
* SQL Injection Prevention
* Input Sanitization
* Secure Environment Variables

### Compliance

* Audit Logging
* KYC Document Tracking
* Transaction History Recording

---

## 🧪 Testing

Supports:

* Unit Testing
* Integration Testing
* Automated Validation
* Coverage Reporting

```bash
vendor/bin/phpunit
```

---

## 🌐 Deployment

Compatible with:

* Shared Hosting
* VPS Servers
* Dedicated Servers
* Cloud Infrastructure

Environment configuration handled through `.env`.

---

## 📈 Roadmap

* [ ] Mobile Application
* [ ] Multi-Branch Support
* [ ] Multi-Tenant Architecture
* [ ] Investment Analytics Dashboard
* [ ] SMS Notifications
* [ ] WhatsApp Integration
* [ ] PDF Statements
* [ ] Customer Referral Program
* [ ] AI Investment Insights

---

## 🤝 Contributing

Contributions are welcome.

```bash
git checkout -b feature/new-feature
git commit -m "Add new feature"
git push origin feature/new-feature
```

Create a Pull Request describing your changes.

---

## 📄 License

MIT License

See the LICENSE file for details.

---

## ⭐ Highlights

* Digital Gold Investment Platform
* Secure Customer Portal
* Automated Maturity Tracking
* Gold Rate Management
* KYC Verification
* Email Automation
* Payment Gateway Ready
* Production Ready Architecture

---

<div align="center">

### 💰 AurumSave

Digital Gold Savings Platform for Modern Jewellery Businesses

Built with PHP • MySQL • Bootstrap

⭐ Star this repository if you found it useful

</div>
