# Despliegue de Chapishopy

Guía para publicar la plataforma en una VM de Google Cloud (prueba gratuita) con HTTPS y un
subdominio gratuito de DuckDNS. Al terminar, cualquiera entra desde su teléfono a
`https://su-subdominio.duckdns.org` y compra.

Todo corre en una sola VM con Docker:

- Caddy (HTTPS).
- Nginx.
- Dos réplicas de PHP-FPM.
- Worker de colas y scheduler.
- MySQL 8 y Redis.

La arquitectura y su prueba de carga están en `docs/prueba-de-carga.md`.

> Lo que necesita usted, porque requiere su identidad o su tarjeta: la cuenta de Google Cloud, el
> subdominio de DuckDNS, la cuenta de Gmail con contraseña de aplicación y, opcionalmente, Cloudinary.

---

## 1. Espejo público del repositorio

El GitLab institucional no es alcanzable desde la nube, así que la VM clona un espejo.

1. Cree un repositorio **vacío** en GitHub (o GitLab.com). Puede ser privado si la VM usa una llave
   de despliegue.
2. En su equipo, verifique que no sube secretos y empuje:

   ```bash
   git ls-files | grep -E '(^|/)\.env$|\.env\.docker$|auth\.json' && echo "¡ALTO: hay secretos versionados!"
   git remote add espejo git@github.com:SU-USUARIO/chapishopy.git
   git push espejo main
   ```

## 2. La VM en Google Cloud (prueba gratuita)

La cuenta es **de prueba**: 300 dólares de crédito por 90 días, sin cargos mientras siga en ese
estado. **Nunca se pasa a cuenta de pago.** Al agotarse el crédito o cumplirse los 90 días, Google
detiene la VM. Por eso los respaldos salen de la VM desde el primer día (sección 8): en algún momento
la aplicación se muda a otro servidor.

1. Cree la cuenta en <https://console.cloud.google.com> con la prueba gratuita. La tarjeta es solo
   para verificar identidad. Cree un proyecto y active la API de **Compute Engine**. La consola la
   ofrece la primera vez que se entra en esa sección.
2. **Compute Engine → Instancias de VM → Crear instancia**:
   - **Región.** Una de EE. UU. La más cercana a Guatemala es `us-south1` (Dallas).
   - **Tipo de máquina.** Serie **E2**, tipo **e2-standard-2**: 2 vCPU y 8 GB de RAM, arquitectura
     **x86/64 (amd64)**. Todo el proyecto está dimensionado para ella (sección 2.1).
   - **Disco de arranque.** **Ubuntu 24.04 LTS** en su variante **x86/64**, disco persistente
     equilibrado de **30 GB**.
   - **Firewall.** Marque **Permitir tráfico HTTP** y **Permitir tráfico HTTPS**. Esas casillas:
     - crean las reglas `default-allow-http` y `default-allow-https`, que abren TCP 80 y 443 desde
       `0.0.0.0/0`;
     - ponen las etiquetas `http-server` y `https-server` en la VM.

     El puerto 22 ya lo abre la regla `default-allow-ssh` de la red `default`.
   - **HTTP/3 (opcional).** En **Red de VPC → Firewall → Crear regla**, permita UDP **443** con la
     etiqueta de destino `https-server`. Sin esa regla, los navegadores usan HTTP/2 sobre TCP.
3. **IP fija.** La IP externa que trae la VM es *efímera*: cambia si la VM se detiene y vuelve a
   arrancar, y DuckDNS quedaría apuntando a otra máquina. En **Red de VPC → Direcciones IP**,
   promuévala a **estática**. Su costo sale del crédito.
4. **SSH.** Agregue su llave pública en la VM (**Editar → Seguridad y acceso → Llaves SSH**). El
   usuario es el que aparece al final de la llave. Desde su equipo, compruebe que entra:

   ```bash
   ssh USUARIO@IP_PUBLICA "echo ok"
   ```

