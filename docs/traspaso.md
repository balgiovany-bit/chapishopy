# Tienda Universal — Traspaso de contexto

Documento para retomar el trabajo en otra conversación sin perder el rumbo.
Estado al **25/11/2026**: fases 0 a 9 cerradas; la 10 tiene listas la infraestructura y la documentación, y se cierra al publicar en la VM. Las fases 0 a 6 están en `origin/main`; de la 7 en adelante, solo en local hasta que el usuario autorice el push.

**Antes de escribir código, lea en este orden:**

1. `CLAUDE.md` (raíz): las once reglas inviolables, las capas, los filtros de seguridad y el plan de fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño completo (34 tablas, flujos, decisiones). **Lea sus anexos al final** (fases 1 a 10): registran dónde el código difiere del texto y las decisiones ya tomadas.
3. Este documento: lo hecho, lo aprendido y lo que sigue.

---

## 1. Qué es el proyecto

SaaS multi-tenant de comercio electrónico para Guatemala, en un solo despliegue de Laravel. Cada comercio tiene catálogo, inventario, pedidos y clientes aislados por `tienda_id`.

| Pieza | Versión |
| --- | --- |
| Lenguaje y framework | PHP 8.4, Laravel 13 |
| Base de datos | MySQL 8 |
| Vistas | Blade |
| Frontend | JavaScript vanilla modular, Tailwind 4, Vite |

Sin React, Vue, Alpine, Livewire ni jQuery. **Ningún paquete nuevo sin autorización del usuario.**

## 2. Entorno local (verificado)

| Qué | Dónde |
| --- | --- |
| Proyecto | `C:\dev\tienda-universal`, se trabaja con el PHP 8.4 del host (no dentro de Docker) |
| MySQL | Contenedor `bal_prestamo_mysql` (compartido con otro proyecto), puerto **3311**. Si las pruebas fallan con "conexión rechazada", Docker Desktop está apagado |
| Base de la app | `tienda_universal`, con datos de ejemplo cargados |
| Base de pruebas | `tienda_universal_pruebas`, configurada en `phpunit.xml`. Las pruebas corren contra MySQL, no SQLite |
| Redis | **No hay.** Sesión, caché y colas usan la base de datos. Redis entra en la fase 9 |
| Cloudinary | **Sin credenciales.** Se usa `AlmacenSimulado`, que no guarda nada y pinta una imagen de relleno |
| Remoto | `https://gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git` |

Comandos:

```bash
php artisan test                  # 248 pruebas en verde al cierre de la fase 4
vendor/bin/pint                   # formato
composer audit && npm audit       # antes de cada entrega
npm run build                     # recursos; las pruebas NO lo necesitan (withoutVite)
php artisan db:seed --class=VitrinaSeeder  # apariencias y páginas de ejemplo sobre una base ya sembrada
php artisan migrate:fresh --seed  # solo en la base local de desarrollo (borra el doble factor configurado)
php artisan schedule:work         # vence y suspende suscripciones
```

