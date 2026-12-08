#!/bin/bash
# Datos de demostracion completos para SchoolTask:
# - Niveles: Tutoria (confirmados, sin confirmar y con token de recuperacion) y Personal (2 cuentas aisladas)
# - Tutelados, vinculos compartidos/unicos y los 3 tipos de invitacion (vinculo, responsable, relevo)
# - Materias base de Bolivia + materias extra con color personal (Tutoria y Personal)
# - Tareas y partes en todos los estados, transiciones (incl. reabrir y aprobar con comentario),
#   fechas contextuales (ayer, hoy, manana, en N dias, sin fecha) y tareas sin materia
#
# Uso, desde cualquier carpeta:
#   bash docker/datos-demo.sh             carga (o recarga) los datos de demostracion
#   bash docker/datos-demo.sh --borrar    quita solo los datos de demostracion
#
# Es seguro repetirlo: cada vez borra los datos de demostracion anteriores y los vuelve a crear
# con fechas relativas a hoy. Solo toca lo que es de demostracion:
#   - tutores cuyo correo termina en @demo.test (y todo lo que cuelga de ellos, incluidas materias extra)
#   - tutelados con alias LuciaDemo, PedroDemo, SofiaDemo, MateoDemo y ElenaDemo
# Tus datos reales no se tocan.
#
# Variables opcionales: DEMO_PASS (clave de todas las cuentas, por defecto 123123),
# CONTENEDOR (MySQL, por defecto schooltask_mysql), CONTENEDOR_PHP (por defecto schooltask_php).
set -euo pipefail
cd "$(dirname "$0")/.."

DEMO_PASS=${DEMO_PASS:-123123}
CONT=${CONTENEDOR:-schooltask_mysql}
CONT_PHP=${CONTENEDOR_PHP:-schooltask_php}

[ -f .env ] || { echo ".env no encontrado (ejecuta el script desde el proyecto)" >&2; exit 1; }
if [ -n "${ROOT_PASS:-}" ]; then
  ROOTP=$ROOT_PASS
else
  ROOTP=$(grep -a -E '^MYSQL_ROOT_PASSWORD=' .env | head -1 | cut -d= -f2-)
fi
[ -n "$ROOTP" ] || { echo "Falta MYSQL_ROOT_PASSWORD en .env" >&2; exit 1; }

mysql_run() {
  docker exec -i -e MYSQL_PWD="$ROOTP" "$CONT" mysql -uroot --default-character-set=utf8mb4 schooltask "$@"
}

docker ps --format '{{.Names}}' | grep -qx "$CONT" || { echo "El contenedor $CONT no esta encendido (docker compose up -d)" >&2; exit 1; }

# La base debe tener las 12 tablas y las columnas de la version actual
FALTAN=$(mysql_run -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='schooltask' AND table_name IN ('tutores','tutelados','vinculos','invitaciones','materias','tutelado_materias','tareas','partes','historial','intentos_login','personal_tareas','personal_partes')")
if [ "$FALTAN" != "12" ]; then
  echo "A la base le faltan tablas ($FALTAN de 12). Aplica antes las migraciones de docker/ (migrar-separar-usuarios.sh, migrar-niveles.sh, migrar-materias.sh)." >&2
  exit 1
fi
COLS=$(mysql_run -N -e "SELECT COUNT(*) FROM information_schema.columns WHERE table_schema='schooltask' AND ((table_name='tutores' AND column_name='nivel') OR (table_name='tareas' AND column_name='materia_id') OR (table_name='personal_tareas' AND column_name='materia_id'))")
if [ "$COLS" != "3" ]; then
  echo "A la base le faltan columnas de niveles o materias ($COLS de 3). Ejecuta: bash docker/migrar-niveles.sh && bash docker/migrar-materias.sh" >&2
  exit 1
fi

read -r -d '' LIMPIAR <<'SQL' || true
SET NAMES utf8mb4;
DELETE FROM intentos_login WHERE clave IN
  ('ana@demo.test','beto@demo.test','diego@demo.test','pendiente@demo.test',
   'recuperar@demo.test','carla@demo.test','bruno@demo.test',
   'luciademo','pedrodemo','sofiademo','mateodemo','elenademo');
DELETE FROM tutores WHERE email LIKE '%@demo.test';
DELETE FROM tutelados WHERE alias IN ('LuciaDemo','PedroDemo','SofiaDemo','MateoDemo','ElenaDemo');
SQL

if [ "${1:-}" = "--borrar" ]; then
  printf '%s\n' "$LIMPIAR" | mysql_run
  echo "Datos de demostracion eliminados."
  exit 0
fi

# bcrypt lo calcula PHP (MySQL no sabe): se usa el contenedor de la aplicacion
docker ps --format '{{.Names}}' | grep -qx "$CONT_PHP" || { echo "El contenedor $CONT_PHP no esta encendido (docker compose up -d)" >&2; exit 1; }
HASH=$(docker exec "$CONT_PHP" php -r 'echo password_hash($argv[1], PASSWORD_BCRYPT);' -- "$DEMO_PASS")
case "$HASH" in
  '$2y$'*) ;;
  *) echo "No se pudo generar el hash de la clave" >&2; exit 1 ;;
