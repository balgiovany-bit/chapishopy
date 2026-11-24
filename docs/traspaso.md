# Tienda Universal — Traspaso de contexto

Documento para retomar el trabajo en otra conversación sin perder el rumbo.
Estado al **24/11/2026**, rama `main` sincronizada con `origin/main` (último commit `65a2d68`).

**Antes de escribir código, lea en este orden:**

1. `CLAUDE.md` (raíz): las once reglas inviolables, las capas, los filtros de seguridad y el plan de fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño completo (34 tablas, flujos, decisiones). **Lea sus dos anexos al final**: registran dónde el código difiere del texto y las decisiones ya tomadas.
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
| MySQL | Contenedor `bal_prestamo_mysql` (compartido con otro proyecto), puerto **3311** |
| Base de la app | `tienda_universal`, con datos de ejemplo cargados |
| Base de pruebas | `tienda_universal_pruebas`, configurada en `phpunit.xml`. Las pruebas corren contra MySQL, no SQLite |
| Redis | **No hay.** Sesión, caché y colas usan la base de datos. Redis entra en la fase 9 |
| Cloudinary | **Sin credenciales.** Se usa `AlmacenSimulado`, que no guarda nada y pinta una imagen de relleno |
| Remoto | `https://gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git` |

Comandos:

```bash
php artisan test                  # 117 pruebas en verde al cierre de la fase 2
vendor/bin/pint                   # formato
composer audit && npm audit       # antes de cada entrega
npm run build                     # recursos; las pruebas NO lo necesitan (withoutVite)
php artisan migrate:fresh --seed  # solo en la base local de desarrollo
php artisan schedule:work         # vence y suspende suscripciones
```