5. **Firewall dentro de la instancia: primero se mira, no se cambia.** Las imágenes de Ubuntu de
   Google Cloud no traen las reglas de `iptables` restrictivas de Oracle, y `ufw` viene inactivo. El
   firewall que importa es el de la red de VPC (paso 2). Compruébelo antes de instalar Docker:

   ```bash
   sudo iptables -L INPUT -n --line-numbers   # se espera: policy ACCEPT, sin REJECT ni DROP
   sudo ufw status                             # se espera: Status: inactive
   ```

   Si aparece un `REJECT` o un `DROP` en `INPUT`, o `ufw` está activo, **deténgase** y revíselo antes
   de seguir. Docker agrega sus propias reglas al arrancar, y mezclarlas con otras complica el
   diagnóstico. Docker publica los puertos de Caddy por NAT y por la cadena `FORWARD`, así que con
   `INPUT` abierto y `ufw` inactivo no hace falta tocar nada.

6. **Memoria de intercambio.** Las imágenes de Google Cloud no traen swap. Con 8 GB, el margen sobre
   los topes es estrecho mientras se construyen las imágenes (sección 2.1), así que se agregan 2 GiB
   como red de seguridad:

   ```bash
   sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile
   sudo mkswap /swapfile && sudo swapon /swapfile
   echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
   free -h        # la línea Swap debe mostrar 2.0Gi
   ```

7. Confirme la arquitectura:

   ```bash
   uname -m        # debe decir: x86_64
   ```

8. Instale Docker:

   ```bash
   curl -fsSL https://get.docker.com | sudo sh
   sudo usermod -aG docker "$USER" && newgrp docker
   docker info --format '{{.Architecture}}'   # debe decir: x86_64
   ```

> **Si Google rechaza la tarjeta**, el respaldo es un VPS de Hetzner de unos 10 dólares al mes, también
> amd64 y con al menos 8 GB. Los pasos 4 a 8 son los mismos. Cambian dos cosas:
>
> - El firewall del proveedor es el **Firewall de Hetzner Cloud**, que se crea desde la consola con
>   TCP 22, 80 y 443 de entrada.
> - La IP ya es fija, así que el paso 3 no hace falta.

### 2.1 Capacidad de la VM y reparto de recursos

`e2-standard-2`:

- **2 vCPU.** En Google Cloud una vCPU es un hilo de hardware, así que las dos comparten un núcleo
  físico. Rinden menos que los 2 núcleos completos de Oracle, para los que se hizo el reparto, pero
  no son de núcleo compartido: las dos están siempre disponibles.
- **8 GB de RAM** (8 192 MiB). `free -h` muestra un poco menos, porque el kernel se reserva una parte.
- **30 GB** de disco persistente.

Cada servicio del `docker-compose` tiene **tope de memoria y de CPU** (`deploy.resources.limits`). Los
topes **no se recortaron** al pasar de 12 a 8 GB, porque caben enteros:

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
| **Margen** | **1 792 MiB** | — | Sistema operativo y agentes de Google (~400 MiB), el demonio de Docker (~150 MiB) y la caché de disco del kernel |

**Construcción de imágenes.** Cada despliegue construye con Composer, `npm ci` y Vite, con un pico de
1.5 a 2 GiB, y lo hace mientras los servicios siguen corriendo. Si todos los servicios estuvieran en su
tope en ese momento, el margen no alcanzaría. En la práctica no pasa:

- en reposo, el stack entero usa unos 600 MiB;
- con la prueba de carga, ningún servicio se acercó a su tope.

Para el peor caso está la swap de 2 GiB (sección 2, paso 6). En Oracle sobraban casi 6 GiB y la swap
no hacía falta.

**Procesos PHP.** 16 procesos en total, 8 por réplica, sobre 2 vCPU. Más procesos no darían más
rendimiento: solo harían fila por el CPU. Alcanzan porque una petición pasa buena parte de su tiempo
esperando a MySQL o a Redis, y mientras tanto otro proceso usa el CPU.

