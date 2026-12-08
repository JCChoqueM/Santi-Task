#!/bin/bash
# Datos de demostracion para ClaudeTask: cuentas, tutelados, tareas en todos los estados,
# invitaciones pendientes e historial, listos para mostrar el funcionamiento.
#
# Uso, desde cualquier carpeta (copialo a docker/datos-demo.sh):
#   bash docker/datos-demo.sh             carga (o recarga) los datos de demostracion
#   bash docker/datos-demo.sh --borrar    quita solo los datos de demostracion
#
# Es seguro repetirlo: cada vez borra los datos de demostracion anteriores y los vuelve a crear
# con fechas relativas a hoy. Solo toca lo que es de demostracion:
#   - tutores cuyo correo termina en @demo.test (y todo lo que cuelga de ellos)
#   - tutelados con alias LuciaDemo, PedroDemo, SofiaDemo y MateoDemo
# Tus datos reales no se tocan.
#
# Variables opcionales: DEMO_PASS (clave de todas las cuentas, por defecto 123123),
# CONTENEDOR (MySQL, por defecto claudetask_mysql), CONTENEDOR_PHP (por defecto claudetask_php).
set -euo pipefail
cd "$(dirname "$0")/.."

DEMO_PASS=${DEMO_PASS:-123123}
CONT=${CONTENEDOR:-claudetask_mysql}
CONT_PHP=${CONTENEDOR_PHP:-claudetask_php}

[ -f .env ] || { echo ".env no encontrado (ejecuta el script desde el proyecto)" >&2; exit 1; }
if [ -n "${ROOT_PASS:-}" ]; then
  ROOTP=$ROOT_PASS
else
  ROOTP=$(grep -a -E '^MYSQL_ROOT_PASSWORD=' .env | head -1 | cut -d= -f2-)
fi
[ -n "$ROOTP" ] || { echo "Falta MYSQL_ROOT_PASSWORD en .env" >&2; exit 1; }

mysql_run() {
  docker exec -i -e MYSQL_PWD="$ROOTP" "$CONT" mysql -uroot --default-character-set=utf8mb4 claudetask "$@"
}

docker ps --format '{{.Names}}' | grep -qx "$CONT" || { echo "El contenedor $CONT no esta encendido (docker compose up -d)" >&2; exit 1; }

# La base debe tener las tablas de la version actual
FALTAN=$(mysql_run -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='claudetask' AND table_name IN ('tutores','tutelados','vinculos','invitaciones','tareas','partes','historial','intentos_login','personal_tareas','personal_partes')")
if [ "$FALTAN" != "10" ]; then
  echo "A la base le faltan tablas ($FALTAN de 10). Aplica antes las migraciones de docker/ (migrar-separar-usuarios.sh, migrar-niveles.sh)." >&2
  exit 1
fi

read -r -d '' LIMPIAR <<'SQL' || true
SET NAMES utf8mb4;
DELETE FROM intentos_login WHERE clave IN
  ('ana@demo.test','beto@demo.test','diego@demo.test','carla@demo.test',
   'luciademo','pedrodemo','sofiademo','mateodemo');
DELETE FROM tutores WHERE email LIKE '%@demo.test';
DELETE FROM tutelados WHERE alias IN ('LuciaDemo','PedroDemo','SofiaDemo','MateoDemo');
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
-- ---------------------------------------------------------------- Cuentas de tutores
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Ana Torres', 'ana@demo.test', @hash, 1, 'tutoria');
SET @ana = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Beto Rojas', 'beto@demo.test', @hash, 1, 'tutoria');
SET @beto = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Diego Mamani', 'diego@demo.test', @hash, 1, 'tutoria');
SET @diego = LAST_INSERT_ID();
INSERT INTO tutores (nombre, email, password, confirmado, nivel)
  VALUES ('Carla Vega', 'carla@demo.test', @hash, 1, 'personal');
SET @carla = LAST_INSERT_ID();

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

-- ---------------------------------------------------------------- Vinculos
-- Lucia: Ana (responsable) y Beto. Pedro y Mateo: Ana. Sofia: Beto. Diego: nadie.
INSERT INTO vinculos (tutor_id, tutelado_id) VALUES
  (@ana, @lucia), (@beto, @lucia), (@ana, @pedro), (@beto, @sofia), (@ana, @mateo);

-- ---------------------------------------------------------------- Invitaciones pendientes (para Beto)
INSERT INTO invitaciones (tutelado_id, tutor_id, invitado_por, tipo) VALUES
  (@mateo, @beto, @ana, 'vinculo'),
  (@lucia, @beto, @ana, 'responsable');

-- ================================================================ Tareas de Lucia
-- A) Completa: las 3 partes aprobadas
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-A-', UUID())), @lucia, @ana, 'Fracciones: ejercicios 1 al 20',
          'Resuelve los ejercicios del cuaderno y revisa tus resultados con la calculadora.',
          DATE_ADD(CURDATE(), INTERVAL -4 DAY));
