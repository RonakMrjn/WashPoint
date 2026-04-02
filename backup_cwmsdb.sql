-- MySQL dump 10.13  Distrib 8.0.39, for Win64 (x86_64)
--
-- Host: localhost    Database: cwmsdb
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin`
--

DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id` int NOT NULL AUTO_INCREMENT,
  `UserName` varchar(120) DEFAULT NULL,
  `Password` varchar(120) DEFAULT NULL,
  `updationDate` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin`
--

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES (1,'admin','$2y$10$VZm1C8Xl2gwaRU4U0iHjvu.gt4Ur9UOa79IORaNdHmMANrbQEYFRO',NULL);
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `washingPointId` int NOT NULL,
  `serviceId` int NOT NULL,
  `bookingDate` datetime NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `totalAmount` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `washingPointId` (`washingPointId`),
  KEY `serviceId` (`serviceId`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_booking_date` (`bookingDate`),
  KEY `idx_status` (`status`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`washingPointId`) REFERENCES `tblwashingpoints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`serviceId`) REFERENCES `tblwashingpointservices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tblcarwashbooking`
--

DROP TABLE IF EXISTS `tblcarwashbooking`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tblcarwashbooking` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bookingId` varchar(20) NOT NULL,
  `user_id` int DEFAULT NULL,
  `serviceId` int NOT NULL,
  `carWashPoint` int NOT NULL,
  `fullName` varchar(150) NOT NULL,
  `mobileNumber` varchar(20) NOT NULL,
  `washDate` date NOT NULL,
  `washTime` time NOT NULL,
  `message` text,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `price` decimal(10,2) NOT NULL,
  `duration` int NOT NULL,
  `carNumber` varchar(20) NOT NULL,
  `carModel` varchar(100) NOT NULL,
  `paymentMode` varchar(50) DEFAULT NULL,
  `txnNumber` varchar(50) DEFAULT NULL,
  `postingDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lastUpdationDate` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `packageType` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `serviceId` (`serviceId`),
  KEY `carWashPoint` (`carWashPoint`),
  CONSTRAINT `tblcarwashbooking_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tblcarwashbooking_ibfk_2` FOREIGN KEY (`serviceId`) REFERENCES `tblwashingpointservices` (`id`),
  CONSTRAINT `tblcarwashbooking_ibfk_3` FOREIGN KEY (`carWashPoint`) REFERENCES `tblwashingpoints` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tblcarwashbooking`
--

