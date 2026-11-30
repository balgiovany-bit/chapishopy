# Chapishopy (proyecto tienda-universal): traspaso de contexto

Documento para retomar el trabajo en un chat nuevo sin perder el rumbo.

> **30/11/2026: la marca pasó a ser Chapishopy** (pedido del usuario: «ya no Tienda Universal ni
> TUTI»). Lema por defecto: «Tu tienda en línea, hecha en Guatemala». Cambió todo lo que ven
> comercios y compradores, los datos de ejemplo, las imágenes de Docker (`chapishopy/app`), los
> respaldos (`chapishopy-AAAAMMDD-HHMMSS.sql.gz`) y los ejemplos de la guía (espejo
> `chapishopy.git`, subdominio `chapishopy.duckdns.org`). La cuenta de plataforma de desarrollo es
> ahora `admin@chapishopy.test`. **Se conservan, a propósito, los nombres técnicos**: la carpeta
> `C:\dev\tienda-universal`, el remoto de GitLab y las bases `tienda_universal` y
> `tienda_universal_pruebas`. Nadie los ve, y renombrarlos obliga a mover datos sin ganar nada.
> Donde el resto del documento diga TUTI, léase Chapishopy.
>
> **30/11/2026: la VM existe y está preparada** (sección 7.2, pasos 1 y 2, hechos):
>
> - Google Cloud `e2-standard-2` en `us-south1-a`, Ubuntu 24.04.5, `x86_64`, 2 vCPU, 7.7 GiB, disco de
>   30 GB. IP estática `chapishopy-ip`; `chapishopy.duckdns.org` ya resuelve a ella. Usuario SSH
>   `chapishopy`, con la llave `chapishopy` en la carpeta `.ssh` del equipo del usuario.
> - **El crédito vence el 1/3/2027** (costo estimado de 61.32 USD al mes). Antes de esa fecha hay que
>   tener la mudanza lista (guía, sección 8.2).
> - El usuario dejó apagado el Agente de operaciones de Google y activó instantáneas diarias del disco
>   (`default-schedule-1`). UDP 443 no está abierto, así que no hay HTTP/3 (es opcional).
> - Firewall interno inspeccionado **sin cambios**: `INPUT` con `policy ACCEPT` y sin reglas, `ufw` inactivo.
> - Swap de 2 GiB (autorizada por el usuario) activa y en `/etc/fstab`.
> - Docker 29.10.1 y Compose v5.8.1. El usuario `chapishopy` está en el grupo `docker` y el servicio
>   arranca solo.
> - Llave `~/.ssh/github_despliegue` en la VM, con `~/.ssh/config` para `github.com` y la huella de
>   GitHub verificada. No hace falta mientras el espejo sea público: se clona por HTTPS.
> - **Espejo público:** `https://github.com/balgiovany-bit/chapishopy` (remoto `espejo`). El usuario
>   autorizó subir a él el 30/11. Antes se revisó **todo el historial**, no solo lo pendiente: no hay
>   archivos de secretos ni llaves con valor. GitLab (`origin`) sigue sin tocar.
> - **Los datos de demostración ya no usan la contraseña pública fuera de desarrollo.** Exigen
>   `DEMO_CONTRASENA` y no siembran la cuenta de plataforma (`DatosDemostracionTest`). Antes, sembrar
>   la demostración en la VM dejaba `admin@…` con la contraseña del repositorio y el doble factor sin
>   activar: cualquiera podía activarlo primero y quedarse con la plataforma.
>
> **30/11/2026: desplegado y en línea en `https://chapishopy.duckdns.org`** (7.2, pasos 3 a 6 y 5.1):
>
> - `.env.docker` en la VM con permisos `600`. Las cuatro llaves aleatorias (`APP_KEY`,
>   `PASARELA_LLAVE_CIFRADO` y las dos de MySQL) se generaron en la VM sin mostrarse. El usuario
>   escribió Gmail, `CORREO_CERTIFICADOS` y `DEMO_CONTRASENA`. `DEPENDENCIAS_DESARROLLO=true`.
> - `desplegar.sh` terminó sin errores. Let's Encrypt entregó el certificado y `/up` da 200. HTTP por
>   la IP responde **301** hacia el dominio (la guía decía 308; las dos son redirecciones válidas).
>   Las cabeceras CSP, HSTS, `X-Frame-Options`, `nosniff` y `Referrer-Policy` están presentes.
> - Demostración sembrada con `APP_ENV=demo`: 10 tiendas, 30 productos, 20 usuarios y **0 cuentas de
>   plataforma**.
> - Primer respaldo hecho y cron diario a las 9:30 UTC (3:30 en Guatemala).
> - Ruido esperado: `suscripciones:avisar` escribirá a los `dueno@….test` de las tiendas en prueba
>   cuando se acerque su vencimiento, y Gmail rebotará esos correos a la bandeja del usuario.
>
> **Falta del usuario:** crear la cuenta de plataforma (interactiva, la contraseña se pide sin eco),
> copiar el respaldo a su laptop con `scp` y hacer la prueba del evaluador desde el teléfono.

> **29/11/2026: el servidor será Google Cloud** (prueba gratuita, `e2-standard-2`, amd64, 2 vCPU y
> 8 GB). Oracle se descartó por falta de capacidad. Esta nota manda sobre lo que el resto del
> documento diga de Oracle, de ARM o de recortar a 4 GB.
>
> **Lo que se hizo el 29/11** (sección 7.1, cuatro commits locales):
>
> - La guía de despliegue se adaptó a Google Cloud.
> - Se corrigió un 502 de Nginx que estaba escondido.
> - Se agregaron el respaldo, la restauración y la mudanza a otro servidor, probados de punta a punta.
>
> **Se espera del usuario:** el reporte del servidor y su respuesta sobre la swap de 2 GiB (sección 7.0).

**Estado al 29/11/2026:**

- **Del 27 y 28/11:** personalización de la vitrina, perfil del comprador, ingreso con Google,
  plataforma ampliada (equipo, planes, soporte, comunicados) y los ajustes de la revisión del usuario.
- **Del 29/11:** la infraestructura para Google Cloud, con respaldo y mudanza.

Todo está en **commits locales, sin subir**, por decisión del usuario (28/11). Lo que le toca hacer al
usuario está junto, en la sección 7.0.