Cuentas de desarrollo. Todas usan la contraseña `Contrasena-Prueba-2026`. Dueño y administrador deben activar el doble factor en su primer ingreso.

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@tienda-universal.test` |
| Panel, dueño | `/panel/ingresar` | `dueno@cafe-antigua.test` (también `dueno@{slug}.test` de las otras 9 tiendas) |
| Panel, empleado | `/panel/ingresar` | `empleado@{slug}.test` |
| Vitrina | `/tienda/{slug}` | Sin cuenta. `cafe-antigua` (clásica), `textiles-xela` (moderna), `ceramica-chinautla` (minimalista)… `huerto-atitlan` está en borrador (404) y `moda-zona-viva` suspendida (aviso) |

## 3. Estado por fase

| # | Fase | Estado | Prueba que lo demuestra |
| --- | --- | --- | --- |
| 0 | Entorno | ✅ Cerrada | — |
| 1 | Fundación multi-tenant y plataforma | ✅ Cerrada y alineada con el diseño v2 | `AccesoCruzadoUsuariosTest` (403), `ImpersonacionTest` (registro y caducidad) |
| 2 | Catálogo con variantes | ✅ Cerrada | `CierreFaseDosTest`, `AccesoCruzadoCatalogoTest` |
| 3 | Vitrina pública | ✅ Cerrada | `CierreFaseTresTest` (dos tiendas con catálogo y apariencia distintos; el carrito sobrevive a cerrar el navegador), `AccesoCruzadoCarritoTest` |
| 4 | Checkout y logística | ✅ Cerrada | `ConcurrenciaUltimaUnidadTest` (dos procesos compran la última unidad: uno pasa, otro se rechaza; el doble clic crea un pedido), `CheckoutTest`, `PedidosPanelTest` |
| 5 | Pagos | ✅ Cerrada (con simulador; pasarela real pendiente) | `CierreFaseCincoTest` (tarjeta en el simulador → `PAGADO` sin intervención), `WebhookPasarelaTest` (firma inválida, de otra tienda, fuera de ventana, duplicado, monto alterado), `PagoTardioTest` |
| 6 | Facturación FEL | ✅ Cerrada (certificación simulada) | `CierreFaseSeisTest` (dos tiendas, FACT y FPEQ: compra, comprobante, emisión en cola y descarga del PDF), `CalculadoraFiscalTest`, `EmisionDocumentoFiscalTest`, `AccesoCruzadoDocumentosTest` |
| 7 | Devoluciones | ✅ Cerrada | `DevolucionesTest` (devolución parcial reingresa lo marcado y emite NCRE por lo devuelto), `AccesoCruzadoDevolucionesTest` |
| 8 | Correos y canales | ✅ Cerrada (Mailpit; Gmail pendiente de credenciales) | `CorreosTransaccionalesTest` (factura con PDF adjunto), `CarritoAbandonadoTest`, `ResenasTest`, `FeedYWhatsAppTest`; entrega real comprobada en Mailpit |
| 9 | Endurecimiento y carga | ✅ Cerrada | `docs/prueba-de-carga.md` (k6, 150 usuarios, 0 errores, inventario íntegro), `InventarioIntegroTest`, `ContadoresTest` |
| 10 | Despliegue y documentación | ⏳ Lista para ejecutar | `docs/despliegue.md`, `docs/manual-de-usuario.md`, `docs/documento-final.md`; falta la VM de Oracle Cloud |

## 4. Lo que ya existe

### Fase 1: fundación

- **Aislamiento.** Está en `app/Multitienda/`:
  - `ContextoTienda` es una instancia *scoped* por petición o job.
  - `AmbitoTienda` es el scope global y **falla cerrado**: sin tienda activa, una consulta devuelve cero filas.
  - El trait `PerteneceATienda` asigna `tienda_id` desde el contexto, prohíbe moverlo de tienda y lanza excepción si se crea sin contexto.
  - Para operar sobre otra tienda: `ContextoTienda::ejecutarEn($tienda, fn () => ...)`.
- **Prueba guardiana.** `tests/Unit/ModelosOperativosTest` falla si un modelo nuevo no lleva el trait, salvo que esté justificado en su lista de excepciones (Tienda, User, AdministradorPlataforma, Plan, Departamento, Municipio, Suscripcion, Impersonacion y RegistroAuditoria).
- **Tres guards** (`config/auth.php`): `web` → `users`; `cliente` → `clientes` (tabla y modelo existen; no hay pantallas todavía); `plataforma` → `administradores_plataforma`.
- **Middleware de tenencia.**
  - `tienda.activa`: la tienda sale del usuario. Aplica el estado de la suscripción: vencida = panel completo con aviso; suspendida o cancelada = solo lectura.
  - `tienda.publica`: la tienda sale de la URL (estrategia en `plataforma.resolucion_tienda`: `segmento` hoy; `subdominio` lista; `dominio` lanza excepción). Carga la apariencia, comparte `$tiendaPublica` y `$tema`, y fija `URL::defaults(['tienda' => slug])`.
- **Otros middleware:** `impersonacion`, `dos.factores:{panel|plataforma}`, `sin.impersonacion`, `CabecerasSeguridad` (CSP con nonce, HSTS, etc.) y `ForzarHttps`.
- **Doble factor** TOTP propio (`ServicioDosFactores`), obligatorio para dueño y administrador de plataforma, con códigos de recuperación.
- **Impersonación** (`ServicioImpersonacion`): motivo, caducidad de 30 minutos, barra visible, auditoría con `administrador_real_id`.
- **Auditoría** (`ServicioAuditoria`): solo inserción; descarta llaves sensibles. Todo 403 se registra.
- **Capa SaaS:** planes, suscripciones con historial, comando `suscripciones:actualizar-estados`, `ServicioLimitesPlan`.
- **Catálogo nacional:** 22 departamentos y 340 municipios.

### Fase 2: catálogo

- **Tablas:** `categorias`, `productos`, `opciones` (máximo 3), `valores_opcion`, `variantes`, `variante_valores`, `imagenes_producto`, `movimientos_inventario`.
- **Servicios** en `app/Servicios/Catalogo/`: `ServicioProductos`, `ServicioOpciones`, `ServicioVariantes` (huella, variante única, edición en lote con bloqueo ordenado), `ServicioInventario` (único camino del stock; `descontar()` atómico), `ServicioImagenes`, `ServicioCategorias` (ahora también `cambiarImagen()`).
- **Imágenes:** interfaz `AlmacenImagenes` (`AlmacenCloudinary` / `AlmacenSimulado`) y regla `ImagenSegura`.
- **Panel:** `panel.categorias.*`, `panel.productos.*` con anidadas y `scopeBindings`. Policies `ProductoPolicy` y `CategoriaPolicy`.

### Fase 3: vitrina pública

- **Tablas:** `carritos` (token como SHA-256, `estado`, `ultima_actividad_at`…), `carrito_items` (`UNIQUE(carrito_id, variante_id)`, sin precios), `paginas` (`UNIQUE(tienda_id, slug, vigente)`) e índice `FULLTEXT` en productos.
- **Alcance `visiblesEnVitrina`** en `Producto` y `Categoria`: lo único que la vitrina lee.
- **Servicios** en `app/Servicios/Vitrina/` y `app/Servicios/Contenido/`:

| Servicio | Qué hace |
| --- | --- |
| `CatalogoVitrina` | Portada, categorías, listado paginado (`?pagina=`), ficha, datos del selector (sin stock exacto), búsqueda de texto completo |
| `CacheVitrina` | Caché por tienda con versión; `invalidar($tiendaId)` |
| `ServicioCarrito` | Agregar, cambiar cantidad, quitar, contar y resumen con `bcmath`. Cookie `carrito_{tienda_id}` |
| `TemaVitrina` | Apariencia ya validada → variables CSS con contraste calculado |
| `RenderizadorMarkdown` | Markdown de las páginas con `league/commonmark`: HTML escapado, enlaces inseguros bloqueados, límites, imágenes como texto |
| `ServicioPaginas`, `ServicioApariencia` | Páginas guardadas en Markdown tal cual; apariencia con logo y portada |
| `ConversorHtmlMarkdown` | Solo para la migración que pasó las páginas antiguas de HTML a Markdown |

- **Vitrina:** rutas `vitrina.*` (`portada`, `categoria`, `producto`, `buscar` con `throttle:busqueda`, `pagina`, `carrito.show|agregar|actualizar|quitar` con `throttle:carrito`). Controladores en `app/Http/Controllers/Vitrina/`. Layout `x-layouts.vitrina` + tres plantillas en `components/vitrina/plantillas/`. `CompositorVitrina` agrega categorías, páginas y unidades del carrito. JS en `resources/js/vitrina/vitrina.js`.
- **Panel:** `panel.apariencia.*` (solo dueño, `TiendaPolicy::update`), `panel.paginas.*` (`PaginaPolicy`: dueño y administrador gestionan, empleado consulta), `panel.tienda.publicar|ocultar`, imagen de categoría. JS en `resources/js/contenido/contenido.js`. El tablero muestra el avance real y abre u oculta la vitrina.
- **Datos de ejemplo:** `VitrinaSeeder` (idempotente) da a cada tienda plantilla, colores, un destacado y tres páginas.

## 5. Decisiones ya tomadas (no reabrir sin preguntar)

1. El correo de `users` es **único global**, no por tienda.
2. Precios provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449.
3. Las columnas del doble factor van en español (`dos_factores_*`).
4. Rol `administrador`: gestiona catálogo y páginas como el dueño; no gestiona usuarios, datos de la tienda, apariencia ni credenciales. `empleado`: solo consulta.
5. Plantillas de vitrina: `clasica`, `moderna`, `minimalista` (enum `PlantillaVitrina`, resuelto con `componente()`).
6. **Doble factor con código QR** (`bacon/bacon-qr-code`, autorizado por el responsable): el QR se genera en el servidor como SVG embebido, nunca con un servicio externo, y la página que lo muestra va con `Cache-Control: no-store`. La clave manual y el enlace `otpauth://` siguen como alternativa. Sin Redis hasta la fase 9. El mismo paquete sirve para el QR del PDF de la factura en la fase 6.
7. Los códigos INE de municipio quedan vacíos hasta tener una fuente oficial.
8. **Borrado lógico en las llaves únicas** con la columna generada `vigente`. Toda tabla nueva con borrado lógico y llave única usa este patrón.
9. En el panel, un modelo con ámbito que no se encuentra responde **403**; en la vitrina, **404**.
10. Una tienda nace en `borrador`. El dueño la publica desde el panel con al menos un producto visible; la plataforma suspende y reactiva.
11. **Páginas en Markdown** (decisión del responsable, ya aplicada). Se guardan tal como las escribe el comercio y se muestran con `RenderizadorMarkdown`; es la única salida `{!! !!}` de la vitrina (`vitrina/pagina.blade.php` y la vista previa del panel). Nunca `Str::markdown()` sin configurar: sus valores por defecto permiten HTML y `javascript:`. `league/commonmark` está declarado en `composer.json`.
12. **Caché:** `cache.serializable_classes` es lista blanca; si la vitrina empieza a guardar otra clase, agréguela ahí (las pruebas fallan si no). Toda llave lleva la tienda, leída del contexto vigente en cada llamada (`AislamientoCacheVitrinaTest`).
13. **Servicios sin estado de tienda.** Ningún servicio se registra como singleton ni guarda una `Tienda` como propiedad (`ServiciosSinEstadoDeTiendaTest` lo vigila). La tienda se recibe como parámetro o se lee del contexto vigente.
14. **Jobs de cola (regla para la fase 6 en adelante).** Un job recibe `int $tiendaId` y los ids que necesite, nunca modelos con ámbito (al deserializarlos se consultarían sin tienda). En `handle()` carga la tienda y ejecuta todo dentro de `ContextoTienda::ejecutarEn($tienda, ...)`; no depende del contexto de la petición que lo despachó. El worker reinicia las instancias *scoped* antes de cada trabajo. Cada job se prueba con dos trabajos de tiendas distintas procesados en secuencia.
15. **Contador propio** en la tabla `contadores` (autorizada): número de pedido hoy; series de factura y notas de crédito en las fases 6 y 7, con otra clave.
16. **Estados de pedido:** dueño y administrador los cambian; el empleado consulta. Marcar `PAGADO` a mano aprueba el pago pendiente (contra entrega, transferencia sin comprobante).
17. **Pasarela:** solo existe el simulador (`proveedor = simulador`). La pasarela real entra como otra implementación de `PasarelaPagos`, sin tocar el webhook. `token_webhook = {tienda_id}.{aleatorio}`; la llave única de `webhook_eventos` es `(tienda_id, proveedor, evento_externo_id)` y el id se fija solo tras procesar (anexo de la fase 5).
18. **Pago tardío:** pedido `CANCELADO` que recibe su pago → `REVISION` (solo el sistema). Desde ahí, `PAGADO` vuelve a apartar el stock o falla; `CANCELADO` no lo libera dos veces.
19. **NIT y teléfono** se validan con algoritmo propio (no hay API pública y gratuita de SAT ni RENAP): NIT módulo 11, CUI con verificador, `CF`; teléfono de 8 dígitos 2–7. La consulta del nombre por NIT queda para cuando haya un certificador real, que la ofrece por API.
20. **Facturación (fase 6):** `dompdf/dompdf` autorizado. El IVA se desglosa hacia adentro con un solo redondeo y se reparte entre renglones por mayor residuo; FPEQ sin desglose. XML `fel/0.2.0` con `DOMDocument`. Correlativo interno en `contadores` (`documentos_fiscales:{tipo}`), y serie y número de la SAT derivados del UUID. El PDF no se guarda: se genera al descargarlo desde el XML. `codigo_establecimiento` en `tiendas`; el régimen de ISR, en `tienda_configuraciones`. La certificación es simulada (`CertificadorSimulado`) y el PDF lo advierte.