SET @tA = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tA, 'Ejercicios 1 al 7',   0, 'aprobada', '', 0, @ana),
  (@tA, 'Ejercicios 8 al 14',  1, 'aprobada', '', 0, @ana),
  (@tA, 'Ejercicios 15 al 20', 2, 'aprobada', '', 0, @ana);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tA, 'Ejercicios 1 al 7',   'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 9 DAY)),
  (@tA, 'Ejercicios 1 al 7',   'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 8 DAY)),
  (@tA, 'Ejercicios 8 al 14',  'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 7 DAY)),
  (@tA, 'Ejercicios 8 al 14',  'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 6 DAY)),
  (@tA, 'Ejercicios 15 al 20', 'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (@tA, 'Ejercicios 15 al 20', 'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 5 DAY));

-- B) En revision: una aprobada, dos hechas (por revisar) y una pendiente
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-B-', UUID())), @lucia, @ana, 'Informe de ciencias: el ciclo del agua',
          'Un informe de una hoja con dibujo. Usa el libro, páginas 42 a 47.',
          DATE_ADD(CURDATE(), INTERVAL 3 DAY));
SET @tB = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tB, 'Leer las páginas 42 a 47', 0, 'aprobada', '', 0, @ana),
  (@tB, 'Hacer el dibujo del ciclo', 1, 'hecha',   '', 0, NULL),
  (@tB, 'Escribir el resumen',       2, 'hecha',   '', 0, NULL),
  (@tB, 'Pasar el informe en limpio',3, 'pendiente','', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tB, 'Leer las páginas 42 a 47', 'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tB, 'Leer las páginas 42 a 47', 'aprobar', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tB, 'Hacer el dibujo del ciclo','hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@tB, 'Escribir el resumen',      'hecha',   NULL, @lucia, DATE_SUB(NOW(), INTERVAL 2 HOUR));

-- C) Vencida, con una parte devuelta con comentario
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-C-', UUID())), @lucia, @ana, 'Lectura: capítulo 5 de «El principito»',
          'Lee el capítulo y cuenta con tus palabras qué pasa.',
          DATE_ADD(CURDATE(), INTERVAL -2 DAY));
SET @tC = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tC, 'Leer el capítulo', 0, 'aprobada', '', 0, @ana),
  (@tC, 'Escribir el resumen', 1, 'pendiente', 'Falta contar el final. Vuelve a escribirlo en cuatro líneas.', 1, @ana),
  (@tC, 'Dibujar a tu personaje favorito', 2, 'pendiente', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tC, 'Leer el capítulo',     'hecha',    NULL, @lucia, DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (@tC, 'Leer el capítulo',     'aprobar',  @ana, NULL,   DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (@tC, 'Escribir el resumen',  'hecha',    NULL, @lucia, DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (@tC, 'Escribir el resumen',  'devolver', @ana, NULL,   DATE_SUB(NOW(), INTERVAL 1 DAY));

-- ================================================================ Tareas de Pedro
-- D) Nueva: todo pendiente (el alumno puede marcar «Ya lo hice»)
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-D-', UUID())), @pedro, @ana, 'Mapa de América del Sur',
          'Colorea los países y escribe sus capitales.',
          DATE_ADD(CURDATE(), INTERVAL 7 DAY));
SET @tD = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tD, 'Dibujar el contorno',     0, 'pendiente', '', 0, NULL),
  (@tD, 'Colorear los países',     1, 'pendiente', '', 0, NULL),
  (@tD, 'Escribir las capitales',  2, 'pendiente', '', 0, NULL);

-- E) Todo hecho por el alumno: sirve para mostrar «Completado» (aprobar todo de una vez)
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-E-', UUID())), @pedro, @ana, 'Tabla del 7',
          'Aprende la tabla y repásala en voz alta.',
          DATE_ADD(CURDATE(), INTERVAL 1 DAY));
SET @tE = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tE, 'Copiar la tabla', 0, 'hecha', '', 0, NULL),
  (@tE, 'Decirla de memoria', 1, 'hecha', '', 0, NULL);
