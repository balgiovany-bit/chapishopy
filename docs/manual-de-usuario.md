# Manual de usuario de TUTI · Tu Tienda Universal Guatemala

TUTI es una plataforma donde varios comercios de Guatemala tienen cada uno su tienda en
línea, con su catálogo, sus pedidos y sus facturas, separados de los demás.

Hay tres tipos de usuario, cada uno con su propia entrada:

| Quién | Dónde entra | Qué hace |
| --- | --- | --- |
| **Comercio** (dueño, administrador, empleado) | `/panel` | Administra su tienda |
| **Comprador** | `/tienda/<su-tienda>` | Compra sin crear cuenta |
| **Administrador de la plataforma** | `/plataforma` | Administra los comercios |

---

## 1. Para el comercio

### Abrir la tienda

1. **Registro** en `/registro`: nombre de la tienda, la dirección pública (`/tienda/mi-comercio`) y
   los datos del dueño. La tienda nace en *borrador*, invisible al público.
2. **Doble factor.** Es obligatorio para el dueño. Escanee el código QR con Google Authenticator,
   Microsoft Authenticator o similar, y guarde los códigos de recuperación.
3. **Mi tienda.** Complete el NIT, el régimen fiscal (general o pequeño contribuyente), la dirección,
   el código de establecimiento de su RTU y su régimen de ISR. Sin NIT y dirección no se pueden
   emitir facturas.
4. **Publicar.** Con al menos un producto visible, use **Abrir mi tienda** en el inicio del panel.

### Equipo

En **Usuarios**, el dueño invita a su equipo:

| Rol | Puede |
| --- | --- |
| Dueño | Todo, incluidos los datos de la tienda, la apariencia, los cobros y el equipo |
| Administrador | Catálogo, páginas, pedidos, devoluciones y reseñas |
| Empleado | Consultar |

### Catálogo

- **Categorías y subcategorías**, con imagen opcional. Cree primero las principales («Ropa») y dentro
  de cada una sus subcategorías con **+ Subcategoría** («Camisas»). En el producto elija la más
  específica.
- **Marcas** (opcional): créelas en **Marcas** y elíjalas en cada producto. En la vitrina cada marca
  tiene su página.
- El **enlace** de productos, categorías y páginas se crea solo con el nombre; solo se cambia en
  «Opciones avanzadas».
- **Productos.** Un producto sin opciones tiene un solo precio y stock. Con opciones (por ejemplo
  Talla y Color), **Crear variantes** crea todas las combinaciones; cada una tiene su precio, SKU y
  stock.
- **Fotos.** JPG, PNG o WebP. Se valida el contenido real del archivo.
- **Publicar** o **Despublicar** controla si el producto aparece en la vitrina.
- **Límites del plan.** Su plan limita cuántos productos, variantes e imágenes puede tener. El panel
  avisa al llegar al límite.

### Vitrina

- **Apariencia** (solo el dueño). Se ordena en cinco partes y todo se ve al momento en la vista previa
  de la derecha; los compradores lo ven al pulsar **Guardar apariencia**.
  - **Estilo**: plantilla (clásica, moderna o minimalista), colores (hay ocho paletas listas que se
    leen bien todo el día), tipografía, esquinas y color de fondo.
  - **Portada**: estilo suave o intensa, texto pequeño, título, frase de bienvenida, texto del botón,
    imagen de portada y un anuncio de una línea para promociones u horarios.
  - **Secciones**: qué se muestra en la portada y en qué orden (ventajas, categorías, destacados,
    novedades y "Sobre nosotros"), las ventajas con su ícono y el texto de "Sobre nosotros".
  - **Productos**: forma de las fotos, tres o cuatro productos por fila y si se ve la descripción corta.
  - **Logo, pie y redes**: logo, color del pie, enlaces a Facebook, Instagram, TikTok y YouTube, y un
    botón flotante de WhatsApp (necesita un teléfono de Guatemala en **Mi tienda**).
  - Un campo vacío usa el texto de la plantilla. Ningún texto admite HTML: se muestra tal cual.
- **Páginas**: "Quiénes somos", "Envíos", "Devoluciones"… Se escriben en Markdown y se pueden ver
  antes de publicarlas.

### Envíos y cupones

