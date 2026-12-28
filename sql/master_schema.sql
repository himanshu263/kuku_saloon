SET FOREIGN_KEY_CHECKS=0;
-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: localhost    Database: saloon
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance` (
  `ATTEND_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `EMP_CODE` varchar(20) NOT NULL,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL,
  `ATTEND_DATE` date NOT NULL,
  `IN_TIME` time DEFAULT NULL,
  `OUT_TIME` time DEFAULT NULL,
  `TOTAL_MINUTES` smallint(5) unsigned DEFAULT 0,
  `STATUS` enum('present','absent','half_day','late','on_leave') NOT NULL DEFAULT 'present',
  `LAST_ACTION` enum('in','out') DEFAULT 'in',
  `FACE_MATCH_PCT` decimal(5,2) DEFAULT NULL COMMENT 'face recognition confidence',
  `IN_FACE_IMG` mediumtext DEFAULT NULL COMMENT 'base64 snapshot at check-in',
  `OUT_FACE_IMG` mediumtext DEFAULT NULL COMMENT 'base64 snapshot at check-out',
  `NOTES` varchar(255) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ATTEND_ID`),
  UNIQUE KEY `uq_emp_date` (`EMP_CODE`,`ATTEND_DATE`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  KEY `idx_attendance_date` (`ATTEND_DATE`),
  CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`),
  CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance`
--

LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
INSERT INTO `attendance` VALUES (1,'EMP001',1,'2026-12-27','09:05:00',NULL,0,'present','in',98.40,NULL,NULL,NULL,'2026-12-27 17:52:00'),(2,'EMP002',1,'2026-12-27','09:12:00',NULL,0,'present','in',97.80,NULL,NULL,NULL,'2026-12-27 17:52:00'),(3,'EMP003',1,'2026-12-27','09:28:00',NULL,0,'late','in',96.50,NULL,NULL,NULL,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_logs`
--

DROP TABLE IF EXISTS `attendance_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attendance_logs` (
  `LOG_ID` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ATTEND_ID` int(10) unsigned NOT NULL,
  `LOG_TYPE` enum('in','out') NOT NULL,
  `LOG_TIME` datetime NOT NULL DEFAULT current_timestamp(),
  `FACE_MATCH_PCT` decimal(5,2) DEFAULT NULL,
  `FACE_SNAPSHOT` mediumtext DEFAULT NULL,
  PRIMARY KEY (`LOG_ID`),
  KEY `ATTEND_ID` (`ATTEND_ID`),
  CONSTRAINT `attendance_logs_ibfk_1` FOREIGN KEY (`ATTEND_ID`) REFERENCES `attendance` (`ATTEND_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_logs`
--

LOCK TABLES `attendance_logs` WRITE;
/*!40000 ALTER TABLE `attendance_logs` DISABLE KEYS */;
INSERT INTO `attendance_logs` VALUES (1,1,'in','2026-12-27 09:05:00',98.40,NULL),(2,2,'in','2026-12-27 09:12:00',97.80,NULL),(3,3,'in','2026-12-27 09:28:00',96.50,NULL);
/*!40000 ALTER TABLE `attendance_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `LOG_ID` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `USER_ID` int(10) unsigned DEFAULT NULL,
  `ACTION` varchar(80) NOT NULL,
  `TABLE_NAME` varchar(60) DEFAULT NULL,
  `RECORD_ID` int(10) unsigned DEFAULT NULL,
  `OLD_DATA` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`OLD_DATA`)),
  `NEW_DATA` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`NEW_DATA`)),
  `IP_ADDRESS` varchar(45) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`LOG_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
INSERT INTO `audit_log` VALUES (1,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"modules\":[\"index\",\"salon_pos\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:12:39'),(2,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"enterprise\",\"modules\":\"all\"}','::1','2026-12-27 18:12:39'),(3,1,'customer_create','customers',9,NULL,NULL,'::1','2026-12-27 18:33:57'),(4,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:35:00'),(5,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}','::1','2026-12-27 18:35:04'),(6,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}','::1','2026-12-27 18:35:08'),(7,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:35:17'),(8,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}','::1','2026-12-27 18:35:39'),(9,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}','::1','2026-12-27 18:35:47'),(10,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:37:11'),(11,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}','::1','2026-12-27 18:37:11'),(12,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}','::1','2026-12-27 18:37:11'),(13,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}','::1','2026-12-27 18:37:11'),(14,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"franchise\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"reports\",\"advanced_reports\",\"sales_reports\",\"employee_reports\",\"tax_breakup_report\",\"hsn_report\",\"composition_gst_report\",\"customer_ledger\",\"stock_dashboard\",\"package_reports\",\"feedback_reports\"]}','::1','2026-12-27 18:37:11'),(15,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"enterprise\",\"modules\":\"all\"}','::1','2026-12-27 18:37:11'),(16,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"enterprise\",\"modules\":\"all\"}','::1','2026-12-27 18:37:23'),(17,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_staff\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"expenses\",\"sales_reports\",\"employee_reports\"]}','::1','2026-12-27 18:37:33'),(18,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}','::1','2026-12-27 18:37:35'),(19,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_spa\",\"modules\":[\"index\",\"billing\",\"bookings\",\"booking_only\",\"customers\",\"services\",\"rooms\",\"salon_stations\",\"packages\",\"vouchers\",\"employees\",\"attendance\",\"shifts\",\"staff_roster\",\"leave_requests\",\"expenses\",\"reports\",\"sales_reports\",\"package_reports\",\"employee_reports\"]}','::1','2026-12-27 18:37:59'),(20,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"salon_retail\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"stock\",\"inventory_masters\",\"purchases\",\"suppliers\",\"expenses\",\"sales_reports\",\"stock_dashboard\",\"tax_breakup_report\",\"hsn_report\"]}','::1','2026-12-27 18:38:34'),(21,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:38:46'),(22,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"enterprise\",\"modules\":\"all\"}','::1','2026-12-27 18:43:30'),(23,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"barber_only\",\"business_type\":\"salon\",\"modules\":[\"index\",\"billing\",\"bookings\",\"customers\",\"services\",\"salon_stations\",\"sales_reports\"]}','::1','2026-12-27 18:47:22'),(24,1,'modules_update','system_settings',NULL,NULL,'{\"preset\":\"enterprise\",\"business_type\":\"both\",\"modules\":\"all\"}','::1','2026-12-27 18:47:22'),(25,1,'booking_update_full','bookings',4,NULL,NULL,'::1','2026-12-27 18:47:59'),(26,1,'pin_verify_success','system_settings',NULL,NULL,'{\"note\":\"Valid PIN entered\"}','::1','2026-12-27 18:58:24'),(27,1,'export_full_data','report',NULL,NULL,'{\"type\":\"customers\",\"from\":\"2026-12-27\",\"to\":\"2026-12-27\"}','::1','2026-12-27 18:58:50'),(28,1,'package_update','packages',4,NULL,NULL,'::1','2026-12-27 19:01:01');
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_items`
--

