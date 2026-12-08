#!/bin/bash
# Agrega los niveles de cuenta (tutoria / personal) a una base existente (ver migrar-niveles.sql).
# Hace un respaldo ANTES y aborta si falla. Se puede repetir sin problema.
# Una instalacion nueva ya trae todo en schooltask.sql y no la necesita.
# Pasa SALTAR_RESPALDO=1 si ya hiciste el respaldo a mano.
# Uso, desde cualquier carpeta:  bash docker/migrar-niveles.sh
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

echo "2) Agregando niveles de cuenta..."
docker exec -i -e MYSQL_PWD="$ROOTP" "$CONT" mysql -uroot --default-character-set=utf8mb4 < docker/migrar-niveles.sql

echo
echo "Listo. Las cuentas existentes quedaron como 'tutoria'. Reinicia la aplicacion: docker restart schooltask_php"
