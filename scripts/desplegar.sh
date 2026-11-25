#!/usr/bin/env bash
# Despliegue o actualización en la VM (docs/despliegue.md). Se corre desde la carpeta del repositorio:
#
#   ./scripts/desplegar.sh
#
# Trae los cambios, reconstruye las imágenes, aplica migraciones y reinicia los servicios.
# Se detiene ante el primer error.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.docker ]; then
    echo "Falta .env.docker: cópielo de .env.docker.example y complételo." >&2
    exit 1
fi

C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml"

echo "→ Trayendo cambios"
git pull --ff-only

echo "→ Construyendo imágenes"
$C build

echo "→ Base de datos y Redis"
$C up -d mysql redis

echo "→ Migraciones"
$C run --rm app1 php artisan migrate --force

echo "→ Servicios"
$C up -d --remove-orphans

echo "→ Reiniciando el worker para que tome el código nuevo"
$C exec -T worker php artisan queue:restart || true

echo "→ Estado"
$C ps
echo "Listo. Revise https://$(grep -E '^DOMINIO=' .env.docker | cut -d= -f2)/up"
