#!/bin/bash
# Agrega la sección de materias (currículo de Bolivia y materias extra), la relación con tutelados
# y la materia en tareas a una base existente (ver migrar-materias.sql).
# Hace un respaldo ANTES y aborta si falla. Se puede repetir sin problema.
# Uso, desde cualquier carpeta:  bash docker/migrar-materias.sh
set -euo pipefail
cd "$(dirname "$0")/.."

[ -f .env ] || { echo ".env no encontrado" >&2; exit 1; }
CONT=${CONTENEDOR:-schooltask_mysql}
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

echo "2) Agregando tablas y materias de Bolivia..."
docker exec -i -e MYSQL_PWD="$ROOTP" "$CONT" mysql -uroot --default-character-set=utf8mb4 < docker/migrar-materias.sql

echo
echo "Listo. Reinicia la aplicación si es necesario: docker restart schooltask_php"
