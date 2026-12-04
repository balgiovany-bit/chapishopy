# Inspección de ciberseguridad de Chapishopy (03/12/2026)

Revisión del código en local (`main`, sin desplegar), pedida por el usuario: «quiero que le hagas una
inspección de ciberseguridad a la aplicación». Es una **revisión estática** (código, configuración,
dependencias, historial de Git) contrastada con los filtros de seguridad de `CLAUDE.md`. **No** es
una prueba de penetración contra el servidor: tocar la VM pide autorización aparte.

## Resumen

| # | Severidad | Hallazgo | Estado |
| --- | --- | --- | --- |
| 1 | **Alta** | Laravel 13.43.0 tiene la CVE-2026-142610: una validación numérica con un exponente extremo agota CPU y memoria (negación de servicio) | **Corregido en local**: Laravel 13.45.0 |
| 2 | Media | Los comprobantes de transferencia se guardan en el volumen público de imágenes y Nginx los entrega a quien tenga la dirección | Pendiente de decisión |
| 3 | Media | La pasarela simulada está activa en producción (`PASARELA_SIMULADOR=true`) | Intencional para la demostración; se apaga antes de un lanzamiento real |
| 4 | Baja | Rutas `storage/{path}` (GET y PUT) del disco `local` encendidas y sin uso | **Corregido en local** |
| 5 | Baja | Redis sin contraseña | Pendiente (defensa en profundidad) |
| 6 | Baja | Los límites por tienda en checkout, carrito y búsqueda permiten que un atacante distribuido agote el cupo de una tienda | Aceptado por diseño; vigilar |
| 7 | Baja | `credenciales-*.txt` se excluyen solo en `.git/info/exclude`, que no viaja con el repositorio | Recomendación |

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
- **Recomendación:** guardar los comprobantes en un disco privado y entregarlos por un controlador.
  El panel lo haría con la policy del pedido y el comprador con su enlace firmado. Es un cambio
  mediano: una carpeta nueva en el almacén y dos rutas, sin tablas nuevas. **Se pregunta antes.**

### 3. Pasarela simulada en producción

- **Qué:** `.env.docker.example` deja `PASARELA_SIMULADOR=true`, y así está en la VM para que el
  evaluador complete una compra.
- **Riesgo en un lanzamiento real:** la página simulada deja «aprobar» un pago sin dinero.
- **Ya limitado:** solo afecta a las tiendas que eligieron el simulador como método de cobro, y la
  confirmación sigue firmada con el secreto de esa tienda.
- **Recomendación:** apagarlo (`PASARELA_SIMULADOR=false`) en cuanto haya una pasarela real o
  termine la evaluación.

### 4. Rutas `storage/{path}` sin uso (corregido)

- **Qué:** el disco `local` tenía `'serve' => true`. Eso registra las rutas GET y PUT de
  `storage/{path}`, que Laravel protege con URL firmada.
- **Por qué se apagan:** la aplicación nunca las usa, y menos superficie es menos riesgo.
- **Arreglo:** `'serve' => false` en `config/filesystems.php`. Una prueba comprueba que ya no existen.

### 5. Redis sin contraseña

- **Qué:** Redis guarda la sesión, la caché y las colas, y no pide contraseña.
- **Ya limitado:** está solo en la red interna de Docker y su puerto no se publica (MySQL tampoco).
- **Recomendación:** `requirepass` como segunda barrera, con la llave en `.env.docker` y
  `REDIS_PASSWORD`. Al cambiarlo se cierran las sesiones abiertas.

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
- **Recomendación:** moverlos fuera de la carpeta del proyecto, por ejemplo a un gestor de contraseñas.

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

## Lo que no cubre

- Pruebas dinámicas contra el servidor (escaneo de puertos, encabezados reales, TLS). Se hacen con
  autorización, al desplegar.
- El camino de Cloudinary no se probó en vivo (no hay cuenta en local).
- La revisión de JavaScript se hizo buscando patrones peligrosos, no leyendo cada línea.
