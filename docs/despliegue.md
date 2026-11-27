# Despliegue de TUTI (Tienda Universal)

Guía para publicar la plataforma en una VM gratuita de Oracle Cloud con HTTPS y un subdominio
gratuito de DuckDNS. Al terminar, cualquiera entra desde su teléfono a
`https://su-subdominio.duckdns.org` y compra.

Todo corre en una sola VM con Docker:

- Caddy (HTTPS).
- Nginx.
- Dos réplicas de PHP-FPM.
- Worker de colas y scheduler.
- MySQL 8 y Redis.

La arquitectura y su prueba de carga están en `docs/prueba-de-carga.md`.

> Lo que necesita usted, porque requiere su identidad o su tarjeta: la cuenta de Oracle Cloud, el
> subdominio de DuckDNS, la cuenta de Gmail con contraseña de aplicación y, opcionalmente, Cloudinary.

---

## 1. Espejo público del repositorio

El GitLab institucional no es alcanzable desde la nube, así que la VM clona un espejo.

1. Cree un repositorio **vacío** en GitHub (o GitLab.com). Puede ser privado si la VM usa una llave
   de despliegue.
2. En su equipo, verifique que no sube secretos y empuje:

   ```bash
   git ls-files | grep -E '(^|/)\.env$|\.env\.docker$|auth\.json' && echo "¡ALTO: hay secretos versionados!"
   git remote add espejo git@github.com:SU-USUARIO/tienda-universal.git
   git push espejo main
   ```

## 2. La VM en Oracle Cloud (Always Free)

1. Cree la cuenta en <https://cloud.oracle.com> (pide tarjeta solo para verificar identidad).
2. **Compute → Instances → Create instance**:
   - Imagen: **Ubuntu 24.04** (la variante para ARM, *aarch64*).
   - Forma: **VM.Standard.A1.Flex** (Ampere, **ARM64**), **2 OCPU y 12 GB de RAM**. Es la asignación
     Always Free de una cuenta nueva desde el 15 de junio de 2026. Todo el proyecto está dimensionado
     para ella (sección 2.1).
   - Volumen de arranque: **100 GB** de los 200 GB gratuitos. Deja lugar a las imágenes, la base y los
     respaldos.
   - Descargue la llave SSH.
   - Si la región no tiene capacidad, pruebe otra disponibilidad o región.
3. **Networking → la VCN de la instancia → Security List → Add Ingress Rules**:
   - TCP **80** y **443** desde `0.0.0.0/0`.
   - Opcional: UDP **443** para HTTP/3. Sin él, los navegadores usan HTTP/2 sobre TCP.
4. **Firewall dentro de la instancia.** Abrir los puertos en la Security List **no basta**. Las
   imágenes de Ubuntu de Oracle traen reglas de `iptables` restrictivas: la cadena `INPUT` termina en
   un `REJECT` que rechaza todo lo que no esté permitido antes. Entre por SSH
   (`ssh -i llave.key ubuntu@IP_PUBLICA`) y agregue las reglas **antes** de ese `REJECT`. La posición
   se calcula, no se supone:

   ```bash
   # Posición del REJECT en INPUT (las reglas nuevas se insertan justo antes).
   N=$(sudo iptables -L INPUT -n --line-numbers | awk '$2 == "REJECT" {print $1; exit}')
   echo "REJECT en la posición $N"
   sudo iptables -I INPUT "$N" -m state --state NEW -p tcp --dport 443 -j ACCEPT
   sudo iptables -I INPUT "$N" -m state --state NEW -p tcp --dport 80 -j ACCEPT
   sudo iptables -I INPUT "$N" -m state --state NEW -p udp --dport 443 -j ACCEPT   # opcional, HTTP/3

   # Compruebe: las reglas de 80 y 443 deben aparecer ANTES de la línea REJECT.
   sudo iptables -L INPUT -n --line-numbers

   # Guárdelas para que sobrevivan al reinicio. Hágalo ANTES de instalar Docker (paso 6).
   sudo netfilter-persistent save
   ```

   Hágalo antes de instalar Docker. Docker agrega sus propias reglas al arrancar, y un
   `netfilter-persistent save` posterior las dejaría guardadas como si fueran fijas.

   Si en el futuro necesita volver a guardar, borre antes las líneas de Docker de
   `/etc/iptables/rules.v4`.

   Docker publica los puertos de Caddy con reglas propias (NAT y la cadena `FORWARD`), así que el
   tráfico a los contenedores no depende solo de `INPUT`. Aun así, las reglas de `INPUT` hacen falta
   para todo lo que escuche directamente en la VM, y son la forma de verificar que el firewall de la
   instancia no es lo que bloquea. La prueba que decide es la comprobación desde fuera de la sección 5.
