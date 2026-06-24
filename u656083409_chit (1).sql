-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 24, 2026 at 12:20 PM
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
(25, 17, 9, '2026-01-13', '2026-01-13', NULL, NULL, 5000.00, 7, 2, 0, 0.000, 'active', 'active', 1, '2026-03-13', '2026-01-13 01:06:40', '2026-02-18 02:52:20'),
(26, 23, 9, '2026-01-28', '2026-01-28', NULL, NULL, 5000.00, 7, 0, 0, 0.000, 'active', 'active', 1, '2026-02-28', '2026-01-28 08:50:35', '2026-01-28 08:50:35'),
(27, 17, 6, '2026-01-31', '2026-01-31', NULL, NULL, 1000.00, 12, 2, 0, 0.000, 'active', 'active', 1, '2026-03-31', '2026-01-31 12:14:15', '2026-03-08 22:50:42'),
(28, 25, 9, '2026-01-31', '2026-01-31', NULL, NULL, 5000.00, 7, 1, 0, 0.000, 'active', 'active', 1, '2026-02-28', '2026-01-31 12:52:20', '2026-01-31 12:52:26'),
(29, 30, 9, '2026-05-09', '2026-05-09', NULL, NULL, 5000.00, 7, 0, 0, 0.000, 'active', 'active', 1, '2026-06-09', '2026-05-09 06:27:57', '2026-05-09 06:27:57');

-- --------------------------------------------------------

--
-- Table structure for table `dg_audit_log`
--

