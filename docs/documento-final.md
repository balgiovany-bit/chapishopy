# Chapishopy · Tu tienda en línea, hecha en Guatemala: documento final

Chapishopy es el nombre comercial de la plataforma (el repositorio conserva el nombre técnico `tienda-universal`).

Plataforma SaaS de comercio electrónico para Guatemala: un solo despliegue de Laravel donde varios
comercios independientes tienen su tienda en línea, con catálogo, inventario, pedidos, cobros y
facturación electrónica, aislados entre sí.

| | |
| --- | --- |
| Diseño | `docs/diseno-logico-v2.md` (y sus anexos por fase, que registran cada desvío y decisión) |
| Uso | `docs/manual-de-usuario.md` |
| Despliegue | `docs/despliegue.md` |
| Prueba de carga | `docs/prueba-de-carga.md` |
| Reglas de código | `CLAUDE.md` |

---

## 1. Qué hace

| Área | Funcionalidad |
| --- | --- |
| Plataforma | Planes con límites, suscripciones con gracia y solo lectura, suspensión de tiendas, impersonación de soporte de 30 min registrada, bitácora de auditoría |
| Catálogo | Productos con opciones y variantes combinatorias, stock por variante con libro de movimientos, fotos validadas por contenido, límites del plan |
| Vitrina | Una URL por tienda, tres plantillas y colores propios, búsqueda de texto completo, carrito persistente, páginas en Markdown, reseñas verificadas, feed XML, WhatsApp |
| Checkout | Envío por departamento y municipio o retiro, cupones, NIT y CUI con dígito verificador, teléfono de Guatemala, descuento de stock atómico, idempotencia |
| Cuenta del comprador | Registro con correo verificado, reclamo de las compras hechas como invitado, "Mis pedidos", avisos opcionales, una cuenta por tienda |
| Pagos | Tarjeta por pasarela (simulador detrás de una interfaz) con webhook firmado y conciliación si el webhook no llega, transferencia con comprobante, contra entrega |
| Facturación FEL | FACT con IVA desglosado hacia adentro y FPEQ sin desglose, XML del DTE, PDF con QR, emisión en cola, notas de crédito |
| Devoluciones | Parciales, reingreso selectivo de stock, NCRE por el monto devuelto, reembolso registrado |
| Correos | Pedido, guía, factura y nota de crédito con PDF, avisos a la tienda, recordatorio de carrito abandonado |

## 2. Arquitectura

- **Stack:** PHP 8.4, Laravel 13, MySQL 8, Redis, Blade, JavaScript sin framework (un módulo por
  pantalla) y Vite.
- **Despliegue** (`docker-compose.yml`):
  - Caddy para HTTPS.
  - Nginx delante de dos réplicas de PHP-FPM.
  - Worker de colas y scheduler.
  - MySQL y Redis, en una VM de Google Cloud (prueba gratuita).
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

### Dinero, stock y numeración

- **Montos.** `DECIMAL(12,2)` y `bcmath`, nunca flotantes. El total se recalcula siempre en el
  servidor. Los precios quedan congelados en el pedido.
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
- **Archivos.** JPG, PNG o WebP validados por contenido; SVG prohibido; nombre generado.
- **Sesión y acceso.**
  - Doble factor obligatorio para el dueño y la plataforma.
  - Rotación de sesión al iniciar sesión y al cambiar contraseña.
  - Límites de tasa en inicio de sesión, recuperación, checkout, carrito, búsqueda, imágenes y
    webhooks.
- **Transporte.**
  - HTTPS con HSTS.
  - CSP con nonce.
  - `X-Frame-Options`, `X-Content-Type-Options` y `Referrer-Policy` en toda respuesta, también en
    las de error.
- **Auditoría.**
  - Se registra: sesiones, accesos denegados, estados de pedido, comprobantes, documentos fiscales,
    credenciales y toda acción bajo impersonación.
  - Nunca se registran contraseñas, tokens, firmas ni datos de tarjeta.
- **Secretos.** `.env` y `.env.docker` fuera de Git, verificados antes de cada push. Las pruebas
  generan sus propias llaves.

## 4. Calidad

- **373 pruebas automatizadas** (2 355 aserciones) en verde.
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
| Pasarela de pago real | Solo el simulador: falta acceso al sandbox de una pasarela. Entra como otra implementación de `PasarelaPagos`, sin tocar el webhook |
| Certificador FEL real | Simulado; requiere contrato. Entra como otra implementación de `Certificador` |
| Esquema FEL | Sin confirmar contra el XSD: el atributo `Version`, el código postal, la frase obligatoria de FPEQ y la versión del complemento de NCRE (anexos de las fases 6 y 7) |
| Envío real de correo | Probado con Mailpit; falta poner una contraseña de aplicación de Gmail en el entorno |
| Cloudinary | Sin credenciales: las imágenes usan el almacén simulado |
| Códigos INE de municipio | Sin fuente oficial cargada |
| Despliegue en Google Cloud | Infraestructura y guía listas (`docs/despliegue.md`); falta crear la cuenta y la VM. Oracle Cloud se descartó por falta de capacidad. El cierre de la fase 10, "el evaluador entra desde su teléfono y completa una compra", depende de ese paso |
