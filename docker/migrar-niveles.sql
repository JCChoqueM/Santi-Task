-- Niveles de cuenta: agrega `tutores.nivel` y las tablas del nivel Personal.
-- Para bases que ya existian (una instalacion nueva ya lo trae en schooltask.sql y esquema.sql).
-- Se puede ejecutar mas de una vez. Las cuentas existentes quedan como 'tutoria'.
-- Uso:  bash docker/migrar-niveles.sh   (hace respaldo antes)
USE schooltask;

-- 1) Columna nivel (MySQL 8 no tiene ADD COLUMN IF NOT EXISTS: se comprueba antes)
SET @existe := (SELECT COUNT(*) FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tutores' AND COLUMN_NAME = 'nivel');
SET @sql := IF(@existe = 0,
  "ALTER TABLE tutores ADD COLUMN nivel ENUM('tutoria','personal') NOT NULL DEFAULT 'tutoria'",
  'SELECT 1');
PREPARE paso FROM @sql;
EXECUTE paso;
DEALLOCATE PREPARE paso;

-- 2) Nivel Personal: tareas propias, sin revisor
CREATE TABLE IF NOT EXISTS personal_tareas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(255) NOT NULL,
  persona_id INT UNSIGNED NOT NULL COMMENT 'cuenta (tutores.id) dueña de la tarea',
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_limite DATE DEFAULT NULL COMMENT 'opcional',
  UNIQUE KEY uq_personal_url (url),
  KEY idx_persona (persona_id),
  FOREIGN KEY (persona_id) REFERENCES tutores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS personal_partes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tarea_id INT UNSIGNED NOT NULL,
  titulo VARCHAR(255) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  estado ENUM('pendiente','completada') NOT NULL DEFAULT 'pendiente',
  completada_en DATETIME DEFAULT NULL,
  KEY idx_personal_tarea (tarea_id),
  FOREIGN KEY (tarea_id) REFERENCES personal_tareas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
