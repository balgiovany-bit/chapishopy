# Chapishopy · Tu tienda en línea, hecha en Guatemala

Nombre comercial de la plataforma. La carpeta, el repositorio y la base conservan el nombre técnico `tienda-universal`. La marca sale de
`APP_NAME` y `PLATAFORMA_LEMA`: cambiarla es cambiar esos dos valores, no las vistas.

Plataforma SaaS multi-tenant de comercio electrónico para Guatemala. Un solo despliegue de Laravel
donde cada comercio administra su catálogo, inventario, pedidos y clientes, aislado de los demás
por `tienda_id`.

El diseño completo está en [docs/diseno-logico-v2.md](docs/diseno-logico-v2.md); su anexo final registra
dónde la implementación difiere y qué queda pendiente de confirmar.

## Estado

Las fases 0 a 9 están cerradas, cada una con su prueba de cierre. La 10 tiene listas la infraestructura y la documentación; se cierra cuando la plataforma esté publicada en la VM y el evaluador compre desde su teléfono.

| Fase | Prueba que la cierra |
| --- | --- |
| 0 · Entorno | Laravel 13 sobre MySQL 8 |
| 1 · Fundación multi-tenant y plataforma | `AccesoCruzadoUsuariosTest` (403), `ImpersonacionTest` |
| 2 · Catálogo con variantes | `CierreFaseDosTest` |
| 3 · Vitrina pública | `CierreFaseTresTest` |
| 4 · Checkout y logística | `ConcurrenciaUltimaUnidadTest` (dos procesos compran la última unidad) |
| 5 · Pagos | `CierreFaseCincoTest`, `WebhookPasarelaTest` |
| 6 · Facturación FEL | `CierreFaseSeisTest` (FACT y FPEQ) |
| 7 · Devoluciones | `DevolucionesTest` (devolución parcial con NCRE) |
| 8 · Correos y canales | `CorreosTransaccionalesTest`; entrega real comprobada con Mailpit |
| 9 · Endurecimiento y carga | `docs/prueba-de-carga.md`: k6 con 150 usuarios, 0 errores, inventario íntegro |
| 10 · Despliegue y documentación | Lista para ejecutar: `docs/despliegue.md`, `docs/manual-de-usuario.md`, `docs/documento-final.md`. Falta crear la VM de Google Cloud |

Lo que sigue simulado o pendiente (pasarela y certificador FEL reales, Gmail, Cloudinary, la VM) está
en la sección 5 de [docs/documento-final.md](docs/documento-final.md).

## Puesta en marcha

Requisitos: PHP 8.4 con `bcmath` y `pdo_mysql`, Composer, Node 20+ y MySQL 8.

```bash
composer install
npm install
cp .env.example .env          # ajuste DB_* y SESSION_SECURE_COOKIE
php artisan key:generate
php artisan migrate
php artisan db:seed           # solo en desarrollo: 3 tiendas (una por plan), 1 administrador, 340 municipios
npm run build                 # o npm run dev mientras desarrolla
php artisan serve
php artisan schedule:work     # suscripciones, pedidos vencidos y recordatorios de carrito
php artisan queue:work        # facturas, correos y el webhook del simulador de pasarela
```

Los correos de desarrollo van a Mailpit (ver `.env.example`); se leen en <http://127.0.0.1:8025>.

En producción solo se cargan los catálogos: `php artisan db:seed --class=PlanesSeeder` y
`--class=UbicacionesSeeder`.

Las pruebas usan la base `tienda_universal_pruebas` (ver `phpunit.xml`); créela vacía con
`utf8mb4_unicode_ci` antes de `php artisan test`.

### Cuentas de desarrollo

Todas usan la contraseña `Contrasena-Prueba-2026` (constante `UserFactory::CONTRASENA`).

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@chapishopy.test` |
| Panel (dueño) | `/panel/ingresar` | `dueno@cafe-antigua.test` (y las otras nueve tiendas) |
| Panel (empleado) | `/panel/ingresar` | `empleado@cafe-antigua.test` |

El dueño y el administrador deben activar la verificación en dos pasos en su primer ingreso.
En producción las cuentas de plataforma se crean con `php artisan plataforma:crear-administrador`.

## Arquitectura

| Pieza | Dónde |
| --- | --- |
| Ámbito de tienda | `app/Multitienda`: `ContextoTienda` (por petición), `AmbitoTienda` (falla cerrado), trait `PerteneceATienda` |
| Guards | `web` → `users`, `cliente` → `clientes`, `plataforma` → `administradores_plataforma` |
| Tienda en frentes públicos | `tienda.publica` con estrategia configurable en `plataforma.resolucion_tienda`: `segmento` (`/tienda/{slug}`), `subdominio` o `dominio` |
| Límites del plan | `ServicioLimitesPlan`, único punto de consulta |
| Suscripciones | prueba/activa: panel completo; vencida: aviso y gracia; suspendida/cancelada: solo lectura |
| Middleware | `tienda.activa`, `tienda.publica`, `impersonacion`, `dos.factores:{area}`, `sin.impersonacion`, cabeceras de seguridad |
| Reglas de negocio | `app/Servicios` |
| Autorización | `app/Policies` + middleware `can` |
| Auditoría | `ServicioAuditoria`: solo inserción, descarta secretos |
| Vistas | Blade con componentes en `resources/views/components` |
| JS | Un módulo por área en `resources/js/{modulo}/{modulo}.js` |

`tests/Unit/ModelosOperativosTest` falla si se agrega un modelo sin el trait de ámbito y sin
justificarlo en su lista de excepciones.

## Docker y despliegue

`docker-compose.yml` levanta Nginx, dos réplicas de PHP-FPM, el worker, el scheduler, MySQL y Redis;
`docker-compose.produccion.yml` agrega Caddy con HTTPS. La guía paso a paso está en
[docs/despliegue.md](docs/despliegue.md), y la prueba de carga en
[docs/prueba-de-carga.md](docs/prueba-de-carga.md).

## Antes de entregar

```bash
php artisan test
vendor/bin/pint
php artisan inventario:verificar
composer audit
npm audit
```
