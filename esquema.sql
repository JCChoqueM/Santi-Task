-- MySQL dump 10.13  Distrib 8.0.46, for Linux (x86_64)
--
-- Host: localhost    Database: schooltask
-- ------------------------------------------------------
-- Server version	8.0.46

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
-- Table structure for table `historial`
--

DROP TABLE IF EXISTS `historial`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historial` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tarea_id` int unsigned NOT NULL,
  `parte` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `accion` enum('hecha','aprobar','devolver','reabrir') COLLATE utf8mb4_unicode_ci NOT NULL,
  `por_tutor_id` int unsigned DEFAULT NULL,
  `por_tutelado_id` int unsigned DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tarea` (`tarea_id`),
  KEY `por_tutor_id` (`por_tutor_id`),
  KEY `por_tutelado_id` (`por_tutelado_id`),
  CONSTRAINT `historial_ibfk_1` FOREIGN KEY (`tarea_id`) REFERENCES `tareas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historial_ibfk_2` FOREIGN KEY (`por_tutor_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `historial_ibfk_3` FOREIGN KEY (`por_tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `intentos_login`
--

DROP TABLE IF EXISTS `intentos_login`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `intentos_login` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `clave` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intentos` int NOT NULL DEFAULT '0',
  `bloqueado_hasta` int unsigned NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `invitaciones`
--

DROP TABLE IF EXISTS `invitaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invitaciones` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tutelado_id` int unsigned NOT NULL,
  `tutor_id` int unsigned NOT NULL COMMENT 'tutor invitado: es quien debe aceptar',
  `invitado_por` int unsigned NOT NULL,
  `tipo` enum('vinculo','responsable','relevo') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'vinculo: ser tutor; responsable: pasar a ser el responsable; relevo: igual, y quien invita sale al aceptar',
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invitacion` (`tutelado_id`,`tutor_id`,`tipo`),
  KEY `idx_invitado` (`tutor_id`),
  KEY `idx_invitador` (`invitado_por`),
  CONSTRAINT `invitaciones_ibfk_1` FOREIGN KEY (`tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invitaciones_ibfk_2` FOREIGN KEY (`tutor_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invitaciones_ibfk_3` FOREIGN KEY (`invitado_por`) REFERENCES `tutores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `partes`
--

DROP TABLE IF EXISTS `partes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tarea_id` int unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `orden` int NOT NULL DEFAULT '0',
  `estado` enum('pendiente','hecha','aprobada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `comentario` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `devuelta` tinyint(1) NOT NULL DEFAULT '0',
  `revisada_por` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tarea` (`tarea_id`),
  KEY `revisada_por` (`revisada_por`),
  CONSTRAINT `partes_ibfk_1` FOREIGN KEY (`tarea_id`) REFERENCES `tareas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `partes_ibfk_2` FOREIGN KEY (`revisada_por`) REFERENCES `tutores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `personal_tareas`
--

DROP TABLE IF EXISTS `personal_partes`;
DROP TABLE IF EXISTS `personal_tareas`;
CREATE TABLE `personal_tareas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `persona_id` int unsigned NOT NULL COMMENT 'cuenta (tutores.id) dueña de la tarea',
  `materia_id` int unsigned DEFAULT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_limite` date DEFAULT NULL COMMENT 'opcional',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_personal_url` (`url`),
  KEY `idx_persona` (`persona_id`),
  KEY `idx_personal_materia` (`materia_id`),
  CONSTRAINT `personal_tareas_ibfk_1` FOREIGN KEY (`persona_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_personal_tarea_materia` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `personal_partes`
--

CREATE TABLE `personal_partes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tarea_id` int unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `orden` int NOT NULL DEFAULT '0',
  `estado` enum('pendiente','completada') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pendiente',
  `completada_en` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_personal_tarea` (`tarea_id`),
  CONSTRAINT `personal_partes_ibfk_1` FOREIGN KEY (`tarea_id`) REFERENCES `personal_tareas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `materias`
--

DROP TABLE IF EXISTS `tutelado_materias`;
DROP TABLE IF EXISTS `materias`;
CREATE TABLE `materias` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tutor_id` int unsigned DEFAULT NULL COMMENT 'NULL = materia oficial de Bolivia; con id = materia extra del tutor',
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `campo` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nivel_escolar` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` char(7) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#4f46e5',
  `es_base` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_materia_tutor` (`tutor_id`),
  CONSTRAINT `fk_materia_tutor` FOREIGN KEY (`tutor_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `tutelado_materias`
--

CREATE TABLE `tutelado_materias` (
  `tutelado_id` int unsigned NOT NULL,
  `materia_id` int unsigned NOT NULL,
  PRIMARY KEY (`tutelado_id`,`materia_id`),
  KEY `idx_tm_materia` (`materia_id`),
  CONSTRAINT `fk_tm_tutelado` FOREIGN KEY (`tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tm_materia` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `tareas`
--

DROP TABLE IF EXISTS `tareas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tareas` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tutelado_id` int unsigned NOT NULL,
  `materia_id` int unsigned DEFAULT NULL,
  `creada_por` int unsigned NOT NULL,
  `titulo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_limite` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_url` (`url`),
  KEY `idx_tutelado` (`tutelado_id`),
  KEY `idx_tarea_materia` (`materia_id`),
  KEY `creada_por` (`creada_por`),
  CONSTRAINT `tareas_ibfk_1` FOREIGN KEY (`tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tareas_ibfk_2` FOREIGN KEY (`creada_por`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tarea_materia` FOREIGN KEY (`materia_id`) REFERENCES `materias` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tutelados`
--

DROP TABLE IF EXISTS `tutelados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tutelados` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alias` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `curso` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creado_por` int unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tutelado_alias` (`alias`),
  KEY `fk_tutelado_creador` (`creado_por`),
  CONSTRAINT `fk_tutelado_creador` FOREIGN KEY (`creado_por`) REFERENCES `tutores` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `tutores`
--

DROP TABLE IF EXISTS `tutores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tutores` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `token_expira` int unsigned DEFAULT NULL,
  `confirmado` tinyint(1) NOT NULL DEFAULT '0',
  `nivel` enum('tutoria','personal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tutoria',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tutor_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vinculos`
--

DROP TABLE IF EXISTS `vinculos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vinculos` (
  `tutor_id` int unsigned NOT NULL,
  `tutelado_id` int unsigned NOT NULL,
  PRIMARY KEY (`tutor_id`,`tutelado_id`),
  KEY `tutelado_id` (`tutelado_id`),
  CONSTRAINT `vinculos_ibfk_1` FOREIGN KEY (`tutor_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vinculos_ibfk_2` FOREIGN KEY (`tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-07  9:57:14