esac

read -r -d '' DEMO <<'SQL' || true
-- ---------------------------------------------------------------- Semilla base de Bolivia (idempotente)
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
WHERE NOT EXISTS (SELECT 1 FROM materias m WHERE m.es_base = 1 AND m.nombre = v.nombre);

-- ---------------------------------------------------------------- Cuentas (tutores y personal)
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Ana Torres', 'ana@demo.test', @hash, 1, 'tutoria');
SET @ana = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Beto Rojas', 'beto@demo.test', @hash, 1, 'tutoria');
SET @beto = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Diego Mamani', 'diego@demo.test', @hash, 1, 'tutoria');
SET @diego = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, token, token_expira, confirmado, nivel)
  VALUES ('Noelia Paredes', 'pendiente@demo.test', @hash, 'demo_confirmar_token_1234567890ab', NULL, 0, 'tutoria');
INSERT INTO tutores (nombre, email, password, token, token_expira, confirmado, nivel)
  VALUES ('Marco Mendoza', 'recuperar@demo.test', @hash, 'demo_recuperar_token_1234567890ab', UNIX_TIMESTAMP() + 3600, 1, 'tutoria');
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Carla Vega', 'carla@demo.test', @hash, 1, 'personal');
SET @carla = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Bruno Salazar', 'bruno@demo.test', @hash, 1, 'personal');
SET @bruno = LAST_INSERT_ID();

-- ---------------------------------------------------------------- Tutelados
INSERT INTO tutelados (nombre, alias, curso, password, creado_por)
  VALUES ('Lucía Pérez', 'LuciaDemo', '5.º primaria', @hash, @ana);
SET @lucia = LAST_INSERT_ID();
INSERT INTO tutelados (nombre, alias, curso, password, creado_por)
  VALUES ('Pedro Quispe', 'PedroDemo', '4.º primaria', @hash, @ana);
SET @pedro = LAST_INSERT_ID();
INSERT INTO tutelados (nombre, alias, curso, password, creado_por)
  VALUES ('Sofía Condori', 'SofiaDemo', '6.º primaria', @hash, @beto);
SET @sofia = LAST_INSERT_ID();
INSERT INTO tutelados (nombre, alias, curso, password, creado_por)
  VALUES ('Mateo Flores', 'MateoDemo', '3.º primaria', @hash, @ana);
SET @mateo = LAST_INSERT_ID();
INSERT INTO tutelados (nombre, alias, curso, password, creado_por)
  VALUES ('Elena Vargas', 'ElenaDemo', '2.º secundaria', @hash, @beto);
SET @elena = LAST_INSERT_ID();

-- ---------------------------------------------------------------- Vinculos
-- Lucia: Ana (responsable) y Beto. Pedro y Mateo: solo Ana. Sofia: solo Beto.
-- Elena: Beto (responsable) y Ana. Diego: ninguno.
INSERT INTO vinculos (tutor_id, tutelado_id) VALUES
  (@ana, @lucia), (@beto, @lucia),
  (@ana, @pedro),
  (@beto, @sofia),
  (@ana, @mateo),
  (@beto, @elena), (@ana, @elena);

