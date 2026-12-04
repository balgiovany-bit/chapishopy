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

# Redis pide contraseña desde el 03/12/2026. Vacía o "null" (el valor de antes), Laravel no
# mandaría ninguna y la aplicación quedaría sin sesiones ni colas: se detiene antes de tocar nada.
redis_password="$(grep -E '^REDIS_PASSWORD=' .env.docker | tail -n 1 | cut -d= -f2-)"
if [ -z "$redis_password" ] || [ "$redis_password" = "null" ]; then
    echo "Falta REDIS_PASSWORD en .env.docker. Genere una con: openssl rand -hex 32" >&2
    exit 1
fi

# Nada en este script ni en las imágenes fija una arquitectura: en la VM de Google Cloud todo
# se construye y corre como amd64 (x86_64). Se muestra solo para dejarlo en el registro.
echo "→ Arquitectura: $(uname -m)"

# En Google Cloud, INPUT queda abierto y el firewall es el de la red de VPC. Solo si INPUT
# rechaza por defecto (como en Oracle) se comprueba que 80 y 443 estén abiertos
# (docs/despliegue.md, sección 2, paso 5). Solo avisa; no detiene el despliegue.
if command -v iptables >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
    reglas_entrada="$(sudo -n iptables -S INPUT 2>/dev/null || true)"
    if grep -qE '^-P INPUT DROP|^-A INPUT .*-j (REJECT|DROP)' <<<"$reglas_entrada"; then
        for puerto in 80 443; do
            if ! grep -qE -- "-p tcp .*--dport $puerto .*-j ACCEPT" <<<"$reglas_entrada"; then
                echo "AVISO: INPUT de iptables rechaza por defecto y no abre el puerto $puerto. Vea docs/despliegue.md, sección 2, paso 5." >&2
            fi
        done
    fi
fi

echo "→ Trayendo cambios"
git pull --ff-only

echo "→ Construyendo imágenes"
$C build

echo "→ Base de datos y Redis"
$C up -d mysql redis

echo "→ Migraciones"
$C run --rm app1 php artisan migrate --force

echo "→ Comprobantes al disco privado (solo mueve los que sigan en el volumen público)"
$C run --rm app1 php artisan comprobantes:privatizar --confirmar

echo "→ Servicios"
$C up -d --remove-orphans

echo "→ Reiniciando el worker para que tome el código nuevo"
$C exec -T worker php artisan queue:restart || true

echo "→ Estado"
$C ps
echo "Listo. Revise https://$(grep -E '^DOMINIO=' .env.docker | cut -d= -f2)/up"
