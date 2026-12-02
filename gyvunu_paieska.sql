-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: gyvunu_paieska
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Table structure for table `nuotrauka`
--

DROP TABLE IF EXISTS `nuotrauka`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `nuotrauka` (
  `nuotrauka_id` int unsigned NOT NULL AUTO_INCREMENT,
  `skelbimas_id` int unsigned NOT NULL,
  `failo_kelias` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eiles_nr` smallint unsigned NOT NULL DEFAULT '1',
  `ikelta_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`nuotrauka_id`),
  KEY `skelbimas_id` (`skelbimas_id`),
  CONSTRAINT `nuotrauka_ibfk_1` FOREIGN KEY (`skelbimas_id`) REFERENCES `skelbimas` (`skelbimas_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `nuotrauka`
--

LOCK TABLES `nuotrauka` WRITE;
/*!40000 ALTER TABLE `nuotrauka` DISABLE KEYS */;
INSERT INTO `nuotrauka` VALUES (1,3,'uploads/7d4200d17a6aeceefbb66a4847139140.webp',1,'2026-11-04 21:53:07');
/*!40000 ALTER TABLE `nuotrauka` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perziura`
--

DROP TABLE IF EXISTS `perziura`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `perziura` (
  `perziura_id` int unsigned NOT NULL AUTO_INCREMENT,
  `skelbimas_id` int unsigned NOT NULL,
  `naudotojas_id` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perziureta_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`perziura_id`),
  KEY `idx_skelbimas` (`skelbimas_id`),
  CONSTRAINT `perziura_ibfk_1` FOREIGN KEY (`skelbimas_id`) REFERENCES `skelbimas` (`skelbimas_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perziura`
--

LOCK TABLES `perziura` WRITE;
/*!40000 ALTER TABLE `perziura` DISABLE KEYS */;
INSERT INTO `perziura` VALUES (1,3,'a2fe399900de341c39c632244eaf8483','2026-11-04 22:16:06'),(2,5,'a2fe399900de341c39c632244eaf8483','2026-11-04 22:17:07'),(3,5,'a2fe399900de341c39c632244eaf8483','2026-11-04 22:17:12'),(4,3,'a2fe399900de341c39c632244eaf8483','2026-11-04 22:17:14'),(5,5,'a2fe399900de341c39c632244eaf8483','2026-11-04 22:17:21'),(6,3,'de2cde3560412df8be3d2773e9f1a8b3','2026-11-04 22:18:46'),(7,3,NULL,'2026-11-26 09:31:02'),(8,6,'a2fe399900de341c39c632244eaf8483','2026-11-26 09:56:20');
/*!40000 ALTER TABLE `perziura` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `skelbimas`
--

DROP TABLE IF EXISTS `skelbimas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skelbimas` (
  `skelbimas_id` int unsigned NOT NULL AUTO_INCREMENT,
  `autorius_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipas` enum('dinges','rastas') COLLATE utf8mb4_unicode_ci NOT NULL,
  `pavadinimas` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rusis` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lytis` enum('patinas','patele','nezinoma') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amzius_men` smallint unsigned DEFAULT NULL,
  `vieta` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aprasymas` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `galioja_iki` date DEFAULT NULL,
  `busena` enum('aktyvus','pasibaiges','pasalintas','issprestas') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aktyvus',
  `sukurtas_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`skelbimas_id`),
  KEY `idx_autorius` (`autorius_id`),
  KEY `idx_busena` (`busena`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skelbimas`
--

LOCK TABLES `skelbimas` WRITE;
/*!40000 ALTER TABLE `skelbimas` DISABLE KEYS */;
INSERT INTO `skelbimas` VALUES (1,'de2cde3560412df8be3d2773e9f1a8b3','dinges','Dingo reksas','suo','patinas',16,'Kaunas, Dainavos rajonas','Dingo reksiukas, vokieciu aviganis','2026-11-25','pasibaiges','2026-11-04 21:19:10'),(3,'de2cde3560412df8be3d2773e9f1a8b3','rastas','Radau vokieciu avigani','suo','patinas',NULL,'Kaunas centras','priglaudziau 060394250',NULL,'aktyvus','2026-11-04 21:53:07'),(5,'a2fe399900de341c39c632244eaf8483','dinges','asda','asd','patinas',1,'asd','asd',NULL,'pasalintas','2026-11-04 22:17:05'),(6,'a2fe399900de341c39c632244eaf8483','dinges','dingo rikis','sinsila','patinas',24,'Vilnius','dingo sinsila',NULL,'pasalintas','2026-11-26 09:56:16'),(7,'a2fe399900de341c39c632244eaf8483','dinges','asda','asd','patinas',NULL,'Kaunas','asdasd',NULL,'aktyvus','2026-11-26 09:58:10'),(8,'3d0804cef5e0044685470a3f2ab36ffb','dinges','Dingo šuo Reksas','Šuo','patinas',24,'Kaunas','Dingo juodas šuo',NULL,'aktyvus','2026-12-02 21:48:01'),(9,'de2cde3560412df8be3d2773e9f1a8b3','rastas','Rastas šuo','šuo','patinas',24,'Kaunas','Rastas juodas šuo',NULL,'aktyvus','2026-12-02 21:48:34');
INSERT INTO `skelbimas` (`skelbimas_id`, `autorius_id`, `tipas`, `pavadinimas`, `rusis`, `lytis`, `amzius_men`, `vieta`, `aprasymas`, `galioja_iki`, `busena`) VALUES
(10, '3d0804cef5e0044685470a3f2ab36ffb', 'dinges', 'Dingo katė Luna', 'Katė', 'patele', 36, 'Kaunas, Žaliakalnis', 'Pilka trumpaplaukė katė su balta dėme ant krūtinės. Dingo netoli namų.', NULL, 'aktyvus'),
(11, 'de2cde3560412df8be3d2773e9f1a8b3', 'rastas', 'Rasta pilka katė', 'katė', 'patele', 36, 'Kaunas, Žaliakalnis', 'Rasta pilka katė su balta dėme ant krūtinės. Šiuo metu saugiai priglausta.', NULL, 'aktyvus'),
(12, 'de2cde3560412df8be3d2773e9f1a8b3', 'dinges', 'Dingo taksas Bruno', 'Šuo', 'patinas', 48, 'Vilnius, Antakalnis', 'Rudas taksas su mėlynu antkakliu. Paspruko pasivaikščiojimo metu.', NULL, 'aktyvus'),
(13, '3d0804cef5e0044685470a3f2ab36ffb', 'rastas', 'Rastas rudas taksas', 'šuo', 'patinas', 48, 'Vilnius, Antakalnis', 'Prie parko rastas draugiškas rudas taksas su mėlynu antkakliu.', NULL, 'aktyvus'),
(14, '3d0804cef5e0044685470a3f2ab36ffb', 'dinges', 'Dingo triušis Pūkas', 'Triušis', 'patinas', 12, 'Klaipėda, Tauralaukis', 'Baltas triušis su juodomis ausimis. Dingo iš aptverto kiemo.', NULL, 'aktyvus'),
(15, 'de2cde3560412df8be3d2773e9f1a8b3', 'rastas', 'Rastas baltas triušis', 'triušis', 'patinas', 12, 'Klaipėda, Tauralaukis', 'Prie gyvenamųjų namų rastas baltas triušis juodomis ausimis.', NULL, 'aktyvus'),
(16, 'de2cde3560412df8be3d2773e9f1a8b3', 'dinges', 'Dingo papūga Kivi', 'Papūga', 'patele', 18, 'Šiauliai, Centras', 'Žalia banguotoji papūga su geltona galva. Išskrido pro langą.', NULL, 'aktyvus'),
(17, '3d0804cef5e0044685470a3f2ab36ffb', 'rastas', 'Rasta žalia papūga', 'Papūga', 'nezinoma', NULL, 'Šiauliai, Centras', 'Balkone rasta žalia papūga. Lytis ir amžius nežinomi.', NULL, 'aktyvus'),
(18, '3d0804cef5e0044685470a3f2ab36ffb', 'dinges', 'Dingo katinas Mikas', 'Katė', 'patinas', 60, 'Panevėžys, Rožynas', 'Oranžinis ilgaplaukis katinas. Dingo vakare netoli namų.', NULL, 'aktyvus'),
(19, 'de2cde3560412df8be3d2773e9f1a8b3', 'rastas', 'Rastas oranžinis katinas', 'Katė', 'patinas', 24, 'Panevėžys, Rožynas', 'Rastas oranžinis katinas, apytikslis amžius dveji metai.', NULL, 'aktyvus');
/*!40000 ALTER TABLE `skelbimas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `skelbimu_sutapimas`
--

DROP TABLE IF EXISTS `skelbimu_sutapimas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `skelbimu_sutapimas` (
  `dinges_id` int unsigned NOT NULL,
  `rastas_id` int unsigned NOT NULL,
  `dingusio_autorius_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rasto_autorius_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pranesta_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`dinges_id`,`rastas_id`),
  KEY `idx_dingusio_autorius` (`dingusio_autorius_id`),
  KEY `idx_rasto_autorius` (`rasto_autorius_id`),
  KEY `rastas_id` (`rastas_id`),
  CONSTRAINT `skelbimu_sutapimas_ibfk_1` FOREIGN KEY (`dinges_id`) REFERENCES `skelbimas` (`skelbimas_id`) ON DELETE CASCADE,
  CONSTRAINT `skelbimu_sutapimas_ibfk_2` FOREIGN KEY (`rastas_id`) REFERENCES `skelbimas` (`skelbimas_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `skelbimu_sutapimas`
--

LOCK TABLES `skelbimu_sutapimas` WRITE;
/*!40000 ALTER TABLE `skelbimu_sutapimas` DISABLE KEYS */;
INSERT INTO `skelbimu_sutapimas` VALUES (8,9,'3d0804cef5e0044685470a3f2ab36ffb','de2cde3560412df8be3d2773e9f1a8b3','2026-12-02 21:48:56');
/*!40000 ALTER TABLE `skelbimu_sutapimas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `username` varchar(30) NOT NULL,
  `password` varchar(32) DEFAULT NULL,
  `userid` varchar(32) NOT NULL,
  `userlevel` tinyint unsigned DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `gali_skelbti` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('Administratorius','16c354b68848cdbd8f54a226a0a55b21','a2fe399900de341c39c632244eaf8483',9,'demo@ktu.lt','2026-12-02 21:44:08',1),('rimas','c2acd92812ef99acd3dcdbb746b9a434','689e5b2971577d707becb97405ede951',9,'rimas@litnet.lt','2024-07-02 20:49:33',0),('jonas','64067822105b320085d18e386f57d89a','9c5ddd54107734f7d18335a5245c286b',255,'rimas@litnet.lt','2017-05-09 17:10:37',0),('pranas','16c354b68848cdbd8f54a226a0a55b21','aa69001f0ba493bed7dddfd1cdb06591',4,'pranas@ltu.ee','2024-07-02 18:48:36',0),('kostas','1c37511487d38c3ebc4c59650ce2d65a','69986045e0925262d43addddaf76094f',5,'eeee@ll.lt','2018-02-16 16:04:35',0),('stud','c2acd92812ef99acd3dcdbb746b9a434','de2cde3560412df8be3d2773e9f1a8b3',4,'stud@ktu.lt','2026-12-02 21:48:07',1),('testadmin','b336e6a9619928537df30b2e6a237656','5452600a0bc24e9e885b5594e8822880',9,'test_admin@gmai.com','2026-12-02 21:45:27',0),('testuser','b336e6a9619928537df30b2e6a237656','3d0804cef5e0044685470a3f2ab36ffb',4,'testuser@gmail.com','2026-12-02 21:49:03',1),('testcontroller','b336e6a9619928537df30b2e6a237656','95a580aa7cecf4e538a5899d7677b182',5,'testcontroller@gmail.com','2026-12-02 21:48:44',0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `zinute`
--

DROP TABLE IF EXISTS `zinute`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `zinute` (
  `zinute_id` int unsigned NOT NULL AUTO_INCREMENT,
  `skelbimas_id` int unsigned NOT NULL,
  `siuntejas_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gavejas_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tekstas` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `issiusta_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `perskaityta_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`zinute_id`),
  KEY `idx_siuntejas` (`siuntejas_id`),
  KEY `idx_gavejas` (`gavejas_id`),
  KEY `skelbimas_id` (`skelbimas_id`),
  CONSTRAINT `zinute_ibfk_1` FOREIGN KEY (`skelbimas_id`) REFERENCES `skelbimas` (`skelbimas_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `zinute`
--

LOCK TABLES `zinute` WRITE;
/*!40000 ALTER TABLE `zinute` DISABLE KEYS */;
INSERT INTO `zinute` VALUES (1,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','labas ar su raudonu antkakliu?','2026-11-04 22:05:51',NULL),(2,3,'de2cde3560412df8be3d2773e9f1a8b3','a2fe399900de341c39c632244eaf8483','labas, taip','2026-11-04 22:06:10',NULL),(3,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw\r\ns','2026-11-26 09:29:35',NULL),(4,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:29:37',NULL),(5,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:29:39',NULL),(6,3,'de2cde3560412df8be3d2773e9f1a8b3','a2fe399900de341c39c632244eaf8483','sw','2026-11-26 09:31:19',NULL),(7,3,'de2cde3560412df8be3d2773e9f1a8b3','a2fe399900de341c39c632244eaf8483','sw','2026-11-26 09:31:21',NULL),(8,3,'de2cde3560412df8be3d2773e9f1a8b3','a2fe399900de341c39c632244eaf8483','sw','2026-11-26 09:31:22',NULL),(9,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:31:33',NULL),(10,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:31:35',NULL),(11,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:31:36',NULL),(12,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:31:38',NULL),(13,3,'a2fe399900de341c39c632244eaf8483','de2cde3560412df8be3d2773e9f1a8b3','sw','2026-11-26 09:31:39',NULL);
/*!40000 ALTER TABLE `zinute` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 21:54:12
