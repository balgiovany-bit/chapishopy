#!/usr/bin/env bash
# Restaura un respaldo hecho con scripts/respaldar.sh (docs/despliegue.md, secciones 8.1 y 8.2).
# Se corre desde la carpeta del repositorio, en un servidor ya desplegado:
#
#   ./scripts/restaurar.sh respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz
#
# REEMPLAZA LA BASE ENTERA y pide escribir RESTAURAR antes de tocar nada. En orden:
#
# 1. Comprueba el archivo: gzip íntegro, suma .sha256 si está, y que el volcado terminó.
# 2. Detiene la aplicación, el worker y el scheduler, para que nadie escriba durante la carga.
# 3. Borra la base y la crea vacía. Los permisos del usuario de la aplicación sobreviven, porque
#    MySQL los guarda por nombre de base.
# 4. Carga el respaldo y aplica las migraciones que el código tenga de más.
# 5. Vacía la caché, que puede tener datos de antes del respaldo, y levanta todo.
# 6. Verifica el inventario contra su libro de movimientos.
set -euo pipefail

cd "$(dirname "$0")/.."

archivo="${1:-}"
if [ -z "$archivo" ] || [ ! -f "$archivo" ]; then
    echo "Uso: ./scripts/restaurar.sh respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz" >&2
    exit 1
fi
if [ ! -f .env.docker ]; then
    echo "Falta .env.docker: despliegue primero (docs/despliegue.md, secciones 4 y 5)." >&2
    exit 1
fi

# CHAPISHOPY_COMPOSE solo se cambia para probar el script contra otro proyecto de Docker.
C="${CHAPISHOPY_COMPOSE:-docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml}"

echo "→ Comprobando el archivo"
gzip -t "$archivo"
if [ -f "$archivo.sha256" ]; then
    (cd "$(dirname "$archivo")" && sha256sum -c --quiet "$(basename "$archivo").sha256")
else
    echo "AVISO: no está $archivo.sha256; no se puede comprobar que el archivo llegó entero." >&2
fi
if ! gunzip -c "$archivo" | tail -n 1 | grep -q '^-- Dump completed'; then
    echo "El respaldo está incompleto: no termina en '-- Dump completed'. No se restauró nada." >&2
    exit 1
fi

echo
echo "Esto REEMPLAZA toda la base de datos de este servidor por el contenido de:"
echo "  $archivo"
read -r -p "Escriba RESTAURAR para seguir: " respuesta
if [ "$respuesta" != "RESTAURAR" ]; then
    echo "Cancelado. No se tocó nada."
    exit 1
fi

echo "→ Deteniendo la aplicación, el worker y el scheduler"
$C stop app1 app2 worker scheduler

echo "→ Base de datos y Redis"
$C up -d --wait mysql redis

echo "→ Recreando la base vacía"
$C exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot -e \
    "DROP DATABASE IF EXISTS \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"'

echo "→ Cargando el respaldo"
gunzip -c "$archivo" | $C exec -T mysql sh -c \
    'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysql -uroot --default-character-set=utf8mb4 "$MYSQL_DATABASE"'

echo "→ Migraciones que el código tenga de más"
$C run --rm app1 php artisan migrate --force

echo "→ Vaciando la caché"
$C run --rm app1 php artisan cache:clear

echo "→ Servicios"
$C up -d --remove-orphans
$C exec -T worker php artisan queue:restart || true

echo "→ Verificando el inventario"
$C exec -T app1 php artisan inventario:verificar

echo "Listo. Revise https://$(grep -E '^DOMINIO=' .env.docker | cut -d= -f2)/up"
