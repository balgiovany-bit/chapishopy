# Inspección de ciberseguridad de Chapishopy (03/12/2026)

Revisión del código en local (`main`, sin desplegar), pedida por el usuario: «quiero que le hagas una
inspección de ciberseguridad a la aplicación». Es una **revisión estática** (código, configuración,
dependencias, historial de Git) contrastada con los filtros de seguridad de `CLAUDE.md`. **No** es
una prueba de penetración. Después, con autorización del usuario («tienes mi autorización sobre esas
decisiones»), se corrigieron los hallazgos y se hizo una **prueba dinámica de solo lectura** contra la
VM (al final).

**Estado al 05/12/2026:** el hallazgo 1 ya está corregido también en la VM (Laravel 13.45.0
desplegado solo, con autorización del usuario). Los arreglos 2, 4, 5, 7 y 8 siguen **solo en local**
y suben con el despliegue completo (`docs/traspaso.md`, 7.1).

## Resumen

| # | Severidad | Hallazgo | Estado |
| --- | --- | --- | --- |
| 1 | **Alta** | Laravel 13.43.0 tiene la CVE-2026-142610: una validación numérica con un exponente extremo agota CPU y memoria (negación de servicio) | **Corregido y desplegado**: Laravel 13.45.0, en local (`1271820`) y en la VM desde el 05/12/2026 (`ed6821a`, desplegado solo) |
| 2 | Media | Los comprobantes de transferencia se guardan en el volumen público de imágenes y Nginx los entrega a quien tenga la dirección | **Corregido en local** (`70ad5fe`): disco y volumen privados |
| 3 | Media | La pasarela simulada está activa en producción (`PASARELA_SIMULADOR=true`) | **Se mantiene durante la evaluación**; se apaga al terminarla |
| 4 | Baja | Rutas `storage/{path}` (GET y PUT) del disco `local` encendidas y sin uso | **Corregido en local** (`ecedf3f`) |
| 5 | Baja | Redis sin contraseña | **Corregido en local** (`c6bf8ca`): contraseña obligatoria al desplegar |
| 6 | Baja | Los límites por tienda en checkout, carrito y búsqueda permiten que un atacante distribuido agote el cupo de una tienda | Aceptado por diseño; vigilar |
| 7 | Baja | `credenciales-*.txt` se excluyen solo en `.git/info/exclude`, que no viaja con el repositorio | **Corregido en parte** (`614e38c`): ahora en `.gitignore`. Sacarlos de la carpeta sigue recomendado |
| 8 | Baja | La VM envía la cabecera HSTS dos veces (hallado en la prueba dinámica) | **Corregido en local** (`56699cf`) |

`npm audit`: sin vulnerabilidades. `composer audit`: solo la del punto 1.

## Hallazgos

### 1. Laravel con una vulnerabilidad alta conocida (corregido)

- **Qué:** `composer audit` reporta la CVE-2026-142610 (GHSA-c25c-x5r7-2v5m) en `laravel/framework`
  13.43.0. Las versiones afectadas van de 13.0.0 a la 13.44.0.
- **Riesgo:** una petición con un número como `1e999999999` en un campo que se valida como numérico
  puede dejar ocupado un proceso de PHP. Con pocas peticiones se tumba el servicio.
- **Arreglo:** `composer update laravel/framework` a la 13.45.0, la última de la serie 13 (solo esa dependencia; `composer.lock`
  cambia). Corre al desplegar, como siempre, con `composer install` de la imagen.

### 2. Comprobantes de transferencia en el volumen público

- **Qué:** el comprador sube la foto de su comprobante (`tiendas/{id}/comprobantes/{ulid}`). Va al
  mismo volumen que las fotos de productos, y la regla de Nginx sirve cualquier `.webp` de
  `/storage/imagenes/` sin preguntar quién la pide.
- **Por qué no es grave hoy:** la dirección lleva un ULID con 80 bits aleatorios, imposible de
  adivinar, y solo la ven el comprador (en su enlace firmado) y el equipo de la tienda.
- **Riesgo:** un comprobante bancario trae nombres, cuentas y montos. Una dirección que se copie (un
  correo, un chat, una captura) sirve **para siempre**, sin sesión y sin forma de revocarla.
- **Arreglo (autorizado):**
  - Disco `comprobantes` y volumen de Docker propio. Solo lo montan los contenedores de PHP; Nginx
    no, y nunca va a Cloudinary.
  - El comprador nunca ve la imagen después de subirla. El panel la pide a
    `panel.comprobantes.imagen`, que exige `can:view` sobre el pedido y que el comprobante sea de
    ese pedido. Responde con `Cache-Control: private, no-store`.
  - `comprobantes:privatizar --confirmar` mueve los que ya existían; `desplegar.sh` lo corre.
  - `respaldar.sh` respalda el volumen aparte (`chapishopy-comprobantes-*.tar.gz`).
  - `ComprobantesPrivadosTest` (7), con acceso cruzado entre dos tiendas.