5. Confirme la arquitectura:

   ```bash
   uname -m        # debe decir: aarch64
   ```

6. Instale Docker. El script oficial detecta ARM64 solo:

   ```bash
   curl -fsSL https://get.docker.com | sudo sh
   sudo usermod -aG docker ubuntu && newgrp docker
   docker info --format '{{.Architecture}}'   # debe decir: aarch64
   ```

### 2.1 Capacidad de la VM y reparto de recursos

Recursos Always Free (cuenta nueva, desde el 15/06/2026):

- **2 OCPU.** En Ampere, cada OCPU es un núcleo ARM64.
- **12 GB de RAM** (12 288 MiB).
- **200 GB** de almacenamiento en bloque.
- **10 TB** de transferencia al mes.

Cada servicio del `docker-compose` tiene **tope de memoria y de CPU** (`deploy.resources.limits`):

| Servicio | Memoria (tope) | CPU (tope) | De dónde sale el número |
| --- | ---: | ---: | --- |
| `mysql` | 2 560 MiB | 1.5 | `innodb_buffer_pool_size` = 1 536 MiB (en una sola instancia, para que MySQL no lo redondee a 2 048). Más el búfer de registro (16 MiB), unos 100 conexiones × ~3 MiB de búferes por conexión en el peor caso, y tablas temporales. `performance_schema` va apagado: ahorra unos 400 MiB. Los datos de la plataforma caben enteros en el buffer pool |
| `app1` | 1 024 MiB | 1.0 | PHP-FPM con `pm.max_children` = 8 y `pm.max_requests` = 300. Una petición típica usa de 30 a 60 MiB: 8 × 60 + 128 de opcache ≈ 610 MiB. `memory_limit` = 256 MiB es el tope por petición, no el consumo normal |
| `app2` | 1 024 MiB | 1.0 | Igual que `app1` |
| `worker` | 512 MiB | 0.75 | Un proceso PHP (genera los PDF). Se reinicia solo al pasar de 200 MiB (`--memory=200`), antes del `memory_limit` |
| `scheduler` | 384 MiB | 0.5 | `schedule:work` más la tarea que lanza en ese momento: dos procesos PHP de ~60 MiB |
| `redis` | 512 MiB | 0.5 | `maxmemory` = 256 MiB con `volatile-lru`: al llenarse descarta caché y sesiones viejas, nunca las colas (que no caducan). El resto cubre la copia que hace Redis al reescribir su archivo AOF |
| `caddy` | 256 MiB | 0.5 | TLS y certificados. En reposo usa unos 30 MiB |
| `web` (Nginx) | 128 MiB | 0.5 | En reposo usa unos 25 MiB |
| **Total asignado** | **6 400 MiB** | — | |
| **Margen** | **5 888 MiB** | — | Sistema operativo y agentes de Oracle (~1 GiB), el demonio de Docker (~150 MiB), caché de disco del kernel (la usa MySQL) y, sobre todo, la **construcción de imágenes** en cada despliegue (Composer, `npm ci` y Vite: 1.5 a 2 GiB de pico) |

