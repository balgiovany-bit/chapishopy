# Tienda Universal — Traspaso de contexto

Documento para retomar el trabajo en otra conversación sin perder el rumbo.
Estado al **24/11/2026**, rama `main` sincronizada con `origin/main`, fase 3 cerrada.

**Antes de escribir código, lea en este orden:**

1. `CLAUDE.md` (raíz): las once reglas inviolables, las capas, los filtros de seguridad y el plan de fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño completo (34 tablas, flujos, decisiones). **Lea sus tres anexos al final**: registran dónde el código difiere del texto y las decisiones ya tomadas.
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
php artisan test                  # 210 pruebas en verde al cierre de la fase 3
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
| 4 | Checkout y logística | ⏳ **Siguiente** | — |
| 5–10 | Pagos, FEL, devoluciones, correos, carga, despliegue | Pendientes | — |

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

## 8. Lo que falta: Fase 4, checkout y logística (siguiente)

**Criterio de cierre:** dos compras simultáneas de la última unidad: una pasa y la otra se rechaza limpiamente. El doble clic no crea dos pedidos.

Alcance según el diseño v2:

1. **Tablas:** `tarifas_envio` (`UNIQUE(tienda_id, departamento_id, municipio_id)`; con `municipio_id` nulo, ojo: dos NULL no chocan en MySQL, use el patrón de columna generada), `puntos_retiro`, `cupones` y `cupon_usos`, `pedidos` (con `llave_idempotencia` única por tienda y `numero` por contador propio), `pedido_items` (precio, nombre y SKU congelados), `pedido_estados`, y un contador por tienda. Agregar la llave foránea `carritos.pedido_id`.
2. **Resolución de tarifa** de lo específico a lo general, sin costo por defecto (sección "Resolución de la tarifa de envío" del diseño).
3. **Cupones** sobre el subtotal, revalidados dentro de la transacción del pedido.
4. **Creación del pedido:** una transacción que bloquea las variantes **ordenadas por id**, descuenta con `ServicioInventario::descontar()` (ya atómico), congela precios, toma el número del contador con bloqueo, registra `pedido_estados` y marca el carrito `convertido`. Total recalculado en el servidor desde el carrito (`ServicioCarrito::resumen()` ya da el subtotal vigente).
5. **Idempotencia:** llave generada al cargar el checkout; el índice único hace chocar el doble clic.
6. **Liberación de stock** de pedidos `PENDIENTE` vencidos (tarea programada, movimiento `liberacion`, `stock_liberado_at`).
7. **Pantallas:** checkout en la vitrina (envío o retiro, departamento y municipio, NIT o CF), panel de pedidos con transiciones validadas, tarifas y puntos de retiro. Habilitar el botón "Finalizar compra" del carrito.
8. **Pruebas primero:** concurrencia real de la última unidad (dos procesos o conexiones), doble envío con la misma llave, acceso cruzado de pedidos, cupón agotado entre el carrito y el pedido.
9. **Cabeceras de seguridad adelantadas de la fase 9 a la fase 4** (decisión del responsable). La vitrina pública ya muestra contenido escrito por los comercios (páginas, nombres, descripciones), así que la CSP deja de ser endurecimiento final y pasa a ser defensa activa. `CabecerasSeguridad` ya envía CSP con nonce, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` y HSTS sobre HTTPS; en la fase 4 se revisa la política completa (directivas y orígenes mínimos, `img-src` limitado al CDN configurado, `form-action` hacia la pasarela cuando llegue la fase 5) y se agregan pruebas que verifiquen las cabeceras en las respuestas de la vitrina, del panel y de la plataforma.

## 9. Fases siguientes (resumen del diseño)

| Fase | Contenido |
| --- | --- |
| 5 | Credenciales de pasarela cifradas con llave propia; webhook con token, HMAC y los siete controles; simulador de pasarela |
| 6 | FEL: FACT con IVA desglosado hacia adentro (÷ 1.12), FPEQ sin desglose; XML del DTE, PDF con QR, cola idempotente |
| 7 | Devoluciones con NCRE |
| 8 | Correos reales, carrito abandonado, reseñas, feed XML |
| 9 | docker-compose con Nginx y dos réplicas, Redis, k6 con 150 usuarios (las cabeceras de seguridad se adelantaron a la fase 4) |
| 10 | Despliegue en Oracle Cloud y documentación |

## 10. Pendientes del usuario

| Pendiente | Efecto mientras no esté |
| --- | --- |
| Credenciales de Cloudinary en `.env` (`CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`) | Fotos, logos y portadas usan el almacén simulado |
| Fuente oficial de códigos INE de municipio | Los códigos quedan vacíos |
| Precios comerciales definitivos de los planes | Siguen los provisionales |
| Probar la fase 3 en el navegador | Ver la sección 2: cuentas y URL de prueba |

## 11. Historial de commits (más reciente arriba)

Ver `git log --oneline`. La fase 3 son los commits desde `d75c3df Agregar pruebas de la fase 3: vitrina pública (aún fallan)`.

## 12. Mensaje sugerido para abrir el nuevo chat

> Retomamos el proyecto Tienda Universal en `C:\dev\tienda-universal`. Lea `CLAUDE.md`,
> `docs/diseno-logico-v2.md` (incluidos sus anexos) y `docs/traspaso.md` antes de hacer nada.
> Las fases 0 a 3 están cerradas. Continúe con la fase 4 (checkout y logística) siguiendo la
> sección 8 del traspaso: pruebas primero, un commit por cambio, y al final deme el reporte.
