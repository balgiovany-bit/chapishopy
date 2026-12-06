# Chapishopy · Tu tienda en línea, hecha en Guatemala: documento final

Chapishopy es el nombre comercial de la plataforma (el repositorio conserva el nombre técnico `tienda-universal`).

Plataforma SaaS de comercio electrónico para Guatemala: un solo despliegue de Laravel donde varios
comercios independientes tienen su tienda en línea, con catálogo, inventario, pedidos, cobros y
facturación electrónica, aislados entre sí. Publicada en <https://chapishopy.duckdns.org>.

Actualizado al 05/12/2026.

| | |
| --- | --- |
| Diseño | `docs/diseno-logico-v2.md` (y sus anexos, que registran cada desvío y decisión) |
| Recorrido por pantallas | `docs/flujo-de-la-aplicacion.md` (lo que ve cada persona, sacado del código) |
| Uso | `docs/manual-de-usuario.md` |
| Despliegue y operación | `docs/despliegue.md` |
| Prueba de carga | `docs/prueba-de-carga.md` |
| Inspección de seguridad | `docs/inspeccion-seguridad-2026-12-03.md` |
| Reglas de código | `CLAUDE.md` |

---

## 1. Qué hace

| Área | Funcionalidad |
| --- | --- |
| Plataforma | Planes con límites y funciones, suscripciones con gracia y solo lectura, suspensión y retiro de tiendas, impersonación de soporte de 30 min registrada, bitácora de auditoría, bandeja de soporte, comunicados, finanzas (cobros de suscripción y gastos), rescate de cuentas, tiendas de demostración |
| Equipo del comercio | Dueño, administrador y empleado con permisos distintos; el empleado despacha pedidos sin cancelar ni tocar dinero. Historial de sesiones y cierre a distancia |
| Catálogo | Productos con opciones y variantes combinatorias, stock por variante con libro de movimientos, fotos validadas por contenido y recortadas en el navegador, datos propios por tipo de tienda, costo y ganancia, productos o categorías «solo vitrina» (por ejemplo, armas y municiones), límites del plan |
| Vitrina | Una URL por tienda, tres plantillas, un solo editor (secciones, estilo, logo, menú, pie y ficha del producto) con vista previa y deshacer, páginas en Markdown, búsqueda de texto completo, filtros por dato de producto, carrito persistente, reseñas verificadas, mapa de ubicaciones, redes y WhatsApp, feed XML, quejas y sugerencias |
| Cuenta del comprador | Comprar exige cuenta; registro que entra de una vez y confirma el correo después; ingreso con Google; «Mis pedidos», direcciones con mapa, promociones solo con permiso, «Cerrar mi cuenta» con sus datos borrados y sus pedidos conservados |
| Checkout y logística | Envío por departamento y municipio o retiro en tienda con código, cupones, NIT y CUI con dígito verificador, descuento de stock atómico, idempotencia. Estados de despacho con guía, «listo para recoger» y «no se pudo entregar»; la contra entrega se factura al entregar |
| Pagos | Tarjeta por pasarela (simulador detrás de una interfaz) con webhook firmado y conciliación si el webhook no llega, transferencia con comprobante privado, contra entrega |
| Facturación FEL | FACT con IVA desglosado hacia adentro y FPEQ sin desglose, XML del DTE, PDF con QR, emisión en cola, notas de crédito |
| Devoluciones | Parciales, reingreso selectivo de stock, NCRE por el monto devuelto, reembolso registrado; el comprador la pide desde su pedido entregado |
| Avisos y correos | Campanita para el comercio y la plataforma. Correos de pedido, guía, factura y nota de crédito con PDF, pedido cancelado, comprobante rechazado, respuestas a quejas, carrito abandonado y campañas por correo con tope diario y mensual |
| Estadísticas | Tablero del comercio (ventas, lo que espera atención, poco stock) y de la plataforma (agregados de todas las tiendas, cada una dentro de su ámbito) |

## 2. Arquitectura

- **Stack:** PHP 8.4, Laravel 13, MySQL 8, Redis, Blade, JavaScript sin framework (un módulo por
  pantalla) y Vite.