LOCK TABLES `tblcarwashbooking` WRITE;
/*!40000 ALTER TABLE `tblcarwashbooking` DISABLE KEYS */;
INSERT INTO `tblcarwashbooking` VALUES (1,'944949758',1,1,1,'Ronak','9863450142','2025-11-05','11:50:00','','Completed',1000.00,30,'3152','Toyota hillux',NULL,NULL,'2025-11-04 03:10:12','2025-11-06 05:36:08','1'),(2,'148315412',1,1,1,'Ronak','9863450142','2025-11-05','08:00:00','Need It Super Clean','Completed',1000.00,30,'3152','Toyota hillux',NULL,NULL,'2025-11-04 03:12:05','2025-11-04 03:41:15','1'),(3,'616174590',2,1,1,'User1','9863450142','2025-11-06','11:42:00','Fast','New',1000.00,30,'3252','Toyota hillux',NULL,NULL,'2025-11-04 05:56:55',NULL,'Basic Cleaning'),(4,'973970164',2,1,1,'User1','9863450142','2025-11-04','12:40:00','','New',1000.00,30,'3152','Toyota hillux',NULL,NULL,'2025-11-04 06:53:31',NULL,'Basic Cleaning'),(5,'782817330',2,1,1,'User1','9863450142','2025-11-04','12:40:00','','New',1000.00,30,'3152','Toyota hillux',NULL,NULL,'2025-11-04 06:54:02',NULL,'Basic Cleaning'),(6,'173314758',2,1,1,'Pranav','1234567890','2025-11-15','11:20:00','make it clean','New',1000.00,30,'3152','Corolla',NULL,NULL,'2025-11-06 05:34:56','2025-11-06 05:34:57','1'),(7,'313955335',3,4,2,'Bikash Tamang','9800011111','2025-11-06','15:00:00','Make it clean','Rejected',1000.00,30,'123','Swift',NULL,NULL,'2025-11-06 08:57:53','2025-11-06 08:58:32','Basic Cleaning'),(8,'206247388',3,1,1,'Bikash Tamang','9800011111','2025-11-07','09:06:00','Hey','Incomplete',1000.00,30,'8956','Honda Civic',NULL,NULL,'2025-11-07 04:19:08','2025-11-08 05:59:41','Basic Cleaning'),(9,'360726022',3,1,1,'Bikash Tamang','9800011111','2025-11-07','10:18:00','Just Do it','New',1000.00,30,'5421','Auto',NULL,NULL,'2025-11-07 04:32:45',NULL,'Basic Cleaning'),(11,'800846702',3,4,2,'Bikash Tamang','9800011111','2025-11-09','10:00:00','Make it clean','New',1000.00,30,'Suzuki','9856',NULL,NULL,'2025-11-07 16:10:21',NULL,'Basic Cleaning'),(12,'403097496',3,4,2,'Bikash Tamang','9800011111','2025-11-08','10:40:00','....','Completed',1000.00,30,'1234','Corolla',NULL,NULL,'2025-11-07 16:53:12','2025-11-08 05:59:23','Basic Cleaning');
/*!40000 ALTER TABLE `tblcarwashbooking` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tblenquiry`
--

DROP TABLE IF EXISTS `tblenquiry`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tblenquiry` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fullName` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `contactNumber` varchar(20) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('pending','read','replied') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tblenquiry`
--

LOCK TABLES `tblenquiry` WRITE;
/*!40000 ALTER TABLE `tblenquiry` DISABLE KEYS */;
INSERT INTO `tblenquiry` VALUES (1,'ronak','ronakmaharjan13@gmail.com','9863450142','Working','abc','replied','2025-11-04 03:21:24','2025-11-04 03:23:06'),(2,'Second','ronakmaharjan@gmail.com','9856','Toyota Hillux','how to wash vehicle properly\r\n','pending','2025-11-04 03:27:44','2025-11-07 06:59:14'),(3,'Third','ronakmaharjan45@gmail.com','1234567890','Toyota Hillux','asd','pending','2025-11-04 03:39:46','2025-11-04 03:39:46'),(4,'Random','random@gmail.com','9876543210','What is up','....','replied','2025-11-07 03:13:42','2025-11-08 05:58:59');
/*!40000 ALTER TABLE `tblenquiry` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tblpages`
--

DROP TABLE IF EXISTS `tblpages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tblpages` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `detail` text NOT NULL,
  `emailId` varchar(255) DEFAULT NULL,
  `phoneNumber` varchar(20) DEFAULT NULL,
  `openignHrs` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tblpages`
--

LOCK TABLES `tblpages` WRITE;
/*!40000 ALTER TABLE `tblpages` DISABLE KEYS */;
/*!40000 ALTER TABLE `tblpages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tblwashingpoints`
--

DROP TABLE IF EXISTS `tblwashingpoints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tblwashingpoints` (
  `id` int NOT NULL AUTO_INCREMENT,
  `washingPointName` varchar(255) NOT NULL,
  `washingPointAddress` varchar(255) NOT NULL,
  `contactNumber` varchar(20) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `status` tinyint(1) DEFAULT '1',
  `creationDate` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tblwashingpoints`
--

LOCK TABLES `tblwashingpoints` WRITE;
/*!40000 ALTER TABLE `tblwashingpoints` DISABLE KEYS */;
INSERT INTO `tblwashingpoints` VALUES (1,'Kathmandu Washing Point','Kathmandu Mall, New Road, Kathmandu','01-4444444',27.70909200,85.30613100,1,'2025-09-14 05:43:34'),(2,'Bhaktapur Washing Point','Suryabinayak, Bhaktapur','01-6666666',27.67296800,85.42929100,1,'2025-09-14 05:43:34'),(3,'Lalitpur Washing Point','Patan Dhoka, Lalitpur','01-5555555',27.67822500,85.31835700,1,'2025-09-14 05:43:34'),(5,'Nayabazar Washing Center','Nayabazar','01-4712121',27.72084000,85.30836600,1,'2025-11-04 04:05:54');
/*!40000 ALTER TABLE `tblwashingpoints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tblwashingpointservices`
--

DROP TABLE IF EXISTS `tblwashingpointservices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tblwashingpointservices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `washingPointId` int NOT NULL,
  `serviceName` varchar(255) NOT NULL,
  `serviceDescription` text,
  `price` decimal(10,2) NOT NULL,
  `duration` int NOT NULL COMMENT 'Duration in minutes',
  `status` tinyint(1) DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `washingPointId` (`washingPointId`),
  CONSTRAINT `tblwashingpointservices_ibfk_1` FOREIGN KEY (`washingPointId`) REFERENCES `tblwashingpoints` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tblwashingpointservices`
--

LOCK TABLES `tblwashingpointservices` WRITE;
/*!40000 ALTER TABLE `tblwashingpointservices` DISABLE KEYS */;
INSERT INTO `tblwashingpointservices` VALUES (1,1,'Basic Cleaning','Exterior wash and dry',1000.00,30,1,'2025-09-14 05:43:34','2025-09-14 05:43:34'),(4,2,'Basic Cleaning','Exterior wash and dry',1000.00,30,1,'2025-09-14 05:43:34','2025-09-14 05:43:34'),(10,1,'Basic Cleaning','Exterior wash and dry',1000.00,30,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(11,1,'Premium Cleaning','Exterior wash, dry, and interior vacuum',2000.00,45,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(12,1,'Complex Cleaning','Full exterior wash, dry, interior vacuum, and window cleaning',3000.00,60,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(13,2,'Basic Cleaning','Exterior wash and dry',1000.00,30,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(14,2,'Premium Cleaning','Exterior wash, dry, and interior vacuum',2000.00,45,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(15,2,'Complex Cleaning','Full exterior wash, dry, interior vacuum, and window cleaning',3000.00,60,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(16,3,'Basic Cleaning','Exterior wash and dry',1000.00,30,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(17,3,'Premium Cleaning','Exterior wash, dry, and interior vacuum',2000.00,45,1,'2025-11-07 14:28:03','2025-11-07 14:28:03'),(18,3,'Complex Cleaning','Full exterior wash, dry, interior vacuum, and window cleaning',3000.00,60,1,'2025-11-07 14:28:03','2025-11-07 14:28:03');
/*!40000 ALTER TABLE `tblwashingpointservices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(120) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Ronak Maharjan','ronakmaharjan13@gmail.com','9863450142','$2y$10$zTHj0Xj7KatsUfRo6inBCea5tBg3uQeq0b2tewhSDWAl8Ivar94rq','2025-09-14 06:06:42'),(2,'User1','ronakmaharjan14@gmail.com','9863450142','$2y$10$YdL2dPhW4GHpYWhmAf.M/uHAV.kDDcHKpEq8pwp6vK5cV19XzBpK.','2025-11-04 05:16:04'),(3,'Bikash Tamang','bikash@gmail.com','9800011111','$2y$10$L2PjNN0Lxs4KMC7hDhFuyekiGJZgWwraQ3dYGil4l7Drd6jEhuA6i','2025-11-06 07:00:46'),(4,'John Don','John@gmail.com','9874562312','$2y$10$Cl3oadT/L169LbRYUzDwquBMJiDqFiHUxvSHSl6tTOTaFf60Lz7F2','2025-11-06 11:50:39');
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

-- Dump completed on 2025-11-23  9:55:14
