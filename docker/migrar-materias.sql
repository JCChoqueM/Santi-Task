-- Sección de materias (currículo de Bolivia + materias extra con color personal),
-- asignación de materias a tutelados y materia opcional en tareas.
-- Para bases que ya existían (una instalación nueva ya lo trae en schooltask.sql).
-- Se puede ejecutar más de una vez de forma segura.
-- Uso: bash docker/migrar-materias.sh
USE schooltask;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS materias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT UNSIGNED DEFAULT NULL COMMENT 'NULL = materia oficial de Bolivia; con id = materia extra del tutor',
  nombre VARCHAR(100) NOT NULL,
  campo VARCHAR(80) DEFAULT NULL,
  nivel_escolar VARCHAR(60) DEFAULT NULL,
  color CHAR(7) NOT NULL DEFAULT '#4f46e5',
  es_base TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_materia_tutor (tutor_id),
  CONSTRAINT fk_materia_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tutelado_materias (
  tutelado_id INT UNSIGNED NOT NULL,
  materia_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tutelado_id, materia_id),
  KEY idx_tm_materia (materia_id),
  CONSTRAINT fk_tm_tutelado FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
  CONSTRAINT fk_tm_materia FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Columna materia_id en tareas
SET @existe_col := (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tareas' AND COLUMN_NAME = 'materia_id');
SET @sql_col := IF(@existe_col = 0,
  'ALTER TABLE tareas ADD COLUMN materia_id INT UNSIGNED DEFAULT NULL AFTER tutelado_id, ADD KEY idx_tarea_materia (materia_id), ADD CONSTRAINT fk_tarea_materia FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE paso_col FROM @sql_col;
EXECUTE paso_col;
DEALLOCATE PREPARE paso_col;

-- Columna materia_id en personal_tareas
SET @existe_pcol := (SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'personal_tareas' AND COLUMN_NAME = 'materia_id');
SET @sql_pcol := IF(@existe_pcol = 0,
  'ALTER TABLE personal_tareas ADD COLUMN materia_id INT UNSIGNED DEFAULT NULL AFTER persona_id, ADD KEY idx_personal_materia (materia_id), ADD CONSTRAINT fk_personal_tarea_materia FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE SET NULL',
  'SELECT 1');
PREPARE paso_pcol FROM @sql_pcol;
EXECUTE paso_pcol;
DEALLOCATE PREPARE paso_pcol;

-- Semilla idempotente de materias oficiales de colegios y escuelas de Bolivia
INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
SELECT NULL, v.nombre, v.campo, v.nivel_escolar, v.color, 1
FROM (
  SELECT 'Matemática' AS nombre, 'Ciencia, Tecnología y Producción' AS campo, 'Primaria y Secundaria' AS nivel_escolar, '#2563eb' AS color
  UNION ALL SELECT 'Comunicación y Lenguajes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#dc2626'
  UNION ALL SELECT 'Lengua Originaria', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#b45309'
  UNION ALL SELECT 'Lengua Extranjera (Inglés)', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#0891b2'
  UNION ALL SELECT 'Ciencias Naturales', 'Vida, Tierra y Territorio', 'Primaria', '#16a34a'
  UNION ALL SELECT 'Biología - Geografía', 'Vida, Tierra y Territorio', 'Secundaria', '#059669'
  UNION ALL SELECT 'Física', 'Vida, Tierra y Territorio', 'Secundaria', '#4f46e5'
  UNION ALL SELECT 'Química', 'Vida, Tierra y Territorio', 'Secundaria', '#7c3aed'
  UNION ALL SELECT 'Ciencias Sociales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#d97706'
  UNION ALL SELECT 'Cosmovisiones, Filosofía y Psicología', 'Cosmos y Pensamiento', 'Secundaria', '#9333ea'
  UNION ALL SELECT 'Valores, Espiritualidad y Religiones', 'Cosmos y Pensamiento', 'Primaria y Secundaria', '#ca8a04'
  UNION ALL SELECT 'Artes Plásticas y Visuales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#db2777'
  UNION ALL SELECT 'Educación Musical', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#e11d48'
  UNION ALL SELECT 'Educación Física y Deportes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#ea580c'
  UNION ALL SELECT 'Técnica Tecnológica', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#0d9488'
  UNION ALL SELECT 'Computación / Informática', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#334155'
) v
WHERE NOT EXISTS (
  SELECT 1 FROM materias m WHERE m.es_base = 1 AND m.nombre = v.nombre
);
