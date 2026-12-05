# Manual de usuario de Chapishopy

Chapishopy es una plataforma donde varios comercios de Guatemala tienen cada uno su tienda en
línea, con su catálogo, sus pedidos y sus facturas, separados de los demás.

Hay tres tipos de usuario, cada uno con su propia entrada:

| Quién | Dónde entra | Qué hace |
| --- | --- | --- |
| **Comercio** (dueño, administrador, empleado) | `/panel` | Administra su tienda |
| **Comprador** | `/tienda/<su-tienda>` | Mira sin cuenta; compra con su cuenta de esa tienda |
| **Administrador de la plataforma** | `/plataforma` | Administra los comercios |

El recorrido completo de cada rol, con los procesos automáticos y los estados, está en
`docs/flujo-de-la-aplicacion.md`.

---

## 1. Para el comercio

### Abrir la tienda

1. **Registro** en `/registro`: nombre de la tienda, la dirección pública (`/tienda/mi-comercio`),
   **qué vende** (el tipo de tienda) y los datos del dueño. La tienda nace en *borrador*, invisible al
   público.
2. **Doble factor.** Es obligatorio para el dueño. Escanee el código QR con Google Authenticator,
   Microsoft Authenticator o similar, y guarde los códigos de recuperación.
3. **Mi tienda.** Complete el NIT, el régimen fiscal (general o pequeño contribuyente), la dirección,
   el código de establecimiento de su RTU y su régimen de ISR. Sin NIT y dirección no se pueden
   emitir facturas. En **Su tienda en el mapa** toque el mapa donde está su negocio (o pulse **Usar mi
   ubicación** si está ahí): sus compradores lo verán en la página **Nuestras ubicaciones**, con «Cómo llegar».
   Más abajo, en **Sus tiendas físicas**, están sus otros locales (con **Editar**), el botón **Agregar
   otra tienda física** y el interruptor de la página **Nuestras ubicaciones** (**Ocultar la página** /
   **Mostrar la página**), por si vende solo en línea.
4. **Recorrido de inicio (obligatorio).** Mientras la tienda no abre, el inicio del panel lleva al
   recorrido (menú **Recorrido de inicio**): nueve pantallas con una tarea cada una, en este orden:
   bienvenida, su tienda (qué vende, teléfono, NIT, cómo factura y dónde está), categorías (con
   ideas según su tipo de tienda; la ✕ quita una elegida por error si todavía no tiene productos), productos (con foto, queda publicado), entregas (envío a todo el
   país con un costo o retiro en tienda), cobros (transferencia o contra entrega), su estilo
   (plantilla, colores y logo), su portada (un diseño listo con su título y su foto) y abrir la
   tienda. Cada pantalla tiene un solo botón para avanzar: **Guardar y seguir** en las que tienen
   formulario (si vuelve a una ya hecha, **Seguir sin cambios** pasa sin guardar) y **Siguiente** en
   categorías y productos, que se guardan uno por uno. Al guardar aparece el aviso **Se guardó**. Los
   pasos esenciales no se saltan; el estilo y la portada sí. Lo guardado queda guardado: puede salir y
   seguir donde se quedó, y todo se afina luego en las pantallas del panel, que tienen una ayuda
   «¿Qué hago aquí?».
   **El menú se desbloquea en orden.** Cada paso cumplido abre una parte del panel: con los datos
   de la tienda, **Categorías**; con la primera categoría, **Productos**, **Marcas** y **Datos de
   productos**; con el primer producto, **Envíos** y **Cobros**; con envíos y cobros, la vitrina
   (**Editor de la tienda** y **Páginas**), **Cupones** y **Usuarios**; y al abrir la
   tienda, **Pedidos**, **Facturas**, **Devoluciones**, **Clientes** y **Reseñas**. Lo bloqueado se
   ve con un candado y dice qué lo desbloquea. Una tienda que ya abrió no tiene candados.
5. **Ponga su tienda en marcha.** El inicio del panel muestra los pasos en orden, con su avance. Cada
   uno se habilita al terminar los anteriores: tipo de tienda, datos fiscales y de contacto,
   categorías, productos, envíos y cobros. Colores, logo y páginas son recomendados. Mientras la
   tienda se pone en marcha, el botón **Empezar** o **Continuar el recorrido** de arriba lo lleva al
   paso que sigue, que la lista marca con **Es el que sigue**; en cualquier otra pantalla el botón
   **← Volver a la lista** lo regresa aquí.
   **Enlace de su tienda.** Sale solo del nombre al registrarse (por ejemplo `/tienda/mi-tienda`; si
   ya existe, se le agrega un número). Con un plan de pago puede cambiarlo en **Mi tienda → Enlace de
   su tienda**; el enlace anterior deja de funcionar, así que avise a sus clientes.
6. **Abrir.** El botón **Abrir mi tienda al público** aparece cuando lo esencial está listo; si algo
   falta, el panel dice qué.

### Equipo

