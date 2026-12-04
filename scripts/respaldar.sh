#!/usr/bin/env bash
# Respaldo de la base en la VM (docs/despliegue.md, sección 8.1). Se corre desde la carpeta del
# repositorio, a mano o desde cron:
#
#   ./scripts/respaldar.sh
#
# Deja respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz (hora UTC) y, con la misma marca,
# chapishopy-imagenes-AAAAMMDD-HHMMSS.tar.gz con las fotos del volumen "imagenes" y
# chapishopy-comprobantes-AAAAMMDD-HHMMSS.tar.gz con los del volumen privado, cada uno con su
# .sha256. Comprueba que el volcado terminó completo y conserva los últimos RESPALDOS_CONSERVAR de cada
# tipo (14 si no se indica).
#
# Lo que NO hace, a propósito:
# - Copiar los archivos fuera de la VM. Es aparte (sección 8.1): si la VM desaparece, se los lleva.
# - Respaldar .env.docker. Tiene los secretos (APP_KEY, PASARELA_LLAVE_CIFRADO) y se guarda una
#   sola vez, a mano, en un lugar seguro fuera de la VM. Sin esas dos llaves, el respaldo de la base
#   no sirve para entrar al panel ni para usar las credenciales de pasarela.
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env.docker ]; then
    echo "Falta .env.docker: este script se corre en el servidor ya desplegado." >&2
    exit 1
fi

# CHAPISHOPY_COMPOSE solo se cambia para probar el script contra otro proyecto de Docker.
C="${CHAPISHOPY_COMPOSE:-docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml}"
CONSERVAR="${RESPALDOS_CONSERVAR:-14}"
DESTINO="respaldos"

# El respaldo lleva datos personales de los compradores: solo lo lee el dueño del archivo.
umask 077
mkdir -p "$DESTINO"
chmod 700 "$DESTINO"

marca="$(date -u +%Y%m%d-%H%M%S)"
nombre="chapishopy-$marca.sql.gz"
parcial="$DESTINO/.$nombre.parcial"
fotos="chapishopy-imagenes-$marca.tar.gz"
parcial_fotos="$DESTINO/.$fotos.parcial"
comprobantes="chapishopy-comprobantes-$marca.tar.gz"
parcial_comprobantes="$DESTINO/.$comprobantes.parcial"
trap 'rm -f "$parcial" "$parcial_fotos" "$parcial_comprobantes"' EXIT

echo "→ Volcando la base"
# --single-transaction: una foto coherente sin bloquear la aplicación (todas las tablas son InnoDB).
# La contraseña viaja en MYSQL_PWD dentro del contenedor, no en la línea de comandos.
$C exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" exec mysqldump -uroot \
    --single-transaction --routines --triggers --hex-blob --no-tablespaces \
    --set-gtid-purged=OFF --default-character-set=utf8mb4 "$MYSQL_DATABASE"' | gzip > "$parcial"

echo "→ Comprobando el archivo"
gzip -t "$parcial"
# mysqldump escribe esta línea solo si terminó sin errores.
if ! gunzip -c "$parcial" | tail -n 1 | grep -q '^-- Dump completed'; then
    echo "El volcado quedó incompleto: no termina en '-- Dump completed'. No se guardó." >&2
    exit 1
fi

mv "$parcial" "$DESTINO/$nombre"
(cd "$DESTINO" && sha256sum "$nombre" > "$nombre.sha256")

echo "→ Copiando las fotos"
# Desde app1, que monta el volumen "imagenes" en storage/app/public. Sin fotos todavía, sale un tar vacío.
$C exec -T app1 sh -c 'cd /var/www/html/storage/app/public && mkdir -p imagenes && tar -czf - imagenes' > "$parcial_fotos"
gzip -t "$parcial_fotos"
mv "$parcial_fotos" "$DESTINO/$fotos"
(cd "$DESTINO" && sha256sum "$fotos" > "$fotos.sha256")

echo "→ Copiando los comprobantes"
# Volumen privado "comprobantes", montado en storage/app/comprobantes. Vacío, sale un tar vacío.
$C exec -T app1 sh -c 'cd /var/www/html/storage/app && mkdir -p comprobantes && tar -czf - comprobantes' > "$parcial_comprobantes"
gzip -t "$parcial_comprobantes"
mv "$parcial_comprobantes" "$DESTINO/$comprobantes"
(cd "$DESTINO" && sha256sum "$comprobantes" > "$comprobantes.sha256")

echo "→ Conservando los últimos $CONSERVAR"
shopt -s nullglob
# El nombre lleva la fecha, así que el orden es cronológico. Cada tipo se recorta por separado.
for patron in "chapishopy-[0-9]*.sql.gz" "chapishopy-imagenes-*.tar.gz" "chapishopy-comprobantes-*.tar.gz"; do
    respaldos=("$DESTINO"/$patron)
    sobran=$(( ${#respaldos[@]} - CONSERVAR ))
    for (( i = 0; i < sobran; i++ )); do
        rm -f "${respaldos[$i]}" "${respaldos[$i]}.sha256"
    done
done

echo "Listo: $DESTINO/$nombre ($(du -h "$DESTINO/$nombre" | cut -f1)), $DESTINO/$fotos ($(du -h "$DESTINO/$fotos" | cut -f1)) y $DESTINO/$comprobantes ($(du -h "$DESTINO/$comprobantes" | cut -f1))"
