-- Crea la tabla `invitaciones`: vinculos y traspasos de "responsable" que el otro tutor debe aceptar.
-- Para bases que ya existian (una instalacion nueva ya la trae en esquema.sql). Se puede ejecutar mas de una vez.
-- Uso:  docker exec -i -e MYSQL_PWD="$ROOTP" claudetask_mysql mysql -uroot claudetask < docker/migrar-invitaciones.sql
CREATE TABLE IF NOT EXISTS `invitaciones` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `tutelado_id` int unsigned NOT NULL,
  `tutor_id` int unsigned NOT NULL COMMENT 'tutor invitado: es quien debe aceptar',
  `invitado_por` int unsigned NOT NULL,
  `tipo` enum('vinculo','responsable','relevo') COLLATE utf8mb4_unicode_ci NOT NULL
    COMMENT 'vinculo: ser tutor; responsable: pasar a ser el responsable; relevo: igual, y quien invita sale al aceptar',
  `creado_en` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invitacion` (`tutelado_id`,`tutor_id`,`tipo`),
  KEY `idx_invitado` (`tutor_id`),
  KEY `idx_invitador` (`invitado_por`),
  CONSTRAINT `invitaciones_ibfk_1` FOREIGN KEY (`tutelado_id`) REFERENCES `tutelados` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invitaciones_ibfk_2` FOREIGN KEY (`tutor_id`) REFERENCES `tutores` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invitaciones_ibfk_3` FOREIGN KEY (`invitado_por`) REFERENCES `tutores` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