En **Usuarios**, el dueño invita a su equipo:

| Rol | Puede |
| --- | --- |
| Dueño | Todo, incluidos los datos de la tienda, la apariencia, los cobros y el equipo |
| Administrador | Catálogo, páginas, pedidos, devoluciones y reseñas |
| Empleado | Consultar, y despachar pedidos: marcarlos en preparación, en camino, listos para recoger, no entregados o entregados. No cancela, no marca pagado, no valida comprobantes y no cobra un pedido de contra entrega |

### Seguridad de su cuenta

En **Seguridad** (menú de su cuenta) cambia su contraseña, administra la verificación en dos pasos y
ve **dónde y cuándo entró**: navegador, IP y última actividad de cada inicio de sesión. Puede
**cerrar** una sesión que no reconozca o **cerrar todas las demás**; en ese dispositivo tendrán que
ingresar de nuevo. Cambiar la contraseña también cierra las demás.

En la computadora, el botón **Ocultar menú** deja más espacio a la pantalla; **Mostrar menú** lo
devuelve y la preferencia se recuerda.

### Catálogo

- **Categorías y subcategorías**, con imagen opcional: en «Comprar por categoría» de la portada, una
  categoría sin imagen muestra la foto de su primer producto, así que siempre se nota qué es. Cree primero las principales («Ropa») y dentro
  de cada una sus subcategorías con **+ Subcategoría** («Camisas»). En el producto elija la más
  específica. **Sin al menos una categoría no se pueden crear productos**: «Nuevo producto» lleva a
  crearla. En la computadora, el menú de la tienda despliega cada categoría con sus subcategorías y
  «Todo en …»; en el teléfono, la plantilla moderna las muestra en su menú y las otras dos llevan a la
  página de la categoría, que las lista.
- **Armerías.** Es un tipo de tienda propio: sugiere categorías (fundas, ópticas, limpieza, ropa
  táctica, protección) y pide calibre, compatibilidad y si el artículo requiere licencia de la
  DIGECAM. La plataforma no hace el trámite de la licencia: armas y municiones se marcan como
  **Solo vitrina** (ver abajo) y se venden en la tienda, con la licencia.
- **Solo vitrina.** Un producto marcado así (casilla en el producto) se muestra con su precio y
  «Dónde conseguirlo» (sus puntos de retiro en el mapa, llamar y WhatsApp), pero no tiene botón de
  compra, no entra al carrito y no dice cuántas hay: «Consulte existencias en la tienda». Sirve para
  armas, municiones o lo que solo vende en persona.
- **Categoría solo vitrina** (armas y municiones). En **Categorías → Editar**, la casilla **Solo vitrina**
  hace que todo lo de esa categoría y sus subcategorías se compre solo en la tienda: los productos que
  ya tiene, los nuevos y los que se muevan ahí, aunque se olvide marcar alguno. En esos productos la
  casilla aparece fija («Lo exige su categoría») y nadie puede comprarlos ni facturarlos en línea. La
  lista de categorías las muestra con un candado. Si la desmarca, cada producto sigue en vitrina hasta
  que usted lo cambie uno por uno.
- **Marcas** (opcional): créelas en **Marcas** y elíjalas en cada producto. En la vitrina cada marca
  tiene su página.
- El **enlace** de productos, categorías y páginas se crea solo con el nombre; solo se cambia en
  «Opciones avanzadas».
- **Datos de productos** (menú **Datos de productos**). Según el tipo de tienda, cada producto pide
  sus datos: un repuesto, la marca, el modelo y los años del vehículo; la ropa, el material, el
  género y el corte. Se llenan en el mismo formulario del producto y la vitrina los muestra en
  «Especificaciones». Se pueden quitar los que no use y volverlos obligatorios. Con un plan de pago
  se agregan datos propios (texto, número, lista de opciones o sí/no): Emprendedor hasta 10, Comercio
  sin límite. La talla y el color no van aquí: son opciones del producto, porque llevan existencias.
- **Productos.** Un producto sin opciones tiene un solo precio y stock. Con opciones (por ejemplo
  Talla y Color), **Crear variantes** crea todas las combinaciones; cada una tiene su precio, SKU y
  stock.
- **Costo de compra.** En la tabla de variantes de cada producto, la columna **Costo (Q)** es lo que
  a usted le costó cada unidad. Es opcional, solo lo ve su equipo (nunca el comprador) y sirve para
  la ganancia y el inventario a costo en **Estadísticas**. Al vender, el costo de ese día queda
  guardado en el pedido: si después lo cambia, las ventas anteriores no cambian.
- **Fotos.** JPG, PNG o WebP, de hasta 5 MB y hasta seis por envío. Antes de subir cada una se puede
  recortar, acercar, mover y girar; la forma que se propone es la que usa su vitrina. Se valida el
  contenido real del archivo. Si un envío pesa demasiado, el panel pide subirlas de una en una.
