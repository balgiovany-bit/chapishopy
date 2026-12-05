# Flujo completo de Chapishopy

Lo que **ve y hace cada persona** en la aplicación, pantalla por pantalla, con los nombres exactos
de menús, botones y mensajes tal como aparecen. Se armó leyendo las vistas, las rutas y los
servicios del código (`main`, 04/12/2026), no el manual.

- Los textos entre comillas latinas («Nueva tienda») son literales de la pantalla.
- El código entre corchetes (**[C9]**) remite al anexo A, donde está cada ruta de ese paso.
- Al final, el anexo B lista los lugares donde a alguien le faltaba un aviso o un camino, y cuáles ya
  se corrigieron.

## Índice

1. [Las cuatro puertas](#1-las-cuatro-puertas)
2. [Dueño de la plataforma y su equipo](#2-dueño-de-la-plataforma-y-su-equipo)
3. [Comercio: dueño, administrador y empleado](#3-comercio-dueño-administrador-y-empleado)
4. [Visitante](#4-visitante)
5. [Comprador](#5-comprador)
6. [Lo que pasa sin que nadie toque nada](#6-lo-que-pasa-sin-que-nadie-toque-nada)
7. [Estados de cada cosa](#7-estados-de-cada-cosa)
8. [Un pedido de punta a punta, visto por los cuatro](#8-un-pedido-de-punta-a-punta-visto-por-los-cuatro)
- [Anexo A. Las 274 rutas, cada una en su paso](#anexo-a-las-274-rutas-cada-una-en-su-paso)
- [Anexo B. Huecos encontrados](#anexo-b-huecos-encontrados)

---

## 1. Las cuatro puertas

```mermaid
flowchart LR
    I["/ Portal «Venda en línea…»"] -->|«Crear mi tienda»| R["/registro «Cree su tienda»"]
    I -->|«Ver cómo funciona» / tiendas| D["/tiendas «Tiendas en Chapishopy»"]
    D --> V["/tienda/{tienda} Vitrina"]
    R --> PA["/panel Panel del comercio"]
    V -->|ícono de persona| CU["/tienda/{tienda}/cuenta «Mi cuenta»"]
    V -->|«Finalizar compra»| CO["checkout «Finalizar compra»"]
    CO --> PE["«Pedido #N» (enlace firmado)"]
    PL["/plataforma Panel de la plataforma"] -->|«Iniciar sesión de soporte»| PA
```

| Quién | Entra por | Pantalla de entrada | Cómo se identifica |
| --- | --- | --- | --- |
| Equipo de la plataforma | `/plataforma` | «Ingreso de administradores — Solo para el equipo de la plataforma.» | Correo, contraseña y «Verificación en dos pasos» (siempre) |
| Comercio | `/panel` | «Ingrese a su panel — Administre su catálogo, pedidos y clientes.» | Correo, contraseña; dos pasos obligatorio para el dueño |
| Visitante | `/`, `/tiendas` o el enlace de una tienda | Portal, directorio o la portada de la tienda | Nada |
| Comprador | `/tienda/{tienda}/cuenta/ingresar` | «Ingresar a su cuenta» (o «Ingrese para terminar su compra») | Correo y contraseña, o Google. **La cuenta es de esa tienda** |

Una cuenta de una puerta no abre otra. El equipo de la plataforma no ve los datos de una tienda
salvo entrando como soporte, y eso queda registrado.

---

## 2. Dueño de la plataforma y su equipo

### 2.1 Entrar [P1]

1. «Ingreso de administradores»: **Correo electrónico**, **Contraseña**, «Ingresar».
2. «Verificación en dos pasos»: «Abra su aplicación autenticadora y escriba el código de 6 dígitos.»
   → «Verificar». Sirve también un código de recuperación.
3. La primera vez (o tras una contraseña temporal), en **Seguridad → Verificación en dos pasos**:
   escanea el QR, escribe el «Código de 6 dígitos», «Activar», y aparece «Guarde sus códigos de
   recuperación» con «Copiar los códigos».
4. ¿Olvidó la contraseña? «Restablecer contraseña» → «Enviar enlace» → del correo, «Elija su
   contraseña» → «Guardar contraseña».

### 2.2 Lo que ve según su rol

Menú lateral (oscuro):

| Menú | Superadministrador | Soporte | Monitoreo |
| --- | :-: | :-: | :-: |
| **Resumen** | ✔ | ✔ | ✔ |
| **Tiendas** | ✔ todo | ✔ ver, entrar como soporte, reiniciar dos pasos | ✔ ver |
| **Planes** | ✔ crear y editar | ✔ ver | ✔ ver |
| **Soporte y quejas** | ✔ responder | ✔ responder | ✔ ver |
| **Estadísticas** | ✔ | | |
| **Finanzas** | ✔ | | |
| Control → **Impersonaciones** | ✔ | ✔ | ✔ |
| Control → **Auditoría** | ✔ | ✔ | ✔ |
| Control → **Comunicados** | ✔ | | |
| Control → **Equipo** | ✔ | | |
| Control → **Seguridad** | ✔ | ✔ | ✔ |

Abajo: su nombre, la **campanita** y salir. El superadministrador ve además el botón flotante
**Demostración** (2.10).

### 2.3 Resumen [P9]

«Estado general de las tiendas y la actividad reciente.» Cifras: **Tiendas activas**,
**Suspendidas**, **Nuevas en 30 días**, **Sesiones de soporte abiertas** («Caducan a los 30
minutos»), **Pedidos pagados en 30 días**, **Vendido en 30 días** («Suma de todas las tiendas»),
**Facturas emitidas**. Debajo, **Tiendas recientes** y **Actividad reciente**, y el botón «Nueva
tienda».

### 2.4 Tiendas [P4]

**Lista** («Todos los comercios registrados.»): buscar «por nombre o dirección», filtrar por
**Estado**. Columnas: Tienda, Dueño, Plan, Usuarios, Estado, Alta.

**«Nueva tienda»** (superadministrador): «Se crean la tienda, su dueño y su suscripción en un solo
paso. El dueño recibe un correo para definir su contraseña.»

- Comercio: Nombre de la tienda, Enlace de la tienda («No se puede cambiar desde el panel»),
  Teléfono, Plan.
- Dueño: Nombre completo, Correo electrónico.
- «Crear tienda» → la tienda nace en **borrador**; si el plan es de pago, en **prueba de 14 días**.

**Ficha de una tienda** (lo que ve cada rol depende de sus permisos):

| Bloque | Qué muestra o hace |
| --- | --- |
| **Cuenta del comercio** | Dueño, Acceso del dueño, Correo de contacto, Teléfono, NIT y régimen, Ubicación, Empleados activos, Alta |
| **Suscripción** | Plan, estado y fechas, con su historial |
| **Sesiones de soporte recientes** | Quién entró, cuándo y por qué |
| **Entrar como soporte** | **Motivo** → «Iniciar sesión de soporte» (2.5) |
| **Doble factor del dueño** | «Cómo verificó su identidad» → «Reiniciar doble factor» (soporte o superadministrador) |
| **Rescatar una cuenta** (superadministrador) | Elegir a la persona (dueño o empleado), «Cómo verificó su identidad», «Contraseña temporal», «Confírmela» → «Poner contraseña temporal». Le reinicia también los dos pasos; al entrar, solo podrá cambiarla. Le llega un correo de aviso **sin** la contraseña |
| **Cambiar suscripción** | Plan, Estado, Motivo → «Aplicar» |
| **Suspender tienda / Reactivar tienda / Publicar o suspender** | Elegir el estado (activa o suspendida), **Motivo** → «Cambiar estado». Desde aquí la plataforma también puede **publicar** una tienda en borrador |

### 2.5 Entrar como soporte [P5]

```mermaid
sequenceDiagram
    actor S as Soporte
    participant F as Ficha de la tienda
    participant P as Panel del comercio
    S->>F: Motivo + «Iniciar sesión de soporte»
    F->>P: abre el panel como el dueño
    Note over P: Barra visible arriba con «Finalizar soporte»
    Note over P: Sin «Seguridad» en el menú: no puede tocar<br/>contraseña, dos pasos ni llaves de la pasarela
    S->>P: trabaja (cada cambio queda en la auditoría con su nombre)
    S->>P: «Finalizar soporte» (o caduca a los 30 min)
    P-->>S: vuelve a la plataforma
```

Soporte puede escribir aunque la tienda esté suspendida, para ayudar a resolverlo.
**Impersonaciones**: «Cada vez que alguien de la plataforma operó una tienda: quién, cuándo, por qué
y cómo terminó.» Columnas: Inicio, Administrador, Tienda, Motivo, Resultado.

### 2.6 Soporte y quejas [P6]

«Solicitudes de los comercios y quejas de los compradores, de todas las tiendas. Sin estado
elegido se ocultan las cerradas.» Filtros: Buscar, Estado, Categoría, **Origen** (comercio o
comprador). Columnas: Asunto, Tienda, De, Prioridad, Estado, Asignada, Actividad.

Al abrir una:

- **Seguimiento**: la conversación.
- **Responder** → «Enviar». Pone la solicitud en «esperando respuesta» y avisa por campanita a
  quien la abrió en el comercio. Si es la queja de un comprador, al comprador le llega por correo
  «Respondieron su mensaje» con el texto y su enlace.
- **Nota interna** («Solo la ve el equipo. No cambia el estado.»).
- **Estado**, **Prioridad**, **Asignada a** → «Guardar».

### 2.7 Planes [P3]

«Catálogo de planes, sus límites y la personalización que incluye cada uno. Precios en quetzales,
IVA incluido.» «Nuevo plan» o editar:

- **Datos del plan**: Nombre, Código, Descripción, Precio mensual (Q, IVA incluido), Comisión por
  venta (%), Orden en las listas, «Disponible para tiendas nuevas».
- **Límites**: productos, variantes por producto, imágenes por producto, empleados y datos propios
  de productos.
- **Personalización de la vitrina incluida**: tipografías extra, secciones de portada, WhatsApp y
  redes, quitar la marca de la plataforma, enlace propio, campañas por correo.
- Aviso: «Los cambios de precio y límites aplican de inmediato a todas las tiendas del plan. Bajar un
  límite no borra nada: solo impide agregar más.»

### 2.8 Estadísticas y Finanzas [P8, P9] (solo superadministrador)

**Estadísticas**: «Lo que venden todas las tiendas juntas. Solo sumas: el detalle de una tienda se
ve entrando como soporte.» Ventas cobradas, Pedidos, Ticket promedio, Tiendas que vendieron, la
gráfica, **Ganancia de los comercios**, **Resumen contable** e **Inventario de hoy**.

**Finanzas**:

```mermaid
flowchart LR
    F["Finanzas (balance del mes)"] --> C["Cobros de suscripción<br/>«Registrar cobro» / «Anular» con motivo"]
    F --> G["Gastos de la plataforma<br/>«Registrar gasto» / editar"]
    F --> S["Diagnóstico de ofertas<br/>«Hacer el diagnóstico»"]
    F --> PDF["«Reporte en PDF» del mes"]
```

- **Balance**: «Balance del mes», **Cobrado contra gastos** (gráfica de seis meses),
  **Proyección mensual** (Debería entrar, Gastos que se repiten, Margen), **Tiendas por plan** y
  **En qué se fue el dinero** ese mes. Selector de **Mes** → «Ver».
- **Cobros**: «Registre cada pago de suscripción cuando entre a la cuenta.» Tienda, Monto en
  quetzales, Fecha en que entró, Método, Referencia, Periodo desde/hasta, Notas. «Un cobro equivocado
  no se borra: se anula con su motivo y deja de sumar.»
- **Gastos**: Concepto, Proveedor, Categoría, Moneda, Monto, Tipo de cambio («Solo para dólares…
  Queda fijo»), Se paga (mensual, anual, una vez), Desde, Hasta, Notas.
- **Diagnóstico de ofertas**: Plan, Descuento % o precio nuevo, Meses que dura, solo tiendas nuevas
  o también las que ya pagan → responde si conviene, con las cuentas. No guarda nada.

### 2.9 Comunicados, Equipo, Auditoría, Seguridad [P7, P2, P9, P1]

- **Comunicados**: «Avisos que ven todas las tiendas arriba de su panel.» Título, Texto, Tipo
  (información, aviso, mantenimiento), Desde («Vacío: desde ahora»), Hasta («Vacío: hasta que lo
  retire») → «Publicar». En la lista, «Retirar».
- **Equipo**: columnas Persona, Rol, Doble factor, Último acceso, Estado. «Agregar a alguien»:
  Nombre completo, Correo, rol (con la descripción de cada uno), Contraseña temporal. Al editar:
  **Datos y rol**, **Acceso** («Desactivar» / «Reactivar») y **Contraseña temporal** («Asignar
  contraseña»).
- **Auditoría**: «Bitácora de solo lectura. Nunca contiene contraseñas, tokens, firmas ni datos de
  tarjeta.» Filtro por **Evento**; columnas Fecha, Evento, Tienda, Quién, Detalle.
- **Seguridad**: **Cambiar contraseña**, «Administrar verificación en dos pasos» (activar,
  desactivar, «Generar códigos nuevos», «¿Problemas? Generar otra clave») y **Sesiones e inicios de
  sesión** con «Cerrar» y «Cerrar todas las demás».

### 2.10 Campanita y botón Demostración [P11, P10]

- **Campanita**: tiendas nuevas (a quien maneja tiendas) y solicitudes de soporte nuevas o con
  respuesta (a quien está asignado o, si nadie, a todo soporte). La página «Notificaciones» tiene
  «Marcar todas como leídas».
- **Demostración** (superadministrador): «Cargar tiendas de demostración» crea tres tiendas de
  ejemplo en segundo plano; luego «Mostrar tiendas» / «Ocultar tiendas» las pone o quita del
  directorio, y «Entrar como dueño» abre el panel de una de ellas como soporte **en otra pestaña**.

---

## 3. Comercio: dueño, administrador y empleado

### 3.1 Abrir una cuenta [C1]

Dos caminos:

- **Solo**: en el portal, «Crear mi tienda» → «Cree su tienda» («Cuatro pasos cortos. Después le
  pediremos activar la verificación en dos pasos.»):
  1. **Su comercio**: Nombre de la tienda.
  2. **Qué vende**: el rubro (catorce opciones con ejemplo).
  3. **Su cuenta**: Su nombre, Correo electrónico, Teléfono.
  4. **Seguridad**: Contraseña, Confirme la contraseña, «Acepto las condiciones del servicio…» →
     «Crear mi tienda».

  Entra con el plan gratis, la tienda en borrador.
- **Creada por la plataforma** (2.4): le llega un correo de invitación → «Elija su contraseña».

En los dos casos, la plataforma recibe una campanita.

### 3.2 Entrar [C2]

```mermaid
flowchart TD
    A["«Ingrese a su panel»: correo y contraseña"] --> B{"¿Dos pasos activos?"}
    B -- "Sí" --> C["«Verificación en dos pasos»: código"]
    B -- "No, y es dueño" --> D["Seguridad: debe activarlos para seguir"]
    B -- "No, y es admin o empleado" --> E
    C --> X{"¿Entró con una contraseña temporal de un rescate?"}
    D --> X
    X -- "Sí" --> F["Solo puede cambiarla en Seguridad"]
    X -- "No" --> E["Inicio"]
    F --> E
```

Si olvidó la contraseña: «Restablecer contraseña» → correo → «Elija su contraseña».

### 3.3 El menú, según el rol

Arriba del menú, una tarjeta con el nombre de la tienda, su dirección, el plan y «vence …».

| Menú | Dueño | Administrador | Empleado |
| --- | :-: | :-: | :-: |
| **Inicio** | ✔ | ✔ | ✔ |
| **Estadísticas** | ✔ | ✔ | |
| **Recorrido de inicio** | ✔ | | |
| *Comercio:* **Categorías**, **Productos**, **Marcas**, **Datos de productos** | ✔ | ✔ | ✔ solo ver |
| **Pedidos** | ✔ | ✔ | ✔ despacha |
| **Facturas**, **Devoluciones** | ✔ | ✔ | ✔ solo ver |
| **Envíos**, **Cupones** | ✔ | ✔ | ✔ solo ver |
| **Cobros** | ✔ | | |
| **Clientes** | ✔ | ✔ | ✔ |
| **Campañas** | ✔ | ✔ | ✔ solo ver |
| *Vitrina:* **Editor de la tienda** | ✔ | | |
| **Reseñas** | ✔ | ✔ | ✔ solo ver |
| **Páginas** | ✔ | ✔ | ✔ solo ver |
| **Ver mi tienda** (si ya abrió; se abre en otra pestaña) | ✔ | ✔ | ✔ |
| *Administración:* **Usuarios** | ✔ | | |
| **Mi tienda** | ✔ | | |
| **Seguridad** | ✔ | ✔ | ✔ |
| **Soporte y quejas** | ✔ | ✔ | ✔ solo ver |

«Solo ver»: el empleado abre la pantalla pero no tiene los botones que cambian algo; si los forzara,
el servidor lo rechaza. «Despacha»: en un pedido, el empleado marca en preparación, en camino, listo
para recoger, no se pudo entregar y entregado; no cancela, no marca pagado, no manda a revisión, no
valida comprobantes y no marca «entregado y cobrado» un pedido de contra entrega.

Avisos que pueden aparecer arriba de cualquier pantalla:

- **«Su plan vence pronto»** (7 días antes): «…Renuévelo para que su tienda siga vendiendo sin
  interrupción.»
- **«Su suscripción venció»**: «Está en periodo de gracia hasta el … Después el panel quedará en
  solo lectura y la vitrina se apagará.»
- **«Panel en solo lectura»**: por suspensión («La plataforma suspendió esta tienda…
  Comuníquese con soporte.») o por suscripción vencida sin pagar («…para volver a operar,
  regularice el pago.»).
- **Comunicados** de la plataforma, que se pueden cerrar.
- Mientras la tienda se pone en marcha: «Está poniendo su tienda en marcha…» con «← Volver a la
  lista».

### 3.4 Inicio [C3]

«Hola, {nombre}». Cifras: **Estado de la tienda**, **Plan**, **Productos en la vitrina**,
**Empleados activos**, **Ventas de los últimos 30 días**.

- **Requiere su atención** (o «Todo al día.»): **Pedidos por despachar**, **Pedidos en revisión**,
  **Comprobantes por revisar**, **Devoluciones por revisar**, **Reseñas por moderar**, cada uno con su
  número y enlace.
- **Poco stock** (o «Ningún producto visible está por agotarse.»): variante y unidades, o «Agotado».
- **Ponga su tienda en marcha**: la lista de pasos con su estado y «Hacerlo».
- **Su vitrina pública**: «Ver mi tienda», «Abrir mi tienda al público» (si está en borrador y lista)
  u «Ocultar» (si ya abrió).
- Al dueño, mientras no termina: «Le acompañamos a dejar su tienda lista para vender» con «Empezar
  el recorrido» / «Continuar el recorrido».

### 3.5 Recorrido de inicio [C3] (dueño)

Nueve pantallas. Cada una dice «Recorrido de inicio · {paso}», tiene «← Volver a la lista» y
«Siguiente: … →», y al guardar muestra «Se guardó».

```mermaid
flowchart LR
    B["Bienvenida<br/>«Empezar»"] --> T["Su tienda<br/>rubro, teléfono, NIT, dirección, mapa"]
    T --> C["Categorías<br/>sugeridas por rubro o «Otra categoría»"]
    C --> P["Productos<br/>nombre, precio, unidades, foto<br/>«Guardar y publicar»"]
    P --> E["Entregas<br/>envío a domicilio y/o retiro en tienda"]
    E --> Co["Cobros<br/>transferencia y/o contra entrega"]
    Co --> Es["Su estilo<br/>plantilla y logo (opcional)"]
    Es --> Po["Su portada<br/>diseño, título, frase, foto (opcional)"]
    Po --> A["Abrir la tienda<br/>«Abrir mi tienda al público»"]
    A --> OK["«¡Su tienda ya está abierta!»<br/>«Ver mi tienda» / «Ir al panel»"]
```

Si algo esencial falta, la última pantalla dice «Ya casi» y qué falta. Con todo listo: «Todo listo
para abrir».

**El menú se abre por partes.** Lo bloqueado se ve con candado y dice qué lo desbloquea; escribir la
dirección a mano tampoco sirve:

| Se abre con… | Menús |
| --- | --- |
| Los datos de la tienda | Categorías |
| La primera categoría | Productos, Marcas, Datos de productos |
| El primer producto publicado | Envíos, Cobros |
| Envíos y cobros | Editor de la tienda, Páginas, Cupones, Usuarios |
| Abrir la tienda | Pedidos, Facturas, Devoluciones, Clientes, Campañas, Reseñas, Estadísticas |

### 3.6 Mi tienda [C4] (dueño)

«Datos generales, fiscales y de ubicación. El NIT y el régimen deciden qué documento fiscal emite
la tienda.»

- **Datos generales**: Nombre, Correo de contacto, Teléfono, «¿De qué se trata su tienda?» (sale en
  el directorio), Rubro.
- **Datos fiscales**: NIT (o CUI), régimen, Código de establecimiento («Casi siempre es 1»), Régimen
  de ISR.
- **Ubicación**: Dirección, Departamento, Municipio, «Su tienda en el mapa».
- **Enlace de su tienda**: «Cambiar enlace» (solo con un plan que lo incluya).
- **Sus tiendas físicas**: «Agregar otra tienda física», «Editar», y «Ocultar la página» /
  «Mostrar la página» de «Nuestras ubicaciones».
- Arriba: Creada, Estado, Moneda.

### 3.7 Catálogo [C5]

- **Categorías**: lista con «Subcategoría» y «Editar»; a la derecha «Nueva categoría»: Nombre,
  «Dentro de (opcional)», Orden, «Solo vitrina: lo de esta categoría se compra solo en la tienda
  (armas, municiones)». Al editar: «Visible en la vitrina», imagen, enlace, «Eliminar».
- **Marcas**: «Nueva marca» → «Crear marca»; editar o «Eliminar marca».
- **Datos de productos**: «Datos que piden sus productos» según el rubro (quitar, volver
  obligatorios) y «Agregar un dato propio» (Nombre, Unidad, «¿Cómo se llena?», opciones,
  Obligatorio). Si el plan no lo permite: «¿Necesita otro dato?» con «Pedir un cambio de plan», que
  lleva a Soporte.
- **Productos**: buscar, filtrar por Categoría y Estado; columnas Producto, Precio, Stock,
  Variantes, Estado. «Precio y stock viven en cada variante: talla, color o presentación.»

```mermaid
flowchart TD
    N["«Nuevo producto»: nombre, categoría, marca, precio, stock, SKU<br/>«¿Se vende en varias versiones?» Opción + valores"] -->|«Crear producto»<br/>«Se crea sin publicar»| E["Editar producto"]
    E --> D["Datos del producto: descripción, datos del rubro,<br/>«Destacar en la portada de la vitrina» → «Guardar datos»"]
    E --> F["Fotos: «Subir fotos», «Ajustar» (acercar, girar, centrar), texto alternativo"]
    E --> O["Opciones: «Agregar opción», valores nuevos"]
    O --> V["Combinaciones disponibles → «Crear variantes»"]
    V --> T["Variantes: SKU, Precio, Antes, Costo (solo lo ve su equipo), Stock, Activa<br/>«Guardar variantes»"]
    E --> P["«Publicar» / «Despublicar»"]
```

Al pasar el límite del plan (productos, variantes o imágenes), el panel lo rechaza con un mensaje.

### 3.8 Editor de la tienda y Páginas [C6]

**Editor de la tienda** (dueño): a la izquierda las pestañas, a la derecha la vista previa
(«Computadora» / «Teléfono»), arriba «Deshacer», «Rehacer», «Ver tienda» y «Guardar y aplicar
cambios». Nada cambia para el comprador hasta guardar.

| Pestaña | Qué tiene |
| --- | --- |
| **Secciones** | La portada: «Agregar sección», «Diseños listos», arrastrar para ordenar, ocultar, «Duplicar», «Eliminar sección», y los textos, imágenes, botones y colores de cada una. Al elegir una imagen se abre **«Recortar imagen»**: forma (Original, Panorámica, Ancha, Horizontal, Cuadrada, Vertical), «Acercar», arrastrar, «Girar», y «Recortar y subir», «Usar sin recortar» o «Cancelar» |
| **Estilo** | Plantilla, **Colores**, tipografía, **Títulos e íconos**, **Botones y tarjetas**, «Mostrar la descripción corta» |
| **Logo** | **Logo** («Subir un logo», «Ajustar el logo», «Quitar el fondo», «Quitar el logo», tamaño, «Mostrar el nombre junto al logo»), **Encabezado** (estilo, «Al bajar por la página» y **«Sobre la portada del inicio»**: «Con su fondo» o «Transparente sobre la foto de la portada») y **Anuncio** (hasta tres mensajes y su color) |
| **Menú** | «Sus enlaces, en orden»: texto y «Lleva a» de cada uno |
| **Pie y redes** | **Redes sociales**, «Mostrar «Tienda creada con Chapishopy»» |
| **Ficha** | «Garantías bajo el botón de compra» (ícono y texto, hasta 3), «Información en pestañas», «Envíos y devoluciones (opcional)», «Productos relacionados» y «Título de la fila» |

Lo que el plan no incluye se guarda pero no se ve en la vitrina.

**Páginas**:

- **Página principal**: «Abrir el editor».
- **Páginas secundarias**: «Nueva página». Cada una tiene «Editar secciones» (el mismo editor
  visual) o «Datos»: Título, Enlace, «Orden en el menú», «Título para buscadores», «Descripción para
  buscadores», «Publicada: visible en la vitrina».
- Las de texto simple tienen una barra con Título, Subtítulo, Negrita, Cursiva, Lista, Cita, Enlace y
  «Quitar formato», con **Vista previa** al lado.
- También: «Ver en la vitrina» y «Eliminar».

### 3.9 Envíos, Cupones y Cobros [C7, C8]

- **Envíos** («Envíos y retiro»):
  - **Tarifas de envío**: Zona, Costo, «Gratis desde». «El costo se busca primero por municipio y, si
    no hay, por departamento. Donde no haya tarifa, el comprador no podrá pedir envío.» «Agregar
    tarifa».
  - **Tiendas físicas y puntos de retiro**: «Agregar tienda física» (Nombre, Dirección, Horario,
    mapa, «Activa: aparece en «Nuestras ubicaciones» y se puede elegir para recoger en el
    checkout»).
- **Cupones**: «Descuentos sobre el subtotal de la compra. El cupón se vuelve a validar al confirmar
  el pedido.» «Nuevo cupón»: Código, Tipo, Valor, Compra mínima, Desde, Hasta, Límite de usos en
  total, Límite por cliente, Activo.
- **Cobros** (dueño): «Cómo le pagan sus compradores. El dinero llega directo a su cuenta: la
  plataforma no lo custodia.»
  - **Tarjeta (pasarela de pagos)**: «Conectar pasarela» / «Reemplazar llaves» con Pasarela, Llave
    pública y Llave secreta («Se guarda cifrada y nunca se vuelve a mostrar») → «Verificar y
    guardar». Muestra la llave enmascarada, si está verificada y la «Dirección del webhook
    (regístrela en su pasarela)» con «Copiar».
  - **Transferencia o depósito**: Instrucciones («vacío = no acepta transferencias»).
  - «Aceptar pago contra entrega».

### 3.10 Pedidos: el trabajo de todos los días [C9]

**Lista**: buscar y filtrar por Estado; columnas Pedido, Cliente, Entrega, Estado, Total. Botón
«Imprimir hojas por despachar».

**Un pedido** («Pedido #N»):

| Bloque | Qué muestra o hace |
| --- | --- |
| **Productos** | Renglones con precio y cantidad; Productos, Descuento (con el cupón), Envío, Total, «Comisión de la plataforma (informativa)» |
| **Cliente** y **Envío a domicilio / Retiro en tienda** | Datos de contacto, dirección con «Abrir en el mapa» o el punto de retiro y su código; **Notas del cliente** |
| **Pago** | Método y estado. En transferencia: la foto del comprobante con «Validar comprobante» o motivo y «Rechazar» (al comprador le llega el motivo por correo, con el enlace para subir otro) |
| **Factura** | Estado, «PDF», «XML» y, si falló, «Reintentar emisión» |
| **Cambiar estado** | Solo los pasos que siguen y que su rol puede elegir (el empleado, solo los de despacho). Al despachar un envío, **Empresa de envío** y **Número de guía** (obligatorios). **Nota (la ve el comprador)**; al cancelar, la nota va también en el correo «Su pedido #N fue cancelado» |
| **Devoluciones** | En uno entregado: «Registrar devolución» (cuántas unidades «Devuelve», si «Reingresa al inventario», «Devolver también el envío», Motivo). Cada devolución con «Aprobar», «Rechazar» y «Registrar reembolso» («Reembolsó por», Monto) |
| **Historial** | Cada cambio, quién y cuándo |
| «Imprimir hoja» | La hoja para empacar y firmar |

Si el pago llegó después de cancelarse, el pedido avisa: «El pago llegó después de que el pedido se
canceló».

```mermaid
flowchart TD
    N["Pendiente de pago<br/>campanita y correo a la tienda"] --> M{"¿Cómo pagó?"}
    M -- "Tarjeta" --> PG["Pagado (solo, por la pasarela)"]
    M -- "Transferencia" --> CP["Comprobantes por revisar<br/>«Validar comprobante» / «Rechazar»"] --> PG
    M -- "Contra entrega" --> PR
    PG --> PR["«Pasar a preparación»<br/>«Imprimir hoja»"]
    PR -- "envío" --> RU["«Marcar en camino»<br/>empresa y guía"]
    PR -- "retiro" --> LR["«Marcar listo para recoger»"]
    RU --> EN["«Marcar entregado»<br/>contra entrega: «Marcar entregado y cobrado (Q…)»"]
    RU --> NE["«No se pudo entregar»"]
    NE --> RU
    NE --> CA["«Cancelar pedido»"]
    LR --> EN
    LR --> CA
    PR --> CA
    EN --> DV["«Registrar devolución»"]
```

### 3.11 Facturas, Devoluciones, Clientes, Reseñas [C10, C11, C12]

- **Facturas**: «Los documentos fiscales que emitió su tienda… Cada pedido pagado emite su factura
  automáticamente.» Filtros Estado y Tipo de documento; columnas Documento, Receptor, Pedido, Estado,
  Total, Descargas.
- **Devoluciones**: «Lo que los compradores devolvieron. Se registran desde el pedido entregado.»
  Columnas Devolución, Pedido, Motivo, Estado, Acreditado.
- **Clientes**: «Quienes le han comprado, de quien más ha comprado a quien menos.» Buscar, «Solo
  quienes aceptan promociones»; columnas Cliente, Teléfono, Pedidos, Último pedido, Comprado,
  Promociones. Al abrir uno: Pedidos, Contacto, Resumen, Direcciones. No se editan.
- **Reseñas**: «Se publican cuando usted las aprueba; el texto no se edita.» «Publicar»,
  «Rechazar», «Responder».

### 3.12 Campañas [C13]

«Promociones para los compradores que aceptaron recibirlas y confirmaron su correo.» En el plan
gratis: «Disponible en los planes de pago».

```mermaid
flowchart LR
    N["«Nueva campaña»: Asunto, Título, Mensaje,<br/>Texto del botón, «El botón lleva a»"] -->|«Guardar borrador»| B["Campaña en borrador"]
    B -->|«Enviarme una prueba»| B
    B -->|«Editar»| N
    B -->|«Enviar a mis compradores»| E["Enviando: Enviados / Por enviar /<br/>Se dieron de baja antes / No se pudieron entregar"]
    E --> F["Enviada"]
```

### 3.13 Estadísticas [C14]

«Su tienda en números»: **Ventas cobradas** («Con envío; sin los contra entrega por cobrar»),
**Pedidos**, **Ticket promedio**, **Descuentos dados**, la gráfica de ventas por día o por mes,
**Ganancia** (Vendido con costo, Costo de lo vendido), **Lo más vendido**, **Resumen contable** e
**Inventario de hoy** (Unidades en bodega, A precio de venta, A costo, Agotadas).

### 3.14 Usuarios, Seguridad, Soporte, Campanita [C17, C2, C16, C15]

- **Usuarios** (dueño): columnas Nombre, Rol, Estado, Dos pasos, Último ingreso. «Invitar usuario»:
  Nombre completo, Correo electrónico, Rol → «Enviar invitación» («Le enviaremos un correo para que
  defina su propia contraseña. Usted nunca la conocerá.»). Editar: rol y activo o inactivo.
- **Seguridad**: igual que en la plataforma (2.9). El dueño no puede desactivar los dos pasos.
- **Soporte y quejas**: «Pida ayuda al equipo de Chapishopy y atienda las quejas y sugerencias que
  le dejan sus compradores.» «Pedir ayuda»: Tema, Asunto, Detalle → «Enviar». En cada una:
  «Responder al comprador» (le llega por correo y la queja queda «esperando respuesta») o «Responder
  al equipo de Chapishopy». Se puede pedir ayuda aunque el panel esté en solo lectura.
- **Renovar o cambiar el plan**: los avisos «Su plan vence pronto», «Su suscripción venció» y el de
  solo lectura traen **«Renovar mi plan»**, y Datos de productos trae «Pedir un cambio de plan»;
  los dos abren «Pedir ayuda» con el tema «Cambio en mi cuenta o plan» y el asunto ya puestos (dueño
  y administrador). El cobro lo registra la plataforma a mano.
- **Campanita**: pedido nuevo, comprobante por validar y contra entrega sin atender (a todo el
  equipo); stock bajo, factura rechazada y **queja de un comprador** (nueva, cada respuesta suya y
  «pidió una devolución del pedido #N») a dueño y administradores; respuesta de soporte (a quien la
  abrió).

---

## 4. Visitante

```mermaid
flowchart TD
    I["Portal /<br/>«Venda en línea sin vender lo que ya no tiene.»"] -->|«Crear mi tienda»| R["/registro"]
    I --> D["/tiendas «Tiendas en Chapishopy» por rubro"]
    D --> P["Portada de la tienda"]
    P --> CAT["Categoría: subcategorías, filtros, «Filtrar»"]
    P --> TOD["Todos los productos: «Ordenar por», ofertas"]
    P --> BUS["Buscar: «Resultados para …»"]
    P --> MAR["Marca"]
    P --> PAG["Páginas de información"]
    P --> UBI["«Nuestras ubicaciones»"]
    CAT --> F["Ficha del producto"]
    TOD --> F
    BUS --> F
    MAR --> F
    F -->|«Agregar al carrito»| C["«Su carrito»"]
    F -->|solo vitrina| DC["«Dónde conseguirlo»: «Llamar a la tienda», WhatsApp"]
    C -->|«Finalizar compra»| CU["«Ingrese para terminar su compra» (5.1)"]
    P --> Q["Pie: «Quejas y sugerencias»"]
```

**Portal** [V1]: «Venda en línea sin vender lo que ya no tiene.»; «Lo que un comercio necesita, sin
hojas de cálculo.»; «De cero a vender, en una tarde.»; «Ya venden con Chapishopy» (tiendas
publicadas); «Precios claros, en quetzales.» (los planes); «Su próxima venta puede ser en línea.»
Botones: «Crear mi tienda», «Ver cómo funciona», «Empezar».

**Directorio** [V1]: «Tiendas guatemaltecas que venden en línea con Chapishopy.», agrupadas por
rubro. Solo tiendas abiertas y con la suscripción al día.

**En cualquier tienda** [V2]:

- **Encabezado**: logo, menú (categorías o los enlaces que eligió la tienda, y «Ubicaciones»),
  buscador, ícono de **Mi cuenta** y **carrito** con el número de productos. Arriba puede haber una
  franja de anuncio. Si la tienda lo eligió y su portada empieza con una foto de borde a borde, en
  el inicio el encabezado va transparente sobre la foto y toma su color al bajar.
- **Botones flotantes**: WhatsApp de la tienda y «Síganos» con sus redes, si los tiene.
- **Pie**: datos de contacto, **Categorías**, **Información** (sus páginas), «Mi carrito», «Mi
  cuenta», «Quejas y sugerencias», «Precios en quetzales, IVA incluido.» y, según el plan, «Tienda
  creada con Chapishopy».
- **Portada**: las secciones que armó la tienda. Sin productos: «Pronto habrá productos aquí».
- **Ficha**: fotos, precio (y el de antes), opciones y «Cantidad», «Agregar al carrito» (o
  «Agotado»), las garantías, «Preguntar por WhatsApp», y luego **Descripción**, **Especificaciones**,
  **Detalles**, **Envíos y devoluciones** (en pestañas si la tienda lo eligió), **Opiniones de
  compradores** y la fila de relacionados.
- **Categoría**: subcategorías como botones y, si hay datos de productos llenos, filtros que se
  aplican al elegir. «Quitar filtros»; sin resultados: «Ningún producto coincide con esos filtros».
- **Carrito** [V3]: cantidad («Actualizar»), quitar, **Resumen** (Productos, Envío, Subtotal),
  «Seguir comprando», «Finalizar compra». «Su carrito se guarda aunque cierre el navegador.»

Si la tienda está suspendida o su suscripción se apagó: «Esta tienda no está disponible por el
momento. Si tiene un pedido en curso, su información y su factura se conservan.» Si está en borrador
o no existe: página de error 404 con «Ir al inicio».

**Quejas y sugerencias** [V4]: «Presentar una queja o sugerencia»: Su nombre, Su correo, Tipo
(queja, devolución o cambio, sugerencia, otro), Número de pedido, Asunto, «Qué pasó» → «Enviar». Lo
lleva a «Su queja #N», donde ve las respuestas y puede «Enviar respuesta». La tienda recibe el aviso
en la campanita. Cada respuesta de la tienda o de la plataforma le llega por correo con el enlace;
si la presentó con su cuenta, el enlace le llega también al presentarla.

**Para canales** [V5]: `feed.xml` con el catálogo para Google Merchant y similares (no es una
pantalla).

---

## 5. Comprador

### 5.1 Su cuenta [B1]

```mermaid
flowchart TD
    F["«Finalizar compra» sin sesión"] --> I["«Ingrese para terminar su compra»"]
    I -->|«Ingresar y seguir con la compra»| CO["Checkout"]
    I -->|«Crear mi cuenta»| R["«Crear su cuenta»: nombre, correo, contraseña,<br/>«Quiero recibir por correo las ofertas…»"]
    I -->|si la plataforma lo activó| G["Continuar con Google"]
    R -->|«Crear cuenta y seguir con la compra»| CO
    G --> CO
    R -.->|correo| V["Enlace para confirmar el correo"]
    I -.->|«Olvidé mi contraseña»| RE["«Recuperar su contraseña» → correo → «Nueva contraseña»"]
```

Si su correo ya tenía compras en la tienda, le llega un enlace para activar la cuenta.

**Mi cuenta**:

- Arriba, si no confirmó su correo: «Confirme su correo con el enlace que le enviamos. Sin eso no
  podrá volver a entrar otro día ni recibirá las ofertas de la tienda.» con «Enviar el enlace otra
  vez».
- **Mis pedidos** (o «Aún no tiene pedidos en esta tienda.»).
- **Ofertas para usted**.
- **Mis datos**: Nombre completo, Teléfono, «NIT para sus facturas» → «Guardar mis datos».
- **Direcciones de envío**: Quién recibe, Teléfono, Dirección, Referencia, Punto en el mapa, «Usar
  como dirección principal» → «Guardar dirección» / «Borrar».
- **Contraseña** → «Cambiar contraseña» («¿No la recuerda? Cierre sesión y use «Olvidé mi
  contraseña».»).
- **Promociones por correo**: «Quiero recibirlas» / «Dejar de recibirlas».
- **Cerrar mi cuenta** (plegado): «Para confirmar, escriba su correo» → «Cerrar mi cuenta». Se borran
  nombre, correo, teléfono, NIT, direcciones y Google; la cuenta queda cerrada (borrado lógico) y
  vuelve a la portada con «Su cuenta quedó cerrada…». Sus pedidos y facturas quedan en la tienda, que
  los ve a nombre de «Cuenta cerrada»; ya no le llega ningún correo. Puede volver a registrarse con
  el mismo correo.
- «Cerrar sesión».

### 5.2 Finalizar compra [B2]

«Finalizar compra», en cuatro bloques y el resumen al lado:

1. **Sus datos**: Nombre completo, Teléfono (el correo es el de la cuenta).
2. **Entrega**: envío (Departamento, Municipio, Dirección, Referencia, «Marque dónde le
   entregamos») o retiro en una de las tiendas físicas (con su horario). El costo del envío se
   recalcula al elegir.
3. **Pago**: los métodos que la tienda activó, cada uno con su descripción. Si no activó ninguno:
   «Esta tienda todavía no configuró cómo recibir pagos. Escríbale para coordinar.»
4. **Factura**: NIT («Deje CF si no necesita factura a su nombre. Al escribirlo comprobamos que sea
   válido.») y Nombre en la factura (se llena solo si se conoce el NIT).

Al lado, **Su pedido**: productos, «Cupón de descuento» → «Aplicar», Productos, Descuento, Envío,
Total. «Notas para la tienda (opcional)». Botón **«Confirmar pedido»**.

Lo que pasa al confirmar: el servidor vuelve a calcular todo, aparta el stock en ese momento (si ya
no alcanza, lo dice y corrige el carrito), y un doble clic no crea dos pedidos. Con tarjeta, se va a
la pasarela; si no, a la página de su pedido.

### 5.3 Pagar [B3]

| Método | Lo que ve |
| --- | --- |
| Tarjeta | La página de la pasarela (en la evaluación, «Pago seguro» del simulador con «Aprobar pago» / «Rechazar pago»). Vuelve a su pedido. Si no se completó, en su pedido está «Pagar con tarjeta» mientras siga pendiente (60 min) |
| Transferencia | En su pedido: «Transfiera o deposite Q… a:» con las instrucciones de la tienda y «Escriba el número de pedido #N en la descripción.». «Foto del comprobante» → «Subir comprobante». Luego: «Recibimos su comprobante el … La tienda lo está revisando.» Si se rechaza: «La tienda no pudo validar su comprobante» con el motivo, y puede subir otro. Tiene 48 horas |
| Contra entrega | Nada que hacer: paga al recibir o al recoger |

### 5.4 Su pedido [B4]

«Pedido #N» (desde el correo o **Mis pedidos**; el enlace es personal):

- **Pago**: método y lo que falta (5.3).
- **Seguimiento**: barra de etapas: Recibido → Pagado → En preparación → En camino o Listo para
  recoger → Entregado. Contra entrega no muestra «Pagado». Si algo se sale del camino: «Estado:
  Cancelado / En revisión / Devuelto / No se pudo entregar» («La tienda se comunicará con usted para
  volver a enviarlo.»). Con la empresa de envío y la guía (con enlace de rastreo cuando se conoce).
  **Historial** con las notas de la tienda.
- **Productos** y totales.
- **Envío a domicilio** o **Retiro en tienda** (punto, horario y código de retiro).
- **Factura**: «Descargar factura» y las notas de crédito, cuando existan.
- **Califique su compra** (cuando ya se entregó): estrellas y comentario por producto → «Enviar
  opinión». Se publica cuando la tienda la aprueba.
- **¿Algo no está bien?** (cuando ya se entregó): «Pedir una devolución» abre el formulario de
  quejas con el número de pedido y el tipo «Devolución o cambio» ya puestos (4, [V4]).
- «¿Dudas? Escriba a la tienda por WhatsApp», si la tienda tiene teléfono.

**Correos que recibe**: pedido recibido, en camino, listo para recoger, no se pudo entregar,
entregado, pedido cancelado (con el motivo y, si ya había pagado, que la tienda le devolverá el
dinero), comprobante rechazado (con el motivo, para que suba otro), factura o nota de crédito,
respuesta a su queja, confirmar correo, activar cuenta, recuperar contraseña,
carrito olvidado y campañas.

### 5.5 Promociones [B5]

Cada campaña trae «Dejar de recibir promociones» → «Ya no le enviaremos promociones» con «Volver a
la tienda». También se cambia en **Mi cuenta**.

---

## 6. Lo que pasa sin que nadie toque nada

### 6.1 Tareas programadas (hora UTC; Guatemala = UTC−6)

| Cada | Comando | Qué hace | Quién lo nota |
| --- | --- | --- | --- |
| 5 min | `pagos:conciliar` | Pregunta a la pasarela por los pagos con tarjeta pendientes y marca pagados los aprobados | Comprador y tienda ven el pedido «Pagado» |
| 10 min | `pedidos:liberar-vencidos` | Cancela y devuelve el stock: tarjeta a los 60 min, transferencia a las 48 h; contra entrega nunca | El pedido pasa a «Cancelado» y el comprador recibe el correo «Pedido cancelado» |
| Hora | `suscripciones:avisar` | Correo al dueño 7 días y 1 día antes, al vencer y al suspenderse | Dueño |
| Hora | `carritos:recordar-abandonados` | Un recordatorio por carrito con productos después de 24 h, solo a quien confirmó su correo y aceptó avisos | Comprador |
| 04:15 | `model:prune` (sesiones) | Borra el historial de sesiones de más de 90 días | Nadie |
| 04:30 | `imagenes:huerfanas --confirmar` | Borra imágenes subidas al editor y nunca guardadas (más de 7 días) | Nadie |
| 06:05 | `suscripciones:actualizar-estados` | Prueba o activa con fecha cumplida → vencida; vencida con 7 días de gracia agotados → suspendida | Dueño (avisos arriba del panel); vitrina apagada si se suspende |
| 14:00 (8:00 GT) | `pedidos:avisar-contra-entrega` | Campanita por pedidos de contra entrega con 3 días sin atender, una vez por pedido | Equipo de la tienda |

A mano, en el servidor: `plataforma:crear-administrador`, `tiendas:retirar`,
`inventario:verificar`, `comprobantes:privatizar` y los `demo:*`. `tiendas:retirar
--borradores-inactivos=N` (N de 30 en adelante) solo lista las tiendas en borrador sin pedidos y sin
cambios en la tienda ni en sus productos en N días; para retirarlas, la plataforma las suspende con
motivo y después se retiran por su dirección.

### 6.2 En segundo plano (cola)

| Trabajo | Lo dispara | Resultado visible |
| --- | --- | --- |
| Emitir y certificar documento fiscal | Pedido cobrado; devolución aprobada | Factura o nota de crédito en «Facturas» y por correo; si falla, campanita «factura rechazada» y «Reintentar emisión» |
| Anular factura | Cancelar un pedido facturado | Nota de crédito |
| Correo de la tienda | Cada correo de 5.4 y los avisos a la tienda | Llega con el nombre de la tienda |
| Procesar campaña | «Enviar a mis compradores» | Los contadores de la campaña avanzan |
| Prueba de campaña | «Enviarme una prueba» | Correo de prueba |
| Cargar demostración | «Cargar tiendas de demostración» | Tres tiendas de ejemplo |
| Webhook simulado | «Aprobar pago» / «Rechazar pago» del simulador | El pedido se marca pagado o no |

Todos se pueden reintentar sin duplicar el efecto. Los correos a direcciones de prueba (`.test`,
`.example`, `example.com`…) no salen.

### 6.3 Correos a la tienda y a la plataforma

| Correo | Para |
| --- | --- |
| Aviso de pedido nuevo | Correo de contacto de la tienda |
| Pago tardío (pedido en revisión) | Correo de contacto de la tienda |
| Aviso de suscripción (7 días, 1 día, vencida, suspendida) | Dueño |
| Invitación / definir contraseña | Dueño creado por la plataforma, usuario invitado |
| Contraseña restablecida (rescate) | Dueño o empleado rescatado |
| Enlace de contraseña y aviso de cambio | Equipo de la plataforma |

---

## 7. Estados de cada cosa

### 7.1 Pedido

| Desde | Botones que ofrece el panel |
| --- | --- |
| Pendiente de pago | «Marcar como pagado», «Pasar a preparación» (contra entrega), «Enviar a revisión», «Cancelar pedido» |
| Pagado | «Pasar a preparación», «Cancelar pedido» |
| En preparación | «Marcar en camino», «Marcar listo para recoger», «Cancelar pedido» |
| En camino | «Marcar entregado» (contra entrega: «Marcar entregado y cobrado (Q…)»), «No se pudo entregar» (en camino no se cancela) |
| No se pudo entregar | «Marcar en camino» (reenvío con guía nueva), «Cancelar pedido» |
| Listo para recoger | «Marcar entregado», «Cancelar pedido» |
| En revisión | «Marcar como pagado», «Cancelar pedido» |
| Entregado | Pasa a «Devuelto» solo al aprobar la devolución de todo |
| Cancelado, Devuelto | Ninguno |

Cancelar devuelve el stock y, si había factura, emite la nota de crédito.

### 7.2 Los demás

| Cosa | Estados |
| --- | --- |
| Tienda | borrador → activa (el dueño la abre o la plataforma la publica) ↔ borrador (el dueño la oculta); suspendida (la plataforma) → activa; retirada (`tiendas:retirar`, solo suspendidas) |
| Suscripción | prueba (14 días) o activa → vencida (7 días de gracia) → suspendida; la plataforma la vuelve a activa o la cancela |
| Pago | pendiente → aprobado / rechazado (con uno rechazado se puede reintentar la tarjeta) |
| Comprobante | por revisar → validado / rechazado con motivo |
| Factura | pendiente → certificada / error (→ reintentar) → anulada |
| Devolución | solicitada → aprobada / rechazada; aprobada → completada al registrar el reembolso |
| Reseña | pendiente → publicada / rechazada, con respuesta opcional |
| Solicitud o queja | abierta, en proceso, esperando respuesta, resuelta, cerrada |
| Campaña | borrador → enviando → enviada |
| Carrito | activo → convertido en pedido / abandonado |
| Sesión de soporte | activa → finalizada / caducada / cerrada / inválida |

---

## 8. Un pedido de punta a punta, visto por los cuatro

| Momento | Comprador ve | Tienda ve | Plataforma ve | Automático |
| --- | --- | --- | --- | --- |
| Llena el carrito | «Su carrito» | Nada | Nada | Si lo deja 24 h con cuenta, recordatorio |
| «Confirmar pedido» | «Pedido #N» y correo «Pedido recibido» | Campanita y correo de pedido nuevo; «Pedidos por despachar» o «Comprobantes por revisar» en Inicio | En Resumen, cifras de 30 días | Stock apartado |
| Paga con tarjeta | La pasarela y vuelve a su pedido | Pedido «Pagado» | Nada | Webhook verificado o conciliación a los 5 min; factura en cola |
| Transfiere | «Subir comprobante» → «La tienda lo está revisando» | Campanita; «Validar comprobante» | Nada | A las 48 h sin pago, se cancela |
| Contra entrega | Nada que hacer | Lo prepara sin cobrar | Nada | A los 3 días sin atender, campanita |
| Factura | Correo con el PDF; «Descargar factura» | En «Facturas» | En Resumen, «Facturas emitidas» | Si falla, campanita y «Reintentar emisión» |
| Despacho | Correo «En camino» con guía; etapa «En camino» | «Marcar en camino» con empresa y guía | Nada | |
| Entrega | Correo de agradecimiento; «Califique su compra» | «Marcar entregado» (contra entrega: aquí se cobra y se factura) | Nada | |
| Reseña | Se publica al aprobarse | «Reseñas por moderar» → «Publicar» | Nada | |
| Devolución | Avisa por queja o WhatsApp; recibe la nota de crédito por correo | «Registrar devolución» → «Aprobar» → «Registrar reembolso» | Ve la queja en Soporte y quejas | Nota de crédito en cola |

---
## Anexo A. Las 274 rutas, cada una en su paso

Generado de `php artisan route:list --json` el 04/12/2026; el 05/12 se sumó `vitrina.cuenta.cerrar`
(sin contar `/up`, la ruta de salud del servidor). Cada ruta lleva el código del paso de
este documento donde se usa, y quién puede usarla.

| Código | Paso |
| --- | --- |
| P1 | Ingreso y seguridad de la plataforma (2.1) |
| P2 | Equipo de la plataforma (2.9) |
| P3 | Planes (2.7) |
| P4 | Tiendas (2.4) |
| P5 | Impersonación (2.5) |
| P6 | Bandeja de soporte (2.6) |
| P7 | Comunicados (2.9) |
| P8 | Finanzas (2.8) |
| P9 | Tablero, estadísticas y bitácora (2.3, 2.8 y 2.9) |
| P10 | Demostración (2.10) |
| P11 | Campanita de la plataforma (2.10) |
| C1 | Alta del comercio (3.1) |
| C2 | Ingreso y seguridad del panel (3.2 y 3.14) |
| C3 | Tablero y recorrido de inicio (3.4 y 3.5) |
| C4 | Mi tienda (3.6) |
| C5 | Catálogo (3.7) |
| C6 | Editor, menú y páginas (3.8) |
| C7 | Envíos y cupones (3.9) |
| C8 | Cobros (3.9) |
| C9 | Pedidos y comprobantes (3.10) |
| C10 | Facturas (3.11) |
| C11 | Devoluciones (3.11) |
| C12 | Clientes y reseñas (3.11) |
| C13 | Campañas (3.12) |
| C14 | Estadísticas (3.13) |
| C15 | Campanita del panel (3.14) |
| C16 | Soporte y quejas del panel (3.14) |
| C17 | Equipo de la tienda (3.14) |
| V1 | Portal y directorio (4) |
| V2 | Navegar la vitrina (4) |
| V3 | Carrito (4) |
| V4 | Quejas y sugerencias (4) |
| V5 | Catálogo para canales (4) |
| B1 | Cuenta del comprador (5.1) |
| B2 | Checkout (5.2) |
| B3 | Pago (5.3) |
| B4 | Después de comprar (5.4) |
| B5 | Promociones (5.5) |

Total: **274 rutas**, ninguna sin paso.

### P1. Ingreso y seguridad de la plataforma (2.1)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/contrasena/olvido` | `plataforma.contrasena.solicitar` | Equipo de la plataforma |
| POST | `/plataforma/contrasena/olvido` | `plataforma.contrasena.enviar` | Equipo de la plataforma |
| POST | `/plataforma/contrasena/restablecer` | `plataforma.contrasena.actualizar` | Equipo de la plataforma |
| GET | `/plataforma/contrasena/restablecer/{token}` | `plataforma.contrasena.restablecer` | Equipo de la plataforma |
| GET | `/plataforma/ingresar` | `plataforma.ingresar` | Equipo de la plataforma |
| POST | `/plataforma/ingresar` | `plataforma.ingresar.store` | Equipo de la plataforma |
| GET | `/plataforma/ingresar/verificacion` | `plataforma.desafio` | Equipo de la plataforma |
| POST | `/plataforma/ingresar/verificacion` | `plataforma.desafio.store` | Equipo de la plataforma |
| GET | `/plataforma/perfil` | `plataforma.perfil.edit` | Equipo de la plataforma |
| PUT | `/plataforma/perfil/contrasena` | `plataforma.perfil.contrasena` | Equipo de la plataforma |
| DELETE | `/plataforma/perfil/sesiones` | `plataforma.perfil.sesiones.destroy-otras` | Equipo de la plataforma |
| DELETE | `/plataforma/perfil/sesiones/{sesion}` | `plataforma.perfil.sesiones.destroy` | Equipo de la plataforma |
| POST | `/plataforma/salir` | `plataforma.salir` | Equipo de la plataforma |
| GET | `/plataforma/seguridad/dos-factores` | `plataforma.dos-factores.edit` | Equipo de la plataforma |
| POST | `/plataforma/seguridad/dos-factores` | `plataforma.dos-factores.store` | Equipo de la plataforma |
| DELETE | `/plataforma/seguridad/dos-factores` | `plataforma.dos-factores.destroy` | Equipo de la plataforma |
| POST | `/plataforma/seguridad/dos-factores/codigos` | `plataforma.dos-factores.codigos` | Equipo de la plataforma |
| POST | `/plataforma/seguridad/dos-factores/reiniciar` | `plataforma.dos-factores.reiniciar` | Equipo de la plataforma |

### P2. Equipo de la plataforma (2.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/equipo` | `plataforma.equipo.index` | Superadmin |
| POST | `/plataforma/equipo` | `plataforma.equipo.store` | Superadmin |
| GET | `/plataforma/equipo/crear` | `plataforma.equipo.create` | Superadmin |
| PUT | `/plataforma/equipo/{administrador}` | `plataforma.equipo.update` | Superadmin |
| PUT | `/plataforma/equipo/{administrador}/contrasena` | `plataforma.equipo.contrasena` | Superadmin |
| GET | `/plataforma/equipo/{administrador}/editar` | `plataforma.equipo.edit` | Superadmin |
| PATCH | `/plataforma/equipo/{administrador}/estado` | `plataforma.equipo.estado` | Superadmin |

### P3. Planes (2.7)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/planes` | `plataforma.planes.index` | Equipo de la plataforma |
| POST | `/plataforma/planes` | `plataforma.planes.store` | Superadmin |
| GET | `/plataforma/planes/crear` | `plataforma.planes.create` | Superadmin |
| PUT | `/plataforma/planes/{plan}` | `plataforma.planes.update` | Superadmin |
| GET | `/plataforma/planes/{plan}/editar` | `plataforma.planes.edit` | Superadmin |

### P4. Tiendas (2.4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/tiendas` | `plataforma.tiendas.index` | Equipo de la plataforma |
| POST | `/plataforma/tiendas` | `plataforma.tiendas.store` | Superadmin |
| GET | `/plataforma/tiendas/crear` | `plataforma.tiendas.create` | Superadmin |
| GET | `/plataforma/tiendas/{tienda}` | `plataforma.tiendas.show` | Equipo de la plataforma |
| POST | `/plataforma/tiendas/{tienda}/dos-factores` | `plataforma.tiendas.dos-factores` | Superadmin, soporte |
| PATCH | `/plataforma/tiendas/{tienda}/estado` | `plataforma.tiendas.estado` | Superadmin |
| POST | `/plataforma/tiendas/{tienda}/suscripcion` | `plataforma.tiendas.suscripcion` | Superadmin |
| PUT | `/plataforma/tiendas/{tienda}/usuarios/{usuario}/contrasena` | `plataforma.tiendas.usuarios.contrasena` | Superadmin |

### P5. Impersonación (2.5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/panel/impersonacion/finalizar` | `panel.impersonacion.finalizar` | Soporte dentro del panel |
| GET | `/plataforma/impersonaciones` | `plataforma.impersonaciones.index` | Equipo de la plataforma |
| POST | `/plataforma/tiendas/{tienda}/impersonar` | `plataforma.tiendas.impersonar` | Superadmin, soporte |

### P6. Bandeja de soporte (2.6)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/soporte` | `plataforma.soporte.index` | Equipo de la plataforma |
| GET | `/plataforma/soporte/{solicitud}` | `plataforma.soporte.show` | Equipo de la plataforma |
| PATCH | `/plataforma/soporte/{solicitud}` | `plataforma.soporte.update` | Superadmin, soporte |
| POST | `/plataforma/soporte/{solicitud}/mensajes` | `plataforma.soporte.responder` | Superadmin, soporte |

### P7. Comunicados (2.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/comunicados` | `plataforma.comunicados.index` | Superadmin |
| POST | `/plataforma/comunicados` | `plataforma.comunicados.store` | Superadmin |
| PATCH | `/plataforma/comunicados/{comunicado}/retirar` | `plataforma.comunicados.retirar` | Superadmin |

### P8. Finanzas (2.8)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/finanzas` | `plataforma.finanzas.index` | Superadmin |
| GET | `/plataforma/finanzas/cobros` | `plataforma.finanzas.cobros.index` | Superadmin |
| POST | `/plataforma/finanzas/cobros` | `plataforma.finanzas.cobros.store` | Superadmin |
| PATCH | `/plataforma/finanzas/cobros/{cobro}/anular` | `plataforma.finanzas.cobros.anular` | Superadmin |
| GET | `/plataforma/finanzas/gastos` | `plataforma.finanzas.gastos.index` | Superadmin |
| POST | `/plataforma/finanzas/gastos` | `plataforma.finanzas.gastos.store` | Superadmin |
| PUT | `/plataforma/finanzas/gastos/{gasto}` | `plataforma.finanzas.gastos.update` | Superadmin |
| DELETE | `/plataforma/finanzas/gastos/{gasto}` | `plataforma.finanzas.gastos.destroy` | Superadmin |
| GET | `/plataforma/finanzas/gastos/{gasto}/editar` | `plataforma.finanzas.gastos.edit` | Superadmin |
| GET | `/plataforma/finanzas/reporte` | `plataforma.finanzas.reporte` | Superadmin |
| GET | `/plataforma/finanzas/simulador` | `plataforma.finanzas.simulador` | Superadmin |

### P9. Tablero, estadísticas y bitácora (2.3, 2.8 y 2.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma` | `plataforma.inicio` | Equipo de la plataforma |
| GET | `/plataforma/auditoria` | `plataforma.auditoria.index` | Equipo de la plataforma |
| GET | `/plataforma/estadisticas` | `plataforma.estadisticas` | Superadmin |

### P10. Demostración (2.10)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/plataforma/demostracion/cargar` | `plataforma.demostracion.cargar` | Superadmin |
| PATCH | `/plataforma/demostracion/visibilidad` | `plataforma.demostracion.visibilidad` | Superadmin |

### P11. Campanita de la plataforma (2.10)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/notificaciones` | `plataforma.notificaciones.index` | Equipo de la plataforma |
| POST | `/plataforma/notificaciones/leer-todas` | `plataforma.notificaciones.leer-todas` | Equipo de la plataforma |
| GET | `/plataforma/notificaciones/recientes` | `plataforma.notificaciones.recientes` | Equipo de la plataforma |
| POST | `/plataforma/notificaciones/{notificacion}/abrir` | `plataforma.notificaciones.abrir` | Equipo de la plataforma |

### C1. Alta del comercio (3.1)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/registro` | `registro.create` | Público |
| POST | `/registro` | `registro.store` | Público |

### C2. Ingreso y seguridad del panel (3.2 y 3.14)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/contrasena/olvido` | `panel.contrasena.solicitar` | Equipo de la tienda |
| POST | `/panel/contrasena/olvido` | `panel.contrasena.enviar` | Equipo de la tienda |
| POST | `/panel/contrasena/restablecer` | `panel.contrasena.actualizar` | Equipo de la tienda |
| GET | `/panel/contrasena/restablecer/{token}` | `panel.contrasena.restablecer` | Equipo de la tienda |
| GET | `/panel/ingresar` | `panel.ingresar` | Equipo de la tienda |
| POST | `/panel/ingresar` | `panel.ingresar.store` | Equipo de la tienda |
| GET | `/panel/ingresar/verificacion` | `panel.desafio` | Equipo de la tienda |
| POST | `/panel/ingresar/verificacion` | `panel.desafio.store` | Equipo de la tienda |
| GET | `/panel/perfil` | `panel.perfil.edit` | Equipo de la tienda |
| PUT | `/panel/perfil/contrasena` | `panel.perfil.contrasena` | Equipo de la tienda |
| DELETE | `/panel/perfil/sesiones` | `panel.perfil.sesiones.destroy-otras` | Equipo de la tienda |
| DELETE | `/panel/perfil/sesiones/{sesion}` | `panel.perfil.sesiones.destroy` | Equipo de la tienda |
| POST | `/panel/salir` | `panel.salir` | Equipo de la tienda |
| GET | `/panel/seguridad/dos-factores` | `panel.dos-factores.edit` | Equipo de la tienda |
| POST | `/panel/seguridad/dos-factores` | `panel.dos-factores.store` | Equipo de la tienda |
| DELETE | `/panel/seguridad/dos-factores` | `panel.dos-factores.destroy` | Equipo de la tienda |
| POST | `/panel/seguridad/dos-factores/codigos` | `panel.dos-factores.codigos` | Equipo de la tienda |
| POST | `/panel/seguridad/dos-factores/reiniciar` | `panel.dos-factores.reiniciar` | Equipo de la tienda |

### C3. Tablero y recorrido de inicio (3.4 y 3.5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel` | `panel.inicio` | Equipo de la tienda |
| POST | `/panel/asistente/abrir` | `panel.asistente.abrir` | Dueño |
| POST | `/panel/asistente/categoria` | `panel.asistente.categoria` | Dueño |
| DELETE | `/panel/asistente/categoria/{categoria}` | `panel.asistente.categoria.quitar` | Dueño |
| POST | `/panel/asistente/cobro` | `panel.asistente.cobro` | Dueño |
| POST | `/panel/asistente/entrega` | `panel.asistente.entrega` | Dueño |
| POST | `/panel/asistente/estilo` | `panel.asistente.estilo` | Dueño |
| POST | `/panel/asistente/portada` | `panel.asistente.portada` | Dueño |
| POST | `/panel/asistente/producto` | `panel.asistente.producto` | Dueño |
| POST | `/panel/asistente/tienda` | `panel.asistente.tienda` | Dueño |
| GET | `/panel/asistente/{paso?}` | `panel.asistente.mostrar` | Dueño |

### C4. Mi tienda (3.6)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/tienda` | `panel.tienda.edit` | Dueño |
| PUT | `/panel/tienda` | `panel.tienda.update` | Dueño |
| PUT | `/panel/tienda/enlace` | `panel.tienda.enlace` | Dueño |
| POST | `/panel/tienda/ocultar` | `panel.tienda.ocultar` | Dueño |
| POST | `/panel/tienda/publicar` | `panel.tienda.publicar` | Dueño |
| PUT | `/panel/tienda/ubicaciones` | `panel.tienda.ubicaciones` | Dueño |

### C5. Catálogo (3.7)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/campos` | `panel.campos.index` | Equipo de la tienda |
| POST | `/panel/campos` | `panel.campos.store` | Dueño, admin |
| PUT | `/panel/campos/{campo}` | `panel.campos.update` | Dueño, admin |
| DELETE | `/panel/campos/{campo}` | `panel.campos.destroy` | Dueño, admin |
| GET | `/panel/categorias` | `panel.categorias.index` | Equipo de la tienda |
| POST | `/panel/categorias` | `panel.categorias.store` | Dueño, admin |
| PUT | `/panel/categorias/{categoria}` | `panel.categorias.update` | Dueño, admin |
| DELETE | `/panel/categorias/{categoria}` | `panel.categorias.destroy` | Dueño, admin |
| GET | `/panel/categorias/{categoria}/editar` | `panel.categorias.edit` | Dueño, admin |
| GET | `/panel/marcas` | `panel.marcas.index` | Equipo de la tienda |
| POST | `/panel/marcas` | `panel.marcas.store` | Dueño, admin |
| PUT | `/panel/marcas/{marca}` | `panel.marcas.update` | Dueño, admin |
| DELETE | `/panel/marcas/{marca}` | `panel.marcas.destroy` | Dueño, admin |
| GET | `/panel/marcas/{marca}/editar` | `panel.marcas.edit` | Dueño, admin |
| GET | `/panel/productos` | `panel.productos.index` | Equipo de la tienda |
| POST | `/panel/productos` | `panel.productos.store` | Dueño, admin |
| GET | `/panel/productos/crear` | `panel.productos.create` | Dueño, admin |
| PUT | `/panel/productos/{producto}` | `panel.productos.update` | Dueño, admin |
| DELETE | `/panel/productos/{producto}` | `panel.productos.destroy` | Dueño, admin |
| POST | `/panel/productos/{producto}/despublicar` | `panel.productos.despublicar` | Dueño, admin |
| GET | `/panel/productos/{producto}/editar` | `panel.productos.edit` | Dueño, admin |
| POST | `/panel/productos/{producto}/imagenes` | `panel.productos.imagenes.store` | Dueño, admin |
| DELETE | `/panel/productos/{producto}/imagenes/{imagen}` | `panel.productos.imagenes.destroy` | Dueño, admin |
| POST | `/panel/productos/{producto}/opciones` | `panel.productos.opciones.store` | Dueño, admin |
| DELETE | `/panel/productos/{producto}/opciones/{opcion}` | `panel.productos.opciones.destroy` | Dueño, admin |
| POST | `/panel/productos/{producto}/opciones/{opcion}/valores` | `panel.productos.opciones.valores` | Dueño, admin |
| POST | `/panel/productos/{producto}/publicar` | `panel.productos.publicar` | Dueño, admin |
| PUT | `/panel/productos/{producto}/variantes` | `panel.productos.variantes.actualizar` | Dueño, admin |
| POST | `/panel/productos/{producto}/variantes/generar` | `panel.productos.variantes.generar` | Dueño, admin |
| DELETE | `/panel/productos/{producto}/variantes/{variante}` | `panel.productos.variantes.destroy` | Dueño, admin |

### C6. Editor, menú y páginas (3.8)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/apariencia` | `panel.apariencia.edit` | Dueño |
| PUT | `/panel/apariencia` | `panel.apariencia.update` | Dueño |
| GET | `/panel/editor` | `panel.editor.edit` | Dueño |
| PUT | `/panel/editor` | `panel.editor.update` | Dueño |
| POST | `/panel/editor/imagenes` | `panel.editor.imagenes` | Dueño |
| POST | `/panel/editor/logo` | `panel.editor.logo` | Dueño |
| POST | `/panel/editor/logo/sin-fondo` | `panel.editor.logo-sin-fondo` | Dueño |
| POST | `/panel/editor/vista-previa` | `panel.editor.vista-previa` | Dueño |
| GET | `/panel/menu` | `panel.menu.edit` | Dueño |
| PUT | `/panel/menu` | `panel.menu.update` | Dueño |
| GET | `/panel/paginas` | `panel.paginas.index` | Equipo de la tienda |
| POST | `/panel/paginas` | `panel.paginas.store` | Dueño, admin |
| GET | `/panel/paginas/crear` | `panel.paginas.create` | Dueño, admin |
| POST | `/panel/paginas/vista-previa` | `panel.paginas.vista-previa` | Dueño, admin |
| PUT | `/panel/paginas/{pagina}` | `panel.paginas.update` | Dueño, admin |
| DELETE | `/panel/paginas/{pagina}` | `panel.paginas.destroy` | Dueño, admin |
| GET | `/panel/paginas/{pagina}/editar` | `panel.paginas.edit` | Dueño, admin |
| GET | `/panel/paginas/{pagina}/secciones` | `panel.paginas.secciones.edit` | Dueño, admin |
| PUT | `/panel/paginas/{pagina}/secciones` | `panel.paginas.secciones.update` | Dueño, admin |
| POST | `/panel/paginas/{pagina}/secciones/imagenes` | `panel.paginas.secciones.imagenes` | Dueño, admin |
| POST | `/panel/paginas/{pagina}/secciones/vista-previa` | `panel.paginas.secciones.vista-previa` | Dueño, admin |

### C7. Envíos y cupones (3.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/cupones` | `panel.cupones.index` | Equipo de la tienda |
| POST | `/panel/cupones` | `panel.cupones.store` | Dueño, admin |
| GET | `/panel/cupones/crear` | `panel.cupones.create` | Dueño, admin |
| PUT | `/panel/cupones/{cupon}` | `panel.cupones.update` | Dueño, admin |
| GET | `/panel/cupones/{cupon}/editar` | `panel.cupones.edit` | Dueño, admin |
| GET | `/panel/envios` | `panel.envios.index` | Equipo de la tienda |
| POST | `/panel/envios/puntos` | `panel.puntos-retiro.store` | Dueño, admin |
| GET | `/panel/envios/puntos/crear` | `panel.puntos-retiro.create` | Dueño, admin |
| PUT | `/panel/envios/puntos/{punto}` | `panel.puntos-retiro.update` | Dueño, admin |
| GET | `/panel/envios/puntos/{punto}/editar` | `panel.puntos-retiro.edit` | Dueño, admin |
| POST | `/panel/envios/tarifas` | `panel.tarifas.store` | Dueño, admin |
| PUT | `/panel/envios/tarifas/{tarifa}` | `panel.tarifas.update` | Dueño, admin |
| GET | `/panel/envios/tarifas/{tarifa}/editar` | `panel.tarifas.edit` | Dueño, admin |

### C8. Cobros (3.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/pagos` | `panel.pagos.edit` | Dueño |
| PUT | `/panel/pagos/credenciales` | `panel.pagos.credenciales` | Dueño |
| PUT | `/panel/pagos/metodos` | `panel.pagos.metodos` | Dueño |

### C9. Pedidos y comprobantes (3.10)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/pedidos` | `panel.pedidos.index` | Equipo de la tienda |
| GET | `/panel/pedidos/hojas` | `panel.pedidos.hojas` | Equipo de la tienda |
| GET | `/panel/pedidos/{pedido}` | `panel.pedidos.show` | Equipo de la tienda |
| GET | `/panel/pedidos/{pedido}/comprobantes/{comprobante}/imagen/{ancho}` | `panel.comprobantes.imagen` | Equipo de la tienda |
| POST | `/panel/pedidos/{pedido}/comprobantes/{comprobante}/rechazar` | `panel.comprobantes.rechazar` | Dueño, admin |
| POST | `/panel/pedidos/{pedido}/comprobantes/{comprobante}/validar` | `panel.comprobantes.validar` | Dueño, admin |
| PATCH | `/panel/pedidos/{pedido}/estado` | `panel.pedidos.estado` | Dueño, admin |
| GET | `/panel/pedidos/{pedido}/hoja` | `panel.pedidos.hoja` | Equipo de la tienda |

### C10. Facturas (3.11)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/documentos` | `panel.documentos.index` | Equipo de la tienda |
| GET | `/panel/documentos/{documento}/pdf` | `panel.documentos.pdf` | Equipo de la tienda |
| POST | `/panel/documentos/{documento}/reintentar` | `panel.documentos.reintentar` | Dueño, admin |
| GET | `/panel/documentos/{documento}/xml` | `panel.documentos.xml` | Equipo de la tienda |

### C11. Devoluciones (3.11)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/devoluciones` | `panel.devoluciones.index` | Equipo de la tienda |
| POST | `/panel/devoluciones/{devolucion}/aprobar` | `panel.devoluciones.aprobar` | Dueño, admin |
| POST | `/panel/devoluciones/{devolucion}/rechazar` | `panel.devoluciones.rechazar` | Dueño, admin |
| POST | `/panel/devoluciones/{devolucion}/reembolso` | `panel.devoluciones.reembolso` | Dueño, admin |
| POST | `/panel/pedidos/{pedido}/devoluciones` | `panel.devoluciones.store` | Dueño, admin |

### C12. Clientes y reseñas (3.11)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/clientes` | `panel.clientes.index` | Equipo de la tienda |
| GET | `/panel/clientes/{cliente}` | `panel.clientes.show` | Equipo de la tienda |
| GET | `/panel/resenas` | `panel.resenas.index` | Equipo de la tienda |
| POST | `/panel/resenas/{resena}/aprobar` | `panel.resenas.aprobar` | Dueño, admin |
| POST | `/panel/resenas/{resena}/rechazar` | `panel.resenas.rechazar` | Dueño, admin |
| POST | `/panel/resenas/{resena}/responder` | `panel.resenas.responder` | Dueño, admin |

### C13. Campañas (3.12)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/campanas` | `panel.campanas.index` | Equipo de la tienda |
| POST | `/panel/campanas` | `panel.campanas.store` | Dueño, admin |
| GET | `/panel/campanas/crear` | `panel.campanas.create` | Dueño, admin |
| GET | `/panel/campanas/{campana}` | `panel.campanas.show` | Equipo de la tienda |
| PUT | `/panel/campanas/{campana}` | `panel.campanas.update` | Dueño, admin |
| GET | `/panel/campanas/{campana}/editar` | `panel.campanas.edit` | Dueño, admin |
| POST | `/panel/campanas/{campana}/enviar` | `panel.campanas.enviar` | Dueño, admin |
| POST | `/panel/campanas/{campana}/prueba` | `panel.campanas.prueba` | Dueño, admin |

### C14. Estadísticas (3.13)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/estadisticas` | `panel.estadisticas` | Dueño, admin |

### C15. Campanita del panel (3.14)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/notificaciones` | `panel.notificaciones.index` | Equipo de la tienda |
| POST | `/panel/notificaciones/leer-todas` | `panel.notificaciones.leer-todas` | Equipo de la tienda |
| GET | `/panel/notificaciones/recientes` | `panel.notificaciones.recientes` | Equipo de la tienda |
| POST | `/panel/notificaciones/{notificacion}/abrir` | `panel.notificaciones.abrir` | Equipo de la tienda |

### C16. Soporte y quejas del panel (3.14)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/soporte` | `panel.soporte.index` | Equipo de la tienda |
| POST | `/panel/soporte` | `panel.soporte.store` | Dueño, admin |
| GET | `/panel/soporte/nueva` | `panel.soporte.create` | Dueño, admin |
| GET | `/panel/soporte/{solicitud}` | `panel.soporte.show` | Equipo de la tienda |
| POST | `/panel/soporte/{solicitud}/mensajes` | `panel.soporte.responder` | Dueño, admin |

### C17. Equipo de la tienda (3.14)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/usuarios` | `panel.usuarios.index` | Dueño |
| POST | `/panel/usuarios` | `panel.usuarios.store` | Dueño |
| GET | `/panel/usuarios/crear` | `panel.usuarios.create` | Dueño |
| PUT | `/panel/usuarios/{usuario}` | `panel.usuarios.update` | Dueño |
| GET | `/panel/usuarios/{usuario}/editar` | `panel.usuarios.edit` | Dueño |

### V1. Portal y directorio (4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/` | `inicio` | Público |
| GET | `/tiendas` | `directorio` | Público |

### V2. Navegar la vitrina (4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}` | `vitrina.portada` | Visitante |
| GET | `/tienda/{tienda}/buscar` | `vitrina.buscar` | Visitante |
| GET | `/tienda/{tienda}/categoria/{categoria}` | `vitrina.categoria` | Visitante |
| GET | `/tienda/{tienda}/marca/{marca}` | `vitrina.marca` | Visitante |
| GET | `/tienda/{tienda}/paginas/{pagina}` | `vitrina.pagina` | Visitante |
| GET | `/tienda/{tienda}/producto/{producto}` | `vitrina.producto` | Visitante |
| GET | `/tienda/{tienda}/productos` | `vitrina.catalogo` | Visitante |
| GET | `/tienda/{tienda}/ubicaciones` | `vitrina.ubicaciones` | Visitante |

### V3. Carrito (4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/carrito` | `vitrina.carrito.show` | Visitante |
| POST | `/tienda/{tienda}/carrito/items` | `vitrina.carrito.agregar` | Visitante |
| PATCH | `/tienda/{tienda}/carrito/items/{item}` | `vitrina.carrito.actualizar` | Visitante |
| DELETE | `/tienda/{tienda}/carrito/items/{item}` | `vitrina.carrito.quitar` | Visitante |

### V4. Quejas y sugerencias (4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/tienda/{tienda}/quejas` | `vitrina.quejas.store` | Visitante o comprador |
| GET | `/tienda/{tienda}/quejas/nueva` | `vitrina.quejas.create` | Visitante o comprador |
| GET | `/tienda/{tienda}/quejas/{solicitud}` | `vitrina.quejas.show` | Visitante o comprador |
| POST | `/tienda/{tienda}/quejas/{solicitud}/mensajes` | `vitrina.quejas.responder` | Visitante o comprador |

### V5. Catálogo para canales (4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/feed.xml` | `vitrina.feed` | Google Merchant y otros canales |

### B1. Cuenta del comprador (5.1)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/cuenta/google/retorno` | `cuenta.google.retorno` | Comprador (vuelta de Google) |
| GET | `/tienda/{tienda}/cuenta` | `vitrina.cuenta.show` | Comprador |
| PUT | `/tienda/{tienda}/cuenta/avisos` | `vitrina.cuenta.avisos` | Comprador |
| POST | `/tienda/{tienda}/cuenta/confirmacion` | `vitrina.cuenta.confirmacion` | Comprador |
| GET | `/tienda/{tienda}/cuenta/contrasena/{cliente}/{huella}` | `vitrina.cuenta.contrasena` | Comprador |
| POST | `/tienda/{tienda}/cuenta/contrasena/{cliente}/{huella}` | `vitrina.cuenta.contrasena.store` | Comprador |
| PUT | `/tienda/{tienda}/cuenta/datos` | `vitrina.cuenta.datos` | Comprador |
| POST | `/tienda/{tienda}/cuenta/direcciones` | `vitrina.cuenta.direcciones.store` | Comprador |
| PUT | `/tienda/{tienda}/cuenta/direcciones/{direccion}` | `vitrina.cuenta.direcciones.update` | Comprador |
| DELETE | `/tienda/{tienda}/cuenta/direcciones/{direccion}` | `vitrina.cuenta.direcciones.destroy` | Comprador |
| GET | `/tienda/{tienda}/cuenta/google` | `vitrina.cuenta.google` | Comprador |
| GET | `/tienda/{tienda}/cuenta/google/completar` | `vitrina.cuenta.google.completar` | Comprador |
| GET | `/tienda/{tienda}/cuenta/ingresar` | `vitrina.cuenta.ingresar` | Comprador |
| POST | `/tienda/{tienda}/cuenta/ingresar` | `vitrina.cuenta.ingresar.store` | Comprador |
| GET | `/tienda/{tienda}/cuenta/recuperar` | `vitrina.cuenta.recuperar` | Comprador |
| POST | `/tienda/{tienda}/cuenta/recuperar` | `vitrina.cuenta.recuperar.store` | Comprador |
| GET | `/tienda/{tienda}/cuenta/registro` | `vitrina.cuenta.registro` | Comprador |
| POST | `/tienda/{tienda}/cuenta/registro` | `vitrina.cuenta.registro.store` | Comprador |
| POST | `/tienda/{tienda}/cuenta/salir` | `vitrina.cuenta.salir` | Comprador |
| PUT | `/tienda/{tienda}/cuenta/seguridad` | `vitrina.cuenta.seguridad` | Comprador |
| DELETE | `/tienda/{tienda}/cuenta` | `vitrina.cuenta.cerrar` | Comprador |
| GET | `/tienda/{tienda}/cuenta/verificar/{cliente}/{huella}` | `vitrina.cuenta.verificar` | Comprador |

### B2. Checkout (5.2)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/checkout` | `vitrina.checkout.show` | Comprador con cuenta |
| POST | `/tienda/{tienda}/checkout` | `vitrina.checkout.store` | Comprador con cuenta |
| GET | `/tienda/{tienda}/checkout/cotizacion` | `vitrina.checkout.cotizar` | Comprador con cuenta |
| GET | `/tienda/{tienda}/checkout/nit` | `vitrina.checkout.nit` | Comprador con cuenta |

### B3. Pago (5.3)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/pasarela-simulada/{referencia}` | `pasarela-simulada.show` | Comprador (solo con el simulador) |
| POST | `/pasarela-simulada/{referencia}` | `pasarela-simulada.resolver` | Comprador (solo con el simulador) |
| GET | `/tienda/{tienda}/pedidos/{numero}/pagar` | `vitrina.pedido.pagar` | Comprador (enlace firmado) |
| POST | `/webhooks/{proveedor}/{token}` | `webhooks.pasarela` | Pasarela de pago (firma HMAC) |

### B4. Después de comprar (5.4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/pedidos/{numero}` | `vitrina.pedido.show` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/pedidos/{numero}/comprobante` | `vitrina.pedido.comprobante` | Comprador (enlace firmado) |
| GET | `/tienda/{tienda}/pedidos/{numero}/factura` | `vitrina.pedido.factura` | Comprador (enlace firmado) |
| GET | `/tienda/{tienda}/pedidos/{numero}/notas/{documento}` | `vitrina.pedido.nota` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/pedidos/{numero}/resenas` | `vitrina.pedido.resena` | Comprador (enlace firmado) |

### B5. Promociones (5.5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/promociones/baja/{cliente}` | `vitrina.promociones.baja` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/promociones/baja/{cliente}` | `(sin nombre) confirmar baja de promociones` | Comprador (enlace firmado) |

---

## Anexo B. Huecos encontrados

Al recorrer el flujo contra el código aparecieron estos puntos donde un paso no tiene proceso o a
alguien no le llega el aviso. Al 05/12/2026 están corregidos todos; el 7 quedó a medias a propósito (se
encuentran, pero retirar sigue siendo manual).

| # | Hueco | Qué pasaba | Propuesta | Estado |
| --- | --- | --- | --- | --- |
| 1 | **El comprador no tiene cómo pedir una devolución desde su pedido**, aunque el correo «Pedido entregado» dice que sí | Tiene que ir a «Quejas y sugerencias» (al pie) con su número de pedido, o escribir por WhatsApp | Botón «Pedir una devolución» en el pedido entregado que abra una queja ya ligada al pedido; o corregir el texto del correo | Corregido: botón en el pedido entregado (`2559082`) |
| 2 | **La tienda no se entera de las quejas de sus compradores** | La queja avisa solo al equipo de soporte de la plataforma; la tienda la ve si entra a Soporte | Campanita a dueño y administradores cuando llega una queja de su tienda | Corregido: campanita a dueño y administradores (`8c5614c`) |
| 3 | **El comprador no se entera de que le respondieron su queja** | No hay correo; tiene que volver al enlace que debió guardar | Correo con el enlace firmado al crear la queja y en cada respuesta | Corregido: correo al presentarla con cuenta y en cada respuesta (`8c5614c`) |
| 4 | **El comprador no se entera de que su pedido se canceló** (por la tienda o vencido a 60 min / 48 h) | Ningún correo; lo ve solo si abre su pedido | Correo «Pedido cancelado», con el motivo y, si pagó, que el reembolso va por cuenta de la tienda | Corregido (`5898abd`) |
| 5 | **El comprador no se entera de que su comprobante fue rechazado** | Lo ve solo si abre su pedido | Correo con el motivo y el enlace para subir otro | Corregido (`5898abd`) |
| 6 | **El empleado no puede mover pedidos** | Solo consultaba: no podía marcar «En preparación» ni «En camino» | Confirmar si es lo deseado o dejarle despachar (preparación, en camino, listo, entregado) sin cancelar ni tocar dinero | Corregido: despacha sin cancelar ni cobrar |
| 7 | **Una tienda que se queda en borrador para siempre no tiene salida** | `tiendas:retirar` solo toma suspendidas (pasó con `huerto-atitlan`) | Suspenderlas a mano con motivo, o que el comando tome borradores sin actividad en N días | Se encuentran con `tiendas:retirar --borradores-inactivos=N`, que solo lista; retirarlas sigue siendo manual (suspender con motivo y retirar) |
| 8 | **El comprador no puede cerrar su cuenta** | Solo puede darse de baja de promociones | «Cerrar mi cuenta» con baja lógica y datos anonimizados, conservando los pedidos y facturas | Corregido: «Cerrar mi cuenta» borra sus datos y conserva pedidos y facturas (opción a del usuario) |
| 9 | **Cambiar o renovar el plan no tiene botón propio** | El aviso «Su plan vence pronto… Renuévelo» no trae botón; «Pedir un cambio de plan» (en Datos de productos) lleva a Soporte. La plataforma cambia la suscripción y registra el cobro a mano | Que el aviso de vencimiento lleve a «Pedir ayuda» con el tema ya elegido; el cobro sigue manual mientras no haya pago en línea de suscripciones | Corregido: «Renovar mi plan» en el aviso; Soporte funciona en solo lectura (`fb7f8f7`) |
| 10 | **Una queja respondida por la tienda vuelve a «abierta»** | El estado «esperando respuesta» solo lo pone la plataforma | Que la respuesta de la tienda a una queja de comprador también la deje esperando respuesta | Corregido (`8c5614c`) |