CREATE TABLE `dg_audit_log` (
  `id` int(10) UNSIGNED NOT NULL,
  `actor_id` int(10) UNSIGNED NOT NULL COMMENT 'users.id',
  `actor_type` enum('admin','customer') NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_table` varchar(60) DEFAULT NULL,
  `target_id` int(10) UNSIGNED DEFAULT NULL,
  `details` text DEFAULT NULL COMMENT 'JSON or plain description',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_audit_log`
--

INSERT INTO `dg_audit_log` (`id`, `actor_id`, `actor_type`, `action`, `target_table`, `target_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 17, 'customer', 'payment_made', 'dg_payments', 1, 'Amount: Rs. 200', '::1', '2026-04-24 04:49:48'),
(2, 17, 'customer', 'payment_made', 'dg_payments', 1, 'Amount: Rs. 200', '::1', '2026-04-24 05:00:03'),
(3, 33, 'customer', 'payment_made', 'dg_payments', 2, 'Amount: Rs. 500', '::1', '2026-04-25 17:13:04'),
(4, 33, 'customer', 'payment_made', 'dg_payments', 2, 'Amount: Rs. 500', '::1', '2026-04-25 17:47:16'),
(5, 33, 'customer', 'payment_made', 'dg_payments', 2, 'Amount: Rs. 1000000000', '::1', '2026-04-26 07:36:18'),
(6, 1, 'admin', 'manual_payment_added', 'dg_payments', 2, 'Amount: Rs. 100', '::1', '2026-04-26 14:48:47'),
(7, 33, 'customer', 'payment_made', 'dg_payments', 3, 'Amount: Rs. 496', '::1', '2026-04-26 15:18:03'),
(8, 26, 'customer', 'payment_made', 'dg_payments', 4, 'Amount: Rs. 100', '2409:4072:2dc1:4af2:acc0:9402:3910:8e95', '2026-04-30 04:39:48'),
(9, 26, 'customer', 'payment_made', 'dg_payments', 4, 'Amount: Rs. 500', '2401:4900:8824:21bb:f130:ec35:6c88:5c86', '2026-05-07 16:15:41');

-- --------------------------------------------------------

--
-- Table structure for table `dg_enrollments`
--

CREATE TABLE `dg_enrollments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL COMMENT 'FK ÔåÆ users.id',
  `scheme_id` int(10) UNSIGNED NOT NULL COMMENT 'FK ÔåÆ dg_schemes.id',
  `enrollment_date` date NOT NULL,
  `maturity_date` date NOT NULL COMMENT 'enrollment_date + total_days',
  `redemption_deadline` date NOT NULL COMMENT 'maturity_date + redemption_window_days',
  `status` enum('active','matured','redeemed','early_exit') NOT NULL DEFAULT 'active',
  `total_invested_inr` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_gold_grams` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `benefit_gold_grams` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `pan_required` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 if total_invested > 175000',
  `pan_submitted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_enrollments`
--

INSERT INTO `dg_enrollments` (`id`, `user_id`, `scheme_id`, `enrollment_date`, `maturity_date`, `redemption_deadline`, `status`, `total_invested_inr`, `total_gold_grams`, `benefit_gold_grams`, `pan_required`, `pan_submitted`, `created_at`, `updated_at`) VALUES
(1, 17, 1, '2026-04-24', '2027-03-20', '2027-04-24', 'active', 400.00, 0.076924, 0.003846, 0, 0, '2026-04-24 04:43:13', '2026-04-24 05:00:03'),
(2, 33, 1, '2026-04-25', '2027-03-21', '2027-04-25', 'active', 1000001100.00, 192307.903847, 9615.395193, 1, 0, '2026-04-25 17:12:39', '2026-04-26 14:48:47'),
(3, 33, 2, '2026-04-26', '2026-04-27', '2026-06-01', 'active', 496.00, 0.095385, 0.004769, 0, 0, '2026-04-26 15:03:33', '2026-04-26 15:18:03'),
(4, 26, 1, '2026-04-30', '2027-03-26', '2027-04-30', 'active', 600.00, 0.115385, 0.005770, 0, 0, '2026-04-30 04:35:16', '2026-05-07 16:15:41'),
(5, 26, 2, '2026-05-08', '2026-05-09', '2026-06-13', 'active', 0.00, 0.000000, 0.000000, 0, 0, '2026-05-08 05:39:28', '2026-05-08 05:39:28');

-- --------------------------------------------------------

--
-- Table structure for table `dg_gold_rates`
--

CREATE TABLE `dg_gold_rates` (
  `id` int(10) UNSIGNED NOT NULL,
  `rate_22k` decimal(10,2) NOT NULL COMMENT 'Rate per gram for 22k gold',
  `rate_24k` decimal(10,2) NOT NULL,
  `effective_date` date NOT NULL,
  `created_by` int(10) UNSIGNED NOT NULL COMMENT 'FK ÔåÆ users.id (admin)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_gold_rates`
--

INSERT INTO `dg_gold_rates` (`id`, `rate_22k`, `rate_24k`, `effective_date`, `created_by`, `created_at`) VALUES
(1, 5200.00, 5600.00, '2026-04-24', 1, '2026-04-24 03:55:41');

-- --------------------------------------------------------

--
-- Table structure for table `dg_kyc_documents`
--

CREATE TABLE `dg_kyc_documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `enrollment_id` int(10) UNSIGNED DEFAULT NULL,
  `doc_type` enum('pan','aadhaar','driving_license','voter_id') NOT NULL,
  `doc_number` varchar(50) NOT NULL,
  `doc_file_path` varchar(255) DEFAULT NULL COMMENT 'Server path to uploaded scan',
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `verified_by` int(10) UNSIGNED DEFAULT NULL COMMENT 'FK ÔåÆ users.id (admin)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dg_payments`
--

CREATE TABLE `dg_payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `enrollment_id` int(10) UNSIGNED NOT NULL COMMENT 'FK ÔåÆ dg_enrollments.id',
  `user_id` int(10) UNSIGNED NOT NULL,
  `payment_date` date NOT NULL,
  `day_number` smallint(5) UNSIGNED NOT NULL COMMENT 'Day of scheme on which payment was made (1ÔÇô330)',
  `rupee_amount` decimal(12,2) NOT NULL,
  `gold_rate_per_gram` decimal(10,2) NOT NULL COMMENT 'Rate at time of payment',
  `gold_grams_credited` decimal(12,6) NOT NULL COMMENT 'rupee_amount / gold_rate_per_gram',
  `benefit_tier` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '1=tier1,2=tier2,3=tier3,4=tier4,0=no benefit',
  `benefit_pct` decimal(5,2) NOT NULL DEFAULT 0.00,
  `benefit_grams` decimal(12,6) NOT NULL DEFAULT 0.000000 COMMENT 'Credited only on maturity redemption',
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_method` enum('online','manual') NOT NULL DEFAULT 'online',
  `cashfree_order_id` varchar(100) DEFAULT NULL,
  `cashfree_payment_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','success','failed') NOT NULL DEFAULT 'pending',
  `gst_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_payments`
--

INSERT INTO `dg_payments` (`id`, `enrollment_id`, `user_id`, `payment_date`, `day_number`, `rupee_amount`, `gold_rate_per_gram`, `gold_grams_credited`, `benefit_tier`, `benefit_pct`, `benefit_grams`, `transaction_id`, `payment_method`, `cashfree_order_id`, `cashfree_payment_id`, `status`, `gst_amount`, `created_at`) VALUES
(1, 1, 17, '2026-04-24', 1, 200.00, 5200.00, 0.038462, 1, 5.00, 0.001923, 'DG-1-1777006188', 'online', NULL, NULL, 'success', 0.00, '2026-04-24 04:49:48'),
(2, 1, 17, '2026-04-24', 1, 200.00, 5200.00, 0.038462, 1, 5.00, 0.001923, 'DG-1-1777006803', 'online', NULL, NULL, 'success', 0.00, '2026-04-24 05:00:03'),
(3, 2, 33, '2026-04-25', 1, 500.00, 5200.00, 0.096154, 1, 5.00, 0.004808, 'DG-2-1777137184', 'online', NULL, NULL, 'success', 0.00, '2026-04-25 17:13:04'),
(4, 2, 33, '2026-04-25', 1, 500.00, 5200.00, 0.096154, 1, 5.00, 0.004808, 'DG-2-1777139236', 'online', NULL, NULL, 'success', 0.00, '2026-04-25 17:47:16'),
(5, 2, 33, '2026-04-26', 2, 1000000000.00, 5200.00, 192307.692308, 1, 5.00, 9615.384615, 'DG-2-1777188978', 'online', NULL, NULL, 'success', 0.00, '2026-04-26 07:36:18'),
(6, 2, 33, '2026-04-26', 2, 100.00, 5200.00, 0.019231, 1, 5.00, 0.000962, 'DG-MANUAL-1777214927', 'manual', NULL, NULL, 'success', 0.00, '2026-04-26 14:48:47'),
(7, 3, 33, '2026-04-26', 1, 496.00, 5200.00, 0.095385, 1, 5.00, 0.004769, 'DG-3-1777216683', 'online', NULL, NULL, 'success', 0.00, '2026-04-26 15:18:03'),
(8, 4, 26, '2026-04-30', 1, 100.00, 5200.00, 0.019231, 1, 5.00, 0.000962, 'DG-4-1777523988', 'online', NULL, NULL, 'success', 0.00, '2026-04-30 04:39:48'),
(9, 4, 26, '2026-05-07', 8, 500.00, 5200.00, 0.096154, 1, 5.00, 0.004808, 'DG-4-1778170541', 'online', NULL, NULL, 'success', 0.00, '2026-05-07 16:15:41');

-- --------------------------------------------------------

--
-- Table structure for table `dg_redemptions`
--

CREATE TABLE `dg_redemptions` (
  `id` int(10) UNSIGNED NOT NULL,
  `enrollment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `request_date` date NOT NULL,
  `redemption_type` enum('maturity','early') NOT NULL DEFAULT 'maturity',
  `gold_rate_at_redemption` decimal(10,2) NOT NULL,
  `total_gold_grams` decimal(12,6) NOT NULL,
  `benefit_gold_grams` decimal(12,6) NOT NULL DEFAULT 0.000000,
  `total_with_benefit` decimal(12,6) NOT NULL,
  `store_id` int(10) UNSIGNED DEFAULT NULL COMMENT 'Thangamayil store chosen',
  `kyc_document_type` enum('aadhaar','pan','driving_license','voter_id') DEFAULT NULL,
  `kyc_document_number` varchar(50) DEFAULT NULL,
  `status` enum('pending','approved','completed','rejected') NOT NULL DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_redemptions`
--

INSERT INTO `dg_redemptions` (`id`, `enrollment_id`, `user_id`, `request_date`, `redemption_type`, `gold_rate_at_redemption`, `total_gold_grams`, `benefit_gold_grams`, `total_with_benefit`, `store_id`, `kyc_document_type`, `kyc_document_number`, `status`, `admin_notes`, `processed_at`, `created_at`) VALUES
(1, 3, 33, '2026-04-26', 'early', 5200.00, 0.095385, 0.004769, 0.100154, 1, 'aadhaar', '1234567890', 'pending', 'Test redemption', NULL, '2026-04-26 16:25:45');

-- --------------------------------------------------------

--
-- Table structure for table `dg_schemes`
--

CREATE TABLE `dg_schemes` (
  `id` int(10) UNSIGNED NOT NULL,
  `scheme_name` varchar(120) NOT NULL,
  `scheme_code` varchar(30) NOT NULL,
  `total_days` smallint(5) UNSIGNED NOT NULL DEFAULT 330,
  `min_amount` decimal(12,2) NOT NULL DEFAULT 100.00,
  `max_amount` decimal(12,2) NOT NULL DEFAULT 1750000.00,
  `lock_in_days` smallint(5) UNSIGNED NOT NULL DEFAULT 30,
  `redemption_window_days` smallint(5) UNSIGNED NOT NULL DEFAULT 35 COMMENT 'Days after maturity within which redemption must happen',
  `tier1_days` smallint(5) UNSIGNED NOT NULL DEFAULT 75,
  `tier1_benefit_pct` decimal(5,2) NOT NULL DEFAULT 5.00,
  `tier2_days` smallint(5) UNSIGNED NOT NULL DEFAULT 75,
  `tier2_benefit_pct` decimal(5,2) NOT NULL DEFAULT 3.75,
  `tier3_days` smallint(5) UNSIGNED NOT NULL DEFAULT 75,
  `tier3_benefit_pct` decimal(5,2) NOT NULL DEFAULT 2.00,
  `tier4_days` smallint(5) UNSIGNED NOT NULL DEFAULT 75,
  `tier4_benefit_pct` decimal(5,2) NOT NULL DEFAULT 0.75,
  `no_benefit_start_day` smallint(5) UNSIGNED NOT NULL DEFAULT 301 COMMENT 'Payments on day >= this get 0% benefit',
  `status` enum('active','archived') NOT NULL DEFAULT 'active',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_schemes`
--

INSERT INTO `dg_schemes` (`id`, `scheme_name`, `scheme_code`, `total_days`, `min_amount`, `max_amount`, `lock_in_days`, `redemption_window_days`, `tier1_days`, `tier1_benefit_pct`, `tier2_days`, `tier2_benefit_pct`, `tier3_days`, `tier3_benefit_pct`, `tier4_days`, `tier4_benefit_pct`, `no_benefit_start_day`, `status`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Thangamayil DigiGold', 'TDGOLD-001', 330, 100.00, 1750000.00, 30, 35, 75, 5.00, 75, 3.75, 75, 2.00, 75, 0.75, 301, 'active', 'Save 22k gold digitally. Save any amount above Rs.100 at any time during 330 days.', '2026-04-24 03:47:19', '2026-04-24 03:47:19'),
(2, 'ddd', 'DG-D43AB0', 1, 100.00, 1750000.00, 0, 35, 75, 5.00, 75, 3.75, 75, 2.00, 75, 0.75, 301, 'active', 'dd', '2026-04-26 15:00:50', '2026-04-26 16:08:02');

-- --------------------------------------------------------

--
-- Table structure for table `dg_stores`
--

CREATE TABLE `dg_stores` (
  `id` int(10) UNSIGNED NOT NULL,
  `store_name` varchar(120) NOT NULL,
  `city` varchar(80) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dg_stores`
--

INSERT INTO `dg_stores` (`id`, `store_name`, `city`, `address`, `phone`, `is_active`) VALUES
(1, 'Thangamayil Jewellery - Chennai Main', 'Chennai', 'T Nagar, Chennai', '044-23456789', 1),
(2, 'Thangamayil Jewellery - Coimbatore', 'Coimbatore', 'RS Puram, Coimbatore', '0422-234567', 1),
(3, 'Thangamayil Jewellery - Madurai', 'Madurai', 'Town Hall, Madurai', '0452-234567', 1),
(4, 'Thangamayil Jewellery - Salem', 'Salem', 'Busy Market, Salem', '0427-234567', 1),
(5, 'Thangamayil Jewellery - Tiruchirappalli', 'Tiruchirappalli', 'Main Guard, Tiruchy', '0431-234567', 1);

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
-- Table structure for table `gold_investments`
--

CREATE TABLE `gold_investments` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `rupee_amount` decimal(10,2) NOT NULL,
  `gold_rate_per_gram` decimal(12,4) NOT NULL,
  `gold_grams_credited` decimal(12,4) NOT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `payment_order_id` varchar(100) DEFAULT NULL,
  `payment_ref` varchar(100) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gold_investments`
--

INSERT INTO `gold_investments` (`id`, `user_id`, `rupee_amount`, `gold_rate_per_gram`, `gold_grams_credited`, `payment_status`, `payment_order_id`, `payment_ref`, `notes`, `created_at`, `updated_at`) VALUES
(1, 33, 100.00, 6500.0000, 0.0154, 'completed', 'GOLD_1_1776692022', NULL, NULL, '2026-04-20 19:03:42', '2026-04-23 17:27:11'),
(2, 33, 100.00, 6500.0000, 0.0154, 'completed', 'GOLD_2_1776695520', 'DEMO_GOLD_2_1776695520', NULL, '2026-04-20 20:02:00', '2026-04-20 20:02:00'),
(3, 33, 100.00, 6500.0000, 0.0154, 'completed', 'GOLD_3_1776695523', 'DEMO_GOLD_3_1776695523', NULL, '2026-04-20 20:02:03', '2026-04-20 20:02:03'),
(4, 33, 100.00, 6500.0000, 0.0154, 'completed', 'GOLD_4_1776695597', 'DEMO_GOLD_4_1776695597', NULL, '2026-04-20 20:03:17', '2026-04-20 20:03:17'),
(5, 33, 100.00, 6500.0000, 0.0154, 'completed', 'DG1776696285', 'DEMO_DG1776696285', NULL, '2026-04-20 20:14:45', '2026-04-20 20:14:45'),
(6, 33, 100.00, 6500.0000, 0.0154, 'completed', 'DG1776697504', 'DEMO_DG1776697504', NULL, '2026-04-20 20:35:04', '2026-04-20 20:35:04'),
(7, 26, 560.00, 6050.0000, 0.0926, 'completed', 'INV-69EA09C349933', '', NULL, '2026-04-23 17:30:03', '2026-04-23 17:30:03');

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
(1, 6145.00, 12600.00, 257.00, 3.00, 3.00, '2026-01-04', 1, '2026-01-04 00:53:02'),
(2, 0.00, 12680.00, 265.00, 3.00, 3.00, '2026-01-05', 1, '2026-01-05 00:49:50'),
(3, 0.00, 12750.00, 272.00, 3.00, 3.00, '2026-01-08', 1, '2026-01-08 07:42:20'),
(4, 0.00, 12900.00, 275.00, 3.00, 0.00, '2026-01-10', 1, '2026-01-09 23:04:34'),
(5, 0.00, 12900.00, 275.00, 3.00, 0.00, '2026-01-11', 1, '2026-01-11 07:45:10'),
(6, 0.00, 13290.00, 310.00, 3.00, 0.00, '2026-01-15', 1, '2026-01-15 11:04:39'),
(7, 0.00, 13900.00, 340.00, 3.00, 0.00, '2026-01-20', 1, '2026-01-20 10:32:53'),
(8, 0.00, 14200.00, 265.00, 3.00, 0.00, '2026-04-17', 1, '2026-04-17 10:08:03'),
(9, 6500.00, 6050.00, 75.00, 3.00, 3.00, '2026-04-20', NULL, '2026-04-20 13:11:34'),
(10, 0.00, 14160.00, 153.00, 3.00, 3.00, '2026-04-23', 1, '2026-04-23 12:00:33');

-- --------------------------------------------------------

--
-- Table structure for table `gold_schemes`
--

CREATE TABLE `gold_schemes` (
  `id` int(10) UNSIGNED NOT NULL,
  `scheme_name` varchar(150) NOT NULL,
  `total_days` int(11) DEFAULT 330,
  `min_monthly_amount` decimal(10,2) NOT NULL,
  `max_monthly_amount` decimal(10,2) NOT NULL,
  `benefit_tier_1_pct` decimal(5,2) DEFAULT 5.00 COMMENT 'Days 1-75 benefit %',
  `benefit_tier_2_pct` decimal(5,2) DEFAULT 3.75 COMMENT 'Days 76-150 benefit %',
  `benefit_tier_3_pct` decimal(5,2) DEFAULT 2.00 COMMENT 'Days 151-225 benefit %',
  `benefit_tier_4_pct` decimal(5,2) DEFAULT 0.75 COMMENT 'Days 226-300 benefit %',
  `benefit_tier_5_pct` decimal(5,2) DEFAULT 0.00 COMMENT 'Days 301-330 benefit %',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gold_schemes`
--

INSERT INTO `gold_schemes` (`id`, `scheme_name`, `total_days`, `min_monthly_amount`, `max_monthly_amount`, `benefit_tier_1_pct`, `benefit_tier_2_pct`, `benefit_tier_3_pct`, `benefit_tier_4_pct`, `benefit_tier_5_pct`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Monthly Gold Plan', 330, 1000.00, 50000.00, 5.00, 3.75, 2.00, 0.75, 0.00, 1, '2026-04-23 14:33:33', '2026-04-23 14:38:29');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `identifier` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `identifier`, `ip_address`, `attempted_at`) VALUES
(7, 'admin', '::1', '2026-04-26 15:43:53'),
(8, 'admin', '::1', '2026-04-26 21:14:44'),
(10, 'raj245', '157.51.42.57', '2026-05-09 06:24:35'),
(12, 'admin', '152.57.88.6', '2026-05-09 06:28:27');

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
(106, 17, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-13 01:06:40'),
(107, 17, 'Payment Successful', 'Payment of ₹5,150.00 for scheme completed. Transaction ID: TXN2026011371QT86', 'system', 0, '2026-01-13 01:06:44'),
(108, 23, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-28 08:50:35'),
(109, 17, 'Scheme Enrollment', 'You have successfully enrolled in Gold scheme.', 'system', 0, '2026-01-31 12:14:15'),
(110, 17, 'Payment Successful', 'Payment of ₹1,030.00 for scheme completed. Transaction ID: TXN20260131H2FB5Q', 'system', 0, '2026-01-31 12:14:28'),
(111, 25, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-01-31 12:52:20'),
(112, 25, 'Payment Successful', 'Payment of ₹5,150.00 for scheme completed. Transaction ID: TXN20260131S0DQ8M', 'system', 0, '2026-01-31 12:52:26'),
(113, 17, 'Payment Successful', 'Payment of ₹5,250.00 for scheme completed. Transaction ID: TXN20260218I3C1BQ', 'system', 0, '2026-02-18 02:52:20'),
(114, 17, 'Payment Successful', 'Payment of ₹1,050.00 for scheme completed. Transaction ID: TXN20260309IS5VUR', 'system', 0, '2026-03-08 22:50:42'),
(115, 30, 'Scheme Enrollment', 'You have successfully enrolled in 2 scheme.', 'system', 0, '2026-05-09 06:27:57');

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
(72, 'TXN2026011371QT86', NULL, 17, 9, 25, 5000.00, '2026-01-13', '2026-02-13', 'upi', NULL, 'completed', 0.00, 150.00, 5150.00, NULL, '2026-01-13 01:06:44'),
(73, 'TXN20260131H2FB5Q', NULL, 17, 6, 27, 1000.00, '2026-01-31', '2026-02-28', 'upi', NULL, 'completed', 0.00, 30.00, 1030.00, NULL, '2026-01-31 12:14:28'),
(74, 'TXN20260131S0DQ8M', NULL, 25, 9, 28, 5000.00, '2026-01-31', '2026-02-28', 'upi', NULL, 'completed', 0.00, 150.00, 5150.00, NULL, '2026-01-31 12:52:26'),
(75, 'TXN20260218I3C1BQ', NULL, 17, 9, 25, 5000.00, '2026-02-18', '2026-02-13', 'upi', NULL, 'completed', 100.00, 150.00, 5250.00, NULL, '2026-02-18 02:52:20'),
(76, 'TXN20260309IS5VUR', NULL, 17, 6, 27, 1000.00, '2026-03-09', '2026-02-28', 'upi', NULL, 'completed', 20.00, 30.00, 1050.00, NULL, '2026-03-08 22:50:42');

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
(13, 17, 'https://fcm.googleapis.com/fcm/send/eEpt10rgtvk:APA91bENJ3CsF5g9tHUJZCjKh2sHIhRHsLg0Xo_jIph5uBoRBCvVzxmp86odrnTJAArISwQfUYWwd9lGFEFmUyxYdseXEPRytlnJChfjeZKHHMpdf5MQYG2EVyY5H6YGeP1zsw0HCiA_', 'BGy2tKGV0e4QgP9xnkaZBqPH6cgGp48FyPnkBfrztOi8EYBFMp4DHoAIk_MfCqNLfWsOUzZB5S0PcnDwXdP8-ak', 'jLpqWX56ocHsB1x8ov95Vg', '2026-01-11 05:04:51', '2026-01-11 05:04:51');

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
(6, 'SCHEME-TEHFKN', 'Gold', 'monthly', 1000.00, 12, 0.100, 3.00, 100, 'hi', '5 montly ', 'active', 1, '2026-01-10 01:48:30', '2026-01-10 01:48:54'),
(7, 'SCHEME-TI2K4F', 'scheme2', 'custom', 500.00, 6, 0.000, 2.50, 100, '', '', 'archived', 1, '2026-01-10 01:53:00', '2026-01-10 02:28:10'),
(8, 'SCHEME-1UI0GF', '11111111', 'monthly', 5000.00, 8, 1.200, 2.50, 100, '', '', 'inactive', 1, '2026-01-10 07:06:13', '2026-01-10 12:10:19'),
(9, 'SCHEME-PP8AQQ', '2', 'silver', 5000.00, 7, 1.200, 2.50, 100, '', '', 'active', 1, '2026-01-11 06:02:35', '2026-01-11 06:02:35');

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
-- Table structure for table `scheme_installments`
--

CREATE TABLE `scheme_installments` (
  `id` int(11) NOT NULL,
  `enrollment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `installment_number` int(11) NOT NULL,
  `payment_date` date NOT NULL,
  `day_number` int(11) NOT NULL,
  `rupee_amount` decimal(10,2) NOT NULL,
  `gold_rate_per_gram` decimal(10,2) NOT NULL,
  `gold_grams_credited` decimal(10,4) NOT NULL,
  `benefit_tier` tinyint(4) DEFAULT NULL,
  `benefit_pct` decimal(5,2) DEFAULT NULL,
  `payment_status` enum('completed','pending','failed') DEFAULT 'completed',
  `payment_order_id` varchar(100) DEFAULT NULL,
  `payment_ref` varchar(100) DEFAULT NULL,
  `source` enum('online','manual') DEFAULT 'online',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scheme_redemptions`
--

CREATE TABLE `scheme_redemptions` (
  `id` int(11) NOT NULL,
  `enrollment_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_gold_grams` decimal(10,4) DEFAULT NULL,
  `benefit_gold_grams` decimal(10,4) DEFAULT 0.0000,
  `total_gold_with_benefit` decimal(10,4) DEFAULT NULL,
  `gold_rate_at_redemption` decimal(10,2) DEFAULT NULL,
  `redemption_type` enum('jewellery','cash') NOT NULL,
  `status` enum('pending','approved','dispatched','completed','rejected') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(1, 'company_name', 'CLINTA DIGI-GOLD', 'string', 'general', 'Company name', '2026-01-04 03:31:52'),
(2, 'payment_reminder_days', '3', 'number', 'payment', 'Days before due date to send reminders', '2026-01-04 00:53:02'),
(3, 'late_payment_grace_period', '7', 'number', 'payment', 'Grace period for late payments', '2026-01-04 00:53:02'),
(4, 'exit_charge_percent', '5', 'number', 'scheme', 'Early exit charges percentage', '2026-01-04 00:53:02'),
(5, 'auto_archive_schemes', 'false', 'boolean', 'scheme', 'Auto archive completed schemes', '2026-04-17 10:07:58'),
(6, 'email_notifications', 'true', 'boolean', 'email', 'Enable email notifications', '2026-01-04 00:53:02'),
(7, 'sms_notifications', 'true', 'boolean', 'sms', 'Enable SMS notifications', '2026-01-04 00:53:02'),
(36, 'auto_update_rates', 'true', 'string', NULL, NULL, '2026-01-05 00:52:43'),
(37, 'auto_update_time', '09:00', 'string', NULL, NULL, '2026-01-05 00:52:43');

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
  `reset_token_expires` datetime DEFAULT NULL,
  `gold_balance` decimal(12,4) NOT NULL DEFAULT 0.0000 COMMENT 'Total gold accumulated in grams',
  `total_invested` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Total rupees invested in DigiGold',
  `scheme_gold_balance` decimal(12,4) DEFAULT 0.0000,
  `total_scheme_invested` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `user_type`, `full_name`, `phone`, `address`, `city`, `pincode`, `aadhar_number`, `pan_number`, `date_of_birth`, `status`, `created_at`, `updated_at`, `reset_token`, `reset_token_expires`, `gold_balance`, `total_invested`, `scheme_gold_balance`, `total_scheme_invested`) VALUES
(1, 'admin', 'admin@clintadigigold.com', '$2y$10$/4OSjQgz0k/XrxUmtK8Y7ubj/51wMVAD7DuZUMDloEz7YDaJiDT0S', 'admin', 'Administrator', '9876543210', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-04 00:53:02', '2026-04-23 13:51:37', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(17, 'cust1', 'cust1@exmaple.com', '$2y$10$vHd2iPFF.WYoiLJ0MFna0Od924OPcPjgfspCq7Yvec7N4NCqP9ltS', 'customer', 'customer', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 04:27:09', '2026-04-24 03:16:33', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(18, 'gearhead', 'gearhead4002@gmail.com', '$2y$10$vmvPFJxj10rA3GBVlu8Oge7v3n9zSH2bwD81e18XoOGvGSaslFpdK', 'customer', 'gear', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 08:25:58', '2026-01-11 08:50:57', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(19, 'vimal12', 'vml18032005@gmail.com', '$2y$10$0PdXQzbfSQmAwK1CkjgLnuBxEJmrUvL79GGtEDdbv.tj679dPIaBO', 'customer', 'vimal', '8523697412', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-11 10:45:45', '2026-01-11 10:55:43', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(20, 'hoho', 'qwertyuiop@example.com', '$2y$10$j8jqC6OneXVxXgRCVKMv2.rLxz1ESdA1uYRMXcXshIG1yNC59yhp2', 'customer', 'weghjkl', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-13 00:16:35', '2026-01-13 00:16:35', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(21, 'helo', 'admin@example.com', '$2y$10$hnlSARNICea60RMd1V/hceA8jrB0tWjLHW2RA82/0flToiJmg0jD2', 'customer', 'hello', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-13 00:35:21', '2026-01-13 00:35:21', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(22, 'test123', 'tset@gmail.com', '$2y$10$8b9bm2HROAtdp0GIdTED9uWe5ZbxTFBHiUZ3lClpdFloLM5anWVu6', 'customer', 'test', '896542318', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-28 08:45:09', '2026-01-28 08:45:21', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(23, 'testuser123', 'jahaddibreprou-6936@yopmail.com', '$2y$10$RM1L3.LGzKxSOzAPmwG/VOImrWPHTi3GjkovQYtlkJi4fCIRNmk1m', 'customer', 'Test User', '7349673793', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-28 08:49:07', '2026-01-28 08:49:07', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(24, 'test2005', 'yasvml260@gmail.com', '$2y$10$YtB.wwijhrBFNhMECZ2/9u1DHdCWDgAy/r9M9x4tWsHp9qbA.EqQC', 'customer', 'Test12', '8825677720', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-30 10:19:43', '2026-01-30 10:19:43', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(25, 'cust2', 'cust@exmaple.com', '$2y$10$Am/IDSpbW6myddYt1Og.b.1hae/7IDwe5BHh5D6GhGbcZVDXgqd06', 'customer', 'customer 2', '0987654321', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-01-31 12:52:13', '2026-04-20 05:04:18', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(26, 'Asap', 'iamaravind69@gmail.com', '$2y$10$jaNFm45FxKgYI6YDPLfMZeqHVYfmP.bXwRnJ6CLNhSAzGi9M2a9kW', 'customer', 'Aravind', '9025154967', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-18 00:01:34', '2026-05-08 05:38:30', NULL, NULL, 0.0926, 560.00, 0.0000, 0.00),
(30, 'test13', 'admin@swiggy.com', '$2y$10$UIWkQjsJPVqweWXqXJ3TWu0pFZbvX3gSIHjyQM1.GjQ6IuI5pTgbu', 'customer', 'test12', '8903448052', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-18 01:18:38', '2026-05-11 06:10:17', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(31, 'anu', 'anu@gmail.com', '$2y$10$FwhGrxbVHz1E8Yo/CS3qJO6H1HwkKWqwB6TiMdU2yh/aYwYh4G8iW', 'customer', 'joe', '+919789370511', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-20 11:32:17', '2026-04-20 11:39:26', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(32, 'testuser', 'test@example.com', '$2y$10$o3ZVsfOhglZgZz1fykLQV.fkrfL99vk4o8WYgy.hwmMw4I.RsPnYq', 'customer', 'Test Customer', '9876543210', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-20 11:40:28', '2026-04-20 11:40:28', NULL, NULL, 0.0000, 0.00, 0.0000, 0.00),
(33, 'customer1', 'customer1@test.com', '$2y$10$s8t3rw9CYpzQ9qQjsMIaI.EiI0YlHzrV5OoseDuDdrAMZsx03lhWi', 'customer', 'John Customer', '9000000001', NULL, NULL, NULL, NULL, NULL, NULL, 'active', '2026-04-20 11:41:51', '2026-04-27 13:13:06', NULL, NULL, 0.0924, 600.00, 0.0000, 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `user_scheme_enrollments`
--

CREATE TABLE `user_scheme_enrollments` (
  `id` int(11) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `scheme_id` int(10) UNSIGNED NOT NULL,
  `enrollment_date` date NOT NULL,
  `maturity_date` date NOT NULL,
  `monthly_amount` decimal(10,2) NOT NULL,
  `status` enum('active','matured','redeemed','cancelled') DEFAULT 'active',
  `total_paid_inr` decimal(12,2) DEFAULT 0.00,
  `total_gold_grams` decimal(10,4) DEFAULT 0.0000,
  `benefit_gold_grams` decimal(10,4) DEFAULT 0.0000,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
-- Indexes for table `dg_audit_log`
--
ALTER TABLE `dg_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_actor` (`actor_id`),
  ADD KEY `idx_action` (`action`);

--
-- Indexes for table `dg_enrollments`
--
ALTER TABLE `dg_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_scheme` (`scheme_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `dg_gold_rates`
--
ALTER TABLE `dg_gold_rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_date` (`effective_date`);

--
-- Indexes for table `dg_kyc_documents`
--
ALTER TABLE `dg_kyc_documents`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dg_payments`
--
ALTER TABLE `dg_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_enrollment` (`enrollment_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `dg_redemptions`
--
ALTER TABLE `dg_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_enrollment` (`enrollment_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `dg_schemes`
--
ALTER TABLE `dg_schemes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `scheme_code` (`scheme_code`);

--
-- Indexes for table `dg_stores`
--
ALTER TABLE `dg_stores`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `gold_investments`
--
ALTER TABLE `gold_investments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_status` (`payment_status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `gold_rates`
--
ALTER TABLE `gold_rates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `gold_schemes`
--
ALTER TABLE `gold_schemes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_identifier_time` (`identifier`,`attempted_at`);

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
-- Indexes for table `scheme_installments`
--
ALTER TABLE `scheme_installments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_enrollment` (`enrollment_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`payment_status`);

--
-- Indexes for table `scheme_redemptions`
--
ALTER TABLE `scheme_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_enrollment` (`enrollment_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`);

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
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_id` (`id`),
  ADD KEY `id` (`id`),
  ADD KEY `id_2` (`id`);

--
-- Indexes for table `user_scheme_enrollments`
--
ALTER TABLE `user_scheme_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_scheme` (`scheme_id`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customer_schemes`
--
ALTER TABLE `customer_schemes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `dg_audit_log`
--
ALTER TABLE `dg_audit_log`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `dg_enrollments`
--
ALTER TABLE `dg_enrollments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `dg_gold_rates`
--
ALTER TABLE `dg_gold_rates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `dg_kyc_documents`
--
ALTER TABLE `dg_kyc_documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dg_payments`
--
ALTER TABLE `dg_payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `dg_redemptions`
--
ALTER TABLE `dg_redemptions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `dg_schemes`
--
ALTER TABLE `dg_schemes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dg_stores`
--
ALTER TABLE `dg_stores`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `early_exit_requests`
--
ALTER TABLE `early_exit_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `gold_investments`
--
ALTER TABLE `gold_investments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `gold_rates`
--
ALTER TABLE `gold_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `gold_schemes`
--
ALTER TABLE `gold_schemes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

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
-- AUTO_INCREMENT for table `scheme_installments`
--
ALTER TABLE `scheme_installments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scheme_redemptions`
--
ALTER TABLE `scheme_redemptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `user_scheme_enrollments`
--
ALTER TABLE `user_scheme_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
