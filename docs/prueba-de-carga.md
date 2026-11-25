# Prueba de carga (fase 9)

**Criterio de cierre:** reporte de k6 con 150 usuarios simultáneos y el inventario íntegro.
**Resultado (25/11/2026): cumplido.** Cero errores, todas las metas de tiempo dentro del límite, la
edición limitada vendió exactamente sus 50 unidades y `inventario:verificar` no encontró diferencias.

## Qué se probó

El stack completo de `docker-compose.yml`:

- Nginx delante de **dos réplicas de PHP-FPM** (20 procesos cada una).
- Worker de colas y scheduler.
- MySQL 8.
- Redis, que guarda la sesión, la caché y las colas.

Corrió en una sola máquina de desarrollo (Windows 11 con Docker Desktop), con k6 en un contenedor de
la misma red.

El script `tests/carga/compra.js` sube a **150 usuarios simultáneos** en 30 s, los mantiene 2 minutos
y los baja en 20 s. Cada usuario repite el recorrido de un comprador:

1. Portada.
2. Ficha de producto.
3. Agregar al carrito.
4. Checkout con retiro en tienda y pago contra entrega.

Entre un paso y otro espera de 1 a 2 s, como lo haría una persona.

Tres de cada diez usuarios van por la **"Edición limitada"**, que solo tiene **50 unidades**. Compiten
por las últimas: el sistema debe vender exactamente 50 y rechazar limpiamente al resto. Los otros
siete compran un producto con stock de sobra.

## Resultados

| Métrica | Meta | Resultado |
| --- | --- | --- |
| Usuarios simultáneos | 150 | **150** |
| Peticiones fallidas | < 1 % | **0 %** (0 de 24 580) |
| Verificaciones de k6 | > 99 % | **100 %** |
| Páginas, p95 | < 2 s | **39.6 ms** (mediana 20.7 ms) |
| Checkout, p95 | < 3 s | **437 ms** (mediana 272 ms) |
| Rendimiento | — | 141 peticiones/s, 20 pedidos/s |
| Pedidos creados | — | **3 517** |
| Pedidos de la edición limitada | exactamente 50 | **50** |
| Rechazos por falta de stock | — | 1 399 (agotada la edición limitada) |

### Integridad del inventario

Comprobación después de la prueba:

```
$ php artisan inventario:verificar
Inventario íntegro: 2 variantes y 3517 pedidos revisados.
```

`inventario:verificar` comprueba, tienda por tienda, dos cosas:

- El stock de cada variante es exactamente la suma de su libro de movimientos.
- Cada pedido tiene su movimiento de venta y, si se canceló, su liberación.

La edición limitada terminó con stock 0 y 50 unidades vendidas. Ninguna venta de más y ningún stock
negativo.

## Lo que la prueba encontró y se corrigió

Las dos primeras corridas fallaron. Cada falla era real y se corrigió en el código:

| Corrida | Síntoma | Causa | Corrección |
| --- | --- | --- | --- |
| 1 | 7.4 % de peticiones fallidas (502/504), respuestas de 60 s | El primer pedido de la tienda creaba la fila de su contador. Con decenas de compras simultáneas, todas intentaban insertarla con bloqueos de rango y se interbloqueaban; las que quedaban esperando ocupaban procesos de PHP-FPM | Los contadores nacen con la tienda (`ServicioContadores::asegurar`), con una migración de datos para las tiendas existentes. La creación del pedido se repite hasta tres veces si MySQL la elige como víctima de un interbloqueo |
| 2 | Igual, ya sin interbloqueos | Nginx mantenía conexiones persistentes con PHP-FPM (`keepalive` + `fastcgi_keep_conn`). Cada conexión deja un proceso de PHP apartado esperando la siguiente petición, y se agotaban | Conexiones sin persistencia |
| 3 | 0 % de errores, pero checkout con p95 de 9.8 s | Al comprador nuevo se le crea un cliente con contraseña aleatoria, y su bcrypt (~250 ms) corría **dentro** de la transacción del pedido, con el carrito y la variante bloqueados. Todas las compras del mismo producto hacían fila detrás | El hash se calcula antes de tomar los bloqueos |
| 4 | **Todas las metas cumplidas** | — | — |

Ninguna corrección relajó una regla. El stock se sigue descontando con una actualización condicional
dentro de la transacción. El número de pedido sigue saliendo de un contador bloqueado. Lo único que
cambió es cuánto tiempo se retienen los bloqueos.

## Límites de la prueba

- **Una sola IP.** Todos los usuarios de k6 salen de la misma dirección, así que
  `docker-compose.carga.yml` sube los límites de tasa por IP de la vitrina
  (`PLATAFORMA_LIMITE_*`). En producción se quedan en los valores de `config/plataforma.php`, por
  ejemplo 10 checkouts por minuto por IP.
- **Misma máquina.** k6, la base de datos y la aplicación compartieron CPU y disco. Una VM con Linux
  y disco local no debería rendir menos.
- **Una sola tienda.** Todos los pedidos se serializan en el contador de pedidos de su tienda, por
  diseño (regla 9). En este equipo eso deja un techo cercano a 20 pedidos por segundo por tienda.
  Varias tiendas no compiten entre sí.
- **Sin pagos ni facturas.** Los pedidos son de contra entrega: no se pagan durante la prueba, así
  que no se emiten facturas ni se generan PDF. La facturación corre en la cola, fuera de la petición
  web.

## Cómo repetirla

```bash
cp .env.docker.example .env.docker            # complete APP_KEY, PASARELA_LLAVE_CIFRADO y las contraseñas de la base
C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.carga.yml"
$C build
$C up -d
$C exec app1 php artisan migrate --force
$C exec app1 php artisan db:seed --class=CargaSeeder --force
mkdir -p storage/carga
$C run --rm k6 run --summary-export=/resultados/resumen.json /scripts/compra.js
$C exec app1 php artisan inventario:verificar
$C down -v                                    # borra los datos de la prueba
```

En Git Bash para Windows, anteponga `MSYS_NO_PATHCONV=1` al comando de k6 para que no reescriba las
rutas `/scripts` y `/resultados`.