INSERT INTO historial (tarea_id, parte, accion, por_tutor_id, por_tutelado_id, creado_en) VALUES
  (@tE, 'Copiar la tabla',     'hecha', NULL, @pedro, DATE_SUB(NOW(), INTERVAL 5 HOUR)),
  (@tE, 'Decirla de memoria',  'hecha', NULL, @pedro, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- ================================================================ Tarea de Sofia (solo Beto)
-- Ana no la ve: sirve para mostrar el aislamiento por vinculo
INSERT INTO tareas (url, tutelado_id, creada_por, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-F-', UUID())), @sofia, @beto, 'Ensayo: mi animal favorito',
          'Dos párrafos: cómo es y por qué te gusta.',
          DATE_ADD(CURDATE(), INTERVAL 5 DAY));
SET @tF = LAST_INSERT_ID();
INSERT INTO partes (tarea_id, titulo, orden, estado, comentario, devuelta, revisada_por) VALUES
  (@tF, 'Escribir el primer párrafo', 0, 'pendiente', '', 0, NULL),
  (@tF, 'Escribir el segundo párrafo', 1, 'pendiente', '', 0, NULL);

-- ================================================================ Nivel Personal (Carla)
INSERT INTO personal_tareas (url, persona_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P1-', UUID())), @carla, 'Preparar el examen de inglés',
          'Examen del viernes: unidades 5 y 6.',
          DATE_ADD(CURDATE(), INTERVAL 4 DAY));
SET @pA = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@pA, 'Repasar el vocabulario',  0, 'completada', DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (@pA, 'Hacer los ejercicios',    1, 'completada', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (@pA, 'Practicar la conversación', 2, 'pendiente', NULL);
INSERT INTO personal_tareas (url, persona_id, titulo, descripcion, fecha_limite)
  VALUES (MD5(CONCAT('demo-P2-', UUID())), @carla, 'Comprar materiales para el taller',
          'Antes de que empiece el taller.',
          DATE_ADD(CURDATE(), INTERVAL -1 DAY));
SET @pB = LAST_INSERT_ID();
INSERT INTO personal_partes (tarea_id, titulo, orden, estado, completada_en) VALUES
  (@pB, 'Hacer la lista',      0, 'pendiente', NULL),
  (@pB, 'Ir a la librería',    1, 'pendiente', NULL);
SQL

{
  printf '%s\n' "$LIMPIAR"
  printf "SET @hash = '%s';\n" "$HASH"
  printf '%s\n' "$DEMO"
} | mysql_run

echo
echo "Datos de demostracion cargados. Clave de todas las cuentas: $DEMO_PASS"
echo
echo "  Entrada (login)          Rol           Que mostrar"
echo "  ana@demo.test            Tutor         Responsable de Lucia, Pedro y Mateo. Tiene tareas por revisar,"
echo "                                         una vencida con parte devuelta y una completa"
echo "  beto@demo.test           Tutor         Comparte a Lucia con Ana, tiene a Sofia, y tiene 2 invitaciones"
echo "                                         pendientes (vincular a Mateo, ser responsable de Lucia)"
echo "  diego@demo.test          Tutor         Sin vinculos: no ve ningun tutelado ni tarea"
echo "  carla@demo.test          Personal      Dos tareas propias, una vencida"
echo "  LuciaDemo                Tutelado      Tareas: completa, en revision, vencida con parte devuelta"
echo "  PedroDemo                Tutelado      Tarea nueva sin empezar, y otra con todo hecho"
echo "  SofiaDemo / MateoDemo    Tutelado      Sofia es solo de Beto; Mateo aun no tiene tareas"
echo
mysql_run -t -e "
SELECT 'tutores demo' AS dato, COUNT(*) AS total FROM tutores WHERE email LIKE '%@demo.test'
UNION ALL SELECT 'tutelados demo', COUNT(*) FROM tutelados WHERE alias LIKE '%Demo'
UNION ALL SELECT 'tareas de tutoria', COUNT(*) FROM tareas t JOIN tutores u ON u.id=t.creada_por WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'invitaciones pendientes', COUNT(*) FROM invitaciones i JOIN tutores u ON u.id=i.invitado_por WHERE u.email LIKE '%@demo.test'
UNION ALL SELECT 'tareas personales', COUNT(*) FROM personal_tareas p JOIN tutores u ON u.id=p.persona_id WHERE u.email LIKE '%@demo.test';"
echo
echo "Para quitar todo:  bash docker/datos-demo.sh --borrar"