- **Publicar** o **Despublicar** controla si el producto aparece en la vitrina.
- **Límites del plan.** Su plan limita cuántos productos, variantes e imágenes puede tener. El panel
  avisa al llegar al límite.

### Vitrina

- **Editor de la tienda** (solo el dueño; menú **Vitrina → Editor de la tienda**). Todo lo que se ve
  de la tienda en un solo lugar, con la vista previa al lado y un solo botón **Guardar y aplicar
  cambios**. Arriba del panel izquierdo hay seis pestañas: **Secciones**, **Estilo**, **Logo**,
  **Menú**, **Pie y redes** y **Ficha**. Un punto naranja en una pestaña avisa que tiene cambios sin guardar.
  La pestaña **Secciones** arma la página de inicio, como un constructor de páginas:
  - **Agregar sección** abre la galería: portada con imagen, carrusel, productos (destacados, lo más
    nuevo, ofertas, de una categoría o elegidos uno por uno, en cuadrícula o deslizables), categorías,
    imagen con texto, texto destacado, íconos con texto, reseñas, preguntas frecuentes, galería,
    promoción con cuenta regresiva, cinta en movimiento, logos, llamado a WhatsApp y separador.
  - Las secciones se **arrastran** para ordenarlas (o con las flechas), se **ocultan** con el ojo, se
    **duplican** y se eliminan. Cada una tiene sus textos, imágenes, botones con su destino (todos los
    productos, ofertas, una categoría, una página, un producto, WhatsApp u otra dirección `https://`)
    y sus colores.
  - **Recortar la imagen**: al elegir la imagen de una sección se abre un recuadro para encuadrarla
    antes de subirla: forma (original, panorámica, ancha, horizontal, cuadrada o vertical),
    **Acercar**, arrastrar para moverla y **Girar**. **Recortar y subir** sube lo que queda dentro
    del marco; **Usar sin recortar** la sube como viene. La portada y el carrusel empiezan en
    «Ancha». Un PNG o WebP con fondo transparente lo conserva.
  - La **vista previa** de la derecha es la vitrina real con el borrador, en computadora o teléfono.
    Un clic en una sección de la vista previa abre sus ajustes.
  - La **portada** tiene cuatro alturas (baja, mediana, alta o pantalla completa) y nace mediana,
    y seis estilos: imagen de fondo, dividida, texto en tarjeta, degradado de sus colores,
    enmarcada y revista. Muestra el logo de la tienda en grande (se puede quitar).
  - Cada sección con colores tiene además **Textura del fondo** (degradado, resplandor, puntos o
    rayas) y **Borde de abajo** (onda, curva, diagonal o recuadro redondeado).
  - Secciones para dar confianza: **Cifras destacadas** («+1,000 clientes»), **Pasos** (cómo
    comprar) y **Banda de llamada a la acción** con uno o dos botones.
    En **Productos**, el **tamaño de las tarjetas** va de muy pequeñas (6 por fila) a muy grandes
    (2 por fila) y también se nota en el teléfono.
  - **Diseños listos** (Impacto, Catálogo, Artesanal) reemplazan el borrador con un clic. Las
    páginas secundarias tienen los suyos: Sobre nosotros, Cómo comprar, Promoción y Contacto.
  - **Deshacer** (Ctrl+Z), **Rehacer** (Ctrl+Y) y **Guardar y aplicar cambios** (Ctrl+S) valen para
    las seis pestañas: se puede deshacer un color, un enlace del menú o una sección. Nada cambia
    para los compradores hasta guardar y aplicar; si un dato no es válido (por ejemplo una red social
    sin `https://`), el editor abre la pestaña, marca el campo y no guarda nada.
  - **Planes**: el plan Gratis incluye las secciones básicas y muestra hasta seis. Emprendedor y
    Comercio tienen todas y sin límite. Lo que el plan no incluye se guarda, pero no se muestra.
