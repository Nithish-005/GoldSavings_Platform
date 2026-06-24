-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Apr 20, 2026 at 10:34 AM
-- Server version: 11.8.6-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u656083409_chit`
--

-- --------------------------------------------------------

--
-- Table structure for table `customer_schemes`
--

CREATE TABLE `customer_schemes` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `scheme_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `maturity_end_date` date DEFAULT NULL,
  `monthly_amount` decimal(10,2) NOT NULL,
  `tenure_months` int(11) NOT NULL,
  `paid_months` int(11) DEFAULT 0,
  `missed_months` int(11) DEFAULT 0,
  `total_gold_accumulated` decimal(8,3) DEFAULT 0.000,
  `status` enum('active','completed','cancelled','exited') DEFAULT 'active',
  `scheme_status` enum('active','maturity','completed','exited','cancelled') DEFAULT 'active',
  `auto_debit` tinyint(1) DEFAULT 0,
  `next_payment_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_schemes`
--

INSERT INTO `customer_schemes` (`id`, `customer_id`, `scheme_id`, `enrollment_date`, `start_date`, `end_date`, `maturity_end_date`, `monthly_amount`, `tenure_months`, `paid_months`, `missed_months`, `total_gold_accumulated`, `status`, `scheme_status`, `auto_debit`, `next_payment_date`, `created_at`, `updated_at`) VALUES
(25, 17, 9, '2026-01-13', '2026-01-13', NULL, NULL, 5000.00, 7, 2, 0, 0.000, 'active', 'active', 1, '2026-03-13', '2026-01-13 06:36:40', '2026-02-18 08:22:20'),
(26, 23, 9, '2026-01-28', '2026-01-28', NULL, NULL, 5000.00, 7, 0, 0, 0.000, 'active', 'active', 1, '2026-02-28', '2026-01-28 14:20:35', '2026-01-28 14:20:35'),
(27, 17, 6, '2026-01-31', '2026-01-31', NULL, NULL, 1000.00, 12, 2, 0, 0.000, 'active', 'active', 1, '2026-03-31', '2026-01-31 17:44:15', '2026-03-09 04:20:42'),
(28, 25, 9, '2026-01-31', '2026-01-31', NULL, NULL, 5000.00, 7, 1, 0, 0.000, 'active', 'active', 1, '2026-02-28', '2026-01-31 18:22:20', '2026-01-31 18:22:26');

-- --------------------------------------------------------

--
-- Table structure for table `early_exit_requests`
--

CREATE TABLE `early_exit_requests` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `scheme_id` int(11) NOT NULL,
  `customer_scheme_id` int(11) NOT NULL,
  `exit_date` date NOT NULL,
  `total_payments_made` decimal(10,2) DEFAULT NULL,
  `exit_charges` decimal(10,2) DEFAULT NULL,
  `gold_value` decimal(10,2) DEFAULT NULL,
  `refund_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','approved','rejected','processed') DEFAULT 'pending',
  `reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gold_rates`
--

CREATE TABLE `gold_rates` (
  `id` int(11) NOT NULL,
  `gold_24k` decimal(10,2) NOT NULL,
  `gold_22k` decimal(10,2) DEFAULT NULL,
  `silver_rate` decimal(10,2) NOT NULL,
  `making_charges_percent` decimal(5,2) DEFAULT 3.00,
  `gst_percent` decimal(5,2) DEFAULT 3.00,
  `effective_date` date NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gold_rates`
--

INSERT INTO `gold_rates` (`id`, `gold_24k`, `gold_22k`, `silver_rate`, `making_charges_percent`, `gst_percent`, `effective_date`, `updated_by`, `created_at`) VALUES
(1, 6145.00, 12600.00, 257.00, 3.00, 3.00, '2026-01-04', 1, '2026-01-04 06:23:02'),
(2, 0.00, 12680.00, 265.00, 3.00, 3.00, '2026-01-05', 1, '2026-01-05 06:19:50'),
(3, 0.00, 12750.00, 272.00, 3.00, 3.00, '2026-01-08', 1, '2026-01-08 13:12:20'),
(4, 0.00, 12900.00, 275.00, 3.00, 0.00, '2026-01-10', 1, '2026-01-10 04:34:34'),
(5, 0.00, 12900.00, 275.00, 3.00, 0.00, '2026-01-11', 1, '2026-01-11 13:15:10'),
(6, 0.00, 13290.00, 310.00, 3.00, 0.00, '2026-01-15', 1, '2026-01-15 16:34:39'),
(7, 0.00, 13900.00, 340.00, 3.00, 0.00, '2026-01-20', 1, '2026-01-20 16:02:53'),
(8, 0.00, 14200.00, 265.00, 3.00, 0.00, '2026-04-17', 1, '2026-04-17 15:38:03');