**Topes de CPU.** Son límites, no reservas: suman 6.25 sobre 2 vCPU a propósito. Sirven para que
ningún servicio se quede con toda la máquina. Por ejemplo, el worker generando PDF no puede pasar de
tres cuartos de vCPU, y la web sigue respondiendo.

**Comprobación local** (25/11/2026, con estos topes, en una máquina amd64 como la VM):

- El stack arrancó con todos los valores aplicados: buffer pool de 1 536 MiB en una instancia,
  `performance_schema` apagado, `max_connections` 100, `volatile-lru`, `pm.max_children` 8 y
  `pm.max_requests` 300.
- En reposo usa: MySQL 336 MiB, `app1` 69 MiB, `app2` 50 MiB, worker 45 MiB, scheduler 42 MiB,
  Redis 26 MiB y Nginx 26 MiB.
- Con la prueba de carga de 150 usuarios no se acercó a ningún tope.

**Arquitectura.** La VM es **amd64** (`x86_64`), la misma arquitectura de la máquina de desarrollo
donde corrieron todas las pruebas y la prueba de carga.

Las imágenes del `docker-compose` siguen siendo multiarquitectura, con variante oficial `linux/amd64`
y `linux/arm64` (verificado en los manifiestos de Docker Hub el 26/11/2026):

- `mysql:8.0`, `redis:7-alpine`, `nginx:1.27-alpine` y `caddy:2-alpine`.
- `php:8.4-fpm-alpine`, `composer:2` y `node:22-alpine`, que se usan para construir.
- `grafana/k6`, para la prueba de carga.

Por eso esta guía sirve igual si alguna vez hay que mudarse a una VM ARM. La imagen de la aplicación
se construye **en la VM**, así que la extensión `redis` (que se compila con `pecl`) queda para la
arquitectura de esa máquina sin hacer nada especial. Ni el `Dockerfile`, ni el `docker-compose`, ni
`scripts/desplegar.sh` fijan una arquitectura.

## 3. El subdominio en DuckDNS

1. Entre en <https://www.duckdns.org> y cree un subdominio, por ejemplo `chapishopy`.
2. Escriba en **current ip** la IP pública de la VM y guarde.
3. Desde su equipo, `nslookup chapishopy.duckdns.org` debe responder esa IP.

Caddy obtiene y renueva solo el certificado de Let's Encrypt (desafío HTTP-01).

## 4. Configuración

En la VM:

```bash
git clone https://github.com/SU-USUARIO/chapishopy.git && cd chapishopy
cp .env.docker.example .env.docker
chmod 600 .env.docker
```

Edite `.env.docker`. **Nunca copie las llaves de desarrollo: genere todas nuevas.**

