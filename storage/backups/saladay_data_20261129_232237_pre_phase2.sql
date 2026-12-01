-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: saladay_data
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `authorized_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `cash_session_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `target_type` varchar(80) DEFAULT NULL,
  `target_id` varchar(64) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_authorized_by_user_id_foreign` (`authorized_by_user_id`),
  KEY `audit_logs_cash_session_id_index` (`cash_session_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`),
  CONSTRAINT `audit_logs_authorized_by_user_id_foreign` FOREIGN KEY (`authorized_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=213 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 06:08:31'),(2,NULL,NULL,NULL,'pos.verify_pin.save_order',NULL,NULL,'[]','127.0.0.1','2026-11-29 06:15:27'),(3,NULL,NULL,NULL,'order.test_mode_used',NULL,NULL,'{\"total\":167,\"items_count\":4}','127.0.0.1','2026-11-29 06:15:53'),(4,2,NULL,NULL,'pin.login.failed','User','2','[]','127.0.0.1','2026-11-29 06:26:25'),(5,1,NULL,NULL,'pin.login.failed','User','1','[]','127.0.0.1','2026-11-29 06:26:50'),(6,2,NULL,NULL,'pin.login.failed','User','2','[]','127.0.0.1','2026-11-29 06:27:08'),(7,1,1,NULL,'user.pin_reset','User','2','{\"role\":\"cashier\",\"is_active\":true}','127.0.0.1','2026-11-29 06:34:29'),(8,1,1,NULL,'user.pin_reset','User','1','{\"role\":\"admin\",\"is_active\":true}','127.0.0.1','2026-11-29 06:35:03'),(9,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 06:35:17'),(10,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 06:35:58'),(11,1,NULL,NULL,'pin.login.failed','User','1','[]','127.0.0.1','2026-11-29 06:36:38'),(12,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 06:36:43'),(13,2,NULL,NULL,'pin.login.failed','User','2','[]','127.0.0.1','2026-11-29 06:41:07'),(14,1,NULL,NULL,'pin.login.failed','User','1','[]','127.0.0.1','2026-11-29 06:41:07'),(15,2,NULL,NULL,'pos.reset_daily_counter.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 06:41:27'),(16,2,NULL,NULL,'pos.verify_pin.save_order.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 06:41:27'),(17,2,NULL,NULL,'order.test_mode_denied',NULL,NULL,'[]','127.0.0.1','2026-11-29 06:41:27'),(18,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 06:41:27'),(19,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 06:41:27'),(20,1,1,NULL,'pos.verify_pin.save_order',NULL,NULL,'[]','127.0.0.1','2026-11-29 06:47:37'),(21,1,NULL,NULL,'order.test_mode_used',NULL,NULL,'{\"total\":68,\"items_count\":2}','127.0.0.1','2026-11-29 06:47:48'),(22,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 06:48:29'),(23,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 06:49:04'),(24,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 06:49:11'),(25,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 07:16:58'),(26,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:17:07'),(27,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:17:10'),(28,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:17:16'),(29,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:17:22'),(30,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:17:31'),(31,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:17:42'),(32,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:25:52'),(33,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:25:56'),(34,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:25:59'),(35,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:03'),(36,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:06'),(37,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:10'),(38,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:11'),(39,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:13'),(40,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:16'),(41,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:21'),(42,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:26'),(43,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:41'),(44,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:44'),(45,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:46'),(46,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:26:51'),(47,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:26:53'),(48,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:27:01'),(49,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:27:10'),(50,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:27:13'),(51,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:27:16'),(52,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:27:19'),(53,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:27:32'),(54,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:27:54'),(55,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:28:06'),(56,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:28:45'),(57,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:28:48'),(58,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:28:51'),(59,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:28:55'),(60,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:28:59'),(61,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:29:51'),(62,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:29:54'),(63,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:29:57'),(64,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:30:00'),(65,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:30:05'),(66,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:30:42'),(67,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:30:51'),(68,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:30:53'),(69,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:30:58'),(70,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:31:57'),(71,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:32:05'),(72,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:32:10'),(73,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:32:28'),(74,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:32:43'),(75,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:32:49'),(76,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 07:35:24'),(77,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 07:35:33'),(78,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:35:47'),(79,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:36:01'),(80,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:36:05'),(81,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 07:36:26'),(82,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 07:36:35'),(83,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:36:43'),(84,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 07:37:28'),(85,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 07:37:36'),(86,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:37:42'),(87,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 07:37:48'),(88,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 07:37:58'),(89,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:38:05'),(90,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:38:27'),(91,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:38:34'),(92,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:38:42'),(93,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:43:46'),(94,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:51:53'),(95,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:52:49'),(96,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:52:57'),(97,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 07:53:00'),(98,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 07:54:28'),(99,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:00:34'),(100,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:00:50'),(101,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:00:53'),(102,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:00:55'),(103,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:01:01'),(104,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:01:42'),(105,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:01:43'),(106,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:01:46'),(107,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:03:51'),(108,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:07:17'),(109,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:07:31'),(110,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:07:51'),(111,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 08:10:43'),(112,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 08:11:45'),(113,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 14:33:56'),(114,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:34:13'),(115,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:34:17'),(116,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:34:24'),(117,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:34:34'),(118,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:34:39'),(119,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:34:42'),(120,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:37:54'),(121,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:38:00'),(122,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:38:02'),(123,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:39:47'),(124,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:41:44'),(125,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:43:49'),(126,1,1,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 14:43:54'),(127,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 14:46:59'),(128,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 14:50:13'),(129,1,1,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 15:11:01'),(130,1,1,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 15:18:53'),(131,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 15:40:13'),(132,1,NULL,NULL,'user.locale_updated','User','1','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 15:40:15'),(133,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 15:47:05'),(134,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 15:47:16'),(135,1,1,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 15:48:47'),(136,1,NULL,NULL,'personal_invoice.created','PersonalInvoice','1','{\"customer_name\":\"zakaria\",\"total\":65}','127.0.0.1','2026-11-29 15:49:58'),(137,1,1,NULL,'complimentary_meal.created','ComplimentaryMeal','1','{\"meal_type\":\"personnel\",\"beneficiary_name\":\"zakaria\",\"indicative_total\":47,\"collected_amount\":0,\"cashier_user_id\":1}','127.0.0.1','2026-11-29 16:07:11'),(138,1,1,NULL,'complimentary_meal.created','ComplimentaryMeal','2','{\"ticket_number\":\"FAM-001\",\"meal_type\":\"family\",\"beneficiary_name\":\"zakaria+\",\"indicative_total\":90,\"collected_amount\":0,\"cashier_user_id\":1,\"printed\":true,\"print_status\":\"dispatched\"}','127.0.0.1','2026-11-29 17:24:33'),(139,1,NULL,NULL,'auth.pos_logout','User','1','[]','127.0.0.1','2026-11-29 17:30:24'),(140,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 17:30:35'),(141,2,2,NULL,'complimentary_meal.created','ComplimentaryMeal','3','{\"ticket_number\":\"PER-001\",\"meal_type\":\"personnel\",\"beneficiary_name\":\"zakaria\",\"indicative_total\":45,\"collected_amount\":0,\"cashier_user_id\":2,\"printed\":true,\"print_status\":\"dispatched\"}','127.0.0.1','2026-11-29 17:32:47'),(142,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 17:32:56'),(143,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 17:45:47'),(144,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 17:46:22'),(145,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 17:46:42'),(146,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 17:47:04'),(147,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 17:51:12'),(148,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 17:51:22'),(149,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 17:52:22'),(150,2,NULL,NULL,'pos.verify_pin.save_order.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 18:01:11'),(151,2,NULL,NULL,'pos.verify_pin.save_order.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 18:01:16'),(152,2,NULL,NULL,'pos.verify_pin.save_order.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 18:01:21'),(153,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 18:32:48'),(154,1,NULL,NULL,'pin.login.failed','User','1','[]','127.0.0.1','2026-11-29 18:33:19'),(155,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 18:34:21'),(156,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 19:27:22'),(157,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 19:27:34'),(158,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 19:27:39'),(159,2,2,NULL,'pos.open_drawer',NULL,NULL,'[]','127.0.0.1','2026-11-29 20:03:39'),(160,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 20:05:12'),(161,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 20:35:49'),(162,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 20:38:31'),(163,2,2,NULL,'complimentary_meal.created','ComplimentaryMeal','6','{\"ticket_number\":\"PER-001\",\"meal_type\":\"personnel\",\"beneficiary_name\":\"ss\",\"indicative_total\":47,\"collected_amount\":0,\"cashier_user_id\":2,\"cash_session_id\":null,\"printed\":true,\"print_status\":\"dispatched\"}','127.0.0.1','2026-11-29 20:44:19'),(164,2,2,NULL,'complimentary_meal.created','ComplimentaryMeal','7','{\"ticket_number\":\"PER-002\",\"meal_type\":\"personnel\",\"beneficiary_name\":\"9625\",\"indicative_total\":47,\"collected_amount\":0,\"cashier_user_id\":2,\"cash_session_id\":null,\"printed\":true,\"print_status\":\"dispatched\"}','127.0.0.1','2026-11-29 20:46:12'),(165,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 20:47:27'),(166,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:01:32'),(167,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:01:52'),(168,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:02:35'),(169,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:17:02'),(170,2,2,NULL,'pos.verify_pin.general',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:17:12'),(171,2,2,NULL,'complimentary_meal.created','ComplimentaryMeal','8','{\"ticket_number\":\"PER-001\",\"meal_type\":\"personnel\",\"beneficiary_name\":\"trtrhy\",\"indicative_total\":50,\"collected_amount\":0,\"cashier_user_id\":2,\"cash_session_id\":null,\"printed\":true,\"print_status\":\"dispatched\"}','127.0.0.1','2026-11-29 21:17:56'),(172,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:20:58'),(173,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:24:39'),(174,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 21:34:43'),(175,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 21:34:52'),(176,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:35:04'),(177,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 21:35:48'),(178,1,1,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:35:57'),(179,1,1,NULL,'order.reprinted','Order','31','{\"ticket_type\":\"kitchen\",\"is_duplicate\":true,\"status\":\"dispatched\"}','127.0.0.1','2026-11-29 21:36:05'),(180,1,1,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:36:13'),(181,1,1,NULL,'order.reprinted','Order','31','{\"ticket_type\":\"customer\",\"is_duplicate\":true,\"status\":\"dispatched\"}','127.0.0.1','2026-11-29 21:36:19'),(182,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 21:37:27'),(183,2,NULL,NULL,'pos.reset_daily_counter.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 21:38:12'),(184,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 21:38:27'),(185,1,1,NULL,'pos.reset_daily_counter',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:39:06'),(186,1,1,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:39:22'),(187,1,1,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:40:00'),(188,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 21:40:54'),(189,2,NULL,NULL,'pos.reset_daily_counter.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 21:41:04'),(190,2,2,NULL,'pos.verify_pin.recent_orders',NULL,NULL,'[]','127.0.0.1','2026-11-29 21:52:59'),(191,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 22:10:21'),(192,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 22:12:36'),(193,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 22:12:56'),(194,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 22:13:11'),(195,2,NULL,1,'cash_session.opened','CashSession','1','{\"opening_float\":1000}','127.0.0.1','2026-11-29 22:21:14'),(196,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 22:21:25'),(197,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 22:23:27'),(198,2,NULL,NULL,'pos.reset_daily_counter.forbidden_role',NULL,NULL,'{\"required_role\":\"admin\"}','127.0.0.1','2026-11-29 22:24:27'),(199,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 22:33:23'),(200,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 22:33:26'),(201,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"en\"}','127.0.0.1','2026-11-29 22:33:31'),(202,2,NULL,1,'cash_session.closed','CashSession','1','{\"closing_cash_counted\":0,\"closing_cash_expected\":1000,\"closing_variance\":-1000}','127.0.0.1','2026-11-29 22:33:48'),(203,2,NULL,2,'cash_session.opened','CashSession','2','{\"opening_float\":56}','127.0.0.1','2026-11-29 22:34:24'),(204,2,NULL,NULL,'user.locale_updated','User','2','{\"locale\":\"fr\"}','127.0.0.1','2026-11-29 22:34:34'),(205,2,NULL,2,'cash_session.closed','CashSession','2','{\"closing_cash_counted\":0,\"closing_cash_expected\":56,\"closing_variance\":-56}','127.0.0.1','2026-11-29 22:34:40'),(206,2,NULL,3,'cash_session.opened','CashSession','3','{\"opening_float\":626}','127.0.0.1','2026-11-29 22:37:19'),(207,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 23:03:43'),(208,2,NULL,NULL,'pin.login.success','User','2','{\"role\":\"cashier\"}','127.0.0.1','2026-11-29 23:03:58'),(209,2,NULL,3,'cash_session.closed','CashSession','3','{\"closing_cash_counted\":0,\"closing_cash_expected\":626,\"closing_variance\":-626}','127.0.0.1','2026-11-29 23:04:06'),(210,2,NULL,4,'cash_session.opened','CashSession','4','{\"opening_float\":236}','127.0.0.1','2026-11-29 23:07:09'),(211,2,NULL,NULL,'auth.pos_logout','User','2','[]','127.0.0.1','2026-11-29 23:07:15'),(212,1,NULL,NULL,'pin.login.success','User','1','{\"role\":\"admin\"}','127.0.0.1','2026-11-29 23:08:12');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('laravel_cache_livewire-rate-limiter:a17961fa74e9275d529f489537f179c05d50c2f3','i:1;',1795930202),('laravel_cache_livewire-rate-limiter:a17961fa74e9275d529f489537f179c05d50c2f3:timer','i:1795930202;',1795930202),('laravel_cache_pos-pin-ip:127.0.0.1:timer','i:1795973659;',1795973659);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cash_sessions`
--

DROP TABLE IF EXISTS `cash_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cash_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open',
  `opening_float` decimal(10,2) NOT NULL DEFAULT 1000.00,
  `closing_cash_counted` decimal(10,2) DEFAULT NULL,
  `closing_cash_expected` decimal(10,2) DEFAULT NULL,
  `closing_variance` decimal(10,2) DEFAULT NULL,
  `opened_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `closed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cash_sessions_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `cash_sessions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash_sessions`
--

LOCK TABLES `cash_sessions` WRITE;
/*!40000 ALTER TABLE `cash_sessions` DISABLE KEYS */;
INSERT INTO `cash_sessions` VALUES (1,2,'closed',1000.00,0.00,1000.00,-1000.00,'2026-11-29 21:33:47','2026-11-29 22:33:47','2026-11-29 22:21:14','2026-11-29 22:33:47'),(2,2,'closed',56.00,0.00,56.00,-56.00,'2026-11-29 21:34:39','2026-11-29 22:34:39','2026-11-29 22:34:24','2026-11-29 22:34:39'),(3,2,'closed',626.00,0.00,626.00,-626.00,'2026-11-29 22:04:05','2026-11-29 23:04:05','2026-11-29 22:37:19','2026-11-29 23:04:05'),(4,2,'open',236.00,NULL,NULL,NULL,'2026-11-29 23:07:09',NULL,'2026-11-29 23:07:09','2026-11-29 23:07:09');
/*!40000 ALTER TABLE `cash_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (18,'Taco Day','categories/taco day.png',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(19,'Burger','categories/burger.png',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(20,'Taco Bowl','categories/taco bowl.png',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(21,'Tafrnout','categories/tafrnout.jpg',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(22,'Golden Box','categories/golden box.png',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(23,'Salade','categories/salade.jpg',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(24,'Jus naturels','categories/jus.png',1,'2026-11-27 00:32:11','2026-11-27 04:49:26'),(25,'Suppléments','categories/supplements.jpg',1,'2026-11-28 03:41:09','2026-11-28 04:10:22');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complimentary_meal_items`
--

DROP TABLE IF EXISTS `complimentary_meal_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complimentary_meal_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `complimentary_meal_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `product_name` varchar(180) NOT NULL,
  `variant_notes` varchar(255) DEFAULT NULL,
  `customizations_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customizations_json`)),
  `customization_summary` text DEFAULT NULL,
  `unit_price_snapshot` decimal(10,2) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `indicative_line_total` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complimentary_meal_items_complimentary_meal_id_foreign` (`complimentary_meal_id`),
  KEY `complimentary_meal_items_product_id_foreign` (`product_id`),
  CONSTRAINT `complimentary_meal_items_complimentary_meal_id_foreign` FOREIGN KEY (`complimentary_meal_id`) REFERENCES `complimentary_meals` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complimentary_meal_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complimentary_meal_items`
--

LOCK TABLES `complimentary_meal_items` WRITE;
/*!40000 ALTER TABLE `complimentary_meal_items` DISABLE KEYS */;
INSERT INTO `complimentary_meal_items` VALUES (1,1,198,'Burger - Caramel',NULL,NULL,NULL,47.00,1,47.00,'2026-11-29 16:07:11','2026-11-29 16:07:11'),(2,2,201,'Burger - Jalapeños',NULL,NULL,NULL,45.00,2,90.00,'2026-11-29 17:24:31','2026-11-29 17:24:31'),(3,3,201,'Burger - Jalapeños',NULL,NULL,NULL,45.00,1,45.00,'2026-11-29 17:32:46','2026-11-29 17:32:46'),(4,4,202,'Burger - Suprême',NULL,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"7\":15,\"8\":15,\"12\":120,\"24\":17,\"26\":20,\"27\":20,\"28\":15,\"31\":10}}',NULL,46.00,1,46.00,'2026-11-29 19:31:36','2026-11-29 19:31:36'),(5,5,198,'Burger - Caramel',NULL,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"3\":15,\"8\":15,\"11\":90,\"24\":17,\"26\":20,\"27\":20,\"28\":15,\"29\":20,\"31\":10}}',NULL,47.00,1,47.00,'2026-11-29 20:04:05','2026-11-29 20:04:05'),(6,6,198,'Burger - Caramel',NULL,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"3\":15,\"8\":15,\"11\":90,\"24\":17,\"26\":20,\"27\":20,\"28\":15,\"29\":20,\"31\":10}}',NULL,47.00,1,47.00,'2026-11-29 20:44:18','2026-11-29 20:44:18'),(7,7,198,'Burger - Caramel',NULL,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"3\":15,\"8\":15,\"11\":90,\"24\":17,\"26\":20,\"27\":20,\"28\":15,\"29\":20,\"31\":10}}',NULL,47.00,1,47.00,'2026-11-29 20:46:11','2026-11-29 20:46:11'),(8,8,198,'Burger - Caramel','SANS OIGNONS CARAMÉLISÉS\nSAUCES CHOISIES: ALGÉRIENNE, MAYONNAISE, BARBECUE\nSUPPLÉMENT CHEDDAR','{\"removed_ingredient_ids\":[29],\"remove_all_sauces\":false,\"selected_sauce_ids\":[1,4,7],\"extra_cheddar\":false,\"supplement_product_ids\":[247],\"effective_ingredients\":{\"11\":90,\"24\":34,\"26\":20,\"27\":20,\"28\":15,\"31\":10,\"1\":15,\"4\":15,\"7\":15}}','SANS OIGNONS CARAMÉLISÉS\nSAUCES CHOISIES: ALGÉRIENNE, MAYONNAISE, BARBECUE\nSUPPLÉMENT CHEDDAR',50.00,1,50.00,'2026-11-29 21:17:54','2026-11-29 21:17:54');
/*!40000 ALTER TABLE `complimentary_meal_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complimentary_meals`
--

DROP TABLE IF EXISTS `complimentary_meals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complimentary_meals` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `meal_type` varchar(20) NOT NULL,
  `beneficiary_name` varchar(150) NOT NULL,
  `meal_date` date NOT NULL,
  `meal_time` varchar(8) NOT NULL,
  `notes` varchar(500) DEFAULT NULL,
  `indicative_total` decimal(10,2) NOT NULL,
  `collected_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `approved_by_user_id` bigint(20) unsigned NOT NULL,
  `approved_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `cashier_user_id` bigint(20) unsigned DEFAULT NULL,
  `cash_session_id` bigint(20) unsigned DEFAULT NULL,
  `shift_key` varchar(64) DEFAULT NULL,
  `sequence_number` int(10) unsigned DEFAULT NULL,
  `ticket_number` varchar(24) DEFAULT NULL,
  `client_request_id` varchar(64) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'approved',
  `prep_status` varchar(24) NOT NULL DEFAULT 'pending_prep',
  `cancelled_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  `receipt_print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `last_receipt_printed_at` timestamp NULL DEFAULT NULL,
  `kitchen_print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `kitchen_print_status` varchar(24) NOT NULL DEFAULT 'pending',
  `last_kitchen_printed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `complimentary_meals_client_request_id_unique` (`client_request_id`),
  UNIQUE KEY `cm_shift_type_seq_unique` (`shift_key`,`meal_type`,`sequence_number`),
  KEY `complimentary_meals_approved_by_user_id_foreign` (`approved_by_user_id`),
  KEY `complimentary_meals_cashier_user_id_foreign` (`cashier_user_id`),
  KEY `complimentary_meals_cancelled_by_user_id_foreign` (`cancelled_by_user_id`),
  KEY `complimentary_meals_meal_date_meal_type_index` (`meal_date`,`meal_type`),
  KEY `complimentary_meals_status_index` (`status`),
  KEY `complimentary_meals_cash_session_id_index` (`cash_session_id`),
  KEY `complimentary_meals_ticket_number_index` (`ticket_number`),
  CONSTRAINT `complimentary_meals_approved_by_user_id_foreign` FOREIGN KEY (`approved_by_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `complimentary_meals_cancelled_by_user_id_foreign` FOREIGN KEY (`cancelled_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complimentary_meals_cashier_user_id_foreign` FOREIGN KEY (`cashier_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complimentary_meals`
--

LOCK TABLES `complimentary_meals` WRITE;
/*!40000 ALTER TABLE `complimentary_meals` DISABLE KEYS */;
INSERT INTO `complimentary_meals` VALUES (1,'personnel','zakaria','2026-11-29','15:07',NULL,47.00,0.00,1,'2026-11-29 16:07:11',1,NULL,NULL,NULL,NULL,'cm_1795964829528_xv81tdpc','approved','pending_prep',NULL,NULL,NULL,0,NULL,0,'pending',NULL,'2026-11-29 16:07:11','2026-11-29 16:07:11'),(2,'family','zakaria+','2026-11-29','16:24',NULL,90.00,0.00,1,'2026-11-29 16:24:33',1,NULL,'user_1_2026-11-29_e2',1,'FAM-001','cm_1795969469691_4kdtatef','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'pending','2026-11-29 17:24:33','2026-11-29 17:24:31','2026-11-29 17:24:33'),(3,'personnel','zakaria','2026-11-29','17:30',NULL,45.00,0.00,2,'2026-11-29 16:32:47',2,NULL,'user_2_2026-11-29_e2',1,'PER-001','cm_1795969965022_vbruap2c','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'pending','2026-11-29 17:32:47','2026-11-29 17:32:46','2026-11-29 17:32:47'),(4,'personnel','sdsff','2026-11-29','18:31',NULL,46.00,0.00,2,'2026-11-29 18:31:37',2,NULL,'user_2_2026-11-29_e26',1,'PER-001','cm_1795977095208_odgvx5ag','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'failed','2026-11-29 19:31:36','2026-11-29 19:31:36','2026-11-29 19:31:37'),(5,'personnel','nh','2026-11-29','19:04',NULL,47.00,0.00,2,'2026-11-29 19:04:06',2,NULL,'user_2_2026-11-29_e51',1,'PER-001','cm_1795979044414_d5ptxpg6','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'failed','2026-11-29 20:04:05','2026-11-29 20:04:05','2026-11-29 20:04:06'),(6,'personnel','ss','2026-11-29','19:44',NULL,47.00,0.00,2,'2026-11-29 19:44:19',2,NULL,'user_2_2026-11-29_e56',1,'PER-001','cm_1795981457185_rgqanp19','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'dispatched','2026-11-29 20:44:18','2026-11-29 20:44:18','2026-11-29 20:44:19'),(7,'personnel','9625','2026-11-29','19:46',NULL,47.00,0.00,2,'2026-11-29 19:46:12',2,NULL,'user_2_2026-11-29_e56',2,'PER-002','cm_1795981569975_iy0ssywr','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'dispatched','2026-11-29 20:46:11','2026-11-29 20:46:11','2026-11-29 20:46:12'),(8,'personnel','trtrhy','2026-11-29','20:17',NULL,50.00,0.00,2,'2026-11-29 20:17:56',2,NULL,'user_2_2026-11-29_e72',1,'PER-001','cm_1795983472624_v4af7v3e','approved','pending_prep',NULL,NULL,NULL,0,NULL,1,'dispatched','2026-11-29 21:17:54','2026-11-29 21:17:54','2026-11-29 21:17:56');
/*!40000 ALTER TABLE `complimentary_meals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ingredients`
--

DROP TABLE IF EXISTS `ingredients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ingredients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `unit` varchar(16) NOT NULL DEFAULT 'g',
  `category` varchar(32) NOT NULL DEFAULT 'other',
  `is_sauce` tinyint(1) NOT NULL DEFAULT 0,
  `is_configured` tinyint(1) NOT NULL DEFAULT 0,
  `initial_quantity` decimal(12,3) DEFAULT NULL,
  `current_quantity` decimal(12,3) DEFAULT NULL,
  `alert_threshold` decimal(12,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ingredients_name_unique` (`name`),
  UNIQUE KEY `ingredients_slug_unique` (`slug`),
  KEY `ingredients_is_sauce_is_configured_index` (`is_sauce`,`is_configured`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ingredients`
--

LOCK TABLES `ingredients` WRITE;
/*!40000 ALTER TABLE `ingredients` DISABLE KEYS */;
INSERT INTO `ingredients` VALUES (1,'Sauce Algérienne','sauce-algerienne','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(2,'Sauce Biggy','sauce-biggy','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(3,'Sauce Andalouse','sauce-andalouse','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(4,'Sauce Mayonnaise','sauce-mayonnaise','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(5,'Sauce Ketchup','sauce-ketchup','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(6,'Sauce Moutarde','sauce-moutarde','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(7,'Sauce Barbecue','sauce-barbecue','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(8,'Sauce Fromagère','sauce-fromagere','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(9,'Sauce Buffalo','sauce-buffalo','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(10,'Sauce Magic Onion','sauce-magic-onion','KG','Sauces',1,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(11,'Steak Burger','steak-burger','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(12,'Poulet Croustillant','poulet-croustillant','KG','Poulet et produits panés',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(13,'Poulet','poulet','KG','Poulet et produits panés',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(14,'Escalope','escalope','KG','Poulet et produits panés',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(15,'Viande Hachée','viande-hachee','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(16,'Shawarma','shawarma','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(17,'Saumon','saumon','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(18,'Thon','thon','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(19,'Calamar','calamar','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(20,'Crevettes','crevettes','KG','Viandes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(21,'Strips','strips','KG','Poulet et produits panés',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(22,'Nuggets','nuggets','KG','Poulet et produits panés',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(23,'Frites','frites','KG','Frites et pommes de terre',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(24,'Cheddar','cheddar','KG','Fromages',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(25,'Emmental','emmental','KG','Fromages',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(26,'Laitue','laitue','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(27,'Tomate','tomate','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(28,'Oignon','oignon','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(29,'Oignons caramélisés','oignons-caramelises','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(30,'Oignons crispy','oignons-crispy','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(31,'Cornichons','cornichons','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(32,'Champignons','champignons','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(33,'Jalapeños','jalapenos','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(34,'Ananas','ananas','KG','Fruits',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(35,'Riz','riz','KG','Autres ingrédients',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(36,'Pâtes','pates','KG','Autres ingrédients',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(37,'Olives','olives','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(38,'Courgette','courgette','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(39,'Carotte','carotte','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(40,'Betterave','betterave','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(41,'Concombre','concombre','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(42,'Chou blanc','chou-blanc','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(43,'Chou rouge','chou-rouge','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(44,'Pomme de terre','pomme-de-terre','KG','Frites et pommes de terre',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(45,'Maïs','mais','KG','Légumes',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(46,'Raisins secs','raisins-secs','KG','Autres ingrédients',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(47,'Sauce salade','sauce-salade','KG','Sauces',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(48,'Eau','eau','PCS','Boissons',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(49,'Boisson','boisson','PCS','Boissons',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(50,'Oulmès','oulmes','PCS','Boissons',0,0,NULL,NULL,0.000,'2026-11-29 17:37:20','2026-11-29 17:37:20');
/*!40000 ALTER TABLE `ingredients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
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

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2025_04_28_021747_create_categories_table',1),(5,'2025_04_28_021806_create_products_table',1),(6,'2025_04_28_021826_create_orders_table',1),(7,'2025_04_28_021828_create_order_items_table',1),(8,'2026_04_12_014000_create_order_stocks_table',2),(9,'2026_04_12_014010_create_order_stock_items_table',2),(10,'2026_11_27_033500_add_affichage_name_to_products_table',3),(11,'2026_11_27_034900_add_image_to_categories_table',4),(12,'2026_11_29_000001_add_pos_fields_to_users_table',5),(13,'2026_11_29_000002_create_audit_logs_table',5),(14,'2026_11_29_000003_add_phase1_tracking_to_orders_table',5),(15,'2026_11_29_000004_add_locale_to_users_table',6),(16,'2026_11_29_000005_create_personal_invoices_table',7),(17,'2026_11_29_000006_create_complimentary_meals_table',7),(18,'2026_11_29_000007_add_ticket_numbering_to_complimentary_meals_table',8),(19,'2026_11_29_000008_create_cash_sessions_table',9),(20,'2026_11_29_000009_create_ingredients_and_recipes_tables',9),(21,'2026_11_29_000010_create_stock_movements_and_print_logs_tables',9),(22,'2026_11_29_000011_add_kitchen_print_status_to_complimentary_meals_table',10),(23,'2026_11_29_000012_add_local_display_time_to_orders_table',11),(24,'2026_11_29_000013_convert_ingredient_units_to_kg_l_pcs_and_french_categories',11);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `extra_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `price` decimal(10,2) NOT NULL,
  `customizations_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customizations_json`)),
  `customization_summary` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (3,2,237,1,NULL,0.00,25.00,NULL,NULL,'2026-11-28 01:49:10','2026-11-28 01:49:10'),(4,2,236,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 01:49:10','2026-11-28 01:49:10'),(5,3,237,1,NULL,0.00,25.00,NULL,NULL,'2026-11-28 01:50:15','2026-11-28 01:50:15'),(6,3,236,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 01:50:15','2026-11-28 01:50:15'),(7,3,235,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 01:50:15','2026-11-28 01:50:15'),(8,4,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 01:55:29','2026-11-28 01:55:29'),(9,4,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 01:55:29','2026-11-28 01:55:29'),(10,5,245,4,NULL,0.00,140.00,NULL,NULL,'2026-11-28 04:37:21','2026-11-28 04:37:21'),(11,5,246,4,NULL,0.00,132.00,NULL,NULL,'2026-11-28 04:37:21','2026-11-28 04:37:21'),(12,6,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 04:46:32','2026-11-28 04:46:32'),(13,6,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 04:46:32','2026-11-28 04:46:32'),(14,7,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 04:51:11','2026-11-28 04:51:11'),(15,7,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 04:51:11','2026-11-28 04:51:11'),(16,8,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 04:54:35','2026-11-28 04:54:35'),(17,8,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 04:54:35','2026-11-28 04:54:35'),(18,9,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 04:54:51','2026-11-28 04:54:51'),(19,9,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 04:54:51','2026-11-28 04:54:51'),(20,10,228,2,NULL,0.00,80.00,NULL,NULL,'2026-11-28 04:55:21','2026-11-28 04:55:21'),(21,10,230,1,NULL,0.00,45.00,NULL,NULL,'2026-11-28 04:55:21','2026-11-28 04:55:21'),(22,11,228,1,NULL,0.00,40.00,NULL,NULL,'2026-11-28 04:55:47','2026-11-28 04:55:47'),(23,11,230,1,NULL,0.00,45.00,NULL,NULL,'2026-11-28 04:55:47','2026-11-28 04:55:47'),(24,12,230,1,NULL,0.00,45.00,NULL,NULL,'2026-11-28 04:56:08','2026-11-28 04:56:08'),(25,12,228,1,NULL,0.00,40.00,NULL,NULL,'2026-11-28 04:56:08','2026-11-28 04:56:08'),(26,13,230,4,NULL,0.00,180.00,NULL,NULL,'2026-11-28 04:56:56','2026-11-28 04:56:56'),(27,14,230,3,NULL,0.00,135.00,NULL,NULL,'2026-11-28 04:57:18','2026-11-28 04:57:18'),(28,15,230,4,NULL,0.00,180.00,NULL,NULL,'2026-11-28 04:57:28','2026-11-28 04:57:28'),(29,16,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 05:05:43','2026-11-28 05:05:43'),(30,16,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 05:05:43','2026-11-28 05:05:43'),(31,17,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 05:27:14','2026-11-28 05:27:14'),(32,17,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 05:27:14','2026-11-28 05:27:14'),(33,18,229,1,NULL,0.00,30.00,NULL,NULL,'2026-11-28 05:59:42','2026-11-28 05:59:42'),(34,18,227,2,NULL,0.00,70.00,NULL,NULL,'2026-11-28 05:59:42','2026-11-28 05:59:42'),(35,19,230,1,NULL,0.00,45.00,NULL,NULL,'2026-11-28 06:00:29','2026-11-28 06:00:29'),(36,19,228,1,NULL,0.00,40.00,NULL,NULL,'2026-11-28 06:00:29','2026-11-28 06:00:29'),(37,20,230,2,NULL,0.00,90.00,NULL,NULL,'2026-11-28 06:01:14','2026-11-28 06:01:14'),(38,20,228,2,NULL,0.00,80.00,NULL,NULL,'2026-11-28 06:01:14','2026-11-28 06:01:14'),(39,21,245,2,NULL,0.00,70.00,NULL,NULL,'2026-11-28 06:39:15','2026-11-28 06:39:15'),(40,21,246,2,NULL,0.00,66.00,NULL,NULL,'2026-11-28 06:39:15','2026-11-28 06:39:15'),(43,22,245,3,NULL,0.00,105.00,NULL,NULL,'2026-11-28 08:19:02','2026-11-28 08:19:02'),(44,22,246,2,NULL,0.00,66.00,NULL,NULL,'2026-11-28 08:19:02','2026-11-28 08:19:02'),(45,23,246,1,NULL,0.00,33.00,NULL,NULL,'2026-11-28 21:04:10','2026-11-28 21:04:10'),(46,23,245,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 21:04:10','2026-11-28 21:04:10'),(47,23,228,1,NULL,0.00,40.00,NULL,NULL,'2026-11-28 21:04:10','2026-11-28 21:04:10'),(48,23,230,1,NULL,0.00,45.00,NULL,NULL,'2026-11-28 21:04:10','2026-11-28 21:04:10'),(49,24,202,1,NULL,0.00,46.00,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23'),(50,24,200,1,NULL,0.00,44.00,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23'),(51,24,199,1,NULL,0.00,35.00,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23'),(52,24,196,1,NULL,0.00,55.00,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23'),(53,24,203,1,NULL,0.00,43.00,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23'),(54,25,246,1,33.00,0.00,33.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"effective_ingredients\":{\"2\":15,\"15\":90,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 18:01:43','2026-11-29 18:01:43'),(55,25,245,1,35.00,0.00,35.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"effective_ingredients\":{\"2\":15,\"16\":100,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 18:01:43','2026-11-29 18:01:43'),(59,28,228,1,40.00,0.00,40.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[1,2,3],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"13\":100,\"23\":130,\"1\":35,\"2\":35,\"3\":35}}','SAUCES CHOISIES: ALGÉRIENNE, BIGGY, ANDALOUSE','2026-11-29 20:02:10','2026-11-29 20:02:10'),(60,28,230,1,45.00,0.00,45.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[2,3],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"16\":100,\"23\":130,\"2\":35,\"3\":35}}','SAUCES CHOISIES: BIGGY, ANDALOUSE','2026-11-29 20:02:10','2026-11-29 20:02:10'),(61,28,245,1,35.00,0.00,35.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[2,3,6],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"16\":100,\"26\":20,\"27\":20,\"28\":15,\"2\":15,\"3\":15,\"6\":15}}','SAUCES CHOISIES: BIGGY, ANDALOUSE, MOUTARDE','2026-11-29 20:02:10','2026-11-29 20:02:10'),(63,26,228,1,40.00,0.00,40.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"8\":35,\"13\":100,\"23\":130}}',NULL,'2026-11-29 20:38:42','2026-11-29 20:38:42'),(64,26,230,1,45.00,0.00,45.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"8\":35,\"16\":100,\"23\":130}}',NULL,'2026-11-29 20:38:42','2026-11-29 20:38:42'),(65,29,245,1,35.00,0.00,35.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"16\":100,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:02:56','2026-11-29 21:02:56'),(66,30,228,1,43.00,3.00,43.00,'{\"removed_ingredient_ids\":[23],\"remove_all_sauces\":false,\"selected_sauce_ids\":[1,2],\"extra_cheddar\":false,\"supplement_product_ids\":[250],\"effective_ingredients\":{\"13\":100,\"1\":35,\"2\":35,\"31\":15}}','SANS FRITES\nSAUCES CHOISIES: ALGÉRIENNE, BIGGY\nSUPPLÉMENT CORNICHONS','2026-11-29 21:19:11','2026-11-29 21:19:11'),(67,31,245,2,35.00,0.00,70.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":30,\"16\":200,\"26\":40,\"27\":40,\"28\":30}}',NULL,'2026-11-29 21:35:23','2026-11-29 21:35:23'),(68,31,246,1,33.00,0.00,33.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"15\":90,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:35:23','2026-11-29 21:35:23'),(69,32,245,1,35.00,0.00,35.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"16\":100,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:37:38','2026-11-29 21:37:38'),(70,32,246,1,33.00,0.00,33.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"15\":90,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:37:38','2026-11-29 21:37:38'),(71,33,245,1,35.00,0.00,35.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"16\":100,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:39:35','2026-11-29 21:39:35'),(72,33,246,1,33.00,0.00,33.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"15\":90,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:39:35','2026-11-29 21:39:35'),(73,34,245,2,35.00,0.00,70.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":30,\"16\":200,\"26\":40,\"27\":40,\"28\":30}}',NULL,'2026-11-29 21:41:13','2026-11-29 21:41:13'),(74,34,246,1,33.00,0.00,33.00,'{\"removed_ingredient_ids\":[],\"remove_all_sauces\":false,\"selected_sauce_ids\":[],\"extra_cheddar\":false,\"supplement_product_ids\":[],\"effective_ingredients\":{\"2\":15,\"15\":90,\"26\":20,\"27\":20,\"28\":15}}',NULL,'2026-11-29 21:41:13','2026-11-29 21:41:13');
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_stock_items`
--

DROP TABLE IF EXISTS `order_stock_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_stock_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `order_stock_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_stock_items_order_stock_id_foreign` (`order_stock_id`),
  KEY `order_stock_items_product_id_foreign` (`product_id`),
  CONSTRAINT `order_stock_items_order_stock_id_foreign` FOREIGN KEY (`order_stock_id`) REFERENCES `order_stocks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_stock_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=273 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_stock_items`
--

LOCK TABLES `order_stock_items` WRITE;
/*!40000 ALTER TABLE `order_stock_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_stock_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_stocks`
--

DROP TABLE IF EXISTS `order_stocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_stocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `total` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `mnt_recu` decimal(10,2) DEFAULT NULL,
  `mnt_rendu` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','complete','cancel') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=82 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_stocks`
--

LOCK TABLES `order_stocks` WRITE;
/*!40000 ALTER TABLE `order_stocks` DISABLE KEYS */;
INSERT INTO `order_stocks` VALUES (8,341.00,0.00,341.00,0.00,'complete','2026-04-13 00:33:10','2026-04-13 00:33:10'),(9,3997.00,0.00,3997.00,0.00,'complete','2026-04-13 18:52:56','2026-04-13 18:52:56'),(10,45.00,0.00,45.00,0.00,'complete','2026-04-13 18:55:22','2026-04-13 18:55:22'),(11,30.00,0.00,30.00,0.00,'complete','2026-04-13 18:56:01','2026-04-13 18:56:01'),(12,107.00,0.00,107.00,0.00,'complete','2026-04-14 00:13:51','2026-04-14 00:13:51'),(13,28.00,0.00,28.00,0.00,'complete','2026-04-14 00:47:46','2026-04-14 00:47:46'),(14,200.00,0.00,200.00,0.00,'complete','2026-04-15 23:28:20','2026-04-15 23:28:20'),(15,647.00,0.00,647.00,0.00,'complete','2026-04-16 23:58:33','2026-04-16 23:58:33'),(16,24.00,0.00,24.00,0.00,'complete','2026-04-17 09:59:17','2026-04-17 09:59:17'),(17,268.50,0.00,268.50,0.00,'complete','2026-04-18 00:48:58','2026-04-18 00:48:58'),(18,50.00,0.00,50.00,0.00,'complete','2026-04-18 18:34:11','2026-04-18 18:34:11'),(19,287.00,0.00,287.00,0.00,'complete','2026-04-19 01:34:08','2026-04-19 01:34:08'),(20,278.00,0.00,278.00,0.00,'complete','2026-04-21 00:04:53','2026-04-21 00:04:53'),(21,200.00,0.00,200.00,0.00,'complete','2026-04-21 00:23:05','2026-04-21 00:23:05'),(22,700.00,0.00,700.00,0.00,'complete','2026-04-21 18:53:32','2026-04-21 18:53:32'),(23,8.00,0.00,8.00,0.00,'complete','2026-04-21 18:53:56','2026-04-21 18:53:56'),(24,601.00,0.00,601.00,0.00,'complete','2026-04-22 01:09:48','2026-04-22 01:09:48'),(25,130.00,0.00,130.00,0.00,'complete','2026-04-23 00:56:12','2026-04-23 00:56:12'),(26,90.00,0.00,90.00,0.00,'complete','2026-04-24 22:58:17','2026-04-24 22:58:17'),(27,90.00,0.00,90.00,0.00,'complete','2026-04-24 22:58:39','2026-04-24 22:58:39'),(28,20.00,0.00,20.00,0.00,'complete','2026-04-27 23:06:09','2026-04-27 23:06:09'),(29,206.00,0.00,206.00,0.00,'complete','2026-04-29 00:19:08','2026-04-29 00:19:08'),(30,74.00,0.00,74.00,0.00,'complete','2026-04-29 18:14:33','2026-04-29 18:14:33'),(31,294.00,0.00,294.00,0.00,'complete','2026-04-30 00:14:17','2026-04-30 00:14:17'),(32,106.00,0.00,106.00,0.00,'complete','2026-04-30 16:59:43','2026-04-30 16:59:43'),(33,7.50,0.00,7.50,0.00,'complete','2026-05-01 17:07:27','2026-05-01 17:07:27'),(34,391.00,0.00,391.00,0.00,'complete','2026-05-02 00:32:20','2026-05-02 00:32:20'),(35,90.00,0.00,90.00,0.00,'complete','2026-05-02 00:45:52','2026-05-02 00:45:52'),(36,20.00,0.00,20.00,0.00,'complete','2026-05-03 00:35:37','2026-05-03 00:35:37'),(37,329.00,0.00,329.00,0.00,'complete','2026-05-04 14:05:22','2026-05-04 14:05:22'),(38,470.00,0.00,470.00,0.00,'complete','2026-05-05 00:29:54','2026-05-05 00:29:54'),(39,8.00,0.00,8.00,0.00,'complete','2026-05-05 23:40:00','2026-05-05 23:40:00'),(40,50.00,0.00,50.00,0.00,'complete','2026-05-05 23:40:41','2026-05-05 23:40:41'),(41,94.00,0.00,94.00,0.00,'complete','2026-05-06 00:40:56','2026-05-06 00:40:56'),(42,149.00,0.00,149.00,0.00,'complete','2026-05-06 23:56:10','2026-05-06 23:56:10'),(43,51.00,0.00,51.00,0.00,'complete','2026-05-07 09:29:32','2026-05-07 09:29:32'),(44,150.00,0.00,150.00,0.00,'complete','2026-05-08 00:19:10','2026-05-08 00:19:10'),(45,538.00,0.00,538.00,0.00,'complete','2026-05-08 23:26:59','2026-05-08 23:26:59'),(46,224.00,0.00,224.00,0.00,'complete','2026-05-10 17:24:23','2026-05-10 17:24:23'),(47,316.00,0.00,316.00,0.00,'complete','2026-05-10 23:57:59','2026-05-10 23:57:59'),(48,403.50,0.00,403.50,0.00,'complete','2026-05-12 23:45:44','2026-05-12 23:45:44'),(49,56.00,0.00,56.00,0.00,'complete','2026-05-13 23:32:18','2026-05-13 23:32:18'),(50,25.00,0.00,25.00,0.00,'complete','2026-05-14 15:35:38','2026-05-14 15:35:38'),(51,508.00,0.00,508.00,0.00,'complete','2026-05-14 23:22:33','2026-05-14 23:22:33'),(52,137.00,0.00,137.00,0.00,'complete','2026-05-16 00:12:37','2026-05-16 00:12:37'),(53,47.00,0.00,47.00,0.00,'complete','2026-05-16 19:44:11','2026-05-16 19:44:11'),(54,288.00,0.00,288.00,0.00,'complete','2026-05-16 19:45:45','2026-05-16 19:45:45'),(55,84.00,0.00,84.00,0.00,'complete','2026-05-16 19:50:25','2026-05-16 19:50:25'),(56,264.00,0.00,264.00,0.00,'complete','2026-05-18 00:08:17','2026-05-18 00:08:17'),(57,302.00,0.00,302.00,0.00,'complete','2026-05-18 23:27:22','2026-05-18 23:27:22'),(58,146.50,0.00,146.50,0.00,'complete','2026-05-20 00:14:41','2026-05-20 00:14:41'),(59,150.00,0.00,150.00,0.00,'complete','2026-05-20 00:15:54','2026-05-20 00:15:54'),(60,332.00,0.00,332.00,0.00,'complete','2026-05-20 23:35:07','2026-05-20 23:35:07'),(61,1071.50,0.00,1071.50,0.00,'complete','2026-05-23 21:51:27','2026-05-23 21:51:27'),(62,540.00,0.00,540.00,0.00,'complete','2026-05-23 22:13:47','2026-05-23 22:13:47'),(63,463.00,0.00,463.00,0.00,'complete','2026-05-25 00:32:49','2026-05-25 00:32:49'),(64,2291.00,0.00,2291.00,0.00,'complete','2026-05-26 20:52:24','2026-05-26 20:52:24'),(65,476.00,0.00,476.00,0.00,'complete','2026-05-28 20:17:43','2026-05-28 20:17:43'),(66,274.00,0.00,274.00,0.00,'complete','2026-05-29 02:48:05','2026-05-29 02:48:05'),(67,666.00,0.00,666.00,0.00,'complete','2026-05-30 03:35:53','2026-05-30 03:35:53'),(68,550.00,0.00,550.00,0.00,'complete','2026-05-30 13:41:53','2026-05-30 13:41:53'),(69,556.00,0.00,556.00,0.00,'complete','2026-05-31 23:34:07','2026-05-31 23:34:07'),(70,159.00,0.00,159.00,0.00,'complete','2026-06-21 23:53:46','2026-06-21 23:53:46'),(71,643.00,0.00,643.00,0.00,'complete','2026-06-22 00:22:37','2026-06-22 00:22:37'),(72,175.00,0.00,175.00,0.00,'complete','2026-06-24 00:38:24','2026-06-24 00:38:24'),(73,174.00,0.00,174.00,0.00,'complete','2026-07-03 01:24:23','2026-07-03 01:24:23'),(74,625.00,0.00,625.00,0.00,'complete','2026-07-09 00:28:56','2026-07-09 00:28:56'),(75,294.00,0.00,294.00,0.00,'complete','2026-07-12 23:24:31','2026-07-12 23:24:31'),(76,354.00,0.00,354.00,0.00,'complete','2026-07-26 00:30:30','2026-07-26 00:30:30'),(77,84.00,0.00,84.00,0.00,'complete','2026-07-26 01:31:42','2026-07-26 01:31:42'),(78,202.00,0.00,202.00,0.00,'complete','2026-07-27 01:38:09','2026-07-27 01:38:09'),(79,141.00,0.00,141.00,0.00,'complete','2026-07-28 23:13:29','2026-07-28 23:13:29'),(80,72.00,0.00,72.00,0.00,'complete','2026-07-29 00:40:43','2026-07-29 00:40:43'),(81,90.00,0.00,90.00,0.00,'complete','2026-07-29 01:26:09','2026-07-29 01:26:09');
/*!40000 ALTER TABLE `order_stocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `cash_session_id` bigint(20) unsigned DEFAULT NULL,
  `total` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `mnt_recu` decimal(10,2) NOT NULL,
  `mnt_rendu` decimal(10,2) NOT NULL,
  `status` enum('pending','complete','cancel') NOT NULL DEFAULT 'pending',
  `prep_status` varchar(24) NOT NULL DEFAULT 'pending_prep',
  `customer_print_status` varchar(24) NOT NULL DEFAULT 'pending',
  `kitchen_print_status` varchar(24) NOT NULL DEFAULT 'pending',
  `customer_print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `kitchen_print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `client_request_id` varchar(64) DEFAULT NULL,
  `local_display_time` varchar(19) DEFAULT NULL,
  `daily_number` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancelled_by_user_id` bigint(20) unsigned DEFAULT NULL,
  `cancellation_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_client_request_id_unique` (`client_request_id`),
  KEY `orders_user_id_foreign` (`user_id`),
  KEY `orders_cancelled_by_user_id_foreign` (`cancelled_by_user_id`),
  KEY `orders_cash_session_id_foreign` (`cash_session_id`),
  CONSTRAINT `orders_cancelled_by_user_id_foreign` FOREIGN KEY (`cancelled_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_cash_session_id_foreign` FOREIGN KEY (`cash_session_id`) REFERENCES `cash_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (2,NULL,NULL,60.00,0.00,100.00,40.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 01:49:10','2026-11-28 01:49:10',NULL,NULL,NULL),(3,NULL,NULL,95.00,0.00,200.00,105.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 01:50:15','2026-11-28 01:50:15',NULL,NULL,NULL),(4,NULL,NULL,68.00,0.00,200.00,132.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 01:55:29','2026-11-28 01:55:29',NULL,NULL,NULL),(5,NULL,NULL,272.00,0.00,278.00,6.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:37:21','2026-11-28 04:37:21',NULL,NULL,NULL),(6,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:46:32','2026-11-28 04:46:32',NULL,NULL,NULL),(7,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:51:11','2026-11-28 04:51:11',NULL,NULL,NULL),(8,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:54:35','2026-11-28 04:54:35',NULL,NULL,NULL),(9,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:54:51','2026-11-28 04:54:52',NULL,NULL,NULL),(10,NULL,NULL,125.00,0.00,200.00,75.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:55:20','2026-11-28 04:55:21',NULL,NULL,NULL),(11,NULL,NULL,85.00,0.00,100.00,15.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:55:47','2026-11-28 04:55:47',NULL,NULL,NULL),(12,NULL,NULL,85.00,0.00,200.00,115.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:56:08','2026-11-28 04:56:08',NULL,NULL,NULL),(13,NULL,NULL,180.00,0.00,200.00,20.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:56:56','2026-11-28 04:56:56',NULL,NULL,NULL),(14,NULL,NULL,135.00,0.00,200.00,65.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:57:18','2026-11-28 04:57:18',NULL,NULL,NULL),(15,NULL,NULL,180.00,0.00,500.00,320.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 04:57:28','2026-11-28 04:57:28',NULL,NULL,NULL),(16,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 05:05:43','2026-11-28 05:05:43',NULL,NULL,NULL),(17,NULL,NULL,68.00,0.00,100.00,32.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 05:27:14','2026-11-28 05:27:14',NULL,NULL,NULL),(18,NULL,NULL,100.00,0.00,100.00,0.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 05:59:42','2026-11-28 05:59:42',NULL,NULL,NULL),(19,NULL,NULL,85.00,0.00,100.00,15.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 06:00:29','2026-11-28 06:00:29',NULL,NULL,NULL),(20,NULL,NULL,170.00,0.00,200.00,30.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 06:01:14','2026-11-28 06:01:14',NULL,NULL,NULL),(21,NULL,NULL,136.00,0.00,140.00,4.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 06:39:15','2026-11-28 06:39:15',NULL,NULL,NULL),(22,NULL,NULL,171.00,0.00,171.00,0.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 08:18:21','2026-11-28 08:19:02',NULL,NULL,NULL),(23,NULL,NULL,153.00,0.00,170.00,17.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 21:04:10','2026-11-28 21:04:10',NULL,NULL,NULL),(24,NULL,NULL,223.00,0.00,500.00,277.00,'complete','pending_prep','pending','pending',0,0,NULL,NULL,NULL,'2026-11-28 21:51:23','2026-11-28 21:51:23',NULL,NULL,NULL),(25,2,NULL,68.00,0.00,68.00,0.00,'complete','pending_prep','dispatched','failed',1,1,'0a2f7e6d-0af8-422a-a5b7-ef8cf1de3bd3',NULL,NULL,'2026-11-29 18:01:43','2026-11-29 18:01:44',NULL,NULL,NULL),(26,2,NULL,85.00,0.00,85.00,0.00,'complete','pending_prep','dispatched','dispatched',2,2,'0c9ac1ec-7a7e-46a7-a7d5-c6d13bd752d3',NULL,NULL,'2026-11-29 19:29:57','2026-11-29 20:38:44',NULL,NULL,NULL),(28,2,NULL,120.00,0.00,120.00,0.00,'complete','pending_prep','failed','failed',1,1,'dfa49b22-c829-407d-a8a3-db2349cc759c','2026-11-29 19:02:08',3,'2026-11-29 20:02:10','2026-11-29 20:02:10',NULL,NULL,NULL),(29,2,NULL,35.00,0.00,35.00,0.00,'complete','pending_prep','dispatched','dispatched',2,2,'b3d50b77-141c-4b71-a66f-869b6d57e972','2026-11-29 19:37:01',3,'2026-11-29 20:37:03','2026-11-29 21:02:59',NULL,NULL,NULL),(30,2,NULL,43.00,0.00,43.00,0.00,'complete','pending_prep','dispatched','dispatched',1,1,'5bbe3f7b-2316-45c3-8afc-0862926482eb','2026-11-29 20:19:10',3,'2026-11-29 21:19:11','2026-11-29 21:19:14',NULL,NULL,NULL),(31,2,NULL,103.00,0.00,103.00,0.00,'complete','pending_prep','dispatched','dispatched',2,2,'fd9d3165-da13-425f-9a10-8f55b5886b79','2026-11-29 20:35:22',4,'2026-11-29 21:35:23','2026-11-29 21:36:19',NULL,NULL,NULL),(32,2,NULL,68.00,0.00,68.00,0.00,'complete','pending_prep','dispatched','dispatched',1,1,'50c64f2f-8a74-4003-aca2-af4e2d3cb60d','2026-11-29 20:37:37',5,'2026-11-29 21:37:38','2026-11-29 21:37:40',NULL,NULL,NULL),(33,1,NULL,68.00,0.00,68.00,0.00,'complete','pending_prep','dispatched','dispatched',1,1,'b2ddcd88-5723-40d0-baba-5e7af8157456','2026-11-29 20:39:33',1,'2026-11-29 21:39:35','2026-11-29 21:39:37',NULL,NULL,NULL),(34,2,NULL,103.00,0.00,103.00,0.00,'complete','pending_prep','dispatched','dispatched',1,1,'f74e2ba4-87a0-4306-87a5-b47ef8395f69','2026-11-29 20:41:12',2,'2026-11-29 21:41:13','2026-11-29 21:41:15',NULL,NULL,NULL);
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_invoice_items`
--

DROP TABLE IF EXISTS `personal_invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_invoice_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `personal_invoice_id` bigint(20) unsigned NOT NULL,
  `product_id` bigint(20) unsigned DEFAULT NULL,
  `product_name` varchar(180) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `line_total` decimal(10,2) NOT NULL,
  `is_manual` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `personal_invoice_items_personal_invoice_id_foreign` (`personal_invoice_id`),
  KEY `personal_invoice_items_product_id_foreign` (`product_id`),
  CONSTRAINT `personal_invoice_items_personal_invoice_id_foreign` FOREIGN KEY (`personal_invoice_id`) REFERENCES `personal_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `personal_invoice_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_invoice_items`
--

LOCK TABLES `personal_invoice_items` WRITE;
/*!40000 ALTER TABLE `personal_invoice_items` DISABLE KEYS */;
INSERT INTO `personal_invoice_items` VALUES (1,1,208,'Golden Box',65.00,1,65.00,0,'2026-11-29 15:49:58','2026-11-29 15:49:58');
/*!40000 ALTER TABLE `personal_invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_invoices`
--

DROP TABLE IF EXISTS `personal_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `client_request_id` varchar(64) DEFAULT NULL,
  `customer_name` varchar(150) NOT NULL,
  `invoice_date` date NOT NULL,
  `invoice_time` varchar(8) NOT NULL DEFAULT '12:00',
  `total` decimal(10,2) NOT NULL,
  `print_count` int(10) unsigned NOT NULL DEFAULT 0,
  `last_printed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_invoices_client_request_id_unique` (`client_request_id`),
  KEY `personal_invoices_user_id_foreign` (`user_id`),
  KEY `personal_invoices_invoice_date_index` (`invoice_date`),
  CONSTRAINT `personal_invoices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_invoices`
--

LOCK TABLES `personal_invoices` WRITE;
/*!40000 ALTER TABLE `personal_invoices` DISABLE KEYS */;
INSERT INTO `personal_invoices` VALUES (1,1,'eec9d0cb-8422-4518-8d37-39d3c2944df1','zakaria','2026-11-29','14:49',65.00,1,'2026-11-29 15:49:58','2026-11-29 15:49:58','2026-11-29 15:49:58');
/*!40000 ALTER TABLE `personal_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `print_logs`
--

DROP TABLE IF EXISTS `print_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `print_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `printable_type` varchar(40) NOT NULL,
  `printable_id` bigint(20) unsigned NOT NULL,
  `ticket_type` varchar(20) NOT NULL,
  `is_duplicate` tinyint(1) NOT NULL DEFAULT 0,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `cash_session_id` bigint(20) unsigned DEFAULT NULL,
  `status` varchar(24) NOT NULL,
  `error_message` varchar(255) DEFAULT NULL,
  `printed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `print_logs_user_id_foreign` (`user_id`),
  KEY `print_logs_printable_type_printable_id_index` (`printable_type`,`printable_id`),
  KEY `print_logs_cash_session_id_index` (`cash_session_id`),
  CONSTRAINT `print_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `print_logs`
--

LOCK TABLES `print_logs` WRITE;
/*!40000 ALTER TABLE `print_logs` DISABLE KEYS */;
INSERT INTO `print_logs` VALUES (1,'Order',25,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 18:01:43','2026-11-29 18:01:43','2026-11-29 18:01:43'),(2,'Order',25,'kitchen',0,2,NULL,'failed',NULL,'2026-11-29 18:01:44','2026-11-29 18:01:44','2026-11-29 18:01:44'),(3,'Order',26,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 19:29:57','2026-11-29 19:29:57','2026-11-29 19:29:57'),(4,'Order',26,'kitchen',0,2,NULL,'failed',NULL,'2026-11-29 19:29:59','2026-11-29 19:29:59','2026-11-29 19:29:59'),(5,'Order',27,'customer',0,1,NULL,'dispatched',NULL,'2026-11-29 19:52:40','2026-11-29 19:52:40','2026-11-29 19:52:40'),(6,'Order',27,'kitchen',0,1,NULL,'failed',NULL,'2026-11-29 19:52:41','2026-11-29 19:52:41','2026-11-29 19:52:41'),(7,'Order',28,'customer',0,2,NULL,'failed',NULL,'2026-11-29 20:02:10','2026-11-29 20:02:10','2026-11-29 20:02:10'),(8,'Order',28,'kitchen',0,2,NULL,'failed',NULL,'2026-11-29 20:02:10','2026-11-29 20:02:10','2026-11-29 20:02:10'),(9,'Order',29,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 20:37:04','2026-11-29 20:37:04','2026-11-29 20:37:04'),(10,'Order',29,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 20:37:06','2026-11-29 20:37:06','2026-11-29 20:37:06'),(11,'Order',26,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 20:38:43','2026-11-29 20:38:43','2026-11-29 20:38:43'),(12,'Order',26,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 20:38:44','2026-11-29 20:38:44','2026-11-29 20:38:44'),(13,'ComplimentaryMeal',6,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 20:44:19','2026-11-29 20:44:19','2026-11-29 20:44:19'),(14,'ComplimentaryMeal',7,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 20:46:12','2026-11-29 20:46:12','2026-11-29 20:46:12'),(15,'Order',29,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 21:02:57','2026-11-29 21:02:57','2026-11-29 21:02:57'),(16,'Order',29,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:02:59','2026-11-29 21:02:59','2026-11-29 21:02:59'),(17,'ComplimentaryMeal',8,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:17:56','2026-11-29 21:17:56','2026-11-29 21:17:56'),(18,'Order',30,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 21:19:12','2026-11-29 21:19:12','2026-11-29 21:19:12'),(19,'Order',30,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:19:14','2026-11-29 21:19:14','2026-11-29 21:19:14'),(20,'Order',31,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 21:35:24','2026-11-29 21:35:24','2026-11-29 21:35:24'),(21,'Order',31,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:35:26','2026-11-29 21:35:26','2026-11-29 21:35:26'),(22,'Order',31,'kitchen',1,1,NULL,'dispatched',NULL,'2026-11-29 21:36:05','2026-11-29 21:36:05','2026-11-29 21:36:05'),(23,'Order',31,'customer',1,1,NULL,'dispatched',NULL,'2026-11-29 21:36:19','2026-11-29 21:36:19','2026-11-29 21:36:19'),(24,'Order',32,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 21:37:39','2026-11-29 21:37:39','2026-11-29 21:37:39'),(25,'Order',32,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:37:40','2026-11-29 21:37:40','2026-11-29 21:37:40'),(26,'Order',33,'customer',0,1,NULL,'dispatched',NULL,'2026-11-29 21:39:36','2026-11-29 21:39:36','2026-11-29 21:39:36'),(27,'Order',33,'kitchen',0,1,NULL,'dispatched',NULL,'2026-11-29 21:39:37','2026-11-29 21:39:37','2026-11-29 21:39:37'),(28,'Order',34,'customer',0,2,NULL,'dispatched',NULL,'2026-11-29 21:41:14','2026-11-29 21:41:14','2026-11-29 21:41:14'),(29,'Order',34,'kitchen',0,2,NULL,'dispatched',NULL,'2026-11-29 21:41:15','2026-11-29 21:41:15','2026-11-29 21:41:15');
/*!40000 ALTER TABLE `print_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_recipes`
--

DROP TABLE IF EXISTS `product_recipes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `product_recipes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint(20) unsigned NOT NULL,
  `ingredient_id` bigint(20) unsigned NOT NULL,
  `quantity` decimal(10,3) NOT NULL,
  `unit` varchar(16) NOT NULL DEFAULT 'g',
  `role` varchar(24) NOT NULL DEFAULT 'garnish',
  `is_removable` tinyint(1) NOT NULL DEFAULT 1,
  `is_default` tinyint(1) NOT NULL DEFAULT 1,
  `removal_label` varchar(80) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pr_product_ing_role_unique` (`product_id`,`ingredient_id`,`role`),
  KEY `product_recipes_ingredient_id_foreign` (`ingredient_id`),
  CONSTRAINT `product_recipes_ingredient_id_foreign` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `product_recipes_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=225 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_recipes`
--

LOCK TABLES `product_recipes` WRITE;
/*!40000 ALTER TABLE `product_recipes` DISABLE KEYS */;
INSERT INTO `product_recipes` VALUES (1,232,14,150.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(2,232,23,100.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(3,232,8,30.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(4,232,1,30.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(5,233,14,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(6,233,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(7,233,8,20.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(8,233,1,20.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(9,234,13,150.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(10,234,23,100.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(11,234,8,30.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(12,234,1,30.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(13,235,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(14,235,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(15,235,8,20.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(16,235,1,20.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(17,236,13,150.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(18,236,23,100.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(19,236,8,30.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(20,236,1,30.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(21,237,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(22,237,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(23,237,8,20.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(24,237,1,20.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(25,238,16,150.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(26,238,23,100.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(27,238,8,30.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(28,238,1,30.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(29,239,16,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(30,239,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(31,239,8,20.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(32,239,1,20.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(33,240,15,130.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(34,240,23,100.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(35,240,8,30.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(36,240,1,30.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(37,241,15,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(38,241,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:20','2026-11-29 17:37:20'),(39,241,8,20.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(40,241,1,20.000,'g','sauce',1,1,'SANS SAUCE ALGÉRIENNE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(41,196,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(42,196,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(43,196,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(44,196,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(45,196,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:20','2026-11-29 17:37:20'),(46,196,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:20','2026-11-29 17:37:20'),(47,196,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(48,196,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:20','2026-11-29 17:37:20'),(49,196,9,15.000,'g','sauce',1,1,'SANS SAUCE BUFFALO','2026-11-29 17:37:20','2026-11-29 17:37:20'),(50,197,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(51,197,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(52,197,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(53,197,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(54,197,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:20','2026-11-29 17:37:20'),(55,197,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:20','2026-11-29 17:37:20'),(56,197,9,15.000,'g','sauce',1,1,'SANS SAUCE BUFFALO','2026-11-29 17:37:20','2026-11-29 17:37:20'),(57,197,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(58,197,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:20','2026-11-29 17:37:20'),(59,198,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(60,198,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(61,198,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(62,198,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(63,198,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:20','2026-11-29 17:37:20'),(64,198,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:20','2026-11-29 17:37:20'),(65,198,29,20.000,'g','garnish',1,1,'SANS OIGNONS CARAMÉLISÉS','2026-11-29 17:37:20','2026-11-29 17:37:20'),(66,198,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:20','2026-11-29 17:37:20'),(67,198,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(68,198,3,15.000,'g','sauce',1,1,'SANS SAUCE ANDALOUSE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(69,199,12,120.000,'g','protein',0,1,NULL,'2026-11-29 17:37:20','2026-11-29 17:37:20'),(70,199,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(71,199,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(72,199,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:20','2026-11-29 17:37:20'),(73,199,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(74,199,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(75,199,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(76,199,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(77,199,7,15.000,'g','sauce',1,1,'SANS SAUCE BARBECUE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(78,200,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(79,200,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(80,200,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(81,200,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(82,200,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(83,200,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(84,200,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(85,200,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(86,200,7,15.000,'g','sauce',1,1,'SANS SAUCE BARBECUE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(87,201,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(88,201,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(89,201,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(90,201,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(91,201,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(92,201,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(93,201,33,20.000,'g','garnish',1,1,'SANS JALAPEÑOS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(94,201,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(95,201,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(96,201,3,15.000,'g','sauce',1,1,'SANS SAUCE ANDALOUSE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(97,202,12,120.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(98,202,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(99,202,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(100,202,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(101,202,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(102,202,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(103,202,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(104,202,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(105,202,7,15.000,'g','sauce',1,1,'SANS SAUCE BARBECUE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(106,203,11,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(107,203,24,17.000,'g','cheese',1,1,'SANS FROMAGE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(108,203,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(109,203,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(110,203,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(111,203,31,10.000,'g','garnish',1,1,'SANS CORNICHONS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(112,203,34,70.000,'g','garnish',1,1,'SANS ANANAS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(113,203,8,15.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(114,203,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(115,203,10,15.000,'g','sauce',1,1,'SANS SAUCE MAGIC ONION','2026-11-29 17:37:21','2026-11-29 17:37:21'),(116,227,14,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(117,227,23,130.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(118,227,8,35.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(119,228,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(120,228,23,130.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(121,228,8,35.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(122,229,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(123,229,23,130.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(124,229,8,35.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(125,230,16,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(126,230,23,130.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(127,230,8,35.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(128,231,15,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(129,231,23,130.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(130,231,8,35.000,'g','sauce',1,1,'SANS SAUCE FROMAGÈRE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(131,242,14,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(132,242,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(133,242,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(134,242,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(135,242,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(136,243,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(137,243,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(138,243,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(139,243,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(140,243,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(141,244,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(142,244,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(143,244,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(144,244,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(145,244,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(146,245,16,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(147,245,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(148,245,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(149,245,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(150,245,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(151,246,15,90.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(152,246,26,20.000,'g','garnish',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(153,246,27,20.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(154,246,28,15.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(155,246,2,15.000,'g','sauce',1,1,'SANS SAUCE BIGGY','2026-11-29 17:37:21','2026-11-29 17:37:21'),(156,208,21,320.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(157,208,22,120.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(158,208,23,80.000,'g','base',1,1,'SANS FRITES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(159,208,5,15.000,'g','sauce',1,1,'SANS SAUCE KETCHUP','2026-11-29 17:37:21','2026-11-29 17:37:21'),(160,208,4,15.000,'g','sauce',1,1,'SANS SAUCE MAYONNAISE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(161,211,17,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(162,211,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(163,211,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(164,211,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(165,211,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(166,211,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(167,211,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(168,211,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(169,211,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(170,212,18,50.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(171,212,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(172,212,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(173,212,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(174,212,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(175,212,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(176,212,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(177,212,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(178,212,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(179,221,19,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(180,221,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(181,221,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(182,221,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(183,221,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(184,221,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(185,221,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(186,221,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(187,221,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(188,222,13,130.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(189,222,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(190,222,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(191,222,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(192,222,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(193,222,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(194,222,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(195,222,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(196,222,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(197,223,14,60.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(198,223,18,50.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(199,223,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(200,223,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(201,223,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(202,223,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(203,223,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(204,223,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(205,223,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(206,223,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(207,224,13,100.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(208,224,20,50.000,'g','protein',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(209,224,26,40.000,'g','base',1,1,'SANS SALADE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(210,224,35,75.000,'g','base',1,1,'SANS RIZ','2026-11-29 17:37:21','2026-11-29 17:37:21'),(211,224,36,75.000,'g','base',1,1,'SANS PÂTES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(212,224,27,30.000,'g','garnish',1,1,'SANS TOMATE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(213,224,28,30.000,'g','garnish',1,1,'SANS OIGNON','2026-11-29 17:37:21','2026-11-29 17:37:21'),(214,224,37,10.000,'g','garnish',1,1,'SANS OLIVES','2026-11-29 17:37:21','2026-11-29 17:37:21'),(215,224,45,30.000,'g','garnish',1,1,'SANS MAÏS','2026-11-29 17:37:21','2026-11-29 17:37:21'),(216,224,47,45.000,'g','sauce',1,1,'SANS SAUCE','2026-11-29 17:37:21','2026-11-29 17:37:21'),(217,247,24,17.000,'g','cheese',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(218,248,33,20.000,'g','garnish',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(219,249,23,80.000,'g','base',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(220,250,31,15.000,'g','garnish',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(221,252,48,1.000,'piece','side',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(222,253,49,1.000,'piece','side',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(223,254,50,1.000,'piece','side',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21'),(224,255,30,20.000,'g','garnish',0,1,NULL,'2026-11-29 17:37:21','2026-11-29 17:37:21');
/*!40000 ALTER TABLE `product_recipes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `affichage_name` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `earn` decimal(10,2) NOT NULL,
  `available` tinyint(1) NOT NULL DEFAULT 1,
  `category_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=256 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (190,'Avocado','Avocado',22.00,'products/Avocado.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(191,'Avocado XL','Avocado_XL',29.00,'products/Avocado_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(192,'Berbery','Berbery',22.00,'products/Berbery.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(193,'Berbery XL','Berbery_XL',29.00,'products/Berbery_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(194,'Blueberry','Blueberry',22.00,'products/Blueberry.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(195,'Blueberry XL','Blueberry_XL',29.00,'products/Blueberry_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(196,'Big Smokey','Burger - Big Smokey',55.00,'products/Burger - Big Smokey.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(197,'Buffalo','Burger - Buffalo',35.00,'products/Burger - Buffalo.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(198,'Caramel','Burger - Caramel',47.00,'products/Burger - Caramel.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(199,'Crunchy','Burger - Crunchy',35.00,'products/Burger - Crunchy.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(200,'Double Clash','Burger - Double Clash',44.00,'products/Burger - Double Clash.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(201,'Jalapeños','Burger - Jalapeños',45.00,'products/Burger - Jalapeños.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(202,'Suprême','Burger - Suprême',46.00,'products/Burger - Suprême.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(203,'Tropicale','Burger - Tropicale',43.00,'products/Burger - Tropicale.jpeg',0.00,1,19,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(204,'Detox','Detox',22.00,'products/Detox.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(205,'Detox XL','Detox_XL',29.00,'products/Detox_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(206,'Fresca','Fresca',22.00,'products/Fresca.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(207,'Fresca XL','Fresca_XL',29.00,'products/Fresca_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(208,'Golden Box','Golden Box',65.00,'products/Golden Box.jpeg',0.00,1,22,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(209,'Grenoo','Grenoo',22.00,'products/Grenoo.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(210,'Grenoo XL','Grenoo_XL',29.00,'products/Grenoo_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(211,'Saumon','Salade - Saumon',59.00,'products/Hors menu - Salade Saumon.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(212,'Thon','Salade - Thon',25.00,'products/Hors menu - Salade Thon.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(213,'Mango','Mango',22.00,'products/Mango.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(214,'Mango XL','Mango_XL',29.00,'products/Mango_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(215,'Milk-shake Fraise','Milk-shake Fraise',25.00,'products/Milk-shake Fraise.jpeg',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(216,'Mojito Classique','Mojito_Classique',18.00,'products/Mojito_Classique.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(217,'Mojito Fraise','Mojito_Fraise',18.00,'products/Mojito_Fraise.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(219,'Oranban','Oranban',22.00,'products/Oranban.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(220,'Oranban XL','Oranban_XL',29.00,'products/Oranban_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(221,'Calamar','Salade - Calamar',55.00,'products/Salade - Calamar.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(222,'Poulet','Salade - Poulet',40.00,'products/Salade - Poulet.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(223,'Escalope Thon','Salade - Escalope Thon',44.00,'products/Salade Escalope Thon.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(224,'Poulet Crevettes','Salade - Poulet Crevettes',50.00,'products/Salade Poulet Crevettes.jpeg',0.00,1,23,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(225,'Solaris','Solaris',22.00,'products/Solaris.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:33:31'),(226,'Solaris XL','Solaris_XL',29.00,'products/Solaris_XL.png',0.00,1,24,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(227,'Escalope','Bowl - Escalope',35.00,'products/Taco Bowl - Escalope.jpeg',0.00,1,20,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(228,'Mixte','Bowl - Mixte',40.00,'products/Taco Bowl - Mixte.jpeg',0.00,1,20,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(229,'Poulet','Bowl - Poulet',30.00,'products/Taco Bowl - Poulet.jpeg',0.00,1,20,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(230,'Shawarma','Bowl - Shawarma',45.00,'products/Taco Bowl - Shawarma.jpeg',0.00,1,20,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(231,'Viande Hachée','Bowl - Viande Hachée',35.00,'products/Taco Bowl - Viande Hachée.jpeg',0.00,1,20,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(232,'Escalope XL','T.D - Escalope M',40.00,'products/Taco Day - Escalope XL.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(233,'Escalope','T.D - Escalope',30.00,'products/Taco Day - Escalope.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(234,'Mixte XL','T.D - Mixte M',45.00,'products/Taco Day - Mixte XL.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(235,'Mixte','T.D - Mixte',35.00,'products/Taco Day - Mixte.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(236,'Poulet XL','T.D - Poulet M',35.00,'products/Taco Day - Poulet XL.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(237,'Poulet','T.D - Poulet',25.00,'products/Taco Day - Poulet.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(238,'Shawarma XL','T.D - Shawarma M',45.00,'products/Taco Day - Shawarma XL.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(239,'Shawarma','T.D - Shawarma',35.00,'products/Taco Day - Shawarma.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(240,'Viande Hachée XL','T.D - Viande Hachée M',43.00,'products/Taco Day - Viande Hachée XL.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(241,'Viande Hachée','T.D - Viande Hachée',33.00,'products/Taco Day - Viande Hachée.jpeg',0.00,1,18,'2026-11-27 04:06:15','2026-11-28 07:51:38'),(242,'Escalope','Tafrnout - Escalope',30.00,'products/Tafrnout - Escalope.jpeg',0.00,1,21,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(243,'Mixte','Tafrnout - Mixte',35.00,'products/Tafrnout - Mixte.jpeg',0.00,1,21,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(244,'Poulet','Tafrnout - Poulet',25.00,'products/Tafrnout - Poulet.jpeg',0.00,1,21,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(245,'Shawarma','Tafrnout - Shawarma',35.00,'products/Tafrnout - Shawarma.jpeg',0.00,1,21,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(246,'Viande Hachée','Tafrnout - Viande Hachée',33.00,'products/Tafrnout - Viande Hachée.jpeg',0.00,1,21,'2026-11-27 04:06:15','2026-11-27 04:39:00'),(247,'Cheddar',NULL,3.00,'products/cheddar.png',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(248,'Jalapeños',NULL,4.00,'products/jalapenos.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(249,'Frites',NULL,8.00,'products/frites.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(250,'Cornichons',NULL,3.00,'products/cornichons.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(251,'Sauce',NULL,3.00,'products/sauce.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(252,'Eau',NULL,3.00,'products/eau.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(253,'Boisson',NULL,7.00,'products/boisson.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(254,'Oulmès',NULL,5.00,'products/oulmes.jpg',0.00,1,25,'2026-11-28 04:10:22','2026-11-28 04:10:22'),(255,'Oignons Crispy',NULL,3.00,'products/oignons-crispy.jpg',0.00,1,25,'2026-11-28 04:19:08','2026-11-28 04:19:08');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('Bx1UF2bIIRbaCGOhPCK3hjOAdl3OFP7Xz1MKpvuh',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YToyOntzOjY6Il90b2tlbiI7czo0MDoiSTNPVlRBY0tZbm5PMHJpRlJpV3M1QTJPeWxBVU1Vb0hoS0tQV2UxMCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1795990035),('GmyvjhQ6pC7cyWBAQFQWTnl6kSSsnTOdwZni3mrR',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiRUZ3N0lUcTVBQU5kZGlEVVJTdmtFbnZrT2ZNRUQ2NGF3aXd3NlFJTyI7czo2OiJsb2NhbGUiO3M6MjoiZnIiO3M6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjM2OiJodHRwOi8vMTI3LjAuMC4xOjgwMDAvY3VzdG9tZXItb3JkZXIiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO30=',1795990823),('mBBWb2HUN3TkaZRRxSMtGppTQbtrnhjIkxp0pYfN',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoicFFmRGhpc0h2RTZ5V041ZEJ5SXVpYWFFZUVnTVRIVUVtOHNwZkh0ciI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo2OiJsb2NhbGUiO3M6MjoiZnIiO30=',1795986629);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_movements` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ingredient_id` bigint(20) unsigned NOT NULL,
  `reference_type` varchar(40) NOT NULL,
  `reference_id` bigint(20) unsigned DEFAULT NULL,
  `movement_type` varchar(24) NOT NULL,
  `quantity_delta` decimal(12,3) NOT NULL,
  `balance_after` decimal(12,3) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `idempotency_key` varchar(120) DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_movements_idempotency_key_unique` (`idempotency_key`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `stock_movements_ingredient_id_created_at_index` (`ingredient_id`,`created_at`),
  CONSTRAINT `stock_movements_ingredient_id_foreign` FOREIGN KEY (`ingredient_id`) REFERENCES `ingredients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'cashier',
  `pin_hash` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `locale` varchar(5) NOT NULL DEFAULT 'fr',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`),
  KEY `users_is_active_index` (`is_active`),
  KEY `users_locale_index` (`locale`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'ZACK Admin','zakaria@gmail.com','2025-10-23 02:00:11','$2y$12$rhEDcme8AXmbvUY5xf6qW.WRTVwKjx6eb1c1WLFZ5AdoNE/tgHEZC','admin','$2y$12$A6SZv78W0oSs99OkeImNFOvKnpAM6uMwcg36q/HM4Yszwt8Ethfby',1,'fr','GTNUhrZskB9xSjTpT1Ff6N8HU7aaKMkWyy7tT6OUgKMCgaVIKo6mQ8Vwc0tO','2025-10-23 02:00:12','2026-11-29 15:40:15'),(2,'Caissier Test','caissier.test@saladay.local',NULL,'$2y$12$sP00dSqXNmxLUgQ8kXN7OuP.MCh/leC6hGdnFIpaIuuzOEjOwr1jy','cashier','$2y$12$aSBv2j668MqSNuTCZh0VnORmu.rblBaoDABRkV5SQGjh4rtDMTtOC',1,'fr',NULL,'2026-11-29 06:07:58','2026-11-29 22:34:34');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'saladay_data'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 22:22:38