## 0. Mensaje para abrir el chat nuevo

Copie y pegue esto como primer mensaje:

> Retomamos el proyecto Chapishopy (nombre técnico Tienda Universal) en
> `C:\dev\tienda-universal`. Antes de hacer nada, lea en este orden: `CLAUDE.md`,
> `docs/traspaso.md` completo y los anexos al final de `docs/diseno-logico-v2.md`.
> Las fases 0 a 9 están cerradas y la 10 está lista, pero falta el servidor: será una VM de Google
> Cloud y la estoy creando yo. No intente conectarse a nada ni desplegar hasta que le pase el reporte.
> Antes de probar, encienda Docker Desktop (MySQL y Mailpit), el servidor y el worker (sección 3).
> Siga la sección 7 del traspaso. Pruebas primero, un commit por cambio, nada de push sin mi
> autorización, y al final deme el reporte.

---

## 1. Resumen en cinco líneas

- **Qué es.** SaaS multi-tenant de comercio electrónico para Guatemala: un solo Laravel donde cada comercio tiene catálogo, inventario, pedidos, cobros y factura electrónica, aislado de los demás por `tienda_id`.
- **Dónde está.** Las fases 0 a 9 están cerradas y probadas. Son **466 pruebas en verde**, y Pint, `composer audit` y `npm audit` pasan limpios.
- **Qué falta para cerrar.** Solo la **fase 10**: publicar en internet. Toda la infraestructura y la documentación están listas. **Oracle Cloud no funcionó**; el servidor será una VM de **Google Cloud** que está creando el usuario (sección 7.1).
- **Lo último que se hizo (27 y 28/11/2026).**
  - **Personalización ampliada de la vitrina** y presentación más suave para la vista (sección 5.4).
  - **Perfil del comprador** e **ingreso con Google** (sección 5.5).
  - **Plataforma ampliada y ajustes de la revisión** (sección 5.6).
  - Symfony subió de parche a 8.1.12 por avisos de seguridad publicados el 25/11.
  - **Correo real con Gmail** configurado en `.env` (correo de prueba aceptado).
  - Todo en **commits locales sin subir**: el usuario pidió el 28/11 que se queden locales (sección 6).
- **Pendiente inmediato.** Lo del usuario, en la sección 7.0:
  - el reporte del servidor de Google Cloud;
  - si autoriza la swap;
  - revisar lo nuevo;
  - la compra de prueba con factura por Gmail.

  **Sin tareas de código abiertas.** Con el reporte en la mano, se sigue la sección 7.2.

**Lea antes de escribir código:**

1. `CLAUDE.md` (raíz): once reglas inviolables, capas, filtros de seguridad, fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño (34 tablas, flujos). **Sus anexos al final** registran, fase por fase, dónde el código difiere del texto y por qué.
3. Este documento.

## 2. Reglas del usuario que no se negocian

Son instrucciones textuales del usuario. Aplican en cada sesión:

1. **"Nada de push hasta que yo lo autorice."** Cada push necesita su propia autorización. Que haya autorizado uno no vale para el siguiente.
2. **Antes de cualquier push**, verifique y repórtelo:
   - Ningún commit pendiente toca `.env`, `.env.docker` ni `auth.json`: `git log origin/main..HEAD --name-only`.
   - El contenido de esos commits no trae llaves, tokens ni contraseñas.
3. **"Un secreto que entra al historial se considera comprometido aunque después se borre."** Si pasa, se rota. Borrarlo no basta.
4. **"Todavía no existe la VM. No intente conectarse a nada ni ejecutar el despliegue."** Sigue vigente hasta que el usuario entregue el acceso.
5. **El usuario delega.** Lo dijo así: "decida usted y continúe; solo deme el reporte". Pregunte solo lo de la sección 10 de `CLAUDE.md`, es decir:
   - el modelo de datos o una tabla nueva;
   - una dependencia nueva;
   - la estrategia multi-tenant o los guards;
   - impuestos o el XML del DTE;
   - cualquier atajo de seguridad.
6. **Al darle instrucciones al usuario**, un solo comando por mensaje, y se espera su salida antes de seguir.
7. **Tono del reporte final.** En español, claro, con lo que se hizo, lo que se verificó y lo que falta.

## 3. Entorno local (verificado el 28/11/2026)

