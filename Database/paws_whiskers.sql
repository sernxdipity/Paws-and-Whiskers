-- MySQL dump 10.13  Distrib 8.0.45, for macos15 (arm64)
--
-- Host: 127.0.0.1    Database: paws_whiskers
-- ------------------------------------------------------
-- Server version	8.0.45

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
-- Table structure for table `appointment_addons`
--

DROP TABLE IF EXISTS `appointment_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_addons` (
  `AppointmentID` int unsigned NOT NULL,
  `AddonID` int unsigned NOT NULL,
  `ChargedPrice` decimal(10,2) NOT NULL,
  PRIMARY KEY (`AppointmentID`,`AddonID`),
  KEY `fk_appt_addons_addon` (`AddonID`),
  CONSTRAINT `fk_appt_addons_addon` FOREIGN KEY (`AddonID`) REFERENCES `spa_addons` (`AddonID`) ON DELETE RESTRICT,
  CONSTRAINT `fk_appt_addons_appointment` FOREIGN KEY (`AppointmentID`) REFERENCES `appointments` (`AppointmentID`) ON DELETE CASCADE,
  CONSTRAINT `chk_charged_price` CHECK ((`ChargedPrice` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `AppointmentID` int unsigned NOT NULL AUTO_INCREMENT,
  `PetID` int unsigned NOT NULL,
  `ServiceID` int unsigned NOT NULL,
  `GroomerName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PetSize` enum('Small','Medium','Large') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `CoatCondition` enum('Healthy','Mild','Severe') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `SizeSurcharge` decimal(10,2) NOT NULL DEFAULT '0.00',
  `CoatSurcharge` decimal(10,2) NOT NULL DEFAULT '0.00',
  `BookingDate` date NOT NULL,
  `BookingTime` time NOT NULL,
  `TotalPrice` decimal(10,2) NOT NULL,
  `BookingStatus` enum('Pending','Confirmed','Completed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `DateCreated` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `ReservedGroomer` varchar(100) COLLATE utf8mb4_unicode_ci GENERATED ALWAYS AS ((case when (`BookingStatus` in (_utf8mb4'Pending',_utf8mb4'Confirmed',_utf8mb4'Completed')) then `GroomerName` else NULL end)) STORED,
  PRIMARY KEY (`AppointmentID`),
  UNIQUE KEY `uq_groomer_booking` (`ReservedGroomer`,`BookingDate`,`BookingTime`),
  KEY `fk_appointments_pet` (`PetID`),
  KEY `fk_appointments_service` (`ServiceID`),
  CONSTRAINT `fk_appointments_pet` FOREIGN KEY (`PetID`) REFERENCES `pets` (`PetID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_appointments_service` FOREIGN KEY (`ServiceID`) REFERENCES `services` (`ServiceID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_coat_surcharge` CHECK ((`CoatSurcharge` >= 0)),
  CONSTRAINT `chk_size_surcharge` CHECK ((`SizeSurcharge` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `pets`
--

DROP TABLE IF EXISTS `pets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pets` (
  `PetID` int unsigned NOT NULL AUTO_INCREMENT,
  `UserID` int unsigned NOT NULL,
  `PetName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `AnimalType` enum('Dog','Cat','Rabbit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `Breed` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `Age` int unsigned NOT NULL,
  `MedicalNotes` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`PetID`),
  KEY `fk_pets_user` (`UserID`),
  CONSTRAINT `fk_pets_user` FOREIGN KEY (`UserID`) REFERENCES `users` (`UserID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `ServiceID` int unsigned NOT NULL AUTO_INCREMENT,
  `ServiceName` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ServiceTier` enum('Bronze','Silver','Gold') COLLATE utf8mb4_unicode_ci NOT NULL,
  `FullDescription` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `BasePrice` decimal(10,2) NOT NULL,
  `ActiveStatus` tinyint(1) NOT NULL DEFAULT '1',
  `AnimalType` enum('Dog','Cat','Rabbit') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ImagePath` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `IsPackage` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`ServiceID`),
  CONSTRAINT `chk_service_price` CHECK ((`BasePrice` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `spa_addons`
--

DROP TABLE IF EXISTS `spa_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `spa_addons` (
  `AddonID` int unsigned NOT NULL AUTO_INCREMENT,
  `AddonName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `AddonPrice` decimal(10,2) NOT NULL,
  `ActiveStatus` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`AddonID`),
  UNIQUE KEY `AddonName` (`AddonName`),
  CONSTRAINT `chk_addon_price` CHECK ((`AddonPrice` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `UserID` int unsigned NOT NULL AUTO_INCREMENT,
  `FullName` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `HashedPassword` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhoneNumber` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `Role` enum('Customer','Admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Customer',
  `CreatedAt` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05 21:25:59
-- MySQL dump 10.13  Distrib 8.0.45, for macos15 (arm64)
--
-- Host: 127.0.0.1    Database: paws_whiskers
-- ------------------------------------------------------
-- Server version	8.0.45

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
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (1,'Signature Dog Spa','Gold','A complete cleansing, conditioning and coat care treatment for a fresh finish.',85.00,1,'Dog','images/srv-dog-spa.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (2,'Puppy First Groom','Silver','A gentle introduction to grooming designed to help puppies feel comfortable.',65.00,1,'Dog','images/srv-dog-puppy.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (3,'Dog De-Shedding','Gold','Specialised coat treatment that helps remove loose fur and reduce shedding.',95.00,1,'Dog','images/srv-dog-shed.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (4,'Dog Nail & Paw Care','Bronze','Professional nail trimming with gentle paw cleaning and moisturising.',35.00,1,'Dog','images/srv-dog-paw.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (5,'Gentle Cat Retreat','Gold','A calm grooming experience designed especially for sensitive felines.',75.00,1,'Cat','images/srv-cat-spa.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (6,'Cat Coat & Brush','Silver','Gentle brushing to reduce tangles and keep fur soft and healthy.',55.00,1,'Cat','images/srv-cat-brush.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (7,'Cat Hygiene Groom','Silver','A hygienic session focused on maintaining cleanliness and everyday comfort.',65.00,1,'Cat','images/srv-cat-hygiene.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (8,'Cat Nail Care','Bronze','Safe and careful nail trimming performed in a pet-friendly environment.',30.00,1,'Cat','images/srv-cat-nail.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (9,'Bunny Care Session','Silver','Gentle coat care, hygiene maintenance and nail trimming for your rabbit.',55.00,1,'Rabbit','images/srv-rabbit-care.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (10,'Rabbit Coat Groom','Silver','Careful brushing to remove loose fur and maintain a clean coat.',45.00,1,'Rabbit','images/srv-rabbit-groom.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (11,'Rabbit Nail Trim','Bronze','Gentle nail trimming designed specifically for the safety of rabbits.',25.00,1,'Rabbit','images/srv-rabbit-nail.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (12,'Fluffy Treatment','Gold','Specialised coat maintenance for fluffy rabbits prone to matting.',60.00,1,'Rabbit','images/srv-rabbit-fluff.jpg',0);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (13,'Gold Grooming Package - Dog','Gold','Gold grooming package with treatments adapted for dogs.',85.00,1,'Dog','images/srv-dog-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (14,'Silver Grooming Package - Dog','Silver','Silver grooming package with treatments adapted for dogs.',55.00,1,'Dog','images/srv-dog-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (15,'Bronze Grooming Package - Dog','Bronze','Bronze grooming package with treatments adapted for dogs.',35.00,1,'Dog','images/srv-dog-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (16,'Gold Grooming Package - Cat','Gold','Gold grooming package with treatments adapted for cats.',85.00,1,'Cat','images/srv-cat-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (17,'Silver Grooming Package - Cat','Silver','Silver grooming package with treatments adapted for cats.',55.00,1,'Cat','images/srv-cat-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (18,'Bronze Grooming Package - Cat','Bronze','Bronze grooming package with treatments adapted for cats.',35.00,1,'Cat','images/srv-cat-spa.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (19,'Gold Grooming Package - Rabbit','Gold','Gold grooming package with treatments adapted for rabbits.',85.00,1,'Rabbit','images/srv-rabbit-care.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (20,'Silver Grooming Package - Rabbit','Silver','Silver grooming package with treatments adapted for rabbits.',55.00,1,'Rabbit','images/srv-rabbit-care.jpg',1);
INSERT INTO `services` (`ServiceID`, `ServiceName`, `ServiceTier`, `FullDescription`, `BasePrice`, `ActiveStatus`, `AnimalType`, `ImagePath`, `IsPackage`) VALUES (21,'Bronze Grooming Package - Rabbit','Bronze','Bronze grooming package with treatments adapted for rabbits.',35.00,1,'Rabbit','images/srv-rabbit-care.jpg',1);
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `spa_addons`
--

LOCK TABLES `spa_addons` WRITE;
/*!40000 ALTER TABLE `spa_addons` DISABLE KEYS */;
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (1,'Nail Trimming Only',15.00,1);
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (2,'Ear Cleaning Only',10.00,1);
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (3,'Flea & Tick Treatment',15.00,1);
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (4,'De-matting',25.00,1);
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (5,'Blueberry Facial Scrub',15.00,1);
INSERT INTO `spa_addons` (`AddonID`, `AddonName`, `AddonPrice`, `ActiveStatus`) VALUES (6,'Soothing Mud Bath',20.00,1);
/*!40000 ALTER TABLE `spa_addons` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-05 21:30:19
