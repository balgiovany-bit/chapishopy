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

**Desde el 02/12/2026 comprar exige cuenta.** Cada usuario virtual inicia sesión una sola vez, al
empezar, con su comprador de `CargaSeeder` (`comprador{N}@carga.test`, 200 cuentas verificadas) y
conserva sus cookies entre vueltas (`noCookiesReset`). Los resultados de abajo son de antes de ese
cambio: el checkout ya no crea clientes, así que no deberían empeorar, pero la prueba **no se ha
repetido** con el ingreso.

Tres de cada diez usuarios van por la **"Edición limitada"**, que solo tiene **50 unidades**. Compiten
por las últimas: el sistema debe vender exactamente 50 y rechazar limpiamente al resto. Los otros
siete compran un producto con stock de sobra.

## Resultados en la máquina de desarrollo

> Esta corrida fue en la máquina de desarrollo, sin topes de CPU por servicio, y con las metas de
> latencia que tenía entonces el script. Para la VM de 2 vCPU, el script ya no tiene metas de
> latencia y el criterio que vale es el de la sección "Criterio de éxito en la VM".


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

## Criterio de éxito en la VM (2 vCPU, 8 GB)

Esta prueba mide que el **inventario quede íntegro** bajo concurrencia, **no la latencia**. Con 2
vCPU, 150 usuarios simultáneos saturan el CPU: las respuestas tardan segundos y algunas pueden
llegar a k6 como 502/504 cuando Nginx deja de esperar (60 s). Eso es esperado y **no reprueba**.

### Éxito: se cumplen las cuatro condiciones

Se leen en la salida de k6 y en `php artisan inventario:verificar --tienda=carga`:

1. **`inventario:verificar --tienda=carga` termina con "Inventario íntegro"** (código de salida 0).
   El stock de cada variante es la suma de su libro de movimientos, y cada pedido tiene exactamente
   su venta.
2. **Edición limitada: `Vendido + Stock final = 50` y `Stock final ≥ 0`.** Si
   `intentos_edicion_limitada` de k6 llegó a 50 o más, además **`Vendido = 50`** exactamente: había
   demanda para agotarla, así que no puede quedar stock sin vender.
3. **`errores_aplicacion = 0`.** Es el único umbral del script, así que k6 termina con código 0.
   Cuenta las respuestas HTTP 500, que son errores de la aplicación, no de saturación.
4. **Pedidos en la base ≥ `pedidos_creados` de k6, y la diferencia ≤ `respuestas_saturacion`.** k6
   solo cuenta un pedido cuando recibe la redirección a la página del pedido. Un checkout que terminó
   en la base pero cuya respuesta llegó como 502/504 aparece en la base y no en k6. Nunca puede haber
   menos pedidos en la base que los que contó k6.

### Fracaso: falla cualquiera de las cuatro

Un **stock negativo** o un **`Vendido` mayor que 50** en la edición limitada es un fracaso del
descuento atómico, sin importar nada más.

### Se reporta, pero no decide

Ninguno de estos valores tiene un mínimo ni un máximo:

- Latencias (p50, p95 y máximo).
- Peticiones por segundo.
- `respuestas_saturacion` (502/503/504).
- `rechazos_sin_stock`.
- Uso de CPU y memoria (`docker stats`).

### Cómo correrla contra la VM

El diseño pide correr k6 **desde la laptop, no desde la VM**: un generador de carga que compite por
el CPU con la aplicación mide su propia saturación.

Córrala **antes de abrir la plataforma al público**: al terminar se borra la base.

1. **En la VM**, agregue temporalmente a `.env.docker`:
   - Correo a registro: cada pedido de prueba dispara correos, y con Gmail serían unos 2 000 y
     bloquearían la cuenta.
   - Límites de tasa altos: todos los usuarios de k6 salen de la IP de su laptop.

   ```bash
   MAIL_MAILER=log
   PLATAFORMA_LIMITE_CHECKOUT_IP=100000
   PLATAFORMA_LIMITE_CARRITO_IP=100000
   PLATAFORMA_LIMITE_BUSQUEDA_IP=100000
   PLATAFORMA_LIMITE_CHECKOUT_TIENDA=100000
   PLATAFORMA_LIMITE_CARRITO_TIENDA=100000
   PLATAFORMA_LIMITE_BUSQUEDA_TIENDA=100000
   PLATAFORMA_LIMITE_INGRESO_IP=100000
   ```

   Aplíquelo y siembre la tienda de carga. El sembrado se niega en producción; se corre con otro
   entorno solo para ese comando:

   ```bash
   C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml"
   $C up -d
   $C run --rm -e APP_ENV=carga app1 php artisan db:seed --class=CargaSeeder --force
   ```

2. **Desde la laptop**, en la carpeta del repositorio:

   ```bash
   mkdir -p storage/carga
   docker run --rm -e BASE=https://chapishopy.duckdns.org \
     -v "$PWD/tests/carga:/scripts:ro" -v "$PWD/storage/carga:/resultados" \
     grafana/k6 run --summary-export=/resultados/resumen-vm.json /scripts/compra.js
   ```

   En Git Bash para Windows, anteponga `MSYS_NO_PATHCONV=1`.

3. **En la VM**, mientras corre, si quiere ver el consumo: `docker stats`. Al terminar:

   ```bash
   $C exec app1 php artisan inventario:verificar --tienda=carga
   ```

4. Anote el resultado contra las cuatro condiciones.

5. **Limpieza:**
   - Quite las líneas temporales de `.env.docker`.
   - `$C down -v`, que **borra la base**.
   - `./scripts/desplegar.sh` para empezar limpio.
   - Cree de nuevo la cuenta de plataforma.

### Comprobación con los topes de la VM (máquina de desarrollo, 26/11/2026)

Misma corrida con los topes de memoria y CPU de la VM aplicados a cada servicio (los mismos en la VM de Oracle de 12 GB y en la de Google Cloud de 8 GB):

| Condición | Resultado |
| --- | --- |
| 1. `inventario:verificar` | Inventario íntegro: 2 variantes y 1 187 pedidos |
| 2. Edición limitada | 62 intentos; vendido 50, stock final 0 |
| 3. `errores_aplicacion` | 0 |
| 4. Pedidos en la base contra k6 | 1 187 en la base y 1 187 contados por k6 (0 respuestas de saturación) |
| Se reporta | Latencia p95 4.19 s (antes 0.3 s sin topes), 46 peticiones/s |

**Resultado: éxito.** La latencia subió por los topes de CPU, como se esperaba, y no cuenta.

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
