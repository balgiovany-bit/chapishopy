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

# Nada en este script ni en las imágenes fija una arquitectura: en la VM de Oracle (Ampere)
# todo se construye y corre como arm64. Se muestra solo para dejarlo en el registro.
echo "→ Arquitectura: $(uname -m)"

# Las imágenes de Ubuntu de Oracle traen iptables restrictivo. Si faltan las reglas que abren
# 80 y 443 (docs/despliegue.md, sección 2, paso 4), se avisa; no se detiene el despliegue.
if command -v iptables >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    for puerto in 80 443; do
        if ! sudo -n iptables -C INPUT -m state --state NEW -p tcp --dport "$puerto" -j ACCEPT 2>/dev/null; then
            echo "AVISO: iptables no tiene la regla que abre el puerto $puerto. Vea docs/despliegue.md, sección 2, paso 4." >&2
        fi
    done
fi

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
