-- Migra una base existente de la tabla `usuarios` a `tutores` + `tutelados`.
--
--   * Conserva los ids: cada tutor y cada tutelado mantiene el mismo id que tenia en `usuarios`,
--     asi que los valores ya guardados en vinculos, tareas y partes siguen siendo validos.
--   * historial.por se reparte en por_tutor_id / por_tutelado_id segun el rol de quien lo hizo.
--   * `usuarios` NO se borra: se renombra a `usuarios_old` para que puedas comprobar y volver atras.
--
-- Hacer ANTES un respaldo (bash docker/respaldo.sh) y ejecutar como root, no como el usuario de la
-- app (que solo tiene SELECT/INSERT/UPDATE/DELETE). Mejor con docker/migrar-separar-usuarios.sh.
-- Las sentencias DDL de MySQL confirman solas: no hay ROLLBACK posible, de ahi el respaldo y las
-- comprobaciones del paso 0, que abortan antes de tocar nada.

USE claudetask;

DELIMITER //

-- 0) Comprobaciones previas: si algo no cuadra, se aborta sin haber cambiado nada
DROP PROCEDURE IF EXISTS tmp_comprobar//
CREATE PROCEDURE tmp_comprobar()
BEGIN
  IF EXISTS (SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('tutores', 'tutelados')) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya existen tutores/tutelados: la migracion ya se hizo o quedo a medias';
  END IF;
  IF EXISTS (SELECT 1 FROM usuarios WHERE rol = 'tutor' AND email IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay tutores sin email';
  END IF;
  IF EXISTS (SELECT 1 FROM usuarios WHERE rol = 'tutelado' AND alias IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay tutelados sin alias';
  END IF;
  IF EXISTS (SELECT 1 FROM vinculos v
             LEFT JOIN usuarios t ON t.id = v.tutor_id AND t.rol = 'tutor'
             LEFT JOIN usuarios a ON a.id = v.tutelado_id AND a.rol = 'tutelado'
             WHERE t.id IS NULL OR a.id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'vinculos tiene filas con un tutor que no es tutor o un tutelado que no es tutelado';
  END IF;
  IF EXISTS (SELECT 1 FROM tareas k
             LEFT JOIN usuarios a ON a.id = k.tutelado_id AND a.rol = 'tutelado'
             LEFT JOIN usuarios t ON t.id = k.creada_por AND t.rol = 'tutor'
             WHERE a.id IS NULL OR t.id IS NULL) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'tareas tiene filas con tutelado_id que no es tutelado o creada_por que no es tutor';
  END IF;
  IF EXISTS (SELECT 1 FROM partes p
             JOIN usuarios u ON u.id = p.revisada_por
             WHERE u.rol <> 'tutor') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'partes.revisada_por apunta a alguien que no es tutor';
  END IF;
END//

-- Quita todas las claves foraneas que apuntan a `usuarios` (los nombres de las FK los puso MySQL)
DROP PROCEDURE IF EXISTS tmp_quitar_fks//
CREATE PROCEDURE tmp_quitar_fks()
BEGIN
  DECLARE fin INT DEFAULT 0;
  DECLARE t VARCHAR(64);
  DECLARE c VARCHAR(64);
  DECLARE cur CURSOR FOR SELECT tabla, fk FROM tmp_fks;
  DECLARE CONTINUE HANDLER FOR NOT FOUND SET fin = 1;

  CREATE TEMPORARY TABLE tmp_fks AS
    SELECT TABLE_NAME AS tabla, CONSTRAINT_NAME AS fk
    FROM information_schema.REFERENTIAL_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME = 'usuarios';

  OPEN cur;
  bucle: LOOP
    FETCH cur INTO t, c;
    IF fin THEN LEAVE bucle; END IF;
    SET @sql = CONCAT('ALTER TABLE `', t, '` DROP FOREIGN KEY `', c, '`');
    PREPARE st FROM @sql;
    EXECUTE st;
    DEALLOCATE PREPARE st;
  END LOOP;
  CLOSE cur;
  DROP TEMPORARY TABLE tmp_fks;
END//

DELIMITER ;

CALL tmp_comprobar();

-- 1) Tablas nuevas
CREATE TABLE tutores (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  token VARCHAR(255) DEFAULT NULL,
  token_expira INT UNSIGNED DEFAULT NULL,
  confirmado TINYINT(1) NOT NULL DEFAULT 0,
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

-- 2) Copiar los datos con los mismos ids
INSERT INTO tutores (id, nombre, email, password, token, token_expira, confirmado)
  SELECT id, nombre, email, password, token, token_expira, confirmado
  FROM usuarios WHERE rol = 'tutor';

INSERT INTO tutelados (id, nombre, alias, curso, password, creado_por)
  SELECT u.id, u.nombre, u.alias, u.curso, u.password,
         CASE WHEN u.creado_por IN (SELECT id FROM tutores) THEN u.creado_por ELSE NULL END
  FROM usuarios u WHERE u.rol = 'tutelado';

-- 3) historial: repartir `por` entre las dos columnas nuevas
ALTER TABLE historial
  ADD COLUMN por_tutor_id INT UNSIGNED DEFAULT NULL AFTER accion,
  ADD COLUMN por_tutelado_id INT UNSIGNED DEFAULT NULL AFTER por_tutor_id;

UPDATE historial h
  JOIN usuarios u ON u.id = h.por
  SET h.por_tutor_id    = IF(u.rol = 'tutor', u.id, NULL),
      h.por_tutelado_id = IF(u.rol = 'tutelado', u.id, NULL);

-- 4) Quitar las FK viejas hacia `usuarios` y la columna `por`
CALL tmp_quitar_fks();
ALTER TABLE historial DROP COLUMN por;

-- 5) FK nuevas, cada una a su tabla
ALTER TABLE vinculos
  ADD FOREIGN KEY (tutor_id)    REFERENCES tutores(id)   ON DELETE CASCADE,
  ADD FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE;

ALTER TABLE tareas
  ADD FOREIGN KEY (tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE,
  ADD FOREIGN KEY (creada_por)  REFERENCES tutores(id)   ON DELETE CASCADE;

ALTER TABLE partes
  ADD FOREIGN KEY (revisada_por) REFERENCES tutores(id) ON DELETE SET NULL;

ALTER TABLE historial
  ADD FOREIGN KEY (por_tutor_id)    REFERENCES tutores(id)   ON DELETE CASCADE,
  ADD FOREIGN KEY (por_tutelado_id) REFERENCES tutelados(id) ON DELETE CASCADE;

-- 6) Limpieza. `usuarios` se conserva con otro nombre; bórrala cuando hayas comprobado que todo va bien:
--    DROP TABLE usuarios_old;
RENAME TABLE usuarios TO usuarios_old;
DROP PROCEDURE tmp_comprobar;
DROP PROCEDURE tmp_quitar_fks;

SELECT (SELECT COUNT(*) FROM tutores)   AS tutores,
       (SELECT COUNT(*) FROM tutelados) AS tutelados,
       (SELECT COUNT(*) FROM usuarios_old) AS usuarios_antes;