- **Despliegue** (`docker-compose.yml` y `docker-compose.produccion.yml`):
  - Caddy para HTTPS con Let's Encrypt.
  - Nginx delante de dos réplicas de PHP-FPM.
  - Worker de colas y scheduler.
  - MySQL y Redis con contraseña, en una VM de Google Cloud (prueba gratuita, hasta el 1/3/2027).
  - Respaldo diario de la base con 14 copias conservadas, y guía de mudanza.
- **Capas** (`CLAUDE.md` §4):
  - Rutas con middleware.
  - Form Requests para validar.
  - Controladores delgados.
  - Servicios con las reglas de negocio.
  - Jobs que reciben ids y recargan dentro del ámbito de su tienda.
  - Policies para los permisos.

### Aislamiento entre comercios

La tienda activa la fija un middleware: en el panel desde el usuario autenticado, nunca desde la
petición; en la vitrina desde la URL. Todo modelo operativo lleva el trait `PerteneceATienda`. Su
ámbito global filtra y asigna `tienda_id`, y **falla cerrado**: sin tienda activa, una consulta no
devuelve nada.

Defensas en capas:

- **Ámbito global y policies**, dos barreras independientes.
- **Respuestas que no revelan nada.** Un registro de otra tienda responde 403 en el panel y 404 en la
  vitrina.
- **Ninguna consulta salta el ámbito.** No hay `DB::table`, SQL crudo ni `withoutGlobalScopes` (una
  búsqueda lo verifica antes de cada commit).
- **Caché y jobs.** Las llaves de caché llevan la tienda y su versión. Los jobs fijan su tienda
  explícitamente.
- **Sin superusuario.** El administrador de plataforma ve agregados; para operar dentro de una tienda
  tiene que impersonar, con motivo y por 30 minutos.

### Dinero, stock y numeración

- **Montos.** `DECIMAL(12,2)` y `bcmath`, nunca flotantes. El total se recalcula siempre en el
  servidor. Los precios y el costo quedan congelados en el pedido.
- **Stock.** Se descuenta con una actualización condicional en la misma sentencia que lo comprueba,
  dentro de la transacción del pedido, con un orden fijo de bloqueo: carrito → variantes por id →
  cupón → contador.
- **Numeración.** Pedidos, documentos y devoluciones salen de un contador por tienda bloqueado en la
  transacción, nunca de `MAX + 1`.
- **Idempotencia.** El checkout, el webhook y la emisión fiscal llevan llave o índice único: un
  doble clic o un reintento no duplican nada.

### Pagos

El webhook aplica, en orden:

1. Token opaco que identifica la tienda.
2. HMAC SHA-256 con el secreto de esa tienda.
3. Ventana de tiempo.
4. Evento único por tienda.
5. Pertenencia del pedido a esa tienda.
6. Confirmación contra la API de la pasarela.
7. Verificación de monto y moneda.

Las credenciales de cada tienda van cifradas con una llave distinta de `APP_KEY`. La aplicación
nunca recibe datos de tarjeta.

### Facturación

En Guatemala el precio ya incluye el IVA:

- **Desglose.** Gravable = total ÷ 1.12 e IVA = total − gravable, con un solo redondeo por documento.
  La diferencia de redondeo se reparte entre los renglones por el método del mayor residuo, así que
  la suma de los renglones es exactamente el total.
- **XML.** Sigue el esquema FEL de la SAT (`fel/0.2.0`, verificado contra su repositorio oficial de
  catálogos).
- **Certificación.** Está detrás de una interfaz; hoy es simulada y el PDF lo advierte.

## 3. Seguridad

Resumen de los controles de `CLAUDE.md` §6, todos implementados:

- **Entrada.**
  - Form Request en cada endpoint que escribe.
  - `$fillable` explícito.
  - Normalización de los datos.
  - Rechazo de UTF-8 inválido.
- **Salida.** Blade escapa todo; la única salida sin escapar es el Markdown de las páginas, con HTML
  y enlaces inseguros desactivados.
- **Archivos.** JPG, PNG o WebP validados por contenido; SVG prohibido; nombre generado. Los
  comprobantes de transferencia van a un disco privado y solo se ven desde el panel.