- **Las demás pestañas del editor** valen para todas las páginas de la tienda. Las direcciones de
  antes, **Apariencia** y **Menú de la tienda**, llevan a su pestaña.
  - **Estilo**: plantilla (clásica, moderna o minimalista), colores (hay ocho paletas listas que se
    leen bien todo el día), tipografía (ocho; las adicionales según el plan: elegante, amable, ligera,
    clásica, fuerte y geométrica), **títulos e íconos** (títulos de sección oscuros o del color de la
    tienda; íconos finos, normales o gruesos; fondo de los íconos de «Ventajas»: suave, círculo, de su
    color o sin fondo), esquinas, color de fondo y cómo se ven los productos (forma
    de las fotos, tres o cuatro por fila y si se ve la descripción corta). En **Botones y tarjetas**:
    botones rellenos, solo con contorno, en forma de píldora o en mayúsculas; tarjetas de producto
    con borde, con sombra o sin marco; y el color de la etiqueta de oferta (secundario, principal,
    rojo u oscuro).
  - **Logo**: el logo, su tamaño y su presentación, el **encabezado** y el **anuncio**, una franja de
    una línea arriba de todo para promociones u horarios: hasta tres mensajes, que se turnan cada cinco
    segundos (se detienen bajo el puntero), con la franja del color principal, secundario, oscura o
    clara. El encabezado puede ser claro con buscador,
    de su color o con el logo al centro, con cualquier plantilla; se elige si se queda arriba al
    bajar por la página y si el nombre de la tienda acompaña al logo (en computadora). **Sobre la
    portada del inicio**: «Transparente» pone el encabezado sobre la foto de la portada, con letras
    blancas, y le devuelve su color al bajar. Solo aplica si la página de inicio empieza con una
    portada con imagen de fondo o en tarjeta, de borde a borde; si no, el encabezado se ve normal.
  - **Menú**: ver más abajo, «Menú de la tienda».
  - **Pie y redes**: color del pie, «Tienda creada con Chapishopy», enlaces a Facebook, Instagram,
    TikTok y YouTube, el botón flotante de WhatsApp (necesita un teléfono de Guatemala en **Mi
    tienda**), el botón flotante **«Síganos»** (abajo a la izquierda; al tocarlo muestra sus redes, así
    que aparece solo si registró alguna) y la página «Nuestras ubicaciones».
  - **Ficha**: cómo se ve la página de cada producto. Hasta **tres garantías** propias bajo el botón
    de compra, cada una con su ícono y un texto corto (sin ninguna, salen las de siempre); mostrar la
    descripción, las especificaciones, los detalles y los envíos **en pestañas** en vez de uno debajo de otro; un
    texto de **Envíos y devoluciones** que sale en todos los productos; y mostrar u ocultar los
    **productos relacionados**, con el título que usted quiera. La vista previa del editor es la
    portada: para ver la ficha, guarde y abra un producto de su tienda.
  - **Página «Nuestras ubicaciones»** (se muestra u oculta en **Mi tienda → Sus tiendas físicas**, y
    también con la casilla de **Pie y redes**; visible de entrada): un mapa con la ubicación de
    **Mi tienda** y todas sus **tiendas físicas** (se agregan en **Mi tienda** o en **Envíos**; cada
    una con su punto en el mapa, que se marca tocando el mapa o con «Usar mi ubicación»), su horario,
    «Cómo llegar» y si se puede recoger ahí. El enlace «Ubicaciones» sale al final del menú de arriba
    y en el checkout al elegir recoger. Quien vende solo en línea la desmarca.
  - **Ajustar el logo** (pestaña **Logo**): al elegir el archivo (JPG, PNG o WebP) se abre una
    ventana para dejarlo listo. **Quitar márgenes** recorta el espacio vacío o blanco de alrededor; la
    barra **Acercar** (o la rueda del mouse, o pellizcar en el teléfono) lo agranda; se mueve
    arrastrándolo o con las flechas; **Girar** lo voltea de a cuarto de vuelta y **Centrar** vuelve al
    principio. Los cuadritos grises son fondo transparente: ahí se verá el color de la tienda. Al
    pulsar **Usar este logo** se sube y se ve cómo queda sobre fondo claro y oscuro y en la vista
    previa; **Ajustar el logo** vuelve a abrir el que está puesto y **Quitar el logo** lo quita.
    **Tamaño en el encabezado**: chico, mediano (el de siempre) o grande. **Quitar el fondo** vuelve
    transparente el fondo de un solo color de un logo (por ejemplo, un cuadro oscuro alrededor del
    dibujo) y recorta el margen sobrante; si el fondo es una foto o un degradado, avisa y no lo toca.
    **Forma** (tal como es, redondeada o círculo), **Placa detrás del logo** (blanca, de su color u
    oscura), **Contorno** (fino o grueso) y su **color** dan al logo un acabado de sello; se ven en
    las muestras con los colores de la tienda y se aplican también al logo grande de la portada.
    Deshacer vuelve atrás cualquiera de estos cambios. Nada cambia en la vitrina
    hasta pulsar **Guardar y aplicar cambios**. El mismo editor de logo aparece en el paso «Su estilo»
    del recorrido de inicio.
  - Ningún texto admite HTML: se muestra tal cual.
- **Todos los productos**: la vitrina tiene la página `/productos`, con orden por novedad, precio o
  nombre y un filtro de ofertas. Las tarjetas muestran el porcentaje de descuento, «Nuevo» en los
  productos de las últimas tres semanas y la segunda foto al pasar el puntero.
- **Filtros en las categorías**: cuando los productos de una categoría tienen **datos de productos**
  llenos (por ejemplo marca y año de vehículo en un repuesto), la página de la categoría ofrece
  filtrar por ellos. Salen solos de lo que usted llenó en los productos publicados: las listas y los
  sí/no siempre; los de texto o número solo si se repiten entre productos (un número de parte que
  distingue a cada uno no aparece).