### 3. Pasarela simulada en producción

- **Qué:** `.env.docker.example` deja `PASARELA_SIMULADOR=true`, y así está en la VM para que el
  evaluador complete una compra.
- **Riesgo en un lanzamiento real:** la página simulada deja «aprobar» un pago sin dinero.
- **Ya limitado:** solo afecta a las tiendas que eligieron el simulador como método de cobro, y la
  confirmación sigue firmada con el secreto de esa tienda.
- **Decisión:** se mantiene mientras dure la evaluación, porque sin él el evaluador no puede
  completar una compra con tarjeta (criterio de cierre de la fase 10). Al terminarla:
  `PASARELA_SIMULADOR=false` en `.env.docker` de la VM y `$C up -d --force-recreate app1 app2 worker scheduler`.

### 4. Rutas `storage/{path}` sin uso (corregido)

- **Qué:** el disco `local` tenía `'serve' => true`. Eso registra las rutas GET y PUT de
  `storage/{path}`, que Laravel protege con URL firmada.
- **Por qué se apagan:** la aplicación nunca las usa, y menos superficie es menos riesgo.
- **Arreglo:** `'serve' => false` en `config/filesystems.php`. Una prueba comprueba que ya no existen.

### 5. Redis sin contraseña

- **Qué:** Redis guarda la sesión, la caché y las colas, y no pide contraseña.
- **Ya limitado:** está solo en la red interna de Docker y su puerto no se publica (MySQL tampoco).
- **Arreglo (autorizado):** Redis arranca con `--requirepass ${REDIS_PASSWORD}`, la misma variable
  que usa Laravel. La verificación de salud la toma de `REDISCLI_AUTH` (probado en un Redis
  desechable: con la llave responde `PONG`; sin ella, `NOAUTH`).
- **Al desplegar:** hay que poner `REDIS_PASSWORD` en `.env.docker` de la VM (`openssl rand -hex 32`).
  `desplegar.sh` se detiene antes de tocar nada si falta o sigue en `null`. Se cierran las sesiones
  abiertas.

### 6. Límites por tienda

- **Qué:** checkout, carrito, búsqueda e imágenes de la vitrina tienen un límite por IP **y** uno por
  tienda.
- **Riesgo:** el de la tienda protege al servidor, pero muchas IPs a la vez pueden agotarlo y dejar a
  esa tienda sin checkout unos minutos.
- **Recomendación:** es el equilibrio elegido. Si pasara, se sube el límite por tienda en
  `config/plataforma.php` o se filtra en Caddy.

### 7. Archivos de credenciales locales

- **Qué:** `credenciales-desarrollo.txt` y `credenciales-internet.txt` están excluidos de Git solo en
  `.git/info/exclude`, que no viaja con el repositorio.
- **Riesgo:** copiados a otro clon, un `git add .` los subiría.
- **Arreglo:** `credenciales-*.txt` en el `.gitignore`, que sí viaja.
- **Sigue recomendado:** moverlos fuera de la carpeta del proyecto, por ejemplo a un gestor de
  contraseñas. Es decisión del usuario: el asistente no los abre ni los mueve.

### 8. Cabecera HSTS duplicada

- **Qué:** la VM responde con `Strict-Transport-Security` dos veces: Caddy la ponía antes del proxy y
  Laravel la volvía a agregar.
- **Riesgo:** casi ninguno (el valor es el mismo), pero algunos navegadores y escáneres solo leen la
  primera y es ruido en una auditoría.
- **Arreglo:** `header >Strict-Transport-Security` en el `Caddyfile`: se aplica después del proxy y
  reemplaza la de Laravel. Probado en un Caddy desechable y con `caddy validate`.

## Lo que se revisó y está bien

- **Aislamiento entre tiendas:**
  - Todo modelo operativo lleva el ámbito de tienda. Sin tienda activa, las consultas no devuelven
    nada (`AmbitoTienda` falla cerrado).
  - No hay `DB::table`, `DB::select`, `DB::raw`, `whereRaw` ni `withoutGlobalScopes` en `app/`.
  - La plataforma ve solo sumas, recorriendo tienda por tienda (también las estadísticas nuevas).
- **Autorización:**
  - Las 275 rutas se revisaron una por una.
  - En el panel, toda ruta que cambia algo pasa por `can:`, por `authorize()` en el controlador o
    por el `authorize()` del Form Request. Eso incluye los pasos del asistente, que usan `autorizada()`.
  - Las notificaciones se buscan dentro de las del usuario.
- **Vitrina sin sesión:**
  - Pedidos, comprobantes, reseñas, facturas, respuestas a quejas, baja de promociones y cambio de
    contraseña usan enlaces **firmados**.
  - La cuenta del comprador usa `cliente.cuenta`, que además exige que sea de esa tienda.
  - Solo el webhook va sin CSRF.
- **Entrada:**
  - Form Requests en todos los endpoints que escriben.
  - Ningún `Modelo::create($request->all())`.
  - `$fillable` explícito; el único `$guarded` es `['*']` (todo protegido).