DROP TABLE IF EXISTS `booking_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_items` (
  `ITEM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `BOOKING_ID` int(10) unsigned NOT NULL,
  `SERVICE_ID` int(10) unsigned NOT NULL,
  `THERAPIST_ID` int(10) unsigned NOT NULL,
  `DURATION` int(11) DEFAULT 60,
  `STATUS` varchar(20) DEFAULT 'booked',
  `PRICE` decimal(10,2) DEFAULT 0.00,
  `CREATED_AT` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ITEM_ID`),
  KEY `BOOKING_ID` (`BOOKING_ID`),
  CONSTRAINT `booking_items_ibfk_1` FOREIGN KEY (`BOOKING_ID`) REFERENCES `bookings` (`BOOKING_ID`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_items`
--

LOCK TABLES `booking_items` WRITE;
/*!40000 ALTER TABLE `booking_items` DISABLE KEYS */;
INSERT INTO `booking_items` VALUES (1,1,7,6,60,'completed',3500.00,'2026-12-27 12:22:00'),(2,2,1,1,45,'booked',999.00,'2026-12-27 12:22:00'),(3,3,9,2,90,'booked',5500.00,'2026-12-27 12:22:00'),(5,5,3,1,45,'booked',1299.00,'2026-12-27 12:22:00'),(6,4,12,3,75,'booked',3200.00,'2026-12-27 13:17:59');
/*!40000 ALTER TABLE `booking_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `BOOKING_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `BOOKING_REF` varchar(20) NOT NULL,
  `CUSTOMER_ID` int(10) unsigned NOT NULL,
  `BOOKING_DATE` date NOT NULL,
  `START_TIME` time NOT NULL,
  `CHECK_IN_TIME` datetime DEFAULT NULL,
  `END_TIME` time DEFAULT NULL,
  `SERVICE_ID` int(10) unsigned DEFAULT NULL,
  `THERAPIST_ID` int(10) unsigned DEFAULT NULL,
  `ROOM_ID` int(10) unsigned DEFAULT NULL,
  `STATION_ID` int(10) unsigned DEFAULT NULL,
  `THERAPIST_GENDER_REQ` enum('any','female','male') NOT NULL DEFAULT 'any',
  `STATUS` enum('pending','confirmed','waiting','checked_in','ongoing','completed','cancelled','no_show') DEFAULT 'confirmed',
  `LATE_ACTION` varchar(30) DEFAULT NULL,
  `SOURCE` enum('walk_in','phone','whatsapp','online','app') NOT NULL DEFAULT 'walk_in',
  `NOTES` text DEFAULT NULL,
  `AMOUNT` decimal(10,2) DEFAULT NULL,
  `IS_PACKAGE_USE` tinyint(1) NOT NULL DEFAULT 0,
  `WALLET_ID` int(10) unsigned DEFAULT NULL COMMENT 'package wallet if package booking',
  `ACTUAL_START` datetime DEFAULT NULL,
  `ACTUAL_END` datetime DEFAULT NULL,
  `CREATED_BY` int(10) unsigned DEFAULT NULL COMMENT 'user_id',
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`BOOKING_ID`),
  UNIQUE KEY `BOOKING_REF` (`BOOKING_REF`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  KEY `SERVICE_ID` (`SERVICE_ID`),
  KEY `ROOM_ID` (`ROOM_ID`),
  KEY `idx_bookings_date_outlet` (`BOOKING_DATE`,`OUTLET_ID`),
  KEY `idx_bookings_customer` (`CUSTOMER_ID`),
  KEY `idx_bookings_therapist` (`THERAPIST_ID`),
  KEY `fk_booking_station` (`STATION_ID`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`),
  CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`),
  CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`THERAPIST_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL,
  CONSTRAINT `bookings_ibfk_5` FOREIGN KEY (`ROOM_ID`) REFERENCES `rooms` (`ROOM_ID`) ON DELETE SET NULL,
  CONSTRAINT `fk_booking_station` FOREIGN KEY (`STATION_ID`) REFERENCES `salon_stations` (`STATION_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,1,'BK2026-12-27001',1,'2026-12-27','11:00:00',NULL,'12:00:00',7,6,3,NULL,'any','completed',NULL,'phone',NULL,3500.00,0,NULL,NULL,NULL,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(2,1,'BK2026-12-27002',2,'2026-12-27','14:00:00',NULL,'14:45:00',1,1,NULL,1,'any','confirmed',NULL,'walk_in',NULL,999.00,0,NULL,NULL,NULL,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(3,1,'BK2026-12-27003',3,'2026-12-27','16:30:00',NULL,'18:00:00',9,2,NULL,4,'any','confirmed',NULL,'whatsapp',NULL,5500.00,0,NULL,NULL,NULL,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(4,1,'BK2026-12-27004',8,'2026-12-27','18:00:00',NULL,'19:15:00',12,3,2,NULL,'any','ongoing',NULL,'online','null',3200.00,0,NULL,NULL,NULL,1,'2026-12-27 17:52:00','2026-12-27 18:47:59'),(5,2,'BK2026-12-27005',6,'2026-12-27','17:00:00',NULL,'17:45:00',3,1,NULL,5,'any','confirmed',NULL,'phone',NULL,1299.00,0,NULL,NULL,NULL,3,'2026-12-27 17:52:00','2026-12-27 17:52:00');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `company_profile`
--

DROP TABLE IF EXISTS `company_profile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `company_profile` (
  `profile_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`profile_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `company_profile`
--

LOCK TABLES `company_profile` WRITE;
/*!40000 ALTER TABLE `company_profile` DISABLE KEYS */;
INSERT INTO `company_profile` VALUES (1,'KUKU Saloon',NULL,'42 Luxury High Street, Connaught Place, New Delhi 110001','07AABCK1234F1Z5','9811001122','hello@kukusaloon.com',NULL,NULL,'09:00:00','21:00:00','₹','Asia/Kolkata','2026-12-27 17:52:00');
/*!40000 ALTER TABLE `company_profile` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_packages`
--

DROP TABLE IF EXISTS `customer_packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `remaining_balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `remaining_sessions` int(11) NOT NULL DEFAULT 0,
  `expiry_date` date NOT NULL,
  `status` enum('active','expired','exhausted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`),
  CONSTRAINT `customer_packages_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_packages`
--

LOCK TABLES `customer_packages` WRITE;
/*!40000 ALTER TABLE `customer_packages` DISABLE KEYS */;
INSERT INTO `customer_packages` VALUES (1,3,1,11500.00,0,'2027-12-25','active','2026-12-27 12:22:00'),(2,5,3,0.00,0,'2027-12-26','active','2026-12-27 12:22:00');
/*!40000 ALTER TABLE `customer_packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `CUSTOMER_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL COMMENT 'outlet that registered this customer',
  `CUST_CODE` varchar(20) NOT NULL,
  `FULL_NAME` varchar(120) NOT NULL,
  `MOBILE` varchar(20) NOT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `GENDER` enum('female','male','other') DEFAULT NULL,
  `DATE_OF_BIRTH` date DEFAULT NULL,
  `ANNIVERSARY` date DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `THERAPIST_GENDER_PREF` enum('any','female','male') NOT NULL DEFAULT 'any',
  `PREFERRED_THERAPIST_ID` int(10) unsigned DEFAULT NULL,
  `NOTES` text DEFAULT NULL,
  `TOTAL_VISITS` int(10) unsigned NOT NULL DEFAULT 0,
  `TOTAL_SPENT` decimal(12,2) NOT NULL DEFAULT 0.00,
  `LOYALTY_POINTS` int(11) DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`CUSTOMER_ID`),
  UNIQUE KEY `CUST_CODE` (`CUST_CODE`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  KEY `PREFERRED_THERAPIST_ID` (`PREFERRED_THERAPIST_ID`),
  KEY `idx_cust_mobile` (`MOBILE`),
  CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL,
  CONSTRAINT `customers_ibfk_2` FOREIGN KEY (`PREFERRED_THERAPIST_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,1,'KUKU-C001','Ananya Roy','9876543210','ananya@example.com','female',NULL,NULL,NULL,'any',NULL,NULL,3,14500.00,145,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(2,1,'KUKU-C002','Rohan Kapoor','9876543211','rohan@example.com','male',NULL,NULL,NULL,'any',NULL,NULL,2,4998.00,50,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(3,1,'KUKU-C003','Priya Malhotra','9876543212','priya@example.com','female',NULL,NULL,NULL,'any',NULL,NULL,4,32500.00,325,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(4,1,'KUKU-C004','Vikram Oberoi','9876543213','vikram@example.com','male',NULL,NULL,NULL,'any',NULL,NULL,1,3500.00,35,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(5,1,'KUKU-C005','Ishita Gupta','9876543214','ishita@example.com','female',NULL,NULL,NULL,'any',NULL,NULL,2,11000.00,110,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(6,2,'KUKU-C006','Naina Bedi','9876543215','naina@example.com','female',NULL,NULL,NULL,'any',NULL,NULL,2,6700.00,67,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(7,2,'KUKU-C007','Arjun Khanna','9876543216','arjun@example.com','male',NULL,NULL,NULL,'any',NULL,NULL,1,1498.00,15,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(8,1,'KUKU-C008','Sanya Mirza','9876543217','sanya@example.com','female',NULL,NULL,NULL,'any',NULL,NULL,1,7500.00,75,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(9,1,'C0001','kush','9876543210','','female','2026-12-27',NULL,NULL,'any',NULL,NULL,0,0.00,0,1,'2026-12-27 18:33:57','2026-12-27 18:33:57');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_commissions`
--

DROP TABLE IF EXISTS `employee_commissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_commissions` (
  `COMM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `EMP_ID` int(10) unsigned NOT NULL,
  `INVOICE_ID` int(10) unsigned NOT NULL,
  `ITEM_ID` int(10) unsigned NOT NULL COMMENT 'invoice_item id',
  `COMM_TYPE` enum('fixed','percentage') NOT NULL DEFAULT 'percentage',
  `COMM_VALUE` decimal(10,2) NOT NULL,
  `EARNED_AMT` decimal(10,2) NOT NULL,
  `IS_PAID` tinyint(1) NOT NULL DEFAULT 0,
  `PAID_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`COMM_ID`),
  KEY `EMP_ID` (`EMP_ID`),
  KEY `INVOICE_ID` (`INVOICE_ID`),
  CONSTRAINT `employee_commissions_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`),
  CONSTRAINT `employee_commissions_ibfk_2` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_commissions`
--

LOCK TABLES `employee_commissions` WRITE;
/*!40000 ALTER TABLE `employee_commissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_commissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_login`
--

DROP TABLE IF EXISTS `employee_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_login` (
  `EMP_CODE` varchar(20) NOT NULL,
  `PASSWORD_HASH` varchar(255) NOT NULL,
  `STATUS` enum('active','inactive','locked') NOT NULL DEFAULT 'active',
  `LOGIN_ATTEMPTS` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `LOCKED_UNTIL` datetime DEFAULT NULL,
  `LAST_LOGIN` datetime DEFAULT NULL,
  PRIMARY KEY (`EMP_CODE`),
  CONSTRAINT `employee_login_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_login`
--

LOCK TABLES `employee_login` WRITE;
/*!40000 ALTER TABLE `employee_login` DISABLE KEYS */;
INSERT INTO `employee_login` VALUES ('EMP001','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,'2026-12-27 19:05:35'),('EMP002','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,NULL),('EMP003','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,NULL),('EMP004','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,'2026-12-27 19:04:04'),('EMP005','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,NULL),('EMP006','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','active',0,NULL,NULL);
/*!40000 ALTER TABLE `employee_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_outlets`
--

DROP TABLE IF EXISTS `employee_outlets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_outlets` (
  `EMP_ID` int(10) unsigned NOT NULL,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `IS_PRIMARY` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`EMP_ID`,`OUTLET_ID`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  CONSTRAINT `employee_outlets_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE CASCADE,
  CONSTRAINT `employee_outlets_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_outlets`
--

LOCK TABLES `employee_outlets` WRITE;
/*!40000 ALTER TABLE `employee_outlets` DISABLE KEYS */;
INSERT INTO `employee_outlets` VALUES (1,1,0),(2,1,0),(3,1,0),(4,1,0),(5,2,0),(6,2,0);
/*!40000 ALTER TABLE `employee_outlets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_skills`
--

DROP TABLE IF EXISTS `employee_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employee_skills` (
  `MAPPING_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `EMP_ID` int(10) unsigned NOT NULL,
  `SERVICE_ID` int(10) unsigned NOT NULL,
  `PROFICIENCY_LVL` tinyint(3) unsigned DEFAULT 5 COMMENT '1 to 5',
  PRIMARY KEY (`MAPPING_ID`),
  UNIQUE KEY `uq_emp_service` (`EMP_ID`,`SERVICE_ID`),
  KEY `SERVICE_ID` (`SERVICE_ID`),
  CONSTRAINT `employee_skills_ibfk_1` FOREIGN KEY (`EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE CASCADE,
  CONSTRAINT `employee_skills_ibfk_2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_skills`
--

LOCK TABLES `employee_skills` WRITE;
/*!40000 ALTER TABLE `employee_skills` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `EMP_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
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
  `REQUIRED_MONTHLY_HOURS` int(10) unsigned DEFAULT 225,
  `FACE_IMAGE` mediumtext DEFAULT NULL COMMENT 'base64 face image',
  `FACE_DESCRIPTOR` text DEFAULT NULL COMMENT 'JSON 128-D embedding from face-api.js',
  `ALLOW_MULTIPLE` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'multiple check-in per day',
  `SHIFT_ID` int(10) unsigned DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`EMP_ID`),
  UNIQUE KEY `EMP_CODE` (`EMP_CODE`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'EMP001','Aarav Sharma',NULL,'9811110001','aarav@kukusaloon.com','male',NULL,'2025-01-15',NULL,'Senior Hair Stylist','Hair Studio','stylist','percentage',15.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,35000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(2,'EMP002','Meera Kapoor',NULL,'9811110002','meera@kukusaloon.com','female',NULL,'2025-01-15',NULL,'Lead Makeup Artist','Bridal & Makeup','beautician','percentage',20.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,42000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(3,'EMP003','Riya Verma',NULL,'9811110003','riya@kukusaloon.com','female',NULL,'2025-01-15',NULL,'Spa Therapist','Wellness & Spa','therapist','percentage',12.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,28000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(4,'EMP004','Kabir Mehta',NULL,'9811110004','kabir@kukusaloon.com','male',NULL,'2025-01-15',NULL,'Color Specialist','Hair Studio','stylist','percentage',15.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,32000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(5,'EMP005','Neha Joshi',NULL,'9811110005','neha@kukusaloon.com','female',NULL,'2025-01-15',NULL,'Front Desk Executive','Reception','receptionist','percentage',0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,22000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(6,'EMP006','Simran Kaur',NULL,'9811110006','simran@kukusaloon.com','female',NULL,'2025-01-15',NULL,'Skin Aesthetician','Skincare','beautician','percentage',12.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,30000.00,0.00,0.00,0.00,0.00,0.00,225,NULL,NULL,0,1,1,'2026-12-27 17:52:00','2026-12-27 17:52:00');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expense_categories` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `NAME` varchar(100) NOT NULL,
  `DESCRIPTION` text DEFAULT NULL,
  `CREATED_AT` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `NAME` (`NAME`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expense_categories`
--

LOCK TABLES `expense_categories` WRITE;
/*!40000 ALTER TABLE `expense_categories` DISABLE KEYS */;
INSERT INTO `expense_categories` VALUES (1,'Salary',NULL,'2026-04-28 09:54:56'),(2,'Rent',NULL,'2026-04-28 09:54:56'),(3,'Electricity',NULL,'2026-04-28 09:54:56'),(4,'Water',NULL,'2026-04-28 09:54:56'),(5,'Marketing',NULL,'2026-04-28 09:54:56'),(6,'Inventory Purchase',NULL,'2026-04-28 09:54:56'),(7,'Maintenance',NULL,'2026-04-28 09:54:56'),(8,'Pantry',NULL,'2026-04-28 09:54:56'),(9,'Others',NULL,'2026-04-28 09:54:56');
/*!40000 ALTER TABLE `expense_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `expenses` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `CATEGORY_ID` int(11) NOT NULL,
  `OUTLET_ID` int(11) NOT NULL,
  `AMOUNT` decimal(10,2) NOT NULL,
  `PAYMENT_MODE` enum('cash','upi','card','bank_transfer') DEFAULT 'cash',
  `DESCRIPTION` text DEFAULT NULL,
  `EXPENSE_DATE` date NOT NULL,
  `CREATED_BY` int(11) NOT NULL,
  `CREATED_AT` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  KEY `CATEGORY_ID` (`CATEGORY_ID`),
  CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`CATEGORY_ID`) REFERENCES `expense_categories` (`ID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES (1,1,1,2400.00,'upi','Fresh flowers & hospitality beverages','2026-12-27',1,'2026-12-27 17:52:00'),(2,2,1,4500.00,'bank_transfer','Studio electricity & laundry','2026-12-26',1,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_admin_users`
--

DROP TABLE IF EXISTS `fa_admin_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_admin_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','manager') NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_admin_users`
--

LOCK TABLES `fa_admin_users` WRITE;
/*!40000 ALTER TABLE `fa_admin_users` DISABLE KEYS */;
INSERT INTO `fa_admin_users` VALUES (1,'admin','$2y$10$HBtjg7v.1jRL4lG4Om/hr.zJIyHvcZAU/kaVSamQdB50Hm5nvw55K','KUKU Saloon HR','admin',1,NULL,'2026-12-27 12:22:00');
/*!40000 ALTER TABLE `fa_admin_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_attendance`
--

DROP TABLE IF EXISTS `fa_attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL,
  `attendance_date` date NOT NULL,
  `in_time` time DEFAULT NULL,
  `out_time` time DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `total_minutes` int(11) NOT NULL DEFAULT 0,
  `last_action` enum('in','out') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_emp_date` (`emp_code`,`attendance_date`),
  KEY `idx_branch` (`branch_id`),
  CONSTRAINT `fk_fatt_branch` FOREIGN KEY (`branch_id`) REFERENCES `fa_branches` (`branch_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fatt_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_attendance`
--

LOCK TABLES `fa_attendance` WRITE;
/*!40000 ALTER TABLE `fa_attendance` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_attendance_logs`
--

DROP TABLE IF EXISTS `fa_attendance_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_attendance_logs` (
  `log_id` int(11) NOT NULL AUTO_INCREMENT,
  `attendance_id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `attendance_date` date NOT NULL,
  `log_type` enum('in','out') NOT NULL,
  `log_time` time NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_att_id` (`attendance_id`),
  KEY `idx_emp_date` (`emp_code`,`attendance_date`),
  CONSTRAINT `fk_flog_att` FOREIGN KEY (`attendance_id`) REFERENCES `fa_attendance` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_attendance_logs`
--

LOCK TABLES `fa_attendance_logs` WRITE;
/*!40000 ALTER TABLE `fa_attendance_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_attendance_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_branches`
--

DROP TABLE IF EXISTS `fa_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_branches` (
  `branch_id` int(11) NOT NULL AUTO_INCREMENT,
  `branch_name` varchar(100) NOT NULL,
  `branch_code` varchar(30) NOT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `access_token` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`branch_id`),
  UNIQUE KEY `uq_branch_code` (`branch_code`),
  UNIQUE KEY `uq_access_token` (`access_token`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_branches`
--

LOCK TABLES `fa_branches` WRITE;
/*!40000 ALTER TABLE `fa_branches` DISABLE KEYS */;
INSERT INTO `fa_branches` VALUES (1,'KUKU Saloon - Main Studio','KSM',NULL,'Connaught Place, New Delhi',1,'kuku_ksm_token','2026-12-27 12:22:00'),(2,'KUKU Saloon - West Lounge','KSW',NULL,'Punjabi Bagh, New Delhi',1,'kuku_ksw_token','2026-12-27 12:22:00');
/*!40000 ALTER TABLE `fa_branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_company_announcements`
--

DROP TABLE IF EXISTS `fa_company_announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_company_announcements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','alert') NOT NULL DEFAULT 'info',
  `expires_at` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_company_announcements`
--

LOCK TABLES `fa_company_announcements` WRITE;
/*!40000 ALTER TABLE `fa_company_announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_company_announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_company_settings`
--

DROP TABLE IF EXISTS `fa_company_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_company_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `logo_small` mediumtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_company_settings`
--

LOCK TABLES `fa_company_settings` WRITE;
/*!40000 ALTER TABLE `fa_company_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_company_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_employee_branches`
--

DROP TABLE IF EXISTS `fa_employee_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_employee_branches` (
  `emp_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  PRIMARY KEY (`emp_id`,`branch_id`),
  KEY `fk_feb_branch` (`branch_id`),
  CONSTRAINT `fk_feb_branch` FOREIGN KEY (`branch_id`) REFERENCES `fa_branches` (`branch_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_feb_emp` FOREIGN KEY (`emp_id`) REFERENCES `fa_employees` (`emp_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_employee_branches`
--

LOCK TABLES `fa_employee_branches` WRITE;
/*!40000 ALTER TABLE `fa_employee_branches` DISABLE KEYS */;
INSERT INTO `fa_employee_branches` VALUES (1,1),(2,1),(3,1),(4,1),(5,2),(6,2);
/*!40000 ALTER TABLE `fa_employee_branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_employee_documents`
--

DROP TABLE IF EXISTS `fa_employee_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_employee_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL,
  `doc_type` enum('aadhar','pan','appointment','id_card','certificate','other') NOT NULL DEFAULT 'other',
  `doc_name` varchar(150) NOT NULL,
  `file_data` longtext NOT NULL,
  `file_mime` varchar(50) NOT NULL,
  `file_size` int(11) NOT NULL DEFAULT 0,
  `uploaded_by` varchar(20) NOT NULL DEFAULT 'employee',
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fdoc_emp` (`emp_code`),
  CONSTRAINT `fk_fdoc_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_employee_documents`
--

LOCK TABLES `fa_employee_documents` WRITE;
/*!40000 ALTER TABLE `fa_employee_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_employee_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_employee_login`
--

DROP TABLE IF EXISTS `fa_employee_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_employee_login` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('active','inactive','locked') NOT NULL DEFAULT 'active',
  `login_attempts` int(11) NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flogin_emp` (`emp_code`),
  CONSTRAINT `fk_flogin_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_employee_login`
--

LOCK TABLES `fa_employee_login` WRITE;
/*!40000 ALTER TABLE `fa_employee_login` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_employee_login` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_employees`
--

DROP TABLE IF EXISTS `fa_employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_employees` (
  `emp_id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`emp_id`),
  UNIQUE KEY `uq_emp_code` (`emp_code`),
  KEY `idx_shift` (`shift_id`),
  CONSTRAINT `fk_femp_shift` FOREIGN KEY (`shift_id`) REFERENCES `fa_shifts` (`shift_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_employees`
--

LOCK TABLES `fa_employees` WRITE;
/*!40000 ALTER TABLE `fa_employees` DISABLE KEYS */;
INSERT INTO `fa_employees` VALUES (1,'EMP001','Aarav Sharma',NULL,'9811110001','aarav@kukusaloon.com',NULL,'Senior Hair Stylist','Hair Studio',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,35000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL),(2,'EMP002','Meera Kapoor',NULL,'9811110002','meera@kukusaloon.com',NULL,'Lead Makeup Artist','Bridal & Makeup',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,42000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL),(3,'EMP003','Riya Verma',NULL,'9811110003','riya@kukusaloon.com',NULL,'Spa Therapist','Wellness & Spa',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,28000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL),(4,'EMP004','Kabir Mehta',NULL,'9811110004','kabir@kukusaloon.com',NULL,'Color Specialist','Hair Studio',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,32000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL),(5,'EMP005','Neha Joshi',NULL,'9811110005','neha@kukusaloon.com',NULL,'Front Desk Executive','Reception',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,22000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL),(6,'EMP006','Simran Kaur',NULL,'9811110006','simran@kukusaloon.com',NULL,'Skin Aesthetician','Skincare',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,0,NULL,NULL,30000.00,0.00,0.00,0.00,0.00,0.00,225,'2026-12-27 12:22:00',NULL);
/*!40000 ALTER TABLE `fa_employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_leave_balance`
--

DROP TABLE IF EXISTS `fa_leave_balance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_leave_balance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `year` smallint(6) NOT NULL,
  `allocated` decimal(5,1) NOT NULL DEFAULT 0.0,
  `used` decimal(5,1) NOT NULL DEFAULT 0.0,
  `pending` decimal(5,1) NOT NULL DEFAULT 0.0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_flb_emp_type_year` (`emp_code`,`leave_type_id`,`year`),
  KEY `fk_flb_type` (`leave_type_id`),
  CONSTRAINT `fk_flb_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE,
  CONSTRAINT `fk_flb_type` FOREIGN KEY (`leave_type_id`) REFERENCES `fa_leave_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_leave_balance`
--

LOCK TABLES `fa_leave_balance` WRITE;
/*!40000 ALTER TABLE `fa_leave_balance` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_leave_balance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_leave_requests`
--

DROP TABLE IF EXISTS `fa_leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_leave_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `approved_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_flr_emp` (`emp_code`),
  KEY `idx_flr_type` (`leave_type_id`),
  CONSTRAINT `fk_flr_emp` FOREIGN KEY (`emp_code`) REFERENCES `fa_employees` (`emp_code`) ON DELETE CASCADE,
  CONSTRAINT `fk_flr_type` FOREIGN KEY (`leave_type_id`) REFERENCES `fa_leave_types` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_leave_requests`
--

LOCK TABLES `fa_leave_requests` WRITE;
/*!40000 ALTER TABLE `fa_leave_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `fa_leave_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_leave_types`
--

DROP TABLE IF EXISTS `fa_leave_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_leave_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL,
  `code` varchar(20) NOT NULL,
  `max_days_per_year` int(11) NOT NULL DEFAULT 12,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_ltype_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_leave_types`
--

LOCK TABLES `fa_leave_types` WRITE;
/*!40000 ALTER TABLE `fa_leave_types` DISABLE KEYS */;
INSERT INTO `fa_leave_types` VALUES (1,'Casual Leave','casual',12,1),(2,'Sick Leave','sick',8,1),(3,'Earned Leave','earned',15,1),(4,'Unpaid Leave','unpaid',0,1);
/*!40000 ALTER TABLE `fa_leave_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fa_shifts`
--

DROP TABLE IF EXISTS `fa_shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fa_shifts` (
  `shift_id` int(11) NOT NULL AUTO_INCREMENT,
  `shift_name` varchar(60) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `grace_minutes` int(11) NOT NULL DEFAULT 15,
  `ot_after_minutes` int(11) NOT NULL DEFAULT 30,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`shift_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fa_shifts`
--

LOCK TABLES `fa_shifts` WRITE;
/*!40000 ALTER TABLE `fa_shifts` DISABLE KEYS */;
INSERT INTO `fa_shifts` VALUES (1,'Morning Shift','09:00:00','18:00:00',15,30,1,'2026-12-27 12:22:00'),(2,'Evening Shift','12:00:00','21:00:00',15,30,1,'2026-12-27 12:22:00');
/*!40000 ALTER TABLE `fa_shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `FEEDBACK_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TOKEN` varchar(40) NOT NULL,
  `INVOICE_ID` int(10) unsigned DEFAULT NULL,
  `INVOICE_ITEM_ID` int(10) unsigned DEFAULT NULL,
  `CUSTOMER_ID` int(10) unsigned DEFAULT NULL,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL,
  `SERVICE_ID` int(10) unsigned DEFAULT NULL,
  `SERVICE_NAME` varchar(120) DEFAULT NULL,
  `THERAPIST_ID` int(10) unsigned DEFAULT NULL,
  `RATING` tinyint(3) unsigned DEFAULT NULL,
  `COMMENTS` text DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `SUBMITTED_AT` datetime DEFAULT NULL,
  PRIMARY KEY (`FEEDBACK_ID`),
  KEY `idx_token` (`TOKEN`),
  KEY `idx_therapist` (`THERAPIST_ID`),
  KEY `idx_invoice` (`INVOICE_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
INSERT INTO `feedback` VALUES (1,'kuku_fb_001',1,NULL,1,1,7,'KUKU Glow HydraFacial',6,5,'Amazing HydraFacial experience at KUKU Saloon!','2026-12-27 17:52:00','2026-12-27 17:52:00'),(2,'kuku_fb_002',2,NULL,4,1,5,'Keratin Smooth Infusion',1,5,'Aarav did a fantastic job with the Keratin treatment.','2026-12-27 17:52:00','2026-12-27 17:52:00');
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `held_bills`
--

DROP TABLE IF EXISTS `held_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `held_bills` (
  `HOLD_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `CUSTOMER_ID` int(10) unsigned DEFAULT NULL,
  `CUSTOMER_NAME` varchar(150) DEFAULT NULL,
  `PAYLOAD` longtext NOT NULL,
  `ITEM_COUNT` int(10) unsigned NOT NULL DEFAULT 0,
  `TOTAL_AMOUNT` decimal(12,2) NOT NULL DEFAULT 0.00,
  `STATUS` enum('held','resumed','discarded') NOT NULL DEFAULT 'held',
  `CREATED_BY` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `RESUMED_AT` datetime DEFAULT NULL,
  PRIMARY KEY (`HOLD_ID`),
  KEY `idx_held_outlet_status` (`OUTLET_ID`,`STATUS`),
  CONSTRAINT `held_bills_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `held_bills`
--

LOCK TABLES `held_bills` WRITE;
/*!40000 ALTER TABLE `held_bills` DISABLE KEYS */;
/*!40000 ALTER TABLE `held_bills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inv_brands`
--

DROP TABLE IF EXISTS `inv_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inv_brands` (
  `BRAND_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `BRAND_NAME` varchar(100) NOT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`BRAND_ID`),
  UNIQUE KEY `BRAND_NAME` (`BRAND_NAME`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inv_brands`
--

LOCK TABLES `inv_brands` WRITE;
/*!40000 ALTER TABLE `inv_brands` DISABLE KEYS */;
INSERT INTO `inv_brands` VALUES (1,'LOREAL',1);
/*!40000 ALTER TABLE `inv_brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inv_categories`
--

DROP TABLE IF EXISTS `inv_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inv_categories` (
  `CAT_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `CAT_NAME` varchar(100) NOT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`CAT_ID`),
  UNIQUE KEY `CAT_NAME` (`CAT_NAME`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inv_categories`
--

LOCK TABLES `inv_categories` WRITE;
/*!40000 ALTER TABLE `inv_categories` DISABLE KEYS */;
INSERT INTO `inv_categories` VALUES (1,'SHMAPOO',1);
/*!40000 ALTER TABLE `inv_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inv_hsn`
--

DROP TABLE IF EXISTS `inv_hsn`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inv_hsn` (
  `HSN_CODE` varchar(20) NOT NULL,
  `GST_RATE` decimal(5,2) DEFAULT 18.00,
  `DESCRIPTION` text DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`HSN_CODE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inv_hsn`
--

LOCK TABLES `inv_hsn` WRITE;
/*!40000 ALTER TABLE `inv_hsn` DISABLE KEYS */;
INSERT INTO `inv_hsn` VALUES ('3304',18.00,'Beauty or make-up preparations',1),('3305',18.00,'Preparations for use on the hair',1),('9997',18.00,'Washing, cleaning and dyeing services',1);
/*!40000 ALTER TABLE `inv_hsn` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_items`
--

DROP TABLE IF EXISTS `inventory_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_items` (
  `ITEM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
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
  `IS_DISCOUNTABLE` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`ITEM_ID`),
  UNIQUE KEY `PRODUCT_CODE` (`ITEM_CODE`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  CONSTRAINT `inventory_items_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_items`
--

LOCK TABLES `inventory_items` WRITE;
/*!40000 ALTER TABLE `inventory_items` DISABLE KEYS */;
INSERT INTO `inventory_items` VALUES (1,1,'INV-001',NULL,'Moroccan Argan Repair Serum 100ml','KUKU Pro','Hair Care',25.00,'bottle',5.00,22.00,650.00,1250.00,1250.00,18.00,'330590',1,1,'2026-12-27 17:52:00',1),(2,1,'INV-002',NULL,'Keratin Smooth Shampoo 500ml','KUKU Pro','Hair Care',20.00,'bottle',5.00,18.00,520.00,999.00,999.00,18.00,'330510',1,1,'2026-12-27 17:52:00',1),(3,1,'INV-003',NULL,'Hydra Glow Vitamin C Mask','Dermaluxe','Skincare',15.00,'jar',5.00,3.00,900.00,1800.00,1800.00,18.00,'330499',0,1,'2026-12-27 17:52:00',1),(4,1,'INV-004',NULL,'Ammonia-Free Hair Color 60g','LuxeColor','Hair Color',40.00,'tube',10.00,34.00,280.00,550.00,550.00,18.00,'330590',0,1,'2026-12-27 17:52:00',1),(5,2,'INV-005',NULL,'Lavender Essential Massage Oil 1L','Botanical','Spa Oils',10.00,'bottle',3.00,8.00,1100.00,2200.00,2200.00,18.00,'330129',0,1,'2026-12-27 17:52:00',1);
/*!40000 ALTER TABLE `inventory_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_counters`
--

DROP TABLE IF EXISTS `invoice_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_counters` (
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`OUTLET_ID`,`FY_LABEL`),
  CONSTRAINT `invoice_counters_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_counters`
--

LOCK TABLES `invoice_counters` WRITE;
/*!40000 ALTER TABLE `invoice_counters` DISABLE KEYS */;
INSERT INTO `invoice_counters` VALUES (1,'26-27',3),(2,'26-27',1);
/*!40000 ALTER TABLE `invoice_counters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoice_items` (
  `ITEM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `INVOICE_ID` int(10) unsigned NOT NULL,
  `BOOKING_ID` int(10) unsigned DEFAULT NULL,
  `SERVICE_ID` int(10) unsigned DEFAULT NULL,
  `ASSIGNED_EMP_ID` int(10) unsigned DEFAULT NULL,
  `SERVICE_NAME` varchar(120) NOT NULL,
  `HSN_CODE` varchar(20) DEFAULT NULL,
  `QTY` tinyint(3) unsigned NOT NULL DEFAULT 1,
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
  `PRODUCT_ID` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`ITEM_ID`),
  KEY `INVOICE_ID` (`INVOICE_ID`),
  KEY `SERVICE_ID` (`SERVICE_ID`),
  KEY `fk_item_emp` (`ASSIGNED_EMP_ID`),
  CONSTRAINT `fk_item_emp` FOREIGN KEY (`ASSIGNED_EMP_ID`) REFERENCES `employees` (`EMP_ID`) ON DELETE SET NULL,
  CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE CASCADE,
  CONSTRAINT `invoice_items_ibfk_2` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
INSERT INTO `invoice_items` VALUES (1,1,NULL,7,6,'KUKU Glow HydraFacial','999722',1,3500.00,3500.00,0.00,0.00,2966.10,18.00,266.95,266.95,0.00,3500.00,'service',NULL),(2,2,NULL,5,1,'Keratin Smooth Infusion','999722',1,6500.00,6500.00,0.00,0.00,5508.47,18.00,495.76,495.77,0.00,6500.00,'service',NULL),(3,3,NULL,6,4,'Balayage Highlights','999722',1,7500.00,7500.00,0.00,0.00,6355.93,18.00,572.03,572.04,0.00,7500.00,'service',NULL),(4,4,NULL,12,3,'Aromatherapy Deep Tissue Spa','999722',1,3200.00,3200.00,0.00,0.00,2711.86,18.00,244.07,244.07,0.00,3200.00,'service',NULL);
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `INVOICE_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `INVOICE_NUMBER` varchar(30) NOT NULL,
  `CUSTOMER_ID` int(10) unsigned NOT NULL,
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
  `CANCELLED_BY` int(10) unsigned DEFAULT NULL,
  `CANCEL_REASON` varchar(255) DEFAULT NULL,
  `CASH_DISCOUNT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `UPI_DISCOUNT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CARD_CHARGES` decimal(10,2) NOT NULL DEFAULT 0.00,
  `NOTES` text DEFAULT NULL,
  `CREATED_BY` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`INVOICE_ID`),
  UNIQUE KEY `INVOICE_NUMBER` (`INVOICE_NUMBER`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  KEY `CUSTOMER_ID` (`CUSTOMER_ID`),
  KEY `idx_invoices_date_outlet` (`INVOICE_DATE`,`OUTLET_ID`),
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,'KUKU-KSM-26-27-0001',1,'2026-12-27',3500.00,0.00,NULL,0.00,2966.10,266.95,266.95,0.00,533.90,'regular',3500.00,3500.00,0.00,'upi',NULL,'paid',0,NULL,NULL,NULL,0.00,0.00,0.00,NULL,1,'2026-12-27 17:52:00'),(2,1,'KUKU-KSM-26-27-0002',4,'2026-12-27',6500.00,0.00,NULL,0.00,5508.47,495.76,495.77,0.00,991.53,'regular',6500.00,6500.00,0.00,'card',NULL,'paid',0,NULL,NULL,NULL,0.00,0.00,0.00,NULL,1,'2026-12-27 17:52:00'),(3,1,'KUKU-KSM-26-27-0003',3,'2026-12-26',7500.00,0.00,NULL,0.00,6355.93,572.03,572.04,0.00,1144.07,'regular',7500.00,7500.00,0.00,'card',NULL,'paid',0,NULL,NULL,NULL,0.00,0.00,0.00,NULL,1,'2026-12-27 17:52:00'),(4,2,'KUKU-KSW-26-27-0001',6,'2026-12-25',3200.00,0.00,NULL,0.00,2711.86,244.07,244.07,0.00,488.14,'regular',3200.00,3200.00,0.00,'cash',NULL,'paid',0,NULL,NULL,NULL,0.00,0.00,0.00,NULL,1,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leave_requests`
--

DROP TABLE IF EXISTS `leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `leave_requests` (
  `LEAVE_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `EMP_CODE` varchar(20) NOT NULL,
  `LEAVE_TYPE` enum('casual','sick','earned','unpaid') NOT NULL DEFAULT 'casual',
  `FROM_DATE` date NOT NULL,
  `TO_DATE` date NOT NULL,
  `TOTAL_DAYS` smallint(5) unsigned NOT NULL DEFAULT 1,
  `REASON` text DEFAULT NULL,
  `STATUS` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `APPROVED_BY` int(10) unsigned DEFAULT NULL,
  `APPROVED_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`LEAVE_ID`),
  KEY `EMP_CODE` (`EMP_CODE`),
  CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`EMP_CODE`) REFERENCES `employees` (`EMP_CODE`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_requests`
--

LOCK TABLES `leave_requests` WRITE;
/*!40000 ALTER TABLE `leave_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `leave_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marketing_campaigns`
--

DROP TABLE IF EXISTS `marketing_campaigns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marketing_campaigns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `campaign_type` varchar(50) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `message_text` text DEFAULT NULL,
  `status` enum('sent','failed') DEFAULT 'sent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marketing_campaigns`
--

LOCK TABLES `marketing_campaigns` WRITE;
/*!40000 ALTER TABLE `marketing_campaigns` DISABLE KEYS */;
/*!40000 ALTER TABLE `marketing_campaigns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_log`
--

DROP TABLE IF EXISTS `notification_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_log` (
  `NOTIF_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `CHANNEL` enum('whatsapp','sms','email','telegram') NOT NULL,
  `RECIPIENT` varchar(120) NOT NULL,
  `MESSAGE_TYPE` varchar(60) DEFAULT NULL,
  `REFERENCE_ID` int(10) unsigned DEFAULT NULL COMMENT 'booking_id / invoice_id',
  `STATUS` enum('sent','failed','pending') NOT NULL DEFAULT 'pending',
  `RESPONSE` text DEFAULT NULL,
  `SENT_AT` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`NOTIF_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_log`
--

LOCK TABLES `notification_log` WRITE;
/*!40000 ALTER TABLE `notification_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `outlets`
--

DROP TABLE IF EXISTS `outlets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `outlets` (
  `OUTLET_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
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
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`OUTLET_ID`),
  UNIQUE KEY `OUTLET_CODE` (`OUTLET_CODE`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `outlets`
--

LOCK TABLES `outlets` WRITE;
/*!40000 ALTER TABLE `outlets` DISABLE KEYS */;
INSERT INTO `outlets` VALUES (1,'KSM','KUKU Saloon - Main Studio','Connaught Place, New Delhi','42 Luxury High Street, Connaught Place, New Delhi 110001','New Delhi','Delhi','110001','07AABCK1234F1Z5','regular','9811001122','main@kukusaloon.com',NULL,NULL,'09:00:00','21:00:00','KUKU Saloon — Main Studio',NULL,1,'2026-12-27 17:52:00','2026-12-27 17:52:00'),(2,'KSW','KUKU Saloon - West Lounge','Punjabi Bagh, New Delhi','18 Club Road, Punjabi Bagh, New Delhi 110026','New Delhi','Delhi','110026','07AABCK1234F1Z5','regular','9811003344','west@kukusaloon.com',NULL,NULL,'09:00:00','21:00:00','KUKU Saloon — West Lounge',NULL,1,'2026-12-27 17:52:00','2026-12-27 17:52:00');
/*!40000 ALTER TABLE `outlets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_items`
--

DROP TABLE IF EXISTS `package_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `package_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `package_id` int(11) NOT NULL,
  `item_type` enum('service','product') NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `package_id` (`package_id`),
  CONSTRAINT `package_items_ibfk_1` FOREIGN KEY (`package_id`) REFERENCES `packages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_items`
--

LOCK TABLES `package_items` WRITE;
/*!40000 ALTER TABLE `package_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `package_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `package_transactions`
--

DROP TABLE IF EXISTS `package_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `package_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_package_id` int(11) NOT NULL,
  `used_amount` decimal(10,2) DEFAULT 0.00,
  `used_sessions` int(11) DEFAULT 0,
  `bill_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_package_id` (`customer_package_id`),
  CONSTRAINT `package_transactions_ibfk_1` FOREIGN KEY (`customer_package_id`) REFERENCES `customer_packages` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `package_transactions`
--

LOCK TABLES `package_transactions` WRITE;
/*!40000 ALTER TABLE `package_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `package_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packages`
--

DROP TABLE IF EXISTS `packages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packages`
--

LOCK TABLES `packages` WRITE;
/*!40000 ALTER TABLE `packages` DISABLE KEYS */;
INSERT INTO `packages` VALUES (1,'KUKU Gold Wallet 15K','wallet',10000.00,15000.00,365,0.00,NULL,NULL,1,'2026-12-27 12:22:00','2026-12-27 12:22:00'),(2,'KUKU Bridal Glow Series','service',18000.00,0.00,180,0.00,NULL,NULL,1,'2026-12-27 12:22:00','2026-12-27 12:22:00'),(3,'KUKU VIP Membership','membership',5000.00,0.00,365,20.00,NULL,NULL,1,'2026-12-27 12:22:00','2026-12-27 12:22:00'),(4,'NEw ','wallet',97.00,0.00,365,0.00,NULL,NULL,0,'2026-12-27 13:31:01','2026-12-27 13:31:04');
/*!40000 ALTER TABLE `packages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_splits`
--

DROP TABLE IF EXISTS `payment_splits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_splits` (
  `SPLIT_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `INVOICE_ID` int(10) unsigned NOT NULL,
  `PAYMENT_MODE` enum('cash','upi','card','package') NOT NULL,
  `AMOUNT` decimal(10,2) NOT NULL,
  `REFERENCE` varchar(60) DEFAULT NULL COMMENT 'UPI ref / card last4 / txn id',
  `WALLET_ID` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`SPLIT_ID`),
  KEY `INVOICE_ID` (`INVOICE_ID`),
  CONSTRAINT `payment_splits_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_splits`
--

LOCK TABLES `payment_splits` WRITE;
/*!40000 ALTER TABLE `payment_splits` DISABLE KEYS */;
INSERT INTO `payment_splits` VALUES (1,1,'upi',3500.00,NULL,NULL,'2026-12-27 17:52:00'),(2,2,'card',6500.00,NULL,NULL,'2026-12-27 17:52:00'),(3,3,'card',7500.00,NULL,NULL,'2026-12-27 17:52:00'),(4,4,'cash',3200.00,NULL,NULL,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `payment_splits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `product_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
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
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `product_code` (`product_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_counters`
--

DROP TABLE IF EXISTS `purchase_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_counters` (
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`OUTLET_ID`,`FY_LABEL`),
  CONSTRAINT `purchase_counters_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_counters`
--

LOCK TABLES `purchase_counters` WRITE;
/*!40000 ALTER TABLE `purchase_counters` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_counters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_items`
--

DROP TABLE IF EXISTS `purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchase_items` (
  `PURCHASE_ITEM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `PURCHASE_ID` int(10) unsigned NOT NULL,
  `ITEM_ID` int(10) unsigned NOT NULL,
  `ITEM_NAME` varchar(150) NOT NULL,
  `HSN_CODE` varchar(20) DEFAULT NULL,
  `QTY` decimal(10,2) NOT NULL,
  `UNIT_COST` decimal(10,2) NOT NULL,
  `GST_RATE` decimal(5,2) NOT NULL DEFAULT 0.00,
  `TAXABLE_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `CGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `SGST_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  `TOTAL_AMT` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`PURCHASE_ITEM_ID`),
  KEY `idx_pi_purchase` (`PURCHASE_ID`),
  KEY `idx_pi_item` (`ITEM_ID`),
  CONSTRAINT `purchase_items_ibfk_1` FOREIGN KEY (`PURCHASE_ID`) REFERENCES `purchases` (`PURCHASE_ID`) ON DELETE CASCADE,
  CONSTRAINT `purchase_items_ibfk_2` FOREIGN KEY (`ITEM_ID`) REFERENCES `inventory_items` (`ITEM_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_items`
--

LOCK TABLES `purchase_items` WRITE;
/*!40000 ALTER TABLE `purchase_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchases`
--

DROP TABLE IF EXISTS `purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `purchases` (
  `PURCHASE_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `PURCHASE_NUMBER` varchar(30) NOT NULL,
  `SUPPLIER_ID` int(10) unsigned NOT NULL,
  `OUTLET_ID` int(10) unsigned NOT NULL,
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
  `CREATED_BY` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`PURCHASE_ID`),
  UNIQUE KEY `uq_purchase_number` (`PURCHASE_NUMBER`),
  KEY `idx_purchase_supplier` (`SUPPLIER_ID`),
  KEY `idx_purchase_outlet` (`OUTLET_ID`),
  KEY `CREATED_BY` (`CREATED_BY`),
  CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`SUPPLIER_ID`) REFERENCES `suppliers` (`SUPPLIER_ID`),
  CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`),
  CONSTRAINT `purchases_ibfk_3` FOREIGN KEY (`CREATED_BY`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchases`
--

LOCK TABLES `purchases` WRITE;
/*!40000 ALTER TABLE `purchases` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rooms`
--

DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rooms` (
  `ROOM_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `ROOM_CODE` varchar(20) NOT NULL,
  `ROOM_NAME` varchar(80) NOT NULL,
  `ROOM_TYPE` enum('standard','deluxe','vip','couple','suite') NOT NULL DEFAULT 'standard',
  `CAPACITY` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `LIVE_STATUS` enum('free','occupied','cleaning','maintenance') NOT NULL DEFAULT 'free',
  `DISPLAY_ORDER` smallint(5) unsigned NOT NULL DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `NOTES` varchar(255) DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ROOM_ID`),
  KEY `idx_rooms_outlet_status` (`OUTLET_ID`,`LIVE_STATUS`),
  CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'RM-01','Lotus Serenity Suite','deluxe',1,'free',1,1,NULL,'2026-12-27 17:52:00'),(2,1,'RM-02','Amber Royal Couple Suite','couple',2,'occupied',2,1,NULL,'2026-12-27 17:52:00'),(3,1,'RM-03','Hydra Skin Studio','standard',1,'free',3,1,NULL,'2026-12-27 17:52:00'),(4,2,'RM-W1','Orchid Wellness Room','vip',1,'free',1,1,NULL,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salon_stations`
--

DROP TABLE IF EXISTS `salon_stations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salon_stations` (
  `STATION_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `OUTLET_ID` int(10) unsigned NOT NULL,
  `STATION_CODE` varchar(20) NOT NULL,
  `STATION_NAME` varchar(80) NOT NULL,
  `STATION_TYPE` enum('hair','skin','makeup','pedicure','manicure','general') NOT NULL DEFAULT 'hair',
  `LIVE_STATUS` enum('free','occupied','cleaning','maintenance') NOT NULL DEFAULT 'free',
  `DISPLAY_ORDER` smallint(5) unsigned NOT NULL DEFAULT 0,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`STATION_ID`),
  KEY `OUTLET_ID` (`OUTLET_ID`),
  CONSTRAINT `salon_stations_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salon_stations`
--

LOCK TABLES `salon_stations` WRITE;
/*!40000 ALTER TABLE `salon_stations` DISABLE KEYS */;
INSERT INTO `salon_stations` VALUES (1,1,'','','hair','occupied',0,1,'2026-12-27 17:52:00'),(2,1,'CH-02','Styling Chair 02','hair','occupied',2,1,'2026-12-27 17:52:00'),(3,1,'','','hair','occupied',0,1,'2026-12-27 17:52:00'),(4,1,'','','hair','occupied',0,1,'2026-12-27 17:52:00'),(5,2,'WCH-01','West Lounge Chair 01','hair','free',1,1,'2026-12-27 17:52:00'),(6,2,'WCH-02','West Lounge Chair 02','hair','free',2,1,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `salon_stations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schemes`
--

DROP TABLE IF EXISTS `schemes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schemes` (
  `SCHEME_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `SCHEME_NAME` varchar(120) NOT NULL,
  `SCHEME_TYPE` enum('flat_discount','pct_discount','buy_x_get_y','free_service','membership') NOT NULL,
  `DISCOUNT_VALUE` decimal(10,2) DEFAULT 0.00,
  `DISCOUNT_PCT` decimal(5,2) DEFAULT 0.00,
  `MIN_PURCHASE` decimal(10,2) DEFAULT 0.00,
  `VALID_FROM` date DEFAULT NULL,
  `VALID_TO` date DEFAULT NULL,
  `APPLICABLE_ON` enum('all','service','package') NOT NULL DEFAULT 'all',
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`SCHEME_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schemes`
--

LOCK TABLES `schemes` WRITE;
/*!40000 ALTER TABLE `schemes` DISABLE KEYS */;
/*!40000 ALTER TABLE `schemes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_categories`
--

DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_categories` (
  `CAT_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `CAT_NAME` varchar(80) NOT NULL,
  `CAT_TYPE` enum('spa','salon') NOT NULL DEFAULT 'spa',
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`CAT_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_categories`
--

LOCK TABLES `service_categories` WRITE;
/*!40000 ALTER TABLE `service_categories` DISABLE KEYS */;
INSERT INTO `service_categories` VALUES (1,'Haircut & Styling','salon',1),(2,'Hair Color & Treatments','salon',1),(3,'Facials & Skincare','spa',1),(4,'Bridal & Party Makeup','salon',1),(5,'Spa & Body Therapies','spa',1);
/*!40000 ALTER TABLE `service_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_consumption`
--

DROP TABLE IF EXISTS `service_consumption`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_consumption` (
  `CONSUME_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `SERVICE_ID` int(10) unsigned NOT NULL,
  `PRODUCT_ID` int(10) unsigned NOT NULL,
  `QTY_CONSUMED` decimal(10,2) NOT NULL COMMENT 'per service usage',
  PRIMARY KEY (`CONSUME_ID`),
  UNIQUE KEY `uq_service_product` (`SERVICE_ID`,`PRODUCT_ID`),
  KEY `PRODUCT_ID` (`PRODUCT_ID`),
  CONSTRAINT `service_consumption_ibfk_1` FOREIGN KEY (`SERVICE_ID`) REFERENCES `services` (`SERVICE_ID`) ON DELETE CASCADE,
  CONSTRAINT `service_consumption_ibfk_2` FOREIGN KEY (`PRODUCT_ID`) REFERENCES `inventory_items` (`ITEM_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_consumption`
--

LOCK TABLES `service_consumption` WRITE;
/*!40000 ALTER TABLE `service_consumption` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_consumption` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_employee_map`
--

DROP TABLE IF EXISTS `service_employee_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_employee_map` (
  `MAP_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `INVOICE_ID` int(10) unsigned NOT NULL,
  `ITEM_ID` int(10) unsigned NOT NULL,
  `EMPLOYEE_ID` int(10) unsigned NOT NULL,
  `SPLIT_PERCENTAGE` decimal(5,2) DEFAULT 100.00,
  `ALLOCATED_AMOUNT` decimal(10,2) DEFAULT 0.00,
  `ALLOCATED_DISCOUNT` decimal(10,2) DEFAULT 0.00,
  `CREATED_AT` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`MAP_ID`),
  KEY `INVOICE_ID` (`INVOICE_ID`),
  KEY `EMPLOYEE_ID` (`EMPLOYEE_ID`),
  CONSTRAINT `service_employee_map_ibfk_1` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`),
  CONSTRAINT `service_employee_map_ibfk_2` FOREIGN KEY (`EMPLOYEE_ID`) REFERENCES `employees` (`EMP_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_employee_map`
--

LOCK TABLES `service_employee_map` WRITE;
/*!40000 ALTER TABLE `service_employee_map` DISABLE KEYS */;
/*!40000 ALTER TABLE `service_employee_map` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `services` (
  `SERVICE_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `CAT_ID` int(10) unsigned DEFAULT NULL,
  `SERVICE_CODE` varchar(20) NOT NULL,
  `SERVICE_NAME` varchar(120) NOT NULL,
  `COLOR_CODE` varchar(20) DEFAULT '#6f42c1',
  `DESCRIPTION` text DEFAULT NULL,
  `DURATION_MINS` smallint(5) unsigned NOT NULL DEFAULT 60,
  `PRICE` decimal(10,2) NOT NULL DEFAULT 0.00,
  `GST_RATE` decimal(5,2) NOT NULL DEFAULT 18.00,
  `HSN_CODE` varchar(20) DEFAULT '999721',
  `GENDER_FOR` enum('both','female','male') NOT NULL DEFAULT 'both',
  `REMINDER_DAYS` int(10) unsigned DEFAULT 30,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `next_service_reminder_days` int(5) DEFAULT NULL,
  `IS_DISCOUNTABLE` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`SERVICE_ID`),
  UNIQUE KEY `SERVICE_CODE` (`SERVICE_CODE`),
  KEY `CAT_ID` (`CAT_ID`),
  CONSTRAINT `services_ibfk_1` FOREIGN KEY (`CAT_ID`) REFERENCES `service_categories` (`CAT_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` VALUES (1,1,'KS-H01','Signature Haircut & Blowdry','#6f42c1',NULL,45,999.00,18.00,'999722','both',30,1,'2026-12-27 17:52:00',NULL,1),(2,1,'KS-H02','Classic Beard Grooming & Trim','#6f42c1',NULL,30,499.00,18.00,'999722','male',30,1,'2026-12-27 17:52:00',NULL,1),(3,1,'KS-H03','Luxury Silk Blowout','#6f42c1',NULL,45,1299.00,18.00,'999722','female',30,1,'2026-12-27 17:52:00',NULL,1),(4,2,'KS-C01','Global Hair Color','#6f42c1',NULL,120,4500.00,18.00,'999722','both',30,1,'2026-12-27 17:52:00',NULL,1),(5,2,'KS-C02','Keratin Smooth Infusion','#6f42c1',NULL,150,6500.00,18.00,'999722','both',30,1,'2026-12-27 17:52:00',NULL,1),(6,2,'KS-C03','Balayage Highlights','#6f42c1',NULL,180,7500.00,18.00,'999722','female',30,1,'2026-12-27 17:52:00',NULL,1),(7,3,'KS-F01','KUKU Glow HydraFacial','#6f42c1',NULL,60,3500.00,18.00,'999722','both',30,1,'2026-12-27 17:52:00',NULL,1),(8,3,'KS-F02','24K Gold Radiance Facial','#6f42c1',NULL,60,2800.00,18.00,'999722','both',30,1,'2026-12-27 17:52:00',NULL,1),(9,4,'KS-M01','HD Party Makeup & Hair','#6f42c1',NULL,90,5500.00,18.00,'999722','female',30,1,'2026-12-27 17:52:00',NULL,1),(10,4,'KS-M02','Royal Bridal Makeup Package','#6f42c1',NULL,180,25000.00,18.00,'999722','female',30,1,'2026-12-27 17:52:00',NULL,1),(11,5,'KS-S01','Swedish Relaxation Massage','#6f42c1',NULL,60,2499.00,18.00,'999723','both',30,1,'2026-12-27 17:52:00',NULL,1),(12,5,'KS-S02','Aromatherapy Deep Tissue Spa','#6f42c1',NULL,75,3200.00,18.00,'999723','both',30,1,'2026-12-27 17:52:00',NULL,1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shifts`
--

DROP TABLE IF EXISTS `shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shifts` (
  `SHIFT_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `SHIFT_NAME` varchar(60) NOT NULL,
  `START_TIME` time NOT NULL,
  `END_TIME` time NOT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`SHIFT_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shifts`
--

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
INSERT INTO `shifts` VALUES (1,'Morning Shift','09:00:00','18:00:00',1),(2,'Evening Shift','12:00:00','21:00:00',1);
/*!40000 ALTER TABLE `shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_roster`
--

DROP TABLE IF EXISTS `staff_roster`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_roster` (
  `ROSTER_ID` int(11) NOT NULL AUTO_INCREMENT,
  `EMP_ID` int(11) NOT NULL,
  `OFF_DAY` int(11) DEFAULT NULL,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL,
  `OFF_DATE` date DEFAULT NULL,
  `TYPE` enum('weekly','leave') DEFAULT 'weekly',
  `CREATED_AT` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ROSTER_ID`),
  UNIQUE KEY `EMP_ID` (`EMP_ID`,`OFF_DAY`,`TYPE`),
  UNIQUE KEY `EMP_ID_2` (`EMP_ID`,`OFF_DATE`,`TYPE`),
  KEY `fk_roster_outlet` (`OUTLET_ID`),
  CONSTRAINT `fk_roster_outlet` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_roster`
--

LOCK TABLES `staff_roster` WRITE;
/*!40000 ALTER TABLE `staff_roster` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_roster` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transactions`
--

DROP TABLE IF EXISTS `stock_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_transactions` (
  `TRANS_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `PRODUCT_ID` int(10) unsigned NOT NULL,
  `TRANS_TYPE` enum('purchase','consumption','adjustment','return','transfer','issue') NOT NULL,
  `QTY` decimal(10,2) NOT NULL,
  `REFERENCE` varchar(60) DEFAULT NULL COMMENT 'invoice_id / remark',
  `CREATED_BY` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`TRANS_ID`),
  KEY `PRODUCT_ID` (`PRODUCT_ID`),
  CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`PRODUCT_ID`) REFERENCES `inventory_items` (`ITEM_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transactions`
--

LOCK TABLES `stock_transactions` WRITE;
/*!40000 ALTER TABLE `stock_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `suppliers` (
  `SUPPLIER_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `SUPPLIER_CODE` varchar(20) NOT NULL,
  `SUPPLIER_NAME` varchar(150) NOT NULL,
  `CONTACT_PERSON` varchar(120) DEFAULT NULL,
  `PHONE` varchar(20) DEFAULT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `ADDRESS` text DEFAULT NULL,
  `GST_NUMBER` varchar(20) DEFAULT NULL,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`SUPPLIER_ID`),
  UNIQUE KEY `uq_supplier_code` (`SUPPLIER_CODE`),
  KEY `idx_supplier_outlet` (`OUTLET_ID`),
  CONSTRAINT `suppliers_ibfk_1` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'SUP-01','Luxe Beauty Distributors','Rohan Malhotra','9810098100','orders@luxebeauty.in','Okhla Phase II, New Delhi','07AAACL1111A1Z1',1,1,'2026-12-27 17:52:00'),(2,'SUP-02','Botanical Spa Essentials','Ananya Sen','9810098200','supply@botanicalspa.in','Noida Sector 63, UP','09AAACB2222B1Z2',1,1,'2026-12-27 17:52:00');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `SETTING_KEY` varchar(80) NOT NULL,
  `SETTING_VALUE` text DEFAULT NULL,
  `DESCRIPTION` varchar(255) DEFAULT NULL,
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`SETTING_KEY`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES ('booking_advance_days','30','Max days ahead for booking','2026-04-07 06:53:39'),('booking_counter','100','Last booking number','2026-12-27 17:47:17'),('booking_ref_prefix','BK','Booking reference prefix','2026-04-07 06:53:39'),('business_preset','enterprise',NULL,'2026-12-27 18:47:22'),('business_type','both','Type of business: spa, salon, or both','2026-12-27 18:47:22'),('company_name','KUKU Saloon','Legal company name','2026-12-27 17:47:17'),('currency_symbol','₹','Currency symbol','2026-04-07 06:53:39'),('default_hsn','999721','Default HSN for spa services','2026-04-07 06:53:39'),('default_print_format','thermal',NULL,'2026-08-04 14:09:39'),('enabled_modules','\"all\"',NULL,'2026-12-27 18:47:22'),('face_match_threshold','0.5','Face recognition threshold (lower=stricter)','2026-04-07 06:53:39'),('gst_cgst_rate','2.5','CGST %','2026-06-25 11:23:02'),('gst_sgst_rate','2.5','SGST %','2026-06-25 11:23:02'),('invoice_counter','0','Last invoice number','2026-07-09 04:08:48'),('invoice_prefix','KUKU','Invoice number prefix','2026-12-27 17:47:17'),('late_threshold_mins','15','Minutes after shift start to mark as late','2026-04-07 06:53:39'),('login_background_image','/assets/uploads/login_bg_1783563395.png',NULL,'2026-07-09 02:18:11'),('loyalty_points_per_100','1',NULL,'2026-04-28 00:20:28'),('owner_pin','1234',NULL,'2026-06-18 09:35:56'),('print_enabled','YES','Enable thermal printing options after billing','2026-04-28 09:25:46'),('smtp_from_name','KUKU Saloon','From name for emails','2026-12-27 18:45:04'),('smtp_host','smtp.gmail.com','SMTP server','2026-04-07 06:53:39'),('smtp_pass','','SMTP password','2026-04-07 06:53:39'),('smtp_port','587','SMTP port','2026-04-07 06:53:39'),('smtp_user','owner','SMTP username','2026-07-09 06:42:31'),('tax_mode','inclusive',NULL,'2026-07-16 12:21:46'),('telegram_bot_token','','Telegram Bot Token','2026-04-07 06:53:39'),('telegram_chat_id','','Telegram Chat ID for alerts','2026-04-07 06:53:39'),('whatsapp_api_key','','WhatsApp Business API key','2026-04-07 06:53:39'),('whatsapp_api_link','https://api.whatsapp.com/send?phone={mobile}&text={message}','WhatsApp API URL template','2026-04-28 09:20:42'),('whatsapp_enabled','YES','Enable WhatsApp billing notifications','2026-04-28 09:20:42'),('whatsapp_phone_id','','WhatsApp Phone ID','2026-04-07 06:53:39');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_counters`
--

DROP TABLE IF EXISTS `ticket_counters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_counters` (
  `FY_LABEL` varchar(10) NOT NULL,
  `LAST_NUMBER` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`FY_LABEL`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_counters`
--

LOCK TABLES `ticket_counters` WRITE;
/*!40000 ALTER TABLE `ticket_counters` DISABLE KEYS */;
INSERT INTO `ticket_counters` VALUES ('26-27',2);
/*!40000 ALTER TABLE `ticket_counters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ticket_replies`
--

DROP TABLE IF EXISTS `ticket_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ticket_replies` (
  `REPLY_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TICKET_ID` int(10) unsigned NOT NULL,
  `AUTHOR_TYPE` enum('customer','staff') NOT NULL,
  `AUTHOR_USER_ID` int(10) unsigned DEFAULT NULL,
  `MESSAGE` text NOT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`REPLY_ID`),
  KEY `idx_ticket` (`TICKET_ID`),
  KEY `AUTHOR_USER_ID` (`AUTHOR_USER_ID`),
  CONSTRAINT `ticket_replies_ibfk_1` FOREIGN KEY (`TICKET_ID`) REFERENCES `tickets` (`TICKET_ID`) ON DELETE CASCADE,
  CONSTRAINT `ticket_replies_ibfk_2` FOREIGN KEY (`AUTHOR_USER_ID`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ticket_replies`
--

LOCK TABLES `ticket_replies` WRITE;
/*!40000 ALTER TABLE `ticket_replies` DISABLE KEYS */;
/*!40000 ALTER TABLE `ticket_replies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tickets` (
  `TICKET_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `TICKET_NUMBER` varchar(30) NOT NULL,
  `TOKEN` varchar(40) NOT NULL,
  `CUSTOMER_ID` int(10) unsigned NOT NULL,
  `OUTLET_ID` int(10) unsigned DEFAULT NULL,
  `INVOICE_ID` int(10) unsigned DEFAULT NULL,
  `BOOKING_ID` int(10) unsigned DEFAULT NULL,
  `SUBJECT` varchar(200) NOT NULL,
  `DESCRIPTION` text NOT NULL,
  `PRIORITY` enum('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `STATUS` enum('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `ASSIGNED_TO` int(10) unsigned DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  `UPDATED_AT` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `RESOLVED_AT` datetime DEFAULT NULL,
  PRIMARY KEY (`TICKET_ID`),
  UNIQUE KEY `uq_ticket_number` (`TICKET_NUMBER`),
  UNIQUE KEY `uq_ticket_token` (`TOKEN`),
  KEY `idx_customer` (`CUSTOMER_ID`),
  KEY `idx_outlet` (`OUTLET_ID`),
  KEY `idx_status` (`STATUS`),
  KEY `INVOICE_ID` (`INVOICE_ID`),
  KEY `BOOKING_ID` (`BOOKING_ID`),
  KEY `ASSIGNED_TO` (`ASSIGNED_TO`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`CUSTOMER_ID`) REFERENCES `customers` (`CUSTOMER_ID`) ON DELETE CASCADE,
  CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`OUTLET_ID`) REFERENCES `outlets` (`OUTLET_ID`) ON DELETE SET NULL,
  CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`INVOICE_ID`) REFERENCES `invoices` (`INVOICE_ID`) ON DELETE SET NULL,
  CONSTRAINT `tickets_ibfk_4` FOREIGN KEY (`BOOKING_ID`) REFERENCES `bookings` (`BOOKING_ID`) ON DELETE SET NULL,
  CONSTRAINT `tickets_ibfk_5` FOREIGN KEY (`ASSIGNED_TO`) REFERENCES `users` (`USER_ID`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
INSERT INTO `tickets` VALUES (1,'TKT-26-27-0001','kuku_tkt_001',1,1,NULL,NULL,'Reschedule bridal trial slot','Client requested shifting trial slot to Friday 4 PM.','medium','open',NULL,'2026-12-27 17:52:00','2026-12-27 17:52:00',NULL),(2,'TKT-26-27-0002','kuku_tkt_002',3,1,NULL,NULL,'Request GST invoice copy','Sent PDF copy of GST invoice to client email.','low','resolved',NULL,'2026-12-27 17:52:00','2026-12-27 17:52:00',NULL);
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `USER_ID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `USERNAME` varchar(60) NOT NULL,
  `PASSWORD_HASH` varchar(255) NOT NULL,
  `FULL_NAME` varchar(120) NOT NULL,
  `EMAIL` varchar(120) DEFAULT NULL,
  `MOBILE` varchar(20) DEFAULT NULL,
  `ROLE` enum('superadmin','owner','outlet_admin','cashier','employee') NOT NULL DEFAULT 'employee',
  `OUTLET_ID` int(10) unsigned DEFAULT NULL COMMENT 'NULL = all outlets (owner)',
  `ALLOWED_MODULES` text DEFAULT NULL,
  `IS_ACTIVE` tinyint(1) NOT NULL DEFAULT 1,
  `LAST_LOGIN` datetime DEFAULT NULL,
  `LOGIN_ATTEMPTS` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `LOCKED_UNTIL` datetime DEFAULT NULL,
  `CREATED_AT` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`USER_ID`),
  UNIQUE KEY `USERNAME` (`USERNAME`),
  KEY `OUTLET_ID` (`OUTLET_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'owner','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','KUKU Owner','owner@kukusaloon.com','9811000001','owner',NULL,NULL,1,'2026-12-27 19:08:15',0,NULL,'2026-12-27 17:52:00'),(2,'admin_main','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','Main Studio Manager','main@kukusaloon.com','9811001122','outlet_admin',1,NULL,1,'2026-12-27 18:47:23',0,NULL,'2026-12-27 17:52:00'),(3,'admin_west','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','West Lounge Manager','west@kukusaloon.com','9811003344','outlet_admin',2,NULL,1,NULL,0,NULL,'2026-12-27 17:52:00'),(4,'superadmin','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','Platform Super Admin','superadmin@kukusaloon.com','9811000000','superadmin',NULL,NULL,1,'2026-12-27 19:04:04',0,NULL,'2026-12-27 18:48:47'),(5,'staff','$2y$10$aGXy.LTY0PErFN4I.HGpaOaDQlt5A2TenpnF8YmTfTcSYd4TBjN1i','staff',NULL,'9811110099','employee',1,NULL,1,'2026-12-27 19:06:24',0,NULL,'2026-12-27 19:03:06');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-27 19:11:46
SET FOREIGN_KEY_CHECKS=1;