- **Menú de la tienda** (pestaña **Menú** del editor de la tienda). El menú de arriba muestra
  sus categorías, o los enlaces que usted elija (hasta 8: inicio, todos los productos, ofertas,
  WhatsApp, una categoría, una página u otro sitio `https://`), en el orden que quiera. Puede poner
  un **botón destacado** junto al carrito y elegir el **estilo**: el de su plantilla, botones
  redondeados, subrayado o mayúsculas. Los cambios se ven en la vista previa antes de guardar.
- **Páginas.** La **principal** es la de inicio (se arma en el editor de la tienda). Las
  **secundarias** («Quiénes somos», «Galería», «Envíos», «Devoluciones»…) se crean en **Páginas**:
  - **Con secciones** (recomendado): se arman en el mismo editor visual que la de inicio, con
    galerías, imagen con texto, preguntas, reseñas y demás, sin escribir código.
  - **Texto simple**: se escribe como en un procesador de texto: seleccione y pulse Título,
    Negrita, Lista, Enlace… La vista previa de la derecha se actualiza sola.
  - Aparecen al pie y se pueden agregar al menú.

### Envíos y cupones

- **Envíos**:
  - Tarifas por departamento o por municipio, con días estimados y monto para envío gratis.
  - Puntos de retiro en tienda (sus sucursales), cada uno con su punto en el mapa: los compradores
    los ven en «Dónde conseguirlo» de lo que solo está en vitrina.
- **Cupones**: porcentaje, monto fijo o envío gratis, con vigencia, monto mínimo y límite de usos.

### Cobros

En **Cobros** el dueño elige qué métodos ofrece:

- **Tarjeta.** Requiere las credenciales de su cuenta de pasarela. Se guardan cifradas y nunca se
  vuelven a mostrar, solo sus últimos cuatro caracteres. No se pueden cambiar durante una sesión de
  soporte.
- **Transferencia.** Usted escribe el banco y la cuenta. El comprador sube la foto del comprobante y
  usted lo valida o lo rechaza con un motivo desde el pedido (el comprador recibe el motivo por correo y puede subir otro).
- **Contra entrega.** Se cobra al entregar. Marque el pedido como **Pagado** cuando reciba el dinero.

### Pedidos

Si el comprador marcó en el mapa dónde le entregan, el pedido lo muestra con **Abrir en el mapa**, y la
hoja impresa trae el punto en números (latitud, longitud) para escribirlo en cualquier aplicación de
mapas.

Cada pedido pasa por estos estados, y el panel solo ofrece los que corresponden a ese pedido:

| Cómo se paga y se entrega | Camino |
| --- | --- |
| Tarjeta o transferencia, con envío | Pendiente → Pagado → En preparación → En camino → Entregado |
| Tarjeta o transferencia, retiro en tienda | Pendiente → Pagado → En preparación → Listo para recoger → Entregado |
| Contra entrega, con envío | Pendiente → En preparación → En camino → **Entregado y cobrado** |
| Contra entrega, retiro en tienda | Pendiente → En preparación → Listo para recoger → **Entregado y cobrado** |

Cancelar un pedido devuelve su stock y anula su factura, y el comprador recibe un correo con el
motivo que usted escriba (si ya había pagado, el correo le dice que usted le devolverá el dinero). Un
pedido en camino no se cancela: el paquete está fuera.

- **Contra entrega.** Se prepara y se despacha sin cobrar. Al marcarlo **Entregado y cobrado** el pago
  queda registrado y se emite la factura. Hasta entonces no cuenta como venta en el tablero.
- **Despacho.** Al pasar un envío a **En camino** elija la empresa de paquetería (Cargo Expreso,
  Guatex, Forza, Correos, mensajería propia u «Otra») y escriba el número de guía: son obligatorios.
  El comprador recibe un correo y ve las etapas y la guía en su pedido y en «Mi cuenta».
- **No se pudo entregar.** Si el comprador no estaba, rechazó el paquete o la empresa lo devolvió,
  márquelo así desde **En camino**: el comprador recibe un aviso. Después elija **Volver a enviar**
  (con la guía nueva) o **Cancelar** (el stock vuelve al inventario). Si ya estaba pagado, devuelva el
  dinero al comprador.
- **Retiro en tienda.** Al marcarlo **Listo para recoger**, el comprador recibe un correo con la
  dirección, el horario y un **código de retiro** de seis cifras. Entregue el pedido solo a quien
  muestre ese código: lo ve en el pedido del panel. Si nadie lo recoge, cancélelo.
- **Entregado.** El comprador recibe un correo de agradecimiento, con el enlace para opinar o pedir
  una devolución. En su pedido aparece el botón **Pedir una devolución**, que le abre el formulario de
  quejas con el pedido ya puesto; usted lo ve en **Soporte y quejas** y en la campanita.
- **Hoja de pedido.** **Imprimir hoja** en cada pedido, o **Imprimir hojas por despachar** en la lista,
  saca una hoja por pedido con los productos para marcar al empacar, la dirección, el teléfono, el
  código de retiro, la guía, el monto a cobrar si es contra entrega y las firmas de quien empacó y de
  quien recibió.