-- ---------------------------------------------------------------- Invitaciones pendientes (los 3 tipos)
-- Beto recibe: vinculo (Mateo) y responsable (Lucia). Ana recibe: relevo (Elena).
INSERT INTO invitaciones (tutelado_id, tutor_id, invitado_por, tipo) VALUES
  (@mateo, @beto, @ana,  'vinculo'),
  (@lucia, @beto, @ana,  'responsable'),
  (@elena, @ana,  @beto, 'relevo');

-- ---------------------------------------------------------------- Materias base y materias extra
SET @mMat = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Matemática' LIMIT 1);
SET @mLen = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Comunicación y Lenguajes' LIMIT 1);
SET @mIng = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Lengua Extranjera (Inglés)' LIMIT 1);
SET @mNat = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Ciencias Naturales' LIMIT 1);
SET @mBio = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Biología - Geografía' LIMIT 1);
SET @mFis = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Física' LIMIT 1);
SET @mQui = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Química' LIMIT 1);
SET @mSoc = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Ciencias Sociales' LIMIT 1);
SET @mTec = (SELECT id FROM materias WHERE es_base = 1 AND nombre = 'Técnica Tecnológica' LIMIT 1);

INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@ana, 'Robótica', 'Materia extra', 'Extra / Personal', '#0d9488', 0);
SET @mAnaRob = LAST_INSERT_ID();
INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@ana, 'Aymara práctico', 'Materia extra', 'Primaria y Secundaria', '#ea580c', 0);
SET @mAnaAym = LAST_INSERT_ID();

INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@beto, 'Ajedrez escolar', 'Materia extra', 'Extra / Personal', '#7c3aed', 0);
SET @mBetoAje = LAST_INSERT_ID();

INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@carla, 'Inglés conversacional', 'Materia extra', 'Extra / Personal', '#0891b2', 0);
SET @mCarlaIng = LAST_INSERT_ID();
INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@carla, 'Gimnasio y salud', 'Materia extra', 'Extra / Personal', '#16a34a', 0);
SET @mCarlaGim = LAST_INSERT_ID();

INSERT INTO materias (tutor_id, nombre, campo, nivel_escolar, color, es_base)
  VALUES (@bruno, 'Finanzas personales', 'Materia extra', 'Extra / Personal', '#ca8a04', 0);
SET @mBrunoFin = LAST_INSERT_ID();

-- MateoDemo queda sin materias asignadas intencionalmente
INSERT IGNORE INTO tutelado_materias (tutelado_id, materia_id)
SELECT t_id, m_id FROM (
  SELECT @lucia AS t_id, @mMat AS m_id UNION ALL SELECT @lucia, @mLen UNION ALL SELECT @lucia, @mNat UNION ALL SELECT @lucia, @mAnaRob UNION ALL
  SELECT @pedro, @mMat UNION ALL SELECT @pedro, @mSoc UNION ALL SELECT @pedro, @mTec UNION ALL
  SELECT @sofia, @mLen UNION ALL SELECT @sofia, @mBetoAje UNION ALL
  SELECT @elena, @mFis UNION ALL SELECT @elena, @mQui UNION ALL SELECT @elena, @mBio UNION ALL SELECT @elena, @mAnaAym
) x WHERE m_id IS NOT NULL;

-- ================================================================ Tareas de Lucia (compartida Ana y Beto)
-- A) Completa con fecha pasada (-4 d): todas aprobadas (una con comentario positivo), NO aparece vencida
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-A-', UUID())), @lucia, @mMat, @ana, 'Fracciones: ejercicios 1 al 20',
          'Resuelve los ejercicios del cuaderno y revisa tus resultados con la calculadora.',
          DATE_ADD(CURDATE(), INTERVAL -4 DAY));