## 6. Trampas aprendidas (evitan horas de depuración)

- **Orden de middleware.** La tenencia debe correr **antes** de `SubstituteBindings` (configurado con `prependToPriorityList`). Cualquier middleware de tenencia nuevo debe entrar en esa lista.
- **Pruebas realistas.** `tests/TestCase.php` reinicia las instancias *scoped* **y los controladores guardados en las rutas** en cada petición. Sin lo segundo, un controlador reutilizaba servicios con el `ContextoTienda` de la petición anterior (así se descubrió que la caché de la vitrina mezclaba tiendas en las pruebas).
- **`withCookie()` persiste** entre peticiones de la misma prueba; para simular otro visitante, `$this->defaultCookies = []`.
- **Avisos flash en pruebas:** si no se sigue la redirección, el aviso aparece en la siguiente petición (incluso en la vitrina). Use `flushSession()`.
- **Caché en pruebas** usa el store `array` con `serialize => true`, igual que producción.
- **Búsqueda:** el índice `FULLTEXT` de InnoDB no ve filas sin confirmar; sus pruebas usan `DatabaseTruncation` y vacían las tablas en `tearDown`.
- **Modelos operativos en pruebas.** Se crean dentro de `$this->enTienda(...)`. `Tests\Concerns\CreaCatalogo` agrega `crearTiendaPublica`, `crearCategoria`, `crearProductoSimple`, `crearProductoCombinado`. Cree siempre al menos dos tiendas.
- **Atributos faltantes.** `preventLazyLoading()` y `preventAccessingMissingAttributes()` están activos fuera de producción: al seleccionar columnas, incluya `tienda_id` y todo lo que la vista use.
- **Bindings anidados.** `Producto::childRouteBindingRelationshipName()` traduce el nombre del parámetro. No active el pluralizador español.
- **Dinero.** Siempre como cadena con `bcmath`. Para mostrar, `<x-dinero>`; en JS solo se formatea texto, sin flotantes.
- **Prohibido:** SQL crudo, `DB::table`, `whereRaw`, `orderByRaw`, `DB::raw`, `withoutGlobalScopes`. Un `grep` lo verifica antes de cada commit.
- **CSP.** Nada de `style=""` ni `on*` en línea (una prueba lo verifica en la vitrina). Clases de Tailwind literales. Colores dinámicos: variables CSS en `<style nonce>` o `element.style.setProperty` desde JS.
- **Concurrencia real:** el script `tests/Concurrencia/comprar.php` corre en procesos hijos contra la base de pruebas (se niega a correr contra otra). Esas pruebas usan `DatabaseTruncation`: los hijos solo ven datos confirmados.
- **`curl` en Windows** pasa los argumentos por la página de códigos de la consola: una "ó" llega como Latin-1 y la aplicación responde 400 (a propósito). Para probar a mano, codifique en la URL (`L%C3%B3pez`).
- **Blade:** un `@php(...)` corto escrito **antes** de un bloque `@php ... @endphp` en la misma vista hace que el compilador empareje el corto con el `@endphp` del bloque y la vista no compila. Si una vista necesita un bloque, use la forma de bloque también arriba.
- **Cola en desarrollo:** `QUEUE_CONNECTION=database`. Sin `php artisan queue:work`, el webhook del simulador nunca llega y el pedido con tarjeta se queda pendiente.
- **Llaves en pruebas:** `tests/TestCase.php` genera `pasarela.llave_cifrado` en cada corrida. No ponga llaves en `phpunit.xml` ni en el código.
- **Worker de la cola:** `queue:work` carga el código una vez. Después de cambiar código, reinícielo (o `php artisan queue:restart`): si no, sigue ejecutando la versión anterior.
- **Python dentro de un heredoc de Bash:** las barras invertidas de `use App\...` se pierden y una secuencia como `\N` rompe el script. Para editar PHP use la herramienta de edición; si necesita un script, escríbalo a un archivo con la herramienta de archivos.
- **Guard `cliente` en pruebas:** el guard conserva al usuario de la petición anterior. Use `ServicioCuentaCliente::actual()` (exige la tienda de la URL), nunca `Auth::guard('cliente')->user()` a secas. Las cookies del carrito no viajan solas entre peticiones de prueba: `withCookie`.
- **`select()` antes de `withCount`/`withSum`:** después los borra.
- **Facturas en pruebas:** la cola es síncrona, así que marcar `PAGADO` emite la factura en la misma petición. Para probar una falla del certificador use `Queue::fake()` y corra el trabajo a mano: una falla pasajera se relanza.
- **Docker Compose:** siempre con `--env-file .env.docker`; si no, interpola con el `.env` de desarrollo. En Git Bash, `MSYS_NO_PATHCONV=1` para rutas como `/scripts`.
- **Pruebas que adelantan meses** vencen la suscripción de la tienda y el panel queda en solo lectura: mueva fechas de los datos, no el reloj. Use mitad de mes por la zona horaria de Guatemala.
- **Memoria de la suite:** cada pedido pagado genera su PDF; `phpunit.xml` fija 512 MB.
- **Herramientas en Windows.** Escriba archivos con la herramienta de archivos: los scripts de Python escriben CRLF y los heredocs pierden barras invertidas. Para capturas, Edge headless (`msedge --headless=new --screenshot`) tiene un viewport mínimo de 496 px. Para detener un servidor de prueba, pare solo el PID que escucha en ese puerto.