-- --------------------------------------------------------

--
-- Table structure for table `missed_payments`
--

CREATE TABLE `missed_payments` (
  `id` int(11) NOT NULL,
  `customer_scheme_id` int(11) NOT NULL,
  `installment_month` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('missed','cleared','pending') DEFAULT 'missed',
  `cleared_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `new_arrivals`
--

CREATE TABLE `new_arrivals` (
  `id` int(11) NOT NULL,
  `gold_item_name` varchar(255) NOT NULL,
  `weight_grams` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `whatsapp_number` varchar(20) NOT NULL,
  `image_paths` text NOT NULL,
  `expiry_days` int(11) DEFAULT 2,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL,
  `status` enum('active','expired') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('payment','scheme','system','alert') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `notification_type`, `is_read`, `created_at`) VALUES
(106, 17, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-13 06:36:40'),
(107, 17, 'Payment Successful', 'Payment of ₹5,150.00 for scheme completed. Transaction ID: TXN2026011371QT86', 'system', 0, '2026-01-13 06:36:44'),
(108, 23, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-28 14:20:35'),
(109, 17, 'Scheme Enrollment', 'You have successfully enrolled in Gold scheme.', 'system', 0, '2026-01-31 17:44:15'),
(110, 17, 'Payment Successful', 'Payment of ₹1,030.00 for scheme completed. Transaction ID: TXN20260131H2FB5Q', 'system', 0, '2026-01-31 17:44:28'),
(111, 25, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-31 18:22:20'),
(112, 25, 'Payment Successful', 'Payment of ₹5,150.00 for scheme completed. Transaction ID: TXN20260131S0DQ8M', 'system', 0, '2026-01-31 18:22:26'),
(113, 17, 'Payment Successful', 'Payment of ₹5,250.00 for scheme completed. Transaction ID: TXN20260218I3C1BQ', 'system', 0, '2026-02-18 08:22:20'),
(114, 17, 'Payment Successful', 'Payment of ₹1,050.00 for scheme completed. Transaction ID: TXN20260309IS5VUR', 'system', 0, '2026-03-09 04:20:42');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `transaction_id` varchar(50) NOT NULL,
  `phonepe_transaction_id` varchar(100) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `scheme_id` int(11) NOT NULL,
  `customer_scheme_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `due_date` date NOT NULL,
  `payment_method` enum('cash','upi','bank_transfer','card','wallet') NOT NULL,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','overdue') DEFAULT 'pending',
  `late_fee` decimal(10,2) DEFAULT 0.00,
  `gst_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `transaction_id`, `phonepe_transaction_id`, `customer_id`, `scheme_id`, `customer_scheme_id`, `amount`, `payment_date`, `due_date`, `payment_method`, `transaction_reference`, `status`, `late_fee`, `gst_amount`, `total_amount`, `notes`, `created_at`) VALUES
(72, 'TXN2026011371QT86', NULL, 17, 9, 25, 5000.00, '2026-01-13', '2026-02-13', 'upi', NULL, 'completed', 0.00, 150.00, 5150.00, NULL, '2026-01-13 06:36:44'),
(73, 'TXN20260131H2FB5Q', NULL, 17, 6, 27, 1000.00, '2026-01-31', '2026-02-28', 'upi', NULL, 'completed', 0.00, 30.00, 1030.00, NULL, '2026-01-31 17:44:28'),
(74, 'TXN20260131S0DQ8M', NULL, 25, 9, 28, 5000.00, '2026-01-31', '2026-02-28', 'upi', NULL, 'completed', 0.00, 150.00, 5150.00, NULL, '2026-01-31 18:22:26'),
(75, 'TXN20260218I3C1BQ', NULL, 17, 9, 25, 5000.00, '2026-02-18', '2026-02-13', 'upi', NULL, 'completed', 100.00, 150.00, 5250.00, NULL, '2026-02-18 08:22:20'),
(76, 'TXN20260309IS5VUR', NULL, 17, 6, 27, 1000.00, '2026-03-09', '2026-02-28', 'upi', NULL, 'completed', 20.00, 30.00, 1050.00, NULL, '2026-03-09 04:20:42');

-- --------------------------------------------------------

--
-- Table structure for table `push_subscriptions`
--

CREATE TABLE `push_subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `endpoint` varchar(500) NOT NULL,
  `p256dh` varchar(255) NOT NULL,
  `auth` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `push_subscriptions`
--

INSERT INTO `push_subscriptions` (`id`, `user_id`, `endpoint`, `p256dh`, `auth`, `created_at`, `updated_at`) VALUES
(13, 17, 'https://fcm.googleapis.com/fcm/send/eEpt10rgtvk:APA91bENJ3CsF5g9tHUJZCjKh2sHIhRHsLg0Xo_jIph5uBoRBCvVzxmp86odrnTJAArISwQfUYWwd9lGFEFmUyxYdseXEPRytlnJChfjeZKHHMpdf5MQYG2EVyY5H6YGeP1zsw0HCiA_', 'BGy2tKGV0e4QgP9xnkaZBqPH6cgGp48FyPnkBfrztOi8EYBFMp4DHoAIk_MfCqNLfWsOUzZB5S0PcnDwXdP8-ak', 'jLpqWX56ocHsB1x8ov95Vg', '2026-01-11 10:34:51', '2026-01-11 10:34:51');

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `report_type` varchar(50) NOT NULL,
  `report_name` varchar(200) NOT NULL,
  `generated_by` int(11) NOT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `parameters` text DEFAULT NULL,
  `generated_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schemes`
--

CREATE TABLE `schemes` (
  `id` int(11) NOT NULL,
  `scheme_code` varchar(20) NOT NULL,
  `scheme_name` varchar(100) NOT NULL,
  `scheme_type` enum('monthly','quarterly','custom','silver') DEFAULT 'monthly',
  `monthly_amount` decimal(10,2) NOT NULL,
  `tenure_months` int(11) NOT NULL,
  `gold_per_month` decimal(8,3) DEFAULT NULL,
  `interest_rate` decimal(5,2) DEFAULT 0.00,
  `max_customers` int(11) DEFAULT 100,
  `description` text DEFAULT NULL,
  `terms` text DEFAULT NULL,
  `status` enum('active','inactive','archived') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schemes`
--

INSERT INTO `schemes` (`id`, `scheme_code`, `scheme_name`, `scheme_type`, `monthly_amount`, `tenure_months`, `gold_per_month`, `interest_rate`, `max_customers`, `description`, `terms`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(6, 'SCHEME-TEHFKN', 'Gold', 'monthly', 1000.00, 12, 0.100, 3.00, 100, 'hi', '5 montly ', 'active', 1, '2026-01-10 07:18:30', '2026-01-10 07:18:54'),
(7, 'SCHEME-TI2K4F', 'scheme2', 'custom', 500.00, 6, 0.000, 2.50, 100, '', '', 'archived', 1, '2026-01-10 07:23:00', '2026-01-10 07:58:10'),
(8, 'SCHEME-1UI0GF', '11111111', 'monthly', 5000.00, 8, 1.200, 2.50, 100, '', '', 'inactive', 1, '2026-01-10 12:36:13', '2026-01-10 17:40:19'),
(9, 'SCHEME-PP8AQQ', '2', 'silver', 5000.00, 7, 1.200, 2.50, 100, '', '', 'active', 1, '2026-01-11 11:32:35', '2026-01-11 11:32:35');

-- --------------------------------------------------------

--
-- Table structure for table `scheme_completion_reports`
--

CREATE TABLE `scheme_completion_reports` (
  `id` int(11) NOT NULL,
  `customer_scheme_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `scheme_id` int(11) NOT NULL,
  `report_number` varchar(50) NOT NULL,
  `report_date` date NOT NULL,
  `generated_by` int(11) NOT NULL,
  `total_amount_paid` decimal(10,2) NOT NULL,
  `total_gold_accumulated` decimal(8,3) NOT NULL,
  `final_gold_value` decimal(10,2) DEFAULT NULL,
  `completion_date` date NOT NULL,
  `pdf_file_path` varchar(500) DEFAULT NULL,
  `customer_signature` text DEFAULT NULL,
  `signed_date` date DEFAULT NULL,
  `status` enum('generated','signed','archived') DEFAULT 'generated',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `signatures`
--

CREATE TABLE `signatures` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `scheme_id` int(11) NOT NULL,
  `purpose` enum('completion','early_exit','gold_delivery','agreement','other') NOT NULL,
  `signature_data` text NOT NULL,
  `signed_by` varchar(100) DEFAULT NULL,
  `signed_at` timestamp NULL DEFAULT current_timestamp(),
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL,
  `ticket_number` varchar(50) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `category` enum('general','technical','billing','scheme','other') DEFAULT 'general',
  `status` enum('open','in_progress','resolved','closed') DEFAULT 'open',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `support_tickets`
--

INSERT INTO `support_tickets` (`id`, `ticket_number`, `customer_id`, `subject`, `message`, `category`, `status`, `priority`, `attachment`, `created_at`, `updated_at`) VALUES
(1, 'TICKET-20260111-AC893T', 17, 'Not working', 'Button is not working', 'technical', 'open', 'high', NULL, '2026-01-11 13:25:05', '2026-01-11 13:26:56');

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `log_type` enum('login','payment','user','scheme','system','error') NOT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`, `updated_at`) VALUES
(1, 'company_name', 'CLINTA DIGI-GOLD', 'string', 'general', 'Company name', '2026-01-04 09:01:52'),
(2, 'payment_reminder_days', '3', 'number', 'payment', 'Days before due date to send reminders', '2026-01-04 06:23:02'),
(3, 'late_payment_grace_period', '7', 'number', 'payment', 'Grace period for late payments', '2026-01-04 06:23:02'),
(4, 'exit_charge_percent', '5', 'number', 'scheme', 'Early exit charges percentage', '2026-01-04 06:23:02'),
(5, 'auto_archive_schemes', 'false', 'boolean', 'scheme', 'Auto archive completed schemes', '2026-04-17 15:37:58'),
(6, 'email_notifications', 'true', 'boolean', 'email', 'Enable email notifications', '2026-01-04 06:23:02'),
(7, 'sms_notifications', 'true', 'boolean', 'sms', 'Enable SMS notifications', '2026-01-04 06:23:02'),
(36, 'auto_update_rates', 'true', 'string', NULL, NULL, '2026-01-05 06:22:43'),
(37, 'auto_update_time', '09:00', 'string', NULL, NULL, '2026-01-05 06:22:43');

-- --------------------------------------------------------

--
-- Table structure for table `ticket_replies`
--

CREATE TABLE `ticket_replies` (
  `id` int(11) NOT NULL,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_type` enum('customer','admin') NOT NULL,
  `message` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_replies`
--

INSERT INTO `ticket_replies` (`id`, `ticket_id`, `user_id`, `user_type`, `message`, `attachment`, `created_at`) VALUES
(1, 1, 1, 'admin', 'hello', NULL, '2026-01-11 13:26:22'),
(2, 1, 17, 'customer', 'Hi', NULL, '2026-01-11 13:26:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_type` enum('admin','customer') DEFAULT 'customer',
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `aadhar_number` varchar(12) DEFAULT NULL,
  `pan_number` varchar(10) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `user_type`, `full_name`, `phone`, `address`, `city`, `pincode`, `aadhar_number`, `pan_number`, `date_of_birth`, `status`, `created_at`, `updated_at`, `reset_token`, `reset_token_expires`) VALUES
(1, 'admin', 'admin@clintadigigold.com', '$2a$10$a6hSpxY7rJ0ulol01cTx.u4nKc/NZQeZWyDcG6P.E8XDWbdbosdr2', 'admin', 'Administrator', '9876543210', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-04 06:23:02', '2026-04-18 06:44:00', NULL, NULL),
(17, 'cust1', 'cust1@exmaple.com', '$2y$10$yyPudM3AZ3qp6061mfNSqOK5y35Z5QI4Be0God.fIkopfs1wUXz.q', 'customer', 'customer', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 09:57:09', '2026-03-09 04:20:30', NULL, NULL),
(18, 'gearhead', 'gearhead4002@gmail.com', '$2y$10$vmvPFJxj10rA3GBVlu8Oge7v3n9zSH2bwD81e18XoOGvGSaslFpdK', 'customer', 'gear', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 13:55:58', '2026-01-11 14:20:57', NULL, NULL),
(19, 'vimal12', 'vml18032005@gmail.com', '$2y$10$0PdXQzbfSQmAwK1CkjgLnuBxEJmrUvL79GGtEDdbv.tj679dPIaBO', 'customer', 'vimal', '8523697412', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 16:15:45', '2026-01-11 16:25:43', NULL, NULL),
(20, 'hoho', 'qwertyuiop@example.com', '$2y$10$j8jqC6OneXVxXgRCVKMv2.rLxz1ESdA1uYRMXcXshIG1yNC59yhp2', 'customer', 'weghjkl', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-13 05:46:35', '2026-01-13 05:46:35', NULL, NULL),
(21, 'helo', 'admin@example.com', '$2y$10$hnlSARNICea60RMd1V/hceA8jrB0tWjLHW2RA82/0flToiJmg0jD2', 'customer', 'hello', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-13 06:05:21', '2026-01-13 06:05:21', NULL, NULL),
(22, 'test123', 'tset@gmail.com', '$2y$10$8b9bm2HROAtdp0GIdTED9uWe5ZbxTFBHiUZ3lClpdFloLM5anWVu6', 'customer', 'test', '896542318', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-28 14:15:09', '2026-01-28 14:15:21', NULL, NULL),
(23, 'testuser123', 'jahaddibreprou-6936@yopmail.com', '$2y$10$RM1L3.LGzKxSOzAPmwG/VOImrWPHTi3GjkovQYtlkJi4fCIRNmk1m', 'customer', 'Test User', '7349673793', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-28 14:19:07', '2026-01-28 14:19:07', NULL, NULL),
(24, 'test2005', 'yasvml260@gmail.com', '$2y$10$YtB.wwijhrBFNhMECZ2/9u1DHdCWDgAy/r9M9x4tWsHp9qbA.EqQC', 'customer', 'Test12', '8825677720', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-30 15:49:43', '2026-01-30 15:49:43', NULL, NULL),
(25, 'cust2', 'cust@exmaple.com', '$2y$10$Am/IDSpbW6myddYt1Og.b.1hae/7IDwe5BHh5D6GhGbcZVDXgqd06', 'customer', 'customer 2', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-31 18:22:13', '2026-04-20 10:34:18', NULL, NULL),
(26, 'Asap', 'iamaravind69@gmail.com', '$2y$10$jaNFm45FxKgYI6YDPLfMZeqHVYfmP.bXwRnJ6CLNhSAzGi9M2a9kW', 'customer', 'Aravind', '9025154967', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-18 05:31:34', '2026-04-18 07:29:29', NULL, NULL),
(30, 'test13', 'admin@swiggy.com', '$2y$10$UIWkQjsJPVqweWXqXJ3TWu0pFZbvX3gSIHjyQM1.GjQ6IuI5pTgbu', 'customer', 'test12', '8903448052', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-18 06:48:38', '2026-04-18 06:54:34', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customer_schemes`
--
ALTER TABLE `customer_schemes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enrollment` (`customer_id`,`scheme_id`),
  ADD KEY `scheme_id` (`scheme_id`),
  ADD KEY `idx_status_paid_months` (`status`,`paid_months`,`tenure_months`);

--
-- Indexes for table `early_exit_requests`
--
ALTER TABLE `early_exit_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `scheme_id` (`scheme_id`),
  ADD KEY `customer_scheme_id` (`customer_scheme_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `gold_rates`
--
ALTER TABLE `gold_rates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `missed_payments`
--
ALTER TABLE `missed_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_scheme_id` (`customer_scheme_id`);

--
-- Indexes for table `new_arrivals`
--
ALTER TABLE `new_arrivals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expires_at` (`expires_at`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `scheme_id` (`scheme_id`),
  ADD KEY `customer_scheme_id` (`customer_scheme_id`),
  ADD KEY `idx_payments_transaction_id` (`transaction_id`),
  ADD KEY `idx_payments_phonepe_transaction_id` (`phonepe_transaction_id`),
  ADD KEY `idx_payments_status` (`status`);

--
-- Indexes for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `endpoint` (`endpoint`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `schemes`
--
ALTER TABLE `schemes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `scheme_code` (`scheme_code`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `scheme_completion_reports`
--
ALTER TABLE `scheme_completion_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `report_number` (`report_number`),
  ADD KEY `customer_scheme_id` (`customer_scheme_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `scheme_id` (`scheme_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `signatures`
--
ALTER TABLE `signatures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `scheme_id` (`scheme_id`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `log_type` (`log_type`),
  ADD KEY `created_at` (`created_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer_schemes`
--
ALTER TABLE `customer_schemes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `early_exit_requests`
--
ALTER TABLE `early_exit_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `gold_rates`
--
ALTER TABLE `gold_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `missed_payments`
--
ALTER TABLE `missed_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `new_arrivals`
--
ALTER TABLE `new_arrivals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `schemes`
--
ALTER TABLE `schemes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `scheme_completion_reports`
--
ALTER TABLE `scheme_completion_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `signatures`
--
ALTER TABLE `signatures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_schemes`
--
ALTER TABLE `customer_schemes`
  ADD CONSTRAINT `customer_schemes_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `customer_schemes_ibfk_2` FOREIGN KEY (`scheme_id`) REFERENCES `schemes` (`id`);

--
-- Constraints for table `early_exit_requests`
--
ALTER TABLE `early_exit_requests`
  ADD CONSTRAINT `early_exit_requests_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `early_exit_requests_ibfk_2` FOREIGN KEY (`scheme_id`) REFERENCES `schemes` (`id`),
  ADD CONSTRAINT `early_exit_requests_ibfk_3` FOREIGN KEY (`customer_scheme_id`) REFERENCES `customer_schemes` (`id`),
  ADD CONSTRAINT `early_exit_requests_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `gold_rates`
--
ALTER TABLE `gold_rates`
  ADD CONSTRAINT `gold_rates_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `missed_payments`
--
ALTER TABLE `missed_payments`
  ADD CONSTRAINT `missed_payments_ibfk_1` FOREIGN KEY (`customer_scheme_id`) REFERENCES `customer_schemes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`scheme_id`) REFERENCES `schemes` (`id`),
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`customer_scheme_id`) REFERENCES `customer_schemes` (`id`);

--
-- Constraints for table `push_subscriptions`
--
ALTER TABLE `push_subscriptions`
  ADD CONSTRAINT `push_subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `schemes`
--
ALTER TABLE `schemes`
  ADD CONSTRAINT `schemes_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `scheme_completion_reports`
--
ALTER TABLE `scheme_completion_reports`
  ADD CONSTRAINT `scheme_completion_reports_ibfk_1` FOREIGN KEY (`customer_scheme_id`) REFERENCES `customer_schemes` (`id`),
  ADD CONSTRAINT `scheme_completion_reports_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `scheme_completion_reports_ibfk_3` FOREIGN KEY (`scheme_id`) REFERENCES `schemes` (`id`),
  ADD CONSTRAINT `scheme_completion_reports_ibfk_4` FOREIGN KEY (`generated_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `signatures`
--
ALTER TABLE `signatures`
  ADD CONSTRAINT `signatures_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `signatures_ibfk_2` FOREIGN KEY (`scheme_id`) REFERENCES `schemes` (`id`);

--
-- Constraints for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD CONSTRAINT `system_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD CONSTRAINT `ticket_replies_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
