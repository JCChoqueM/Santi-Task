CREATE DATABASE IF NOT EXISTS claudetask
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE claudetask;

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

CREATE TABLE tareas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  url VARCHAR(255) NOT NULL,
  tutelado_id INT UNSIGNED NOT NULL,
  creada_por INT UNSIGNED NOT NULL,
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_limite DATE DEFAULT NULL,
  UNIQUE KEY uq_url (url),
  KEY idx_tutelado (tutelado_id),
  FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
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
  titulo VARCHAR(255) NOT NULL,
  descripcion TEXT,
  fecha_limite DATE DEFAULT NULL COMMENT 'opcional',
  UNIQUE KEY uq_personal_url (url),
  KEY idx_persona (persona_id),
  FOREIGN KEY (persona_id) REFERENCES tutores(id) ON DELETE CASCADE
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
