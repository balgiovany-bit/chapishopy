# Tienda Universal

Plataforma SaaS multi-tenant de comercio electrónico para Guatemala. Un solo despliegue de Laravel
donde cada comercio administra su catálogo, inventario, pedidos y clientes, aislado de los demás
por `tienda_id`.

El diseño completo está en [docs/diseno-logico-v2.md](docs/diseno-logico-v2.md); su anexo final registra
dónde la implementación difiere y qué queda pendiente de confirmar.

## Estado

| Fase | Estado |
| --- | --- |
| 0 · Entorno | Cerrada: Laravel 13 sobre MySQL 8, pruebas en base propia |
| 1 · Fundación multi-tenant y plataforma | Cerrada y alineada con el diseño v2: `AccesoCruzadoUsuariosTest` (403) e `ImpersonacionTest` (registro y caducidad) |
| 2 · Catálogo con variantes | Cerrada: `CierreFaseDosTest` (dos opciones, seis variantes con foto, la séptima rechazada) y `AccesoCruzadoCatalogoTest` |
| 3 · Vitrina pública | Pendiente |

## Puesta en marcha

Requisitos: PHP 8.4 con `bcmath` y `pdo_mysql`, Composer, Node 20+ y MySQL 8.

```bash
composer install
npm install
cp .env.example .env          # ajuste DB_* y SESSION_SECURE_COOKIE
php artisan key:generate
php artisan migrate
php artisan db:seed           # solo en desarrollo: 10 tiendas, 1 administrador, 340 municipios
npm run build                 # o npm run dev mientras desarrolla
php artisan serve
php artisan schedule:work     # vence y suspende suscripciones a diario
```

En producción solo se cargan los catálogos: `php artisan db:seed --class=PlanesSeeder` y
`--class=UbicacionesSeeder`.

Las pruebas usan la base `tienda_universal_pruebas` (ver `phpunit.xml`); créela vacía con
`utf8mb4_unicode_ci` antes de `php artisan test`.

### Cuentas de desarrollo

Todas usan la contraseña `Contrasena-Prueba-2026` (constante `UserFactory::CONTRASENA`).

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@tienda-universal.test` |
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

## Antes de entregar

```bash
php artisan test
vendor/bin/pint
composer audit
npm audit
```