Cuentas de desarrollo. Todas usan la contraseña `Contrasena-Prueba-2026`. Dueño y administrador deben activar el doble factor en su primer ingreso.

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@tienda-universal.test` |
| Panel, dueño | `/panel/ingresar` | `dueno@cafe-antigua.test` (también `dueno@{slug}.test` de las otras 9 tiendas) |
| Panel, empleado | `/panel/ingresar` | `empleado@{slug}.test` |

## 3. Estado por fase

| # | Fase | Estado | Prueba que lo demuestra |
| --- | --- | --- | --- |
| 0 | Entorno | ✅ Cerrada | — |
| 1 | Fundación multi-tenant y plataforma | ✅ Cerrada y alineada con el diseño v2 | `AccesoCruzadoUsuariosTest` (403), `ImpersonacionTest` (registro y caducidad) |
| 2 | Catálogo con variantes | ✅ Cerrada | `CierreFaseDosTest` (dos opciones, seis variantes con foto, la séptima rechazada), `AccesoCruzadoCatalogoTest` |
| 3 | Vitrina pública | ⏳ **Siguiente** | — |
| 4–10 | Checkout, pagos, FEL, devoluciones, correos, carga, despliegue | Pendientes | — |

## 4. Lo que ya existe

### Fase 1: fundación

- **Aislamiento.** Está en `app/Multitienda/`:
  - `ContextoTienda` es una instancia *scoped* por petición o job.
  - `AmbitoTienda` es el scope global y **falla cerrado**: sin tienda activa, una consulta devuelve cero filas.
  - El trait `PerteneceATienda` asigna `tienda_id` desde el contexto, prohíbe moverlo de tienda y lanza excepción si se crea sin contexto.
  - Para operar sobre otra tienda: `ContextoTienda::ejecutarEn($tienda, fn () => ...)`.
- **Prueba guardiana.** `tests/Unit/ModelosOperativosTest` falla si un modelo nuevo no lleva el trait, salvo que esté justificado en su lista de excepciones. Hoy las excepciones son: Tienda, User, AdministradorPlataforma, Plan, Departamento, Municipio, Suscripcion, Impersonacion y RegistroAuditoria.
- **Tres guards** (`config/auth.php`):
  - `web` → `users`;
  - `cliente` → `clientes` (tabla y modelo existen; no hay pantallas todavía);
  - `plataforma` → `administradores_plataforma`.
- **Middleware de tenencia.**
  - `tienda.activa`: la tienda sale del usuario. Aplica el estado de la suscripción: vencida = panel completo con aviso; suspendida o cancelada = solo lectura.
  - `tienda.publica`: la tienda sale de la URL, con estrategia configurable en `plataforma.resolucion_tienda` (`segmento` hoy; `subdominio` lista; `dominio` lanza excepción porque es trabajo futuro). Ya está probado, **pero aún no hay rutas de vitrina**.
- **Otros middleware:** `impersonacion`, `dos.factores:{panel|plataforma}`, `sin.impersonacion`, `CabecerasSeguridad` (CSP con nonce, HSTS, etc.) y `ForzarHttps`.
- **Doble factor.** TOTP propio, sin paquete, en `ServicioDosFactores`. Pasa los vectores del RFC 6238. Es obligatorio para dueño y administrador. Tiene códigos de recuperación y protección contra reutilizar un código.
- **Impersonación** (`ServicioImpersonacion`): exige motivo, caduca a los 30 minutos y muestra una barra visible. Cada escritura queda en `auditoria` con `administrador_real_id`.
- **Auditoría** (`ServicioAuditoria`): solo inserción; descarta llaves de contraseñas, tokens, firmas y tarjetas. Todo 403 se registra.
- **Capa SaaS:**
  - planes Gratis, Emprendedor y Comercio;
  - suscripciones con historial y cambio manual desde plataforma (el cobro está simulado);
  - comando diario `suscripciones:actualizar-estados`;
  - `ServicioLimitesPlan`, único punto de consulta de límites.
- **Catálogo nacional:** 22 departamentos y 340 municipios desde `database/data/municipios.csv`.
- **Pantallas:** página pública, registro de comercios, panel (inicio, usuarios, "Mi tienda" con datos fiscales y ubicación, seguridad) y plataforma (resumen, tiendas, suscripciones, impersonaciones, auditoría, planes).

### Fase 2: catálogo

- **Tablas:** `categorias` (un nivel de subcategoría), `productos`, `opciones` (máximo 3 por producto), `valores_opcion`, `variantes`, `variante_valores`, `imagenes_producto`, `movimientos_inventario`.
- **Servicios** en `app/Servicios/Catalogo/`:

| Servicio | Qué hace |
| --- | --- |
| `ServicioProductos` | Alta con o sin opciones; publicar exige al menos una variante activa |
| `ServicioOpciones` | Opciones y sus valores |
| `ServicioVariantes` | Generador de combinaciones por huella, variante única con huella vacía, SKU sugerido y único por tienda, edición en lote con bloqueo ordenado por id |
| `ServicioInventario` | Único camino para cambiar el stock: `descontar()` condicional y atómico que devuelve `false` si no alcanza, `entrada()`, `ajustarA()`; cada cambio deja su movimiento |
| `ServicioImagenes` | Fotos de producto |
| `ServicioCategorias` | Categorías y subcategorías |

- **Imágenes.** Interfaz `Imagenes\AlmacenImagenes` con dos implementaciones: `AlmacenCloudinary` (API firmada con el cliente HTTP de Laravel, sin paquete) y `AlmacenSimulado`. La regla `App\Rules\ImagenSegura` valida el contenido real del archivo.
- **Panel:** rutas `panel.categorias.*` y `panel.productos.*`, con anidadas `opciones`, `variantes` e `imagenes`. Cada ruta lleva `can` y las anidadas usan `scopeBindings`. Policies: `ProductoPolicy` y `CategoriaPolicy` (dueño y administrador modifican; el empleado consulta).
- **Datos de ejemplo:** `CatalogoSeeder` carga 3 productos por tienda, uno de ellos con variantes.

## 5. Decisiones ya tomadas (no reabrir sin preguntar)

1. El correo de `users` es **único global**, no por tienda: el ingreso al panel solo pide correo y contraseña.
2. Precios provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449.
3. Las columnas del doble factor van en español (`dos_factores_*`), no `two_factor_secret`.
4. Rol `administrador`: gestiona el catálogo como el dueño; no gestiona usuarios, datos de la tienda ni credenciales. `empleado`: solo consulta el catálogo.
5. Plantillas de vitrina: `clasica`, `moderna`, `minimalista` (enum `PlantillaVitrina`).
6. Sin código QR para el doble factor (haría falta un paquete) y sin Redis hasta la fase 9.
7. Los códigos INE de municipio quedan vacíos hasta tener una fuente oficial.
8. **Borrado lógico en las llaves únicas** mediante la columna generada `vigente` (`IF(deleted_at IS NULL, 1, NULL)`). En MySQL, `UNIQUE(x, deleted_at)` **no** protege, porque dos NULL nunca chocan. Toda tabla nueva con borrado lógico y llave única usa este patrón.
9. En el panel, un modelo con ámbito que no se encuentra responde **403** (sea ajeno o inexistente), mediante un `map` en `bootstrap/app.php`.
10. Una tienda nace en `borrador`. Un plan de paga empieza en `prueba` (14 días); el gratuito, `activa` sin fecha de fin. Gracia de 7 días después del vencimiento.

## 6. Trampas aprendidas (evitan horas de depuración)

- **Orden de middleware.** La tenencia debe correr **antes** de `SubstituteBindings`; si no, `{producto}` se busca sin tienda y da 403. Ya está configurado con `prependToPriorityList` en `bootstrap/app.php`. Cualquier middleware de tenencia nuevo debe entrar en esa lista.
- **Pruebas realistas.** `tests/TestCase.php` reinicia las instancias *scoped* en cada petición (`forgetScopedInstances`) y desactiva Vite. No lo quite: así se detectó el bug anterior.
- **Modelos operativos en pruebas.** Se crean dentro de `$this->enTienda($tienda, fn () => ...)` (trait `Tests\Concerns\CreaEscenarios`, que también ofrece `crearTienda`, `crearDueno`, `crearEmpleado`, `crearAdministrador`). Cree siempre al menos dos tiendas.
- **Atributos faltantes.** `Model::preventLazyLoading()` y `preventAccessingMissingAttributes()` están activos fuera de producción. Por eso las factories hacen `refresh()` después de crear, y las relaciones se cargan con `with()`.
- **Bindings anidados.** Laravel pluraliza en inglés ("opcions"). `Producto::childRouteBindingRelationshipName()` traduce el nombre del parámetro a la relación. No active el pluralizador español globalmente: convierte `user` en `useres`.
- **Dinero.** Siempre como cadena y comparado con `bcmath`. Validación con la regla `App\Rules\Monto`. Para mostrar, el componente `<x-dinero>`; nunca `float` ni `number_format` sobre montos.
- **Prohibido:** SQL crudo, `DB::table`, `whereRaw`, `orderByRaw` y `DB::raw`. Hoy no hay ninguno en el código; un `grep` lo verifica antes de cada commit.
- **CSP.** No usar `style=""` ni manejadores `on*` en línea. Las clases de Tailwind se escriben literales (las dinámicas no se detectan). El JS va en un módulo por área, `resources/js/{modulo}/{modulo}.js`, registrado en `vite.config.js`.
- **Formularios con varios bloques en una página.** Cada Form Request usa su propio `$errorBag` (ejemplo: la ficha de tienda en plataforma).
- **Herramientas en Windows.** Los heredocs de bash con comillas mezcladas fallan a veces; para escribir archivos use la herramienta de archivos. Para detener un servidor de prueba, pare solo el PID que escucha en ese puerto, nunca todos los `php.exe`.

## 7. Forma de trabajo acordada con el usuario

- **Una fase a la vez**, con criterio de cierre explícito.
- **Pruebas de aislamiento primero.** Se escriben, se ejecutan, deben fallar y se commitean aparte, con un mensaje "(aún fallan)". Después va la implementación.
- **Un commit por cambio con sentido propio**, en español. Cada mensaje termina con `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.
- **Antes de cada commit:**
  - `vendor/bin/pint`;
  - un `grep` de restos de depuración (`dd(`, `dump(`, `var_dump`, `console.log`) y de `{!!`;
  - un `grep` de SQL crudo;
  - `php artisan test`, `composer audit` y `npm audit`.