- **Pedidos sin pagar.** Los de tarjeta se cancelan solos a los 60 minutos y los de transferencia a
  las 48 horas, y al comprador le llega el correo de pedido cancelado. Los de contra entrega no
  vencen.
- **En revisión.** Si un pago llega después de que el pedido se canceló, el pedido queda **En
  revisión** y usted recibe un correo. Márquelo pagado para volver a apartar el stock y despacharlo,
  o cancélelo y reembolse al comprador.

### Estadísticas

En el menú lateral, debajo de **Inicio**. La ven el dueño y los administradores; los empleados no.

- **Periodo**: últimos 7 o 30 días, este mes, el mes anterior o este año, en hora de Guatemala.
- **Ventas cobradas**: el total de los pedidos ya cobrados, con envío. Un contra entrega que va en
  camino todavía no cuenta. También el número de pedidos, las unidades, el **ticket promedio** (lo que
  deja cada pedido), los descuentos dados y los envíos cobrados.
- **Gráfica** de ventas por día (por mes si elige el año): pase el puntero por una barra para ver el
  monto, o abra **Ver como tabla**.
- **Ganancia**: de lo vendido que tenía costo registrado, lo que pagaron, lo que le costó, la
  ganancia y el margen. No descuenta cupones ni devoluciones; los productos vendidos sin costo se
  cuentan aparte.
- **Lo más vendido**: los cinco productos con más unidades, con lo que vendieron.
- **Resumen contable**: ventas, devoluciones y ventas netas; lo facturado ante la SAT, el IVA de las
  facturas, el de las notas de crédito y el IVA del periodo (la resta). Es una guía para su contador,
  no una declaración. Si es pequeño contribuyente, sus facturas no desglosan IVA.
- **Inventario de hoy**: las unidades que tiene en bodega (de todos sus productos, publicados o no),
  lo que valen a su **precio de venta** y **a costo** (de lo que tiene costo registrado), y cuántas
  variantes están agotadas o por agotarse.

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

En **Clientes** ve a quienes tienen cuenta en su tienda: cuántos pedidos pagaron, cuánto compraron y su último pedido, con búsqueda por nombre o correo. Desde el detalle llega a cada pedido. Los datos del comprador son suyos: el panel no los edita. Si un comprador cierra su cuenta, deja de aparecer aquí y sus pedidos quedan a nombre de «Cuenta cerrada».

La columna **Promociones** y la casilla **Solo quienes aceptan promociones** muestran a quién puede escribirle con ofertas: solo cuentan quienes las aceptaron **y** confirmaron su correo. Arriba de la lista está cuántos son.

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

### Campañas por correo

En los planes de pago, el dueño y el administrador escriben correos de promoción en **Campañas**
(menú del panel):

1. **Nueva campaña**: asunto, título, mensaje (texto simple) y, si quiere, un botón que lleva a la
   portada, a los productos o a una categoría.
2. **Mandarme una prueba** para ver cómo llega.
3. **Enviar**. Una campaña se envía una sola vez y después ya no se edita.

Solo la reciben los compradores que **aceptaron promociones y confirmaron su correo**. Cada correo
lleva un enlace para darse de baja. Sale de a poco por la cola: hay un tope de campañas al mes por
tienda y otro diario para toda la plataforma, porque todas comparten la misma cuenta de correo.

### Avisos (la campanita)

La campana del menú (en el teléfono, arriba a la derecha) muestra cuántos avisos tiene sin leer:

- Pedido nuevo y comprobante de transferencia por validar (a todo el equipo).
- Pedido de contra entrega que lleva tres días pendiente, sin atender (a todo el equipo, una vez por
  pedido, cada mañana a las 8:00).
- Stock bajo de un producto y factura rechazada por el certificador (a quien maneja el catálogo).
- Respuesta de la plataforma a su solicitud de soporte.
- Queja, sugerencia o pedido de devolución de un comprador, y cada respuesta suya (al dueño y a los
  administradores).

Al tocar la campana se despliegan los últimos avisos sin salir de la pantalla. Cuando llega uno nuevo,
aparece un aviso emergente y la campana se sacude; el número se actualiza solo mientras la pestaña
está abierta. Al abrir un aviso, lo lleva a la pantalla que corresponde y queda leído. **Marcar
todas como leídas** limpia la lista.

### Soporte, quejas y directorio

- **Soporte y quejas** (menú del panel): pida ayuda al equipo de la plataforma y responda aquí mismo.
  Las quejas y sugerencias que dejan sus compradores desde la vitrina («Quejas y sugerencias», al pie)
  también llegan aquí, con aviso en la campanita. Su respuesta le llega al comprador por correo y la
  ve en su enlace; la queja queda «esperando respuesta» hasta que él conteste. El empleado solo
  consulta.