| Qué | Dónde |
| --- | --- |
| Proyecto | `C:\dev\tienda-universal`. Se trabaja con el **PHP 8.4 del host**, no dentro de Docker |
| MySQL | Contenedor `bal_prestamo_mysql`, puerto **3311** (compartido con otro proyecto) |
| Bases | `tienda_universal` (desarrollo, con datos de ejemplo) y `tienda_universal_pruebas` (configurada en `phpunit.xml`). Las pruebas corren contra MySQL, no SQLite |
| Correo | **Gmail real** desde el 27/11 (`smtp.gmail.com:587`, contraseña de aplicación del usuario en `.env`, remitente `${MAIL_USERNAME}`). Los correos salen de verdad: no encole correos a direcciones de los datos de ejemplo que puedan existir. Mailpit (`tienda_mailpit`, <http://127.0.0.1:8025>) queda para volver a pruebas locales cambiando `MAIL_HOST`/`MAIL_PORT` |
| Docker | Si la sesión de Windows se reinicia, Docker Desktop queda apagado: enciéndalo (o `Start-Process "C:\Program Files\Docker\Docker\Docker Desktop.exe"`) y luego `docker start bal_prestamo_mysql tienda_mailpit` |
| Credenciales de desarrollo | `credenciales-desarrollo.txt` en la raíz (fuera de Git) |
| Sesión, caché, colas | `database` en desarrollo. Redis se usa en el `docker-compose` |
| Cloudinary | Sin credenciales: se usa `AlmacenSimulado` |
| Remoto | `https://gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git` |

**Si las pruebas fallan con "conexión rechazada"**, Docker Desktop está apagado. Enciéndalo y luego:

```bash
docker start bal_prestamo_mysql tienda_mailpit
```

**Para ver la aplicación funcionando** hacen falta dos procesos en segundo plano:

```bash
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work --tries=5 --sleep=1 --memory=256
```

Sin el worker:

- el pago con tarjeta del simulador se queda pendiente;
- no se emiten facturas;
- no salen correos.

Después de cambiar código o `.env`, **reinicie el worker**.

**Comandos frecuentes:**

```bash
php artisan test                      # 467 pruebas; tarda unos 2 minutos
vendor/bin/pint                       # formato
composer audit && npm audit           # antes de cada entrega
npm run build                         # recursos (las pruebas no lo necesitan)
php artisan inventario:verificar      # integridad del stock contra su libro de movimientos
php artisan schedule:work             # tareas programadas en desarrollo
```

**Cuentas de desarrollo.** Todas usan la contraseña `Contrasena-Prueba-2026`. El dueño y el administrador activan el doble factor en su primer ingreso.

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@chapishopy.test` |
| Panel, dueño | `/panel/ingresar` | `dueno@cafe-antigua.test` (también `dueno@{slug}.test` de las otras 9 tiendas) |
| Panel, empleado | `/panel/ingresar` | `empleado@{slug}.test` |
| Vitrina | `/tienda/{slug}` | Sin cuenta, o con la cuenta del comprador en `/tienda/{slug}/cuenta` |

Tiendas de ejemplo para la vitrina:

- `cafe-antigua` (clásica), `textiles-xela` (moderna) y `ceramica-chinautla` (minimalista).
- `huerto-atitlan` está en borrador y responde 404.
- `moda-zona-viva` está suspendida y muestra un aviso.

## 4. Estado por fase

| # | Fase | Estado | Prueba que lo demuestra |
| --- | --- | --- | --- |
| 0 | Entorno | ✅ | — |
| 1 | Fundación multi-tenant y plataforma | ✅ | `AccesoCruzadoUsuariosTest` (403), `ImpersonacionTest` |
| 2 | Catálogo con variantes | ✅ | `CierreFaseDosTest`, `AccesoCruzadoCatalogoTest` |
| 3 | Vitrina pública | ✅ | `CierreFaseTresTest`, `AccesoCruzadoCarritoTest` |
| 4 | Checkout y logística | ✅ | `ConcurrenciaUltimaUnidadTest` (dos procesos reales), `CheckoutTest` |
| 5 | Pagos | ✅ con simulador | `CierreFaseCincoTest`, `WebhookPasarelaTest` (los 7 controles), `PagoTardioTest`, `ConciliacionPagosTest` |
| 6 | Facturación FEL | ✅ con certificación simulada | `CierreFaseSeisTest` (FACT y FPEQ), `CalculadoraFiscalTest` |
| 7 | Devoluciones | ✅ | `DevolucionesTest` (parcial, reingreso, NCRE) |
| 8 | Correos y canales | ✅ en Mailpit | `CorreosTransaccionalesTest` (factura con PDF adjunto), `CarritoAbandonadoTest` |
| 9 | Endurecimiento y carga | ✅ | `docs/prueba-de-carga.md` (k6, 150 usuarios), `InventarioIntegroTest` |
| 10 | Despliegue y documentación | ⏳ **Lista, falta el servidor** (Google Cloud, lo está creando el usuario) | Se cierra cuando el evaluador entra desde su teléfono y completa una compra |

**Comprobado en vivo**, además de las pruebas:

- Compra con tarjeta en el simulador → webhook → pedido pagado → factura en PDF.
- Correos en Mailpit con el PDF adjunto.
- Cuenta del comprador: reclamarla desde el correo y aislamiento de sesión entre tiendas.

## 5. Qué se construyó y dónde está

### 5.1 Por fase

| Fase | Lo esencial | Dónde |
| --- | --- | --- |
| 1 | `ContextoTienda` (scoped) + scope `AmbitoTienda` que **falla cerrado** + trait `PerteneceATienda`. Tres guards: `web`, `cliente`, `plataforma`. Doble factor TOTP, impersonación de 30 minutos, auditoría, planes y suscripciones | `app/Multitienda/`, `app/Servicios/Autenticacion/`, `app/Servicios/Plataforma/` |
| 2 | Productos, opciones (máximo 3), variantes con huella, inventario con libro de movimientos y descuento atómico | `app/Servicios/Catalogo/` |
| 3 | Vitrina con tres plantillas, caché por tienda, carrito con cookie, páginas en Markdown | `app/Servicios/Vitrina/`, `app/Servicios/Contenido/` |
| 4 | Checkout atómico, contadores con bloqueo, envíos, puntos de retiro, cupones, estados del pedido | `app/Servicios/Pedidos/` |
| 5 | Pagos: tarjeta en el simulador, transferencia con comprobante y contra entrega. Webhook con los 7 controles. Credenciales cifradas con llave propia | `app/Servicios/Pagos/` |
| 6 | IVA hacia adentro con un solo redondeo; XML `fel/0.2.0`; certificador simulado; PDF con QR generado del XML | `app/Servicios/Fiscal/` |
| 7 | Devoluciones parciales, NCRE con `ReferenciasNota`, anulación al cancelar | `app/Servicios/Devoluciones/` |
| 8 | Seis correos por un solo job, `EnviarCorreoDeTienda`; carrito abandonado; reseñas; `feed.xml`; WhatsApp | `app/Mail/`, `app/Jobs/` |
| 9 | Docker con Nginx, 2 réplicas de PHP-FPM, worker, scheduler, MySQL y Redis; k6; `inventario:verificar` | `docker/`, `docker-compose*.yml`, `tests/carga/` |
| 10 | Caddy con HTTPS, `scripts/desplegar.sh`, guías de despliegue, manual y documento final | `docker-compose.produccion.yml`, `docs/` |

### 5.2 Después de la fase 10

Todo está descrito en el último anexo del diseño:

- **`pagos:conciliar`**, cada 5 minutos. Recupera los pagos cuyo webhook nunca llegó, preguntándole a la pasarela. Comparte la lógica con el webhook en `ServicioPagos::aprobarSiLaPasarelaConfirma`.
- **Módulo Clientes** del panel: `Panel/ClienteController` y `ClientePolicy`.
- **Cuenta del comprador** en `/tienda/{slug}/cuenta`:
  - Usa el guard `cliente` y los middlewares `cliente.cuenta` y `cliente.invitado`.
  - Verificación por correo, recuperación de contraseña y reclamo de la cuenta de invitado.
  - El enlace de contraseña es de un solo uso: se firma con un HMAC de la contraseña vigente.
  - El checkout invita a ingresar (`volver=checkout`) y regresa al checkout.
- **Tableros.** El del comercio muestra ventas, lo que espera atención y el poco stock. El de plataforma muestra agregados de todas las tiendas, recorridas dentro de su ámbito.
- **Pulido de interfaz.** El paso "Configure envíos y cobros" del tablero es real.

### 5.3 Último tramo (26/11/2026)

**Redimensionado para la VM de 2 OCPU y 12 GB.** Los valores están en `docker-compose.yml`, `docker/php/www.conf` y `docker/php/php.ini`. La justificación de cada uno está en `docs/despliegue.md`, sección 2.1.

> Este reparto se hizo para Oracle y **se conserva sin recortar** en la VM de Google Cloud de 8 GB
> (decisión del usuario, 29/11/2026). Ver la sección 7.1.

| Servicio | Memoria | CPU | Valor clave |
| --- | ---: | ---: | --- |
| mysql | 2 560 MiB | 1.5 | Buffer pool de 1 536 MiB en **una** instancia; `performance_schema` apagado; `max_connections` 100 |
| app1 / app2 | 1 024 MiB c/u | 1.0 | `pm.max_children` 8, `pm.max_requests` 300, opcache 128 MiB |
| worker | 512 MiB | 0.75 | `--memory=200` |
| scheduler | 384 MiB | 0.5 | — |
| redis | 512 MiB | 0.5 | `maxmemory` 256 MiB con `volatile-lru` |
| caddy | 256 MiB | 0.5 | — |
| web (Nginx) | 128 MiB | 0.5 | — |
| **Total** | **6 400 MiB** | | Quedan 5 888 MiB para el sistema, Docker, la caché de disco y la construcción de imágenes |

Además:

- **Imágenes arm64.** Todas las imágenes tienen variante oficial `linux/arm64`, verificado en Docker Hub.
- **iptables de Oracle.** `docs/despliegue.md`, sección 2, paso 4:
  - Calcula la posición del `REJECT` e inserta las reglas antes.
  - Las guarda **antes** de instalar Docker.
  - `scripts/desplegar.sh` avisa si faltan.
- **Prueba de carga.** Su único umbral es `errores_aplicacion = 0`. El criterio de éxito tiene 4 condiciones y está en `docs/prueba-de-carga.md`. Se comprobó en local con los topes aplicados: 1 187 pedidos, edición limitada 50 de 50, cero errores.
- **Marca** (hoy Chapishopy; ver la nota del 30/11 al inicio).
  - Sale de `APP_NAME="Chapishopy"` y de `config('plataforma.lema')` (`PLATAFORMA_LEMA`, cuyo valor por defecto es "Tu tienda en línea, hecha en Guatemala"). Ninguna vista lleva el nombre escrito, y `MarcaPlataformaTest` lo vigila.
  - El prefijo de la cookie de sesión, de la caché y de Redis se deriva de `APP_NAME` y pasó a `chapishopy-`. Cambiar el nombre después de abrir al público cierra las sesiones y deja huérfanos los trabajos en cola.

### 5.4 Personalización de la vitrina (27/11/2026)

El usuario pidió una vitrina "bonita pero no cansada para la vista" y que el comercio pueda personalizarla a fondo. Detalle técnico en el último anexo del diseño; uso en el manual (sección "Vitrina").

- **Sin cambios al modelo de datos.** Todo va como JSON en `tienda_configuraciones`, clave `vitrina_personalizacion`. Lo lee `ServicioApariencia::personalizacion()` y lo normaliza `PersonalizacionVitrina`, que valida contra listas blancas al guardar y otra vez al leer.
- **Qué puede cambiar el dueño:** tipografía, esquinas, fondo, portada suave o intensa con textos propios, anuncio, secciones y su orden, ventajas con ícono, "Sobre nosotros", forma de las fotos, productos por fila, descripción corta, pie, redes y botón de WhatsApp.
- **Panel → Apariencia** en cinco partes, con ocho paletas sugeridas y vista previa en vivo (`panel/apariencia/vista-previa.blade.php`, lógica en `resources/js/contenido/contenido.js`).
- **Por defecto, más descanso visual:** portada suave, fondo marfil, pie claro. La franja fija de la plantilla clásica ahora es el anuncio configurable.
- **CSS:** atributos `data-*` en el `<body>` y variables (`rounded-caja`, `rounded-control`, `bg-fondo-tienda`, `font-titulos`). Toda vista nueva de la vitrina debe usarlas en lugar de `rounded-2xl` o `font-serif` fijos.
- **Fuentes:** Lora y Nunito en `vite.config.js`. Los alias son `instrument-sans`, `lora` y `nunito` (no el nombre de la familia).
- **Comprobado en vivo:** capturas de las tres vitrinas, de la pantalla de apariencia y de una vitrina personalizada.

### 5.5 Perfil del comprador e ingreso con Google (27/11/2026)

Detalle en el último anexo del diseño; uso en el manual (sección 2).

- **Perfil** en `/tienda/{slug}/cuenta`: datos (nombre, teléfono, NIT), hasta cinco direcciones con una principal y cambio de contraseña. El checkout se llena con el NIT y la dirección principal. Sin cambios al modelo.
- **Ingreso con Google**, autorizado por el usuario: dependencia `laravel/socialite` y columna `clientes.google_id` (migración `2026_12_05_000001`, ya aplicada en la base de desarrollo).
- **Está apagado** mientras `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` estén vacíos: sin botón y con las rutas en 404. Las credenciales las crea el usuario (7.0).
- **Retorno único:** `/cuenta/google/retorno`. Es la URI que se registra en Google Cloud.
- **Credenciales de desarrollo:** `credenciales-desarrollo.txt` en la raíz, excluido de Git solo en esta máquina (`.git/info/exclude`). No lo suba ni lo copie a la VM.

### 5.6 Plataforma ampliada y ajustes de la revisión (27 y 28/11/2026)

Todo autorizado por el usuario; detalle en el último anexo del diseño y en el manual.

- **Equipo de plataforma con roles** (superadministrador, soporte, monitoreo) en Plataforma → Equipo.
- **Planes editables** con funciones de personalización por plan. La migración dejó **Gratis** solo con lo básico, **Emprendedor** con todo menos quitar la marca y **Comercio** con todo. Por eso Café de Altura Antigua (plan Gratis) ya no muestra tipografías extra, redes ni WhatsApp.
- **Centro de soporte y quejas**: comercios desde el panel; compradores desde «Quejas y sugerencias», con enlace firmado; bandeja común del equipo.
- **Comunicados** a todos los paneles, y **avisos de suscripción** por correo (`suscripciones:avisar`, cada hora).
- **Paquetería**: lista de empresas, empresa y guía obligatorias al despachar, etapas para el comprador. Los enlaces de rastreo (`plataforma.transportistas`) están vacíos hasta confirmarlos con cada empresa.
- **Marcas**, **descripción y rubro** de la tienda y **directorio** `/tiendas`.
- **Ajustes de la revisión**:
  - «Dirección» pasó a llamarse «Enlace» y se genera solo.
  - El botón de guardar se activa solo con cambios.
  - Flujo de subcategorías, aviso de últimas unidades y tarjetas aceptadas.
  - Reinicio del doble factor por soporte.
  - Detalles del producto.
- **Trampas nuevas (sección 9):**
  - Después de una petición con `auth:plataforma`, `actingAs($usuario)` sin guard autentica en `plataforma`. En pruebas que cambian de área, use `actingAs($usuario, 'web')`.
  - `preg_replace` con un patrón mal escapado devuelve `null`, y `file_put_contents` deja el archivo vacío. Así se vaciaron dos veces `bootstrap/app.php` y `config/cache.php` (restaurados desde Git). Edite con la herramienta de edición, no con scripts.

## 6. Repositorio

- **Los commits se quedan locales.** El 28/11 el usuario primero pidió subir y enseguida corrigió: "que los commits sean locales". `origin/main` sigue en `29bedc5`. Al 29/11 hay 33 commits locales, contando la actualización de este traspaso; liste con `git log --oneline origin/main..HEAD`.
- **No haga push** hasta que el usuario lo autorice de nuevo de forma expresa (regla 1 de la sección 2).
- Verificación ya hecha el 28/11, para cuando se suba:
  - Ningún commit toca `.env`, `.env.docker`, `auth.json` ni el archivo de credenciales.
  - El contenido no trae llaves: solo contraseñas inventadas de las pruebas y las llaves de Google vacías en los `.example`.
  - Repítala antes de subir, porque puede haber commits nuevos.
- Los commits de pruebas que "aún fallan" van seguidos de su implementación.

**Antes de subir**, repita la verificación de la sección 2. Compruebe también el remoto (`git remote get-url origin`) y la raíz (`git rev-parse --show-toplevel`).

## 7. Lo que falta, en orden

### 7.0 Lo que le toca al usuario (lista rápida)

Nada de esto lo puede hacer el asistente. El detalle de cada punto está en la subsección indicada.

0. **Correo con Gmail: configurado el 27/11.** El correo de prueba salió y Gmail lo aceptó; `MAIL_FROM_ADDRESS` es `${MAIL_USERNAME}`. Falta la **compra de prueba con su correo** para ver la factura con el PDF en su bandeja (7.3). Recuerde encender el worker (`php artisan queue:work`).
1. **Revisar lo nuevo** (5.4 a 5.6). Con `php artisan serve` corriendo:
   - Como dueño (`/panel/ingresar`, `dueno@cafe-antigua.test`): **Apariencia**, **Marcas**, **Soporte y quejas** y la descripción y el rubro en **Mi tienda**.
   - Como administrador (`/plataforma/ingresar`): **Equipo**, **Planes**, **Soporte y quejas** y **Comunicados**.
   - En la vitrina: `/tiendas` y «Quejas y sugerencias».
   - Diga qué cambiaría.
2. **Revisar el reparto de funciones por plan** en Plataforma → Planes. Si quiere que una tienda de ejemplo muestre todo para la demostración, súbala de plan o edite el plan Gratis.
3. **Confirmar los enlaces de rastreo** de cada empresa de paquetería (si los conoce) para llenar `plataforma.transportistas`.
4. **Decidir cuándo subir** los commits locales (sección 6). Por ahora pidió que se queden locales.
5. ✅ **Proveedor elegido: Google Cloud** (7.1). Oracle falló por capacidad.
6. **Crear la VM en Google Cloud** (lo está haciendo en otra sesión). Siga `docs/despliegue.md`, sección 2, pasos 1 a 4:
   - **IP estática** antes de crear el subdominio;
   - TCP 22, 80 y 443 en el firewall de la VPC;
   - SSH con llave.

   Luego cree el subdominio en DuckDNS y el espejo **vacío** en GitHub, y entregue el reporte del servidor (7.1).
6.1. **Decidir la swap de 2 GiB en la VM** (guía, sección 2, paso 6). Es un cambio en la VM, aunque no toca el firewall. Se propuso porque con 8 GB el margen sobre los topes es de 1 792 MiB, y construir las imágenes llega a 2 GiB. **Sin respuesta todavía.**
6.2. **Guardar `APP_KEY` y `PASARELA_LLAVE_CIFRADO`** del `.env.docker` de la VM en un gestor de contraseñas, en cuanto se generen (guía, sección 8.1). Sin ellas, un respaldo de la base no sirve: nadie pasa el doble factor y las credenciales de pasarela no se pueden leer.
6.3. **Copiar los respaldos fuera de la VM** con `scp`, al menos una vez por semana y siempre antes de que cierre la prueba de Google Cloud (90 días desde que creó la cuenta).
7. **Activar Google para los compradores** (5.5), cuando quiera:
   - En <https://console.cloud.google.com> cree un proyecto y configure la **pantalla de consentimiento OAuth** (tipo externo; nombre Chapishopy; solo los permisos básicos `email`, `profile` y `openid`).
   - En **Credenciales → Crear credenciales → ID de cliente de OAuth → Aplicación web**, registre como URI de redirección autorizada `http://localhost:8000/cuenta/google/retorno` (pruebas) y, cuando exista el dominio, `https://SU-DOMINIO/cuenta/google/retorno`.
   - Escriba usted mismo `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` en `.env` (y luego en `.env.docker`). Nunca por el chat. Para probar en local, entre por `http://localhost:8000`, no por `127.0.0.1`, o registre también esa dirección.
8. **Hacer la prueba del evaluador** desde un teléfono para cerrar la fase 10 (7.2, paso 8).
9. **Gestiones con terceros**, que no bloquean la entrega (7.5): sandbox de la pasarela real (también para cobrar la suscripción al registrarse), contrato FEL, credenciales de Cloudinary y precios definitivos de los planes.

### 7.1 El servidor: Google Cloud (decidido el 29/11/2026)

**Qué pasó con Oracle.** La tarjeta y la verificación pasaron. Falló la capacidad: "Capacidad insuficiente en la unidad VM.Standard.A1.Flex" en los tres dominios de disponibilidad de Ashburn, y la región principal de la cuenta no se puede cambiar. Azure for Students y DigitalOcean del Student Pack también quedan fuera, porque piden un correo institucional.

**Lo decidido por el usuario:**

- **La máquina.** Google Cloud, prueba gratuita (300 dólares por 90 días). `e2-standard-2` con Ubuntu 24.04, **amd64**, 2 vCPU, 8 GB de RAM y 30 GB de disco, IP pública y TCP 22, 80 y 443 abiertos en el firewall de la VPC.
- **Si Google rechaza la tarjeta**, un VPS de Hetzner de unos 10 dólares al mes, también amd64.
- **Topes sin recortar.** Se mantienen las **dos réplicas** y los 6 400 MiB. El perfil de 3,5 GB para 4 GB nunca se aplicó y ya no hace falta.
- **TLS.** Se queda como está: Caddy con Let's Encrypt contra DuckDNS. Nada de túneles ni de Tailscale. **No se toca el Caddyfile.**
- **Imágenes.** Siguen siendo multiarquitectura; el despliegue real es amd64.
- **Nunca se pasa a cuenta de pago.** Al cerrarse la prueba, la VM se detiene. Por eso el respaldo y la restauración tienen que estar **probados antes** de que haga falta mudarse.
- **Firewall interno.** No se toca `ufw` ni `iptables` en la VM hasta inspeccionarlos con el reporte en la mano.

**Lo que ya se hizo en local el 29/11** (commits locales, sin subir):

| Commit | Qué |
| --- | --- |
| `318f8b3` | **Guía para Google Cloud.** Cubre la VM `e2-standard-2`, el firewall de la VPC, la **IP estática** (la efímera cambia al detener la VM), el SSH, la revisión del firewall interno **sin cambiarlo**, 2 GiB de swap (pendiente de autorización) y Docker. Hetzner queda como respaldo. `desplegar.sh` solo avisa por `iptables` si `INPUT` rechaza por defecto (antes avisaba en falso fuera de Oracle). Se actualizaron el diseño, `prueba-de-carga.md`, `documento-final.md` y el README. Los **valores no cambiaron**, solo los comentarios |
| `ef3e552` | Este traspaso, con la decisión |
| `2eb8a65` | **Nginx vuelve a resolver `app1` y `app2`** (`resolve` en el upstream, con `resolver 127.0.0.11` y `zone`). Antes guardaba la IP del arranque: si un despliegue o una restauración recreaba PHP sin recrear Nginx, la tienda daba 502. Se encontró al probar el respaldo. Comprobado: tras recrear solo PHP, `/up` siguió en 200 |
| `4e745f2` | **Respaldo, restauración y mudanza.** `scripts/respaldar.sh`, `scripts/restaurar.sh` y las secciones 8.1 y 8.2 de la guía. `respaldos/` queda fuera de Git y de la imagen |

**Cómo se probó el respaldo** (29/11, en local):

- Proyecto de Docker aparte, `-p tutiprueba`, con la imagen reconstruida.
- 1 104 pedidos generados con k6.
- Respaldo, `down -v`, despliegue vacío y restauración: 15 s.
- `CHECKSUM TABLE` idéntico en las 52 tablas, inventario íntegro y vitrina en 200.
- Se rechazan un archivo truncado, una confirmación equivocada y la falta del argumento.
- La rotación funciona.
- Todo lo de la prueba se borró: contenedores, volúmenes, red y `respaldos/`.

No se corrió `php artisan test`, porque no cambió código PHP: siguen las 466 de la última corrida.

**Lo que conviene saber del servidor:**

- **CPU.** En Google, 2 vCPU son dos hilos de un mismo núcleo: cerca de la mitad del procesador de la VM de Oracle. La prueba de carga se puede saturar más, pero su criterio no mide la velocidad: mide que el inventario quede íntegro.
- **No conviene una máquina más grande.** La `e2-standard-2` cuesta unos 50 a 60 dólares al mes (estimación, sin verificar en la calculadora de precios) y cabe en el crédito. Una de 4 vCPU lo agotaría antes de los 90 días.
- **Correo.** Google bloquea la salida por el puerto 25. Gmail usa el 587, que sí sale.

**Se espera del usuario el reporte del servidor:**

- la salida de `lsb_release -d`, `uname -m`, `free -h`, `nproc` y `df -h /`;
- la IP, el usuario SSH y la prueba de `ssh`;
- el subdominio de DuckDNS ya apuntando;
- la URL del espejo vacío en GitHub.

### 7.2 Publicar en el servidor: cierra la fase 10 (espera al usuario)

**No empiece hasta que el usuario entregue el reporte del servidor.** La guía completa es `docs/despliegue.md`, ya adaptada a Google Cloud. La adaptación local está hecha y los topes no se recortan (7.1).

Lo que hace el usuario está en la sección 2 de la guía, pasos 1 a 4, más DuckDNS (sección 3) y el espejo vacío (sección 1). Luego entrega el reporte.

Después, **lo que se hace con el acceso**. Guíe al usuario un comando a la vez:

1. **Firewall dentro de la VM: solo mirar.** Sección 2, paso 5 de la guía: `sudo iptables -L INPUT -n --line-numbers` y `sudo ufw status`. En Google Cloud se espera `INPUT` abierto y `ufw` inactivo. Si no es así, se detiene y se consulta con el usuario antes de cambiar nada.
2. **Swap de 2 GiB** (paso 6), solo si el usuario la autorizó (7.0, punto 6.1). Luego **confirmar `x86_64`** (paso 7) e **instalar Docker** (paso 8).
3. **Subir al espejo y clonarlo.** Subir al espejo es un push: necesita la autorización expresa del usuario (sección 6). Después, crear `.env.docker` a partir de `.env.docker.example` con llaves **nuevas**, nunca las de desarrollo. El usuario guarda `APP_KEY` y `PASARELA_LLAVE_CIFRADO` en su gestor de contraseñas (7.0, punto 6.2).
4. **Desplegar** con `./scripts/desplegar.sh`.
5. **Crear la cuenta de plataforma** con `php artisan plataforma:crear-administrador`, dentro del contenedor.
5.1. **Respaldo diario:**
   - la línea de cron de la guía, sección 8.1;
   - un primer `./scripts/respaldar.sh` a mano;
   - el usuario lo copia a su laptop con `scp`, para comprobar que el camino funciona.
6. **Comprobar desde fuera:**
   - `curl -I http://IP` debe dar 308;
   - `https://DOMINIO/up` debe dar 200.
7. **Opcional: la prueba de carga contra la VM**, antes de abrir al público. Siga `docs/prueba-de-carga.md`, sección "Cómo correrla contra la VM":
   - Ponga el correo en modo registro (`MAIL_MAILER=log`) y suba los límites de tasa.
   - Al terminar, `down -v` y despliegue de nuevo.
8. **Prueba del evaluador** (sección 7 de la guía): una compra completa desde un teléfono. Con eso se cierra la fase 10.

### 7.3 Correo real con Gmail (espera al usuario)

1. ✅ La contraseña de aplicación está en `.env` (la escribió el usuario; nunca se pidió por el chat). Se corrigieron `MAIL_HOST`, `MAIL_PORT` y `MAIL_FROM_ADDRESS="${MAIL_USERNAME}"`, y el correo de prueba a su propio Gmail fue aceptado. En la VM habrá que ponerla en `.env.docker` igual.
2. ⏳ **Falta:** con el worker corriendo, el usuario compra en `/tienda/cafe-antigua` con su correo y pago con tarjeta (simulador). Confirme que llegan la confirmación y la factura con el PDF. Si no llegan, revise el log del worker y la carpeta de spam.

### 7.4 Afinar detalles con el usuario

El usuario lo pidió así: "termina todo y luego solo afinamos detalles". Cuando proponga ajustes de interfaz o de flujo:

- aplique la misma disciplina de siempre: prueba, commit propio, Pint;
- revise con la lista de la sección 8 de `CLAUDE.md`.

### 7.5 Dependen de terceros (no bloquean la entrega)

| Pendiente | Mientras no esté |
| --- | --- |
| Sandbox de una pasarela real (Recurrente u otra) | Se cobra con el simulador. La pasarela real entra como otra implementación de `PasarelaPagos`, sin tocar el webhook |
| Contrato con un certificador FEL | Facturas con `CertificadorSimulado`, sin validez fiscal (el PDF lo advierte) |
| Credenciales de Cloudinary | Las imágenes usan `AlmacenSimulado` |
| Fuente oficial de códigos INE de municipio | Quedan vacíos |
| Precios definitivos de los planes | Provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449 |

Lo que quedó sin confirmar del esquema FEL está en los anexos de las fases 6 y 7.

## 8. Decisiones ya tomadas (no reabrir sin preguntar)

1. El correo de `users` es **único global**, no por tienda.
2. Roles:
   - `administrador`: gestiona catálogo y páginas igual que el dueño, pero no usuarios, datos de la tienda, apariencia ni credenciales;
   - `empleado`: solo consulta.
3. Plantillas de vitrina: `clasica`, `moderna` y `minimalista` (enum `PlantillaVitrina`).
4. Doble factor con QR generado en el servidor (`bacon/bacon-qr-code`), con `Cache-Control: no-store`.
5. **Borrado lógico en llaves únicas** con la columna generada `vigente`. Toda tabla nueva con borrado lógico y llave única usa ese patrón.
6. En el panel, un registro de otra tienda responde **403**; en la vitrina, **404**.
7. Una tienda nace en `borrador`. El dueño la publica; la plataforma la suspende o reactiva.
8. **Páginas en Markdown**, mostradas solo con `RenderizadorMarkdown`. Es la única salida `{!! !!}` permitida.
9. **Caché.** `cache.serializable_classes` es una lista blanca, y toda llave lleva la tienda.
10. **Servicios sin estado de tienda.** Ningún singleton guarda una `Tienda`; lo vigila `ServiciosSinEstadoDeTiendaTest`.
11. **Jobs:**
    - Reciben `int $tiendaId` y los ids que necesiten, nunca modelos.
    - Ejecutan todo dentro de `ContextoTienda::ejecutarEn`.
    - Se despachan con `afterCommit`.
12. **Contadores** propios en `contadores`. Nacen con la tienda (`ServicioContadores::asegurar`).
13. **Pago tardío.** Un pedido `CANCELADO` que recibe su pago pasa a `REVISION`, y solo lo hace el sistema.
14. **NIT y CUI** se validan con algoritmo propio, porque no hay API pública gratuita.
15. **Facturación:**
    - IVA hacia adentro (÷ 1.12) con un solo redondeo, repartido por mayor residuo; FPEQ sin desglose.
    - El PDF no se guarda: se genera del XML al descargarlo.
16. `DEVUELTO` lo pone solo el sistema y no libera stock.
17. **Marca Chapishopy** (30/11/2026; antes TUTI, del 26/11), según la sección 5.3.
18. **Ingreso con Google** (27/11/2026) con Socialite y `clientes.google_id`, solo correos verificados y retorno único reenviado a la tienda (5.5).
19. **No hay superusuario sin ámbito.** El usuario preguntó el 27/11 por uno que "pueda hacer de todo": el administrador de plataforma ve los agregados, la bitácora y las tiendas, y opera dentro de una tienda solo por impersonación (30 minutos, con motivo y registrada). Un acceso que salte el ámbito contradice `CLAUDE.md` (sección 5) y se pregunta antes.
20. **Servidor** (29/11/2026, decisión del usuario):
    - **Google Cloud**, prueba gratuita, `e2-standard-2` amd64 de 2 vCPU y 8 GB; si se rechaza la tarjeta, Hetzner amd64.
    - **Los topes no se recortan:** dos réplicas y 6 400 MiB.
    - **TLS** con Caddy y Let's Encrypt contra DuckDNS, sin túneles. **El Caddyfile no se toca.**
    - **Nunca se pasa a cuenta de pago.** Al cerrar la prueba, se muda la aplicación con la guía, sección 8.2.
    - **El firewall interno** de la VM no se toca sin inspeccionarlo antes.

## 9. Trampas aprendidas (evitan horas de depuración)

### Multi-tenant y pruebas

- **Orden de middleware.** La tenencia corre **antes** de `SubstituteBindings` (`prependToPriorityList`).
- **`auth` corre antes que `tienda.publica`.** Por eso la cuenta del comprador usa middlewares propios y `ServicioCuentaCliente::actual()`. Nunca use `Auth::guard('cliente')->user()` a secas: en las pruebas conserva al usuario de la petición anterior.
- **`tests/TestCase.php`** reinicia las instancias *scoped* y los controladores de las rutas en cada petición. Sin eso, se mezclaban tiendas.
- **Datos de prueba.** Cree modelos operativos dentro de `$this->enTienda(...)` y siempre al menos dos tiendas.
- **Atributos al seleccionar columnas.** `preventLazyLoading` y `preventAccessingMissingAttributes` están activos: incluya `tienda_id` y todo lo que la vista use.
- **`select()` después de `withCount` o `withSum`** borra los agregados. Ponga el `select()` antes.
- **Cookies en pruebas.** No viajan solas entre peticiones: use `withCookie`. Para otro visitante, `$this->defaultCookies = []`.
- **Avisos flash.** Si no se sigue la redirección, el aviso aparece en la petición siguiente. Use `flushSession()`.
- **Búsqueda FULLTEXT.** No ve filas sin confirmar, así que sus pruebas usan `DatabaseTruncation`.
- **Concurrencia real.** `tests/Concurrencia/comprar.php` lanza procesos hijos y solo corre contra la base de pruebas.
- **Pruebas que adelantan meses** vencen la suscripción. Mueva las fechas de los datos, no el reloj, y use mitad de mes.
- **Facturas en pruebas.** La cola es síncrona. Para probar fallas del certificador, use `Queue::fake()` y corra el job a mano.
- **Memoria.** Cada pedido pagado genera su PDF; `phpunit.xml` fija 512 MB.
- **Texto con tildes.** Use `mb_substr`, no `substr`.

### Código

- **Prohibido:** `DB::table`, `DB::raw`, `whereRaw`, `orderByRaw` y `withoutGlobalScopes`. Un `grep` lo verifica antes de cada commit.
- **Dinero.** Siempre como cadena con `bcmath`; para mostrarlo, `<x-dinero>` o `Dinero::formatear`.
- **CSP.** Nada de `style=""` ni `on*` en línea. Colores dinámicos con variables CSS en `<style nonce>`.
- **Blade.** Un `@php(...)` corto antes de un bloque `@php ... @endphp` rompe la compilación.
- **Transacciones.** No calcule bcrypt ni nada lento dentro de una transacción con bloqueos: la prueba de carga lo encontró.
- **`<x-fecha>`.** Sin espacios dentro de `<time>`.

### Infraestructura y herramientas

- **Worker.** Carga el código una sola vez: reinícielo después de cada cambio.
- **Docker Compose.** Siempre con `--env-file .env.docker`. En Git Bash, anteponga `MSYS_NO_PATHCONV=1` para rutas como `/scripts`.
- **MySQL con varias instancias de buffer pool** redondea su tamaño hacia arriba (1 536 → 2 048). Por eso va `--innodb-buffer-pool-instances=1`.
- **Nginx sin keepalive hacia PHP-FPM.** Con `fastcgi_keep_conn` se agotaban los procesos.
- **Nginx y las IP de PHP.** El upstream lleva `resolve`. Si se quita, recrear `app1` o `app2` sin recrear `web` da 502 en todo. Un k6 con todas las respuestas en "saturación" y cero pedidos es este síntoma.
- **Probar la infraestructura sin tocar nada más.**
  - Un proyecto aparte: `docker compose -p tutiprueba --env-file .env.docker -f docker-compose.yml -f docker-compose.carga.yml -f OVERRIDE.yml`.
  - En el `OVERRIDE.yml` del scratchpad, el puerto de `web` se cambia con `ports: !override ["8099:80"]`.
  - Los scripts de `scripts/` aceptan ese comando en `CHAPISHOPY_COMPOSE`.
  - Reconstruya la imagen antes: la vieja no trae las migraciones nuevas.
  - Al terminar, `down -v` con el mismo `-p`, y compruebe que no quedan contenedores, volúmenes ni red.
- **`public/hot` viejo** deja las páginas sin estilos: bórrelo si `npm run dev` no está corriendo.
- **Windows:**
  - Escriba archivos con la herramienta de archivos. Python escribe CRLF y los heredocs pierden las barras invertidas de `App\...`.
  - Si necesita un script de Python, escríbalo a un archivo en el scratchpad.
  - `curl` en la consola manda las tildes como Latin-1. Codifíquelas en la URL (`L%C3%B3pez`).
- **Capturas.** Edge headless (`msedge --headless=new --screenshot`) tiene un viewport mínimo de 496 px.
  - Para capturar el panel sin tocar la base de desarrollo, una prueba desechable en el scratchpad guarda el HTML. Como `TestCase` usa `withoutVite()`, hay que insertar a mano el `<link>` del CSS compilado (`public/build/manifest.json`).
- **Fuentes de Vite.** `@fonts([...])` recibe los alias (`instrument-sans`), no el nombre de la familia; con el nombre lanza `ViteException` y la página da 500.

## 10. Mapa de documentos

| Documento | Para qué |
| --- | --- |
| `CLAUDE.md` | Reglas del proyecto (manda sobre todo) |
| `docs/diseno-logico-v2.md` | Diseño y anexos de implementación por fase |
| `docs/despliegue.md` | Guía paso a paso de Google Cloud, DuckDNS, Caddy, la operación, el respaldo (8.1) y la mudanza (8.2) |
| `scripts/desplegar.sh`, `scripts/respaldar.sh`, `scripts/restaurar.sh` | Desplegar, respaldar la base y restaurarla, en la VM |
| `docs/prueba-de-carga.md` | Prueba k6: resultados, criterio de éxito en la VM y cómo repetirla |
| `docs/manual-de-usuario.md` | Manual para comercios, compradores y plataforma |
| `docs/documento-final.md` | Documento de entrega del proyecto |
| `docs/plan-fase-6.md` | Plan histórico de la facturación FEL |
| `docs/traspaso.md` | Este documento |