- **Repositorio.** Nunca commitear `.env`. Verificar el remoto con `git remote get-url origin`. Hacer push solo cuando el usuario lo autorice (hasta ahora siempre lo hizo al cierre de cada bloque).
- **Migraciones.** Las ya subidas no se editan: se crea una migración nueva.
- **Diseño.** Si algo se aparta del documento de diseño, se anota en su anexo.
- **El usuario dijo "decida usted y continúe; solo deme el reporte".** Decida lo razonable, documéntelo y pregunte solo lo que esté en la sección 10 de `CLAUDE.md` y no esté ya resuelto aquí.

## 8. Lo que falta: Fase 3, vitrina pública (siguiente)

**Criterio de cierre:** dos tiendas muestran catálogos y apariencias distintas, y el carrito sobrevive a cerrar el navegador.

Alcance según el diseño v2:

1. **Rutas públicas** `/tienda/{tienda}/...` con el middleware `tienda.publica`, que ya existe y está probado. El parámetro debe llamarse `tienda`, porque `PorSegmentoRuta` lo lee y lo quita de la ruta.
2. **Pantallas:**
   - portada (productos destacados y categorías);
   - listado por categoría, paginado;
   - detalle con **selector de variantes**: combinación agotada marcada; la huella permite encontrar la variante;
   - búsqueda con **límite de tasa** y la búsqueda de texto completo de MySQL (sin motor externo).

   Solo muestran productos `activo`, variantes `activa`, categorías `activa`, y nada borrado.
