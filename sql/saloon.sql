-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 28, 2026 at 04:46 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `saloon`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `ATTEND_ID` int(10) UNSIGNED NOT NULL,
  `EMP_CODE` varchar(20) NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `ATTEND_DATE` date NOT NULL,
  `IN_TIME` time DEFAULT NULL,
  `OUT_TIME` time DEFAULT NULL,
  `TOTAL_MINUTES` smallint(5) UNSIGNED DEFAULT 0,
  `STATUS` enum('present','absent','half_day','late','on_leave') NOT NULL DEFAULT 'present',
  `LAST_ACTION` enum('in','out') DEFAULT 'in',
  `FACE_MATCH_PCT` decimal(5,2) DEFAULT NULL COMMENT 'face recognition confidence',
  `IN_FACE_IMG` mediumtext DEFAULT NULL COMMENT 'base64 snapshot at check-in',
  `OUT_FACE_IMG` mediumtext DEFAULT NULL COMMENT 'base64 snapshot at check-out',
  `NOTES` varchar(255) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`ATTEND_ID`, `EMP_CODE`, `OUTLET_ID`, `ATTEND_DATE`, `IN_TIME`, `OUT_TIME`, `TOTAL_MINUTES`, `STATUS`, `LAST_ACTION`, `FACE_MATCH_PCT`, `IN_FACE_IMG`, `OUT_FACE_IMG`, `NOTES`, `CREATED_AT`) VALUES
(1, 'EMP001', 1, '2026-12-27', '09:05:00', NULL, 0, 'present', 'in', 98.40, NULL, NULL, NULL, '2026-12-27 17:52:00'),
(2, 'EMP002', 1, '2026-12-27', '09:12:00', NULL, 0, 'present', 'in', 97.80, NULL, NULL, NULL, '2026-12-27 17:52:00'),
(3, 'EMP003', 1, '2026-12-27', '09:28:00', NULL, 0, 'late', 'in', 96.50, NULL, NULL, NULL, '2026-12-27 17:52:00'),
(39, 'EMP004', 1, '2026-12-28', '15:45:31', NULL, 0, 'late', 'in', 71.20, NULL, NULL, NULL, '2026-12-28 15:45:31');

-- --------------------------------------------------------

--
-- Table structure for table `attendance_logs`
--

