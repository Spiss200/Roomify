/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.8.6-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: roomify
-- ------------------------------------------------------
-- Server version	11.8.6-MariaDB-5ubuntu0.1 from Ubuntu

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Sequence structure for `seq_invoice`
--

DROP SEQUENCE IF EXISTS `seq_invoice`;
CREATE SEQUENCE `seq_invoice` start with 1000 minvalue 1 maxvalue 9223372036854775806 increment by 1 cache 1000 nocycle ENGINE=InnoDB;
DO SETVAL(`seq_invoice`, 1000, 0);

--
-- Table structure for table `app_session_user`
--

DROP TABLE IF EXISTS `app_session_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_session_user` (
  `conn_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `set_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`conn_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `app_session_user`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `app_session_user` WRITE;
/*!40000 ALTER TABLE `app_session_user` DISABLE KEYS */;
/*!40000 ALTER TABLE `app_session_user` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `table_name` varchar(40) NOT NULL,
  `row_id` bigint(20) unsigned NOT NULL,
  `action` varchar(10) NOT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `db_user` varchar(80) NOT NULL,
  PRIMARY KEY (`id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
 PARTITION BY RANGE (to_days(`created_at`))
(PARTITION `p202611` VALUES LESS THAN (740316) ENGINE = InnoDB,
 PARTITION `p202612` VALUES LESS THAN (740347) ENGINE = InnoDB,
 PARTITION `pmax` VALUES LESS THAN MAXVALUE ENGINE = InnoDB);
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_code` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `hotel_id` varchar(255) NOT NULL,
  `hotel_name` varchar(255) NOT NULL,
  `hotel_foto` varchar(255) DEFAULT NULL,
  `room_type` varchar(255) NOT NULL,
  `room_price` int(11) NOT NULL,
  `checkin_date` date NOT NULL,
  `checkin_time` varchar(255) NOT NULL DEFAULT '14:00 WIB',
  `checkout_date` date NOT NULL,
  `checkout_time` varchar(255) NOT NULL DEFAULT '12:00 WIB',
  `nights` int(11) NOT NULL DEFAULT 1,
  `guests` int(11) NOT NULL DEFAULT 1,
  `guest_name` varchar(255) NOT NULL,
  `guest_email` varchar(255) NOT NULL,
  `guest_phone` varchar(255) NOT NULL,
  `no_ktp` varchar(255) NOT NULL,
  `special_requests` text DEFAULT NULL,
  `subtotal` int(11) NOT NULL,
  `tax` int(11) NOT NULL,
  `total_price` int(11) NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `payment_status` varchar(255) NOT NULL DEFAULT 'paid',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_booking_code_unique` (`booking_code`),
  KEY `idx_bookings_user_created` (`user_id`,`created_at`),
  KEY `idx_bookings_hotel_dates` (`hotel_id`,`checkin_date`,`checkout_date`),
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_bookings_total BEFORE INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  SET NEW.total_price = fn_hitung_total(NEW.room_price, NEW.nights, 0.11);
END IF */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_bookings_overbook BEFORE INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  BEGIN
    DECLARE v_allot INT; DECLARE v_cnt INT;
    SELECT COALESCE(MAX(allotment),5) INTO v_allot FROM room_inventory
     WHERE hotel_id=NEW.hotel_id AND room_type=NEW.room_type;
    SELECT COUNT(*) INTO v_cnt FROM bookings
     WHERE hotel_id=NEW.hotel_id AND room_type=NEW.room_type
       AND payment_status <> 'expired'
       AND checkin_date < NEW.checkout_date AND checkout_date > NEW.checkin_date;
    IF v_cnt >= v_allot THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Kamar penuh pada rentang tanggal tersebut';
    END IF;
  END;
END IF */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_bookings_auto_payment AFTER INSERT ON bookings FOR EACH ROW
IF (@msbd_loading IS NULL) THEN
  INSERT INTO payments(booking_id, method, amount, status, reference, created_at, updated_at)
  VALUES (NEW.id, 'pending', NEW.total_price, 'pending',
          CONCAT('INV-', NEXT VALUE FOR seq_invoice), NOW(), NOW());
END IF */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_bookings_audit_ins AFTER INSERT ON bookings FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('bookings', NEW.id, 'INSERT', NULL,
        JSON_OBJECT('code',NEW.booking_code,'total',NEW.total_price,'status',NEW.payment_status),
        CURRENT_USER()) */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_bookings_audit_upd AFTER UPDATE ON bookings FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('bookings', NEW.id, 'UPDATE',
        JSON_OBJECT('status',OLD.payment_status,'total',OLD.total_price),
        JSON_OBJECT('status',NEW.payment_status,'total',NEW.total_price),
        CURRENT_USER()) */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_11_12_000001_create_bookings_table',1),
(5,'2026_11_14_120631_add_is_admin_to_users_table',1),
(6,'2026_11_15_015936_add_avatar_to_users_table',1),
(7,'2026_11_15_015940_create_reviews_table',1),
(8,'2026_11_27_000001_msbd_mariadb_objects',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `mv_pendapatan_bulanan`
--

DROP TABLE IF EXISTS `mv_pendapatan_bulanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mv_pendapatan_bulanan` (
  `bulan` date NOT NULL,
  `jumlah_booking` int(11) NOT NULL,
  `pendapatan` bigint(20) NOT NULL,
  `refreshed_at` datetime NOT NULL,
  PRIMARY KEY (`bulan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mv_pendapatan_bulanan`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `mv_pendapatan_bulanan` WRITE;
/*!40000 ALTER TABLE `mv_pendapatan_bulanan` DISABLE KEYS */;
/*!40000 ALTER TABLE `mv_pendapatan_bulanan` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) unsigned NOT NULL,
  `method` varchar(30) NOT NULL DEFAULT 'pending',
  `amount` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `reference` varchar(64) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_pay_booking` (`booking_id`),
  KEY `idx_payments_status` (`status`),
  CONSTRAINT `fk_pay_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_pay_amount` CHECK (`amount` > 0),
  CONSTRAINT `chk_pay_status` CHECK (`status` in ('pending','success','failed','expired'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`roomify`@`localhost`*/ /*!50003 TRIGGER trg_payments_audit_upd AFTER UPDATE ON payments FOR EACH ROW
INSERT INTO audit_log(table_name,row_id,action,old_data,new_data,db_user)
VALUES ('payments', NEW.id, 'UPDATE',
        JSON_OBJECT('status',OLD.status), JSON_OBJECT('status',NEW.status), CURRENT_USER()) */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `reviews`
--

DROP TABLE IF EXISTS `reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reviews`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `reviews` WRITE;
/*!40000 ALTER TABLE `reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `reviews` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `room_inventory`
--

DROP TABLE IF EXISTS `room_inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `room_inventory` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `hotel_id` varchar(80) NOT NULL,
  `room_type` varchar(80) NOT NULL,
  `allotment` int(11) NOT NULL DEFAULT 5,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inv` (`hotel_id`,`room_type`),
  CONSTRAINT `chk_allot` CHECK (`allotment` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `room_inventory`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `room_inventory` WRITE;
/*!40000 ALTER TABLE `room_inventory` DISABLE KEYS */;
/*!40000 ALTER TABLE `room_inventory` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=163 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Bintang Pamungkas','pamungkas@gmail.com',NULL,'$2y$12$/LIGRxAQD8ZoxXXZEeKtJepNFMwv1TP876b5VIpUKof44dKQ2/SGm',1,NULL,'2026-11-12 03:55:19','2026-11-14 05:06:46'),
(2,'Reze','okevivo854@gmail.com',NULL,'$2y$12$T051j53MkfLLMUsZfvQFVOKNWxW4K4NiUBQJC6OdjADu7/FxpBs1e',0,NULL,'2026-11-14 18:49:40','2026-11-14 18:49:40'),
(3,'Indra Sitorus','indra.sitorus23@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(4,'Arif Santoso','arif.santoso262@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(5,'Zahra Permata','zahra.permata692@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(6,'Dewi Rahmawati','dewi.rahmawati342@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(7,'Budi Maharani','budi.maharani501@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(8,'Lestari Lubis','lestari.lubis573@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(9,'Rian Utami','rian.utami582@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(10,'Dewi Saputra','dewi.saputra82@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(11,'Bayu Lubis','bayu.lubis382@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(12,'Cindy Rahmawati','cindy.rahmawati392@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(13,'Dimas Sinaga','dimas.sinaga407@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(14,'Silvia Lubis','silvia.lubis115@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(15,'Putri Hidayat','putri.hidayat451@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(16,'Dina Wijaya','dina.wijaya256@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(17,'Dina Syahputra','dina.syahputra502@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(18,'Gilang Permata','gilang.permata592@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(19,'Rizky Safitri','rizky.safitri158@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(20,'Hana Damanik','hana.damanik611@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(21,'Cindy Lestari','cindy.lestari787@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(22,'Fajar Karo-karo','fajar.karo-karo881@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(23,'Bambang Siregar','bambang.siregar776@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(24,'Siti Saputra','siti.saputra616@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(25,'Siska Safitri','siska.safitri82@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(26,'Gita Tarigan','gita.tarigan998@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(27,'Budi Saputra','budi.saputra218@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(28,'Rangga Permata','rangga.permata780@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(29,'Intan Rahmawati','intan.rahmawati512@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(30,'Zahra Anggraini','zahra.anggraini576@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(31,'Intan Panggabean','intan.panggabean477@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(32,'Ratna Saragih','ratna.saragih281@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(33,'Dina Pratama','dina.pratama220@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(34,'Kevin Tarigan','kevin.tarigan525@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(35,'Nurul Surbakti','nurul.surbakti995@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(36,'Anisa Panjaitan','anisa.panjaitan83@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:08','2026-11-14 19:01:08'),
(37,'Rio Purba','rio.purba914@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(38,'Ferry Ginting','ferry.ginting707@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(39,'Wulan Wijaya','wulan.wijaya484@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(40,'Rizky Saputra','rizky.saputra862@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(41,'Kartika Syahputra','kartika.syahputra811@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(42,'Rio Manurung','rio.manurung687@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(43,'Silvia Lubis','silvia.lubis93@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(44,'Bagus Sembiring','bagus.sembiring453@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(45,'Anisa Kusuma','anisa.kusuma800@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(46,'Aditya Tanjung','aditya.tanjung886@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(47,'Rahmat Sembiring','rahmat.sembiring602@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(48,'Bella Tarigan','bella.tarigan660@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(49,'Fitri Saragih','fitri.saragih19@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(50,'Clara Lubis','clara.lubis664@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(51,'Kevin Tarigan','kevin.tarigan710@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(52,'Dina Santoso','dina.santoso389@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(53,'Fajar Hidayat','fajar.hidayat188@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(54,'Ratna Gunawan','ratna.gunawan220@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(55,'Ferry Pratama','ferry.pratama852@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(56,'Rizky Pratama','rizky.pratama855@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(57,'Ferry Perangin-angin','ferry.perangin-angin712@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(58,'Bambang Tarigan','bambang.tarigan319@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(59,'Agung Damanik','agung.damanik204@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(60,'Tari Tarigan','tari.tarigan410@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(61,'Siska Lestari','siska.lestari366@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(62,'Bambang Hidayat','bambang.hidayat598@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(63,'Mega Pasaribu','mega.pasaribu137@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(64,'Wulan Ginting','wulan.ginting350@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(65,'Anisa Syahputra','anisa.syahputra639@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(66,'Vina Pohan','vina.pohan907@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(67,'Gita Tanjung','gita.tanjung183@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(68,'Vina Lubis','vina.lubis105@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(69,'Rina Wijaya','rina.wijaya605@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(70,'Kevin Siregar','kevin.siregar396@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(71,'Nurul Setiawan','nurul.setiawan324@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(72,'Dian Maharani','dian.maharani445@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(73,'Rio Pasaribu','rio.pasaribu907@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(74,'Lestari Nugraha','lestari.nugraha991@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(75,'Bambang Kusuma','bambang.kusuma524@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(76,'Rangga Lubis','rangga.lubis708@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(77,'Danang Panggabean','danang.panggabean625@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(78,'Maya Setiawan','maya.setiawan154@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(79,'Kartika Saputra','kartika.saputra346@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(80,'Surya Safitri','surya.safitri452@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(81,'Rahmat Hidayat','rahmat.hidayat142@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(82,'Arif Nugraha','arif.nugraha663@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(83,'Lestari Safitri','lestari.safitri686@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(84,'Bambang Karo-karo','bambang.karo-karo800@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(85,'Wulan Sembiring','wulan.sembiring186@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(86,'Tari Hutabarat','tari.hutabarat215@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(87,'Sari Rahmawati','sari.rahmawati103@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(88,'Nabila Utami','nabila.utami138@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(89,'Bambang Safitri','bambang.safitri967@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(90,'Nurul Panggabean','nurul.panggabean228@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(91,'Aditya Maharani','aditya.maharani635@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(92,'Intan Rahmawati','intan.rahmawati902@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(93,'Rangga Harahap','rangga.harahap667@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(94,'Tiara Damanik','tiara.damanik934@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(95,'Fitri Manurung','fitri.manurung831@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(96,'Tiara Tarigan','tiara.tarigan36@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(97,'Budi Rahmawati','budi.rahmawati333@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(98,'Budi Panjaitan','budi.panjaitan782@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(99,'Rina Pratama','rina.pratama846@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(100,'Rian Tarigan','rian.tarigan436@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(101,'Bambang Simanjuntak','bambang.simanjuntak329@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(102,'Rian Utami','rian.utami660@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(103,'Silvia Setiawan','silvia.setiawan333@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(104,'Mega Santoso','mega.santoso972@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(105,'Ilham Panjaitan','ilham.panjaitan239@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(106,'Rian Perangin-angin','rian.perangin-angin484@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(107,'Tiara Lubis','tiara.lubis871@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(108,'Agung Nugraha','agung.nugraha301@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(109,'Mega Manurung','mega.manurung167@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(110,'Wahyu Nugraha','wahyu.nugraha737@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(111,'Danang Tarigan','danang.tarigan618@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(112,'Rizky Nasution','rizky.nasution55@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(113,'Hana Perangin-angin','hana.perangin-angin962@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(114,'Rizky Simanjuntak','rizky.simanjuntak120@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(115,'Gita Utami','gita.utami160@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(116,'Wahyu Manurung','wahyu.manurung905@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(117,'Intan Pratama','intan.pratama724@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(118,'Nabila Damanik','nabila.damanik160@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(119,'Anisa Utami','anisa.utami552@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(120,'Bagus Hutabarat','bagus.hutabarat552@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(121,'Lestari Anggraini','lestari.anggraini944@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(122,'Eko Sinaga','eko.sinaga323@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(123,'Putri Saputra','putri.saputra812@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(124,'Hana Sitompul','hana.sitompul658@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(125,'Dimas Harahap','dimas.harahap633@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(126,'Nurul Rahmawati','nurul.rahmawati78@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(127,'Melati Tarigan','melati.tarigan587@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(128,'Wahyu Siregar','wahyu.siregar886@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(129,'Ferry Simanjuntak','ferry.simanjuntak384@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(130,'Budi Nasution','budi.nasution350@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(131,'Fajar Anggraini','fajar.anggraini855@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(132,'Dina Lubis','dina.lubis515@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(133,'Aldo Setiawan','aldo.setiawan802@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(134,'Aldo Pasaribu','aldo.pasaribu459@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(135,'Rina Hutabarat','rina.hutabarat240@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(136,'Agung Damanik','agung.damanik457@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(137,'Melati Karo-karo','melati.karo-karo293@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(138,'Kartika Hutabarat','kartika.hutabarat442@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(139,'Yusuf Nasution','yusuf.nasution630@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(140,'Nurul Surbakti','nurul.surbakti97@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(141,'Aditya Kusuma','aditya.kusuma214@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(142,'Vina Batubara','vina.batubara20@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(143,'Hana Simanjuntak','hana.simanjuntak177@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(144,'Lestari Sitompul','lestari.sitompul839@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(145,'Kevin Kusuma','kevin.kusuma667@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(146,'Siti Hidayat','siti.hidayat146@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(147,'Dina Sitompul','dina.sitompul319@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(148,'Satria Tarigan','satria.tarigan44@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(149,'Lestari Santoso','lestari.santoso407@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(150,'Surya Batubara','surya.batubara115@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(151,'Silvia Harahap','silvia.harahap282@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(152,'Lestari Hutabarat','lestari.hutabarat196@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(153,'Wulan Tarigan','wulan.tarigan587@yahoo.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(154,'Kevin Sembiring','kevin.sembiring955@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(155,'Nurul Lestari','nurul.lestari960@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(156,'Kartika Panggabean','kartika.panggabean766@icloud.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(157,'Arif Tarigan','arif.tarigan118@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(158,'Anisa Panjaitan','anisa.panjaitan889@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(159,'Satria Sitorus','satria.sitorus98@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(160,'Putri Lubis','putri.lubis440@hotmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(161,'Maya Pratama','maya.pratama160@outlook.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09'),
(162,'Yoga Kusuma','yoga.kusuma85@gmail.com',NULL,'$2y$12$K.20pTbz21kqNUMQiHxd4eA0NVk8SIqLcvk8VWDysL9x7pfAvbGpS',0,NULL,'2026-11-14 19:01:09','2026-11-14 19:01:09');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Temporary table structure for view `v_booking_detail`
--

DROP TABLE IF EXISTS `v_booking_detail`;
/*!50001 DROP VIEW IF EXISTS `v_booking_detail`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_booking_detail` AS SELECT
 1 AS `id`,
  1 AS `booking_code`,
  1 AS `pemesan`,
  1 AS `hotel_name`,
  1 AS `room_type`,
  1 AS `checkin_date`,
  1 AS `checkout_date`,
  1 AS `nights`,
  1 AS `total_price`,
  1 AS `payment_status`,
  1 AS `method`,
  1 AS `reference`,
  1 AS `paid_at` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_booking_own`
--

DROP TABLE IF EXISTS `v_booking_own`;
/*!50001 DROP VIEW IF EXISTS `v_booking_own`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_booking_own` AS SELECT
 1 AS `id`,
  1 AS `booking_code`,
  1 AS `user_id`,
  1 AS `hotel_id`,
  1 AS `hotel_name`,
  1 AS `hotel_foto`,
  1 AS `room_type`,
  1 AS `room_price`,
  1 AS `checkin_date`,
  1 AS `checkin_time`,
  1 AS `checkout_date`,
  1 AS `checkout_time`,
  1 AS `nights`,
  1 AS `guests`,
  1 AS `guest_name`,
  1 AS `guest_email`,
  1 AS `guest_phone`,
  1 AS `no_ktp`,
  1 AS `special_requests`,
  1 AS `subtotal`,
  1 AS `tax`,
  1 AS `total_price`,
  1 AS `payment_method`,
  1 AS `payment_status`,
  1 AS `created_at`,
  1 AS `updated_at` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_booking_pending`
--

DROP TABLE IF EXISTS `v_booking_pending`;
/*!50001 DROP VIEW IF EXISTS `v_booking_pending`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8mb4;
/*!50001 CREATE VIEW `v_booking_pending` AS SELECT
 1 AS `id`,
  1 AS `booking_code`,
  1 AS `user_id`,
  1 AS `total_price`,
  1 AS `payment_status` */;
SET character_set_client = @saved_cs_client;

--
-- Dumping events for database 'roomify'
--
/*!50106 SET @save_time_zone= @@TIME_ZONE */ ;
/*!50106 DROP EVENT IF EXISTS `evt_expire_unpaid` */;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`roomify`@`localhost`*/ /*!50106 EVENT `evt_expire_unpaid` ON SCHEDULE EVERY 5 MINUTE STARTS '2026-11-26 21:41:20' ON COMPLETION NOT PRESERVE ENABLE DO UPDATE bookings SET payment_status='expired'
WHERE payment_status='pending' AND created_at < NOW() - INTERVAL 2 HOUR */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
/*!50106 DROP EVENT IF EXISTS `evt_purge_session` */;;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`roomify`@`localhost`*/ /*!50106 EVENT `evt_purge_session` ON SCHEDULE EVERY 1 HOUR STARTS '2026-11-26 21:41:20' ON COMPLETION NOT PRESERVE ENABLE DO DELETE FROM app_session_user WHERE conn_id NOT IN (SELECT ID FROM information_schema.PROCESSLIST) */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
/*!50106 DROP EVENT IF EXISTS `evt_refresh_mv` */;;
DELIMITER ;;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;;
/*!50003 SET character_set_client  = utf8mb4 */ ;;
/*!50003 SET character_set_results = utf8mb4 */ ;;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;;
/*!50003 SET @saved_time_zone      = @@time_zone */ ;;
/*!50003 SET time_zone             = 'SYSTEM' */ ;;
/*!50106 CREATE*/ /*!50117 DEFINER=`roomify`@`localhost`*/ /*!50106 EVENT `evt_refresh_mv` ON SCHEDULE EVERY 5 MINUTE STARTS '2026-11-26 21:41:20' ON COMPLETION NOT PRESERVE ENABLE DO REPLACE INTO mv_pendapatan_bulanan(bulan, jumlah_booking, pendapatan, refreshed_at)
SELECT DATE_FORMAT(created_at,'%Y-%m-01'), COUNT(*), COALESCE(SUM(total_price),0), NOW()
FROM bookings WHERE payment_status='paid' GROUP BY 1 */ ;;
/*!50003 SET time_zone             = @saved_time_zone */ ;;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;;
/*!50003 SET character_set_client  = @saved_cs_client */ ;;
/*!50003 SET character_set_results = @saved_cs_results */ ;;
/*!50003 SET collation_connection  = @saved_col_connection */ ;;
DELIMITER ;
/*!50106 SET TIME_ZONE= @save_time_zone */ ;

--
-- Dumping routines for database 'roomify'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_hitung_total` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`roomify`@`localhost` FUNCTION `fn_hitung_total`(p_harga INT, p_malam INT, p_pajak DECIMAL(5,2)) RETURNS int(11)
    DETERMINISTIC
RETURN ROUND(p_harga * p_malam * (1 + p_pajak)) ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_proses_pembayaran` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`roomify`@`localhost` PROCEDURE `sp_proses_pembayaran`(IN p_booking_id BIGINT, IN p_method VARCHAR(30), IN p_reference VARCHAR(64))
BEGIN
  DECLARE v_status VARCHAR(20);
  SELECT payment_status INTO v_status FROM bookings WHERE id = p_booking_id FOR UPDATE;
  IF v_status = 'paid' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Booking sudah dibayar (idempotency)';
  END IF;
  UPDATE payments SET status='success', method=p_method, reference=p_reference, paid_at=NOW()
   WHERE booking_id=p_booking_id AND status='pending' ORDER BY id DESC LIMIT 1;
  UPDATE bookings SET payment_status='paid' WHERE id=p_booking_id;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Final view structure for view `v_booking_detail`
--

/*!50001 DROP VIEW IF EXISTS `v_booking_detail`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`roomify`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_booking_detail` AS select `b`.`id` AS `id`,`b`.`booking_code` AS `booking_code`,`u`.`name` AS `pemesan`,`b`.`hotel_name` AS `hotel_name`,`b`.`room_type` AS `room_type`,`b`.`checkin_date` AS `checkin_date`,`b`.`checkout_date` AS `checkout_date`,`b`.`nights` AS `nights`,`b`.`total_price` AS `total_price`,`b`.`payment_status` AS `payment_status`,`p`.`method` AS `method`,`p`.`reference` AS `reference`,`p`.`paid_at` AS `paid_at` from ((`bookings` `b` left join `users` `u` on(`u`.`id` = `b`.`user_id`)) left join `payments` `p` on(`p`.`booking_id` = `b`.`id` and `p`.`status` = 'success')) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_booking_own`
--

/*!50001 DROP VIEW IF EXISTS `v_booking_own`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`roomify`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_booking_own` AS select `b`.`id` AS `id`,`b`.`booking_code` AS `booking_code`,`b`.`user_id` AS `user_id`,`b`.`hotel_id` AS `hotel_id`,`b`.`hotel_name` AS `hotel_name`,`b`.`hotel_foto` AS `hotel_foto`,`b`.`room_type` AS `room_type`,`b`.`room_price` AS `room_price`,`b`.`checkin_date` AS `checkin_date`,`b`.`checkin_time` AS `checkin_time`,`b`.`checkout_date` AS `checkout_date`,`b`.`checkout_time` AS `checkout_time`,`b`.`nights` AS `nights`,`b`.`guests` AS `guests`,`b`.`guest_name` AS `guest_name`,`b`.`guest_email` AS `guest_email`,`b`.`guest_phone` AS `guest_phone`,`b`.`no_ktp` AS `no_ktp`,`b`.`special_requests` AS `special_requests`,`b`.`subtotal` AS `subtotal`,`b`.`tax` AS `tax`,`b`.`total_price` AS `total_price`,`b`.`payment_method` AS `payment_method`,`b`.`payment_status` AS `payment_status`,`b`.`created_at` AS `created_at`,`b`.`updated_at` AS `updated_at` from (`bookings` `b` join `app_session_user` `s` on(`s`.`conn_id` = connection_id() and `b`.`user_id` = `s`.`user_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_booking_pending`
--

/*!50001 DROP VIEW IF EXISTS `v_booking_pending`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`roomify`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_booking_pending` AS select `bookings`.`id` AS `id`,`bookings`.`booking_code` AS `booking_code`,`bookings`.`user_id` AS `user_id`,`bookings`.`total_price` AS `total_price`,`bookings`.`payment_status` AS `payment_status` from `bookings` where `bookings`.`payment_status` = 'pending' */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2026-11-26 21:41:21