3. **Carrito persistente.** Tablas `carritos` (`token` único guardado en cookie, `cliente_id` nulo, `estado`, `ultima_actividad_at`, `recordatorio_enviado_at`, `pedido_id`) y `carrito_items` (`UNIQUE(carrito_id, variante_id)`). **Guarda cantidades, nunca precios** (regla 12): el total se recalcula en el servidor. Ambos modelos llevan el trait. Antes de implementar, decidir cómo se firma la cookie (las de Laravel ya van cifradas).
4. **Apariencia.** Pantalla en el panel para `tienda_apariencia`:
   - colores validados como hexadecimal e inyectados como **variables CSS**, nunca como bloque de estilos;
   - plantilla del enum resuelta a una vista existente;
   - logo y banner por el mismo almacén de imágenes (también pendiente la imagen de categoría).

   Con CSP con nonce, las variables CSS deben ir en un `<style nonce>` generado con valores ya validados.
5. **Páginas de contenido.** Tabla `paginas` con `UNIQUE(tienda_id, slug, vigente)`. El contenido se **sanea con lista blanca al guardar**, no al mostrar; es la única excepción permitida para `{!! !!}`. No hay paquete sanitizador: la opción es escribir uno con `DOMDocument` (lista blanca de etiquetas y atributos; sin `script`, `iframe` ni atributos `on*`) o pedir autorización para un paquete. **Pregunte esto al usuario.**
6. **Caché del catálogo público.** El diseño pide Redis; mientras no exista, usar `Cache` sobre el store actual con llaves por tienda e invalidación al editar el catálogo.
7. **Estados de la tienda.** Vitrina apagada para suspendidas o canceladas (ya resuelto en el middleware) y 404 para tiendas en borrador. Agregar en el panel o en plataforma una acción para pasar de `borrador` a `activa` (hoy solo lo hace la plataforma).
8. **Pruebas primero.** Acceso cruzado de carritos (el token de una tienda no sirve en otra), carrito que sobrevive con la cookie, y dos tiendas con apariencias distintas.

## 9. Fases siguientes (resumen del diseño)