| Variable | Valor |
| --- | --- |
| `APP_KEY` | `docker run --rm php:8.4-cli php -r "echo 'base64:'.base64_encode(random_bytes(32)), PHP_EOL;"` |
| `PASARELA_LLAVE_CIFRADO` | Otra igual, **distinta** de `APP_KEY` |
| `APP_URL` | `https://chapishopy.duckdns.org` |
| `DOMINIO` | `chapishopy.duckdns.org` |
| `CORREO_CERTIFICADOS` | Su correo, para los avisos de Let's Encrypt |
| `DB_PASSWORD`, `DB_ROOT_PASSWORD` | Dos contraseñas largas y distintas (`openssl rand -hex 24`) |
| `REDIS_PASSWORD` | Otra, distinta (`openssl rand -hex 32`). Obligatoria desde el 03/12/2026: Redis arranca con ella y `desplegar.sh` se detiene si falta. Al ponerla o cambiarla se cierran las sesiones abiertas |
| `MAIL_USERNAME`, `MAIL_FROM_ADDRESS` | La cuenta de Gmail |
| `MAIL_PASSWORD` | Una **contraseña de aplicación** de esa cuenta (Cuenta de Google → Seguridad → Verificación en dos pasos → Contraseñas de aplicaciones), nunca la contraseña de la cuenta. Google Cloud bloquea la salida por el puerto 25, pero Gmail usa el 587 (`MAIL_PORT`), que sí sale |
| `CLOUDINARY_*` | Opcional. Vacío guarda las fotos en el volumen `imagenes` de Docker, que Nginx sirve en `/storage/imagenes` y que `respaldar.sh` respalda. Los comprobantes de transferencia nunca van a Cloudinary ni a ese volumen: van al volumen privado `comprobantes` |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | Opcional: botón «Continuar con Google» del comprador. Vacío lo oculta. En Google Cloud se registra como URI de retorno `https://DOMINIO/cuenta/google/retorno` |
| `DEPENDENCIAS_DESARROLLO` | `true` solo si va a sembrar los datos de demostración (paso 6) |
| `DEMO_CONTRASENA` | Solo con datos de demostración: contraseña propia de las cuentas de ejemplo, de 12 caracteres o más (paso 6) |

## 5. Primer despliegue

```bash
./scripts/desplegar.sh
```

El script hace, en orden:

1. Trae los cambios.
2. Construye las imágenes.
3. Levanta MySQL y Redis.
4. Aplica las migraciones.
5. Mueve al volumen privado los comprobantes que sigan en el público (`comprobantes:privatizar`).
6. Levanta todo lo demás.
7. Reinicia el worker.

Antes de empezar comprueba que `.env.docker` tenga `REDIS_PASSWORD`.

**Comprobación desde fuera** (desde su laptop, no desde la VM; si algo falla aquí, revise las reglas
de firewall de la red de VPC y el paso 5 de la sección 2):

```bash
curl -I http://IP_PUBLICA                                # 301 o 308: redirige a HTTPS
curl -I https://chapishopy.duckdns.org/up          # 200 con certificado válido
```

Si `curl` se queda esperando hasta agotar el tiempo, un firewall está descartando el paquete (el de la
red de VPC, o `iptables` dentro de la VM). Si responde "connection refused", el paquete llegó a la VM pero nada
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

Antes de sembrar, escriba en `.env.docker` una `DEMO_CONTRASENA` propia (12 caracteres o más). La
contraseña de prueba del repositorio es pública, así que fuera de desarrollo el sembrado se niega a
correr sin una propia o con esa.

- Los dueños y empleados de las tiendas de ejemplo entran con `dueno@<slug>.test` o
  `empleado@<slug>.test` y su `DEMO_CONTRASENA`.
- **No se siembra la cuenta de plataforma.** La única es la que creó con
  `plataforma:crear-administrador` (sección 5).

## 7. Prueba del evaluador

Desde un teléfono, en `https://chapishopy.duckdns.org/tienda/tecno-kukulcan` (tienda de ejemplo del
plan Comercio, con el simulador de pasarela; las tiendas antiguas como `cafe-antigua` están suspendidas):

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
| Respaldo de la base | `./scripts/respaldar.sh` (sección 8.1) |
| Restaurar un respaldo | `./scripts/restaurar.sh respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz` (sección 8.1) |
| Espacio en disco | `df -h /`. Cada despliegue deja imágenes viejas; con 30 GB, libérelas de vez en cuando con `docker image prune -f` y `docker builder prune -f --filter until=168h` |

> **La cuenta de Google Cloud es de prueba** y la VM se detiene al cerrarse. No cuente con recuperar
> nada de ella después de esa fecha: el respaldo y su copia fuera de la VM no son opcionales.

### 8.1 Respaldo y restauración

**Qué hay que guardar para poder levantar la plataforma en otro lado:**