**Procesos PHP.** 16 procesos en total, 8 por réplica, sobre 2 núcleos. Más procesos no darían más
rendimiento: solo harían fila por el CPU. Alcanzan porque una petición pasa buena parte de su tiempo
esperando a MySQL o a Redis, y mientras tanto otro proceso usa el núcleo.

**Topes de CPU.** Son límites, no reservas: suman 6.25 sobre 2 núcleos a propósito. Sirven para que
ningún servicio se quede con toda la máquina. Por ejemplo, el worker generando PDF no puede pasar de
tres cuartos de núcleo, y la web sigue respondiendo.

**Comprobación local** (25/11/2026, con estos topes):

- El stack arrancó con todos los valores aplicados: buffer pool de 1 536 MiB en una instancia,
  `performance_schema` apagado, `max_connections` 100, `volatile-lru`, `pm.max_children` 8 y
  `pm.max_requests` 300.
- En reposo usa: MySQL 336 MiB, `app1` 69 MiB, `app2` 50 MiB, worker 45 MiB, scheduler 42 MiB,
  Redis 26 MiB y Nginx 26 MiB.
- Con la prueba de carga de 150 usuarios no se acercó a ningún tope.

**Arquitectura.** Todas las imágenes del `docker-compose` tienen variante oficial `linux/arm64`,
verificada en los manifiestos de Docker Hub el 26/11/2026:

- `mysql:8.0`, `redis:7-alpine`, `nginx:1.27-alpine` y `caddy:2-alpine`.
- `php:8.4-fpm-alpine`, `composer:2` y `node:22-alpine`, que se usan para construir.
- `grafana/k6`, para la prueba de carga.

La imagen de la aplicación se construye **en la VM**, así que la extensión `redis` (que se compila con
`pecl`) se compila para ARM64 sin hacer nada especial. Ni el `Dockerfile`, ni el `docker-compose`, ni
`scripts/desplegar.sh` fijan una arquitectura.

## 3. El subdominio en DuckDNS

1. Entre en <https://www.duckdns.org> y cree un subdominio, por ejemplo `tienda-universal`.
2. Escriba en **current ip** la IP pública de la VM y guarde.
3. Desde su equipo, `nslookup tienda-universal.duckdns.org` debe responder esa IP.

Caddy obtiene y renueva solo el certificado de Let's Encrypt (desafío HTTP-01).

## 4. Configuración

En la VM:

```bash
git clone https://github.com/SU-USUARIO/tienda-universal.git && cd tienda-universal
cp .env.docker.example .env.docker
chmod 600 .env.docker
```

Edite `.env.docker`. **Nunca copie las llaves de desarrollo: genere todas nuevas.**

| Variable | Valor |
| --- | --- |
| `APP_KEY` | `docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"` |
| `PASARELA_LLAVE_CIFRADO` | Otra igual, **distinta** de `APP_KEY` |
| `APP_URL` | `https://tienda-universal.duckdns.org` |
| `DOMINIO` | `tienda-universal.duckdns.org` |
| `CORREO_CERTIFICADOS` | Su correo, para los avisos de Let's Encrypt |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Dos contraseñas largas y distintas (`openssl rand -hex 24`) |
| `MAIL_USERNAME`, `MAIL_FROM_ADDRESS` | La cuenta de Gmail |
| `MAIL_PASSWORD` | Una **contraseña de aplicación** de esa cuenta (Cuenta de Google → Seguridad → Verificación en dos pasos → Contraseñas de aplicaciones), nunca la contraseña de la cuenta |
| `CLOUDINARY_*` | Opcional. Vacío usa el almacén simulado |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Opcional: botón «Continuar con Google» del comprador. Vacío lo oculta. En Google Cloud se registra como URI de retorno `https://DOMINIO/cuenta/google/retorno` |
| `DEPENDENCIAS_DESARROLLO` | `true` solo si va a sembrar los datos de demostración (paso 6) |

## 5. Primer despliegue

```bash
./scripts/desplegar.sh
```

El script hace, en orden:

1. Trae los cambios.
2. Construye las imágenes.
3. Levanta MySQL y Redis.
4. Aplica las migraciones.
5. Levanta todo lo demás.
6. Reinicia el worker.