CREATE TABLE `attendance_logs` (
  `LOG_ID` bigint(20) UNSIGNED NOT NULL,
  `ATTEND_ID` int(10) UNSIGNED NOT NULL,
  `LOG_TYPE` enum('in','out') NOT NULL,
  `LOG_TIME` datetime NOT NULL DEFAULT current_timestamp(),
  `FACE_MATCH_PCT` decimal(5,2) DEFAULT NULL,
  `FACE_SNAPSHOT` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_logs`
--

INSERT INTO `attendance_logs` (`LOG_ID`, `ATTEND_ID`, `LOG_TYPE`, `LOG_TIME`, `FACE_MATCH_PCT`, `FACE_SNAPSHOT`) VALUES
(1, 1, 'in', '2026-12-27 09:05:00', 98.40, NULL),
(2, 2, 'in', '2026-12-27 09:12:00', 97.80, NULL),
(3, 3, 'in', '2026-12-27 09:28:00', 96.50, NULL),
(79, 39, 'in', '2026-12-28 15:45:31', 71.20, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `LOG_ID` bigint(20) UNSIGNED NOT NULL,
  `USER_ID` int(10) UNSIGNED DEFAULT NULL,
  `ACTION` varchar(80) NOT NULL,
  `TABLE_NAME` varchar(60) DEFAULT NULL,
  `RECORD_ID` int(10) UNSIGNED DEFAULT NULL,
  `OLD_DATA` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`OLD_DATA`)),
  `NEW_DATA` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`NEW_DATA`)),
  `IP_ADDRESS` varchar(45) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`LOG_ID`, `USER_ID`, `ACTION`, `TABLE_NAME`, `RECORD_ID`, `OLD_DATA`, `NEW_DATA`, `IP_ADDRESS`, `CREATED_AT`) VALUES
(1, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"modules\":[\"index\",\"salon_pos\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:12:39'),
(2, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"modules\":\"all\"}', '::1', '2026-12-27 18:12:39'),
(3, 1, 'customer_create', 'customers', 9, NULL, NULL, '::1', '2026-12-27 18:33:57'),
(4, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:35:00'),
(5, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:35:04'),
(6, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:35:08'),
(7, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:35:17'),
(8, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:35:39'),
(9, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:35:47'),
(10, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:37:11'),
(11, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:37:11'),
(12, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}', '::1', '2026-12-27 18:37:11'),
(13, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:37:11'),
(14, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"franchise\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"reports\",\"advanced_reports\",\"sales_reports\",\"employee_reports\",\"tax_breakup_report\",\"hsn_report\",\"composition_gst_report\",\"customer_ledger\",\"stock_dashboard\",\"package_reports\",\"feedback_reports\"]}', '::1', '2026-12-27 18:37:11'),
(15, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"modules\":\"all\"}', '::1', '2026-12-27 18:37:11'),
(16, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"modules\":\"all\"}', '::1', '2026-12-27 18:37:23'),
(17, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:37:33'),
(18, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}', '::1', '2026-12-27 18:37:35'),
(19, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}', '::1', '2026-12-27 18:37:59'),
(20, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}', '::1', '2026-12-27 18:38:34'),
(21, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:38:46'),
(22, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"modules\":\"all\"}', '::1', '2026-12-27 18:43:30'),
(23, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"barber_only\",\"business_type\":\"salon\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}', '::1', '2026-12-27 18:47:22'),
(24, 1, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"business_type\":\"both\",\"modules\":\"all\"}', '::1', '2026-12-27 18:47:22'),
(25, 1, 'booking_update_full', 'bookings', 4, NULL, NULL, '::1', '2026-12-27 18:47:59'),
(26, 1, 'pin_verify_success', 'system_settings', NULL, NULL, '{\"note\":\"Valid PIN entered\"}', '::1', '2026-12-27 18:58:24'),
(27, 1, 'export_full_data', 'report', NULL, NULL, '{\"type\":\"customers\",\"from\":\"2026-12-27\",\"to\":\"2026-12-27\"}', '::1', '2026-12-27 18:58:50'),
(28, 1, 'package_update', 'packages', 4, NULL, NULL, '::1', '2026-12-27 19:01:01'),
(29, 2, 'booking_status_checked_in', 'bookings', 7, NULL, NULL, '::1', '2026-12-27 21:19:24'),
(30, 2, 'booking_status_ongoing', 'bookings', 7, NULL, NULL, '::1', '2026-12-27 21:19:28'),
(31, 2, 'pin_verify_success', 'system_settings', NULL, NULL, '{\"note\":\"Valid PIN entered\"}', '::1', '2026-12-27 21:19:46'),
(32, 4, 'modules_update', 'system_settings', NULL, NULL, '{\"preset\":\"enterprise\",\"business_type\":\"both\",\"modules\":\"all\"}', '::1', '2026-12-27 21:34:57'),
(33, 5, 'pin_verify_fail', 'system_settings', NULL, NULL, '{\"note\":\"Invalid PIN attempted: 9...\"}', '::1', '2026-12-27 21:36:05'),
(34, 5, 'pin_verify_fail', 'system_settings', NULL, NULL, '{\"note\":\"Invalid PIN attempted: 9...\"}', '::1', '2026-12-27 21:36:05'),
(35, 5, 'pin_verify_fail', 'system_settings', NULL, NULL, '{\"note\":\"Invalid PIN attempted: 9...\"}', '::1', '2026-12-27 21:36:05'),
(36, 5, 'pin_verify_fail', 'system_settings', NULL, NULL, '{\"note\":\"Invalid PIN attempted: 9...\"}', '::1', '2026-12-27 21:36:05'),
(37, 5, 'pin_verify_fail', 'system_settings', NULL, NULL, '{\"note\":\"Invalid PIN attempted: 9...\"}', '::1', '2026-12-27 21:36:05'),
(38, 4, 'customer_create', 'customers', 11, NULL, NULL, '::1', '2026-12-27 21:38:38'),
(39, 4, 'invoice_create', 'invoices', 5, NULL, NULL, '::1', '2026-12-27 21:39:39'),
(40, 4, 'export_full_data', 'report', NULL, NULL, '{\"type\":\"customers\",\"from\":\"2026-12-27\",\"to\":\"2026-12-27\"}', '::1', '2026-12-27 21:42:26'),
(41, 4, 'emp_update', 'employees', 4, NULL, NULL, '::1', '2026-12-27 21:45:20'),
(43, 4, 'invoice_create', 'invoices', 6, NULL, NULL, '::1', '2026-12-27 22:07:49'),
(44, 4, 'booking_status_checked_in', 'bookings', 2, NULL, NULL, '::1', '2026-12-27 22:09:12'),
(45, 4, 'booking_status_ongoing', 'bookings', 2, NULL, NULL, '::1', '2026-12-27 22:09:14'),
(49, 4, 'invoice_create', 'invoices', 7, NULL, NULL, '::1', '2026-12-27 22:15:52'),
(50, 4, 'export_full_wallet', 'report', NULL, NULL, '{\"note\":\"Accessed full phone numbers in Wallet Balance Report\"}', '::1', '2026-12-27 22:16:53'),
(51, 4, 'export_full_wallet', 'report', NULL, NULL, '{\"note\":\"Accessed full phone numbers in Wallet Balance Report\"}', '::1', '2026-12-27 22:16:56'),
(52, 4, 'export_full_wallet', 'report', NULL, NULL, '{\"note\":\"Accessed full phone numbers in Wallet Balance Report\"}', '::1', '2026-12-27 22:16:57'),
(53, 4, 'emp_face_enroll', 'employees', 4, NULL, NULL, '::1', '2026-12-27 22:18:18'),
(54, 4, 'booking_status_checked_in', 'bookings', 3, NULL, NULL, '::1', '2026-12-27 22:24:29'),
(55, 4, 'booking_status_ongoing', 'bookings', 3, NULL, NULL, '::1', '2026-12-27 22:24:33'),
(56, 4, 'invoice_create', 'invoices', 8, NULL, NULL, '::1', '2026-12-27 22:26:39'),
(57, 4, 'invoice_create', 'invoices', 9, NULL, NULL, '::1', '2026-12-27 22:36:05'),
(58, 1, 'invoice_create', 'invoices', 10, NULL, NULL, '::1', '2026-12-27 22:36:20'),
(59, 1, 'invoice_create', 'invoices', 11, NULL, NULL, '::1', '2026-12-27 22:36:20'),
(60, 4, 'website_cms_reset', 'website_cms', NULL, NULL, NULL, '::1', '2026-12-27 23:23:34');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `BOOKING_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `BOOKING_REF` varchar(20) NOT NULL,
  `CUSTOMER_ID` int(10) UNSIGNED NOT NULL,
  `BOOKING_DATE` date NOT NULL,
  `START_TIME` time NOT NULL,
  `CHECK_IN_TIME` datetime DEFAULT NULL,
  `END_TIME` time DEFAULT NULL,
  `SERVICE_ID` int(10) UNSIGNED DEFAULT NULL,
  `THERAPIST_ID` int(10) UNSIGNED DEFAULT NULL,
  `ROOM_ID` int(10) UNSIGNED DEFAULT NULL,
  `STATION_ID` int(10) UNSIGNED DEFAULT NULL,
  `THERAPIST_GENDER_REQ` enum('any','female','male') NOT NULL DEFAULT 'any',
  `STATUS` enum('pending','confirmed','waiting','checked_in','ongoing','completed','cancelled','no_show') DEFAULT 'confirmed',
  `LATE_ACTION` varchar(30) DEFAULT NULL,
  `SOURCE` enum('walk_in','phone','whatsapp','online','app') NOT NULL DEFAULT 'walk_in',
  `NOTES` text DEFAULT NULL,
  `AMOUNT` decimal(10,2) DEFAULT NULL,
  `IS_PACKAGE_USE` tinyint(1) NOT NULL DEFAULT 0,
  `WALLET_ID` int(10) UNSIGNED DEFAULT NULL COMMENT 'package wallet if package booking',
  `ACTUAL_START` datetime DEFAULT NULL,
  `ACTUAL_END` datetime DEFAULT NULL,
  `CREATED_BY` int(10) UNSIGNED DEFAULT NULL COMMENT 'user_id',
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`BOOKING_ID`, `OUTLET_ID`, `BOOKING_REF`, `CUSTOMER_ID`, `BOOKING_DATE`, `START_TIME`, `CHECK_IN_TIME`, `END_TIME`, `SERVICE_ID`, `THERAPIST_ID`, `ROOM_ID`, `STATION_ID`, `THERAPIST_GENDER_REQ`, `STATUS`, `LATE_ACTION`, `SOURCE`, `NOTES`, `AMOUNT`, `IS_PACKAGE_USE`, `WALLET_ID`, `ACTUAL_START`, `ACTUAL_END`, `CREATED_BY`, `CREATED_AT`, `UPDATED_AT`) VALUES
(1, 1, 'BK2026-12-27001', 1, '2026-12-27', '11:00:00', NULL, '12:00:00', 7, 6, 3, NULL, 'any', 'completed', NULL, 'phone', NULL, 3500.00, 0, NULL, NULL, NULL, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(2, 1, 'BK2026-12-27002', 2, '2026-12-27', '14:00:00', '2026-12-27 22:09:12', '14:45:00', 1, 1, NULL, 1, 'any', 'ongoing', NULL, 'walk_in', NULL, 999.00, 0, NULL, '2026-12-27 22:09:14', NULL, 1, '2026-12-27 17:52:00', '2026-12-27 22:09:14'),
(3, 1, 'BK2026-12-27003', 3, '2026-12-27', '16:30:00', '2026-12-27 22:24:29', '18:00:00', 9, 2, NULL, 4, 'any', 'ongoing', NULL, 'whatsapp', NULL, 5500.00, 0, NULL, '2026-12-27 22:24:33', NULL, 1, '2026-12-27 17:52:00', '2026-12-27 22:24:33'),
(4, 1, 'BK2026-12-27004', 8, '2026-12-27', '18:00:00', NULL, '19:15:00', 12, 3, 2, NULL, 'any', 'ongoing', NULL, 'online', 'null', 3200.00, 0, NULL, NULL, NULL, 1, '2026-12-27 17:52:00', '2026-12-27 18:47:59'),
(5, 2, 'BK2026-12-27005', 6, '2026-12-27', '17:00:00', NULL, '17:45:00', 3, 1, NULL, 5, 'any', 'confirmed', NULL, 'phone', NULL, 1299.00, 0, NULL, NULL, NULL, 3, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(7, 1, 'BK202612270102', 2, '2026-12-27', '10:00:00', '2026-12-27 21:19:24', '10:45:00', 1, 1, NULL, NULL, 'any', 'ongoing', NULL, 'online', NULL, 999.00, 0, NULL, '2026-12-27 21:19:28', NULL, NULL, '2026-12-27 19:23:00', '2026-12-27 21:19:28'),
(8, 1, 'BK202612280103', 14, '2026-12-28', '10:30:00', NULL, '10:40:00', 13, 1, NULL, NULL, 'any', 'pending', NULL, 'online', NULL, 60.00, 0, NULL, NULL, NULL, NULL, '2026-12-28 15:44:06', '2026-12-28 15:44:06');

-- --------------------------------------------------------

--
-- Table structure for table `booking_items`
--

CREATE TABLE `booking_items` (
  `ITEM_ID` int(10) UNSIGNED NOT NULL,
  `BOOKING_ID` int(10) UNSIGNED NOT NULL,
  `SERVICE_ID` int(10) UNSIGNED NOT NULL,
  `THERAPIST_ID` int(10) UNSIGNED NOT NULL,
  `DURATION` int(11) DEFAULT 60,
  `STATUS` varchar(20) DEFAULT 'booked',
  `PRICE` decimal(10,2) DEFAULT 0.00,
  `CREATED_AT` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_items`
--

INSERT INTO `booking_items` (`ITEM_ID`, `BOOKING_ID`, `SERVICE_ID`, `THERAPIST_ID`, `DURATION`, `STATUS`, `PRICE`, `CREATED_AT`) VALUES
(1, 1, 7, 6, 60, 'completed', 3500.00, '2026-12-27 12:22:00'),
(2, 2, 1, 1, 45, 'ongoing', 999.00, '2026-12-27 12:22:00'),
(3, 3, 9, 2, 90, 'ongoing', 5500.00, '2026-12-27 12:22:00'),
(5, 5, 3, 1, 45, 'booked', 1299.00, '2026-12-27 12:22:00'),
(6, 4, 12, 3, 75, 'booked', 3200.00, '2026-12-27 13:17:59'),
(8, 7, 1, 1, 45, 'ongoing', 999.00, '2026-12-27 13:53:00'),
(9, 8, 13, 1, 10, 'booked', 60.00, '2026-12-28 10:14:06');

-- --------------------------------------------------------

--
-- Table structure for table `company_profile`
--

CREATE TABLE `company_profile` (
  `profile_id` int(10) UNSIGNED NOT NULL,
  `salon_name` varchar(120) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `gst_number` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `invoice_header` text DEFAULT NULL,
  `invoice_footer` text DEFAULT NULL,
  `opening_time` time NOT NULL DEFAULT '09:00:00',
  `closing_time` time NOT NULL DEFAULT '21:00:00',
  `currency` varchar(10) DEFAULT '₹ INR',
  `timezone` varchar(50) DEFAULT 'Asia/Kolkata',
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_profile`
--

INSERT INTO `company_profile` (`profile_id`, `salon_name`, `logo`, `address`, `gst_number`, `phone`, `email`, `invoice_header`, `invoice_footer`, `opening_time`, `closing_time`, `currency`, `timezone`, `updated_at`) VALUES
(1, 'KUKU Saloon', NULL, '42 Luxury High Street, Connaught Place, New Delhi 110001', '07AABCK1234F1Z5', '9811001122', 'hello@kukusaloon.com', NULL, NULL, '09:00:00', '21:00:00', '₹', 'Asia/Kolkata', '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `CUSTOMER_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL COMMENT 'outlet that registered this customer',
  `CUST_CODE` varchar(20) NOT NULL,
  `FULL_NAME` varchar(120) NOT NULL,
  `MOBILE` varchar(20) NOT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `GENDER` enum('female','male','other') DEFAULT NULL,
  `DATE_OF_BIRTH` date DEFAULT NULL,
  `ANNIVERSARY` date DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `THERAPIST_GENDER_PREF` enum('any','female','male') NOT NULL DEFAULT 'any',
  `PREFERRED_THERAPIST_ID` int(10) UNSIGNED DEFAULT NULL,
  `NOTES` text DEFAULT NULL,
  `TOTAL_VISITS` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `TOTAL_SPENT` decimal(12,2) NOT NULL DEFAULT 0.00,
  `LOYALTY_POINTS` int(11) DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`CUSTOMER_ID`, `OUTLET_ID`, `CUST_CODE`, `FULL_NAME`, `MOBILE`, `EMAIL`, `GENDER`, `DATE_OF_BIRTH`, `ANNIVERSARY`, `ADDRESS`, `THERAPIST_GENDER_PREF`, `PREFERRED_THERAPIST_ID`, `NOTES`, `TOTAL_VISITS`, `TOTAL_SPENT`, `LOYALTY_POINTS`, `IS_ACTIVE`, `CREATED_AT`, `UPDATED_AT`) VALUES
(1, 1, 'KUKU-C001', 'Ananya Roy', '9876543210', 'ananya@example.com', 'female', NULL, NULL, NULL, 'any', NULL, NULL, 4, 18000.00, 180, 1, '2026-12-27 17:52:00', '2026-12-27 22:36:20'),
(2, 1, 'KUKU-C002', 'Rohan Kapoor', '9876543211', 'rohan@example.com', 'male', NULL, NULL, NULL, 'any', NULL, NULL, 2, 4998.00, 50, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(3, 1, 'KUKU-C003', 'Priya Malhotra', '9876543212', 'priya@example.com', 'female', NULL, NULL, NULL, 'any', NULL, NULL, 6, 61000.00, 610, 1, '2026-12-27 17:52:00', '2026-12-27 22:36:05'),
(4, 1, 'KUKU-C004', 'Vikram Oberoi', '9876543213', 'vikram@example.com', 'male', NULL, NULL, NULL, 'any', NULL, NULL, 1, 3500.00, 35, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(5, 1, 'KUKU-C005', 'Ishita Gupta', '9876543214', 'ishita@example.com', 'female', NULL, NULL, NULL, 'any', NULL, NULL, 3, 36000.00, 360, 1, '2026-12-27 17:52:00', '2026-12-27 22:07:49'),
(6, 2, 'KUKU-C006', 'Naina Bedi', '9876543215', 'naina@example.com', 'female', NULL, NULL, NULL, 'any', NULL, NULL, 2, 6700.00, 67, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(7, 2, 'KUKU-C007', 'Arjun Khanna', '9876543216', 'arjun@example.com', 'male', NULL, NULL, NULL, 'any', NULL, NULL, 1, 1498.00, 15, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(8, 1, 'KUKU-C008', 'Sanya Mirza', '9876543217', 'sanya@example.com', 'female', NULL, NULL, NULL, 'any', NULL, NULL, 1, 7500.00, 75, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(9, 1, 'C0001', 'kush', '9876543210', '', 'female', '2026-12-27', NULL, NULL, 'any', NULL, NULL, 0, 0.00, 0, 1, '2026-12-27 18:33:57', '2026-12-27 18:33:57'),
(11, NULL, 'C0002', 'hghgh', '9876552344', '', 'female', '2026-12-27', NULL, NULL, 'any', NULL, NULL, 1, 2800.00, 28, 1, '2026-12-27 21:38:38', '2026-12-27 21:39:39'),
(14, 1, 'C0003', 'cvd', '2353465534', NULL, NULL, NULL, NULL, NULL, 'any', NULL, NULL, 0, 0.00, 0, 1, '2026-12-28 15:44:06', '2026-12-28 15:44:06');

-- --------------------------------------------------------

--
-- Table structure for table `customer_packages`
--

CREATE TABLE `customer_packages` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `remaining_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `remaining_sessions` int(11) NOT NULL DEFAULT 0,
  `expiry_date` date NOT NULL,
  `status` enum('active','expired','exhausted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_packages`
--

INSERT INTO `customer_packages` (`id`, `customer_id`, `package_id`, `remaining_balance`, `remaining_sessions`, `expiry_date`, `status`, `created_at`) VALUES
(1, 3, 1, 11500.00, 0, '2027-12-25', 'active', '2026-12-27 12:22:00'),
(2, 5, 3, 0.00, 0, '2027-12-26', 'active', '2026-12-27 12:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `EMP_ID` int(10) UNSIGNED NOT NULL,
  `EMP_CODE` varchar(20) NOT NULL,
  `EMP_NAME` varchar(120) NOT NULL,
  `EMP_PHOTO` varchar(255) DEFAULT NULL,
  `MOBILE` varchar(20) DEFAULT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `GENDER` enum('male','female','other') DEFAULT NULL,
  `DATE_OF_BIRTH` date DEFAULT NULL,
  `JOINING_DATE` date DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `DESIGNATION` varchar(80) DEFAULT NULL,
  `DEPARTMENT` varchar(80) DEFAULT NULL,
  `ROLE` enum('therapist','receptionist','manager','housekeeping','other','stylist','beautician','assistant') NOT NULL DEFAULT 'therapist',
  `COMMISSION_TYPE` enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `COMMISSION_VALUE` decimal(10,2) NOT NULL DEFAULT 0.00,
  `EMERGENCY_CONTACT` varchar(20) DEFAULT NULL,
  `AADHAR_NUMBER` varchar(12) DEFAULT NULL,
  `PF_NUMBER` varchar(30) DEFAULT NULL,
  `ESI_NUMBER` varchar(30) DEFAULT NULL,
  `BANK_ACCOUNT` varchar(30) DEFAULT NULL,
  `BANK_NAME` varchar(80) DEFAULT NULL,
  `BANK_IFSC` varchar(15) DEFAULT NULL,
  `BASIC_SALARY` decimal(10,2) DEFAULT 0.00,
  `HRA` decimal(10,2) DEFAULT 0.00,
  `DA` decimal(10,2) DEFAULT 0.00,
  `OTHER_ALLOWANCES` decimal(10,2) DEFAULT 0.00,
  `PF_DEDUCTION` decimal(10,2) DEFAULT 0.00,
  `ESI_DEDUCTION` decimal(10,2) DEFAULT 0.00,
  `REQUIRED_MONTHLY_HOURS` int(10) UNSIGNED DEFAULT 225,
  `FACE_IMAGE` mediumtext DEFAULT NULL COMMENT 'base64 face image',
  `FACE_DESCRIPTOR` text DEFAULT NULL COMMENT 'JSON 128-D embedding from face-api.js',
  `ALLOW_MULTIPLE` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'multiple check-in per day',
  `SHIFT_ID` int(10) UNSIGNED DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`EMP_ID`, `EMP_CODE`, `EMP_NAME`, `EMP_PHOTO`, `MOBILE`, `EMAIL`, `GENDER`, `DATE_OF_BIRTH`, `JOINING_DATE`, `ADDRESS`, `DESIGNATION`, `DEPARTMENT`, `ROLE`, `COMMISSION_TYPE`, `COMMISSION_VALUE`, `EMERGENCY_CONTACT`, `AADHAR_NUMBER`, `PF_NUMBER`, `ESI_NUMBER`, `BANK_ACCOUNT`, `BANK_NAME`, `BANK_IFSC`, `BASIC_SALARY`, `HRA`, `DA`, `OTHER_ALLOWANCES`, `PF_DEDUCTION`, `ESI_DEDUCTION`, `REQUIRED_MONTHLY_HOURS`, `FACE_IMAGE`, `FACE_DESCRIPTOR`, `ALLOW_MULTIPLE`, `SHIFT_ID`, `IS_ACTIVE`, `CREATED_AT`, `UPDATED_AT`) VALUES
(1, 'EMP001', 'Aarav Sharma', NULL, '9811110001', 'aarav@kukusaloon.com', 'male', NULL, '2025-01-15', NULL, 'Senior Hair Stylist', 'Hair Studio', 'stylist', 'percentage', 15.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 35000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, NULL, NULL, 0, 1, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(2, 'EMP002', 'Meera Kapoor', NULL, '9811110002', 'meera@kukusaloon.com', 'female', NULL, '2025-01-15', NULL, 'Lead Makeup Artist', 'Bridal & Makeup', 'beautician', 'percentage', 20.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 42000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, NULL, NULL, 0, 1, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(3, 'EMP003', 'Riya Verma', NULL, '9811110003', 'riya@kukusaloon.com', 'female', NULL, '2025-01-15', NULL, 'Spa Therapist', 'Wellness & Spa', 'therapist', 'percentage', 12.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 28000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, NULL, NULL, 0, 1, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(4, 'EMP004', 'Kabir Mehta', NULL, '9811110004', 'kabir@kukusaloon.com', 'male', NULL, '2025-01-15', NULL, 'Color Specialist', NULL, 'stylist', 'percentage', 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 32000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, 'data:image/jpeg;base64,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', '[-0.09845600000000000184829929139596060849726200103759765625,0.056582000000000000350386386571699404157698154449462890625,0.1250880000000000047410964043592684902250766754150390625,0.00098799999999999994597377206417831985163502395153045654296875,-0.05454900000000000026556534749033744446933269500732421875,-0.06317899999999999904876091250116587616503238677978515625,-0.045659999999999999198418976220636977814137935638427734375,-0.0195710000000000015896173266582991345785558223724365234375,0.11374199999999999588506938152931979857385158538818359375,-0.0628829999999999944559903042318182997405529022216796875,0.1745029999999999914539472456453950144350528717041015625,0.01241800000000000021860291354869332280941307544708251953125,-0.1559319999999999872830613867336069233715534210205078125,-0.14343600000000000793676235844031907618045806884765625,0.052780000000000000526245713672324200160801410675048828125,0.048004999999999999060751321167117566801607608795166015625,-0.14560899999999998843946968918316997587680816650390625,-0.0779640000000000055191407000165781937539577484130859375,0.0283410000000000016073808950523016392253339290618896484375,-0.10545300000000000506528152754981420002877712249755859375,0.0773149999999999948396833815422724001109600067138671875,0.047149000000000003407496507179530453868210315704345703125,0.03397200000000000219557705349870957434177398681640625,0.0213400000000000013289369604763123788870871067047119140625,-0.120006000000000001559641304993419907987117767333984375,-0.391604000000000007641887123099877499043941497802734375,-0.06104500000000000203836947321178740821778774261474609375,-0.1606059999999999987618792829380254261195659637451171875,0.06648400000000000142907907729750149883329868316650390625,-0.09997899999999999842703601871107821352779865264892578125,0.055225000000000003252953462151708663441240787506103515625,-0.011844000000000000361044527608100906945765018463134765625,-0.132921000000000011365131058482802473008632659912109375,0.00953200000000000054189985831953890738077461719512939453125,-0.056161999999999996646682376422177185304462909698486328125,0.065220000000000000195399252334027551114559173583984375,-0.0252709999999999983255616342603389057330787181854248046875,-0.0871389999999999942392747698249877430498600006103515625,0.164741999999999999548805362792336381971836090087890625,-0.06729100000000000358912899400820606388151645660400390625,-0.132738999999999995882404846270219422876834869384765625,-0.11463600000000000178612680201695184223353862762451171875,0.0185080000000000001458833054357455694116652011871337890625,0.205276999999999987256416034142603166401386260986328125,0.12649399999999999533173422605614177882671356201171875,0.049868999999999996664001855606329627335071563720703125,0.006501999999999999967081887319864108576439321041107177734375,0.0239700000000000017219559111936177941970527172088623046875,0.11678800000000000292033064397401176393032073974609375,-0.240327000000000012835954521506209857761859893798828125,0.09373599999999999987654319966168259270489215850830078125,0.1316829999999999945003992252168245613574981689453125,0.0760929999999999939763739575937506742775440216064453125,0.0171049999999999986777243776714385603554546833038330078125,0.1593529999999999946513895565658458508551120758056640625,-0.062036000000000000864641691578071913681924343109130859375,0.01516799999999999919164661577042352291755378246307373046875,0.033659000000000001417976847051249933429062366485595703125,-0.2227619999999999877982048701596795581281185150146484375,0.003661000000000000191568982899070761050097644329071044921875,-0.03523300000000000042899017671516048721969127655029296875,0.01466499999999999921673765612695206073112785816192626953125,-0.049899999999999999911182158029987476766109466552734375,-0.04475500000000000311306536104893893934786319732666015625,0.2063859999999999861319821548022446222603321075439453125,0.1178329999999999933013583586216554976999759674072265625,-0.057790000000000001090239010181903722696006298065185546875,-0.055472000000000000474731365329716936685144901275634765625,0.102188000000000001055155962603748776018619537353515625,-0.199579000000000006398437335519702173769474029541015625,-0.06251500000000000112354570092065841890871524810791015625,0.06783999999999999752642310113515122793614864349365234375,-0.0668600000000000027622348852673894725739955902099609375,-0.1475789999999999879687351267421036027371883392333984375,-0.2407720000000000137863054305853438563644886016845703125,0.04770499999999999740651901447563432157039642333984375,0.306682999999999983398168978965259157121181488037109375,0.159208999999999989416465950853307731449604034423828125,-0.11455300000000000204547490056938841007649898529052734375,0.044664000000000002310596158849875791929662227630615234375,-0.06831199999999999772359871030857902951538562774658203125,-0.0278540000000000002866595849582154187373816967010498046875,0.10120600000000000429078994557130499742925167083740234375,-0.007751000000000000077216011362679637386463582515716552734375,-0.10278700000000000336353167540437425486743450164794921875,0.036380000000000002613464999967618496157228946685791015625,-0.0843150000000000010569323194431490264832973480224609375,0.06697599999999999387245708248883602209389209747314453125,0.10167600000000000248778775358005077578127384185791015625,-0.0179260000000000009612310947204605326987802982330322265625,-0.0290249999999999987176924065579441958107054233551025390625,0.1802809999999999968078867595977499149739742279052734375,-0.0195929999999999993054444757945020683109760284423828125,0.041140000000000002955413691552166710607707500457763671875,0.00843200000000000025879298704012398957274854183197021484375,-0.029660999999999999865440969415431027300655841827392578125,-0.048993000000000001825650741693607415072619915008544921875,0.037222999999999999143351914199229213409125804901123046875,-0.067307000000000005712763595511205494403839111328125,-0.0213330000000000012672085603071536752395331859588623046875,0.2120720000000000105000452776948804967105388641357421875,-0.0244879999999999993509636198041334864683449268341064453125,0.0461290000000000033342217875542701222002506256103515625,0.08652500000000000468514116391816060058772563934326171875,-0.2201210000000000110986775325727649033069610595703125,0.07267200000000000048583359557596850208938121795654296875,0.017753999999999998948840840284901787526905536651611328125,-0.038903000000000000080380146982861333526670932769775390625,0.1110359999999999958131269295336096547544002532958984375,0.021474000000000000032418512319054570980370044708251953125,-0.184209000000000011620926443356438539922237396240234375,-0.062641000000000002234656903965515084564685821533203125,0.140846999999999999975131004248396493494510650634765625,-0.2288380000000000136228806013605208136141300201416015625,0.17123399999999999732125388618442229926586151123046875,0.1206440000000000012381207170619745738804340362548828125,-0.054041999999999999759747737471116124652326107025146484375,0.1681809999999999971631581274778000079095363616943359375,0.037319999999999999007460615985110052861273288726806640625,0.044872000000000002162270362759954878129065036773681640625,-0.037309000000000001884270517393815680406987667083740234375,-0.134321999999999996955324377267970703542232513427734375,-0.11691600000000000603161964818355045281350612640380859375,-0.0303929999999999998772093334764576866291463375091552734375,0.06986900000000000054978244179437751881778240203857421875,0.003461999999999999799715766357621760107576847076416015625,0.00711900000000000032773783686934621073305606842041015625,-0.002235000000000000007494005416219806647859513759613037109375]', 0, NULL, 1, '2026-12-27 17:52:00', '2026-12-27 22:18:18'),
(5, 'EMP005', 'Neha Joshi', NULL, '9811110005', 'neha@kukusaloon.com', 'female', NULL, '2025-01-15', NULL, 'Front Desk Executive', 'Reception', 'receptionist', 'percentage', 0.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 22000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, NULL, NULL, 0, 1, 1, '2026-12-27 17:52:00', '2026-12-27 22:15:12'),
(6, 'EMP006', 'Simran Kaur', NULL, '9811110006', 'simran@kukusaloon.com', 'female', NULL, '2025-01-15', NULL, 'Skin Aesthetician', 'Skincare', 'beautician', 'percentage', 12.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 30000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, NULL, NULL, 0, 1, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `employee_commissions`
--

CREATE TABLE `employee_commissions` (
  `COMM_ID` int(10) UNSIGNED NOT NULL,
  `EMP_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_ID` int(10) UNSIGNED NOT NULL,
  `ITEM_ID` int(10) UNSIGNED NOT NULL COMMENT 'invoice_item id',
  `COMM_TYPE` enum('fixed','percentage') NOT NULL DEFAULT 'percentage',
  `COMM_VALUE` decimal(10,2) NOT NULL,
  `EARNED_AMT` decimal(10,2) NOT NULL,
  `IS_PAID` tinyint(1) NOT NULL DEFAULT 0,
  `PAID_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_login`
--

CREATE TABLE `employee_login` (
  `EMP_CODE` varchar(20) NOT NULL,
  `PASSWORD_HASH` varchar(255) NOT NULL,
  `STATUS` enum('active','inactive','locked') NOT NULL DEFAULT 'active',
  `LOGIN_ATTEMPTS` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `LOCKED_UNTIL` datetime DEFAULT NULL,
  `LAST_LOGIN` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_login`
--

INSERT INTO `employee_login` (`EMP_CODE`, `PASSWORD_HASH`, `STATUS`, `LOGIN_ATTEMPTS`, `LOCKED_UNTIL`, `LAST_LOGIN`) VALUES
('EMP001', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, '2026-12-27 19:28:49'),
('EMP002', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, NULL),
('EMP003', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, NULL),
('EMP004', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, '2026-12-27 23:10:45'),
('EMP005', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, NULL),
('EMP006', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'active', 0, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employee_outlets`
--

CREATE TABLE `employee_outlets` (
  `EMP_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `IS_PRIMARY` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_outlets`
--

INSERT INTO `employee_outlets` (`EMP_ID`, `OUTLET_ID`, `IS_PRIMARY`) VALUES
(1, 1, 0),
(2, 1, 0),
(3, 1, 0),
(4, 1, 1),
(5, 2, 0),
(6, 2, 0);

-- --------------------------------------------------------

--
-- Table structure for table `employee_skills`
--

CREATE TABLE `employee_skills` (
  `MAPPING_ID` int(10) UNSIGNED NOT NULL,
  `EMP_ID` int(10) UNSIGNED NOT NULL,
  `SERVICE_ID` int(10) UNSIGNED NOT NULL,
  `PROFICIENCY_LVL` tinyint(3) UNSIGNED DEFAULT 5 COMMENT '1 to 5'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `ID` int(11) NOT NULL,
  `CATEGORY_ID` int(11) NOT NULL,
  `OUTLET_ID` int(11) NOT NULL,
  `AMOUNT` decimal(10,2) NOT NULL,
  `PAYMENT_MODE` enum('cash','upi','card','bank_transfer') DEFAULT 'cash',
  `DESCRIPTION` text DEFAULT NULL,
  `EXPENSE_DATE` date NOT NULL,
  `CREATED_BY` int(11) NOT NULL,
  `CREATED_AT` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`ID`, `CATEGORY_ID`, `OUTLET_ID`, `AMOUNT`, `PAYMENT_MODE`, `DESCRIPTION`, `EXPENSE_DATE`, `CREATED_BY`, `CREATED_AT`) VALUES
(1, 1, 1, 2400.00, 'upi', 'Fresh flowers & hospitality beverages', '2026-12-27', 1, '2026-12-27 17:52:00'),
(2, 2, 1, 4500.00, 'bank_transfer', 'Studio electricity & laundry', '2026-12-26', 1, '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `ID` int(11) NOT NULL,
  `NAME` varchar(100) NOT NULL,
  `DESCRIPTION` text DEFAULT NULL,
  `CREATED_AT` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`ID`, `NAME`, `DESCRIPTION`, `CREATED_AT`) VALUES
(1, 'Salary', NULL, '2026-04-28 09:54:56'),
(2, 'Rent', NULL, '2026-04-28 09:54:56'),
(3, 'Electricity', NULL, '2026-04-28 09:54:56'),
(4, 'Water', NULL, '2026-04-28 09:54:56'),
(5, 'Marketing', NULL, '2026-04-28 09:54:56'),
(6, 'Inventory Purchase', NULL, '2026-04-28 09:54:56'),
(7, 'Maintenance', NULL, '2026-04-28 09:54:56'),
(8, 'Pantry', NULL, '2026-04-28 09:54:56'),
(9, 'Others', NULL, '2026-04-28 09:54:56');

-- --------------------------------------------------------

--
-- Table structure for table `fa_admin_users`
--

CREATE TABLE `fa_admin_users` (
  `id` int(10) UNSIGNED NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','manager') NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_admin_users`
--

INSERT INTO `fa_admin_users` (`id`, `username`, `password_hash`, `full_name`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'admin', '$2y$10$HBtjg7v.1jRL4lG4Om/hr.zJIyHvcZAU/kaVSamQdB50Hm5nvw55K', 'KUKU Saloon HR', 'admin', 1, '2026-12-27 21:21:25', '2026-12-27 12:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `fa_attendance`
--

CREATE TABLE `fa_attendance` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `attendance_date` date NOT NULL,
  `in_time` time DEFAULT NULL,
  `out_time` time DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `total_minutes` int(11) NOT NULL DEFAULT 0,
  `last_action` enum('in','out') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_attendance_logs`
--

CREATE TABLE `fa_attendance_logs` (
  `log_id` int(11) NOT NULL,
  `attendance_id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `attendance_date` date NOT NULL,
  `log_type` enum('in','out') NOT NULL,
  `log_time` time NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_branches`
--

CREATE TABLE `fa_branches` (
  `branch_id` int(11) NOT NULL,
  `branch_name` varchar(100) NOT NULL,
  `branch_code` varchar(30) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `access_token` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_branches`
--

INSERT INTO `fa_branches` (`branch_id`, `branch_name`, `branch_code`, `mobile`, `address`, `is_active`, `access_token`, `created_at`) VALUES
(1, 'KUKU Saloon - Main Studio', 'KSM', NULL, 'Connaught Place, New Delhi', 1, 'kuku_ksm_token', '2026-12-27 12:22:00'),
(2, 'KUKU Saloon - West Lounge', 'KSW', NULL, 'Punjabi Bagh, New Delhi', 1, 'kuku_ksw_token', '2026-12-27 12:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `fa_company_announcements`
--

CREATE TABLE `fa_company_announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','alert') NOT NULL DEFAULT 'info',
  `expires_at` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_company_settings`
--

CREATE TABLE `fa_company_settings` (
  `id` int(11) NOT NULL,
  `company_name` varchar(150) DEFAULT NULL,
  `address_line1` varchar(150) DEFAULT NULL,
  `address_line2` varchar(150) DEFAULT NULL,
  `city` varchar(60) DEFAULT NULL,
  `state` varchar(60) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `gst_number` varchar(20) DEFAULT NULL,
  `cin_number` varchar(30) DEFAULT NULL,
  `pan_number` varchar(15) DEFAULT NULL,
  `tan_number` varchar(15) DEFAULT NULL,
  `footer_text` varchar(255) DEFAULT NULL,
  `authorized_signatory` varchar(100) DEFAULT NULL,
  `financial_year` varchar(10) DEFAULT NULL,
  `date_format` varchar(20) DEFAULT 'd-m-Y',
  `timezone` varchar(50) DEFAULT 'Asia/Kolkata',
  `currency` varchar(10) DEFAULT 'INR',
  `logo` mediumtext DEFAULT NULL,
  `logo_small` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_employees`
--

CREATE TABLE `fa_employees` (
  `emp_id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `emp_name` varchar(100) NOT NULL,
  `birthday` date DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `designation` varchar(60) DEFAULT NULL,
  `department` varchar(60) DEFAULT NULL,
  `joining_date` date DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `aadhar_number` varchar(12) DEFAULT NULL,
  `pf_number` varchar(30) DEFAULT NULL,
  `esi_number` varchar(30) DEFAULT NULL,
  `bank_account` varchar(30) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `bank_ifsc` varchar(11) DEFAULT NULL,
  `shift_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `allow_multiple` tinyint(1) NOT NULL DEFAULT 0,
  `face_descriptor` longtext DEFAULT NULL,
  `face_image` mediumtext DEFAULT NULL,
  `basic_salary` decimal(10,2) NOT NULL DEFAULT 0.00,
  `hra` decimal(10,2) NOT NULL DEFAULT 0.00,
  `da` decimal(10,2) NOT NULL DEFAULT 0.00,
  `other_allowances` decimal(10,2) NOT NULL DEFAULT 0.00,
  `pf_deduction` decimal(10,2) NOT NULL DEFAULT 0.00,
  `esi_deduction` decimal(10,2) NOT NULL DEFAULT 0.00,
  `required_monthly_hours` int(11) NOT NULL DEFAULT 225,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_employees`
--

INSERT INTO `fa_employees` (`emp_id`, `emp_code`, `emp_name`, `birthday`, `mobile`, `email`, `address`, `designation`, `department`, `joining_date`, `emergency_contact`, `aadhar_number`, `pf_number`, `esi_number`, `bank_account`, `bank_name`, `bank_ifsc`, `shift_id`, `is_active`, `allow_multiple`, `face_descriptor`, `face_image`, `basic_salary`, `hra`, `da`, `other_allowances`, `pf_deduction`, `esi_deduction`, `required_monthly_hours`, `created_at`, `updated_at`) VALUES
(1, 'EMP001', 'Aarav Sharma', NULL, '9811110001', 'aarav@kukusaloon.com', NULL, 'Senior Hair Stylist', 'Hair Studio', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 35000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL),
(2, 'EMP002', 'Meera Kapoor', NULL, '9811110002', 'meera@kukusaloon.com', NULL, 'Lead Makeup Artist', 'Bridal & Makeup', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 42000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL),
(3, 'EMP003', 'Riya Verma', NULL, '9811110003', 'riya@kukusaloon.com', NULL, 'Spa Therapist', 'Wellness & Spa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 28000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL),
(4, 'EMP004', 'Kabir Mehta', NULL, '9811110004', 'kabir@kukusaloon.com', NULL, 'Color Specialist', 'Hair Studio', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 32000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL),
(5, 'EMP005', 'Neha Joshi', NULL, '9811110005', 'neha@kukusaloon.com', NULL, 'Front Desk Executive', 'Reception', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 22000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL),
(6, 'EMP006', 'Simran Kaur', NULL, '9811110006', 'simran@kukusaloon.com', NULL, 'Skin Aesthetician', 'Skincare', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 0, NULL, NULL, 30000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 225, '2026-12-27 12:22:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fa_employee_branches`
--

CREATE TABLE `fa_employee_branches` (
  `emp_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_employee_branches`
--

INSERT INTO `fa_employee_branches` (`emp_id`, `branch_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 2),
(6, 2);

-- --------------------------------------------------------

--
-- Table structure for table `fa_employee_documents`
--

CREATE TABLE `fa_employee_documents` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `doc_type` enum('aadhar','pan','appointment','id_card','certificate','other') NOT NULL DEFAULT 'other',
  `doc_name` varchar(150) NOT NULL,
  `file_data` longtext NOT NULL,
  `file_mime` varchar(50) NOT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` varchar(20) NOT NULL DEFAULT 'employee',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_employee_login`
--

CREATE TABLE `fa_employee_login` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('active','inactive','locked') NOT NULL DEFAULT 'active',
  `login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_leave_balance`
--

CREATE TABLE `fa_leave_balance` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `year` smallint(6) NOT NULL,
  `allocated` decimal(5,1) NOT NULL DEFAULT 0.0,
  `used` decimal(5,1) NOT NULL DEFAULT 0.0,
  `pending` decimal(5,1) NOT NULL DEFAULT 0.0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_leave_requests`
--

CREATE TABLE `fa_leave_requests` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `from_date` date NOT NULL,
  `to_date` date NOT NULL,
  `days` decimal(4,1) NOT NULL DEFAULT 1.0,
  `half_day` tinyint(1) NOT NULL DEFAULT 0,
  `reason` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `admin_remark` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `fa_leave_types`
--

CREATE TABLE `fa_leave_types` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL,
  `code` varchar(20) NOT NULL,
  `max_days_per_year` int(11) NOT NULL DEFAULT 12,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_leave_types`
--

INSERT INTO `fa_leave_types` (`id`, `name`, `code`, `max_days_per_year`, `is_active`) VALUES
(1, 'Casual Leave', 'casual', 12, 1),
(2, 'Sick Leave', 'sick', 8, 1),
(3, 'Earned Leave', 'earned', 15, 1),
(4, 'Unpaid Leave', 'unpaid', 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `fa_shifts`
--

CREATE TABLE `fa_shifts` (
  `shift_id` int(11) NOT NULL,
  `shift_name` varchar(60) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `grace_minutes` int(11) NOT NULL DEFAULT 15,
  `ot_after_minutes` int(11) NOT NULL DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fa_shifts`
--

INSERT INTO `fa_shifts` (`shift_id`, `shift_name`, `start_time`, `end_time`, `grace_minutes`, `ot_after_minutes`, `is_active`, `created_at`) VALUES
(1, 'Morning Shift', '09:00:00', '18:00:00', 15, 30, 1, '2026-12-27 12:22:00'),
(2, 'Evening Shift', '12:00:00', '21:00:00', 15, 30, 1, '2026-12-27 12:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `FEEDBACK_ID` int(10) UNSIGNED NOT NULL,
  `TOKEN` varchar(40) NOT NULL,
  `INVOICE_ID` int(10) UNSIGNED DEFAULT NULL,
  `INVOICE_ITEM_ID` int(10) UNSIGNED DEFAULT NULL,
  `CUSTOMER_ID` int(10) UNSIGNED DEFAULT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `SERVICE_ID` int(10) UNSIGNED DEFAULT NULL,
  `SERVICE_NAME` varchar(120) DEFAULT NULL,
  `THERAPIST_ID` int(10) UNSIGNED DEFAULT NULL,
  `RATING` tinyint(3) UNSIGNED DEFAULT NULL,
  `COMMENTS` text DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `SUBMITTED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`FEEDBACK_ID`, `TOKEN`, `INVOICE_ID`, `INVOICE_ITEM_ID`, `CUSTOMER_ID`, `OUTLET_ID`, `SERVICE_ID`, `SERVICE_NAME`, `THERAPIST_ID`, `RATING`, `COMMENTS`, `CREATED_AT`, `SUBMITTED_AT`) VALUES
(1, 'kuku_fb_001', 1, NULL, 1, 1, 7, 'KUKU Glow HydraFacial', 6, 5, 'Amazing HydraFacial experience at KUKU Saloon!', '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(2, 'kuku_fb_002', 2, NULL, 4, 1, 5, 'Keratin Smooth Infusion', 1, 5, 'Aarav did a fantastic job with the Keratin treatment.', '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(3, '82e3121ddb12065f03ffc89dad860cc4', 5, 5, 11, 1, 8, '24K Gold Radiance Facial', 1, NULL, NULL, '2026-12-27 21:39:39', NULL),
(4, '9901d23210c818d4511c1053960490ca', 6, 6, 5, 1, 10, 'Royal Bridal Makeup Package', 4, NULL, NULL, '2026-12-27 22:07:49', NULL),
(5, '682305aa629288112fec986106740f81', 7, 7, 3, 1, 10, 'Royal Bridal Makeup Package', 3, NULL, NULL, '2026-12-27 22:15:52', NULL),
(6, 'a2b76ea5517463038cb565f16f6aad3d', 8, 8, 1, 1, 7, 'KUKU Glow HydraFacial', 6, NULL, NULL, '2026-12-27 22:26:39', NULL),
(7, 'ba80c1d51467a08ba43805d3212a1c1e', 9, 9, 3, 1, 7, 'KUKU Glow HydraFacial', 3, NULL, NULL, '2026-12-27 22:36:05', NULL),
(10, 'GEN-d52c496982cb66f320bd75cf', NULL, NULL, NULL, 1, NULL, 'General Experience', NULL, 5, NULL, '2026-12-27 22:43:50', '2026-12-27 22:43:50'),
(11, 'GEN-77a44a5e76d0f2366f6adbe9', NULL, NULL, NULL, 1, NULL, 'General Experience', NULL, 5, NULL, '2026-12-27 22:43:58', '2026-12-27 22:43:58');

-- --------------------------------------------------------

--
-- Table structure for table `held_bills`
--

CREATE TABLE `held_bills` (
  `HOLD_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `CUSTOMER_ID` int(10) UNSIGNED DEFAULT NULL,
  `CUSTOMER_NAME` varchar(150) DEFAULT NULL,
  `PAYLOAD` longtext NOT NULL,
  `ITEM_COUNT` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `TOTAL_AMOUNT` decimal(12,2) NOT NULL DEFAULT 0.00,
  `STATUS` enum('held','resumed','discarded') NOT NULL DEFAULT 'held',
  `CREATED_BY` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `RESUMED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `held_bills`
--

INSERT INTO `held_bills` (`HOLD_ID`, `OUTLET_ID`, `CUSTOMER_ID`, `CUSTOMER_NAME`, `PAYLOAD`, `ITEM_COUNT`, `TOTAL_AMOUNT`, `STATUS`, `CREATED_BY`, `CREATED_AT`, `RESUMED_AT`) VALUES
(1, 1, 1, 'Ananya Roy', '{\"lines\":[{\"type\":\"service\",\"id\":7,\"name\":\"KUKU Glow HydraFacial\",\"qty\":1,\"rate\":3500,\"original_rate\":3500,\"gst_rate\":18,\"hsn\":\"999722\",\"is_discountable\":1,\"employees\":[{\"id\":6,\"name\":\"Simran Kaur\",\"percent\":100}]}],\"customer_id\":\"1\",\"customer_name\":\"Ananya Roy\",\"outlet_id\":\"1\",\"pay_mode\":\"cash\",\"disc_type\":\"pct\",\"discount_value\":0,\"discount_remarks\":\"\",\"received\":\"3500\",\"approval_code\":\"\",\"pkg_id\":\"\",\"invoice_date\":\"2026-12-27\",\"split_rows\":[{\"mode\":\"cash\",\"amount\":0},{\"mode\":\"card\",\"amount\":0}]}', 1, 3500.00, 'resumed', 4, '2026-12-27 22:26:34', '2026-12-27 22:26:37'),
(2, 1, 3, 'Priya Malhotra', '{\"lines\":[{\"type\":\"service\",\"id\":2,\"name\":\"Classic Beard Grooming & Trim\",\"qty\":1,\"rate\":499,\"original_rate\":499,\"gst_rate\":18,\"hsn\":\"999722\",\"is_discountable\":1,\"employees\":[{\"id\":\"3\",\"name\":\"Riya Verma\",\"percent\":100}]}],\"customer_id\":\"3\",\"customer_name\":\"Priya Malhotra\",\"outlet_id\":\"1\",\"pay_mode\":\"cash\",\"disc_type\":\"pct\",\"discount_value\":0,\"discount_remarks\":\"\",\"received\":\"499\",\"approval_code\":\"\",\"pkg_id\":\"\",\"invoice_date\":\"2026-12-27\",\"split_rows\":[{\"mode\":\"cash\",\"amount\":0,\"ref\":\"\"},{\"mode\":\"upi\",\"amount\":0,\"ref\":\"\"}]}', 1, 499.00, 'resumed', 4, '2026-12-27 22:47:33', '2026-12-27 22:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `inventory_items`
--

CREATE TABLE `inventory_items` (
  `ITEM_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `ITEM_CODE` varchar(20) DEFAULT NULL,
  `BARCODE` varchar(50) DEFAULT NULL,
  `ITEM_NAME` varchar(120) DEFAULT NULL,
  `BRAND` varchar(80) DEFAULT NULL,
  `CATEGORY` varchar(80) DEFAULT NULL,
  `OPENING_STOCK` decimal(10,2) DEFAULT 0.00,
  `UOM` varchar(20) DEFAULT 'unit' COMMENT 'ml, gm, unit, bottle',
  `MIN_STOCK_LEVEL` decimal(10,2) DEFAULT 0.00,
  `QUANTITY` decimal(10,2) DEFAULT 0.00,
  `UNIT_COST` decimal(10,2) DEFAULT 0.00,
  `MRP` decimal(10,2) DEFAULT 0.00,
  `SELLING_PRICE` decimal(10,2) DEFAULT 0.00,
  `GST_RATE` decimal(5,2) DEFAULT 18.00,
  `HSN_CODE` varchar(20) DEFAULT NULL,
  `IS_RETAIL` tinyint(1) DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `IS_DISCOUNTABLE` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inventory_items`
--

INSERT INTO `inventory_items` (`ITEM_ID`, `OUTLET_ID`, `ITEM_CODE`, `BARCODE`, `ITEM_NAME`, `BRAND`, `CATEGORY`, `OPENING_STOCK`, `UOM`, `MIN_STOCK_LEVEL`, `QUANTITY`, `UNIT_COST`, `MRP`, `SELLING_PRICE`, `GST_RATE`, `HSN_CODE`, `IS_RETAIL`, `IS_ACTIVE`, `CREATED_AT`, `IS_DISCOUNTABLE`) VALUES
(1, 1, 'INV-001', NULL, 'Moroccan Argan Repair Serum 100ml', 'KUKU Pro', 'Hair Care', 25.00, 'bottle', 5.00, 22.00, 650.00, 1250.00, 1250.00, 18.00, '330590', 1, 1, '2026-12-27 17:52:00', 1),
(2, 1, 'INV-002', NULL, 'Keratin Smooth Shampoo 500ml', 'KUKU Pro', 'Hair Care', 20.00, 'bottle', 5.00, 18.00, 520.00, 999.00, 999.00, 18.00, '330510', 1, 1, '2026-12-27 17:52:00', 1),
(3, 1, 'INV-003', NULL, 'Hydra Glow Vitamin C Mask', 'Dermaluxe', 'Skincare', 15.00, 'jar', 5.00, 3.00, 900.00, 1800.00, 1800.00, 18.00, '330499', 0, 1, '2026-12-27 17:52:00', 1),
(4, 1, 'INV-004', NULL, 'Ammonia-Free Hair Color 60g', 'LuxeColor', 'Hair Color', 40.00, 'tube', 10.00, 33.00, 280.00, 550.00, 550.00, 18.00, '330590', 0, 1, '2026-12-27 17:52:00', 1),
(5, 2, 'INV-005', NULL, 'Lavender Essential Massage Oil 1L', 'Botanical', 'Spa Oils', 10.00, 'bottle', 3.00, 8.00, 1100.00, 2200.00, 2200.00, 18.00, '330129', 0, 1, '2026-12-27 17:52:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `INVOICE_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_NUMBER` varchar(30) NOT NULL,
  `CUSTOMER_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_DATE` date NOT NULL,
  `SUBTOTAL` decimal(10,2) NOT NULL DEFAULT 0.00,
  `DISCOUNT_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_remarks` varchar(255) DEFAULT NULL,
  `PACKAGE_CREDIT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TAXABLE_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `IGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TOTAL_TAX` decimal(10,2) NOT NULL DEFAULT 0.00,
  `GST_SCHEME` enum('regular','composition') NOT NULL DEFAULT 'regular',
  `GRAND_TOTAL` decimal(10,2) NOT NULL DEFAULT 0.00,
  `AMOUNT_PAID` decimal(10,2) NOT NULL DEFAULT 0.00,
  `BALANCE_DUE` decimal(10,2) NOT NULL DEFAULT 0.00,
  `PAYMENT_MODE` enum('cash','upi','card','package','multi','split','credit','discount_card') NOT NULL DEFAULT 'cash',
  `APPROVAL_CODE` varchar(40) DEFAULT NULL,
  `PAYMENT_STATUS` enum('paid','partial','unpaid') NOT NULL DEFAULT 'paid',
  `IS_CANCELLED` tinyint(1) NOT NULL DEFAULT 0,
  `CANCELLED_AT` datetime DEFAULT NULL,
  `CANCELLED_BY` int(10) UNSIGNED DEFAULT NULL,
  `CANCEL_REASON` varchar(255) DEFAULT NULL,
  `CASH_DISCOUNT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `UPI_DISCOUNT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CARD_CHARGES` decimal(10,2) NOT NULL DEFAULT 0.00,
  `NOTES` text DEFAULT NULL,
  `CREATED_BY` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`INVOICE_ID`, `OUTLET_ID`, `INVOICE_NUMBER`, `CUSTOMER_ID`, `INVOICE_DATE`, `SUBTOTAL`, `DISCOUNT_AMT`, `discount_remarks`, `PACKAGE_CREDIT`, `TAXABLE_AMT`, `CGST_AMT`, `SGST_AMT`, `IGST_AMT`, `TOTAL_TAX`, `GST_SCHEME`, `GRAND_TOTAL`, `AMOUNT_PAID`, `BALANCE_DUE`, `PAYMENT_MODE`, `APPROVAL_CODE`, `PAYMENT_STATUS`, `IS_CANCELLED`, `CANCELLED_AT`, `CANCELLED_BY`, `CANCEL_REASON`, `CASH_DISCOUNT`, `UPI_DISCOUNT`, `CARD_CHARGES`, `NOTES`, `CREATED_BY`, `CREATED_AT`) VALUES
(1, 1, 'KUKU-KSM-26-27-0001', 1, '2026-12-27', 3500.00, 0.00, NULL, 0.00, 2966.10, 266.95, 266.95, 0.00, 533.90, 'regular', 3500.00, 3500.00, 0.00, 'upi', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 1, '2026-12-27 17:52:00'),
(2, 1, 'KUKU-KSM-26-27-0002', 4, '2026-12-27', 6500.00, 0.00, NULL, 0.00, 5508.47, 495.76, 495.77, 0.00, 991.53, 'regular', 6500.00, 6500.00, 0.00, 'card', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 1, '2026-12-27 17:52:00'),
(3, 1, 'KUKU-KSM-26-27-0003', 3, '2026-12-26', 7500.00, 0.00, NULL, 0.00, 6355.93, 572.03, 572.04, 0.00, 1144.07, 'regular', 7500.00, 7500.00, 0.00, 'card', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 1, '2026-12-27 17:52:00'),
(4, 2, 'KUKU-KSW-26-27-0001', 6, '2026-12-25', 3200.00, 0.00, NULL, 0.00, 2711.86, 244.07, 244.07, 0.00, 488.14, 'regular', 3200.00, 3200.00, 0.00, 'cash', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 1, '2026-12-27 17:52:00'),
(5, 1, 'KUKU-KSM-26-27-0004', 11, '2026-12-27', 2800.00, 0.00, '', 0.00, 2372.88, 213.56, 213.56, 0.00, 427.12, 'regular', 2800.00, 2800.00, 0.00, 'cash', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 4, '2026-12-27 21:39:39'),
(6, 1, 'KUKU-KSM-26-27-0005', 5, '2026-12-27', 25000.00, 0.00, '', 0.00, 21186.44, 1906.78, 1906.78, 0.00, 3813.56, 'regular', 25000.00, 25000.00, 0.00, 'cash', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 4, '2026-12-27 22:07:49'),
(7, 1, 'KUKU-KSM-26-27-0006', 3, '2026-12-27', 25000.00, 0.00, '', 0.00, 21186.44, 1906.78, 1906.78, 0.00, 3813.56, 'regular', 25000.00, 25000.00, 0.00, 'cash', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 4, '2026-12-27 22:15:52'),
(8, 1, 'KUKU-KSM-26-27-0007', 1, '2026-12-27', 3500.00, 0.00, '', 0.00, 2966.10, 266.95, 266.95, 0.00, 533.90, 'regular', 3500.00, 3500.00, 0.00, 'cash', NULL, 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, NULL, 4, '2026-12-27 22:26:39'),
(9, 1, 'KUKU-KSM-26-27-0008', 3, '2026-12-27', 3500.00, 0.00, '', 0.00, 2966.10, 266.95, 266.95, 0.00, 533.90, 'regular', 3500.00, 3500.00, 0.00, 'split', 'SPLIT:cash+upi', 'paid', 0, NULL, NULL, NULL, 0.00, 0.00, 0.00, 'Split: CASH ₹500.00, UPI ₹3000.00', 4, '2026-12-27 22:36:05');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_counters`
--

CREATE TABLE `invoice_counters` (
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_counters`
--

INSERT INTO `invoice_counters` (`OUTLET_ID`, `FY_LABEL`, `LAST_NUMBER`) VALUES
(1, '26-27', 8),
(2, '26-27', 1);

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `ITEM_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_ID` int(10) UNSIGNED NOT NULL,
  `BOOKING_ID` int(10) UNSIGNED DEFAULT NULL,
  `SERVICE_ID` int(10) UNSIGNED DEFAULT NULL,
  `ASSIGNED_EMP_ID` int(10) UNSIGNED DEFAULT NULL,
  `SERVICE_NAME` varchar(120) NOT NULL,
  `HSN_CODE` varchar(20) DEFAULT NULL,
  `QTY` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `UNIT_PRICE` decimal(10,2) NOT NULL,
  `ORIGINAL_RATE` decimal(10,2) DEFAULT NULL,
  `DISCOUNT_PCT` decimal(5,2) NOT NULL DEFAULT 0.00,
  `DISCOUNT_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TAXABLE_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `GST_RATE` decimal(5,2) NOT NULL DEFAULT 18.00,
  `CGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `IGST_AMT` decimal(10,2) DEFAULT 0.00,
  `TOTAL_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `item_type` enum('service','product') NOT NULL DEFAULT 'service',
  `PRODUCT_ID` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`ITEM_ID`, `INVOICE_ID`, `BOOKING_ID`, `SERVICE_ID`, `ASSIGNED_EMP_ID`, `SERVICE_NAME`, `HSN_CODE`, `QTY`, `UNIT_PRICE`, `ORIGINAL_RATE`, `DISCOUNT_PCT`, `DISCOUNT_AMT`, `TAXABLE_AMT`, `GST_RATE`, `CGST_AMT`, `SGST_AMT`, `IGST_AMT`, `TOTAL_AMT`, `item_type`, `PRODUCT_ID`) VALUES
(1, 1, NULL, 7, 6, 'KUKU Glow HydraFacial', '999722', 1, 3500.00, 3500.00, 0.00, 0.00, 2966.10, 18.00, 266.95, 266.95, 0.00, 3500.00, 'service', NULL),
(2, 2, NULL, 5, 1, 'Keratin Smooth Infusion', '999722', 1, 6500.00, 6500.00, 0.00, 0.00, 5508.47, 18.00, 495.76, 495.77, 0.00, 6500.00, 'service', NULL),
(3, 3, NULL, 6, 4, 'Balayage Highlights', '999722', 1, 7500.00, 7500.00, 0.00, 0.00, 6355.93, 18.00, 572.03, 572.04, 0.00, 7500.00, 'service', NULL),
(4, 4, NULL, 12, 3, 'Aromatherapy Deep Tissue Spa', '999722', 1, 3200.00, 3200.00, 0.00, 0.00, 2711.86, 18.00, 244.07, 244.07, 0.00, 3200.00, 'service', NULL),
(5, 5, NULL, 8, NULL, '24K Gold Radiance Facial', NULL, 1, 2800.00, NULL, 0.00, 0.00, 2372.88, 18.00, 213.56, 213.56, 0.00, 2800.00, 'service', NULL),
(6, 6, NULL, 10, NULL, 'Royal Bridal Makeup Package', NULL, 1, 25000.00, NULL, 0.00, 0.00, 21186.44, 18.00, 1906.78, 1906.78, 0.00, 25000.00, 'service', NULL),
(7, 7, NULL, 10, NULL, 'Royal Bridal Makeup Package', NULL, 1, 25000.00, NULL, 0.00, 0.00, 21186.44, 18.00, 1906.78, 1906.78, 0.00, 25000.00, 'service', NULL),
(8, 8, NULL, 7, NULL, 'KUKU Glow HydraFacial', NULL, 1, 3500.00, NULL, 0.00, 0.00, 2966.10, 18.00, 266.95, 266.95, 0.00, 3500.00, 'service', NULL),
(9, 9, NULL, 7, NULL, 'KUKU Glow HydraFacial', NULL, 1, 3500.00, NULL, 0.00, 0.00, 2966.10, 18.00, 266.95, 266.95, 0.00, 3500.00, 'service', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inv_brands`
--

CREATE TABLE `inv_brands` (
  `BRAND_ID` int(10) UNSIGNED NOT NULL,
  `BRAND_NAME` varchar(100) NOT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inv_brands`
--

INSERT INTO `inv_brands` (`BRAND_ID`, `BRAND_NAME`, `IS_ACTIVE`) VALUES
(1, 'LOREAL', 1);

-- --------------------------------------------------------

--
-- Table structure for table `inv_categories`
--

CREATE TABLE `inv_categories` (
  `CAT_ID` int(10) UNSIGNED NOT NULL,
  `CAT_NAME` varchar(100) NOT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inv_categories`
--

INSERT INTO `inv_categories` (`CAT_ID`, `CAT_NAME`, `IS_ACTIVE`) VALUES
(1, 'SHMAPOO', 1);

-- --------------------------------------------------------

--
-- Table structure for table `inv_hsn`
--

CREATE TABLE `inv_hsn` (
  `HSN_CODE` varchar(20) NOT NULL,
  `GST_RATE` decimal(5,2) DEFAULT 18.00,
  `DESCRIPTION` text DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inv_hsn`
--

INSERT INTO `inv_hsn` (`HSN_CODE`, `GST_RATE`, `DESCRIPTION`, `IS_ACTIVE`) VALUES
('3304', 18.00, 'Beauty or make-up preparations', 1),
('3305', 18.00, 'Preparations for use on the hair', 1),
('9997', 18.00, 'Washing, cleaning and dyeing services', 1);

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `LEAVE_ID` int(10) UNSIGNED NOT NULL,
  `EMP_CODE` varchar(20) NOT NULL,
  `LEAVE_TYPE` enum('casual','sick','earned','unpaid') NOT NULL DEFAULT 'casual',
  `FROM_DATE` date NOT NULL,
  `TO_DATE` date NOT NULL,
  `TOTAL_DAYS` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `REASON` text DEFAULT NULL,
  `STATUS` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `APPROVED_BY` int(10) UNSIGNED DEFAULT NULL,
  `APPROVED_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `marketing_campaigns`
--

CREATE TABLE `marketing_campaigns` (
  `id` int(11) NOT NULL,
  `campaign_type` varchar(50) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `message_text` text DEFAULT NULL,
  `status` enum('sent','failed') DEFAULT 'sent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_log`
--

CREATE TABLE `notification_log` (
  `NOTIF_ID` int(10) UNSIGNED NOT NULL,
  `CHANNEL` enum('whatsapp','sms','email','telegram') NOT NULL,
  `RECIPIENT` varchar(120) NOT NULL,
  `MESSAGE_TYPE` varchar(60) DEFAULT NULL,
  `REFERENCE_ID` int(10) UNSIGNED DEFAULT NULL COMMENT 'booking_id / invoice_id',
  `STATUS` enum('sent','failed','pending') NOT NULL DEFAULT 'pending',
  `RESPONSE` text DEFAULT NULL,
  `SENT_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_log`
--

INSERT INTO `notification_log` (`NOTIF_ID`, `CHANNEL`, `RECIPIENT`, `MESSAGE_TYPE`, `REFERENCE_ID`, `STATUS`, `RESPONSE`, `SENT_AT`, `CREATED_AT`) VALUES
(1, 'email', 'owner@kukusaloon.com', 'ticket_new', 3, 'sent', NULL, '2026-12-27 21:17:53', '2026-12-27 21:17:53'),
(2, 'email', 'main@kukusaloon.com', 'ticket_new', 3, 'sent', NULL, '2026-12-27 21:17:53', '2026-12-27 21:17:53'),
(3, 'whatsapp', '919876543214', 'invoice', 6, 'sent', 'Hello Ishita Gupta,\n\nYour bill from *KUKU Saloon - Main Studio* for ₹25000.00 (Inv: KUKU-KSM-26-27-0005) is ready.\n\nView Bill: http://localhost/saloon/invoice.php?id=6\n\n_No Returns / Exchange • No Cash Refund_\n\nThank you for choosing KUKU Saloon!\n\nHow was your visit? Rate your services: http://localhost/saloon/feedback.php?t=9901d23210c818d4511c1053960490ca', '2026-12-27 22:07:54', '2026-12-27 22:07:54'),
(4, 'whatsapp', '919876543214', 'invoice', 6, 'sent', 'Hello Ishita Gupta,\n\nYour bill from *KUKU Saloon - Main Studio* for ₹25000.00 (Inv: KUKU-KSM-26-27-0005) is ready.\n\nView Bill: http://localhost/saloon/invoice.php?id=6\n\n_No Returns / Exchange • No Cash Refund_\n\nThank you for choosing KUKU Saloon!\n\nHow was your visit? Rate your services: http://localhost/saloon/feedback.php?t=9901d23210c818d4511c1053960490ca', '2026-12-27 22:11:47', '2026-12-27 22:11:47');

-- --------------------------------------------------------

--
-- Table structure for table `outlets`
--

CREATE TABLE `outlets` (
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_CODE` varchar(20) NOT NULL,
  `OUTLET_NAME` varchar(120) NOT NULL,
  `LOCATION` varchar(200) DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `CITY` varchar(80) DEFAULT NULL,
  `STATE` varchar(80) DEFAULT NULL,
  `PINCODE` varchar(10) DEFAULT NULL,
  `GST_NUMBER` varchar(20) DEFAULT NULL,
  `GST_SCHEME` enum('regular','composition') NOT NULL DEFAULT 'regular',
  `CONTACT_PHONE` varchar(20) DEFAULT NULL,
  `CONTACT_EMAIL` varchar(120) DEFAULT NULL,
  `WHATSAPP` varchar(20) DEFAULT NULL,
  `LOGO_PATH` varchar(255) DEFAULT NULL,
  `OPENING_TIME` time DEFAULT '09:00:00',
  `CLOSING_TIME` time DEFAULT '21:00:00',
  `INVOICE_HEADER` text DEFAULT NULL,
  `INVOICE_FOOTER` text DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `outlets`
--

INSERT INTO `outlets` (`OUTLET_ID`, `OUTLET_CODE`, `OUTLET_NAME`, `LOCATION`, `ADDRESS`, `CITY`, `STATE`, `PINCODE`, `GST_NUMBER`, `GST_SCHEME`, `CONTACT_PHONE`, `CONTACT_EMAIL`, `WHATSAPP`, `LOGO_PATH`, `OPENING_TIME`, `CLOSING_TIME`, `INVOICE_HEADER`, `INVOICE_FOOTER`, `IS_ACTIVE`, `CREATED_AT`, `UPDATED_AT`) VALUES
(1, 'KSM', 'KUKU Saloon - Main Studio', 'Connaught Place, New Delhi', '42 Luxury High Street, Connaught Place, New Delhi 110001', 'New Delhi', 'Delhi', '110001', '07AABCK1234F1Z5', 'regular', '9811001122', 'main@kukusaloon.com', NULL, NULL, '09:00:00', '21:00:00', 'KUKU Saloon — Main Studio', NULL, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00'),
(2, 'KSW', 'KUKU Saloon - West Lounge', 'Punjabi Bagh, New Delhi', '18 Club Road, Punjabi Bagh, New Delhi 110026', 'New Delhi', 'Delhi', '110026', '07AABCK1234F1Z5', 'regular', '9811003344', 'west@kukusaloon.com', NULL, NULL, '09:00:00', '21:00:00', 'KUKU Saloon — West Lounge', NULL, 1, '2026-12-27 17:52:00', '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `packages`
--

CREATE TABLE `packages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('service','membership','wallet','session','combo') NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `wallet_value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `validity_days` int(11) NOT NULL DEFAULT 365,
  `discount_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `packages`
--

INSERT INTO `packages` (`id`, `name`, `type`, `price`, `wallet_value`, `validity_days`, `discount_percent`, `start_date`, `end_date`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'KUKU Gold Wallet 15K', 'wallet', 10000.00, 15000.00, 365, 0.00, NULL, NULL, 1, '2026-12-27 12:22:00', '2026-12-27 12:22:00'),
(2, 'KUKU Bridal Glow Series', 'service', 18000.00, 0.00, 180, 0.00, NULL, NULL, 1, '2026-12-27 12:22:00', '2026-12-27 12:22:00'),
(3, 'KUKU VIP Membership', 'membership', 5000.00, 0.00, 365, 20.00, NULL, NULL, 1, '2026-12-27 12:22:00', '2026-12-27 12:22:00'),
(4, 'NEw ', 'wallet', 97.00, 0.00, 365, 0.00, NULL, NULL, 0, '2026-12-27 13:31:01', '2026-12-27 13:31:04');

-- --------------------------------------------------------

--
-- Table structure for table `package_items`
--

CREATE TABLE `package_items` (
  `id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `item_type` enum('service','product') NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `package_transactions`
--

CREATE TABLE `package_transactions` (
  `id` int(11) NOT NULL,
  `customer_package_id` int(11) NOT NULL,
  `used_amount` decimal(10,2) DEFAULT 0.00,
  `used_sessions` int(11) DEFAULT 0,
  `bill_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_splits`
--

CREATE TABLE `payment_splits` (
  `SPLIT_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_ID` int(10) UNSIGNED NOT NULL,
  `PAYMENT_MODE` enum('cash','upi','card','package') NOT NULL,
  `AMOUNT` decimal(10,2) NOT NULL,
  `REFERENCE` varchar(60) DEFAULT NULL COMMENT 'UPI ref / card last4 / txn id',
  `WALLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_splits`
--

INSERT INTO `payment_splits` (`SPLIT_ID`, `INVOICE_ID`, `PAYMENT_MODE`, `AMOUNT`, `REFERENCE`, `WALLET_ID`, `CREATED_AT`) VALUES
(1, 1, 'upi', 3500.00, NULL, NULL, '2026-12-27 17:52:00'),
(2, 2, 'card', 6500.00, NULL, NULL, '2026-12-27 17:52:00'),
(3, 3, 'card', 7500.00, NULL, NULL, '2026-12-27 17:52:00'),
(4, 4, 'cash', 3200.00, NULL, NULL, '2026-12-27 17:52:00'),
(5, 9, 'cash', 500.00, NULL, NULL, '2026-12-27 22:36:05'),
(6, 9, 'upi', 3000.00, NULL, NULL, '2026-12-27 22:36:05');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_code` varchar(20) NOT NULL,
  `product_name` varchar(120) NOT NULL,
  `category` varchar(80) DEFAULT NULL,
  `mrp` decimal(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `gst_rate` decimal(5,2) DEFAULT 18.00,
  `hsn_code` varchar(20) DEFAULT NULL,
  `stock_qty` decimal(10,2) DEFAULT 0.00,
  `low_stock_alert` decimal(10,2) DEFAULT 5.00,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `PURCHASE_ID` int(10) UNSIGNED NOT NULL,
  `PURCHASE_NUMBER` varchar(30) NOT NULL,
  `SUPPLIER_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `PURCHASE_DATE` date NOT NULL,
  `INVOICE_REF` varchar(60) DEFAULT NULL,
  `SUBTOTAL` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TAXABLE_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `IGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TOTAL_TAX` decimal(10,2) NOT NULL DEFAULT 0.00,
  `GRAND_TOTAL` decimal(10,2) NOT NULL DEFAULT 0.00,
  `AMOUNT_PAID` decimal(10,2) NOT NULL DEFAULT 0.00,
  `BALANCE_DUE` decimal(10,2) NOT NULL DEFAULT 0.00,
  `PAYMENT_STATUS` enum('paid','partial','unpaid') NOT NULL DEFAULT 'unpaid',
  `NOTES` varchar(255) DEFAULT NULL,
  `CREATED_BY` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_counters`
--

CREATE TABLE `purchase_counters` (
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `purchase_items`
--

CREATE TABLE `purchase_items` (
  `PURCHASE_ITEM_ID` int(10) UNSIGNED NOT NULL,
  `PURCHASE_ID` int(10) UNSIGNED NOT NULL,
  `ITEM_ID` int(10) UNSIGNED NOT NULL,
  `ITEM_NAME` varchar(150) NOT NULL,
  `HSN_CODE` varchar(20) DEFAULT NULL,
  `QTY` decimal(10,2) NOT NULL,
  `UNIT_COST` decimal(10,2) NOT NULL,
  `GST_RATE` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TAXABLE_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TOTAL_AMT` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `ROOM_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `ROOM_CODE` varchar(20) NOT NULL,
  `ROOM_NAME` varchar(80) NOT NULL,
  `ROOM_TYPE` enum('standard','deluxe','vip','couple','suite') NOT NULL DEFAULT 'standard',
  `CAPACITY` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `LIVE_STATUS` enum('free','occupied','cleaning','maintenance') NOT NULL DEFAULT 'free',
  `DISPLAY_ORDER` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `NOTES` varchar(255) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`ROOM_ID`, `OUTLET_ID`, `ROOM_CODE`, `ROOM_NAME`, `ROOM_TYPE`, `CAPACITY`, `LIVE_STATUS`, `DISPLAY_ORDER`, `IS_ACTIVE`, `NOTES`, `CREATED_AT`) VALUES
(1, 1, 'RM-01', 'Lotus Serenity Suite', 'deluxe', 1, 'free', 1, 1, NULL, '2026-12-27 17:52:00'),
(2, 1, 'RM-02', 'Amber Royal Couple Suite', 'couple', 2, 'occupied', 2, 1, NULL, '2026-12-27 17:52:00'),
(3, 1, 'RM-03', 'Hydra Skin Studio', 'standard', 1, 'cleaning', 3, 1, NULL, '2026-12-27 17:52:00'),
(4, 2, 'RM-W1', 'Orchid Wellness Room', 'vip', 1, 'maintenance', 1, 1, NULL, '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `salon_stations`
--

CREATE TABLE `salon_stations` (
  `STATION_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED NOT NULL,
  `STATION_CODE` varchar(20) NOT NULL,
  `STATION_NAME` varchar(80) NOT NULL,
  `STATION_TYPE` enum('hair','skin','makeup','pedicure','manicure','general') NOT NULL DEFAULT 'hair',
  `LIVE_STATUS` enum('free','occupied','cleaning','maintenance') NOT NULL DEFAULT 'free',
  `DISPLAY_ORDER` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `salon_stations`
--

INSERT INTO `salon_stations` (`STATION_ID`, `OUTLET_ID`, `STATION_CODE`, `STATION_NAME`, `STATION_TYPE`, `LIVE_STATUS`, `DISPLAY_ORDER`, `IS_ACTIVE`, `CREATED_AT`) VALUES
(1, 1, '', '', 'hair', 'free', 0, 1, '2026-12-27 17:52:00'),
(2, 1, 'CH-02', 'Styling Chair 02', 'hair', 'occupied', 2, 1, '2026-12-27 17:52:00'),
(3, 1, '', '', 'hair', 'occupied', 0, 1, '2026-12-27 17:52:00'),
(4, 1, '', '', 'hair', 'occupied', 0, 1, '2026-12-27 17:52:00'),
(5, 2, '', '', 'hair', 'occupied', 0, 1, '2026-12-27 17:52:00'),
(6, 2, 'WCH-02', 'West Lounge Chair 02', 'hair', 'free', 2, 1, '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `schemes`
--

CREATE TABLE `schemes` (
  `SCHEME_ID` int(10) UNSIGNED NOT NULL,
  `SCHEME_NAME` varchar(120) NOT NULL,
  `SCHEME_TYPE` enum('flat_discount','pct_discount','buy_x_get_y','free_service','membership') NOT NULL,
  `DISCOUNT_VALUE` decimal(10,2) DEFAULT 0.00,
  `DISCOUNT_PCT` decimal(5,2) DEFAULT 0.00,
  `MIN_PURCHASE` decimal(10,2) DEFAULT 0.00,
  `VALID_FROM` date DEFAULT NULL,
  `VALID_TO` date DEFAULT NULL,
  `APPLICABLE_ON` enum('all','service','package') NOT NULL DEFAULT 'all',
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `SERVICE_ID` int(10) UNSIGNED NOT NULL,
  `CAT_ID` int(10) UNSIGNED DEFAULT NULL,
  `SERVICE_CODE` varchar(20) NOT NULL,
  `SERVICE_NAME` varchar(120) NOT NULL,
  `COLOR_CODE` varchar(20) DEFAULT '#6f42c1',
  `DESCRIPTION` text DEFAULT NULL,
  `DURATION_MINS` smallint(5) UNSIGNED NOT NULL DEFAULT 60,
  `PRICE` decimal(10,2) NOT NULL DEFAULT 0.00,
  `GST_RATE` decimal(5,2) NOT NULL DEFAULT 18.00,
  `HSN_CODE` varchar(20) DEFAULT '999721',
  `GENDER_FOR` enum('both','female','male') NOT NULL DEFAULT 'both',
  `REMINDER_DAYS` int(10) UNSIGNED DEFAULT 30,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `next_service_reminder_days` int(5) DEFAULT NULL,
  `IS_DISCOUNTABLE` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`SERVICE_ID`, `CAT_ID`, `SERVICE_CODE`, `SERVICE_NAME`, `COLOR_CODE`, `DESCRIPTION`, `DURATION_MINS`, `PRICE`, `GST_RATE`, `HSN_CODE`, `GENDER_FOR`, `REMINDER_DAYS`, `IS_ACTIVE`, `CREATED_AT`, `next_service_reminder_days`, `IS_DISCOUNTABLE`) VALUES
(1, 1, 'KS-H01', 'Signature Haircut & Blowdry', '#6f42c1', NULL, 45, 999.00, 18.00, '999722', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(2, 1, 'KS-H02', 'Classic Beard Grooming & Trim', '#6f42c1', NULL, 30, 499.00, 18.00, '999722', 'male', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(3, 1, 'KS-H03', 'Luxury Silk Blowout', '#6f42c1', NULL, 45, 1299.00, 18.00, '999722', 'female', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(4, 2, 'KS-C01', 'Global Hair Color', '#6f42c1', NULL, 120, 4500.00, 18.00, '999722', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(5, 2, 'KS-C02', 'Keratin Smooth Infusion', '#6f42c1', NULL, 150, 6500.00, 18.00, '999722', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(6, 2, 'KS-C03', 'Balayage Highlights', '#6f42c1', NULL, 180, 7500.00, 18.00, '999722', 'female', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(7, 3, 'KS-F01', 'KUKU Glow HydraFacial', '#6f42c1', NULL, 60, 3500.00, 18.00, '999722', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(8, 3, 'KS-F02', '24K Gold Radiance Facial', '#6f42c1', NULL, 60, 2800.00, 18.00, '999722', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(9, 4, 'KS-M01', 'HD Party Makeup & Hair', '#6f42c1', NULL, 90, 5500.00, 18.00, '999722', 'female', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(10, 4, 'KS-M02', 'Royal Bridal Makeup Package', '#6f42c1', NULL, 180, 25000.00, 18.00, '999722', 'female', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(11, 5, 'KS-S01', 'Swedish Relaxation Massage', '#6f42c1', NULL, 60, 2499.00, 18.00, '999723', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(12, 5, 'KS-S02', 'Aromatherapy Deep Tissue Spa', '#6f42c1', NULL, 75, 3200.00, 18.00, '999723', 'both', 30, 1, '2026-12-27 17:52:00', NULL, 1),
(13, 3, 'SH1', 'Shaving', '#6f42c1', '', 10, 60.00, 0.00, '999721', 'both', 30, 1, '2026-12-27 22:13:31', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `service_categories`
--

CREATE TABLE `service_categories` (
  `CAT_ID` int(10) UNSIGNED NOT NULL,
  `CAT_NAME` varchar(80) NOT NULL,
  `CAT_TYPE` enum('spa','salon') NOT NULL DEFAULT 'spa',
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_categories`
--

INSERT INTO `service_categories` (`CAT_ID`, `CAT_NAME`, `CAT_TYPE`, `IS_ACTIVE`) VALUES
(1, 'Haircut & Styling', 'salon', 1),
(2, 'Hair Color & Treatments', 'salon', 1),
(3, 'Facials & Skincare', 'spa', 1),
(4, 'Bridal & Party Makeup', 'salon', 1),
(5, 'Spa & Body Therapies', 'spa', 1),
(6, 'Shaving', 'salon', 1);

-- --------------------------------------------------------

--
-- Table structure for table `service_consumption`
--

CREATE TABLE `service_consumption` (
  `CONSUME_ID` int(10) UNSIGNED NOT NULL,
  `SERVICE_ID` int(10) UNSIGNED NOT NULL,
  `PRODUCT_ID` int(10) UNSIGNED NOT NULL,
  `QTY_CONSUMED` decimal(10,2) NOT NULL COMMENT 'per service usage'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `service_employee_map`
--

CREATE TABLE `service_employee_map` (
  `MAP_ID` int(10) UNSIGNED NOT NULL,
  `INVOICE_ID` int(10) UNSIGNED NOT NULL,
  `ITEM_ID` int(10) UNSIGNED NOT NULL,
  `EMPLOYEE_ID` int(10) UNSIGNED NOT NULL,
  `SPLIT_PERCENTAGE` decimal(5,2) DEFAULT 100.00,
  `ALLOCATED_AMOUNT` decimal(10,2) DEFAULT 0.00,
  `ALLOCATED_DISCOUNT` decimal(10,2) DEFAULT 0.00,
  `CREATED_AT` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_employee_map`
--

INSERT INTO `service_employee_map` (`MAP_ID`, `INVOICE_ID`, `ITEM_ID`, `EMPLOYEE_ID`, `SPLIT_PERCENTAGE`, `ALLOCATED_AMOUNT`, `ALLOCATED_DISCOUNT`, `CREATED_AT`) VALUES
(1, 5, 5, 1, 100.00, 2372.88, 0.00, '2026-12-27 21:39:39'),
(2, 6, 6, 4, 100.00, 21186.44, 0.00, '2026-12-27 22:07:49'),
(3, 7, 7, 3, 50.00, 10593.22, 0.00, '2026-12-27 22:15:52'),
(4, 7, 7, 4, 50.00, 10593.22, 0.00, '2026-12-27 22:15:52'),
(5, 8, 8, 6, 100.00, 2966.10, 0.00, '2026-12-27 22:26:39'),
(6, 9, 9, 3, 100.00, 2966.10, 0.00, '2026-12-27 22:36:05');

-- --------------------------------------------------------

--
-- Table structure for table `shifts`
--

CREATE TABLE `shifts` (
  `SHIFT_ID` int(10) UNSIGNED NOT NULL,
  `SHIFT_NAME` varchar(60) NOT NULL,
  `START_TIME` time NOT NULL,
  `END_TIME` time NOT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shifts`
--

INSERT INTO `shifts` (`SHIFT_ID`, `SHIFT_NAME`, `START_TIME`, `END_TIME`, `IS_ACTIVE`) VALUES
(1, 'Morning Shift', '09:00:00', '18:00:00', 1),
(2, 'Evening Shift', '12:00:00', '21:00:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `staff_roster`
--

CREATE TABLE `staff_roster` (
  `ROSTER_ID` int(11) NOT NULL,
  `EMP_ID` int(11) NOT NULL,
  `OFF_DAY` int(11) DEFAULT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `OFF_DATE` date DEFAULT NULL,
  `TYPE` enum('weekly','leave') DEFAULT 'weekly',
  `CREATED_AT` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `TRANS_ID` int(10) UNSIGNED NOT NULL,
  `PRODUCT_ID` int(10) UNSIGNED NOT NULL,
  `TRANS_TYPE` enum('purchase','consumption','adjustment','return','transfer','issue') NOT NULL,
  `QTY` decimal(10,2) NOT NULL,
  `REFERENCE` varchar(60) DEFAULT NULL COMMENT 'invoice_id / remark',
  `CREATED_BY` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_transactions`
--

INSERT INTO `stock_transactions` (`TRANS_ID`, `PRODUCT_ID`, `TRANS_TYPE`, `QTY`, `REFERENCE`, `CREATED_BY`, `CREATED_AT`) VALUES
(1, 4, 'issue', 1.00, '', 4, '2026-12-27 22:37:57');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `SUPPLIER_ID` int(10) UNSIGNED NOT NULL,
  `SUPPLIER_CODE` varchar(20) NOT NULL,
  `SUPPLIER_NAME` varchar(150) NOT NULL,
  `CONTACT_PERSON` varchar(120) DEFAULT NULL,
  `PHONE` varchar(20) DEFAULT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `GST_NUMBER` varchar(20) DEFAULT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`SUPPLIER_ID`, `SUPPLIER_CODE`, `SUPPLIER_NAME`, `CONTACT_PERSON`, `PHONE`, `EMAIL`, `ADDRESS`, `GST_NUMBER`, `OUTLET_ID`, `IS_ACTIVE`, `CREATED_AT`) VALUES
(1, 'SUP-01', 'Luxe Beauty Distributors', 'Rohan Malhotra', '9810098100', 'orders@luxebeauty.in', 'Okhla Phase II, New Delhi', '07AAACL1111A1Z1', 1, 1, '2026-12-27 17:52:00'),
(2, 'SUP-02', 'Botanical Spa Essentials', 'Ananya Sen', '9810098200', 'supply@botanicalspa.in', 'Noida Sector 63, UP', '09AAACB2222B1Z2', 1, 1, '2026-12-27 17:52:00');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `SETTING_KEY` varchar(80) NOT NULL,
  `SETTING_VALUE` text DEFAULT NULL,
  `DESCRIPTION` varchar(255) DEFAULT NULL,
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`SETTING_KEY`, `SETTING_VALUE`, `DESCRIPTION`, `UPDATED_AT`) VALUES
('booking_advance_days', '30', 'Max days ahead for booking', '2026-04-07 06:53:39'),
('booking_counter', '103', 'Last booking number', '2026-12-28 15:44:06'),
('booking_ref_prefix', 'BK', 'Booking reference prefix', '2026-04-07 06:53:39'),
('business_preset', 'enterprise', NULL, '2026-12-27 18:47:22'),
('business_type', 'both', 'Type of business: spa, salon, or both', '2026-12-27 18:47:22'),
('company_name', 'KUKU Saloon', 'Legal company name', '2026-12-27 17:47:17'),
('currency_symbol', '₹', 'Currency symbol', '2026-04-07 06:53:39'),
('default_hsn', '999721', 'Default HSN for spa services', '2026-04-07 06:53:39'),
('default_print_format', 'thermal', NULL, '2026-08-04 14:09:39'),
('enabled_modules', '\"all\"', NULL, '2026-12-27 18:47:22'),
('face_match_threshold', '0.5', 'Face recognition threshold (lower=stricter)', '2026-04-07 06:53:39'),
('gst_cgst_rate', '2.5', 'CGST %', '2026-06-25 11:23:02'),
('gst_sgst_rate', '2.5', 'SGST %', '2026-06-25 11:23:02'),
('invoice_counter', '0', 'Last invoice number', '2026-07-09 04:08:48'),
('invoice_prefix', 'KUKU', 'Invoice number prefix', '2026-12-27 17:47:17'),
('late_threshold_mins', '15', 'Minutes after shift start to mark as late', '2026-04-07 06:53:39'),
('login_background_image', '/assets/uploads/login_bg_1783563395.png', NULL, '2026-07-09 02:18:11'),
('loyalty_points_per_100', '1', NULL, '2026-04-28 00:20:28'),
('owner_pin', '1234', NULL, '2026-06-18 09:35:56'),
('print_enabled', 'YES', 'Enable thermal printing options after billing', '2026-04-28 09:25:46'),
('smtp_from_name', 'KUKU Saloon', 'From name for emails', '2026-12-27 18:45:04'),
('smtp_host', 'smtp.gmail.com', 'SMTP server', '2026-04-07 06:53:39'),
('smtp_pass', '', 'SMTP password', '2026-04-07 06:53:39'),
('smtp_port', '587', 'SMTP port', '2026-04-07 06:53:39'),
('smtp_user', 'owner', 'SMTP username', '2026-07-09 06:42:31'),
('tax_mode', 'inclusive', NULL, '2026-07-16 12:21:46'),
('telegram_bot_token', '', 'Telegram Bot Token', '2026-04-07 06:53:39'),
('telegram_chat_id', '', 'Telegram Chat ID for alerts', '2026-04-07 06:53:39'),
('whatsapp_api_key', '', 'WhatsApp Business API key', '2026-04-07 06:53:39'),
('whatsapp_api_link', 'https://api.whatsapp.com/send?phone={mobile}&text={message}', 'WhatsApp API URL template', '2026-04-28 09:20:42'),
('whatsapp_enabled', 'YES', 'Enable WhatsApp billing notifications', '2026-04-28 09:20:42'),
('whatsapp_phone_id', '', 'WhatsApp Phone ID', '2026-04-07 06:53:39');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `TICKET_ID` int(10) UNSIGNED NOT NULL,
  `TICKET_NUMBER` varchar(30) NOT NULL,
  `TOKEN` varchar(40) NOT NULL,
  `CUSTOMER_ID` int(10) UNSIGNED NOT NULL,
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL,
  `INVOICE_ID` int(10) UNSIGNED DEFAULT NULL,
  `BOOKING_ID` int(10) UNSIGNED DEFAULT NULL,
  `SUBJECT` varchar(200) NOT NULL,
  `DESCRIPTION` text NOT NULL,
  `PRIORITY` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `STATUS` enum('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `ASSIGNED_TO` int(10) UNSIGNED DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `RESOLVED_AT` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`TICKET_ID`, `TICKET_NUMBER`, `TOKEN`, `CUSTOMER_ID`, `OUTLET_ID`, `INVOICE_ID`, `BOOKING_ID`, `SUBJECT`, `DESCRIPTION`, `PRIORITY`, `STATUS`, `ASSIGNED_TO`, `CREATED_AT`, `UPDATED_AT`, `RESOLVED_AT`) VALUES
(1, 'TKT-26-27-0001', 'kuku_tkt_001', 1, 1, NULL, NULL, 'Reschedule bridal trial slot', 'Client requested shifting trial slot to Friday 4 PM.', 'medium', 'open', NULL, '2026-12-27 17:52:00', '2026-12-27 17:52:00', NULL),
(2, 'TKT-26-27-0002', 'kuku_tkt_002', 3, 1, NULL, NULL, 'Request GST invoice copy', 'Sent PDF copy of GST invoice to client email.', 'low', 'resolved', NULL, '2026-12-27 17:52:00', '2026-12-27 17:52:00', NULL),
(3, 'TKT-26-27-0003', '7be4e19e3e64a4359845e9255eeb3422', 1, 1, NULL, NULL, 'dff', 'ff', 'medium', 'open', NULL, '2026-12-27 21:17:52', '2026-12-27 21:17:52', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ticket_counters`
--

CREATE TABLE `ticket_counters` (
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ticket_counters`
--

INSERT INTO `ticket_counters` (`FY_LABEL`, `LAST_NUMBER`) VALUES
('26-27', 3);

-- --------------------------------------------------------

--
-- Table structure for table `ticket_replies`
--

CREATE TABLE `ticket_replies` (
  `REPLY_ID` int(10) UNSIGNED NOT NULL,
  `TICKET_ID` int(10) UNSIGNED NOT NULL,
  `AUTHOR_TYPE` enum('customer','staff') NOT NULL,
  `AUTHOR_USER_ID` int(10) UNSIGNED DEFAULT NULL,
  `MESSAGE` text NOT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `USER_ID` int(10) UNSIGNED NOT NULL,
  `USERNAME` varchar(60) NOT NULL,
  `PASSWORD_HASH` varchar(255) NOT NULL,
  `FULL_NAME` varchar(120) NOT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `MOBILE` varchar(20) DEFAULT NULL,
  `ROLE` enum('superadmin','owner','outlet_admin','cashier','employee') NOT NULL DEFAULT 'employee',
  `OUTLET_ID` int(10) UNSIGNED DEFAULT NULL COMMENT 'NULL = all outlets (owner)',
  `ALLOWED_MODULES` text DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `LAST_LOGIN` datetime DEFAULT NULL,
  `LOGIN_ATTEMPTS` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `LOCKED_UNTIL` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`USER_ID`, `USERNAME`, `PASSWORD_HASH`, `FULL_NAME`, `EMAIL`, `MOBILE`, `ROLE`, `OUTLET_ID`, `ALLOWED_MODULES`, `IS_ACTIVE`, `LAST_LOGIN`, `LOGIN_ATTEMPTS`, `LOCKED_UNTIL`, `CREATED_AT`) VALUES
(1, 'owner', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'KUKU Owner', 'owner@kukusaloon.com', '9811000001', 'owner', NULL, NULL, 1, '2026-12-27 23:13:19', 0, NULL, '2026-12-27 17:52:00'),
(2, 'admin_main', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'Main Studio Manager', 'main@kukusaloon.com', '9811001122', 'outlet_admin', 1, NULL, 1, '2026-12-27 21:36:04', 0, NULL, '2026-12-27 17:52:00'),
(3, 'admin_west', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'West Lounge Manager', 'west@kukusaloon.com', '9811003344', 'outlet_admin', 2, NULL, 1, NULL, 0, NULL, '2026-12-27 17:52:00'),
(4, 'superadmin', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'Platform Super Admin', 'superadmin@kukusaloon.com', '9811000000', 'superadmin', NULL, NULL, 1, '2026-12-27 23:10:44', 0, NULL, '2026-12-27 18:48:47'),
(5, 'staff', '$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i', 'staff', NULL, '9811110099', 'employee', 1, NULL, 1, '2026-12-27 22:15:12', 0, NULL, '2026-12-27 19:03:06');

-- --------------------------------------------------------

--
-- Table structure for table `website_cms`
--

CREATE TABLE `website_cms` (
  `id` int(11) NOT NULL,
  `config_key` varchar(64) NOT NULL DEFAULT 'main',
  `config_json` longtext NOT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`ATTEND_ID`),
  ADD UNIQUE KEY `uq_emp_date` (`EMP_CODE`,`ATTEND_DATE`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`),
  ADD KEY `idx_attendance_date` (`ATTEND_DATE`);

--
-- Indexes for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD PRIMARY KEY (`LOG_ID`),
  ADD KEY `ATTEND_ID` (`ATTEND_ID`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`LOG_ID`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`BOOKING_ID`),
  ADD UNIQUE KEY `BOOKING_REF` (`BOOKING_REF`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`),
  ADD KEY `SERVICE_ID` (`SERVICE_ID`),
  ADD KEY `ROOM_ID` (`ROOM_ID`),
  ADD KEY `idx_bookings_date_outlet` (`BOOKING_DATE`,`OUTLET_ID`),
  ADD KEY `idx_bookings_customer` (`CUSTOMER_ID`),
  ADD KEY `idx_bookings_therapist` (`THERAPIST_ID`),
  ADD KEY `fk_booking_station` (`STATION_ID`);

--
-- Indexes for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`ITEM_ID`),
  ADD KEY `BOOKING_ID` (`BOOKING_ID`);

--
-- Indexes for table `company_profile`
--
ALTER TABLE `company_profile`
  ADD PRIMARY KEY (`profile_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`CUSTOMER_ID`),
  ADD UNIQUE KEY `CUST_CODE` (`CUST_CODE`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`),
  ADD KEY `PREFERRED_THERAPIST_ID` (`PREFERRED_THERAPIST_ID`),
  ADD KEY `idx_cust_mobile` (`MOBILE`);

--
-- Indexes for table `customer_packages`
--
ALTER TABLE `customer_packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`EMP_ID`),
  ADD UNIQUE KEY `EMP_CODE` (`EMP_CODE`);

--
-- Indexes for table `employee_commissions`
--
ALTER TABLE `employee_commissions`
  ADD PRIMARY KEY (`COMM_ID`),
  ADD KEY `EMP_ID` (`EMP_ID`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`);

--
-- Indexes for table `employee_login`
--
ALTER TABLE `employee_login`
  ADD PRIMARY KEY (`EMP_CODE`);

--
-- Indexes for table `employee_outlets`
--
ALTER TABLE `employee_outlets`
  ADD PRIMARY KEY (`EMP_ID`,`OUTLET_ID`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`);

--
-- Indexes for table `employee_skills`
--
ALTER TABLE `employee_skills`
  ADD PRIMARY KEY (`MAPPING_ID`),
  ADD UNIQUE KEY `uq_emp_service` (`EMP_ID`,`SERVICE_ID`),
  ADD KEY `SERVICE_ID` (`SERVICE_ID`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`ID`),
  ADD KEY `CATEGORY_ID` (`CATEGORY_ID`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`ID`),
  ADD UNIQUE KEY `NAME` (`NAME`);

--
-- Indexes for table `fa_admin_users`
--
ALTER TABLE `fa_admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_username` (`username`);

--
-- Indexes for table `fa_attendance`
--
ALTER TABLE `fa_attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_emp_date` (`emp_code`,`attendance_date`),
  ADD KEY `idx_branch` (`branch_id`);

--
-- Indexes for table `fa_attendance_logs`
--
ALTER TABLE `fa_attendance_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_att_id` (`attendance_id`),
  ADD KEY `idx_emp_date` (`emp_code`,`attendance_date`);

--
-- Indexes for table `fa_branches`
--
ALTER TABLE `fa_branches`
  ADD PRIMARY KEY (`branch_id`),
  ADD UNIQUE KEY `uq_branch_code` (`branch_code`),
  ADD UNIQUE KEY `uq_access_token` (`access_token`);

--
-- Indexes for table `fa_company_announcements`
--
ALTER TABLE `fa_company_announcements`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fa_company_settings`
--
ALTER TABLE `fa_company_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fa_employees`
--
ALTER TABLE `fa_employees`
  ADD PRIMARY KEY (`emp_id`),
  ADD UNIQUE KEY `uq_emp_code` (`emp_code`),
  ADD KEY `idx_shift` (`shift_id`);

--
-- Indexes for table `fa_employee_branches`
--
ALTER TABLE `fa_employee_branches`
  ADD PRIMARY KEY (`emp_id`,`branch_id`),
  ADD KEY `fk_feb_branch` (`branch_id`);

--
-- Indexes for table `fa_employee_documents`
--
ALTER TABLE `fa_employee_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fdoc_emp` (`emp_code`);

--
-- Indexes for table `fa_employee_login`
--
ALTER TABLE `fa_employee_login`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_flogin_emp` (`emp_code`);

--
-- Indexes for table `fa_leave_balance`
--
ALTER TABLE `fa_leave_balance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_flb_emp_type_year` (`emp_code`,`leave_type_id`,`year`),
  ADD KEY `fk_flb_type` (`leave_type_id`);

--
-- Indexes for table `fa_leave_requests`
--
ALTER TABLE `fa_leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_flr_emp` (`emp_code`),
  ADD KEY `idx_flr_type` (`leave_type_id`);

--
-- Indexes for table `fa_leave_types`
--
ALTER TABLE `fa_leave_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_ltype_code` (`code`);

--
-- Indexes for table `fa_shifts`
--
ALTER TABLE `fa_shifts`
  ADD PRIMARY KEY (`shift_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`FEEDBACK_ID`),
  ADD KEY `idx_token` (`TOKEN`),
  ADD KEY `idx_therapist` (`THERAPIST_ID`),
  ADD KEY `idx_invoice` (`INVOICE_ID`);

--
-- Indexes for table `held_bills`
--
ALTER TABLE `held_bills`
  ADD PRIMARY KEY (`HOLD_ID`),
  ADD KEY `idx_held_outlet_status` (`OUTLET_ID`,`STATUS`);

--
-- Indexes for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`ITEM_ID`),
  ADD UNIQUE KEY `PRODUCT_CODE` (`ITEM_CODE`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`INVOICE_ID`),
  ADD UNIQUE KEY `INVOICE_NUMBER` (`INVOICE_NUMBER`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`),
  ADD KEY `CUSTOMER_ID` (`CUSTOMER_ID`),
  ADD KEY `idx_invoices_date_outlet` (`INVOICE_DATE`,`OUTLET_ID`);

--
-- Indexes for table `invoice_counters`
--
ALTER TABLE `invoice_counters`
  ADD PRIMARY KEY (`OUTLET_ID`,`FY_LABEL`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`ITEM_ID`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`),
  ADD KEY `SERVICE_ID` (`SERVICE_ID`),
  ADD KEY `fk_item_emp` (`ASSIGNED_EMP_ID`);

--
-- Indexes for table `inv_brands`
--
ALTER TABLE `inv_brands`
  ADD PRIMARY KEY (`BRAND_ID`),
  ADD UNIQUE KEY `BRAND_NAME` (`BRAND_NAME`);

--
-- Indexes for table `inv_categories`
--
ALTER TABLE `inv_categories`
  ADD PRIMARY KEY (`CAT_ID`),
  ADD UNIQUE KEY `CAT_NAME` (`CAT_NAME`);

--
-- Indexes for table `inv_hsn`
--
ALTER TABLE `inv_hsn`
  ADD PRIMARY KEY (`HSN_CODE`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`LEAVE_ID`),
  ADD KEY `EMP_CODE` (`EMP_CODE`);

--
-- Indexes for table `marketing_campaigns`
--
ALTER TABLE `marketing_campaigns`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notification_log`
--
ALTER TABLE `notification_log`
  ADD PRIMARY KEY (`NOTIF_ID`);

--
-- Indexes for table `outlets`
--
ALTER TABLE `outlets`
  ADD PRIMARY KEY (`OUTLET_ID`),
  ADD UNIQUE KEY `OUTLET_CODE` (`OUTLET_CODE`);

--
-- Indexes for table `packages`
--
ALTER TABLE `packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `package_items`
--
ALTER TABLE `package_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `package_transactions`
--
ALTER TABLE `package_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_package_id` (`customer_package_id`);

--
-- Indexes for table `payment_splits`
--
ALTER TABLE `payment_splits`
  ADD PRIMARY KEY (`SPLIT_ID`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD UNIQUE KEY `product_code` (`product_code`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`PURCHASE_ID`),
  ADD UNIQUE KEY `uq_purchase_number` (`PURCHASE_NUMBER`),
  ADD KEY `idx_purchase_supplier` (`SUPPLIER_ID`),
  ADD KEY `idx_purchase_outlet` (`OUTLET_ID`),
  ADD KEY `CREATED_BY` (`CREATED_BY`);

--
-- Indexes for table `purchase_counters`
--
ALTER TABLE `purchase_counters`
  ADD PRIMARY KEY (`OUTLET_ID`,`FY_LABEL`);

--
-- Indexes for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD PRIMARY KEY (`PURCHASE_ITEM_ID`),
  ADD KEY `idx_pi_purchase` (`PURCHASE_ID`),
  ADD KEY `idx_pi_item` (`ITEM_ID`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`ROOM_ID`),
  ADD KEY `idx_rooms_outlet_status` (`OUTLET_ID`,`LIVE_STATUS`);

--
-- Indexes for table `salon_stations`
--
ALTER TABLE `salon_stations`
  ADD PRIMARY KEY (`STATION_ID`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`);

--
-- Indexes for table `schemes`
--
ALTER TABLE `schemes`
  ADD PRIMARY KEY (`SCHEME_ID`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`SERVICE_ID`),
  ADD UNIQUE KEY `SERVICE_CODE` (`SERVICE_CODE`),
  ADD KEY `CAT_ID` (`CAT_ID`);

--
-- Indexes for table `service_categories`
--
ALTER TABLE `service_categories`
  ADD PRIMARY KEY (`CAT_ID`);

--
-- Indexes for table `service_consumption`
--
ALTER TABLE `service_consumption`
  ADD PRIMARY KEY (`CONSUME_ID`),
  ADD UNIQUE KEY `uq_service_product` (`SERVICE_ID`,`PRODUCT_ID`),
  ADD KEY `PRODUCT_ID` (`PRODUCT_ID`);

--
-- Indexes for table `service_employee_map`
--
ALTER TABLE `service_employee_map`
  ADD PRIMARY KEY (`MAP_ID`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`),
  ADD KEY `EMPLOYEE_ID` (`EMPLOYEE_ID`);

--
-- Indexes for table `shifts`
--
ALTER TABLE `shifts`
  ADD PRIMARY KEY (`SHIFT_ID`);

--
-- Indexes for table `staff_roster`
--
ALTER TABLE `staff_roster`
  ADD PRIMARY KEY (`ROSTER_ID`),
  ADD UNIQUE KEY `EMP_ID` (`EMP_ID`,`OFF_DAY`,`TYPE`),
  ADD UNIQUE KEY `EMP_ID_2` (`EMP_ID`,`OFF_DATE`,`TYPE`),
  ADD KEY `fk_roster_outlet` (`OUTLET_ID`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`TRANS_ID`),
  ADD KEY `PRODUCT_ID` (`PRODUCT_ID`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`SUPPLIER_ID`),
  ADD UNIQUE KEY `uq_supplier_code` (`SUPPLIER_CODE`),
  ADD KEY `idx_supplier_outlet` (`OUTLET_ID`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`SETTING_KEY`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`TICKET_ID`),
  ADD UNIQUE KEY `uq_ticket_number` (`TICKET_NUMBER`),
  ADD UNIQUE KEY `uq_ticket_token` (`TOKEN`),
  ADD KEY `idx_customer` (`CUSTOMER_ID`),
  ADD KEY `idx_outlet` (`OUTLET_ID`),
  ADD KEY `idx_status` (`STATUS`),
  ADD KEY `INVOICE_ID` (`INVOICE_ID`),
  ADD KEY `BOOKING_ID` (`BOOKING_ID`),
  ADD KEY `ASSIGNED_TO` (`ASSIGNED_TO`);

--
-- Indexes for table `ticket_counters`
--
ALTER TABLE `ticket_counters`
  ADD PRIMARY KEY (`FY_LABEL`);

--
-- Indexes for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD PRIMARY KEY (`REPLY_ID`),
  ADD KEY `idx_ticket` (`TICKET_ID`),
  ADD KEY `AUTHOR_USER_ID` (`AUTHOR_USER_ID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`USER_ID`),
  ADD UNIQUE KEY `USERNAME` (`USERNAME`),
  ADD KEY `OUTLET_ID` (`OUTLET_ID`);

--
-- Indexes for table `website_cms`
--
ALTER TABLE `website_cms`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_website_cms_key` (`config_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `ATTEND_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  MODIFY `LOG_ID` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `LOG_ID` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `BOOKING_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `ITEM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `company_profile`
--
ALTER TABLE `company_profile`
  MODIFY `profile_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `CUSTOMER_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `customer_packages`
--
ALTER TABLE `customer_packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `EMP_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employee_commissions`
--
ALTER TABLE `employee_commissions`
  MODIFY `COMM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_skills`
--
ALTER TABLE `employee_skills`
  MODIFY `MAPPING_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `fa_admin_users`
--
ALTER TABLE `fa_admin_users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `fa_attendance`
--
ALTER TABLE `fa_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_attendance_logs`
--
ALTER TABLE `fa_attendance_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_branches`
--
ALTER TABLE `fa_branches`
  MODIFY `branch_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `fa_company_announcements`
--
ALTER TABLE `fa_company_announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_company_settings`
--
ALTER TABLE `fa_company_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_employees`
--
ALTER TABLE `fa_employees`
  MODIFY `emp_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `fa_employee_documents`
--
ALTER TABLE `fa_employee_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_employee_login`
--
ALTER TABLE `fa_employee_login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_leave_balance`
--
ALTER TABLE `fa_leave_balance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_leave_requests`
--
ALTER TABLE `fa_leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `fa_leave_types`
--
ALTER TABLE `fa_leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `fa_shifts`
--
ALTER TABLE `fa_shifts`
  MODIFY `shift_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `FEEDBACK_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `held_bills`
--
ALTER TABLE `held_bills`
  MODIFY `HOLD_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `inventory_items`
--
ALTER TABLE `inventory_items`
  MODIFY `ITEM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `INVOICE_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `ITEM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `inv_brands`
--
ALTER TABLE `inv_brands`
  MODIFY `BRAND_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `inv_categories`
--
ALTER TABLE `inv_categories`
  MODIFY `CAT_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `LEAVE_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `marketing_campaigns`
--
ALTER TABLE `marketing_campaigns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification_log`
--
ALTER TABLE `notification_log`
  MODIFY `NOTIF_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `outlets`
--
ALTER TABLE `outlets`
  MODIFY `OUTLET_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `packages`
--
ALTER TABLE `packages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `package_items`
--
ALTER TABLE `package_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `package_transactions`
--
ALTER TABLE `package_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_splits`
--
ALTER TABLE `payment_splits`
  MODIFY `SPLIT_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `PURCHASE_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `purchase_items`
--
ALTER TABLE `purchase_items`
  MODIFY `PURCHASE_ITEM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `ROOM_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `salon_stations`
--
ALTER TABLE `salon_stations`
  MODIFY `STATION_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `schemes`
--
ALTER TABLE `schemes`
  MODIFY `SCHEME_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `SERVICE_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `service_categories`
--
ALTER TABLE `service_categories`
  MODIFY `CAT_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `service_consumption`
--
ALTER TABLE `service_consumption`
  MODIFY `CONSUME_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `service_employee_map`
--
ALTER TABLE `service_employee_map`
  MODIFY `MAP_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `shifts`
--
ALTER TABLE `shifts`
  MODIFY `SHIFT_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staff_roster`
--
ALTER TABLE `staff_roster`
  MODIFY `ROSTER_ID` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `TRANS_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `SUPPLIER_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tickets`
--
ALTER TABLE `tickets`
  MODIFY `TICKET_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  MODIFY `REPLY_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `USER_ID` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `website_cms`
--
ALTER TABLE `website_cms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`),
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL;

--
-- Constraints for table `attendance_logs`
--
ALTER TABLE `attendance_logs`
  ADD CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`ATTEND_ID`) REFERENCES `attendance` (`ATTEND_ID`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`),
  ADD CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`THERAPIST_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `bookings_ibfk_5` FOREIGN KEY (`ROOM_ID`) REFERENCES `rooms` (`ROOM_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_booking_station` FOREIGN KEY (`STATION_ID`) REFERENCES `salon_stations` (`STATION_ID`) ON DELETE SET NULL;

--
-- Constraints for table `booking_items`
--
ALTER TABLE `booking_items`
  ADD CONSTRAINT `booking_items_ibfk_1` FOREIGN KEY (`BOOKING_ID`) REFERENCES `bookings` (`BOOKING_ID`) ON DELETE CASCADE;

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `customers_ibfk_2` FOREIGN KEY (`PREFERRED_THERAPIST_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL;

--
-- Constraints for table `customer_packages`
--
ALTER TABLE `customer_packages`
  ADD CONSTRAINT `customer_packages_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`);

--
-- Constraints for table `employee_commissions`
--
ALTER TABLE `employee_commissions`
  ADD CONSTRAINT `employee_commissions_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`),
  ADD CONSTRAINT `employee_commissions_ibfk_2` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE CASCADE;

--
-- Constraints for table `employee_login`
--
ALTER TABLE `employee_login`
  ADD CONSTRAINT `employee_login_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`) ON DELETE CASCADE;

--
-- Constraints for table `employee_outlets`
--
ALTER TABLE `employee_outlets`
  ADD CONSTRAINT `employee_outlets_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_outlets_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE;

--
-- Constraints for table `employee_skills`
--
ALTER TABLE `employee_skills`
  ADD CONSTRAINT `employee_skills_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_skills_ibfk_2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`CATEGORY_ID`) REFERENCES `expense_categories` (`ID`);

--
-- Constraints for table `fa_attendance`
--
ALTER TABLE `fa_attendance`
  ADD CONSTRAINT `fk_fatt_branch` FOREIGN KEY (`branch_id`) REFERENCES `fa_branches` (`branch_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_fatt_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE;

--
-- Constraints for table `fa_attendance_logs`
--
ALTER TABLE `fa_attendance_logs`
  ADD CONSTRAINT `fk_flog_att` FOREIGN KEY (`attendance_id`) REFERENCES `fa_attendance` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `fa_employees`
--
ALTER TABLE `fa_employees`
  ADD CONSTRAINT `fk_femp_shift` FOREIGN KEY (`shift_id`) REFERENCES `fa_shifts` (`shift_id`) ON DELETE SET NULL;

--
-- Constraints for table `fa_employee_branches`
--
ALTER TABLE `fa_employee_branches`
  ADD CONSTRAINT `fk_feb_branch` FOREIGN KEY (`branch_id`) REFERENCES `fa_branches` (`branch_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_feb_emp` FOREIGN KEY (`emp_id`) REFERENCES `fa_employees` (`emp_id`) ON DELETE CASCADE;

--
-- Constraints for table `fa_employee_documents`
--
ALTER TABLE `fa_employee_documents`
  ADD CONSTRAINT `fk_fdoc_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE;

--
-- Constraints for table `fa_employee_login`
--
ALTER TABLE `fa_employee_login`
  ADD CONSTRAINT `fk_flogin_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE;

--
-- Constraints for table `fa_leave_balance`
--
ALTER TABLE `fa_leave_balance`
  ADD CONSTRAINT `fk_flb_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_flb_type` FOREIGN KEY (`leave_type_id`) REFERENCES `fa_leave_types` (`id`);

--
-- Constraints for table `fa_leave_requests`
--
ALTER TABLE `fa_leave_requests`
  ADD CONSTRAINT `fk_flr_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_flr_type` FOREIGN KEY (`leave_type_id`) REFERENCES `fa_leave_types` (`id`);

--
-- Constraints for table `held_bills`
--
ALTER TABLE `held_bills`
  ADD CONSTRAINT `held_bills_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_items`
--
ALTER TABLE `inventory_items`
  ADD CONSTRAINT `inventory_items_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`);

--
-- Constraints for table `invoice_counters`
--
ALTER TABLE `invoice_counters`
  ADD CONSTRAINT `invoice_counters_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE;

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `fk_item_emp` FOREIGN KEY (`ASSIGNED_EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoice_items_ibfk_2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE SET NULL;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`);

--
-- Constraints for table `package_items`
--
ALTER TABLE `package_items`
  ADD CONSTRAINT `package_items_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `package_transactions`
--
ALTER TABLE `package_transactions`
  ADD CONSTRAINT `package_transactions_ibfk_1` FOREIGN KEY (`customer_package_id`) REFERENCES `customer_packages` (`id`);

--
-- Constraints for table `payment_splits`
--
ALTER TABLE `payment_splits`
  ADD CONSTRAINT `payment_splits_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`);

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`SUPPLIER_ID`) REFERENCES `suppliers` (`SUPPLIER_ID`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  ADD CONSTRAINT `purchases_ibfk_3` FOREIGN KEY (`CREATED_BY`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_counters`
--
ALTER TABLE `purchase_counters`
  ADD CONSTRAINT `purchase_counters_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE;

--
-- Constraints for table `purchase_items`
--
ALTER TABLE `purchase_items`
  ADD CONSTRAINT `purchase_items_ibfk_1` FOREIGN KEY (`PURCHASE_ID`) REFERENCES `purchases` (`PURCHASE_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchase_items_ibfk_2` FOREIGN KEY (`ITEM_ID`) REFERENCES `inventory_items` (`ITEM_ID`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`);

--
-- Constraints for table `salon_stations`
--
ALTER TABLE `salon_stations`
  ADD CONSTRAINT `salon_stations_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`);

--
-- Constraints for table `services`
--
ALTER TABLE `services`
  ADD CONSTRAINT `services_ibfk_1` FOREIGN KEY (`CAT_ID`) REFERENCES `service_categories` (`CAT_ID`) ON DELETE SET NULL;

--
-- Constraints for table `service_consumption`
--
ALTER TABLE `service_consumption`
  ADD CONSTRAINT `service_consumption_ibfk_1` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_consumption_ibfk_2` FOREIGN KEY (`PRODUCT_ID`) REFERENCES `inventory_items` (`ITEM_ID`) ON DELETE CASCADE;

--
-- Constraints for table `service_employee_map`
--
ALTER TABLE `service_employee_map`
  ADD CONSTRAINT `service_employee_map_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`),
  ADD CONSTRAINT `service_employee_map_ibfk_2` FOREIGN KEY (`EMPLOYEE_ID`) REFERENCES `employees` (`EMP_ID`);

--
-- Constraints for table `staff_roster`
--
ALTER TABLE `staff_roster`
  ADD CONSTRAINT `fk_roster_outlet` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE;

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`PRODUCT_ID`) REFERENCES `inventory_items` (`ITEM_ID`) ON DELETE CASCADE;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `suppliers_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL;

--
-- Constraints for table `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_ibfk_4` FOREIGN KEY (`BOOKING_ID`) REFERENCES `bookings` (`BOOKING_ID`) ON DELETE SET NULL,
  ADD CONSTRAINT `tickets_ibfk_5` FOREIGN KEY (`ASSIGNED_TO`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL;

--
-- Constraints for table `ticket_replies`
--
ALTER TABLE `ticket_replies`
  ADD CONSTRAINT `ticket_replies_ibfk_1` FOREIGN KEY (`TICKET_ID`) REFERENCES `tickets` (`TICKET_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `ticket_replies_ibfk_2` FOREIGN KEY (`AUTHOR_USER_ID`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