SET @tA = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tA, 'Ejercicios 1 al 7',   0, 'aprobada', '', 0, @ana),
  (@tA, 'Ejercicios 8 al 14',  1, 'aprobada', 'Excelente procedimiento en cada fracción.', 0, @ana),
  (@tA, 'Ejercicios 15 al 20', 2, 'aprobada', '', 0, @beto);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tA, 'Ejercicios 1 al 7',   'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (@tA, 'Ejercicios 1 al 7',   'aprobar', @ana,  NULL,   DATE_SUB(NOW(), INTERVAL 8 DAY)),
  (@tA, 'Ejercicios 8 al 14',  'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 7 DAY)),
  (@tA, 'Ejercicios 8 al 14',  'aprobar', @ana,  NULL,   DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (@tA, 'Ejercicios 15 al 20', 'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (@tA, 'Ejercicios 15 al 20', 'aprobar', @beto, NULL,   DATE_SUB(NOW(), INTERVAL 5 DAY));

-- B) En revision (+3 d): una aprobada, dos hechas (probar aprobar/devolver o «Cancelar entrega») y una pendiente
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-B-', UUID())), @lucia, @mNat, @ana, 'Informe de ciencias: el ciclo del agua',
          'Un informe de una hoja con dibujo. Usa el libro, páginas 42 a 47.',
          DATE_ADD(CURDATE(), INTERVAL 3 DAY));
SET @tB = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tB, 'Leer las páginas 42 a 47',   0, 'aprobada', '', 0, @ana),
  (@tB, 'Hacer el dibujo del ciclo',  1, 'hecha',    '', 0, NULL),
  (@tB, 'Escribir el resumen',        2, 'hecha',    '', 0, NULL),
  (@tB, 'Pasar el informe en limpio', 3, 'pendiente','', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tB, 'Leer las páginas 42 a 47',  'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tB, 'Leer las páginas 42 a 47',  'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tB, 'Hacer el dibujo del ciclo', 'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@tB, 'Escribir el resumen',       'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- C) Vencida (-2 d), con una parte devuelta con comentario
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-C-', UUID())), @lucia, @mLen, @ana, 'Lectura: capítulo 5 de «El principito»',
          'Lee el capítulo y cuenta con tus palabras qué pasa.',
          DATE_ADD(CURDATE(), INTERVAL -2 DAY));
SET @tC = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tC, 'Leer el capítulo',                    0, 'aprobada',  '', 0, @ana),
  (@tC, 'Escribir el resumen',                 1, 'pendiente', 'Falta contar el final. Vuelve a escribirlo en cuatro líneas.', 1, @ana),
  (@tC, 'Dibujar a tu personaje favorito',     2, 'pendiente', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tC, 'Leer el capítulo',    'hecha',    NULL, @lucia, DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (@tC, 'Leer el capítulo',    'aprobar',  @ana, NULL,   DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (@tC, 'Escribir el resumen', 'hecha',    NULL, @lucia, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tC, 'Escribir el resumen', 'devolver', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY));

-- G) Materia extra de Ana (Robotica), vence HOY, con una parte reabierta (accion reabrir)
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-G-', UUID())), @lucia, @mAnaRob, @ana, 'Armado del seguidor de línea',
          'Revisa el sensor infrarrojo antes de la prueba final.',
          CURDATE());
SET @tG = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tG, 'Conectar los sensores',   0, 'aprobada',  '', 0, @beto),
  (@tG, 'Calibrar la velocidad',   1, 'pendiente', '', 1, @ana),
  (@tG, 'Grabar video de prueba',  2, 'hecha',     '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tG, 'Conectar los sensores',  'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tG, 'Conectar los sensores',  'aprobar', @beto, NULL,   DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tG, 'Calibrar la velocidad',  'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tG, 'Calibrar la velocidad',  'aprobar', @ana,  NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@tG, 'Calibrar la velocidad',  'reabrir', @ana,  NULL,   DATE_SUB(NOW(), INTERVAL 4 HOUR)),
  (@tG, 'Grabar video de prueba', 'hecha',   NULL,  @lucia, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- H) Sin materia y sin fecha limite, creada por Beto para Lucia (Ana tambien la ve)
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-H-', UUID())), @lucia, NULL, @beto, 'Ordenar el escritorio y mochila',
          'Actividad general sin materia ni fecha límite.',
          NULL);