- **Renovar o cambiar el plan**: el aviso de vencimiento trae **Renovar mi plan**, que abre una
  solicitud a la plataforma con el tema ya puesto; en **Datos de productos**, **Pedir un cambio de
  plan** hace lo mismo. Funciona aunque la tienda esté en solo lectura. El cobro lo registra la
  plataforma.
- **Directorio**: en **Mi tienda** escriba de qué se trata su tienda y elija su rubro. Así aparece en
  `/tiendas`, el directorio público de la plataforma (solo tiendas publicadas y al día).
- **Avisos de la plataforma**: los comunicados de mantenimiento o novedades aparecen arriba del panel.
  Si su plan está por vencer, también lo verá ahí y le llegará un correo.

---

## 2. Para el comprador

1. Entre a la tienda, elija el producto (y su talla o color) y **agréguelo al carrito**. La ficha
   dice cuántas unidades hay (hasta 99) y la cantidad no pasa de eso. El carrito se guarda aunque
   cierre el navegador. Para mirar y llenar el carrito no hace falta cuenta.
2. **Para terminar la compra necesita su cuenta en esa tienda.** Al pulsar **Finalizar compra** sin
   haber entrado, la tienda le pide **ingresar** o **crear su cuenta** (nombre, correo y contraseña),
   y lo devuelve a la compra con el carrito como lo dejó. La cuenta nueva entra de una vez; le llega
   un correo para confirmar su dirección, y sin confirmarla no podrá volver a entrar otro día ni
   recibirá ofertas. Si su correo ya tenía compras en la tienda, le llega un enlace para activar la
   cuenta. También puede entrar antes, con el ícono de la persona arriba, junto al carrito.
3. En **Finalizar compra**, su correo es el de la cuenta; el nombre, el teléfono y el NIT que escriba
   quedan en su perfil para la próxima vez. Elija una de dos entregas:
   - **Envío**: departamento, municipio y dirección. El costo se calcula al momento. Puede marcar en
     el mapa dónde le entregan (o pulsar **Usar mi ubicación**), para que el repartidor llegue mejor.
   - **Retiro en tienda**.
4. Datos de factura: NIT, CUI o **CF**. El sistema revisa el dígito verificador del NIT y, si
   conoce ese NIT, llena solo el **nombre en la factura** (no cambia uno que usted ya escribió).
5. Elija cómo pagar:
   - **Tarjeta**: se abre la página de la pasarela. Sus datos de tarjeta nunca pasan por la tienda.
   - **Transferencia**: verá la cuenta de la tienda; luego suba la foto del comprobante en la página
     de su pedido.
   - **Contra entrega**: paga al recibir.
6. **Su cuenta.** En **Mi cuenta** (el ícono de la persona arriba, o al pie de la tienda) también
   puede registrarse con **Continuar con Google** (si la plataforma lo tiene activado). La cuenta es
   de esa tienda. Dentro de **Mi cuenta**:
   - **Mis pedidos**: todos sus pedidos en la tienda, con su seguimiento.
   - **Ofertas para usted**: lo que la tienda tiene rebajado ahora.
   - **Mis datos**: nombre, teléfono y NIT. El correo no se cambia.
   - **Direcciones**: hasta cinco, una principal, que se llena sola al comprar, cada una con su punto
     en el mapa si quiere.
   - **Contraseña**: se cambia escribiendo la actual. Quien entra con Google y quiere una, la crea
     con «¿Olvidó su contraseña?».
   - **Promociones por correo**: si quiere recibir las ofertas, descuentos y novedades de la tienda
     (lo elige al crear la cuenta y lo cambia aquí cuando quiera).
   - **Cerrar mi cuenta**: escribe su correo para confirmar y se borran su nombre, correo,
     teléfono, NIT y direcciones. Sus pedidos y facturas se quedan en la tienda. No se puede
     deshacer, pero puede crear una cuenta nueva con el mismo correo.
7. **Lo que solo está en vitrina** (por ejemplo armas y municiones en una armería) no se compra en
   línea: la ficha muestra el precio y, en «Dónde conseguirlo», las sucursales en el mapa, con botones
   para llamar o escribir por WhatsApp. Las existencias se consultan en la tienda, y se compra allá
   (con su DPI y su licencia de la DIGECAM si es un arma o munición).
8. **Su pedido.** El correo de confirmación trae un enlace personal a su pedido, donde verá:
   - El seguimiento.
   - La factura, para descargar.
   - Sus notas de crédito.
   - El formulario para calificar los productos cuando los reciba.
   - **Pedir una devolución**, cuando ya lo recibió.

   No comparta ese enlace. Si el pedido se cancela o la tienda rechaza su comprobante de
   transferencia, le llega un correo con el motivo.
9. **Quejas y sugerencias** (al pie de la tienda): escriba su queja, sugerencia o pedido de
   devolución o cambio. Cada respuesta de la tienda le llega por correo con el enlace para seguir la
   conversación.

---

## 3. Para el administrador de la plataforma