**Comprobación desde fuera** (desde su laptop, no desde la VM; si algo falla aquí, revise el paso 4 de
la sección 2 y la Security List):

```bash
curl -I http://IP_PUBLICA                                # 308: Caddy redirige a HTTPS
curl -I https://tienda-universal.duckdns.org/up          # 200 con certificado válido
```

Si `curl` se queda esperando hasta agotar el tiempo, un firewall está descartando el paquete (la
Security List o `iptables`). Si responde "connection refused", el paquete llegó a la VM pero nada
escucha en ese puerto: revise `$C ps`.

Cree la cuenta de administrador de la plataforma. Es la única forma de crearla, y la contraseña se
pide sin eco:

```bash
C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml"
$C run --rm app1 php artisan plataforma:crear-administrador
```

## 6. Datos de demostración (opcional)

Diez tiendas de ejemplo con catálogo, ventas, cupones y cobros. Requiere
`DEPENDENCIAS_DESARROLLO=true` en `.env.docker`, y haber reconstruido con `./scripts/desplegar.sh`.
Los sembradores se niegan a correr en `APP_ENV=production`, así que se corren con otro entorno solo
para ese comando:

```bash
$C run --rm -e APP_ENV=demo app1 php artisan db:seed --force
```

Incluye catálogo, apariencia, páginas, tarifas, cupones y cobros.

Los dueños de las tiendas de ejemplo entran con `dueno@<slug>.test` y la contraseña de prueba del
repositorio (`UserFactory::CONTRASENA`). **Esa contraseña es pública**: en una VM accesible desde
internet, cambie la de cada cuenta que vaya a mostrar antes de compartir la dirección. Se cambia
desde el panel, en Seguridad.

## 7. Prueba del evaluador

Desde un teléfono, en `https://tienda-universal.duckdns.org/tienda/cafe-antigua`:

1. Elegir un producto y agregarlo al carrito.
2. En el checkout, envío a un municipio, NIT o CF y **pago con tarjeta**. Se abre el simulador de
   pasarela; elegir **Aprobar pago**.
3. La página del pedido muestra **Pagado** en segundos: el webhook firmado pasa por la cola.
4. **Descargar factura** baja el PDF con el desglose. Llega también por correo a la dirección del
   checkout.

## 8. Operación

| Tarea | Comando |
| --- | --- |
| Actualizar a la última versión | `./scripts/desplegar.sh` |
| Ver registros | `$C logs -f --tail=100 app1 worker` |
| Estado de los servicios | `$C ps` |
| Verificar el inventario | `$C exec app1 php artisan inventario:verificar` |
| Respaldo de la base | `$C exec -T mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction tienda_universal' \| gzip > respaldo-$(date +%F).sql.gz` |
| Restaurar un respaldo | `gunzip -c respaldo.sql.gz \| $C exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" tienda_universal'` |

Programe el respaldo diario con `crontab -e` y copie los archivos fuera de la VM.

## 9. Seguridad del despliegue

- **Datos sensibles.**
  - `.env.docker` queda solo en la VM, con permisos `600`, y nunca entra a Git.
  - Un secreto que llegó a un repositorio se considera comprometido y se **rota**.
- **Exposición.**
  - Solo Caddy publica puertos (80 y 443).
  - Nginx, PHP, MySQL y Redis quedan en la red interna de Docker.
  - Nginx confía en la IP que reporta Caddy y en nadie más: los límites de tasa por visitante
    funcionan.
- **Configuración de la aplicación.**
  - `APP_DEBUG=false` y `APP_ENV=production`.
  - HTTPS obligatorio con HSTS.
  - Cookies `Secure`.
- **Pasarela.** Antes de cobrar de verdad, cambie el simulador por la pasarela real y ponga
  `PASARELA_SIMULADOR=false`.
- **Facturación.** El simulador de certificación FEL no tiene validez fiscal: el PDF lo advierte.