SET @tH = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tH, 'Revisar útiles y colores', 0, 'pendiente', '', 0, NULL),
  (@tH, 'Forrar el cuaderno nuevo', 1, 'pendiente', '', 0, NULL);

-- ================================================================ Tareas de Pedro (solo Ana)
-- D) Nueva (+7 d): todo pendiente (probar «Ya lo hice» y «Marcar todo como hecho»)
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-D-', UUID())), @pedro, @mSoc, @ana, 'Mapa de América del Sur',
          'Colorea los países y escribe sus capitales.',
          DATE_ADD(CURDATE(), INTERVAL 7 DAY));
SET @tD = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tD, 'Dibujar el contorno',    0, 'pendiente', '', 0, NULL),
  (@tD, 'Colorear los países',    1, 'pendiente', '', 0, NULL),
  (@tD, 'Escribir las capitales', 2, 'pendiente', '', 0, NULL);

-- E) Vence manana (+1 d), todo hecho por el alumno (probar «Completar todo»)
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-E-', UUID())), @pedro, @mMat, @ana, 'Tabla del 7',
          'Aprende la tabla y repásala en voz alta.',
          DATE_ADD(CURDATE(), INTERVAL 1 DAY));
SET @tE = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tE, 'Copiar la tabla',    0, 'hecha', '', 0, NULL),
  (@tE, 'Decirla de memoria', 1, 'hecha', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tE, 'Copiar la tabla',    'hecha', NULL, @pedro, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
  (@tE, 'Decirla de memoria', 'hecha', NULL, @pedro, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- I) Vencio ayer (-1 d), sin materia y sin descripcion, 1 sola parte devuelta
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-I-', UUID())), @pedro, NULL, @ana, 'Firmar la nota de excursión',
          '',
          DATE_ADD(CURDATE(), INTERVAL -1 DAY));
SET @tI = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tI, 'Entregar talón firmado', 0, 'pendiente', 'Falta la firma al pie de la hoja.', 1, @ana);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tI, 'Entregar talón firmado', 'hecha',    NULL, @pedro, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tI, 'Entregar talón firmado', 'devolver', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ================================================================ Tareas de Sofia (solo Beto: aislamiento)
-- F) En curso (+5 d), materia base
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-F-', UUID())), @sofia, @mLen, @beto, 'Ensayo: mi animal favorito',
          'Dos párrafos: cómo es y por qué te gusta.',
          DATE_ADD(CURDATE(), INTERVAL 5 DAY));
SET @tF = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tF, 'Escribir el primer párrafo',  0, 'pendiente', '', 0, NULL),
  (@tF, 'Escribir el segundo párrafo', 1, 'pendiente', '', 0, NULL);

-- J) En 2 dias (+2 d), materia extra privada de Beto (Ajedrez escolar)
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-J-', UUID())), @sofia, @mBetoAje, @beto, 'Apertura italiana: 3 variantes',
          'Practica las jugadas iniciales en el tablero.',
          DATE_ADD(CURDATE(), INTERVAL 2 DAY));
SET @tJ = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tJ, 'Practicar variante clásica',  0, 'hecha',     '', 0, NULL),
  (@tJ, 'Resolver 5 problemas de mate', 1, 'pendiente', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tJ, 'Practicar variante clásica', 'hecha', NULL, @sofia, DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- ================================================================ Tareas de Elena (secundaria, compartida Beto y Ana)
-- K) 5 partes en todos los estados (+4 d), materia Fisica
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-K-', UUID())), @elena, @mFis, @beto, 'Movimiento rectilíneo uniforme',
          'Resuelve la guía de cinemática con gráficos de posición vs. tiempo.',
          DATE_ADD(CURDATE(), INTERVAL 4 DAY));