| Qué | Cómo | Con qué frecuencia |
| --- | --- | --- |
| La base de datos | `./scripts/respaldar.sh` | Diario, con cron, y una copia fuera de la VM |
| `APP_KEY` y `PASARELA_LLAVE_CIFRADO` de `.env.docker` | A mano, en un gestor de contraseñas u otro lugar cifrado. Nunca en Git ni en un chat | Una vez, y otra si se rotan |

**Las dos llaves pesan tanto como la base.** Los secretos del doble factor van cifrados con `APP_KEY`,
y el doble factor es obligatorio para los dueños y para la plataforma. Con otra `APP_KEY`, nadie entra
al panel. Las credenciales de pasarela de cada tienda van cifradas con `PASARELA_LLAVE_CIFRADO`: con
otra llave no se pueden leer. Todo lo demás de `.env.docker` (contraseñas de la base, Gmail, DuckDNS)
se puede escribir de nuevo.

Lo que **no** se respalda, porque se pierde sin daño:

- **Redis.** Tiene sesiones, caché y colas. En una mudanza la cola se vacía antes (sección 8.2).
- **Los certificados de Caddy.** Caddy pide uno nuevo solo.

**Las fotos sí se respaldan** (desde el 30/11/2026). Sin Cloudinary viven en el volumen `imagenes` de
Docker: perder el volumen deja los productos con el dibujo de relleno.

**`scripts/respaldar.sh`:**

- Vuelca la base con `--single-transaction`, sin detener la aplicación.
- Comprueba que el volcado terminó completo, y si no, no lo guarda.
- Deja `respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz` (hora UTC) con su `.sha256` y permisos `600`, porque
  lleva datos personales de los compradores.
- Con la misma marca de tiempo deja `respaldos/chapishopy-imagenes-AAAAMMDD-HHMMSS.tar.gz` y su `.sha256`:
  las fotos del volumen `imagenes`, y `respaldos/chapishopy-comprobantes-AAAAMMDD-HHMMSS.tar.gz` con su
  `.sha256`: los comprobantes de transferencia del volumen privado `comprobantes`. Todos con permisos `600`.
- Conserva los últimos 14 de cada uno. Se cambia con `RESPALDOS_CONSERVAR`.

Respaldo diario a las 03:30 de Guatemala (09:30 UTC). En la VM, `crontab -e`:

```cron
30 9 * * * cd "$HOME/chapishopy" && mkdir -p respaldos && ./scripts/respaldar.sh >> respaldos/registro.log 2>&1
```

**Copia fuera de la VM.** Desde su laptop, al menos una vez por semana y siempre antes de que cierre la
prueba de Google Cloud:

```bash
scp "USUARIO@IP_PUBLICA:chapishopy/respaldos/chapishopy-*" ./respaldos-chapishopy/
```

Guárdela en un lugar privado: no en Git ni en una carpeta compartida.

**`scripts/restaurar.sh ARCHIVO`:**

1. Comprueba el archivo: que el gzip esté íntegro, la suma `.sha256` si viene al lado y que el volcado
   esté completo.
2. Pide escribir `RESTAURAR`.
3. Detiene la aplicación, el worker y el scheduler.
4. Borra la base y la crea vacía. Los permisos del usuario de la aplicación se conservan.
5. Carga el respaldo y aplica las migraciones que el código tenga de más.
6. Vacía la caché y levanta todo.
7. Corre `inventario:verificar`.

Si la restauración es en el mismo servidor, la cola de Redis puede tener trabajos que apunten a pedidos
posteriores al respaldo. Esos trabajos fallan y quedan registrados; no tocan otros datos.

**Restaurar las fotos.** `restaurar.sh` solo carga la base. Las fotos se devuelven al volumen con la
aplicación encendida; el `tar` agrega y reemplaza, no borra lo que ya haya:

```bash
sha256sum -c respaldos/chapishopy-imagenes-AAAAMMDD-HHMMSS.tar.gz.sha256
$C exec -T app1 sh -c 'cd /var/www/html/storage/app/public && tar -xzf -' < respaldos/chapishopy-imagenes-AAAAMMDD-HHMMSS.tar.gz
# Los comprobantes, si el respaldo los trae (desde el 03/12/2026):
sha256sum -c respaldos/chapishopy-comprobantes-AAAAMMDD-HHMMSS.tar.gz.sha256
$C exec -T app1 sh -c 'cd /var/www/html/storage/app && tar -xzf -' < respaldos/chapishopy-comprobantes-AAAAMMDD-HHMMSS.tar.gz
```

Use el de **la misma marca** que el `.sql.gz` restaurado: una foto que la base no conoce no se muestra, y
una que la base conoce pero falta se ve como el dibujo de relleno.

**Probado el 29/11/2026**, en local, en un proyecto de Docker aparte y con 1 104 pedidos de la prueba
de carga:

- Respaldo de 232 KB.
- Se borraron los volúmenes y se desplegó vacío, como en un servidor nuevo.
- La restauración tardó 15 s.
- `CHECKSUM TABLE` fue idéntico en las 52 tablas, el inventario quedó íntegro y la vitrina respondió
  200.
- Se rechazaron un archivo truncado y una confirmación distinta de `RESTAURAR`.
- La rotación conservó solo los últimos.

### 8.2 Mudanza a otro servidor

Para cuando cierre la prueba de Google Cloud o haya que cambiar de proveedor. El dominio sigue siendo
el mismo subdominio de DuckDNS.

1. **Servidor nuevo.** Siga las secciones 2 a 5 en la máquina nueva.
   - En `.env.docker` ponga **las mismas** `APP_KEY` y `PASARELA_LLAVE_CIFRADO` (sección 8.1).
   - Lo demás puede ser nuevo, incluso las contraseñas de la base.
   - **No** cree la cuenta de plataforma: viene en el respaldo.
   - DuckDNS sigue apuntando al servidor viejo. Caddy no conseguirá certificado todavía, y eso es
     normal.
2. **Servidor viejo, si todavía responde.**
   - Cierre la entrada para que nadie compre durante la mudanza:

     ```bash
     $C stop caddy web app1 app2 scheduler
     ```

   - Deje que el worker termine la cola (facturas y correos pendientes). Repita hasta que el tamaño sea 0:

     ```bash
     $C exec worker php artisan queue:monitor redis:default
     ```

   - Haga el último respaldo con `./scripts/respaldar.sh`.

   Si el servidor viejo ya no responde, use la última copia que tenga fuera de la VM. Se pierde lo que
   pasó después de esa copia.
3. **Copiar el respaldo** (el `.sql.gz`, el `chapishopy-imagenes-….tar.gz` de la misma marca y sus
   `.sha256`) del servidor viejo a su laptop, y de ahí a `chapishopy/respaldos/` en el nuevo, con `scp`.
4. **Restaurar en el nuevo** la base y después las fotos (sección 8.1, «Restaurar las fotos»):

   ```bash
   ./scripts/restaurar.sh respaldos/chapishopy-AAAAMMDD-HHMMSS.sql.gz
   ```

5. **Apuntar DuckDNS** a la IP nueva y esperar a que `nslookup SUBDOMINIO.duckdns.org` la devuelva.
   Caddy obtiene el certificado solo en uno o dos minutos. Si tarda, `$C restart caddy`.
6. **Comprobar desde fuera:**
   - las pruebas de la sección 5;
   - entrar a la plataforma con su doble factor, porque eso prueba que `APP_KEY` es la correcta;
   - abrir `/tienda/tecno-kukulcan`.
7. **Pagos durante la mudanza.** Un webhook que llegó con el servidor cerrado no se pierde. La
   conciliación (`pagos:conciliar`, cada cinco minutos) consulta a la pasarela los pagos pendientes de
   hasta 48 horas.
8. **Apagar el viejo** solo después de comprobar el nuevo.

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