- **Sesión y acceso.**
  - Doble factor obligatorio para el dueño y la plataforma.
  - Rotación de sesión al iniciar sesión y al cambiar contraseña; historial de sesiones con cierre a
    distancia.
  - Límites de tasa en inicio de sesión, recuperación, checkout, carrito, búsqueda, imágenes y
    webhooks.
- **Transporte.**
  - HTTPS con HSTS.
  - CSP con nonce, sin estilos ni scripts en línea.
  - `X-Frame-Options`, `X-Content-Type-Options` y `Referrer-Policy` en toda respuesta, también en
    las de error.
- **Auditoría.**
  - Se registra: sesiones, accesos denegados, estados de pedido, comprobantes, documentos fiscales,
    credenciales, rescates de cuenta y toda acción bajo impersonación.
  - Nunca se registran contraseñas, tokens, firmas ni datos de tarjeta.
- **Secretos.** `.env` y `.env.docker` fuera de Git; el historial completo se revisa antes de cada
  push, porque el espejo es público. Las pruebas generan sus propias llaves.
- **Inspección del 03/12/2026.** Ocho hallazgos (uno alto, dos medios y cinco bajos), todos
  corregidos o aceptados con motivo (`docs/inspeccion-seguridad-2026-12-03.md`). El alto, Laravel con
  la CVE-2026-142610, ya está corregido también en el servidor.

## 4. Calidad

- **887 pruebas automatizadas** (6 292 aserciones) en verde, contra MySQL.
  Cubren cada regla de las once inviolables, y cada fase tiene su prueba de cierre:
  - Acceso cruzado entre tiendas: 403.
  - Impersonación registrada que caduca.
  - Seis variantes y la séptima rechazada por el plan.
  - Dos vitrinas distintas.
  - Dos procesos compran la última unidad: uno pasa.
  - Pago en el simulador que llega a `PAGADO` sin intervención.
  - Factura en los dos regímenes.
  - Devolución parcial con NCRE.
  - Correo con la factura adjunta.
- **Pruebas primero.** Cada fase empezó con sus pruebas, commiteadas aparte con "(aún fallan)".
- **Prueba de carga.** k6 con 150 usuarios simultáneos y 0 errores en 24 580 peticiones; checkout
  con p95 de 437 ms; la edición limitada vendió exactamente sus 50 unidades; inventario íntegro en
  3 517 pedidos. La prueba encontró tres problemas reales que se corrigieron
  (`docs/prueba-de-carga.md`).
- `composer audit` y `npm audit` sin vulnerabilidades. Código formateado con Pint.

## 5. Lo que queda fuera o pendiente

| Tema | Estado |
| --- | --- |
| Despliegue completo | El servidor corre el código del 03/12/2026 con Laravel 13.45.0. Lo posterior (entre otros, comprobantes en disco privado, contraseña de Redis y los avisos del 05/12) espera la autorización del responsable para subir |
| Prueba del evaluador | La fase 10 se cierra cuando el evaluador entra desde su teléfono a la aplicación publicada y completa una compra |
| Pasarela de pago real | Solo el simulador: falta acceso al sandbox de una pasarela. Entra como otra implementación de `PasarelaPagos`, sin tocar el webhook |
| Certificador FEL real | Simulado; requiere contrato. Entra como otra implementación de `Certificador` |
| Esquema FEL | Sin confirmar contra el XSD: el atributo `Version`, el código postal, la frase obligatoria de FPEQ y la versión del complemento de NCRE (anexos de las fases 6 y 7) |
| Cobro de suscripciones | Manual: la plataforma registra el cobro; el comercio lo pide con «Renovar mi plan» |
| Cloudinary | Opcional. Sin credenciales, las imágenes van al volumen `imagenes` del servidor |
| Códigos INE de municipio | Sin fuente oficial cargada |
| Precios de los planes | Provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449 |
| Servidor | La prueba gratuita de Google Cloud vence el 1/3/2027; antes hay que mudar la aplicación (`docs/despliegue.md`, 8.2) |
