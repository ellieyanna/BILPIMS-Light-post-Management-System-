-- Table structure only, no records. For a new setup:
--   1. Create a database named bilpims and import this file.
--   2. Then import schema_update.sql.

-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: bilpims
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
-- Table structure for table `deleted_lightposts`
--

DROP TABLE IF EXISTS `deleted_lightposts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `deleted_lightposts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pole_number` varchar(255) NOT NULL,
  `area` varchar(255) NOT NULL,
  `deleted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `lightpost_contact_numbers`
--

DROP TABLE IF EXISTS `lightpost_contact_numbers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lightpost_contact_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pole_number` varchar(255) DEFAULT NULL,
  `contact_number` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pole_number` (`pole_number`),
  CONSTRAINT `lightpost_contact_numbers_ibfk_1` FOREIGN KEY (`pole_number`) REFERENCES `lightposts` (`pole_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `lightpost_installation_dates`
--

DROP TABLE IF EXISTS `lightpost_installation_dates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lightpost_installation_dates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pole_number` varchar(255) DEFAULT NULL,
  `date_installed` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pole_number` (`pole_number`),
  CONSTRAINT `lightpost_installation_dates_ibfk_1` FOREIGN KEY (`pole_number`) REFERENCES `lightposts` (`pole_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `lightposts`
--

DROP TABLE IF EXISTS `lightposts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lightposts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pole_number` varchar(50) NOT NULL,
  `sticker_number` varchar(50) DEFAULT NULL,
  `wattage` int(11) DEFAULT NULL,
  `kwh` decimal(10,2) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `person_in_charge` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `area` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pole_number` (`pole_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
--


--
-- Table structure for table `repair_records`
--

DROP TABLE IF EXISTS `repair_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `repair_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pole_number` varchar(50) DEFAULT NULL,
  `date_of_repair` date DEFAULT NULL,
  `action_done` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pole_number` (`pole_number`),
  CONSTRAINT `repair_records_ibfk_1` FOREIGN KEY (`pole_number`) REFERENCES `lightposts` (`pole_number`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
--

/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-26 15:27:01