- **Salida:**
  - Los `{!! !!}` son solo de `RenderizadorMarkdown`, con `html_input = escape` y
    `allow_unsafe_links = false`.
  - En JavaScript no hay `innerHTML`, `eval` ni `document.write`; el texto entra con `textContent`.
  - CSP con nonce. Los estilos en línea solo se permiten con el servidor de Vite en local.
- **Archivos subidos:**
  - `ImagenSegura` mira el contenido real (finfo más getimagesize), acepta solo JPG, PNG y WebP (no
    SVG) y limita a 6000 px por lado contra las bombas de descompresión.
  - Hay límite de tamaño. Se vuelven a codificar, sin metadatos, con nombre generado.
- **Inicio de sesión:**
  - Límite por correo e IP y por IP. El tiempo de respuesta es igual exista o no el correo.
  - Mensaje genérico. La sesión se rota.
  - El doble factor se limita por usuario (no por sesión, que se podría cambiar). Se registra en la
    bitácora.
  - Las contraseñas piden 10 caracteres con mayúsculas, minúsculas y números (12 con símbolo para la
    plataforma).
  - Google solo con correo verificado.
- **Sesión y transporte:**
  - Cookies `Secure`, `HttpOnly` y `SameSite=Lax`.
  - Caddy termina HTTPS y no confía en los `X-Forwarded-*` del visitante. Nginx los acepta solo de
    la red de Docker.
  - HSTS, `X-Frame-Options`, `nosniff`, `Referrer-Policy` y `Permissions-Policy`. `server_tokens off`.
  - Nginx solo ejecuta `index.php` y niega los archivos ocultos.
- **Webhook de pagos:** los siete controles en orden.
  - Token que identifica.
  - HMAC SHA-256 con `hash_equals` y el secreto de la tienda, con ventana de tiempo.
  - Evento único.
  - Pedido de esa tienda.
  - Confirmación con la API.
  - Monto y moneda.
- **PDF:** Dompdf con `isRemoteEnabled(false)`, así que una factura no puede pedir recursos externos.
- **Salidas a internet:** `Http::` solo va a direcciones fijas (Cloudinary, el webhook simulado y las
  fotos de demostración), nunca a una que escriba el usuario. No hay riesgo de SSRF.
- **Secretos:**
  - `.env`, `.env.docker` y `/auth.json` están ignorados.
  - Búsqueda en todo el historial de Git: no hay llaves privadas, `APP_KEY`, secretos de Google, AWS,
    GitHub ni Cloudinary, ni contraseñas de correo.
  - Las credenciales de pasarela van cifradas con su llave propia.
- **Producción:**
  - `APP_DEBUG=false` y `LOG_LEVEL=warning`.
  - `composer install --no-dev` y `artisan optimize`.
  - MySQL y Redis sin puertos publicados.

## Prueba dinámica contra la VM (solo lectura)

Desde fuera, contra `chapishopy.duckdns.org`, el 03/12/2026 por la noche. La VM corre el código
desplegado (`09cbcf0`), no el de local. No se intentó entrar, no se probó la falla de Laravel (sería
tumbar producción) y no se enviaron inicios de sesión.

| Qué | Resultado |
| --- | --- |
| HTTP | `308` a HTTPS |
| TLS | 1.2 y 1.3. Certificado de Let's Encrypt, vence el 28/02/2027 y Caddy lo renueva. 1.0 y 1.1 no se pudieron probar porque el cliente local ya no los ofrece; Caddy no los acepta por defecto |
| Cabeceras | CSP con nonce, HSTS, `nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` y COOP. Sin `Server`. **HSTS salía dos veces** (hallazgo 8, corregido) |
| Cookies | La de sesión con `Secure`, `HttpOnly` y `SameSite=Lax`. `XSRF-TOKEN` sin `HttpOnly`, como debe ser |
| Puertos | Abiertos solo 22, 80 y 443. Cerrados 3306, 6379, 8088, 9000, 8000, 5173 y 5174, entre otros |
| SSH | Solo llave pública (`Permission denied (publickey)`): no acepta contraseñas |
| Archivos sensibles | `/.env`, `/.env.docker` y `/.git/*` dan `403`. `composer.json`, `artisan`, `auth.json`, los registros, `/storage/*` fuera de las fotos, `/respaldos/`, `phpinfo.php` y `docker-compose.yml` dan `404` |
| Depuración | Sin `_ignition`, Telescope ni Horizon. Las páginas de error son las de la aplicación, sin detalles internos |
| Métodos | `TRACE` da `405` |

## Lo que no cubre

- La prueba dinámica fue de solo lectura y desde fuera: no hubo escaneo de vulnerabilidades
  automatizado ni pruebas de inicio de sesión contra producción.
- El camino de Cloudinary no se probó en vivo (no hay cuenta en local).
- La revisión de JavaScript se hizo buscando patrones peligrosos, no leyendo cada línea.