SET @tK = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tK, 'Leer teoría del capítulo 2',   0, 'aprobada',  '', 0, @beto),
  (@tK, 'Resolver ejercicios 1 al 4',   1, 'aprobada',  '', 0, @ana),
  (@tK, 'Graficar velocidad vs. tiempo',2, 'hecha',     '', 0, NULL),
  (@tK, 'Corregir unidades del punto 5',3, 'pendiente', 'Convierte km/h a m/s antes de dividir.', 1, @beto),
  (@tK, 'Redactar conclusiones',        4, 'pendiente', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tK, 'Leer teoría del capítulo 2',    'hecha',    NULL,  @elena, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tK, 'Leer teoría del capítulo 2',    'aprobar',  @beto, NULL,   DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tK, 'Resolver ejercicios 1 al 4',    'hecha',    NULL,  @elena, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tK, 'Resolver ejercicios 1 al 4',    'aprobar',  @ana,  NULL,   DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tK, 'Corregir unidades del punto 5', 'hecha',    NULL,  @elena, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tK, 'Corregir unidades del punto 5', 'devolver', @beto, NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@tK, 'Graficar velocidad vs. tiempo', 'hecha',    NULL,  @elena, DATE_SUB(NOW(), INTERVAL 30 MINUTE));

-- L) Completa de secundaria (+6 d), materia Quimica, sin descripcion
INSERT INTO tareas (url, tutelado_id, materia_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-L-', UUID())), @elena, @mQui, @ana, 'Tabla de valencias y óxidos',
          '',
          DATE_ADD(CURDATE(), INTERVAL 6 DAY));
SET @tL = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tL, 'Repasar metales y no metales', 0, 'aprobada', '', 0, @ana),
  (@tL, 'Nombrar 10 óxidos básicos',     1, 'aprobada', '', 0, @ana);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tL, 'Repasar metales y no metales', 'hecha',   NULL, @elena, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tL, 'Repasar metales y no metales', 'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tL, 'Nombrar 10 óxidos básicos',    'hecha',   NULL, @elena, DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@tL, 'Nombrar 10 óxidos básicos',    'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ================================================================ Nivel Personal: Carla
-- P1) En curso (+4 d), materia base Ingles
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P1-', UUID())), @carla, @mIng, 'Preparar el examen de inglés',
          'Examen del viernes: unidades 5 y 6.',
          DATE_ADD(CURDATE(), INTERVAL 4 DAY));
SET @p1 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p1, 'Repasar el vocabulario',    0, 'completada', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@p1, 'Hacer los ejercicios',      1, 'completada', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@p1, 'Practicar la conversación', 2, 'pendiente',  NULL);

-- P2) Vencida ayer (-1 d), sin materia
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P2-', UUID())), @carla, NULL, 'Comprar materiales para el taller',
          'Antes de que empiece el taller.',
          DATE_ADD(CURDATE(), INTERVAL -1 DAY));
SET @p2 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p2, 'Hacer la lista',   0, 'pendiente', NULL),
  (@p2, 'Ir a la librería', 1, 'pendiente', NULL);

-- P3) Vence HOY, materia extra de Carla (Ingles conversacional)
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P3-', UUID())), @carla, @mCarlaIng, 'Sesión de speaking 30 min',
          'Practicar preguntas frecuentes con audio.',
          CURDATE());
SET @p3 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p3, 'Escuchar el diálogo', 0, 'completada', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
  (@p3, 'Grabar respuestas',   1, 'pendiente',  NULL);

-- P4) Sin fecha limite (nunca vencida), materia extra de Carla (Gimnasio y salud), sin descripcion
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P4-', UUID())), @carla, @mCarlaGim, 'Rutina semanal de movilidad',
          '',
          NULL);
SET @p4 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p4, 'Estiramiento de espalda', 0, 'pendiente', NULL),
  (@p4, 'Caminata de 30 minutos',  1, 'pendiente', NULL),
  (@p4, 'Hidratación diaria',      2, 'pendiente', NULL);

-- P5) Completada con fecha pasada (-5 d): NO sale vencida y aparece en el chip «Completadas»
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P5-', UUID())), @carla, @mCarlaIng, 'Resumen de phrasal verbs',
          'Tarjetas de repaso terminadas.',
          DATE_ADD(CURDATE(), INTERVAL -5 DAY));