- **Envíos**:
  - Tarifas por departamento o por municipio, con días estimados y monto para envío gratis.
  - Puntos de retiro en tienda.
- **Cupones**: porcentaje, monto fijo o envío gratis, con vigencia, monto mínimo y límite de usos.

### Cobros

En **Cobros** el dueño elige qué métodos ofrece:

- **Tarjeta.** Requiere las credenciales de su cuenta de pasarela. Se guardan cifradas y nunca se
  vuelven a mostrar, solo sus últimos cuatro caracteres. No se pueden cambiar durante una sesión de
  soporte.
- **Transferencia.** Usted escribe el banco y la cuenta. El comprador sube la foto del comprobante y
  usted lo valida o lo rechaza con un motivo desde el pedido.
- **Contra entrega.** Se cobra al entregar. Marque el pedido como **Pagado** cuando reciba el dinero.

### Pedidos

Cada pedido pasa por estos estados: **Pendiente** → **Pagado** → **En preparación** → **En ruta** →
**Entregado**. Cancelar un pedido devuelve su stock.

- **Despacho.** Al pasar un envío a **En ruta** elija la empresa de paquetería (Cargo Expreso, Guatex,
  Forza, Correos, mensajería propia u «Otra») y escriba el número de guía: son obligatorios. El
  comprador ve las etapas y la guía en su pedido y en «Mi cuenta».

- **Pedidos sin pagar.** Los de tarjeta se cancelan solos a los 60 minutos y los de transferencia a
  las 48 horas. Los de contra entrega no vencen.
- **En revisión.** Si un pago llega después de que el pedido se canceló, el pedido queda **En
  revisión** y usted recibe un correo. Márquelo pagado para volver a apartar el stock y despacharlo,
  o cancélelo y reembolse al comprador.

### Facturas

Cuando un pedido queda pagado, la factura se emite sola en segundo plano:

- **FACT** en el régimen general, con el IVA desglosado.
- **FPEQ** para pequeño contribuyente, sin desglose.

El comprador la recibe por correo con el PDF y puede descargarla desde su pedido. En **Facturas**
usted ve todas, descarga el PDF o el XML y, si una quedó con error (por ejemplo, faltaba el NIT de
la tienda), la reintenta después de corregir el dato.

> La certificación es simulada hasta contratar un certificador FEL: los documentos dicen "sin
> validez fiscal".

### Devoluciones

En un pedido **entregado**, **Registrar una devolución** sirve para indicar:

- Qué productos y cuántas unidades vuelven.
- Si cada uno se puede volver a vender. Lo dañado no regresa al inventario.
- Si se devuelve también el envío.

Al **aprobarla**:

- El inventario se actualiza.
- Se emite una **nota de crédito** por el monto devuelto, que el comprador recibe por correo.

Devuelva el dinero desde su banco o su pasarela y regístrelo con **Registrar reembolso**. Cancelar
un pedido ya facturado también emite su nota de crédito.

### Clientes

En **Clientes** ve a quienes le han comprado: cuántos pedidos pagaron, cuánto compraron y su último pedido, con búsqueda por nombre o correo. Desde el detalle llega a cada pedido. Los datos del comprador son suyos: el panel no los edita.

### Reseñas

Los compradores califican lo que recibieron. Usted **publica**, **rechaza** o **responde**, pero no
puede cambiar lo que escribió el comprador.

### Correos y canales

La tienda envía correos a sus compradores:

- Pedido recibido.
- Pedido en camino.
- Factura y nota de crédito.

A usted le llegan dos avisos: pedido nuevo y pago que llegó tarde. Las respuestas del comprador van
al correo de contacto de la tienda.

Además:

- **Catálogo para Google Merchant y otros canales**: `/tienda/<su-tienda>/feed.xml`.
- **WhatsApp**: si la tienda tiene teléfono, la ficha de producto ofrece "Preguntar por WhatsApp".

### Soporte, quejas y directorio

- **Soporte y quejas** (menú del panel): pida ayuda al equipo de la plataforma y responda aquí mismo.
  Las quejas y sugerencias que dejan sus compradores desde la vitrina («Quejas y sugerencias», al pie)
  también llegan aquí, y su respuesta la ve el comprador en su enlace. El empleado solo consulta.