- **Ingreso.** Entra en `/plataforma`, siempre con doble factor. Si olvidó la contraseña,
  **¿Olvidó su contraseña?** le manda un enlace a su correo (vale 60 minutos); después de elegir la
  nueva, entra con el doble factor de siempre. En **Seguridad** ve y cierra sus sesiones abiertas.
- **Equipo y roles** (Plataforma → Equipo, solo superadministrador): **Superadministrador** hace todo;
  **Soporte** atiende solicitudes y entra a tiendas como soporte; **Monitoreo** solo consulta. Se
  agregan con una contraseña temporal; cada uno activa su doble factor al entrar. Siempre debe
  quedar un superadministrador activo. Nadie cambia su propio rol: solo otro superadministrador.
- **Avisos.** La campanita avisa de tiendas nuevas y de solicitudes de soporte (al asignado, o a todo
  el equipo de soporte si no hay).
- **Tiendas**:
  - Crearlas e invitar al dueño.
  - Ver su estado.
  - **Suspender** o **reactivar**: suspendida, la vitrina se apaga y el panel queda en solo lectura.
  - Cambiar su **plan y suscripción**.
- **Estadísticas** (solo superadministrador): las mismas cifras de las tiendas, **sumadas**: ventas,
  pedidos, ticket promedio, cuántas tiendas vendieron, la gráfica, ganancia, resumen contable e
  inventario. Nunca muestra datos de una tienda por separado; para eso se entra como soporte. Las
  tiendas de ejemplo se suman solo con **Sumar las tiendas de ejemplo**. Se actualiza cada diez
  minutos.
- **Soporte (impersonación).** Para ayudar a un comercio, **Entrar como soporte** abre su panel por
  30 minutos, con una barra visible y un motivo obligatorio. Todo lo que se hace queda registrado con
  su nombre. Durante el soporte no se pueden cambiar credenciales de pago.
- **Doble factor perdido.** Si el dueño perdió el teléfono, primero puede entrar con un código de
  recuperación. Si también los perdió, soporte verifica su identidad y usa **Reiniciar doble factor**
  en la ficha de la tienda, con el motivo.
- **Rescatar una cuenta** (solo superadministrador). Si un dueño o empleado olvidó la contraseña y no
  le llega el correo de recuperación, en la ficha de la tienda, sección **Rescatar una cuenta**, se le
  pone una **contraseña temporal** (con un motivo de al menos 20 caracteres). Eso también reinicia su
  doble factor. Al entrar, la persona debe cambiarla antes de usar el panel. Se le avisa por correo,
  pero el correo **nunca** lleva la contraseña: se le comunica por otro medio.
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
- **Tiendas de demostración** (solo superadministrador). El botón flotante **Demostración**, abajo a la
  derecha, carga una vez tres tiendas de ejemplo (armería, ropa y tecnología) con catálogo, clientes,
  pedidos de varias semanas y reseñas. Quedan **ocultas**: el botón las muestra en el directorio o las
  vuelve a ocultar, y **Entrar como dueño** abre su panel como soporte. No tocan ninguna tienda real ni
  cuentan en las finanzas.
- **Finanzas** (solo superadministrador, incluso para ver):
  - **Balance**: lo cobrado en el mes contra los gastos, en quetzales, con la gráfica de los últimos
    seis meses (pase el cursor sobre un mes para el detalle, o abra «Ver los datos en tabla»).
    Muestra también el **ingreso proyectado**: lo que debería entrar cada mes con las suscripciones de
    pago activas, cuántas tiendas están en prueba y, si se pierde, cuántas tiendas más hacen falta.
    La comisión por ventas aparece como dato aparte: hoy no se cobra.
  - **Cobros**: registre cada pago de suscripción cuando entra a la cuenta (tienda, monto, fecha,
    método, referencia). El plan se toma de la suscripción de la tienda. Un cobro equivocado no se
    borra: se **anula** con su motivo.
  - **Gastos**: lo que paga la plataforma (servidor, dominio, correo, certificador FEL…), en
    quetzales o en dólares. En dólares se pide el **tipo de cambio** con que se pagó y queda fijo, para
    que los meses pasados no cambien. Mensual cuenta completo cada mes; anual, la doceava parte; «una
    sola vez», solo en su mes. Si un precio cambia, ponga fecha de fin al gasto y registre uno nuevo.
  - **Diagnóstico de ofertas**: antes de bajar el precio de un plan o lanzar una promoción, escriba
    el descuento (o el precio nuevo), los meses y si aplica solo a tiendas nuevas o también a las que
    ya pagan. Responde **Conviene**, **Conviene solo si llegan N tiendas nuevas** o **No conviene**,
    con las cuentas: cuánto se deja de cobrar, el margen con la oferta y cuántas tiendas harían falta.
    No guarda nada ni cambia ningún precio.
  - **Reporte en PDF** del mes elegido, para la dirección.
  - Todo cobro, anulación y gasto queda en la bitácora.
