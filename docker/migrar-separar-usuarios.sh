#!/bin/bash
# Pasa una base existente de la tabla `usuarios` a `tutores` + `tutelados` (ver migrar-separar-usuarios.sql).
# Hace un respaldo ANTES y aborta si falla. Solo para bases creadas con el esquema antiguo;
# una instalacion nueva ya trae las tablas separadas (claudetask.sql).
# Importante: ejecutalo con tu copia ANTIGUA del codigo (la nueva de respaldo.sh busca la tabla `tutores`),
# o pasa SALTAR_RESPALDO=1 si ya hiciste el respaldo a mano.
# Uso, desde cualquier carpeta:  bash docker/migrar-separar-usuarios.sh
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || { echo ".env no encontrado" >&2; exit 1; }
CONT=${CONTENEDOR:-claudetask_mysql}
if [ -n "${ROOT_PASS:-}" ]; then
  ROOTP=$ROOT_PASS
else
  ROOTP=$(grep -a -E '^MYSQL_ROOT_PASSWORD=' .env | head -1 | cut -d= -f2-)
fi
[ -n "$ROOTP" ] || { echo "Falta MYSQL_ROOT_PASSWORD en .env" >&2; exit 1; }

if [ "${SALTAR_RESPALDO:-0}" != "1" ]; then
  echo "1) Respaldo previo..."
  bash docker/respaldo.sh
fi

echo "2) Migrando usuarios -> tutores + tutelados..."
docker exec -i -e MYSQL_PWD="$ROOTP" "$CONT" mysql -uroot --default-character-set=utf8mb4 < docker/migrar-separar-usuarios.sql

echo
echo "Listo. Comprueba la aplicacion y, cuando todo vaya bien, borra la copia antigua:"
echo "  docker exec -e MYSQL_PWD=... $CONT mysql -uroot claudetask -e 'DROP TABLE usuarios_old'"