SET @p5 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p5, 'Listar 20 verbos',   0, 'completada', DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (@p5, 'Escribir ejemplos',  1, 'completada', DATE_SUB(NOW(), INTERVAL 5 DAY));

-- ================================================================ Nivel Personal: Bruno (aislamiento)
-- P6) Tarea privada de Bruno con su materia extra (Carla no ve nada de Bruno)
INSERT INTO personal_tareas (url, persona_id, materia_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P6-', UUID())), @bruno, @mBrunoFin, 'Presupuesto mensual de casa',
          'Tarea privada de Bruno para probar aislamiento en nivel Personal.',
          DATE_ADD(CURDATE(), INTERVAL 2 DAY));
SET @p6 = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@p6, 'Registrar ingresos', 0, 'completada', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@p6, 'Revisar gastos fijos', 1, 'pendiente', NULL);
SQL

{
  printf '%s\n' "$LIMPIAR"
  printf "SET @hash = '%s';\n" "$HASH"
  printf '%s\n' "$DEMO"
} | mysql_run

echo
echo "Datos de demostracion cargados. Clave de todas las cuentas: $DEMO_PASS"
echo
echo "  Entrada (login)          Rol / Estado     Que probar"
echo "  ana@demo.test            Tutor            Responsable de Lucia, Pedro y Mateo; comparte a Elena."
echo "                                            Materias extra (Robotica, Aymara), tareas en todos los estados,"
echo "                                            sin materia/sin fecha y 1 invitacion de relevo recibida"
echo "  beto@demo.test           Tutor            Responsable de Sofia y Elena; co-tutor de Lucia; materia extra"
echo "                                            propia (Ajedrez escolar); 2 invitaciones recibidas (vinculo,"
echo "                                            responsable) y 1 relevo enviado (para cancelar)"
echo "  diego@demo.test          Tutor            Sin vinculos ni tareas: aislamiento y estado vacio"
echo "  pendiente@demo.test      Sin confirmar    Rechazo en login y /confirmar?token=demo_confirmar_token_1234567890ab"
echo "  recuperar@demo.test      Recuperacion     /reestablecer?token=demo_recuperar_token_1234567890ab (vigente 1h)"
echo "  carla@demo.test          Personal         5 tareas (hoy, vencida, sin fecha, sin materia, completa) + 2 extras"
echo "  bruno@demo.test          Personal         1 tarea + materia extra propia (aislamiento frente a Carla)"
echo "  LuciaDemo                Tutelado         Completa, en revision (Cancelar entrega), vencida devuelta,"
echo "                                            vence hoy con parte reabierta y tarea sin materia/sin fecha"
echo "  PedroDemo                Tutelado         Nueva sin empezar, todo hecho (Completar todo) y vencida ayer"
echo "  SofiaDemo                Tutelado         Solo Beto (aislamiento frente a Ana) y materia extra de Beto"
echo "  MateoDemo                Tutelado         Sin materias asignadas ni tareas (estado vacio y aviso al crear)"
echo "  ElenaDemo                Tutelado         Secundaria (5 partes en todos los estados + completa)"
echo
mysql_run -t -e "
SELECT 'cuentas demo (tutores)' AS dato, COUNT(*) AS total FROM tutores WHERE email LIKE '%@demo.test'
UNION ALL SELECT 'tutelados demo', COUNT(*) FROM tutelados WHERE alias LIKE '%Demo'
UNION ALL SELECT 'materias extra demo', COUNT(*) FROM materias m JOIN tutores u ON u.id=m.tutor_id WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'tareas de tutoria', COUNT(*) FROM tareas t JOIN tutores u ON u.id=t.creada_por WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'partes de tutoria', COUNT(*) FROM partes p JOIN tareas t ON t.id=p.tarea_id JOIN tutores u ON u.id=t.creada_por WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'invitaciones pendientes', COUNT(*) FROM invitaciones i JOIN tutores u ON u.id=i.invitado_por WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'tareas personales', COUNT(*) FROM personal_tareas p JOIN tutores u ON u.id=p.persona_id WHERE u.email LIKE '%@demo.test';"
echo
echo "Para quitar todo:  bash docker/datos-demo.sh --borrar"