- **Directorio**: en **Mi tienda** escriba de qué se trata su tienda y elija su rubro. Así aparece en
  `/tiendas`, el directorio público de la plataforma (solo tiendas publicadas y al día).
- **Avisos de la plataforma**: los comunicados de mantenimiento o novedades aparecen arriba del panel.
  Si su plan está por vencer, también lo verá ahí y le llegará un correo.

---

## 2. Para el comprador

1. Entre a la tienda, elija el producto (y su talla o color) y **agréguelo al carrito**. El carrito
   se guarda aunque cierre el navegador.
2. En **Finalizar compra**, elija una de dos entregas:
   - **Envío**: departamento, municipio y dirección. El costo se calcula al momento.
   - **Retiro en tienda**.
3. Datos de factura: NIT, CUI o **CF**. El sistema revisa el dígito verificador del NIT.
4. Elija cómo pagar:
   - **Tarjeta**: se abre la página de la pasarela. Sus datos de tarjeta nunca pasan por la tienda.
   - **Transferencia**: verá la cuenta de la tienda; luego suba la foto del comprobante en la página
     de su pedido.
   - **Contra entrega**: paga al recibir.
5. **Su cuenta (opcional).** En **Mi cuenta** (al pie de la tienda) puede registrarse con su correo o
   con **Continuar con Google** (si la plataforma lo tiene activado). Si ya compró antes, use el mismo
   correo: con Google entra de una vez; con contraseña le llegará un enlace para activar la cuenta.
   La cuenta es de esa tienda. Dentro de **Mi cuenta**:
   - **Mis pedidos**, con su seguimiento.
   - **Mis datos**: nombre, teléfono y NIT. El correo no se cambia.
   - **Direcciones**: hasta cinco, una principal, que se llena sola al comprar.
   - **Contraseña**: se cambia escribiendo la actual. Quien entra con Google y quiere una, la crea
     con «¿Olvidó su contraseña?».
   - **Avisos**: si quiere recibir recordatorios de la tienda.
6. **Su pedido.** El correo de confirmación trae un enlace personal a su pedido, donde verá:
   - El seguimiento.
   - La factura, para descargar.
   - Sus notas de crédito.
   - El formulario para calificar los productos cuando los reciba.

   No comparta ese enlace.

---

## 3. Para el administrador de la plataforma

- **Ingreso.** Entra en `/plataforma`, siempre con doble factor.
- **Equipo y roles** (Plataforma → Equipo, solo superadministrador): **Superadministrador** hace todo;
  **Soporte** atiende solicitudes y entra a tiendas como soporte; **Monitoreo** solo consulta. Se
  agregan con una contraseña temporal; cada uno activa su doble factor al entrar. Siempre debe
  quedar un superadministrador activo.
- **Tiendas**:
  - Crearlas e invitar al dueño.
  - Ver su estado.
  - **Suspender** o **reactivar**: suspendida, la vitrina se apaga y el panel queda en solo lectura.
  - Cambiar su **plan y suscripción**.
- **Soporte (impersonación).** Para ayudar a un comercio, **Entrar como soporte** abre su panel por
  30 minutos, con una barra visible y un motivo obligatorio. Todo lo que se hace queda registrado con
  su nombre. Durante el soporte no se pueden cambiar credenciales de pago.
- **Doble factor perdido.** Si el dueño perdió el teléfono, primero puede entrar con un código de
  recuperación. Si también los perdió, soporte verifica su identidad y usa **Reiniciar doble factor**
  en la ficha de la tienda, con el motivo.
- **Soporte y quejas.** Bandeja con las solicitudes de los comercios y las quejas de los compradores,
  de todas las tiendas: filtros, asignación, prioridad, estado, respuestas y notas internas (que solo
  ve el equipo).
- **Comunicados** (solo superadministrador): avisos que aparecen arriba del panel de todas las
  tiendas mientras están vigentes.
- **Planes y bitácora**:
  - Los planes se editan (precio, límites, comisión) y en cada uno se marca qué personalización de
    la vitrina incluye. La vitrina aplica solo lo que el plan incluye.
  - Las suscripciones avisan al dueño por correo 7 días y 1 día antes de vencer, al vencer y al
    suspenderse.
  - La **Bitácora** registra inicios de sesión, accesos denegados, cambios de estado, emisiones de
    documentos, cambios de credenciales y toda acción bajo impersonación.
