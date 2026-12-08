CREATE DATABASE IF NOT EXISTS schooltask
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE schooltask;

CREATE TABLE tutores (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  token VARCHAR(255) DEFAULT NULL,
  token_expira INT UNSIGNED DEFAULT NULL,
  confirmado TINYINT(1) NOT NULL DEFAULT 0,
  -- Nivel elegido al crear la cuenta; no cambia despues. 'docencia' se agregara mas adelante
  nivel ENUM('tutoria','personal') NOT NULL DEFAULT 'tutoria',
  UNIQUE KEY uq_tutor_email (email)
) ENGINE=InnoDB;

CREATE TABLE tutelados (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(255) NOT NULL,
  alias VARCHAR(60) NOT NULL,
  curso VARCHAR(60) DEFAULT NULL,
  password VARCHAR(255) NOT NULL,
  creado_por INT UNSIGNED DEFAULT NULL,
  UNIQUE KEY uq_tutelado_alias (alias),
  CONSTRAINT fk_tutelado_creador FOREIGN KEY (creado_por)
    REFERENCES tutores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE vinculos (
  tutor_id INT UNSIGNED NOT NULL,
  tutelado_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tutor_id, tutelado_id),
  FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE,
  FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE invitaciones (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tutelado_id INT UNSIGNED NOT NULL,
  tutor_id INT UNSIGNED NOT NULL COMMENT 'tutor invitado: es quien debe aceptar',
  invitado_por INT UNSIGNED NOT NULL,
  tipo ENUM('vinculo','responsable','relevo') NOT NULL
    COMMENT 'vinculo: ser tutor; responsable: pasar a ser el responsable; relevo: igual, y quien invita sale al aceptar',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_invitacion (tutelado_id, tutor_id, tipo),
  KEY idx_invitado (tutor_id),
  KEY idx_invitador (invitado_por),
  FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
  FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE,
  FOREIGN KEY (invitado_por) REFERENCES tutores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE materias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tutor_id INT UNSIGNED DEFAULT NULL COMMENT 'NULL = materia oficial de Bolivia; con id = materia extra del tutor',
  nombre VARCHAR(100) NOT NULL,
  campo VARCHAR(80) DEFAULT NULL,
  nivel_escolar VARCHAR(60) DEFAULT NULL,
  color CHAR(7) NOT NULL DEFAULT '#4f46e5',
  es_base TINYINT(1) NOT NULL DEFAULT 0,
  KEY idx_materia_tutor (tutor_id),
  CONSTRAINT fk_materia_tutor FOREIGN KEY (tutor_id) REFERENCES tutores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tutelado_materias (
  tutelado_id INT UNSIGNED NOT NULL,
  materia_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (tutelado_id, materia_id),
  KEY idx_tm_materia (materia_id),
  CONSTRAINT fk_tm_tutelado FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
  CONSTRAINT fk_tm_materia FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tareas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(255) NOT NULL,
  tutelado_id INT UNSIGNED NOT NULL,
  materia_id INT UNSIGNED DEFAULT NULL,
  creada_por INT UNSIGNED NOT NULL,
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_limite DATE DEFAULT NULL,
  UNIQUE KEY uq_url (url),
  KEY idx_tutelado (tutelado_id),
  KEY idx_tarea_materia (materia_id),
  FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE SET NULL,
  FOREIGN KEY (creada_por) REFERENCES tutores(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE partes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tarea_id INT UNSIGNED NOT NULL,
  titulo VARCHAR(255) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  estado ENUM('pendiente','hecha','aprobada') NOT NULL DEFAULT 'pendiente',
  comentario VARCHAR(500) NOT NULL DEFAULT '',
  devuelta TINYINT(1) NOT NULL DEFAULT 0,
  revisada_por INT UNSIGNED DEFAULT NULL,
  KEY idx_tarea (tarea_id),
  FOREIGN KEY (tarea_id) REFERENCES tareas(id) ON DELETE CASCADE,
  FOREIGN KEY (revisada_por) REFERENCES tutores(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE historial (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tarea_id INT UNSIGNED NOT NULL,
  parte VARCHAR(255) NOT NULL,
  accion ENUM('hecha','aprobar','devolver','reabrir') NOT NULL,
  -- Lo hizo un tutor o un tutelado: se rellena exactamente una de las dos columnas
  por_tutor_id INT UNSIGNED DEFAULT NULL,
  por_tutelado_id INT UNSIGNED DEFAULT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tarea (tarea_id),
  FOREIGN KEY (tarea_id) REFERENCES tareas(id) ON DELETE CASCADE,
  FOREIGN KEY (por_tutor_id) REFERENCES tutores(id) ON DELETE CASCADE,
  FOREIGN KEY (por_tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE intentos_login (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  clave VARCHAR(255) NOT NULL,
  intentos INT NOT NULL DEFAULT 0,
  bloqueado_hasta INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uq_clave (clave)
) ENGINE=InnoDB;

-- Nivel Personal: tareas propias, sin revisor (la persona las marca completadas o pendientes)
CREATE TABLE personal_tareas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(255) NOT NULL,
  persona_id INT UNSIGNED NOT NULL COMMENT 'cuenta (tutores.id) dueña de la tarea',
  materia_id INT UNSIGNED DEFAULT NULL,
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_limite DATE DEFAULT NULL COMMENT 'opcional',
  UNIQUE KEY uq_personal_url (url),
  KEY idx_persona (persona_id),
  KEY idx_personal_materia (materia_id),
  FOREIGN KEY (persona_id) REFERENCES tutores(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE personal_partes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tarea_id INT UNSIGNED NOT NULL,
  titulo VARCHAR(255) NOT NULL,
  orden INT NOT NULL DEFAULT 0,
  estado ENUM('pendiente','completada') NOT NULL DEFAULT 'pendiente',
  completada_en DATETIME DEFAULT NULL,
  KEY idx_personal_tarea (tarea_id),
  FOREIGN KEY (tarea_id) REFERENCES personal_tareas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Materias oficiales del currículo de colegios y escuelas de Bolivia (SEP)
INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base) VALUES
  (NULL, 'Matemática', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#2563eb', 1),
  (NULL, 'Comunicación y Lenguajes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#dc2626', 1),
  (NULL, 'Lengua Originaria', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#b45309', 1),
  (NULL, 'Lengua Extranjera (Inglés)', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#0891b2', 1),
  (NULL, 'Ciencias Naturales', 'Vida, Tierra y Territorio', 'Primaria', '#16a34a', 1),
  (NULL, 'Biología - Geografía', 'Vida, Tierra y Territorio', 'Secundaria', '#059669', 1),
  (NULL, 'Física', 'Vida, Tierra y Territorio', 'Secundaria', '#4f46e5', 1),
  (NULL, 'Química', 'Vida, Tierra y Territorio', 'Secundaria', '#7c3aed', 1),
  (NULL, 'Ciencias Sociales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#d97706', 1),
  (NULL, 'Cosmovisiones, Filosofía y Psicología', 'Cosmos y Pensamiento', 'Secundaria', '#9333ea', 1),
  (NULL, 'Valores, Espiritualidad y Religiones', 'Cosmos y Pensamiento', 'Primaria y Secundaria', '#ca8a04', 1),
  (NULL, 'Artes Plásticas y Visuales', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#db2777', 1),
  (NULL, 'Educación Musical', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#e11d48', 1),
  (NULL, 'Educación Física y Deportes', 'Comunidad y Sociedad', 'Primaria y Secundaria', '#ea580c', 1),
  (NULL, 'Técnica Tecnológica', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#0d9488', 1),
  (NULL, 'Computación / Informática', 'Ciencia, Tecnología y Producción', 'Primaria y Secundaria', '#334155', 1);