| Fase | Contenido |
| --- | --- |
| 4 | Departamentos y municipios (ya cargados), tarifas de envío, puntos de retiro, cupones, pedido con **descuento atómico** e **idempotencia**. `ServicioInventario::descontar()` ya existe para esto. Número de pedido con contador propio, nunca `MAX + 1` |
| 5 | Credenciales de pasarela cifradas con llave propia, distinta de `APP_KEY`; webhook con token, HMAC y los siete controles; simulador de pasarela |
| 6 | FEL: FACT con IVA desglosado hacia adentro (÷ 1.12), FPEQ sin desglose; XML del DTE, PDF con QR, cola idempotente |
| 7 | Devoluciones con NCRE |
| 8 | Correos reales, carrito abandonado, reseñas, feed XML |
| 9 | docker-compose con Nginx y dos réplicas, Redis, k6 con 150 usuarios |
| 10 | Despliegue en Oracle Cloud y documentación |

## 10. Pendientes del usuario

| Pendiente | Efecto mientras no esté |
| --- | --- |
| Credenciales de Cloudinary en `.env` (`CLOUDINARY_CLOUD_NAME`, `CLOUDINARY_API_KEY`, `CLOUDINARY_API_SECRET`) | Las fotos usan el almacén simulado |
| Autorizar o no un paquete para el QR del doble factor (por ejemplo `bacon/bacon-qr-code`) | El doble factor se configura con la clave o el enlace `otpauth://` |
| Autorizar o no un paquete sanitizador de HTML para `paginas` (fase 3) | Hay que escribir uno propio con `DOMDocument` |
| Fuente oficial de códigos INE de municipio | Los códigos quedan vacíos |
| Precios comerciales definitivos de los planes | Siguen los provisionales |

## 11. Historial de commits (más reciente arriba)

```
65a2d68 Documentar las decisiones delegadas y las notas de la fase 2
c6c77e6 Agregar catálogo de ejemplo a los datos de desarrollo
4e5e9b3 Agregar el catálogo al panel: categorías, productos, variantes y fotos
d6c447b Agregar servicios del catálogo, inventario e imágenes
704c176 Agregar el esquema y los modelos del catálogo con variantes
520d7b7 Resolver la tenencia antes de vincular modelos de la ruta
e4b378b Agregar pruebas de la fase 2: catálogo con variantes (aún fallan)
a920622 Agregar el comando suscripciones:actualizar-estados
4b7c85b Documentar las notas de implementación de la fase 1 en el diseño
1c28874 Aplicar los estados de suscripción y los datos fiscales en panel y plataforma
4d3e44c Resolver la tienda de los frentes públicos con estrategias intercambiables
4c63770 Alinear el esquema y los modelos de la fase 1 con el diseño v2
276e8d0 Agregar catálogo nacional de departamentos y municipios
9ef1edf Agregar pruebas de la alineación con el diseño v2 (aún fallan)
c90069c Agregar el diseño lógico v2 y las instrucciones completas del proyecto
4f949f9 Documentar puesta en marcha, cuentas de desarrollo y arquitectura
0f6a9bf Agregar seeders de desarrollo con diez tiendas y comando de administradores
1cccf67 Agregar plataforma, impersonación con caducidad y registro público
263ff21 Agregar panel de tienda: usuarios, configuración y estado
90a4e35 Agregar autenticación de dos guards con doble factor y auditoría
af95840 Agregar sistema de diseño, layouts y JavaScript modular
12a9105 Agregar modelo de datos de la fase 1 y ámbito de tienda
1f1211b Agregar pruebas de aislamiento multi-tenant e impersonación (aún fallan)
ef7fced Configurar entorno base: español, UTC y pruebas sobre MySQL
```

## 12. Mensaje sugerido para abrir el nuevo chat

> Retomamos el proyecto Tienda Universal en `C:\dev\tienda-universal`. Lea `CLAUDE.md`,
> `docs/diseno-logico-v2.md` (incluidos sus anexos) y `docs/traspaso.md` antes de hacer nada.
> Las fases 0, 1 y 2 están cerradas. Continúe con la fase 3 (vitrina pública) siguiendo la
> sección 8 del traspaso: pruebas primero, un commit por cambio, y al final deme el reporte.
