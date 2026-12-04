# Flujo completo de Chapishopy

Este documento recorre la aplicación de punta a punta, rol por rol: qué hace cada persona, en qué
orden, qué pasa por detrás (correos, avisos, tareas automáticas) y cómo cambia el estado de cada
cosa. Al final, el **anexo A** asigna cada una de las 273 rutas de la aplicación a un paso de este
flujo, para que no quede ninguna pantalla ni acción sin explicar, y el **anexo B** lista los huecos
encontrados al revisarlo: lugares donde a alguien no le llega un aviso o no tiene un camino.

Revisado contra el código al **04/12/2026** (`main`). El manual de usuario
(`docs/manual-de-usuario.md`) explica cada pantalla con más detalle; este documento explica cómo
encajan.

**Cómo leer las referencias.** Cada paso lleva un código entre corchetes (por ejemplo **[C9]**) que
es el mismo del anexo A. `P` = plataforma, `C` = comercio, `V` = visitante, `B` = comprador.

---

## Índice

1. [Mapa general](#1-mapa-general)
2. [Quién puede qué](#2-quién-puede-qué)
3. [Dueño de la plataforma y su equipo](#3-dueño-de-la-plataforma-y-su-equipo)
4. [Comercio: dueño, administrador y empleado](#4-comercio-dueño-administrador-y-empleado)
5. [Visitante](#5-visitante)
6. [Comprador](#6-comprador)
7. [Procesos que corren solos](#7-procesos-que-corren-solos)
8. [Ciclos de vida (estados)](#8-ciclos-de-vida-estados)
9. [Recorridos de punta a punta](#9-recorridos-de-punta-a-punta)
- [Anexo A. Las 273 rutas, cada una en su paso](#anexo-a-las-273-rutas-cada-una-en-su-paso)
- [Anexo B. Huecos encontrados](#anexo-b-huecos-encontrados)

---

## 1. Mapa general

Una sola aplicación con cuatro frentes. Cada uno tiene su propia entrada y su propio inicio de
sesión. Una cuenta de un frente no sirve en otro.

```mermaid
flowchart LR
    subgraph Publico["Público (sin cuenta)"]
        I["/ Portal de Chapishopy"]
        D["/tiendas Directorio"]
        R["/registro Abrir una tienda"]
        V["/tienda/{tienda} Vitrina de cada comercio"]
    end
    subgraph Comprador["Comprador (guard cliente, una cuenta por tienda)"]
        CU["/tienda/{tienda}/cuenta"]
        CO["/tienda/{tienda}/checkout"]
        PE["/tienda/{tienda}/pedidos/{n} (enlace firmado)"]
    end
    subgraph Comercio["Comercio (guard web)"]
        PA["/panel"]
    end
    subgraph Plataforma["Plataforma (guard plataforma)"]
        PL["/plataforma"]
    end
    I --> D --> V
    I --> R --> PA
    V --> CU --> CO --> PE
    PL -- "impersonación con motivo, 30 min" --> PA
    PASA["Pasarela de pago"] -- "webhook firmado" --> PE
```

| Frente | Quién | Entrada | Se identifica con |
| --- | --- | --- | --- |
| Portal y directorio | Cualquiera | `/`, `/tiendas` | Nada |
| Vitrina | Visitante | `/tienda/{tienda}` | Nada; el carrito se guarda en una cookie |
| Cuenta del comprador | Comprador | `/tienda/{tienda}/cuenta` | Correo y contraseña, o Google. La cuenta es **de esa tienda** |
| Panel | Dueño, administrador, empleado | `/panel` | Correo, contraseña y doble factor (obligatorio para el dueño) |
| Plataforma | Superadministrador, soporte, monitoreo | `/plataforma` | Correo, contraseña y doble factor (siempre) |

Lo que separa a una tienda de otra es `tienda_id`: en el panel sale del usuario que inició sesión, en
la vitrina sale de la dirección. El equipo de la plataforma **no** ve datos de una tienda sin entrar
como soporte (impersonación), y eso queda registrado.

---

## 2. Quién puede qué

### 2.1 Equipo de la plataforma

| Puede | Superadministrador | Soporte | Monitoreo |
| --- | :-: | :-: | :-: |
| Ver tablero, tiendas, planes, bitácora, impersonaciones, bandeja de soporte | ✔ | ✔ | ✔ |
| Crear tiendas, suspender o reactivar, cambiar plan y suscripción, rescatar cuentas | ✔ | | |
| Cargar y mostrar las tiendas de demostración | ✔ | | |
| Entrar a una tienda como soporte (impersonar) | ✔ | ✔ | |
| Responder, asignar y cerrar solicitudes y quejas; reiniciar el doble factor de un dueño | ✔ | ✔ | |
| Crear y editar planes | ✔ | | |
| Comunicados a todas las tiendas | ✔ | | |
| Finanzas (balance, cobros, gastos, simulador, reporte) y estadísticas sumadas | ✔ | | |
| Equipo de la plataforma (altas, roles, desactivar, contraseña temporal) | ✔ | | |

Los permisos viven en un solo lugar (`RolPlataforma::puede`). Siempre queda al menos un
superadministrador activo y nadie cambia su propio rol.

### 2.2 Equipo del comercio

| Puede | Dueño | Administrador | Empleado |
| --- | :-: | :-: | :-: |
| Ver pedidos, clientes, productos, facturas, devoluciones, reseñas, soporte | ✔ | ✔ | ✔ (solo ver) |
| Catálogo: categorías, marcas, datos de productos, productos, variantes, fotos | ✔ | ✔ | |
| Páginas secundarias, envíos, puntos de retiro, cupones | ✔ | ✔ | |
| Mover pedidos de estado, validar comprobantes, registrar devoluciones y reembolsos | ✔ | ✔ | |
| Reintentar una factura con error | ✔ | ✔ | |
| Aprobar, rechazar o responder reseñas | ✔ | ✔ | |
| Campañas por correo (según el plan) | ✔ | ✔ | |
| Estadísticas | ✔ | ✔ | |
| Abrir solicitudes de soporte y responder quejas | ✔ | ✔ | |
| Recorrido de inicio, **Mi tienda** (datos, enlace, ubicaciones, abrir u ocultar) | ✔ | | |
| Editor de la tienda (secciones, estilo, logo, menú, pie, ficha) | ✔ | | |
| Cobros (métodos y credenciales de la pasarela) | ✔ | | |
| Usuarios (invitar, cambiar rol, desactivar) | ✔ | | |
| Su propia seguridad: contraseña, doble factor, sesiones | ✔ | ✔ | ✔ |

Hay un solo dueño por tienda. El dueño asigna los roles de administrador y empleado. El número de
empleados lo limita el plan.

Cada permiso se comprueba **dos veces**: el ámbito de tienda filtra los datos (nunca se ve lo de otra
tienda) y la policy decide la acción. Además, el **desbloqueo por pasos** (4.3) cierra secciones
enteras mientras la tienda se pone en marcha.

---

## 3. Dueño de la plataforma y su equipo

### 3.1 Ingreso y seguridad [P1]

```mermaid
flowchart TD
    A["/plataforma/ingresar: correo y contraseña"] -->|"con límite de intentos por minuto"| B{"¿Tiene doble factor?"}
    B -- "No (primera vez)" --> C["Seguridad: escanear QR y guardar códigos de recuperación"]
    B -- "Sí" --> D["/plataforma/ingresar/verificacion: código de la app o de recuperación"]
    C --> E["Tablero de la plataforma"]
    D --> E
    A -. "¿Olvidó su contraseña?" .-> F["Correo con enlace (60 min)"] --> G["Nueva contraseña"] --> A
```

- Cada inicio de sesión, bueno o fallido, queda en la bitácora.
- En **Seguridad** ve sus sesiones (navegador, IP, última actividad), cierra una o todas las demás,
  regenera los códigos de recuperación y cambia la contraseña. Cambiarla cierra las demás sesiones
  y le llega un aviso por correo.
- Si un superadministrador **desactiva** a un miembro, este pierde el acceso en la siguiente
  petición, aunque tenga la sesión abierta.

### 3.2 Tablero, campanita y bitácora [P9, P11]

- **Tablero** (`/plataforma`): resumen de tiendas, suscripciones y solicitudes.
- **Campanita**: avisa de **tiendas nuevas** (a quien maneja tiendas) y de **solicitudes de soporte**
  nuevas o con respuesta (a quien la tiene asignada o, si nadie, a todo soporte).
- **Bitácora** (`/plataforma/auditoria`): inicios de sesión, accesos denegados, cambios de estado de
  tiendas, suscripciones, pedidos y documentos fiscales, credenciales, cobros, gastos, comunicados,
  campañas y toda acción hecha como soporte, con el nombre del administrador real. Nunca guarda
  contraseñas, tokens, firmas ni datos de tarjeta.
- **Impersonaciones** (`/plataforma/impersonaciones`): quién entró a qué tienda, cuándo, con qué
  motivo y cómo terminó (la cerró, caducó, cerró su sesión de plataforma o dejó de ser válida).
- **Estadísticas** (solo superadministrador): las cifras de todas las tiendas **sumadas**. Nunca una
  tienda por separado.

### 3.3 Equipo de la plataforma [P2]

1. **Equipo → Agregar**: nombre, correo, rol y una contraseña temporal.
2. La persona entra, activa su doble factor y cambia la contraseña.
3. **Editar** cambia el nombre o el rol; **Desactivar** le quita el acceso al instante;
   **Contraseña temporal** se la reinicia si la olvidó.

### 3.4 Planes [P3]

- Cada plan tiene precio, límites (productos, variantes, imágenes, empleados, campañas al mes) y las
  **funciones** de la vitrina que incluye: tipografías extra, todas las secciones de portada,
  WhatsApp y redes, quitar «Creado con Chapishopy», enlace propio y campañas por correo.
- Lo que un plan no incluye **se guarda pero no se muestra**: si la tienda sube de plan, aparece sin
  rehacer nada.
- El registro público entra al plan de `PLATAFORMA_PLAN_REGISTRO` (hoy **gratis**).

### 3.5 Tiendas [P4]

```mermaid
flowchart TD
    subgraph Alta
        A1["Registro público /registro"] --> T["Tienda en BORRADOR, plan gratis activo"]
        A2["Plataforma → Tiendas → Crear: plan y datos del dueño"] --> T2["Tienda en BORRADOR; plan de pago en PRUEBA 14 días"]
        T2 --> INV["Correo de invitación al dueño: definir contraseña"]
    end
    T --> AV["Campanita a la plataforma: tienda nueva"]
    T2 --> AV
```

Desde la ficha de cada tienda:

- **Ver** su estado, plan, suscripción (con su historial), dueño y equipo.
- **Suspender / reactivar** con motivo. Suspendida: la vitrina muestra una página de aviso y el panel
  queda en solo lectura.
- **Cambiar plan y suscripción** con motivo. Cada cambio es una fila nueva; la anterior queda como
  historial.
- **Reiniciar doble factor** del dueño (soporte, con motivo), cuando perdió el teléfono **y** los
  códigos. Antes se verifica su identidad por otro medio.
- **Rescatar una cuenta** (superadministrador): contraseña temporal con motivo de 20 caracteres o
  más. También reinicia su doble factor. Al entrar, la persona solo puede cambiarla. Le llega un
  correo de aviso que **nunca** lleva la contraseña: se le dice por otro medio.
- **Entrar como soporte**: ver 3.6.

**Retiro de tiendas.** `php artisan tiendas:retirar --suspendidas --confirmar` (a mano, en el
servidor) da de baja lógica a las suspendidas. Una tienda que se quedó en borrador no la toma: hay
que suspenderla antes (anexo B).

### 3.6 Soporte e impersonación [P5, P6]

```mermaid
sequenceDiagram
    actor S as Soporte
    participant PL as Plataforma
    participant PA as Panel de la tienda
    participant B as Bitácora
    S->>PL: Tienda → Entrar como soporte (motivo obligatorio)
    PL->>B: impersonación iniciada
    PL->>PA: abre el panel como el dueño, con barra visible
    loop cada petición (máx. 30 min)
        S->>PA: opera (pedidos, catálogo, editor…)
        PA->>B: acción bajo impersonación + administrador real
    end
    Note over PA: Bloqueado: contraseña, doble factor y credenciales de pago
    S->>PA: Terminar soporte (o caduca a los 30 min)
    PA->>B: impersonación finalizada / caducada
```

- Soporte puede escribir aunque la tienda esté suspendida, para ayudar a resolverlo.
- La **bandeja de soporte** (`/plataforma/soporte`) junta lo que abren los comercios desde su panel y
  las quejas que dejan los compradores en las vitrinas, de todas las tiendas. Se filtra, se asigna,
  se pone prioridad (baja, normal, alta, urgente) y estado (abierta, en proceso, esperando
  respuesta, resuelta, cerrada), se responde y se dejan **notas internas** que solo ve el equipo.
- Responder a un comercio le pone campanita a quien la abrió (o al dueño, si esa persona ya no está).

### 3.7 Comunicados [P7]

Superadministrador: un aviso (información, aviso o mantenimiento) con vigencia, que aparece arriba
del panel de **todas** las tiendas mientras esté vigente. **Retirar** lo quita antes de tiempo.

### 3.8 Finanzas [P8]

Solo superadministrador, incluso para ver.

```mermaid
flowchart LR
    SUS["Suscripción de pago de una tienda"] --> PAGO["La tienda paga (transferencia, depósito, tarjeta o efectivo) fuera de la app"]
    PAGO --> COB["Finanzas → Cobros: registrar monto, fecha, método y referencia"]
    COB --> BAL["Balance del mes"]
    GAS["Finanzas → Gastos: servidor, dominio, correo, FEL… (Q o US$ con tipo de cambio fijo)"] --> BAL
    BAL --> REP["Reporte PDF del mes"]
    SIM["Diagnóstico de ofertas: ¿conviene este descuento?"] -.-> |"no guarda nada"| BAL
```

- Un cobro equivocado **no se borra**: se anula con motivo. Un gasto que cambia de precio se cierra
  con fecha de fin y se registra uno nuevo.
- El balance muestra el **ingreso proyectado** de las suscripciones de pago activas y cuántas tiendas
  hay en prueba.

### 3.9 Tiendas de demostración [P10]

Botón flotante **Demostración** (superadministrador): **Cargar** crea una vez tres tiendas de ejemplo
(armería, ropa, tecnología) en segundo plano, con catálogo, clientes, pedidos y reseñas. Nacen
ocultas: **Mostrar en el directorio** las publica y **Ocultar** las retira. **Entrar como dueño**
abre su panel como soporte **en otra pestaña**. No cuentan en finanzas ni en estadísticas (salvo que
se pida sumarlas).

### 3.10 Rutina sugerida del equipo de la plataforma

| Cuándo | Quién | Qué |
| --- | --- | --- |
| Cada día | Soporte | Bandeja de soporte: asignarse lo nuevo, responder, cerrar lo resuelto |
| Cada día | Superadministrador | Campanita (tiendas nuevas); bitácora de accesos denegados y webhooks rechazados |
| Al entrar dinero | Superadministrador | Registrar el cobro y, si corresponde, extender la suscripción |
| Cada mes | Superadministrador | Registrar gastos, revisar el balance y bajar el reporte PDF |
| Cada semana | Superadministrador | Copia del respaldo de la VM a la laptop (`docs/despliegue.md`) |
| Cuando haga falta | Superadministrador | Suspender tiendas que no pagan y, más tarde, retirarlas |

---

## 4. Comercio: dueño, administrador y empleado

### 4.1 Alta [C1]

Hay dos caminos y los dos terminan en el mismo panel:

| | Registro público | Creada por la plataforma |
| --- | --- | --- |
| Dónde | `/registro` | Plataforma → Tiendas → Crear |
| Quién elige la contraseña | El dueño, en el formulario | El dueño, con el enlace de invitación que le llega por correo |
| Plan | Gratis, activo sin fecha de fin | El que se elija; si es de pago, **prueba de 14 días** |
| Estado de la tienda | Borrador | Borrador |

El dueño elige el nombre de la tienda (de ahí sale su enlace `/tienda/mi-tienda`), **qué vende**
(rubro) y sus datos. La plataforma recibe una campanita.

### 4.2 Ingreso y seguridad [C2]

```mermaid
flowchart TD
    A["/panel/ingresar"] --> B{"¿Doble factor activo?"}
    B -- "Sí" --> C["/panel/ingresar/verificacion"]
    B -- "No y es dueño" --> D["Debe activarlo antes de usar el panel"]
    B -- "No y es admin o empleado" --> E
    C --> X{"¿Contraseña temporal de un rescate?"}
    D --> X
    X -- "Sí" --> F["Solo puede cambiarla en Seguridad"]
    X -- "No" --> E{"¿Tienda abierta?"}
    F --> E
    E -- "No" --> G["Recorrido de inicio (dueño) o tablero con candados"]
    E -- "Sí" --> H["Tablero"]
```

- **¿Olvidó su contraseña?** manda un enlace por correo. Si no llega, la plataforma la rescata (3.5).
- **Seguridad**: contraseña, doble factor (activar, desactivar si no es dueño, regenerar códigos,
  reiniciar) y sesiones abiertas, con **cerrar** una o todas las demás.
- Durante una sesión de soporte, esta pantalla está bloqueada para el administrador de la
  plataforma.

### 4.3 Puesta en marcha y desbloqueo [C3]

Mientras la tienda está en borrador, el inicio del panel lleva al **recorrido de inicio**, nueve
pantallas en orden. Cada paso cumplido **desbloquea** una parte del menú:

```mermaid
flowchart LR
    P1["1 Bienvenida"] --> P2["2 Su tienda: rubro, teléfono, NIT, régimen, ubicación"]
    P2 -->|"desbloquea Categorías"| P3["3 Categorías (sugeridas por rubro)"]
    P3 -->|"desbloquea Productos, Marcas, Datos de productos"| P4["4 Primer producto con foto"]
    P4 -->|"desbloquea Envíos y Cobros"| P5["5 Entregas: envío o retiro"]
    P5 --> P6["6 Cobros: transferencia o contra entrega"]
    P6 -->|"desbloquea Editor, Páginas, Cupones, Usuarios"| P7["7 Su estilo (se puede saltar)"]
    P7 --> P8["8 Su portada (se puede saltar)"]
    P8 --> P9["9 Abrir la tienda"]
    P9 -->|"desbloquea Pedidos, Facturas, Devoluciones, Clientes, Reseñas, Campañas, Estadísticas"| FIN["Tienda ACTIVA y visible"]
```

- Lo bloqueado se ve con candado y dice qué lo desbloquea. Escribir la dirección a mano no sirve: el
  servidor redirige al paso que falta.
- **Abrir** solo funciona si están completos el tipo de tienda, los datos fiscales y de contacto, al
  menos una categoría, al menos un producto publicado, envíos y cobros. Si falta algo, el panel dice
  qué.
- Lo guardado queda guardado. Una tienda que ya abrió no tiene candados.

### 4.4 Mi tienda [C4] (dueño)

- **Datos**: nombre, rubro, descripción para el directorio, teléfono, NIT, régimen (general o
  pequeño contribuyente), dirección fiscal, código de establecimiento, ISR.
- **Enlace propio** (planes de pago): cambia `/tienda/{tienda}`. El anterior deja de funcionar.
- **Ubicaciones**: su punto en el mapa, sus tiendas físicas y mostrar u ocultar la página «Nuestras
  ubicaciones».
- **Abrir mi tienda al público** (borrador → activa) y **Ocultar mi vitrina** (activa → borrador),
  ambos con su registro en el historial de la tienda.

### 4.5 Catálogo [C5] (dueño y administrador)

```mermaid
flowchart LR
    CAT["Categorías y subcategorías (solo vitrina opcional)"] --> PROD["Producto: nombre, categoría, marca, descripción, datos del rubro"]
    MAR["Marcas"] --> PROD
    CAMP["Datos de productos (campos del rubro y propios)"] --> PROD
    PROD --> OPC{"¿Tiene opciones?"}
    OPC -- "No" --> VU["Variante única: precio, SKU, stock, costo"]
    OPC -- "Sí (Talla, Color…)" --> GEN["Crear variantes: todas las combinaciones"] --> VAR["Cada variante: precio, SKU, stock, costo"]
    VU --> FOT["Fotos: recortar, girar; JPG/PNG/WebP"]
    VAR --> FOT
    FOT --> PUB["Publicar / Despublicar"]
    PUB --> VIT["Aparece en la vitrina, el buscador, los filtros y feed.xml"]
```

- El **stock vive en las variantes**. Un producto sin opciones tiene una variante sin huella.
- **Límites del plan**: productos, variantes e imágenes. El panel rechaza lo que se pasa.
- **Solo vitrina** (producto o categoría completa): se muestra con precio y «Dónde conseguirlo», sin
  botón de compra.
- Eliminar es siempre baja lógica.

### 4.6 Vitrina: editor, menú y páginas [C6]

- **Editor de la tienda** (dueño), seis pestañas con vista previa y un solo **Guardar y aplicar
  cambios**: **Secciones** (la portada), **Estilo**, **Logo** (con encabezado y anuncio), **Menú**,
  **Pie y redes** y **Ficha** (hasta tres garantías bajo el botón de compra, información en pestañas,
  texto de envíos y devoluciones, productos relacionados). Deshacer y rehacer valen para las seis.
- Las imágenes que se suben al editor y nunca se guardan se limpian solas a los 7 días (7.1).
- **Páginas** (dueño y administrador): secundarias, con secciones o con texto simple (Markdown, sin
  HTML), cada una con su propio editor de secciones y vista previa.
- Las direcciones viejas **Apariencia** y **Menú** llevan a su pestaña del editor.

### 4.7 Envíos y cupones [C7]

- **Tarifas** por departamento o municipio, con días estimados y monto para envío gratis.
- **Puntos de retiro** con su punto en el mapa y horario.
- **Cupones**: porcentaje, monto fijo o envío gratis, con vigencia, mínimo y límite de usos.

### 4.8 Cobros [C8] (dueño)

| Método | Qué configura | Qué pasa después |
| --- | --- | --- |
| Tarjeta | Credenciales de la pasarela (cifradas; se muestran solo los últimos 4) | El comprador paga en la pasarela; el webhook y la conciliación confirman |
| Transferencia | Banco y cuenta | El comprador sube el comprobante; la tienda lo valida o lo rechaza |
| Contra entrega | Nada | Se prepara sin cobrar; se cobra al entregar |

Cambiar credenciales queda en la bitácora y está prohibido durante una sesión de soporte.

### 4.9 Pedidos: la operación diaria [C9] (dueño y administrador; el empleado consulta)

```mermaid
flowchart TD
    N["Pedido nuevo PENDIENTE<br/>correo y campanita al equipo"] --> M{"Método de pago"}
    M -- "Tarjeta" --> T["Pasarela → webhook / conciliación"] --> PG["PAGADO"]
    M -- "Transferencia" --> TR["Comprador sube comprobante<br/>campanita: comprobante por validar"]
    TR --> VAL{"Validar"}
    VAL -- "Válido" --> PG
    VAL -- "Rechazado con motivo" --> TR
    M -- "Contra entrega" --> PREP
    PG --> PREP["EN PREPARACIÓN<br/>imprimir hoja"]
    PREP --> E{"Entrega"}
    E -- "Envío" --> RUTA["EN CAMINO: paquetería y guía obligatorias<br/>correo al comprador"]
    E -- "Retiro" --> LR["LISTO PARA RECOGER: código de 6 cifras<br/>correo al comprador"]
    RUTA --> ENT["ENTREGADO (contra entrega: entregado y cobrado)<br/>correo de agradecimiento"]
    RUTA --> NE["NO SE PUDO ENTREGAR<br/>correo al comprador"]
    NE --> RUTA
    NE --> CAN["CANCELADO: el stock vuelve"]
    LR --> ENT
    LR --> CAN
    N -. "sin pago a tiempo (tarjeta 60 min, transferencia 48 h)" .-> CAN
    CAN -. "llega un pago tarde" .-> REV["EN REVISIÓN<br/>correo a la tienda"]
    REV --> PG
    REV --> CAN
    PG -- "al quedar cobrado" --> FAC["Factura en segundo plano (4.10)"]
    ENT --> DEV["Devolución (4.11) → DEVUELTO si vuelve todo"]
```

- El panel solo ofrece los estados que siguen (la tabla completa está en 8.3).
- **Contra entrega sin atender**: si un pedido de contra entrega lleva 3 días en pendiente, la
  campanita avisa al equipo, una vez por pedido.
- **Stock bajo**: al vender, si una variante queda por debajo del mínimo, campanita a quien maneja el
  catálogo.
- **Hojas de pedido**: una o todas las que esperan despacho, para empacar y firmar.

### 4.10 Facturas [C10]

```mermaid
flowchart LR
    PG["Pedido cobrado"] --> EM["Emitir (cola, idempotente)"] --> CE["Certificar"]
    CE -- "certificado" --> MAIL["Correo al comprador con el PDF<br/>descarga en su pedido"]
    CE -- "error" --> ERR["Campanita: factura rechazada"] --> FIX["Corregir el dato y Reintentar"] --> EM
    CAN["Pedido facturado cancelado"] --> AN["Anular y nota de crédito"]
```

- **FACT** en régimen general, con IVA desglosado (gravable = total ÷ 1.12). **FPEQ** para pequeño
  contribuyente, sin desglose. **NCRE** por devoluciones y cancelaciones.
- En **Facturas**: lista, PDF, XML y **Reintentar** las que quedaron con error.
- La certificación es simulada hasta contratar un certificador FEL.

### 4.11 Devoluciones [C11]

```mermaid
flowchart TD
    A["El comprador avisa: queja con número de pedido o WhatsApp"] --> B["Panel → pedido ENTREGADO → Registrar devolución<br/>renglones, cantidades, ¿se revende?, ¿devolver el envío?"]
    B --> S["SOLICITADA"]
    S -- "Aprobar al recibir la mercadería" --> AP["APROBADA<br/>stock de vuelta (lo revendible)<br/>nota de crédito por correo"]
    S -- "Rechazar" --> RE["RECHAZADA"]
    AP --> RM["Devolver el dinero por banco o pasarela<br/>Registrar reembolso (método y referencia)"]
    RM --> CO["COMPLETADA"]
    AP -. "si ya volvió todo el pedido" .-> DV["Pedido DEVUELTO"]
```

### 4.12 Clientes y reseñas [C12]

- **Clientes**: quienes tienen cuenta en la tienda, con pedidos pagados, total comprado, último
  pedido y si aceptan promociones (aceptaron **y** confirmaron el correo). Solo lectura.
- **Reseñas**: llegan **pendientes**; la tienda las **aprueba** (se publican en la ficha), las
  **rechaza** o las **responde**. No puede cambiar lo que escribió el comprador.

### 4.13 Campañas por correo [C13] (planes de pago)

```mermaid
flowchart LR
    B["BORRADOR: asunto, título, mensaje, botón"] --> P["Mandarme una prueba"] --> B
    B --> E["Enviar"] --> EN["ENVIANDO: la cola manda de a poco<br/>cada destinatario: pendiente → enviado / omitido / fallido"]
    EN --> F["ENVIADA (ya no se edita)"]
```

Solo a quienes aceptaron promociones y confirmaron su correo; cada correo trae el enlace de baja.
Hay tope de campañas al mes por tienda y tope diario para toda la plataforma.

### 4.14 Estadísticas [C14] (dueño y administrador)

Ventas cobradas, pedidos, ticket promedio, gráfica, ganancia (con costo), lo más vendido, resumen
contable (ventas, devoluciones, IVA del periodo) e inventario de hoy a precio y a costo.

### 4.15 Campanita, soporte y comunicados [C15, C16]

| Aviso | Para quién |
| --- | --- |
| Pedido nuevo | Todo el equipo |
| Comprobante por validar | Todo el equipo |
| Contra entrega sin atender (3 días) | Todo el equipo |
| Stock bajo | Dueño y administradores |
| Factura rechazada | Dueño y administradores |
| Soporte respondió | Quien abrió la solicitud (o el dueño) |

- **Soporte y quejas**: el comercio abre solicitudes a la plataforma (soporte técnico, facturación,
  pagos, cambio de cuenta, queja, sugerencia, otro) y conversa ahí. Las **quejas de sus compradores**
  también aparecen aquí, y lo que responda lo ve el comprador en su enlace.
- **Cambio de plan**: no hay autoservicio. Se pide por soporte (cambio de cuenta); la plataforma
  cambia la suscripción y registra el cobro (3.5 y 3.8).
- **Comunicados** de la plataforma y **avisos de suscripción** aparecen arriba del panel.

### 4.16 Equipo de la tienda [C17] (dueño)

1. **Usuarios → Invitar**: nombre, correo y rol (administrador o empleado). El plan limita cuántos.
2. Le llega un correo para **definir su contraseña** (el mismo flujo que el restablecimiento).
3. **Editar** cambia el rol o lo **desactiva**, y pierde el acceso de inmediato.

### 4.17 La suscripción vista desde el comercio [C18]

```mermaid
stateDiagram-v2
    [*] --> prueba: alta con plan de pago
    [*] --> activa: alta con plan gratis
    prueba --> vencida: se cumple la fecha (06:05 cada día)
    activa --> vencida: se cumple la fecha
    vencida --> suspendida: pasan 7 días de gracia
    vencida --> activa: la plataforma registra el pago y la extiende
    suspendida --> activa: idem
    activa --> cancelada: la plataforma la cancela
    note right of vencida: panel completo con aviso y vitrina abierta
    note right of suspendida: panel en solo lectura y vitrina con página de aviso
```

Correos al dueño: 7 días antes, 1 día antes, al vencer y al suspenderse (revisado cada hora, uno por
aviso).

### 4.18 Rutina sugerida del comercio

| Cuándo | Quién | Qué |
| --- | --- | --- |
| Varias veces al día | Dueño o administrador | Campanita: pedidos nuevos y comprobantes; validar, pasar a preparación |
| Al despachar | Dueño o administrador | Imprimir hojas, empacar, **En camino** con guía o **Listo para recoger** |
| Al entregar | Dueño o administrador | **Entregado** (contra entrega: entregado y cobrado) |
| Cada día | Dueño o administrador | Stock bajo, facturas con error, reseñas pendientes, quejas |
| Cada semana | Dueño | Estadísticas, productos nuevos, cupones, editor |
| Cuando se ocupe | Empleado | Consultar pedidos, clientes, productos y facturas para atender al público |

---

## 5. Visitante

Alguien que llega sin cuenta. Puede mirar todo y llenar el carrito.

```mermaid
flowchart TD
    G["Google, redes, WhatsApp"] --> V
    I["/ Portal: qué es Chapishopy, precios, tiendas que ya venden"] --> R["/registro (si quiere vender)"]
    I --> D["/tiendas Directorio: tiendas publicadas y al día, por rubro"]
    D --> V["/tienda/{tienda} Portada"]
    V --> CAT["Categoría (con subcategorías y filtros por dato)"]
    V --> TOD["Todos los productos: orden y ofertas"]
    V --> MAR["Marca"]
    V --> BUS["Buscar"]
    V --> PAG["Páginas: Sobre nosotros, Envíos…"]
    V --> UBI["Nuestras ubicaciones: mapa y Cómo llegar"]
    CAT --> F["Ficha del producto"]
    TOD --> F
    MAR --> F
    BUS --> F
    F --> SV{"¿Solo vitrina?"}
    SV -- "Sí" --> DC["Dónde conseguirlo: sucursales, llamar, WhatsApp"]
    SV -- "No" --> CAR["Agregar al carrito (variante y cantidad)"]
    CAR --> C["Carrito (sobrevive a cerrar el navegador)"]
    C --> CO["Finalizar compra → pide cuenta (6.1)"]
    V --> Q["Quejas y sugerencias (pie de página)"]
```

- **Portal** [V1]: presentación de la plataforma, planes en quetzales, tiendas destacadas, botón para
  abrir una tienda.
- **Directorio** [V1]: solo tiendas activas con suscripción al día.
- **Vitrina** [V2]: lo que se ve depende de la apariencia y del plan de cada tienda. Una tienda en
  borrador o retirada da 404; una suspendida muestra una página de aviso.
- **Ficha** [V2]: fotos, precio, oferta, variantes, existencias (hasta 99), especificaciones,
  garantías, envíos y devoluciones, reseñas aprobadas, relacionados y «Preguntar por WhatsApp».
- **Filtros por dato** [V2]: en las categorías, según los datos llenados en los productos.
- **Carrito** [V3]: agregar, cambiar cantidad, quitar. No reserva stock: el stock se aparta al
  confirmar el pedido.
- **Quejas y sugerencias** [V4]: nombre, correo, tipo (queja, sugerencia, otro), número de pedido
  opcional, asunto y mensaje. Se abre una conversación con enlace propio, que hay que guardar.
- **Catálogo para canales** [V5]: `feed.xml` para Google Merchant y similares.

---

## 6. Comprador

### 6.1 Su cuenta [B1]

La cuenta es **de esa tienda**. La misma persona en otra tienda tiene otra cuenta.

```mermaid
flowchart TD
    A{"¿Cómo entra?"} --> R["Crear cuenta: nombre, correo, contraseña, ¿acepta promociones?"]
    A --> G["Continuar con Google"]
    A --> L["Ingresar"]
    R --> X{"¿Ese correo ya tenía compras aquí?"}
    X -- "No" --> OK["Entra de una vez<br/>correo para confirmar su dirección"]
    X -- "Sí" --> RC["Correo con enlace para activar la cuenta (reclamar)"]
    G --> GC["Si falta algo: completar datos"] --> OK
    L -. "¿Olvidó su contraseña?" .-> REC["Correo con enlace"] --> NP["Nueva contraseña"]
    OK --> VER["Confirmar correo (enlace firmado)<br/>sin eso no vuelve a entrar otro día ni recibe ofertas"]
    VER --> MC["Mi cuenta"]
```

**Mi cuenta**: mis pedidos con seguimiento, ofertas para usted, mis datos (nombre, teléfono, NIT; el
correo no cambia), hasta cinco direcciones con punto en el mapa, contraseña, promociones por correo
(sí o no), reenviar el correo de confirmación y salir.

### 6.2 Checkout [B2]

```mermaid
sequenceDiagram
    actor C as Comprador
    participant V as Vitrina
    participant S as Servidor
    participant DB as Base de datos
    C->>V: Finalizar compra (con cuenta)
    V->>S: Cotización: envío por departamento/municipio y cupón
    S-->>V: totales calculados en el servidor
    C->>V: NIT (o CF/CUI)
    V->>S: consulta de NIT: dígito verificador y nombre
    C->>V: Confirmar pedido (llave de idempotencia)
    S->>DB: Transacción: bloquear variantes en orden, descontar stock si alcanza,<br/>número consecutivo, pedido con precios congelados, movimientos, pago pendiente
    alt no alcanza el stock
        S-->>C: aviso y el carrito se corrige
    else doble clic o reintento
        S-->>C: el mismo pedido, no uno nuevo
    else listo
        S-->>C: página del pedido (enlace firmado)
        S->>S: correo «Pedido recibido» al comprador, aviso y campanita a la tienda
    end
```

Entrega: **envío** (departamento, municipio, dirección, punto en el mapa opcional) o **retiro** en
un punto de la tienda. Ningún monto que venga del navegador cuenta: el servidor recalcula todo.

### 6.3 Pago [B3]

```mermaid
sequenceDiagram
    actor C as Comprador
    participant T as Tienda
    participant P as Pasarela
    participant W as Webhook
    Note over C,T: Tarjeta
    C->>P: paga en la página de la pasarela (la tienda nunca ve la tarjeta)
    P->>W: webhook a /webhooks/{proveedor}/{token}
    W->>W: 1 token→tienda 2 firma HMAC 3 ventana de tiempo 4 evento no repetido<br/>5 pedido de esa tienda 6 confirmar con la API 7 monto y moneda
    W->>T: pedido PAGADO → factura
    Note over T: Si el webhook no llega, la conciliación pregunta a la pasarela cada 5 min
    Note over C,T: ¿Falló o cerró la ventana? Desde su pedido, «Pagar con tarjeta» otra vez, mientras siga pendiente (60 min)
    Note over C,T: Transferencia
    C->>T: sube la foto del comprobante en su pedido
    T->>T: Validar → PAGADO, o Rechazar con motivo (puede subir otro)
    Note over C,T: Contra entrega
    C->>T: paga al recibir; la tienda marca entregado y cobrado
```

La **pasarela simulada** (`/pasarela-simulada/{referencia}`) reemplaza a la real mientras
`PASARELA_SIMULADOR` está encendido, para la evaluación: aprueba o rechaza y manda el webhook firmado.

### 6.4 Después de comprar [B4]

En la página de su pedido (enlace firmado del correo o desde **Mis pedidos**):

- **Seguimiento** por etapas, con la paquetería y la guía, o el punto y el **código de retiro**.
- **Datos para transferir y subir comprobante** (transferencia). Si la tienda lo rechazó, ve el motivo
  y sube otro.
- **Factura** y **notas de crédito** para descargar.
- **Calificar** lo que recibió, una vez entregado (la reseña queda pendiente hasta que la tienda la
  apruebe).
- **WhatsApp** de la tienda, si tiene.

Correos que recibe: pedido recibido, en camino, listo para recoger, no se pudo entregar, entregado,
factura y nota de crédito.

**Devolución**: hoy el comprador la pide con una **queja** (con su número de pedido) o por WhatsApp;
la tienda la registra (4.11). Ver anexo B, hueco 1.

### 6.5 Promociones y carrito olvidado [B5]

- **Campañas**: solo si aceptó promociones y confirmó su correo. Cada correo trae **darse de baja**
  (enlace firmado, un clic y confirmar).
- **Carrito olvidado**: si deja productos en el carrito con su cuenta (correo confirmado y avisos
  aceptados) y no compra en 24 horas, le llega un recordatorio, una sola vez.

---

## 7. Procesos que corren solos

### 7.1 Tareas programadas (`routes/console.php`, hora UTC; Guatemala = UTC−6)

| Cada | Comando | Qué hace |
| --- | --- | --- |
| 5 min | `pagos:conciliar` | Pregunta a la pasarela por pagos con tarjeta pendientes recientes y marca pagados los aprobados |
| 10 min | `pedidos:liberar-vencidos` | Cancela y devuelve el stock de pedidos sin pagar: tarjeta 60 min, transferencia 48 h; contra entrega nunca |
| Hora | `suscripciones:avisar` | Correos al dueño: 7 días, 1 día, vencida, suspendida (uno por aviso) |
| Hora | `carritos:recordar-abandonados` | Recordatorio de carrito olvidado (24 h), solo a quien confirmó su correo y aceptó avisos |
| 04:15 | `model:prune` de sesiones de acceso | Borra el registro de sesiones viejas |
| 04:30 | `imagenes:huerfanas --confirmar` | Borra imágenes del editor que nunca se guardaron (más de 7 días) |
| 06:05 | `suscripciones:actualizar-estados` | Prueba o activa con fecha cumplida → vencida; vencida con gracia agotada → suspendida |
| 14:00 (8:00 GT) | `pedidos:avisar-contra-entrega` | Campanita por pedidos de contra entrega con 3 días en pendiente |

Comandos a mano (no programados): `plataforma:crear-administrador`, `tiendas:retirar`,
`inventario:verificar`, `comprobantes:privatizar` y los de demostración (`demo:*`).

### 7.2 Trabajos en cola

| Trabajo | Lo dispara | Qué hace |
| --- | --- | --- |
| `EmitirDocumentoFiscal` | Pedido cobrado; devolución aprobada | Arma el DTE (FACT, FPEQ o NCRE) |
| `CertificarDocumentoFiscal` | La emisión | Certifica; si falla, campanita de factura rechazada |
| `AnularFacturaDePedido` | Cancelar un pedido facturado | Anula y emite la nota de crédito |
| `EnviarCorreoDeTienda` | Cada evento de 7.3 | Manda el correo con el nombre de la tienda |
| `ProcesarCampana` | Enviar una campaña | Reparte la campaña por la cola, con topes |
| `EnviarPruebaCampana` | Mandarme una prueba | Correo de prueba a quien la pidió |
| `CargarDemostracion` | Demostración → Cargar | Crea las tres tiendas de ejemplo |
| `EnviarWebhookSimulado` | Pasarela simulada | Manda el webhook firmado como lo haría la real |

Todos son idempotentes: si se reintentan, un índice único impide el efecto doble.

### 7.3 Correos

| Correo | Para | Cuándo |
| --- | --- | --- |
| Pedido recibido | Comprador | Al confirmar el pedido, con el enlace a su pedido (ahí ve la cuenta para transferir) |
| Pedido en camino | Comprador | EN CAMINO, con paquetería y guía |
| Listo para recoger | Comprador | LISTO PARA RECOGER, con código de retiro |
| No se pudo entregar | Comprador | NO SE PUDO ENTREGAR |
| Pedido entregado | Comprador | ENTREGADO, con invitación a opinar |
| Factura / nota de crédito | Comprador | Al certificarse, con el PDF |
| Confirmar correo, activar cuenta, recuperar contraseña | Comprador | Registro, reclamo de cuenta, olvido |
| Recordatorio de carrito | Comprador | Carrito olvidado 24 h |
| Campaña | Comprador que aceptó | Al enviar una campaña |
| Aviso de pedido nuevo | Tienda (correo de contacto) | Al confirmar el pedido |
| Pago tardío | Tienda | Un pago llegó para un pedido ya cancelado (EN REVISIÓN) |
| Aviso de suscripción | Dueño | 7 días, 1 día, vencida, suspendida |
| Contraseña restablecida | Dueño o empleado | Rescate de cuenta por la plataforma |
| Invitación / definir contraseña | Dueño o empleado | Tienda creada por la plataforma o usuario invitado |
| Enlace de contraseña y aviso de cambio | Equipo de la plataforma | Olvido y cambio de contraseña |

Los correos a dominios reservados (`.test`, `.example`, de las tiendas de demostración) se omiten.

---

## 8. Ciclos de vida (estados)

### 8.1 Tienda

```mermaid
stateDiagram-v2
    [*] --> borrador: registro o alta
    borrador --> activa: el dueño la abre (todo lo esencial listo)
    activa --> borrador: el dueño la oculta
    borrador --> suspendida: la plataforma, con motivo
    activa --> suspendida: la plataforma, con motivo
    suspendida --> activa: la plataforma la reactiva
    suspendida --> [*]: tiendas:retirar (baja lógica)
```

### 8.2 Suscripción

Ver 4.17: prueba → activa / vencida → suspendida, y cancelada.

### 8.3 Pedido

| Desde | Puede pasar a |
| --- | --- |
| PENDIENTE | PAGADO, EN PREPARACIÓN (contra entrega), EN REVISIÓN, CANCELADO |
| PAGADO | EN PREPARACIÓN, CANCELADO |
| EN PREPARACIÓN | EN CAMINO, LISTO PARA RECOGER, CANCELADO |
| EN CAMINO | ENTREGADO, NO SE PUDO ENTREGAR (no se cancela: el paquete está fuera) |
| NO SE PUDO ENTREGAR | EN CAMINO (reenvío con guía nueva), CANCELADO |
| LISTO PARA RECOGER | ENTREGADO, CANCELADO |
| EN REVISIÓN | PAGADO, CANCELADO |
| ENTREGADO | DEVUELTO (solo al aprobar la devolución de todo) |
| CANCELADO, DEVUELTO | Final |

Cancelar devuelve el stock (movimiento de liberación) y, si estaba facturado, emite la nota de
crédito.

### 8.4 Los demás

| Cosa | Estados |
| --- | --- |
| Pago | pendiente → aprobado / rechazado (con uno rechazado, el comprador puede reintentar la tarjeta). El estado «anulado» existe pero hoy nada lo usa |
| Comprobante de transferencia | por validar → validado / rechazado (con motivo) |
| Documento fiscal | pendiente → certificado / error; error → (reintentar) pendiente; certificado → anulado |
| Devolución | solicitada → aprobada / rechazada; aprobada → completada (al registrar el reembolso) |
| Reseña | pendiente → aprobada / rechazada (con respuesta opcional) |
| Solicitud de soporte o queja | abierta → en proceso → esperando respuesta → resuelta → cerrada |
| Campaña | borrador → enviando → enviada |
| Envío de campaña (por destinatario) | pendiente → enviado / omitido / fallido |
| Carrito | activo → convertido (pedido) / abandonado |
| Impersonación | activa → finalizada / caducada / sesión de plataforma cerrada / inválida |
| Movimiento de inventario | entrada, venta, devolución, ajuste, liberación (no cambian: se agregan) |

---

## 9. Recorridos de punta a punta

**A. De cero a la primera venta.** Plataforma (o el registro) crea la tienda → el dueño activa el
doble factor → recorrido de inicio → abre la tienda → aparece en el directorio → un visitante la
encuentra → agrega al carrito → crea su cuenta → paga con tarjeta → el webhook la marca pagada → la
factura le llega por correo → la tienda prepara, despacha con guía → el comprador recibe «En camino» →
entregado → califica → la tienda aprueba la reseña → aparece en la ficha.

**B. Transferencia.** Pedido → la página del pedido muestra la cuenta de la tienda → el comprador sube el comprobante → campanita →
la tienda valida → pagado → factura → preparación… Si no sube nada en 48 horas, se cancela solo y el
stock vuelve.

**C. Contra entrega.** Pedido → la tienda lo prepara sin cobrar (si lo olvida 3 días, campanita) →
en camino → **entregado y cobrado** → recién ahí cuenta como venta y se factura.

**D. Pago que llega tarde.** Pedido con tarjeta sin pagar → a los 60 min se cancela y libera el stock
→ el pago llega después → EN REVISIÓN y correo a la tienda → la tienda lo marca pagado (vuelve a
apartar el stock) o lo cancela y reembolsa.

**E. Devolución.** Entregado → el comprador avisa por queja o WhatsApp → la tienda registra la
devolución → la aprueba al recibir la mercadería → stock de vuelta y nota de crédito por correo → la
tienda devuelve el dinero y registra el reembolso.

**F. Tienda que no paga.** Prueba de 14 días → avisos a 7 y 1 día → vencida (7 días de gracia,
todo sigue) → suspendida (panel en solo lectura, vitrina con aviso) → paga: la plataforma registra el
cobro y la reactiva; no paga: la plataforma la retira.

**G. Soporte.** El dueño abre una solicitud → campanita a soporte → soporte entra como soporte con
motivo → arregla → sale (o caduca a los 30 min) → responde → campanita al dueño → la cierra.

---

## Anexo A. Las 273 rutas, cada una en su paso

Generado de `php artisan route:list --json` el 04/12/2026. Cada ruta lleva el código del paso de
este documento donde se usa.

| Código | Paso |
| --- | --- |
| P1 | Ingreso y seguridad de la plataforma (3.1) |
| P2 | Equipo de la plataforma (3.3) |
| P3 | Planes (3.4) |
| P4 | Tiendas (3.5) |
| P5 | Impersonación (3.6) |
| P6 | Bandeja de soporte (3.6) |
| P7 | Comunicados (3.7) |
| P8 | Finanzas (3.8) |
| P9 | Tablero, estadísticas y bitácora (3.2) |
| P10 | Demostración (3.9) |
| P11 | Campanita de la plataforma (3.2) |
| C1 | Alta del comercio (4.1) |
| C2 | Ingreso y seguridad del panel (4.2) |
| C3 | Tablero y recorrido de inicio (4.3) |
| C4 | Mi tienda (4.4) |
| C5 | Catálogo (4.5) |
| C6 | Editor, menú y páginas (4.6) |
| C7 | Envíos y cupones (4.7) |
| C8 | Cobros (4.8) |
| C9 | Pedidos y comprobantes (4.9) |
| C10 | Facturas (4.10) |
| C11 | Devoluciones (4.11) |
| C12 | Clientes y reseñas (4.12) |
| C13 | Campañas (4.13) |
| C14 | Estadísticas (4.14) |
| C15 | Campanita del panel (4.15) |
| C16 | Soporte y quejas del panel (4.15) |
| C17 | Equipo de la tienda (4.16) |
| V1 | Portal y directorio (5) |
| V2 | Navegar la vitrina (5) |
| V3 | Carrito (5) |
| V4 | Quejas y sugerencias (5) |
| V5 | Catálogo para canales (5) |
| B1 | Cuenta del comprador (6.1) |
| B2 | Checkout (6.2) |
| B3 | Pago (6.3) |
| B4 | Después de comprar (6.4) |
| B5 | Promociones (6.5) |

Total: **273 rutas**, ninguna sin paso.

### P1. Ingreso y seguridad de la plataforma (3.1)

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

### P2. Equipo de la plataforma (3.3)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/equipo` | `plataforma.equipo.index` | Superadmin |
| POST | `/plataforma/equipo` | `plataforma.equipo.store` | Superadmin |
| GET | `/plataforma/equipo/crear` | `plataforma.equipo.create` | Superadmin |
| PUT | `/plataforma/equipo/{administrador}` | `plataforma.equipo.update` | Superadmin |
| PUT | `/plataforma/equipo/{administrador}/contrasena` | `plataforma.equipo.contrasena` | Superadmin |
| GET | `/plataforma/equipo/{administrador}/editar` | `plataforma.equipo.edit` | Superadmin |
| PATCH | `/plataforma/equipo/{administrador}/estado` | `plataforma.equipo.estado` | Superadmin |

### P3. Planes (3.4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/planes` | `plataforma.planes.index` | Equipo de la plataforma |
| POST | `/plataforma/planes` | `plataforma.planes.store` | Superadmin |
| GET | `/plataforma/planes/crear` | `plataforma.planes.create` | Superadmin |
| PUT | `/plataforma/planes/{plan}` | `plataforma.planes.update` | Superadmin |
| GET | `/plataforma/planes/{plan}/editar` | `plataforma.planes.edit` | Superadmin |

### P4. Tiendas (3.5)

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

### P5. Impersonación (3.6)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/panel/impersonacion/finalizar` | `panel.impersonacion.finalizar` | Soporte dentro del panel |
| GET | `/plataforma/impersonaciones` | `plataforma.impersonaciones.index` | Equipo de la plataforma |
| POST | `/plataforma/tiendas/{tienda}/impersonar` | `plataforma.tiendas.impersonar` | Superadmin, soporte |

### P6. Bandeja de soporte (3.6)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/soporte` | `plataforma.soporte.index` | Equipo de la plataforma |
| GET | `/plataforma/soporte/{solicitud}` | `plataforma.soporte.show` | Equipo de la plataforma |
| PATCH | `/plataforma/soporte/{solicitud}` | `plataforma.soporte.update` | Superadmin, soporte |
| POST | `/plataforma/soporte/{solicitud}/mensajes` | `plataforma.soporte.responder` | Superadmin, soporte |

### P7. Comunicados (3.7)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/comunicados` | `plataforma.comunicados.index` | Superadmin |
| POST | `/plataforma/comunicados` | `plataforma.comunicados.store` | Superadmin |
| PATCH | `/plataforma/comunicados/{comunicado}/retirar` | `plataforma.comunicados.retirar` | Superadmin |

### P8. Finanzas (3.8)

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

### P9. Tablero, estadísticas y bitácora (3.2)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma` | `plataforma.inicio` | Equipo de la plataforma |
| GET | `/plataforma/auditoria` | `plataforma.auditoria.index` | Equipo de la plataforma |
| GET | `/plataforma/estadisticas` | `plataforma.estadisticas` | Superadmin |

### P10. Demostración (3.9)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/plataforma/demostracion/cargar` | `plataforma.demostracion.cargar` | Superadmin |
| PATCH | `/plataforma/demostracion/visibilidad` | `plataforma.demostracion.visibilidad` | Superadmin |

### P11. Campanita de la plataforma (3.2)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/plataforma/notificaciones` | `plataforma.notificaciones.index` | Equipo de la plataforma |
| POST | `/plataforma/notificaciones/leer-todas` | `plataforma.notificaciones.leer-todas` | Equipo de la plataforma |
| GET | `/plataforma/notificaciones/recientes` | `plataforma.notificaciones.recientes` | Equipo de la plataforma |
| POST | `/plataforma/notificaciones/{notificacion}/abrir` | `plataforma.notificaciones.abrir` | Equipo de la plataforma |

### C1. Alta del comercio (4.1)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/registro` | `registro.create` | Público |
| POST | `/registro` | `registro.store` | Público |

### C2. Ingreso y seguridad del panel (4.2)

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

### C3. Tablero y recorrido de inicio (4.3)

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

### C4. Mi tienda (4.4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/tienda` | `panel.tienda.edit` | Dueño |
| PUT | `/panel/tienda` | `panel.tienda.update` | Dueño |
| PUT | `/panel/tienda/enlace` | `panel.tienda.enlace` | Dueño |
| POST | `/panel/tienda/ocultar` | `panel.tienda.ocultar` | Dueño |
| POST | `/panel/tienda/publicar` | `panel.tienda.publicar` | Dueño |
| PUT | `/panel/tienda/ubicaciones` | `panel.tienda.ubicaciones` | Dueño |

### C5. Catálogo (4.5)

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

### C6. Editor, menú y páginas (4.6)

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

### C7. Envíos y cupones (4.7)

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

### C8. Cobros (4.8)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/pagos` | `panel.pagos.edit` | Dueño |
| PUT | `/panel/pagos/credenciales` | `panel.pagos.credenciales` | Dueño |
| PUT | `/panel/pagos/metodos` | `panel.pagos.metodos` | Dueño |

### C9. Pedidos y comprobantes (4.9)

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

### C10. Facturas (4.10)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/documentos` | `panel.documentos.index` | Equipo de la tienda |
| GET | `/panel/documentos/{documento}/pdf` | `panel.documentos.pdf` | Equipo de la tienda |
| POST | `/panel/documentos/{documento}/reintentar` | `panel.documentos.reintentar` | Dueño, admin |
| GET | `/panel/documentos/{documento}/xml` | `panel.documentos.xml` | Equipo de la tienda |

### C11. Devoluciones (4.11)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/devoluciones` | `panel.devoluciones.index` | Equipo de la tienda |
| POST | `/panel/devoluciones/{devolucion}/aprobar` | `panel.devoluciones.aprobar` | Dueño, admin |
| POST | `/panel/devoluciones/{devolucion}/rechazar` | `panel.devoluciones.rechazar` | Dueño, admin |
| POST | `/panel/devoluciones/{devolucion}/reembolso` | `panel.devoluciones.reembolso` | Dueño, admin |
| POST | `/panel/pedidos/{pedido}/devoluciones` | `panel.devoluciones.store` | Dueño, admin |

### C12. Clientes y reseñas (4.12)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/clientes` | `panel.clientes.index` | Equipo de la tienda |
| GET | `/panel/clientes/{cliente}` | `panel.clientes.show` | Equipo de la tienda |
| GET | `/panel/resenas` | `panel.resenas.index` | Equipo de la tienda |
| POST | `/panel/resenas/{resena}/aprobar` | `panel.resenas.aprobar` | Dueño, admin |
| POST | `/panel/resenas/{resena}/rechazar` | `panel.resenas.rechazar` | Dueño, admin |
| POST | `/panel/resenas/{resena}/responder` | `panel.resenas.responder` | Dueño, admin |

### C13. Campañas (4.13)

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

### C14. Estadísticas (4.14)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/estadisticas` | `panel.estadisticas` | Dueño, admin |

### C15. Campanita del panel (4.15)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/notificaciones` | `panel.notificaciones.index` | Equipo de la tienda |
| POST | `/panel/notificaciones/leer-todas` | `panel.notificaciones.leer-todas` | Equipo de la tienda |
| GET | `/panel/notificaciones/recientes` | `panel.notificaciones.recientes` | Equipo de la tienda |
| POST | `/panel/notificaciones/{notificacion}/abrir` | `panel.notificaciones.abrir` | Equipo de la tienda |

### C16. Soporte y quejas del panel (4.15)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/soporte` | `panel.soporte.index` | Equipo de la tienda |
| POST | `/panel/soporte` | `panel.soporte.store` | Dueño, admin |
| GET | `/panel/soporte/nueva` | `panel.soporte.create` | Dueño, admin |
| GET | `/panel/soporte/{solicitud}` | `panel.soporte.show` | Equipo de la tienda |
| POST | `/panel/soporte/{solicitud}/mensajes` | `panel.soporte.responder` | Dueño, admin |

### C17. Equipo de la tienda (4.16)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/panel/usuarios` | `panel.usuarios.index` | Dueño |
| POST | `/panel/usuarios` | `panel.usuarios.store` | Dueño |
| GET | `/panel/usuarios/crear` | `panel.usuarios.create` | Dueño |
| PUT | `/panel/usuarios/{usuario}` | `panel.usuarios.update` | Dueño |
| GET | `/panel/usuarios/{usuario}/editar` | `panel.usuarios.edit` | Dueño |

### V1. Portal y directorio (5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/` | `inicio` | Público |
| GET | `/tiendas` | `directorio` | Público |

### V2. Navegar la vitrina (5)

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

### V3. Carrito (5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/carrito` | `vitrina.carrito.show` | Visitante |
| POST | `/tienda/{tienda}/carrito/items` | `vitrina.carrito.agregar` | Visitante |
| PATCH | `/tienda/{tienda}/carrito/items/{item}` | `vitrina.carrito.actualizar` | Visitante |
| DELETE | `/tienda/{tienda}/carrito/items/{item}` | `vitrina.carrito.quitar` | Visitante |

### V4. Quejas y sugerencias (5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| POST | `/tienda/{tienda}/quejas` | `vitrina.quejas.store` | Visitante o comprador |
| GET | `/tienda/{tienda}/quejas/nueva` | `vitrina.quejas.create` | Visitante o comprador |
| GET | `/tienda/{tienda}/quejas/{solicitud}` | `vitrina.quejas.show` | Visitante o comprador |
| POST | `/tienda/{tienda}/quejas/{solicitud}/mensajes` | `vitrina.quejas.responder` | Visitante o comprador |

### V5. Catálogo para canales (5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/feed.xml` | `vitrina.feed` | Google Merchant y otros canales |

### B1. Cuenta del comprador (6.1)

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
| GET | `/tienda/{tienda}/cuenta/verificar/{cliente}/{huella}` | `vitrina.cuenta.verificar` | Comprador |

### B2. Checkout (6.2)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/checkout` | `vitrina.checkout.show` | Comprador con cuenta |
| POST | `/tienda/{tienda}/checkout` | `vitrina.checkout.store` | Comprador con cuenta |
| GET | `/tienda/{tienda}/checkout/cotizacion` | `vitrina.checkout.cotizar` | Comprador con cuenta |
| GET | `/tienda/{tienda}/checkout/nit` | `vitrina.checkout.nit` | Comprador con cuenta |

### B3. Pago (6.3)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/pasarela-simulada/{referencia}` | `pasarela-simulada.show` | Comprador (solo con el simulador) |
| POST | `/pasarela-simulada/{referencia}` | `pasarela-simulada.resolver` | Comprador (solo con el simulador) |
| GET | `/tienda/{tienda}/pedidos/{numero}/pagar` | `vitrina.pedido.pagar` | Comprador (enlace firmado) |
| POST | `/webhooks/{proveedor}/{token}` | `webhooks.pasarela` | Pasarela de pago (firma HMAC) |

### B4. Después de comprar (6.4)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/pedidos/{numero}` | `vitrina.pedido.show` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/pedidos/{numero}/comprobante` | `vitrina.pedido.comprobante` | Comprador (enlace firmado) |
| GET | `/tienda/{tienda}/pedidos/{numero}/factura` | `vitrina.pedido.factura` | Comprador (enlace firmado) |
| GET | `/tienda/{tienda}/pedidos/{numero}/notas/{documento}` | `vitrina.pedido.nota` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/pedidos/{numero}/resenas` | `vitrina.pedido.resena` | Comprador (enlace firmado) |

### B5. Promociones (6.5)

| Método | Dirección | Nombre | Quién |
| --- | --- | --- | --- |
| GET | `/tienda/{tienda}/promociones/baja/{cliente}` | `vitrina.promociones.baja` | Comprador (enlace firmado) |
| POST | `/tienda/{tienda}/promociones/baja/{cliente}` | `(sin nombre) confirmar baja de promociones` | Comprador (enlace firmado) |

---

## Anexo B. Huecos encontrados

Al recorrer el flujo contra el código aparecieron estos puntos donde un paso no tiene proceso o a
alguien no le llega el aviso. **Ninguno está corregido**: cada uno pide una decisión.

| # | Hueco | Qué pasa hoy | Propuesta |
| --- | --- | --- | --- |
| 1 | **El comprador no tiene cómo pedir una devolución desde su pedido**, aunque el correo «Pedido entregado» dice que sí | Tiene que ir a «Quejas y sugerencias» (al pie) con su número de pedido, o escribir por WhatsApp | Botón «Pedir una devolución» en el pedido entregado que abra una queja ya ligada al pedido; o corregir el texto del correo |
| 2 | **La tienda no se entera de las quejas de sus compradores** | La queja avisa solo al equipo de soporte de la plataforma; la tienda la ve si entra a Soporte | Campanita a dueño y administradores cuando llega una queja de su tienda |
| 3 | **El comprador no se entera de que le respondieron su queja** | No hay correo; tiene que volver al enlace que debió guardar | Correo con el enlace firmado al crear la queja y en cada respuesta |
| 4 | **El comprador no se entera de que su pedido se canceló** (por la tienda o vencido a 60 min / 48 h) | Ningún correo; lo ve solo si abre su pedido | Correo «Pedido cancelado», con el motivo y, si pagó, que el reembolso va por cuenta de la tienda |
| 5 | **El comprador no se entera de que su comprobante fue rechazado** | Lo ve solo si abre su pedido | Correo con el motivo y el enlace para subir otro |
| 6 | **El empleado no puede mover pedidos** | Solo consulta: no puede marcar «En preparación» ni «En camino» | Confirmar si es lo deseado o dejarle despachar (preparación, en camino, listo, entregado) sin cancelar ni tocar dinero |
| 7 | **Una tienda que se queda en borrador para siempre no tiene salida** | `tiendas:retirar` solo toma suspendidas (pasó con `huerto-atitlan`) | Suspenderlas a mano con motivo, o que el comando tome borradores sin actividad en N días |
| 8 | **El comprador no puede cerrar su cuenta** | Solo puede darse de baja de promociones | «Cerrar mi cuenta» con baja lógica y datos anonimizados, conservando los pedidos y facturas |
| 9 | **Cambiar de plan no tiene autoservicio** | Se pide por soporte; la plataforma cambia la suscripción y registra el cobro a mano | Es manual por diseño mientras no haya cobro en línea de suscripciones; dejarlo así y documentado |
| 10 | **Una queja respondida por la tienda vuelve a «abierta»** | El estado «esperando respuesta» solo lo pone la plataforma | Que la respuesta de la tienda a una queja de comprador también la deje esperando respuesta |