## 7. Forma de trabajo acordada con el usuario

- **Una fase a la vez**, con criterio de cierre explícito.
- **Pruebas de aislamiento primero.** Se escriben, deben fallar y se commitean aparte con "(aún fallan)".
- **Un commit por cambio con sentido propio**, en español, terminando con `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- **Antes de cada commit:** `vendor/bin/pint`; `grep` de depuración (`dd(`, `dump(`, `var_dump`, `console.log`), de `{!!` y de SQL crudo; `php artisan test`, `composer audit` y `npm audit`.
- **Repositorio.** Nunca commitear `.env`. Verificar el remoto. Push solo con autorización del usuario.
- **Migraciones.** Las ya subidas no se editan.
- **Diseño.** Lo que se aparte del documento se anota en su anexo.
- **El usuario delega:** "decida usted y continúe; solo deme el reporte". Pregunte solo lo de la sección 10 de `CLAUDE.md` que no esté resuelto aquí.

## 8. Lo que falta

1. **Publicar en Oracle Cloud** siguiendo `docs/despliegue.md`. El usuario crea la cuenta, la VM y el subdominio de DuckDNS; luego `./scripts/desplegar.sh`. Cierra la fase 10 cuando el evaluador compra desde su teléfono.
2. **Correo real:** contraseña de aplicación de Gmail en `.env` (desarrollo) o `.env.docker` (VM), y verificar que la factura llega a una bandeja real.
3. **Pendientes que dependen de terceros:** sandbox de una pasarela real, contrato con un certificador FEL, Cloudinary, códigos INE. Lo que quedó sin confirmar del esquema FEL está en los anexos de las fases 6 y 7.
4. **Afinar detalles** con el usuario (lo que pidió: "termina todo y luego solo afinamos detalles").

## 8.0 Lo que se cerró en las fases 7 a 10

- **Fase 7:** `devoluciones` y `devolucion_items` (más `monto_envio`), `ServicioDevoluciones`, NCRE con complemento `ReferenciasNota`, anulación de la factura al cancelar un pedido (`AnularFacturaDePedido`), `DEVUELTO` solo por sistema. Panel: sección de devoluciones en el pedido y listado.
- **Fase 8:** seis correos (`app/Mail`) por un solo job `EnviarCorreoDeTienda`; `carritos:recordar-abandonados`; reseñas (`resenas`, `ServicioResenas`, moderación en el panel); `feed.xml`; enlace `wa.me`.
- **Fase 9:** `docker/`, `docker-compose.yml`, `docker-compose.carga.yml`, `tests/carga/compra.js`, `CargaSeeder`, `inventario:verificar`; la prueba encontró y se corrigieron tres problemas (contadores, keepalive de Nginx, bcrypt dentro de la transacción).
- **Después de la fase 10:** `pagos:conciliar` (el webhook que no llega), módulo **Clientes** del panel y **cuenta del comprador** (`/tienda/{slug}/cuenta`, guard `cliente`, middlewares `cliente.cuenta` y `cliente.invitado`, que corren después de resolver la tienda). Ver el último anexo del diseño.
- **Fase 10:** `docker-compose.produccion.yml` con Caddy, `docker/nginx/produccion.conf`, `scripts/desplegar.sh` y la documentación.

## 8.1 Lo que se cerró en la fase 6

- **Tabla** `documentos_fiscales` (tres índices únicos) y `tiendas.codigo_establecimiento`. Configuración en `config/fel.php`.
- **Servicios** en `app/Servicios/Fiscal/`: `CalculadoraFiscal`, `GeneradorXmlDte`, `FrasesFel`, `ServicioDatosFiscales`, `ServicioDocumentosFiscales`, `RenderizadorFactura` y `Certificacion/` (interfaz, `CertificadorSimulado`, `ErrorCertificacion`). Trabajo `EmitirDocumentoFiscal`.
- **Rutas:** `vitrina.pedido.factura` (firmada) y `panel.documentos.index|pdf|xml|reintentar`. Menú "Facturas" y sección "Factura" en el pedido del panel. En "Mi tienda": código de establecimiento y régimen de ISR.
- **Prueba en vivo (25/11/2026):** compra con tarjeta en el simulador → webhook → pedido pagado → la cola emite la FACT → el comprador descarga el PDF (Q115.00 = Q102.68 + Q12.32 de IVA).

## 8.2 Lo que se cerró en la fase 5

- **Tablas:** `credenciales_pasarela`, `pagos`, `comprobantes_transferencia`, `webhook_eventos`.
- **Servicios** en `app/Servicios/Pagos/`: `ServicioPagos` (pago con el pedido, cobro con tarjeta, comprobantes, aprobación), `ServicioMetodosPago`, `ServicioCredencialesPasarela`, `ProcesadorWebhook` (los siete controles), `Pasarelas/` (interfaz, registro de proveedores y simulador). Cast `App\Casts\CifradoPasarela`; job `EnviarWebhookSimulado`.
- **Rutas:** `webhooks.pasarela` (`routes/webhooks.php`, sin sesión ni CSRF, `throttle:webhooks`); `vitrina.pedido.comprobante|pagar` (firmadas); `pasarela-simulada.show|resolver`; `panel.pagos.edit|metodos|credenciales` y `panel.comprobantes.validar|rechazar`.
- **Checkout:** sección de pago con los métodos que la tienda habilitó; NIT, CUI y teléfono de Guatemala validados; los 22 departamentos.
- **Datos de ejemplo:** `VentasSeeder` agrega tarifa general en los 22 departamentos, instrucciones de transferencia, contra entrega y credenciales del simulador.
- **Prueba en vivo (25/11/2026):** checkout con tarjeta → página del simulador → aprobar → webhook firmado por la cola → pedido `Pagado`.

## 8.3 Lo que se cerró en la fase 4

- **Tablas:** `contadores`, `tarifas_envio`, `puntos_retiro`, `cupones`, `cupon_usos`, `pedidos`, `pedido_items`, `pedido_estados`; llave foránea `carritos.pedido_id`.
- **Servicios** en `app/Servicios/Pedidos/`: `ServicioPedidos` (creación atómica y cotización), `ServicioEnvios`, `ServicioCupones`, `ServicioEstadosPedido`; además `ServicioContadores` y `Dinero` (bcmath con redondeo único).
- **Vitrina:** `vitrina.checkout.show|store|cotizar` y `vitrina.pedido.show` (firmada). **Panel:** `panel.pedidos.*`, `panel.envios.index`, `panel.tarifas.*`, `panel.puntos-retiro.*`, `panel.cupones.*`. Tarea `pedidos:liberar-vencidos` cada diez minutos.
- **Seguridad:** cabeceras globales (también en errores), `sin.cache` en las áreas con datos personales, `ExigirUtf8Valido`.
- **Prueba de cierre:** `ConcurrenciaUltimaUnidadTest` (dos procesos reales; la última unidad y el doble clic).

## 9. Fases siguientes (resumen del diseño)

| Fase | Contenido |
| --- | --- |
| 10 | Despliegue en Oracle Cloud y documentación |

## 10. Pendientes del usuario

| Pendiente | Efecto mientras no esté |
| --- | --- |
| Credenciales de Cloudinary en `.env` (`CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`) | Fotos, logos y portadas usan el almacén simulado |
| Fuente oficial de códigos INE de municipio | Los códigos quedan vacíos |
| Precios comerciales definitivos de los planes | Siguen los provisionales |
| Acceso al sandbox de una pasarela real (Recurrente u otra) | Solo se cobra con el simulador |
| Autorizar el push de los commits de las fases 7 a 10 | Quedan solo en local |
| Cuenta de Oracle Cloud, VM y subdominio de DuckDNS | La fase 10 no se puede cerrar |
| Contraseña de aplicación de Gmail | Los correos solo se ven en Mailpit |
| Contrato con un certificador FEL | Las facturas se certifican con el simulador, sin validez fiscal |

## 11. Historial de commits (más reciente arriba)

Ver `git log --oneline`. La fase 3 empieza en `d75c3df` la fase 4 en `55d8af0 Agregar pruebas de la fase 4: checkout, concurrencia y cabeceras (aún fallan)` la fase 5 en `f187e6e Agregar pruebas de la fase 5: pagos (aún fallan)` y la fase 6 en `29a56ac Agregar pruebas de la fase 6: facturación FEL (aún fallan)`.

## 12. Mensaje sugerido para abrir el nuevo chat

> Retomamos el proyecto Tienda Universal en `C:\dev\tienda-universal`. Lea `CLAUDE.md`,
> `docs/diseno-logico-v2.md` (incluidos sus anexos) y `docs/traspaso.md` antes de hacer nada.
> Las fases 0 a 9 están cerradas y la 10 está lista para ejecutar. Siga la sección 8 del
> traspaso (despliegue y afinamiento): pruebas primero, un commit por cambio, y al final deme el reporte.
