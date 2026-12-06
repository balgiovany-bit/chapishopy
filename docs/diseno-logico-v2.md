# Chapishopy — Diseño Lógico v2 (SaaS multi-tienda)

Documento de diseño de referencia · 24 de noviembre de 2026

## Decisiones cerradas

Ocho decisiones quedaron fijas y de ellas sale todo lo demás. Las cuatro primeras cambian el esquema desde la primera migración, así que ninguna se puede posponer.

| Decisión | Elección | Qué cambia respecto del plan v1 |
| --- | --- | --- |
| Quién cobra | Credenciales de pasarela por tienda | El dinero llega directo al comercio. La plataforma no custodia fondos ni liquida. Aparece `credenciales_pasarela` cifrada y el secreto del webhook pasa a ser por tienda |
| Capa SaaS | Planes, suscripciones y super-administración | Nuevas tablas de plataforma, límites por plan, suspensión por impago e impersonación auditada. El `tienda_id` deja de ser el único eje de autorización |
| Variantes | Opciones combinatorias | `variantes.nombre` de texto libre se sustituye por `opciones`, `valores_opcion` y `variante_valores`. Habilita el selector Talla × Color y la validación de combinaciones |
| URL pública | Ruta con slug, resolución abstraída | `/tienda/{slug}` hoy, pero la tienda se resuelve en un solo middleware con tres estrategias intercambiables, para agregar subdominio o dominio propio sin tocar rutas |
| Alcance comercial | Cupones, devoluciones con NCRE, carrito persistente, contenido y reseñas | El carrito sale de la sesión y pasa a base de datos. `facturas` gana `tipo_dte` y referencia al documento que corrige |
| Dominio propio | No hay | El HTTPS sale de un subdominio gratuito y los correos reales salen por SMTP con remitente verificado, no por dominio propio |
| Despliegue Q0 | Google Cloud, prueba gratuita (VM amd64 de 2 vCPU y 8 GB). Oracle Cloud quedó descartado el 29/11/2026 por falta de capacidad | Un solo host corre el `docker-compose` completo: Nginx con dos réplicas, MySQL, Redis, worker y scheduler. Los PaaS gratuitos quedan descartados porque suspenden el contenedor |
| Frontend | Blade y JavaScript Vanilla modular | Sin Livewire ni framework SPA. El panel queda liviano y sin dependencias que haya que justificar |

Una consecuencia de la primera decisión conviene nombrarla aparte, porque define el rol legal del sistema: el vendedor de registro es el comercio, no la plataforma. La factura la emite el NIT del comercio, el dinero entra a su cuenta y Chapishopy es la infraestructura que lo hace posible. Eso evita que el proyecto se convierta en agregador de pagos, que es una figura regulada.

## Arquitectura de la aplicación

Monolito modular en Laravel: un solo despliegue sirve las vistas con Blade y expone los endpoints internos, con todo el estado fuera del proceso. Eso es lo que permite correr dos réplicas detrás de Nginx sin cambiar una línea de código.

La aplicación tiene cuatro frentes, uno más que el v1, y conviene tratarlos como cuatro aplicaciones que comparten base de datos. Lo que los distingue no es la interfaz, es de dónde sale el `tienda_id`.

**Arquitectura: cuatro frentes, un middleware de tenencia.** Los cuatro frentes entran al mismo middleware, que fija el ámbito de la petición. De ahí el flujo sigue siempre el mismo camino: policies por recurso, servicios de negocio, modelos con ámbito (`where tienda_id = ?`) y MySQL con esquema compartido.

| Frente | De dónde sale el `tienda_id` |
| --- | --- |
| Vitrina pública | Del slug de la URL |
| Cuenta del comprador | De la tienda donde se registró |
| Panel del comercio | Del usuario en sesión |
| Panel de plataforma | Sin tienda; la fija al impersonar |

Todas las peticiones pasan por el mismo middleware y ninguna capa consulta sin ámbito de tienda. El panel de plataforma es el único frente que entra sin tienda, y la única forma en que obtiene una es abriendo una sesión de impersonación registrada.

### Las tres estrategias de resolución

Esta es la pieza que hace reversible la decisión del slug. El middleware no sabe de rutas ni de dominios: le pregunta a una estrategia cuál es la tienda de esta petición.

| Estrategia | Cómo identifica | Estado |
| --- | --- | --- |
| Por segmento de ruta | `/tienda/mi-comercio` | La que se implementa ahora |
| Por subdominio | `mi-comercio.dominio.gt` | Lista para cuando haya certificado comodín |
| Por dominio propio | `mitienda.com`, mapeado en una tabla | Trabajo futuro |

Cambiar de estrategia es cambiar una línea de configuración. Si el slug estuviera leído a mano en veinte controladores, sería un refactor de todo el enrutamiento.

### Capas y responsabilidades

Cada pieza hace una sola cosa, que es lo que permite probar el sistema por partes y lo que evita que la lógica de negocio termine repartida entre vistas y controladores.

| Capa | Responsabilidad | Límite |
| --- | --- | --- |
| Rutas | Declarar endpoints y agrupar por middleware | Sin lógica |
| Middleware | Resolver la tienda activa y el estado de la suscripción | No decide permisos |
| Form Requests | Validar y autorizar la entrada | No toca la base de datos |
| Controladores | Orquestar: recibir, delegar, responder | Delgados, sin reglas de negocio |
| Servicios | Las reglas de negocio: cobrar, facturar, descontar stock, verificar límites del plan | Donde vive lo que importa |
| Modelos | Datos y relaciones, con el ámbito de tienda aplicado | Sin lógica de proceso |
| Jobs en cola | Trabajo diferido: documentos fiscales, correos, feeds | Reintentables e idempotentes |
| Policies | Quién puede hacer qué sobre cada recurso | La segunda barrera del aislamiento |

Los trabajos en cola merecen la misma nota que en el v1, porque sigue siendo cierta: tienen que ser idempotentes, es decir, que ejecutarlos dos veces produzca el mismo resultado que ejecutarlos una. Una cola reintenta cuando algo falla, y un job de facturación que no sea idempotente emite dos documentos por el mismo pedido.

## La capa SaaS

Esta es la capa que el plan v1 no tenía y la que convierte el sistema en un producto: la tienda deja de ser un registro más y pasa a ser un cliente con plan, límites y estado de cuenta.

### Planes y límites

Un plan es un paquete de límites y una comisión. Tres planes bastan para demostrarlo, y los límites viven en columnas, no en código, para que agregar un plan sea insertar una fila.

| Plan | Productos | Variantes por producto | Imágenes por producto | Empleados | Comisión por venta |
| --- | --- | --- | --- | --- | --- |
| Gratis | 20 | 3 | 2 | 1 | 5% |
| Emprendedor | 300 | 20 | 6 | 3 | 3% |
| Comercio | Sin límite | Sin límite | 10 | 10 | 1.5% |

Los límites se consultan en un solo punto, un servicio que responde si una tienda puede hacer una acción más. Si la verificación queda repartida entre controladores, en tres semanas hay rutas que no la hacen. La comisión se registra por pedido como dato informativo, porque con credenciales por tienda el dinero no pasa por la plataforma y la comisión real se cobraría aparte.

### Suscripciones y estados

Una tienda tiene una suscripción vigente y un historial. El estado gobierna qué puede hacer:

| Estado | Vitrina pública | Panel del comercio |
| --- | --- | --- |
| `prueba` | Activa | Completo |
| `activa` | Activa | Completo |
| `vencida` | Activa, periodo de gracia | Completo, con aviso |
| `suspendida` | Apagada con página de aviso | Solo lectura y exportación de datos |
| `cancelada` | Apagada | Solo exportación, borrado lógico a los 90 días |

Suspendida no es borrada. Los pedidos y las facturas de una tienda suspendida siguen existiendo, porque son documentos tributarios de un tercero y el comprador tiene derecho a su factura aunque el comercio haya dejado de pagar. El cobro de la suscripción es lo único de esta capa que queda simulado: el cambio de estado se puede disparar a mano desde el panel de plataforma.

### Super-administración e impersonación

El administrador de plataforma va en su propia tabla y su propio guard, por la misma razón por la que `users` y `clientes` están separados: si es una bandera en `users`, un error de permisos asciende al empleado de una tienda a dios del sistema.

Ese administrador no tiene `tienda_id`, lo que rompe la regla central del aislamiento, así que la excepción se diseña en lugar de improvisarse. La impersonación funciona así:

1. El administrador abre una sesión de impersonación sobre una tienda y escribe el motivo. Sin motivo no inicia.
2. Queda una fila en `impersonaciones` con quién, qué tienda, motivo, inicio y fin. Es la tabla que responde la pregunta incómoda de por qué alguien de la plataforma vio datos de un cliente.
3. Durante la sesión el contexto de tenencia apunta a esa tienda y el global scope funciona igual que para un empleado. No hay una ruta especial que lea datos sin filtro.
4. La sesión caduca sola a los 30 minutos y el panel muestra una barra visible todo el tiempo, para que nadie olvide dónde está parado.
5. Toda escritura hecha bajo impersonación se marca en el registro de auditoría con el administrador real, no con el usuario impersonado.

La alternativa, un panel de plataforma que consulta sin ámbito de tienda, es más fácil de programar y es exactamente la puerta por la que se filtran los datos de todos los inquilinos a la vez.

## Reglas transversales del esquema

Doce reglas gobiernan todas las tablas. Las siete primeras vienen del plan v1 y se mantienen; las cinco últimas son nuevas y cierran huecos que el v1 dejaba abiertos.

| # | Regla | Razón |
| --- | --- | --- |
| 1 | `tienda_id` en toda tabla operativa, aunque sea deducible | El filtro de aislamiento es siempre la misma condición simple |
| 2 | El stock vive en las variantes, nunca en el producto | Un solo camino en el código para descontar inventario |
| 3 | Los precios se congelan en el pedido | Una factura que cambia sola es un problema legal |
| 4 | El dinero es `DECIMAL(12,2)`, jamás `FLOAT` | Los flotantes pierden centavos en sumas de varios renglones |
| 5 | Las claves únicas son únicas por tienda, no globales | Dos comercios pueden tener el mismo slug o el mismo SKU |
| 6 | El inventario lleva libro de movimientos | Permite reconstruir por qué el stock está donde está |
| 7 | Nada se borra de verdad | Un pedido borrado se lleva su factura, y una factura emitida no desaparece |
| 8 | Toda operación que mueve dinero o stock lleva llave de idempotencia | Reintentar no debe duplicar el efecto |
| 9 | Los consecutivos se generan con contador propio, nunca con `MAX + 1` | Dos peticiones simultáneas obtienen el mismo número |
| 10 | El borrado lógico entra en la llave única | Un producto borrado no debe bloquear su slug para siempre |
| 11 | Credenciales y secretos de terceros se guardan cifrados | La base de datos no es un lugar seguro para una llave de cobro |
| 12 | El carrito guarda cantidades, nunca precios | El total se recalcula siempre en el servidor |

### Idempotencia, en los tres puntos donde importa

El plan v1 resolvió bien la del webhook y dejó fuera las otras dos.

1. **Checkout.** El formulario lleva una llave de idempotencia generada al cargar la página. El pedido se crea con esa llave en una columna única por tienda, así que el doble clic o el botón de recargar del navegador choca con el índice en lugar de crear un segundo pedido y descontar el stock dos veces.
2. **Webhook.** El índice único sobre `webhook_eventos.evento_externo_id`, como ya estaba previsto.
3. **Facturación.** El índice único sobre `facturas.pedido_id`, que es lo que hace que un reintento de la cola choque en lugar de emitir dos facturas.

### Numeración concurrente

Tres consecutivos del sistema tienen que ser únicos por tienda y ninguno se puede generar leyendo el máximo y sumándole uno: con 150 usuarios simultáneos, dos peticiones leen el mismo máximo.

| Consecutivo | Exigencia | Cómo se genera |
| --- | --- | --- |
| Número de pedido | Único por tienda, puede tener huecos | Contador por tienda en su propia fila, incrementado con bloqueo dentro de la transacción del pedido |
| Número de factura | Único por tienda y serie, **sin huecos** | El mismo contador, pero tomado al momento de certificar, no al crear el pedido, para que un pedido que nunca se factura no deje un hueco |
| Número de nota de crédito | Único por tienda y serie, sin huecos | Contador independiente del de facturas |

La diferencia entre tolerar huecos y no tolerarlos no es un detalle: en los números de pedido un hueco es cosmético, en la numeración fiscal un hueco es algo que hay que explicarle a la SAT.

### Borrado lógico contra índices únicos

Un índice único sobre `(tienda_id, slug)` más `deleted_at` produce un comportamiento que el comercio percibe como un error del sistema: borra un producto, intenta crear otro con el mismo nombre y el sistema le dice que ya existe, pero no lo ve en ninguna parte. La llave única incluye `deleted_at`, de modo que varios registros borrados pueden compartir slug y solo hay uno vivo a la vez.

## Modelo de datos: plataforma, tenencia e identidad

El esquema queda en 34 tablas, de las cuales cinco son de plataforma y no llevan `tienda_id` porque están por encima de la tenencia.

### Plataforma

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `planes` | `id`, `nombre`, `slug`, `precio_mensual`, `limite_productos`, `limite_variantes_producto`, `limite_imagenes_producto`, `limite_empleados`, `comision_porcentaje`, `activo`, `orden` | Nulo en un límite significa sin límite. Sin `tienda_id`: es catálogo de plataforma |
| `suscripciones` | `id`, `tienda_id`, `plan_id`, `estado`, `inicia_at`, `termina_at`, `prueba_hasta`, `cancelada_at`, `motivo` | Una vigente por tienda más el historial. `estado`: `prueba`, `activa`, `vencida`, `suspendida`, `cancelada` |
| `administradores_plataforma` | `id`, `nombre`, `email` único global, `password`, `two_factor_secret`, `activo` | Tabla y guard propios. Sin `tienda_id` por diseño |
| `impersonaciones` | `id`, `administrador_id`, `tienda_id`, `motivo`, `iniciada_at`, `expira_at`, `terminada_at`, `ip` | Solo se inserta y se cierra. Es el registro que responde por qué la plataforma vio datos de un cliente |
| `auditoria` | `id`, `tienda_id` nulo, `actor_tipo`, `actor_id`, `administrador_real_id` nulo, `evento`, `recurso_tipo`, `recurso_id`, `datos` JSON, `ip`, `created_at` | `administrador_real_id` se llena cuando la acción ocurrió bajo impersonación |

### Tenencia

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `tiendas` | `id`, `nombre`, `slug` único global, `nit`, `regimen_fiscal`, `telefono`, `email`, `direccion`, `departamento_id`, `municipio_id`, `estado`, `moneda`, `deleted_at` | `regimen_fiscal`: `general` o `pequeno_contribuyente`. `estado`: `borrador`, `activa`, `suspendida`. El slug sí es único global: es la identidad pública |
| `tienda_apariencia` | `tienda_id` único, `logo_public_id`, `banner_public_id`, `color_primario`, `color_secundario`, `plantilla`, `mostrar_marca_plataforma` | Uno a uno con `tiendas`. `plantilla` es un enum de tres layouts, no un nombre de archivo que el comercio escriba |
| `tienda_configuraciones` | `id`, `tienda_id`, `clave`, `valor` | Lo que varía sin merecer columna: mensaje de agradecimiento, monto mínimo, texto de política de envíos. Único `(tienda_id, clave)` |
| `credenciales_pasarela` | `id`, `tienda_id`, `proveedor`, `llave_publica`, `llave_secreta`, `secreto_webhook`, `token_webhook` único global, `modo`, `verificada_at`, `activa` | Las tres últimas llaves se guardan cifradas. `token_webhook` es el identificador opaco que va en la URL del webhook de esa tienda |

El `token_webhook` es la pieza que hace posible el cobro con credenciales por tienda, y conviene entender por qué existe. Cada comercio registra en su pasarela una URL distinta, del tipo `/webhooks/recurrente/{token}`. Cuando llega un aviso, ese token identifica la tienda **antes** de verificar nada, y con eso se recupera el secreto correcto para validar la firma HMAC. Sin el token, la alternativa es probar la firma contra los diez secretos hasta que una calce, que es lento y además convierte el endpoint en un oráculo para adivinar secretos.

### Identidad

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `users` | `id`, `tienda_id`, `name`, `email`, `password`, `rol`, `activo`, `two_factor_secret`, `invitado_por`, `invitacion_aceptada_at` | Dueño y empleados. Único `(tienda_id, email)`. `rol`: `dueno`, `administrador`, `empleado` |
| `clientes` | `id`, `tienda_id`, `nombre`, `email`, `password`, `telefono`, `nit`, `email_verified_at`, `acepta_marketing`, `deleted_at` | Compradores. Único `(tienda_id, email)`: la misma persona puede ser cliente de dos tiendas con cuentas separadas. Desde el 05/12/2026 la llave es `(tienda_id, email, vigente)` por el borrado lógico de «Cerrar mi cuenta» (anexo del 04 y 05/12/2026) |
| `direcciones_cliente` | `id`, `cliente_id`, `tienda_id`, `nombre_contacto`, `telefono`, `departamento_id`, `municipio_id`, `direccion`, `referencia`, `es_principal` | La referencia importa en Guatemala, donde la dirección formal muchas veces no basta para entregar |

Tres guards, tres tablas, cero posibilidad de escalar de uno a otro: `web` para el personal del comercio, `cliente` para los compradores y `plataforma` para los administradores del SaaS. El rol se queda como columna con enum en lugar de una tabla de permisos granulares, porque con tres roles y policies por recurso alcanza, y una tabla de permisos que nadie configura es complejidad sin beneficio.

## Modelo de datos: catálogo y variantes

El catálogo cambia respecto del v1 en un punto: la variante deja de tener un nombre de texto libre y pasa a ser una combinación de valores de opción. Es lo que permite el selector de Talla × Color, marcar una combinación agotada y evitar que el comercio cree dos veces la misma.

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `categorias` | `id`, `tienda_id`, `nombre`, `slug`, `parent_id`, `orden`, `activa`, `imagen_public_id` | Único `(tienda_id, slug, deleted_at)`. `parent_id` permite un nivel de subcategoría |
| `productos` | `id`, `tienda_id`, `categoria_id`, `nombre`, `slug`, `descripcion`, `descripcion_corta`, `activo`, `destacado`, `meta_titulo`, `meta_descripcion`, `deleted_at` | Sin precio ni stock. Los dos campos `meta_` son para SEO de la vitrina |
| `opciones` | `id`, `producto_id`, `tienda_id`, `nombre`, `orden` | Talla, Color, Material. Máximo tres por producto. Único `(producto_id, nombre)` |
| `valores_opcion` | `id`, `opcion_id`, `tienda_id`, `valor`, `orden` | S, M, G. Único `(opcion_id, valor)` |
| `variantes` | `id`, `producto_id`, `tienda_id`, `sku`, `precio`, `precio_comparacion`, `costo`, `stock`, `peso_gramos`, `imagen_public_id`, `huella`, `activa`, `deleted_at` | Único `(tienda_id, sku, deleted_at)` y único `(producto_id, huella)`. `precio_comparacion` es el precio tachado. `costo` (03/12/2026, nulo = sin registrar) es el costo de compra: interno de la tienda, nunca en la vitrina; da el inventario a costo y la ganancia en Estadísticas |
| `variante_valores` | `variante_id`, `valor_opcion_id`, `tienda_id` | Pivote. Único `(variante_id, valor_opcion_id)` |
| `imagenes_producto` | `id`, `producto_id`, `tienda_id`, `public_id`, `orden`, `texto_alternativo` | El `public_id` de Cloudinary, no la URL. El texto alternativo es accesibilidad y SEO |
| `movimientos_inventario` | `id`, `variante_id`, `tienda_id`, `tipo`, `cantidad`, `stock_resultante`, `referencia_tipo`, `referencia_id`, `usuario_id`, `created_at` | Solo se inserta. `tipo`: `entrada`, `venta`, `devolucion`, `ajuste`, `liberacion` |

### La columna `huella` y por qué existe

Una tabla pivote no puede expresar la restricción que de verdad importa aquí: que no haya dos variantes con el mismo conjunto de valores. Un índice único sobre `(variante_id, valor_opcion_id)` impide repetir un valor dentro de una variante, pero no impide crear dos variantes que ambas sean Roja + Mediana.

La solución es materializar la combinación: `huella` guarda los identificadores de los valores ordenados y unidos, por ejemplo `12-47`, y lleva un índice único junto con `producto_id`. Se calcula al guardar la variante, en el mismo servicio, nunca en el controlador. Un producto sin opciones recibe una variante única con huella vacía, con lo que la regla de que el stock vive en las variantes se mantiene sin excepciones.

### Límite de combinaciones

Tres opciones con cinco valores cada una son 125 variantes, cada una con su SKU, su precio y su stock. Eso es un formulario que ningún comercio llena y una tabla que crece rápido en un plan gratuito de un giga. El generador de combinaciones propone la matriz completa pero permite desmarcar las que no existen, y el límite de variantes por producto del plan se verifica antes de guardar.

## Modelo de datos: carrito, pedidos y pagos

El carrito baja a la base de datos. En el v1 vivía en sesión, lo que lo hacía imposible de recuperar entre dispositivos y dejaba sin datos el correo de carrito abandonado.

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `carritos` | `id`, `tienda_id`, `cliente_id` nulo, `token` único, `estado`, `ultima_actividad_at`, `recordatorio_enviado_at`, `pedido_id` nulo | El `token` identifica al visitante sin cuenta por cookie. `estado`: `activo`, `convertido`, `abandonado` |
| `carrito_items` | `id`, `carrito_id`, `tienda_id`, `variante_id`, `cantidad` | Único `(carrito_id, variante_id)`. Sin precios, por la regla 12 |
| `pedidos` | `id`, `tienda_id`, `cliente_id`, `numero`, `llave_idempotencia`, `estado`, `subtotal`, `descuento`, `costo_envio`, `total`, `cupon_id` nulo, `comision_plataforma`, `metodo_entrega`, `departamento_id`, `municipio_id`, `direccion_entrega`, `referencia_entrega`, `nombre_facturacion`, `nit_facturacion`, `courier`, `guia_envio`, `notas`, `stock_liberado_at`, `deleted_at` | Único `(tienda_id, numero)` y único `(tienda_id, llave_idempotencia)`. `nit_facturacion` admite `CF` |
| `pedido_items` | `id`, `pedido_id`, `tienda_id`, `variante_id`, `nombre_producto`, `descripcion_variante`, `sku`, `cantidad`, `precio_unitario`, `costo_unitario`, `subtotal`, `cantidad_devuelta` | Nombre, descripción de la variante y SKU como texto: si el producto se borra, el pedido sigue legible. `costo_unitario` (03/12/2026) se congela al comprar, como el precio; nulo si la variante no tenía costo |
| `pedido_estados` | `id`, `pedido_id`, `tienda_id`, `estado_anterior`, `estado_nuevo`, `usuario_id` nulo, `nota`, `created_at` | Solo se inserta. Es lo que el comprador ve como seguimiento y lo que responde cuándo cambió qué y quién lo cambió |
| `pagos` | `id`, `pedido_id`, `tienda_id`, `metodo`, `estado`, `monto`, `moneda`, `referencia_externa`, `payload` JSON, `confirmado_at` | `metodo`: `tarjeta`, `cuotas`, `transferencia`, `contra_entrega`. `moneda` existe para que la verificación contra el webhook la pueda comparar |
| `comprobantes_transferencia` | `id`, `pago_id`, `tienda_id`, `public_id`, `validado_por`, `validado_at`, `rechazado_motivo` | La imagen que sube el comprador y la validación manual del comercio |
| `webhook_eventos` | `id`, `tienda_id` nulo, `proveedor`, `evento_externo_id` único, `tipo`, `payload`, `firma_valida`, `procesado_at`, `error` | Gana `tienda_id` respecto del v1, porque ahora el token de la URL permite resolverla antes de procesar |

### Estados del pedido

El flujo normal es `PENDIENTE` → `PAGADO` → `EN_PREPARACION` → `EN_RUTA` → `ENTREGADO`. Hay tres salidas laterales que el v1 no tenía modeladas del todo:

| Estado | Desde dónde se llega | Quién lo provoca |
| --- | --- | --- |
| `CANCELADO` | `PENDIENTE`, `PAGADO`, `EN_PREPARACION` | El comercio, el comprador antes de que salga, o la tarea que libera pedidos vencidos |
| `REVISION` | `PENDIENTE` | El sistema, cuando el pago se aprueba y el stock ya no alcanza. No se cancela solo porque hay dinero de por medio |
| `DEVUELTO` | `ENTREGADO` | El comercio, al registrar una devolución total. Una devolución parcial deja el pedido en `ENTREGADO` y se refleja en `cantidad_devuelta` del renglón |

El cambio de estado no es una columna que se actualiza y ya: cada transición se valida contra la tabla de transiciones permitidas y deja su fila en `pedido_estados`. Sin esa validación, un pedido puede pasar de `ENTREGADO` a `PENDIENTE` por un clic mal puesto en el panel.

## Modelo de datos: descuentos, devoluciones y facturación

`facturas` se convierte en `documentos_fiscales`, porque ahora el sistema emite dos tipos de documento y una devolución necesita el suyo.

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `cupones` | `id`, `tienda_id`, `codigo`, `tipo`, `valor`, `monto_minimo`, `inicia_at`, `termina_at`, `limite_usos`, `usos`, `limite_por_cliente`, `activo` | Único `(tienda_id, codigo)`. `tipo`: `porcentaje`, `monto_fijo`, `envio_gratis` |
| `cupon_usos` | `id`, `cupon_id`, `tienda_id`, `cliente_id`, `pedido_id`, `created_at` | Único `(cupon_id, pedido_id)`. Es lo que hace cumplir el límite por cliente y el límite total sin contar filas de pedidos |
| `devoluciones` | `id`, `pedido_id`, `tienda_id`, `numero`, `motivo`, `estado`, `monto_reembolsado`, `metodo_reembolso`, `autorizada_por`, `created_at` | Único `(tienda_id, numero)`. `estado`: `solicitada`, `aprobada`, `rechazada`, `completada` |
| `devolucion_items` | `id`, `devolucion_id`, `pedido_item_id`, `tienda_id`, `cantidad`, `monto`, `reingresa_stock` | No toda devolución reingresa inventario: un producto que volvió dañado se reembolsa pero no se revende |
| `documentos_fiscales` | `id`, `tienda_id`, `pedido_id`, `devolucion_id` nulo, `tipo_dte`, `principal` nulo, `serie`, `numero`, `uuid_autorizacion`, `fecha_certificacion`, `regimen`, `monto_gravable`, `monto_iva`, `total`, `nit_receptor`, `nombre_receptor`, `documento_origen_id` nulo, `xml`, `pdf_path`, `estado`, `intentos`, `error` | `tipo_dte`: `FACT`, `FPEQ`, `NCRE`. `estado`: `pendiente`, `certificado`, `anulado`, `error` |

### Los tres índices únicos del documento fiscal

La idempotencia del v1 descansaba en un índice único sobre `pedido_id`, que funcionaba mientras hubiera un solo documento por pedido. Con notas de crédito eso ya no se cumple: un pedido puede tener su factura y después una o dos notas de crédito parciales. Tres índices resuelven las tres garantías:

1. **Una sola factura por pedido.** La columna `principal` vale 1 en una factura y nulo en una nota de crédito, con índice único `(pedido_id, principal)`. MySQL permite varios nulos en un índice único, así que el pedido admite una factura y cuantas notas requiera. Es el índice que hace que un reintento de la cola choque en lugar de facturar dos veces.
2. **Una sola nota de crédito por devolución.** Índice único sobre `devolucion_id`.
3. **Numeración fiscal sin repetir.** Índice único sobre `(tienda_id, serie, numero)`.

### Cálculo del descuento

El cupón se aplica sobre el subtotal, nunca sobre el total con envío, y el orden de las operaciones queda fijo para que dos cálculos del mismo carrito den siempre el mismo resultado: subtotal de renglones, descuento del cupón, costo de envío (cero si el cupón es de envío gratis o el método es retiro en tienda), y total. El desglose del impuesto se hace al final sobre ese total, porque en Guatemala el precio ya lo lleva incluido, y eso se explica en la sección siguiente.

Un cupón validado al agregarse al carrito se vuelve a validar al crear el pedido. Entre un momento y otro puede haberse agotado, vencido o haber sido desactivado por el comercio, y la validación que cuenta es la de la transacción.

## Modelo de datos: logística, contenido y reseñas

| Tabla | Columnas principales | Notas |
| --- | --- | --- |
| `departamentos` | `id`, `nombre`, `codigo` | Catálogo nacional, 22 filas. Sin `tienda_id`: es compartido |
| `municipios` | `id`, `departamento_id`, `nombre`, `codigo` | Catálogo nacional, unos 340. También compartido |
| `tarifas_envio` | `id`, `tienda_id`, `departamento_id`, `municipio_id` nulo, `costo`, `dias_estimados`, `monto_envio_gratis` nulo, `activa` | Único `(tienda_id, departamento_id, municipio_id)`. Si `municipio_id` es nulo, la tarifa aplica a todo el departamento |
| `puntos_retiro` | `id`, `tienda_id`, `nombre`, `departamento_id`, `municipio_id`, `direccion`, `horario`, `activo` | Un pedido con `metodo_entrega` de retiro apunta a uno de estos y lleva costo de envío cero |
| `paginas` | `id`, `tienda_id`, `titulo`, `slug`, `contenido`, `publicada`, `orden`, `meta_titulo`, `meta_descripcion`, `deleted_at` | Único `(tienda_id, slug, deleted_at)`. El contenido es Markdown y se renderiza con todo HTML escapado (ver anexo de la fase 3) |
| `resenas` | `id`, `tienda_id`, `producto_id`, `cliente_id`, `pedido_id` nulo, `calificacion`, `comentario`, `estado`, `respuesta_comercio`, `created_at` | Único `(producto_id, cliente_id)`. `pedido_id` presente significa compra verificada. `estado`: `pendiente`, `aprobada`, `rechazada` |

### Resolución de la tarifa de envío

Va de lo específico a lo general, en cuatro pasos y sin inventar nunca un costo por defecto:

1. Si el método de entrega es retiro en punto, el costo es cero y aquí termina.
2. Busca tarifa activa para ese municipio exacto.
3. Si no hay, busca la del departamento, es decir la fila con `municipio_id` nulo.
4. Si tampoco hay, el pedido no se puede completar: el checkout le dice al comprador que esa zona no tiene cobertura y le avisa al comercio que falta configurarla.

Sobre la tarifa resuelta se aplica el envío gratis: si `monto_envio_gratis` está definido y el subtotal después del descuento lo alcanza, el costo baja a cero.

### Las reseñas y la moderación

Una reseña entra en estado pendiente y el comercio la aprueba. No es burocracia: una vitrina con reseñas abiertas sin moderar es un tablón de spam en una semana, y el comercio tiene derecho a no publicar un insulto. Lo que el comercio **no** puede hacer es editar el texto del cliente; puede aprobarlo, rechazarlo o responderlo, y esa asimetría es lo que mantiene las reseñas creíbles.

Solo un cliente con un pedido entregado de ese producto puede reseñarlo. Es una regla más estricta que la de Shopify y simplifica el problema: no hay reseñas anónimas que moderar en masa.

## Fiscalidad guatemalteca

Aquí está la corrección más importante al plan v1. El v1 trataba el régimen de pequeño contribuyente como un IVA de 5% que se desglosa igual que el de 12%, y no funciona así: son documentos distintos y uno de ellos no desglosa impuesto.

### Los dos regímenes producen dos documentos distintos

El régimen general cobra el 12% y le da crédito fiscal al comprador. El de pequeño contribuyente paga [5% sobre ingresos brutos sin deducciones](https://ivacalculator.com/guatemala/regimen-pequeno-contribuyente-iva-5/), y es un pago mensual del comercio a la SAT, no un impuesto que se le desglose al cliente en el documento: esas facturas [no generan crédito fiscal de IVA para sus clientes](https://www.prensalibre.com/?p=22266536). Por eso cada régimen emite su propio tipo de DTE: [el general emite FACT y el pequeño contribuyente emite FPEQ](https://livinginguatemala.com/es/tramites/factura-electronica-fel/).

|  | Régimen general | Pequeño contribuyente |
| --- | --- | --- |
| Tipo de DTE | `FACT` | `FPEQ` |
| Impuesto en el documento | IVA 12% desglosado | Sin desglose de impuesto |
| `monto_gravable` | Total ÷ 1.12 | Igual al total |
| `monto_iva` | Total − gravable | 0 |
| Crédito fiscal para el comprador | Sí | No |
| El 5% | No aplica | Lo declara y paga el comercio cada mes, fuera del sistema |

### El IVA se desglosa hacia adentro, no se suma encima

En Guatemala el precio al público ya lleva el IVA incluido, así que la factura no suma el impuesto sobre el total: lo separa de lo que el cliente ya pagó. Sobre un total de Q112 en régimen general, el gravable es Q100 y el IVA Q12.

El error que hay que evitar explícitamente es calcular el impuesto como total × 0.12, que sobre Q112 da Q13.44 y produce una factura por un monto distinto al cobrado. La operación correcta es dividir entre 1.12 y restar, con `bcmath` y no con flotantes.

El redondeo se hace una sola vez, al nivel del documento, no renglón por renglón. Redondear cada renglón y luego sumar produce un total que no coincide con el cobrado, por uno o dos centavos, y esa diferencia es exactamente lo que no se le puede explicar a nadie.

### Devoluciones: la Nota de Crédito

Una factura ya certificada no se edita. Para corregirla o revertirla existe la [Nota de Crédito, que sirve para anulaciones, descuentos o devoluciones sobre facturas emitidas](https://sovos.com/es/iva/reglas-fiscales/cumplimiento-del-iva-en-guatemala/). El sistema la emite cuando una devolución queda aprobada, con `tipo_dte` en `NCRE` y `documento_origen_id` apuntando a la factura que corrige. Una devolución parcial emite una nota por el monto devuelto, no por el total del pedido.

El catálogo completo de la SAT tiene diez tipos de DTE, entre ellos [factura, factura cambiaria, factura especial, factura de pequeño contribuyente, notas de crédito y débito, y recibos](https://edicomgroup.com/es/factura-electronica/guatemala). Chapishopy implementa tres: FACT, FPEQ y NCRE. Los demás no aparecen en un flujo de comercio electrónico al consumidor final.

### Dos valores que no van fijos en el código

El techo de ingresos del régimen de pequeño contribuyente subió con el Decreto 31-2024 y quedó ligado al salario mínimo, de modo que cambia cada año; las fuentes públicas no coinciden en la cifra vigente para 2026, entre [Q465,381.25](https://ivacalculator.com/guatemala/regimen-pequeno-contribuyente-iva-5/) y [Q500,285](https://livinginguatemala.com/es/tramites/pequeno-contribuyente/). Lo mismo vale para la tasa del IVA. Ambos viven en configuración, con su fecha de vigencia, y el valor exacto se confirma en la SAT antes de usarlo para avisarle a un comercio que está por salirse de su régimen.

### Dónde queda la frontera de lo simulado

Igual que en el v1, en un solo punto: el XML se arma con la estructura real del DTE y se guarda completo, pero el `uuid_autorizacion` se genera localmente en lugar de recibirlo de un certificador, porque certificar exige NIT y contrato. Pasar a producción es cambiar la implementación de una interfaz de certificación, no reescribir el módulo.

## Seguridad

Se mantiene todo lo del v1 y se agregan cuatro superficies que la capa SaaS trajo consigo. La decisión que define el alcance sigue en pie: la aplicación nunca recibe, procesa ni guarda números de tarjeta, y eso es lo que la mantiene fuera del alcance más exigente de PCI DSS.

### Aislamiento entre tiendas, ahora con una excepción diseñada

| Capa | Qué hace | Qué pasa si falla sola |
| --- | --- | --- |
| Middleware de tenencia | Resuelve la tienda activa y la deja en el contexto | Las demás capas siguen filtrando |
| Global scope en modelos | Añade `where tienda_id = ?` a toda consulta | Las policies siguen negando el acceso |
| Policies por recurso | Verifican que el recurso pertenezca a la tienda del usuario | El scope ya habría ocultado la fila |
| Pruebas automatizadas | Un test por recurso que intenta el acceso cruzado y espera un 403 | Detecta la regresión antes de desplegar |

Las tres reglas que acompañan a esas capas no cambian: el `tienda_id` jamás se lee de la petición en el panel, las rutas anidadas usan vinculación con ámbito, y toda consulta que salte Eloquent queda prohibida salvo revisión explícita.

La novedad es que ahora existe un actor sin `tienda_id`. La regla se formula así: **no hay forma de consultar sin ámbito de tienda; hay forma de cambiar de ámbito**. El administrador de plataforma no tiene consultas privilegiadas, tiene una sesión de impersonación que fija el ámbito a una tienda concreta y queda registrada. Lo único que ve sin ámbito son agregados de plataforma: cuántas tiendas, cuántos pedidos, cuánto facturado, nunca filas de un comercio.

### Credenciales de pasarela de terceros

Es dato nuevo y es el más sensible del sistema: con la llave secreta de un comercio se puede cobrar en su nombre.

| Control | Detalle |
| --- | --- |
| Cifrado en reposo | Llave secreta y secreto de webhook cifrados con una llave dedicada de la aplicación, no en claro en la base |
| Escritura sin lectura | El panel permite reemplazarlas pero nunca las devuelve; muestra los últimos cuatro caracteres y la fecha de verificación |
| Nunca en registros | Ni en logs, ni en reportes de excepción, ni en el `payload` que se guarda del webhook |
| Verificación al guardar | Se hace una llamada de prueba a la pasarela antes de marcarlas activas, para que el comercio no descubra en su primera venta que escribió mal una llave |
| Llave de cifrado aparte | Separada de `APP_KEY`, porque rotar `APP_KEY` por cualquier otra razón no debe dejar ilegíbles las credenciales de diez comercios |

### El webhook por tienda

El token de la URL identifica, no autentica. Es un identificador opaco, no un secreto en el que se pueda confiar: sirve para saber qué secreto usar, y después de eso el control real es el de siempre. Los seis controles del v1 se mantienen y se aplican con el secreto de esa tienda: firma HMAC SHA-256, ventana de tiempo en la firma, índice único de eventos, confirmación contra la API de la pasarela antes de marcar `PAGADO`, verificación de monto y moneda contra el pedido, y el total recalculado en el servidor.

Un control más, propio de la versión multi-tenant: el pedido referido por el evento tiene que pertenecer a la tienda del token. Si no coincide, el evento se registra con error y no se procesa. Sin esa verificación, el dueño de una tienda podría usar su propio token para marcar como pagados los pedidos de otra.

### Personalización sin ejecución de código

Dejar que un comercio personalice su vitrina es dejar que un desconocido meta contenido en la página que verán sus clientes. La regla es que nada de lo que el comercio escribe se interpreta como código:

| Lo que el comercio controla | Cómo se valida |
| --- | --- |
| Colores | Expresión regular de color hexadecimal, inyectados como variables CSS, nunca como bloque de estilos |
| Plantilla | Enum de tres valores que se resuelve a una vista existente, nunca un nombre de archivo que venga de la base |
| Logo y banner | Validación por contenido real del archivo y almacenamiento en Cloudinary, igual que las fotos de producto |
| Contenido de páginas | Markdown renderizado con el HTML de entrada escapado y enlaces inseguros bloqueados: el comercio no escribe HTML, así que no hay nada que sanear |
| Textos de configuración | Escapados por Blade como cualquier otro dato |

Lo que el comercio no controla en ningún caso es una plantilla Blade, un fragmento de PHP o un bloque de JavaScript propio. Un motor de temas de verdad, con plantillas que el inquilino edita, necesita un lenguaje aislado en caja de arena; eso es un proyecto en sí y aquí sería ejecución remota de código servida en bandeja.

### Abuso entre inquilinos y enumeración

Los límites por plan también son un control de abuso, no solo un modelo de negocio: acotan cuántas imágenes y cuántos registros puede crear una cuenta gratuita. A eso se suma limitación de tasa por tienda en los endpoints caros, búsqueda y carga de imágenes incluidas, para que una tienda no degrade a las otras nueve.

Los enlaces de confirmación de pedido que salen por correo llevan URL firmada con caducidad, en lugar de apuntar a un identificador secuencial. Un comprador sin sesión que recibe el correo puede ver su pedido; nadie puede recorrer pedidos ajenos cambiando el número.

## Flujos críticos

### La compra, de punta a punta

1. El comprador navega el catálogo público de la tienda, servido desde el caché de Redis, con la apariencia y la plantilla de ese comercio.
2. Agrega variantes al carrito. El carrito vive en base de datos, identificado por cookie si no hay sesión, y guarda identificadores y cantidades, nunca precios.
3. En el checkout elige envío o retiro, y si es envío, departamento y municipio. El servidor resuelve la tarifa y recalcula el total completo.
4. Si aplica un código de cupón, se valida contra vigencia, monto mínimo, límite de usos y límite por cliente.
5. Se crea el pedido en estado `PENDIENTE` y, en la misma transacción, **se descuenta el stock**. La llave de idempotencia del formulario impide que un segundo envío cree un pedido gemelo.
6. Según el método: la tarjeta va al sandbox de la pasarela del comercio; la transferencia pide subir comprobante; el contra entrega confirma de una vez.
7. El pago se confirma por webhook y se verifica contra la API de la pasarela. El pedido pasa a `PAGADO`.
8. Se encolan dos trabajos: la emisión del documento fiscal y el correo de confirmación. El carrito se marca convertido.
9. El comercio mueve el pedido por los estados logísticos hasta `ENTREGADO`, registrando courier y guía si aplica.

### El descuento atómico de inventario

Sigue siendo el problema técnico de verdad del proyecto y lo que la prueba de carga ataca directamente. Queda una unidad y dos compradores hacen checkout en el mismo instante: si el código lee el stock, comprueba que hay uno y luego descuenta, ambas peticiones leen 1, ambas pasan la comprobación y ambas descuentan. Con 150 usuarios simultáneos sobre el mismo producto eso no es hipotético.

Leer y descontar tienen que ser una sola operación indivisible. Dos mecanismos según el caso:

- **Un solo renglón**: una actualización condicional que descuenta donde el stock sea suficiente, y después revisa cuántas filas resultaron afectadas. Cero filas significa que no había stock y el pedido se rechaza. La comprobación y el descuento ocurren dentro de la misma sentencia.
- **Varios renglones**: una transacción que bloquea las filas de todas las variantes antes de tocarlas, **siempre en el mismo orden**, ordenadas por identificador. Si una petición bloquea A y luego B mientras otra bloquea B y luego A, la base de datos mata una por interbloqueo. Ordenar elimina esa posibilidad por construcción.

El stock se descuenta al crear el pedido, no al confirmarse el pago, porque entre una cosa y otra pasan minutos y durante esos minutos el producto estaría disponible para alguien más. A cambio, una tarea programada libera el stock de los pedidos que siguen en `PENDIENTE` pasado el plazo, con su movimiento de inventario de tipo `liberacion` y su fecha en `stock_liberado_at`, que es lo que impide liberar dos veces el mismo pedido.

### La certificación del documento fiscal

Se ejecuta en cola, nunca dentro de la petición web: si el certificador tarda, el comprador no debe quedarse mirando una pantalla cargando. El trabajo hace, en orden:

1. Valida el NIT del receptor o asigna `CF` si el comprador no dio uno.
2. Lee el régimen de la tienda y elige el tipo de DTE: `FACT` o `FPEQ`.
3. Calcula los montos según ese régimen, con el IVA desglosado hacia adentro en el general y sin desglose en el pequeño contribuyente.
4. Toma el consecutivo de la serie, dentro de la transacción, para que no queden huecos.
5. Arma el XML con la estructura del DTE y asigna el UUID de autorización.
6. Renderiza el PDF con su código QR de verificación y lo envía por correo.

### La devolución

1. El comercio registra la devolución indicando qué renglones y qué cantidades, y si cada uno reingresa a inventario.
2. Al aprobarla, el stock de los renglones marcados vuelve con su movimiento de tipo `devolucion`, y `cantidad_devuelta` del renglón se incrementa.
3. Se encola la emisión de la nota de crédito por el monto devuelto, apuntando a la factura original.
4. El reembolso del dinero queda fuera del sistema: con credenciales por tienda, el comercio lo ejecuta en su panel de la pasarela y el sistema registra el método y el monto. Pretender automatizarlo implicaría que la plataforma mueva fondos ajenos.

### El carrito abandonado

Una tarea programada busca carritos activos sin actividad por más de un día, con cliente identificado y sin recordatorio enviado, y encola un correo. Dos reglas lo mantienen honesto: un solo recordatorio por carrito, registrado en `recordatorio_enviado_at`, y nada de correos a quien no tiene su correo verificado o no aceptó recibirlos.

### Cuando algo falla

| Falla | Comportamiento |
| --- | --- |
| El webhook no llega | Una tarea programada consulta a la pasarela los pedidos pendientes recientes y concilia |
| El webhook llega dos veces | El índice único en `webhook_eventos` descarta el duplicado |
| El webhook apunta a un pedido de otra tienda | Se registra con error y no se procesa |
| El pago se aprueba pero el stock ya no alcanza | El pedido pasa a `REVISION` y se notifica al comercio. No se cancela solo: hay dinero de por medio |
| La certificación falla | El pedido sigue `PAGADO`, el documento queda en `error` y se reintenta. Un fallo de facturación no invalida una venta |
| El correo no sale | Se reintenta; la factura queda descargable desde la cuenta del comprador de todos modos |
| Las credenciales de la tienda caducan | Los métodos con tarjeta se ocultan en el checkout y el comercio recibe un aviso. Transferencia y contra entrega siguen funcionando |
| La suscripción vence | Periodo de gracia, avisos, y al cumplirse el plazo la vitrina se apaga con página de aviso y el panel queda en solo lectura |

## Infraestructura y costo Q0

Un solo host corre todo. La elección de una VM sobre un PaaS gratuito no es preferencia: los planes gratuitos de tipo PaaS suspenden el contenedor por inactividad, y un contenedor suspendido se lleva consigo el worker de colas y el scheduler, que es exactamente donde viven la facturación, los correos y la liberación de stock.

**Proveedor (decisión del responsable, 29/11/2026).** El plan era Oracle Cloud Always Free. La verificación de la cuenta pasó, pero la forma `VM.Standard.A1.Flex` no tuvo capacidad en ninguno de los tres dominios de disponibilidad de Ashburn, y la región principal de la cuenta no se puede cambiar. Azure for Students y el crédito de DigitalOcean del GitHub Student Pack piden un correo institucional, que no está disponible. Queda **Google Cloud con su prueba gratuita**: 300 dólares de crédito por 90 días, sin cargos mientras la cuenta siga en prueba. **Nunca se pasa a cuenta de pago**: al cerrarse la prueba, la VM se detiene, así que el respaldo fuera de la VM y la mudanza a otro servidor no son opcionales. Si Google rechaza la tarjeta, el respaldo es un VPS de Hetzner de unos 10 dólares al mes, también amd64.

**Capacidad del host.** VM `e2-standard-2`: **2 vCPU** (amd64, dos hilos de un mismo núcleo físico), **8 GB de RAM** y **30 GB** de disco. Los topes de memoria y CPU se diseñaron para la VM de Oracle de 12 GB y **se conservan sin recortar**: suman 6 400 MiB y dejan 1 792 MiB para el sistema operativo, Docker y la caché de disco. La construcción de imágenes en cada despliegue se cubre con 2 GiB de swap. El reparto, servicio por servicio, está en `docs/despliegue.md`, sección 2.1. Las imágenes son multiarquitectura (amd64 y arm64).

### Los servicios del `docker-compose`

| Servicio | Qué corre | Por qué está separado |
| --- | --- | --- |
| `nginx` | Proxy inverso y balanceo | Reparte entre las dos réplicas y termina el TLS |
| `app1`, `app2` | PHP-FPM con el código | Dos réplicas idénticas y sin estado. Es la prueba de que el estado quedó fuera del proceso |
| `mysql` | MySQL 8 publicado en `127.0.0.1:3312` | No en `0.0.0.0`: la base no se expone a la red |
| `redis` | Sesión, caché y colas | Sin esto, el carrito se pierde al rebotar de una réplica a otra |
| `worker` | `queue:work` con reintentos | Un proceso aparte para que una cola saturada no afecte el tiempo de respuesta de la web |
| `scheduler` | Las tareas programadas | Libera stock vencido, concilia pagos, envía recordatorios, vence suscripciones |

La sesión en Redis es obligatoria, no una optimización. Con dos réplicas y sesión en archivos, un comprador que agrega al carrito en `app1` y paga en `app2` llega al checkout con el carrito vacío. Las imágenes van a Cloudinary por la misma razón: un archivo escrito en el disco de una réplica no existe para la otra.

### HTTPS sin dominio propio

Sin dominio, Let's Encrypt no emite certificado para una dirección IP. La solución gratuita es un subdominio de un servicio de DNS dinámico como DuckDNS y un certificado por desafío DNS. Da HTTPS real, con candado, desde el teléfono del evaluador.

Y tiene un beneficio inesperado que vale la pena aprovechar: ese mismo método permite emitir un certificado comodín. Es decir, que la opción de subdominio por tienda queda técnicamente disponible sin costo más adelante, y la decisión de abstraer la resolución de tenencia en un middleware se paga sola: cambiar de `/tienda/mi-comercio` a `mi-comercio.tiendauniversal.duckdns.org` es cambiar la estrategia de resolución, no las rutas.

### Correos reales sin dominio propio

Resend sin dominio verificado solo entrega a la propia dirección verificada de la cuenta, lo que no alcanza para que el evaluador reciba su factura en su propio buzón. Dos salidas, ambas gratuitas:

| Opción | Alcance | Límite |
| --- | --- | --- |
| SMTP de Gmail con contraseña de aplicación | Entrega a cualquier destinatario | Unos cientos de correos al día. El remitente aparece como la cuenta de Gmail |
| Proveedor transaccional con remitente único verificado | Entrega a cualquier destinatario | Unos cientos al día en el plan gratuito |

La recomendación es SMTP de Gmail para la demostración, porque se configura en cinco minutos y entrega de verdad. Lo importante del diseño es que esto vive detrás del sistema de correo de Laravel: migrar a Resend con dominio propio en producción es cambiar variables de entorno, no código. Conviene verificar que la cuenta de Gmail admita contraseñas de aplicación antes de depender de ello.

### Respaldos y observabilidad

Una plataforma que guarda pedidos y documentos fiscales de terceros necesita respaldos aunque sea un proyecto académico. Un volcado diario de MySQL al almacenamiento de objetos del mismo tier gratuito, con retención de siete días, más el registro de errores de Laravel y un monitor de disponibilidad gratuito. Nada de esto cuesta y la ausencia de los tres es lo primero que se nota cuando algo se cae.

### Prueba de carga

k6 se corre desde la laptop contra el entorno, no desde el mismo host: un generador de carga que compite por CPU con la aplicación mide su propia saturación. Con 2 núcleos, 150 usuarios saturan el CPU: la latencia sube y no cuenta. El criterio de éxito, escrito antes de correrla, está en `docs/prueba-de-carga.md`, sección "Criterio de éxito en la VM". El escenario que importa no es navegar el catálogo, es 150 usuarios peleando por el último artículo del mismo producto. El resultado que se reporta son dos números: cuántos pedidos se crearon y cuánto stock quedó. Si el segundo es negativo, el descuento atómico no funciona, por bonitas que sean las gráficas de latencia.

### Costos reales si esto sale a producción

El desarrollo y la demostración son Q0. Operarlo de verdad tiene estos costos, y hay dos que no se pueden evitar: el certificador FEL y la comisión de la pasarela.

| Concepto | Costo aproximado | Nota |
| --- | --- | --- |
| Dominio propio | Q90 a Q150 al año | Desbloquea correo con dominio, subdominio por tienda y certificado comodín |
| Hosting | Q0 durante los 90 días de la prueba de Google Cloud; unos US$10 al mes en un VPS equivalente (Hetzner) | La prueba pide tarjeta solo para verificar identidad y se cierra a los 90 días o al agotar el crédito |
| Certificador FEL con API | [Q100 a Q500 al mes según proveedor y volumen](https://livinginguatemala.com/es/formar-empresa/fel-providers-comparacion/) | Lo paga cada comercio, no la plataforma |
| Pasarela de pagos | Comisión por transacción, a cotizar directamente | La paga cada comercio con su propia cuenta |
| Correo transaccional | Q0 hasta unos miles de correos al mes | Con dominio propio verificado |
| Imágenes | Q0 en el plan gratuito de Cloudinary | Diez tiendas pequeñas caben de sobra |

Un detalle del certificador que conviene tener claro, porque cambia la conversación con un comercio: la SAT ofrece certificación gratuita por su Agencia Virtual, y [la usa la gran mayoría de los contribuyentes](https://ivacalculator.com/guatemala/fel-factura-electronica-dte/). Pero la vía gratuita es manual, y para emitir desde un comercio electrónico se necesita API, que es justamente [lo que diferencia a los certificadores de paga](https://livinginguatemala.com/business-formation/fel-providers-comparison/). Las tarifas citadas son aproximadas y se confirman con cada proveedor.

Y una validación del diferenciador del proyecto, por si hacía falta: [Shopify Payments no está disponible en Guatemala](https://community.shopify.com/t/pagos-en-guatemala/32906), y la forma en que hoy se resuelve la facturación en una tienda Shopify guatemalteca es una aplicación de terceros que [emite el DTE de cada pedido usando la cuenta de certificador del propio comercio](https://apps.shopify.com/facturemos). Es el mismo modelo de credenciales por tienda que eligió este proyecto, lo cual es buena señal.

## APIs y servicios externos

El sistema ya se apoya en cuatro servicios externos: Cloudinary para imágenes, la pasarela para cobros, el correo transaccional y el certificador FEL. Hay cuatro más que mejoran el producto, son gratuitos y entran sin desviar el plan.

| Servicio | Qué aporta | Fase |
| --- | --- | --- |
| Consulta de NIT o CUI | El comprador escribe su NIT y el nombre de facturación se llena solo. Menos facturas con el nombre mal escrito | 6 |
| Mapa y geocodificación con OpenStreetMap | El comprador marca su casa en un mapa además de escribir la referencia. En Guatemala la dirección formal muchas veces no alcanza para entregar | 4 |
| Feeds de catálogo para Facebook, Instagram y Google | El catálogo de cada tienda se publica como XML y se sincroniza con esos canales. Es la función de Shopify que más vende | 8 |
| Protección contra bots en formularios | Registro, inicio de sesión y checkout dejan de ser blanco de automatización | 9 |

### El NIT en el checkout, con un cambio reciente que importa

Desde 2025 el CUI del DPI funciona como NIT: la [Resolución SAT-DSI-393-2025 armonizó ambos números](https://livinginguatemala.com/es/tramites/cui-nit-consulta/) y la SAT confirmó que [el receptor puede dar cualquiera de los dos y recibir su factura a nombre suyo](https://agn.gt/?p=428980). Para el checkout eso significa que el campo de facturación tiene que aceptar tres cosas: `CF`, un NIT y un CUI de 13 dígitos.

Y tiene una consecuencia directa en la validación: el software que se integra con FEL debe [admitir NIT de longitud variable, de 8, 9 o 13 dígitos, en lugar de codificar una regla fija de 8](https://lookuptax.com/docs/es/numero-identificacion-fiscal/guia-nit-cui-guatemala). Una validación de ocho dígitos rechazaría hoy a la mayoría de compradores.

Sobre la consulta en sí: la SAT tiene un [portal público y gratuito de consulta CUI-NIT](https://livinginguatemala.com/es/tramites/nit-con-dpi-guatemala/), pero es un portal para personas, no una API documentada para programas. Quien sí ofrece consulta de NIT por API es el certificador, dentro de su servicio de paga. Así que esto se diseña igual que la certificación: una interfaz `ConsultorNit` con dos implementaciones, una local que valida formato y acepta `CF`, y otra que pregunta al certificador en producción. Raspar el portal de la SAT no es opción: se rompe al primer cambio de la página y no es un uso previsto de ese servicio.

La documentación técnica del régimen FEL que publica la SAT es también la fuente para armar el XML del DTE con la estructura real, que es lo que el proyecto hace aunque la certificación quede simulada.

### Lo que queda fuera y por qué

| Servicio | Por qué no |
| --- | --- |
| API de WhatsApp para notificaciones | Exige cuenta de empresa verificada ante Meta y tiene costo por mensaje. El enlace `wa.me`, que es gratuito, cubre la necesidad del proyecto |
| APIs de rastreo de los couriers | Requieren contrato comercial con cada uno. El sistema guarda número de guía y arma el enlace público de rastreo, que logra lo mismo sin integración |
| Motor de búsqueda dedicado | La búsqueda de texto completo de MySQL alcanza para diez tiendas. Un contenedor más en un host gratuito cuesta más de lo que aporta |

Un principio común a los tres descartes y a los cuatro que sí entran: ningún servicio externo puede quedar en el camino crítico de una compra. Si el mapa no carga, el comprador escribe su dirección igual. Si la consulta de NIT falla, se factura con lo que el comprador escribió. Una tienda que no puede vender porque un tercero está caído es una tienda rota.

## Plan de fases revisado

Once fases en lugar de diez. La capa SaaS entra en la fase 1 y las devoluciones ganan fase propia; el resto conserva el orden del v1, que estaba bien razonado.

| # | Fase | Qué se construye | Está lista cuando |
| --- | --- | --- | --- |
| 0 | Entorno | PHP, Laravel, MySQL, repositorio | Laravel responde en el navegador contra MySQL |
| 1 | Fundación multi-tenant y plataforma | Migraciones base, los tres guards, trait de global scope, policies, borrado lógico, planes, suscripciones, super-admin e impersonación | Un test prueba el acceso cruzado entre tiendas y recibe 403, y otro comprueba que una impersonación queda registrada y caduca |
| 2 | Catálogo | Categorías, productos, opciones y valores, generador de combinaciones, carga a Cloudinary, panel | Una tienda publica un producto con dos opciones y seis variantes con foto, y el límite del plan rechaza la séptima |
| 3 | Vitrina pública | Portada por slug, listado, detalle con selector de variantes, buscador, carrito persistente, páginas de contenido, apariencia, caché en Redis | Dos tiendas muestran catálogos y apariencias distintas, y el carrito sobrevive a cerrar el navegador |
| 4 | Checkout y logística | Departamentos y municipios, tarifas, puntos de retiro, cupones, creación de pedido con descuento atómico e idempotencia | Dos compras simultáneas de la última unidad: una pasa y la otra se rechaza limpiamente. El doble clic no crea dos pedidos |
| 5 | Pagos | Credenciales por tienda, webhook con token y firma, transferencia con comprobante, contra entrega | Un pago en sandbox mueve el pedido a `PAGADO` sin intervención, y un webhook con firma inválida o de otra tienda se rechaza |
| 6 | Facturación FEL | Cálculo por régimen, XML del DTE, PDF con QR, cola asíncrona | El comprador descarga su factura con el desglose correcto, probado en los dos regímenes |
| 7 | Devoluciones | Registro de devolución, reingreso de stock, nota de crédito | Una devolución parcial reingresa el stock marcado y emite una NCRE por el monto devuelto |
| 8 | Correos y canales | Correo transaccional, carrito abandonado, reseñas, feed XML de catálogo, enlace de WhatsApp | Llega un correo real a una bandeja real con la factura adjunta |
| 9 | Endurecimiento y carga | `docker-compose` propio, Nginx con dos réplicas, cabeceras de seguridad, límites de tasa, k6 | Reporte de k6 con 150 usuarios simultáneos y el inventario íntegro |
| 10 | Despliegue y documentación | Google Cloud, HTTPS, espejo del repositorio, manual y documento final | El evaluador entra desde su teléfono y completa una compra |

### Por qué este orden

La fase 1 crece respecto del v1 y absorbe la capa SaaS por una razón estructural: el tercer guard cambia la forma de la autenticación, y el estado de la suscripción condiciona middleware que después toca todas las rutas. Agregarlo en la fase 8 significa volver a pasar por cada ruta ya escrita.

Las variantes combinatorias van en la fase 2, antes de la vitrina, porque el selector de la página de producto se construye sobre ese modelo. Al revés se escribe dos veces.

Los pagos siguen después del checkout, porque un webhook necesita un pedido al que referirse. La facturación sigue a los pagos, porque se dispara cuando un pedido queda pagado. Y las devoluciones van después de la facturación, porque una nota de crédito necesita una factura que corregir.

La prueba de carga sigue al final a propósito: medir un sistema a medio construir no dice nada, y el descuento atómico solo se estresa de verdad con el checkout completo.

### Si el tiempo aprieta

Vale la pena tener decidido de antemano qué se sacrifica, porque esa decisión tomada a las dos de la mañana sale mal. La cadena que el evaluador recorre no admite recortes: aislamiento, catálogo con variantes, checkout con envío, descuento atómico, pago por webhook, factura con desglose correcto, correo real.

Lo que sí se puede recortar, en este orden: reseñas, carrito abandonado, puntos de retiro, páginas de contenido, cupones y el feed XML. Ninguno de los seis aparece en el recorrido de evaluación y todos quedan como trabajo futuro legítimo. Las devoluciones son el caso intermedio: no están en el recorrido, pero sin ellas el sistema emite facturas que nunca se pueden corregir, y eso sí se nota en una defensa.

## Riesgos, decisiones abiertas y lo inmediato

### El riesgo que puede tumbar la fase 5

El acceso al sandbox de la pasarela depende de que la pasarela lo conceda, y eso no está bajo control del proyecto: puede exigir alta como comercio, NIT o verificación. Si llega a faltar, la fase 5 se queda sin el único método de pago que demuestra el webhook.

La mitigación se diseña ahora y cuesta poco: el cobro vive detrás de una interfaz con tres implementaciones, la de la pasarela real, la de sandbox y un simulador local que firma sus propios webhooks con el mismo algoritmo. El simulador no es una trampa, es una implementación más de la misma interfaz, y ejercita el código de verificación de firma, idempotencia y conciliación exactamente igual. Conviene conseguir el sandbox cuanto antes, pero el proyecto no puede quedar detenido esperando una respuesta.

### Otros riesgos

| Riesgo | Mitigación |
| --- | --- |
| El repositorio institucional no es alcanzable desde la nube | El despliegue tira de un espejo público, no del GitLab interno. Ya estaba previsto como tarea de la fase 10; conviene crear el espejo antes, no al final |
| La capacidad del tier gratuito de Oracle varía por región y la cuenta pide tarjeta para verificar identidad | Se materializó: sin capacidad A1 en Ashburn. Se pasó a la prueba gratuita de Google Cloud (29/11/2026) |
| La prueba de Google Cloud se cierra a los 90 días o al agotar el crédito, y la VM se detiene | Respaldo diario copiado fuera de la VM y procedimiento de mudanza a otro servidor, probado antes de que haga falta |
| Las contraseñas de aplicación de la cuenta de correo pueden no estar disponibles | Verificar el envío real en la fase 1, con un correo de prueba, no en la fase 8 |
| Once fases con un solo desarrollador | El recorte está decidido de antemano, en la sección anterior |

Los tres primeros riesgos tienen la misma forma y la misma lección: son dependencias externas que se descubren tarde. Las tres se prueban en la fase 1 con un experimento de media hora cada una, aunque no se usen hasta el final.

### Decisiones abiertas

Ninguna bloquea la fase 1, pero conviene cerrarlas antes de la fase que las toca.

1. **Productos exentos o con impuestos especiales.** El modelo asume que todo producto tributa al régimen de su tienda. Bebidas alcohólicas, combustibles y productos exentos tienen reglas propias. La propuesta es declararlo fuera de alcance y documentarlo, no modelarlo a medias.
2. **Una cuenta de comprador por tienda, o una sola para toda la plataforma.** El diseño actual es una por tienda, que es lo que hace Shopify y lo que mantiene el aislamiento limpio. La alternativa, cuenta única de plataforma, es más cómoda para el comprador y rompe la premisa de que los datos de un comercio no se comparten.
3. **API pública por tienda.** El v1 mencionaba exponer una API sin decir para quién. La propuesta es que no haya API pública en esta versión: el feed XML de catálogo cubre la integración con canales y nada más la necesita.
4. **Composición de los datos de prueba.** Diez tiendas, unos 50 clientes por tienda e historial de pedidos. Falta definir la mezcla: cuántos productos por tienda, cuántos con variantes, qué reparto de estados de pedido y cuántas tiendas en cada régimen fiscal, porque la demostración de los dos tipos de documento necesita al menos una de cada uno.

### El primer bloque de migraciones

El orden importa porque cada tabla depende de las anteriores:

1. `departamentos` y `municipios`, que no dependen de nada y los necesita casi todo lo demás.
2. `planes`.
3. `tiendas`.
4. `suscripciones`, `tienda_apariencia` y `tienda_configuraciones`.
5. `administradores_plataforma` e `impersonaciones`.
6. `users`, `clientes` y `direcciones_cliente`.
7. `auditoria`.

Y con las migraciones, las cuatro piezas de código que hacen que todo lo que venga después herede el aislamiento sin pensarlo: el trait que aplica el global scope de tienda, el middleware que resuelve la tienda activa con sus tres estrategias, la configuración de los tres guards, y el primer test de acceso cruzado que debe devolver 403.

Ese test se escribe antes de que haya recursos que proteger, y falla. Está bien que falle: es el que define lo que significa estar listo.

## Anexo: notas de implementación de la fase 1

Este anexo registra dónde el código difiere del texto anterior y por qué. No cambia ninguna decisión cerrada; las marcadas como **pendiente** esperan confirmación.

### Corrección técnica: borrado lógico dentro de la llave única

En MySQL dos `NULL` nunca chocan dentro de un índice único. Por eso `UNIQUE(slug, deleted_at)` **no** impide dos filas vivas con el mismo slug: ambas tienen `deleted_at` nulo y el índice las acepta. La intención del diseño (varios borrados pueden compartir slug, solo uno vivo a la vez) se implementa con una columna generada:

- `vigente TINYINT NULL GENERATED ALWAYS AS (IF(deleted_at IS NULL, 1, NULL)) STORED`
- `UNIQUE(slug, vigente)` en `tiendas`; en tablas por tienda será `UNIQUE(tienda_id, slug, vigente)`.

`SlugTiendaUnicoTest` lo comprueba. La misma técnica aplica a `categorias`, `productos`, `variantes` y `paginas` en sus fases.

### Columnas que el código agrega a las del diseño

| Tabla | Columnas | Para qué |
| --- | --- | --- |
| `planes` | `descripcion` | Texto de la página de planes |
| `tiendas` | `vigente` | La llave única descrita arriba |
| `users`, `administradores_plataforma` | `dos_factores_secreto`, `dos_factores_codigos_recuperacion`, `dos_factores_confirmado_at`, `dos_factores_ultimo_paso`, `ultimo_acceso_at`, `remember_token` | Doble factor completo (secreto cifrado, códigos de recuperación como hash, protección contra reutilizar un código). **Pendiente:** el diseño dice `two_factor_secret`; se usó español por la sección 3 de `CLAUDE.md` |
| `impersonaciones` | `usuario_id`, `user_agent`, `motivo_fin` | A quién se impersonó, desde dónde y cómo terminó (caducada, finalizada, sesión de plataforma cerrada) |
| `auditoria` | `impersonacion_id`, `user_agent` | Enlazar cada acción con la sesión de soporte que la produjo |
| `tienda_apariencia` | `id`, `timestamps` | Convención de Eloquent |

### Decisiones de implementación

- `auditoria.actor_tipo` toma el nombre del guard (`web`, `cliente`, `plataforma`) o `sistema` para tareas programadas. `administrador_real_id` solo se llena bajo impersonación; cuando el administrador actúa en su propio panel, aparece como `actor_tipo = plataforma`.
- `tiendas.estado = suspendida` tiene el mismo efecto que una suscripción suspendida: vitrina apagada y panel en solo lectura. `borrador` deja el panel completo y la vitrina responde 404.
- El estado de la suscripción se calcula también al leerlo (`Suscripcion::estadoEfectivo()`): una activa con la fecha cumplida se trata como vencida y una vencida sin gracia como suspendida, aunque la tarea `suscripciones:actualizar-estados` todavía no haya corrido.
- Días de prueba (14) y de gracia (7) viven en `config/plataforma.php`. Un plan de paga empieza en `prueba`; el gratuito, `activa` sin fecha de fin. El registro público usa el plan `gratis`.
- `limite_empleados` no cuenta al dueño.
- La resolución por dominio propio lanza una excepción explícita si se elige, porque la tabla de dominios aún no existe.

### Decisiones tomadas (25/11/2026, por delegación del responsable)

1. **Correo de `users` único global**, no por tienda: el inicio de sesión y la recuperación de contraseña del panel solo piden correo. Si más adelante una persona debe trabajar en dos tiendas, se agrega la elección de tienda al ingresar y se cambia el índice.
2. **Precios provisionales** de Emprendedor (Q149) y Comercio (Q449) se mantienen hasta tener precios comerciales.
3. **Columnas de doble factor en español** (`dos_factores_*`), por la sección 3 de `CLAUDE.md`.
4. **Rol `administrador`**: gestiona el catálogo igual que el dueño; no administra usuarios, datos de la tienda ni credenciales. El `empleado` consulta el catálogo (y desde el 05/12/2026 despacha pedidos: anexo del 04 y 05/12/2026).
5. **Plantillas** `clasica`, `moderna`, `minimalista`.
6. **Sin dependencias nuevas**: el doble factor se configuraba con la clave o el enlace `otpauth://` (después de la fase 3 se autorizó `bacon/bacon-qr-code` y se agregó el QR); sesión, caché y colas siguen en base de datos hasta la fase 9, donde entra Redis.
7. **Códigos INE de municipio**: quedan vacíos hasta cargar una fuente oficial.

## Anexo: notas de implementación de la fase 2

- **Huella con borrado lógico.** El índice es `UNIQUE(producto_id, huella, vigente)` en lugar de `(producto_id, huella)`, para que una combinación borrada se pueda volver a crear. Igual con `UNIQUE(tienda_id, sku, vigente)` y los slugs de productos y categorías.
- **`variantes.stock` es `UNSIGNED`**: la base rechaza un stock negativo aunque una ruta futura olvide la regla. Solo lo cambia `ServicioInventario`, con sentencia atómica (`decrement` condicionado a `stock >= cantidad` y revisión de filas afectadas) y su fila en `movimientos_inventario`.
- **`movimientos_inventario.nota`** se agrega para explicar ajustes manuales; `variante_valores` lleva `id` por convención de Eloquent.
- **Opciones.** Una opción nueva solo se agrega mientras el producto no tenga variantes combinadas (cambiaría todas las huellas); si tenía su variante única con stock en cero, esa variante se borra. Valores nuevos se agregan siempre. Una opción solo se elimina si ningún registro (ni borrado) usa sus valores, para que el historial siga legible.
- **Publicar** exige al menos una variante activa. La foto no es obligatoria.
- **Imágenes.** `AlmacenCloudinary` sube por la API firmada con el cliente HTTP de Laravel (sin paquete). Sin credenciales se usa `AlmacenSimulado`, que no guarda el archivo en ninguna parte. El contenido se valida con `finfo` y `getimagesize`; SVG rechazado; nombre generado (ULID); máximo 5 MB y 6 por petición; límite de imágenes del plan. La imagen de categoría (`imagen_public_id`) queda para la fase 3.
- **Acceso cruzado en el panel.** Un modelo con ámbito que no se encuentra responde 403, tanto si es de otra tienda como si no existe: no se revela qué ids existen.
- **Orden de middleware.** La tenencia (`impersonacion`, `tienda.activa`, `tienda.publica`) corre antes de `SubstituteBindings`; si no, `{producto}` se buscaría sin tienda activa. Las pruebas reinician el contexto en cada petición para detectar este tipo de error.

## Anexo: notas de implementación de la fase 3

- **Carrito.** `carritos.token` guarda el SHA-256 del token, no el token: con la base sola no se suplanta a un visitante. El token (40 caracteres aleatorios) viaja en una cookie **por tienda** (`carrito_{tienda_id}`), cifrada por Laravel, `HttpOnly`, `SameSite=Lax`, de 30 días y renovada con cada cambio. Ver la vitrina no crea carritos; se crean al agregar el primer producto. `pedido_id` queda sin llave foránea hasta que exista `pedidos` (fase 4).
- **Renglones del carrito.** Quitar un renglón lo elimina físicamente: es una cantidad, no un registro de negocio (la regla 11 enumera productos, variantes, pedidos, tiendas, páginas y categorías). El carrito sí se conserva con su estado. Revisar el stock al agregar es orientación para el comprador; el descuento atómico es del pedido.
- **Resumen del carrito.** Se recalcula en cada vista con `bcmath` y los precios vigentes. Solo suman los renglones vendibles; un producto despublicado, una variante inactiva o sin stock suficiente se muestra con su aviso y no suma.
- **Visible en la vitrina.** Producto `activo`, con al menos una variante `activa`, sin borrar y sin categoría (o categoría superior) apagada. El listado de una categoría incluye sus subcategorías visibles.
- **Selector de variantes.** El navegador recibe opciones, valores, huella, precio y disponibilidad de cada variante; **nunca el stock exacto**. La huella se arma igual que en el servidor (ids ordenados unidos con guion). Sin JavaScript, un `<select>` con todas las combinaciones.
- **Búsqueda.** Índice `FULLTEXT(nombre, descripcion_corta, descripcion)` en modo booleano: cada término es obligatorio y admite prefijo. Solo se usan letras y números de 3 o más caracteres (el mínimo de InnoDB), hasta 6 términos; los operadores que escriba el usuario se descartan. Orden por nombre (ordenar por relevancia exigiría SQL crudo). Límite de tasa: 30 por minuto por visitante y 600 por tienda. InnoDB actualiza ese índice al confirmar, así que sus pruebas usan `DatabaseTruncation` en lugar de una transacción.
- **Caché de la vitrina.** Mientras no hay Redis, `CacheVitrina` usa el store configurado con una versión por tienda dentro de cada llave; invalidar es cambiar la versión (al momento y otra vez al confirmar la transacción). La invalidan los eventos de los modelos del catálogo, la apariencia, las páginas y `ServicioInventario` (el stock cambia con sentencias que no disparan eventos). Duración en `plataforma.cache_vitrina_minutos` (10). La búsqueda no se guarda en caché.
- **Deserialización de la caché.** `cache.serializable_classes` es una lista blanca de las clases que guarda la vitrina, no `true`. El store `array` de las pruebas serializa como los reales, para que una clase fuera de la lista falle en pruebas.
- **Apariencia.** Colores validados con `^#[0-9A-F]{6}\z` (no `$`, que acepta un salto de línea final), guardados en mayúsculas y validados otra vez al imprimirse (`TemaVitrina`). Se inyectan como variables CSS en un `<style nonce>`, con el color de texto legible calculado por contraste WCAG y una "tinta" para texto sobre blanco. La plantilla se resuelve con un `match` del enum a un componente Blade. Logo y portada van por `AlmacenImagenes` con `ImagenSegura`. Solo el dueño la cambia.
- **Páginas en Markdown (cambia el diseño).** El diseño pedía sanear HTML con lista blanca al guardar. El responsable decidió eliminar la clase de problema en lugar de defenderse de ella: un saneador escrito a mano falla por familias de ataque (mutaciones del navegador al reparar HTML roto) que no se descubren probando trucos conocidos. Las páginas se escriben en **Markdown** y se guardan tal cual; al mostrarse, `RenderizadorMarkdown` (`league/commonmark`, declarado en `composer.json`) las convierte con `html_input = escape` (toda etiqueta escrita llega como texto), `allow_unsafe_links = false`, límites de anidamiento y de delimitadores, enlaces externos con `rel="nofollow noopener noreferrer"` e imágenes reducidas a su texto alternativo. Se renderiza al mostrar y se guarda en la caché de la vitrina, para que un ajuste del renderizador alcance a todas las páginas. El panel ofrece barra de formato, guía y vista previa. La migración `convertir_paginas_a_markdown` pasó a Markdown las páginas guardadas con el saneador anterior. Tope de 20 páginas por tienda. Dueño y administrador las gestionan; el empleado consulta.
- **Publicar la tienda.** El dueño la abre desde el tablero (de `borrador` a `activa`) si tiene al menos un producto visible, y puede ocultarla (de vuelta a `borrador`). Una suspendida solo la reactiva la plataforma. Cada cambio queda en auditoría.
- **Imagen de categoría.** Misma validación y almacén que las fotos de producto; se muestra en la portada.
- **Pruebas.** `TestCase` también descarta el controlador guardado en cada ruta entre peticiones: sin eso, la segunda petición de una prueba reutilizaba servicios con el contexto de tienda de la primera.

## Anexo: notas de implementación de la fase 4

- **Tabla `contadores`** (agregada con autorización del responsable): `(tienda_id, clave, valor)`, única por `(tienda_id, clave)`. `ServicioContadores::siguiente()` solo corre dentro de una transacción y bloquea la fila. Hoy la usa el número de pedido (`pedidos`); las series de factura y de nota de crédito usarán la misma tabla con otra clave.
- **Tarifas de envío.** La unicidad de zona usa la columna generada `municipio_clave = IFNULL(municipio_id, 0)`: con `UNIQUE(tienda_id, departamento_id, municipio_id)` dos tarifas "para todo el departamento" no chocarían, porque dos NULL nunca chocan. Las tarifas y los puntos de retiro no se borran: se desactivan.
- **Columnas agregadas a `pedidos`:** `punto_retiro_id` (el diseño dice que el pedido de retiro "apunta a uno de estos"). El número y la llave de idempotencia son únicos por tienda sin `vigente`: nunca se reutilizan, ni tras un borrado lógico.
- **Creación del pedido** (`ServicioPedidos::crearDesdeCarrito`): una transacción con orden de bloqueo fijo (carrito → variantes ordenadas por id → cupón → contador). El total se recalcula desde la base; los renglones congelan nombre, descripción de la variante, SKU y precio; el stock se descuenta con `ServicioInventario::descontar()`.
- **Idempotencia ligada al carrito.** Si la llave ya existe y su pedido es el del mismo carrito, se devuelve ese pedido; si es de otro carrito, se rechaza sin revelar nada. El doble clic simultáneo con la misma llave espera el bloqueo del carrito y recibe el mismo pedido.
- **Comprador sin cuenta.** Queda como `cliente` de la tienda, identificado por correo, con contraseña aleatoria hasta que exista la cuenta del comprador. Los datos de un cliente existente no se sobrescriben.
- **Cupones.** Se validan con la fila bloqueada dentro de la transacción del pedido y el uso se registra con un incremento condicional (`usos < limite_usos`). Porcentaje y monto fijo nunca superan el subtotal; el envío gratis anula el costo de envío. Las fechas del panel se capturan en hora de Guatemala y se guardan en UTC.
- **Comisión de la plataforma.** Porcentaje del plan sobre la mercadería neta (subtotal − descuento), sin el envío; informativa. Redondeo único, mitad hacia arriba (`App\Servicios\Dinero`).
- **Estados.** Transiciones: PENDIENTE → PAGADO, REVISION, CANCELADO; PAGADO → EN_PREPARACION, CANCELADO; EN_PREPARACION → EN_RUTA, CANCELADO; EN_RUTA → ENTREGADO; ENTREGADO → DEVUELTO; REVISION → PAGADO, CANCELADO. Mientras no hay pasarela (fase 5), el comercio marca PAGADO a mano. Dueño y administrador cambian estados; el empleado consulta (desde el 05/12/2026 también despacha: ver el anexo del 04 y 05/12/2026).
- **Liberación de stock.** `pedidos:liberar-vencidos` corre cada diez minutos y cancela los PENDIENTE más viejos que `plataforma.minutos_pedido_pendiente` (48 horas mientras no haya pagos en línea; la fase 5 lo ajustará por método de pago). Cancelar, a mano o por la tarea, libera el stock una sola vez (`stock_liberado_at`).
- **Consulta del comprador.** Enlace firmado con caducidad (`plataforma.dias_enlace_pedido`, 30 días); sin firma o con firma alterada responde 403, y el número de otra tienda, 404.
- **Cabeceras de seguridad (adelantadas de la fase 9).** `CabecerasSeguridad` pasó a middleware global (las respuestas de error que produce un middleware de ruta salían sin cabeceras) y solo relaja la CSP para Vite en entorno local. `EvitarCache` pone `no-store` en panel, plataforma, carrito, checkout y pedido. `ExigirUtf8Valido` rechaza con 400 la entrada que no es UTF-8 válido, que antes llegaba a MySQL y producía un 500.
- **Prueba de concurrencia real.** `ConcurrenciaUltimaUnidadTest` lanza dos procesos PHP con su propia conexión que compran en el mismo instante (script `tests/Concurrencia/comprar.php`, que solo corre contra una base `*_pruebas`): la última unidad la gana uno y el otro recibe un rechazo, en tres rondas; y el doble clic con la misma llave crea un solo pedido.

## Anexo: notas de implementación de la fase 5

- **Pasarela detrás de una interfaz** (`App\Servicios\Pagos\Pasarelas\PasarelaPagos`): `verificarCredenciales`, `iniciarCobro`, `consultar` y `verificarFirma`. Hoy existe una sola implementación, `SimuladorPasarela`, registrada en `ProveedoresPasarela` como proveedor `simulador`. La de la pasarela real (y su sandbox) queda pendiente de que la pasarela conceda el acceso; entra como otra clase de la misma interfaz, sin tocar el webhook. El simulador solo está activo con `config('pasarela.simulador')`, apagado por omisión en producción.
- **Simulador.** Firma con HMAC SHA-256 sobre `marca.cuerpo` y la cabecera `X-Firma: t={marca},v1={firma}`, el mismo esquema que se usará con la pasarela real. Su "API" guarda las transacciones en caché (`pasarela-simulada:{referencia}`) y responde `desconocido` si se le consulta con la credencial de otra tienda. El aviso lo envía el job `EnviarWebhookSimulado` por HTTP a la ruta pública del webhook: con la cola `database`, para probar a mano hace falta `php artisan queue:work`.
- **`token_webhook`** tiene la forma `{tienda_id}.{48 caracteres aleatorios}`. El prefijo permite resolver la tienda sin consultar fuera de ámbito; la parte aleatoria, comparada contra la credencial ya dentro del ámbito de esa tienda, es lo que identifica. Se genera solo al crear la credencial, así que reemplazar las llaves no cambia la URL que el comercio registró en su pasarela.
- **`webhook_eventos`** se aparta del diseño en dos puntos. `tienda_id` es obligatorio: un aviso con token desconocido responde 404 y no se guarda. La llave única es `(tienda_id, proveedor, evento_externo_id)` y no `evento_externo_id` solo: los identificadores son de cada pasarela y de cada cuenta, y una llave global permitiría que el evento de una tienda bloqueara el de otra.
- **El id del evento se fija cuando el evento se procesó**, en la misma transacción que su efecto. Un aviso que hoy no se puede aplicar (la API aún no confirma, el monto no coincide) queda registrado con su error pero sin id, y el reintento de la pasarela sí se procesa. Los avisos con firma inválida se guardan sin id por la misma razón: no pueden "gastar" el id del aviso real. El `payload` guardado se depura de firmas, tokens, secretos, llaves y cualquier campo de tarjeta.
- **Credenciales cifradas** con el cast `CifradoPasarela`, que usa `PASARELA_LLAVE_CIFRADO` (formato `base64:`, distinta de `APP_KEY`); sin esa llave el cast falla en vez de guardar en claro. El panel nunca devuelve las llaves: muestra `llave_secreta_final` (últimos cuatro caracteres). Solo el dueño las cambia y no durante una sesión de soporte. Las pruebas generan una llave nueva en cada corrida; ninguna llave está escrita en el repositorio.
- **Métodos de pago.** `tarjeta`, `transferencia` y `contra_entrega`; `cuotas` queda fuera hasta tener la pasarela real. Las instrucciones de transferencia y la aceptación de contra entrega se guardan como ajustes de la tienda; la tarjeta se ofrece solo con una credencial activa. El checkout valida el método y `ServicioPagos::crearParaPedido` decide si la tienda lo tiene habilitado, dentro de la transacción del pedido.
- **Contra entrega** "confirma de una vez" en el sentido de que no hay paso de pago en línea: el pedido queda `PENDIENTE`, con su stock apartado y sin plazo de vencimiento, hasta que la tienda lo marca `PAGADO` al cobrar. Marcar `PAGADO` a mano aprueba el pago pendiente del pedido.
- **Plazos de liberación por método.** Tarjeta: `pasarela.minutos_pago_tarjeta` (60). Transferencia: `plataforma.minutos_pedido_pendiente` (48 horas). Contra entrega: nunca.
- **Pago tardío → `REVISION`.** El stock se aparta al crear el pedido, así que "el pago se aprueba y el stock ya no alcanza" solo ocurre si el pedido ya se liberó. En ese caso el pedido pasa de `CANCELADO` a `REVISION`: es la única salida de `CANCELADO`, la toma solo el sistema (`ServicioEstadosPedido::revisarPagoTardio`) y el panel no la ofrece. Desde `REVISION`, marcarlo `PAGADO` vuelve a apartar el stock con descuento condicional (o falla si no alcanza) y cancelarlo no libera el stock por segunda vez. La notificación al comercio llega con los correos de la fase 8; mientras tanto, el panel muestra el aviso en el pedido.
- **Comprobante de transferencia.** Imagen validada por contenido con `ImagenSegura`, guardada por `AlmacenImagenes` en `tiendas/{id}/comprobantes` con nombre generado. La tienda lo valida (aprueba el pago) o lo rechaza con motivo, y el comprador puede subir otro.
- **Validación de identificaciones en el checkout** (sin API externa: no hay una pública y gratuita de la SAT ni del RENAP). NIT con dígito verificador módulo 11 (`K` = 10), CUI de 13 dígitos con su verificador y con departamento y municipio existentes, y `CF`. Teléfono de 8 dígitos que empieza en 2–7, aceptando `+502`, `00502` y separadores. El checkout lista los 22 departamentos; los que no tienen tarifa ni punto de retiro aparecen sin cobertura.

## Anexo: notas de implementación de la fase 6

Decisiones aprobadas por el responsable el 25/11/2026 (detalle en `docs/plan-fase-6.md`): `dompdf/dompdf` para el PDF; reparto del impuesto por renglón con el método del mayor residuo; XML con el esquema FEL de la SAT; columna `tiendas.codigo_establecimiento`; correlativo interno más serie y número derivados del UUID; PDF generado al descargar, sin archivo.

- **Esquema verificado** contra el repositorio oficial de catálogos de la SAT (`notificacioneselectfel/Catalogo-FEL`, `GT_Documento-0.2.1.xsd`): espacio de nombres `http://www.sat.gob.gt/dte/fel/0.2.0`; `AfiliacionIVA` `GEN` o `PEQ`; `CorreoEmisor` y `CorreoReceptor` opcionales; orden de los hijos de `Item`; `Certificacion` como hermano de `DatosEmision`. Frases del catálogo: tipo 1 escenario 1 "Sujeto a pagos trimestrales ISR", escenario 2 "Sujeto a retención definitiva ISR"; tipo 3 escenario 1 "No genera derecho a crédito fiscal" para pequeño contribuyente. **Sin verificar:** el valor del atributo `Version` (se usa `0.1`), el código postal (se envía `0`) y si la frase 3 es obligatoria en FPEQ según "Reglas y Validaciones". El XML no se valida contra el XSD en las pruebas; agregar el XSD del repositorio de la SAT es la forma de cerrarlo.
- **Firma.** El XML no lleva `ds:Signature`: en el flujo real firma el emisor o el certificador. Con la certificación simulada no hay firma, y el PDF lo dice ("certificación simulada, sin validez fiscal").
- **Cálculo** (`CalculadoraFiscal`, en centavos con `bcmath`): el descuento del cupón se reparte entre los renglones de producto; el envío es un renglón de servicio (`BienOServicio = S`) sin descuento. Gravable del documento = total ÷ (1 + tasa), un solo redondeo mitad hacia arriba; IVA = total − gravable; el gravable se reparte por mayor residuo, así que la suma de los renglones es exactamente el documento. La tasa sale de `config('fel.tasas_iva')` según la fecha de emisión. Si el desglose no suma el total del pedido, la emisión se detiene (es un error de programación, no un dato).
- **Serie y número.** `serie` = tipo de DTE y `numero` = correlativo de `contadores` (clave `documentos_fiscales:{tipo}`), tomado en la misma transacción que crea el documento: un reintento conserva el número y no quedan huecos. La serie y el número "de la SAT" (primeros 8 caracteres del UUID; caracteres 9 a 16 en decimal) se derivan del UUID de autorización, como lo hace el certificador.
- **Régimen de ISR** de la tienda (escenario de la frase 1) se guarda en `tienda_configuraciones` (`fel_escenario_isr`), no en una columna. Se ofrecen los escenarios 1 y 2; el 3 exige número y fecha de resolución de la SAT y queda fuera.
- **Emisión.** `ServicioEstadosPedido` despacha `EmitirDocumentoFiscal(tienda_id, pedido_id)` con `afterCommit` cada vez que un pedido pasa a `PAGADO`: webhook de la pasarela, comprobante validado, pago marcado a mano o pedido en `REVISION` que se marca pagado. El trabajo es idempotente por el índice único `(pedido_id, principal)`. La fecha de emisión es la de creación del documento, estable entre reintentos.
- **Fallas.** `ErrorCertificacion` es un rechazo definitivo con mensaje para la tienda (por ejemplo, falta el NIT, la dirección o el municipio de la tienda): queda en `error` sin reintento automático, y la tienda reintenta desde el panel después de corregir el dato. Cualquier otra excepción es pasajera: queda en `error` con un mensaje genérico, se relanza y la cola reintenta (`fel.esperas_reintento`). `intentos` cuenta cada intento.
- **PDF.** `RenderizadorFactura` lo arma con dompdf a partir del XML guardado (no recalcula el pedido), sin recursos remotos, PHP ni JavaScript. El QR lleva la URL de verificación del certificador; con la simulación, un texto con tipo, autorización, emisor, receptor y total. `pdf_path` queda nulo.
- **Acceso.** Comprador: enlace firmado `vitrina.pedido.factura`, 404 si el documento no está certificado o el pedido es de otra tienda. Panel: `panel.documentos.*`; todo el equipo consulta y descarga PDF y XML, dueño y administrador reintentan (`DocumentoFiscalPolicy`).
- **Pendiente para la fase 7:** un pedido pagado que después se cancela conserva su factura; su corrección es una NCRE. La frase tipo 9 escenario 22, para notas de crédito emitidas desde el tercer mes calendario siguiente al de la factura, entró en vigor el 10/11/2026.

## Anexo: notas de implementación de la fase 7

Decisión del responsable (25/11/2026): la NCRE lleva el complemento de referencia a la factura original; usa el régimen de esa factura; acredita los renglones devueltos con su parte del descuento; el envío no se devuelve salvo que la tienda lo marque; frase 9/22 desde el tercer mes.

- **Columna agregada:** `devoluciones.monto_envio` (0 si no se devuelve el envío). El envío se devuelve una sola vez por pedido: una devolución pendiente o aplicada que ya lo incluye lo bloquea.
- **Flujo.** `ServicioDevoluciones::registrar` (estado `solicitada`, no mueve nada) → `aprobar` (transacción con bloqueo del pedido y de sus renglones por id: vuelve a comprobar lo disponible, suma `cantidad_devuelta`, reingresa con movimiento `devolucion` solo lo marcado, crea la NCRE en `pendiente` y la certifica en la cola con `CertificarDocumentoFiscal`) → `registrarReembolso` (`completada`; el dinero se devuelve fuera del sistema). También `rechazar`. Solo un pedido `ENTREGADO` con factura certificada admite devoluciones.
- **Monto acreditado por renglón:** su total facturado (con su parte del descuento del cupón, calculado igual que en la factura) × unidades ÷ vendidas, mitad hacia arriba; la devolución que se lleva las últimas unidades acredita exactamente lo que queda. Así la suma de las NCRE de un pedido devuelto entero es la factura, al centavo. Se recalcula al aprobar.
- **NCRE.** Los renglones repiten el descuento fijo que tuvieron en la factura (`CalculadoraFiscal` acepta descuento por renglón cuando el de documento es nulo); el IVA se desglosa sobre su total con el mismo método. Complemento `ReferenciasNota` (espacio `http://www.sat.gob.gt/face2/ComplementoReferenciaNota/0.1.0`) con autorización, serie, número y fecha de la factura y el motivo. **Sin verificar contra el XSD:** el atributo `Version` (se usa `0.0`) y el texto que la SAT asigna a la frase 9/22 (el PDF no lo imprime).
- **Cancelación de un pedido facturado.** `ServicioEstadosPedido` despacha `AnularFacturaDePedido` al pasar a `CANCELADO`: si la factura está certificada se emite una NCRE por el total (sin `devolucion_id`; la serializa el bloqueo de la factura); si aún no lo estaba, queda `anulado` y nunca se certifica.
- **DEVUELTO** ya no es una transición del panel: lo pone `ServicioEstadosPedido::marcarDevuelto` cuando la última devolución aprobada completa todo lo vendido. Desde esta fase, solo `CANCELADO` libera el stock apartado; en una devolución, lo que vuelve al inventario lo decide cada renglón.

## Anexo: notas de implementación de la fase 8

Decisión del responsable (25/11/2026): Mailpit en desarrollo; el envío real por Gmail con contraseña de aplicación se verifica cuando el responsable ponga las credenciales en `.env`.

- **Correos.** Seis mensajes (`app/Mail`): pedido recibido, pedido en ruta, documento fiscal (factura o NCRE con el PDF adjunto), aviso de pedido nuevo y de pago tardío a la tienda, y recordatorio de carrito. Los envía un solo job, `EnviarCorreoDeTienda(tienda_id, tipo, id)`, que arma el correo en el ámbito de su tienda: los Mailables no se encolan solos porque deserializarían modelos sin tienda. Se piden con `ServicioCorreos::encolar()`, que despacha con `afterCommit`. Remitente: `MAIL_FROM_ADDRESS` (el único verificado) con el nombre de la tienda; respuestas al correo de contacto de la tienda. Los enlaces al pedido van firmados.
- **Idempotencia de correos.** No hay tabla de correos enviados (no está en el diseño): cada correo se despacha una sola vez desde el punto que lo origina (creación del pedido, cambio a `EN_RUTA`, certificación, pago tardío) y el envío es lo último que hace el job, así que solo se reintenta si el envío falló. El recordatorio de carrito sí es estrictamente único: se marca `recordatorio_enviado_at` con una actualización condicional antes de encolar.
- **Carrito abandonado.** `carritos:recordar-abandonados` cada hora (`plataforma.horas_carrito_abandonado`, 24). Exige cliente con `email_verified_at` y `acepta_marketing`. Mientras no exista la cuenta del comprador, los carritos de invitados no tienen cliente y no reciben recordatorio: es lo esperado por la regla del diseño.
- **Reseñas.** Tabla `resenas` como en el diseño (`comentario` y `respuesta_comercio` como `VARCHAR(1000)`). La prueba de compra es el enlace firmado del pedido `ENTREGADO`, porque aún no hay cuenta del comprador; `pedido_id` queda siempre presente. Lo publicado se guarda en la caché de la vitrina como arreglos (no modelos) y solo con el nombre de pila del cliente; moderar o responder invalida la caché.
- **Feed.** `/tienda/{slug}/feed.xml`, RSS 2.0 con el espacio de Google Merchant, un elemento por variante activa de cada producto visible (`item_group_id` si tiene opciones), disponibilidad sin stock exacto. En la caché de la vitrina.
- **WhatsApp.** Enlace `wa.me/502…` con texto codificado en la ficha y en el pedido, solo si la tienda tiene un teléfono de Guatemala válido.
- **Pruebas:** `phpunit.xml` sube `memory_limit` a 512 MB, porque cada pedido pagado genera su PDF para el correo. El worker de producción corre con `--memory=256` para reiniciarse si crece.

## Anexo: notas de implementación de las fases 9 y 10

Decisiones del responsable (25/11/2026): Redis con la extensión phpredis compilada en la imagen (sin paquete de Composer nuevo); k6 como contenedor oficial; la fase 10 deja todo listo y el responsable crea la cuenta de Oracle Cloud y el subdominio.

- **Imagen** (`docker/Dockerfile`, multi-etapa): Composer sin dependencias de desarrollo (salvo `DEPENDENCIAS_DESARROLLO=true` para sembrar datos de demostración, que usan Faker), Vite, PHP-FPM 8.4 con `bcmath`, `pdo_mysql`, `opcache`, `pcntl` y `redis`, y Nginx con los archivos públicos. Al arrancar corre `php artisan optimize`.
- **Composición** (`docker-compose.yml`): Nginx delante de dos réplicas de PHP-FPM, worker (`queue:work redis --memory=256`), scheduler, MySQL 8 y Redis. Sesión, caché y colas en Redis. Nginx solo ejecuta `index.php` y niega archivos ocultos, **sin conexiones persistentes a FPM**: la prueba de carga mostró que dejaban procesos apartados y provocaban 502/504.
- **Producción** (`docker-compose.produccion.yml`): Caddy termina HTTPS (Let's Encrypt por HTTP-01 sobre el subdominio de DuckDNS; el desafío DNS solo haría falta para un certificado comodín) y es el único servicio con puertos publicados. Nginx usa `produccion.conf`: toma la IP real del visitante de `X-Forwarded-For` solo desde la red interna, y le pasa `HTTPS=on` a Laravel para que las cookies salgan `Secure` y no haya redirección en bucle. Sin esto, los límites de tasa por visitante verían a todos con la IP de Caddy.
- **Límites de tasa de la vitrina** en `config('plataforma.limites')`, con los mismos valores de siempre; la prueba de carga los sube por entorno porque sus usuarios comparten una IP.
- **Contadores.** Nacen con la tienda (`ServicioContadores::asegurar`, más una migración de datos para las existentes) y la creación del pedido reintenta hasta tres veces ante un interbloqueo. Antes, el primer pedido de una tienda creaba la fila, y compras simultáneas se interbloqueaban con bloqueos de rango.
- **Hash de la contraseña del invitado** (bcrypt) fuera de la transacción del pedido: corría con el carrito y la variante bloqueados y alargaba la cola del producto más vendido.
- **`inventario:verificar`**: el stock de cada variante es la suma de su libro de movimientos, y cada pedido tiene su venta (y su liberación si se canceló). Es la verificación de cierre de la prueba de carga.
- **Resultado de la carga** (`docs/prueba-de-carga.md`): 150 usuarios, 0 % de errores en 24 580 peticiones, checkout p95 437 ms, páginas p95 40 ms, 3 517 pedidos, la edición limitada vendió exactamente sus 50 unidades, inventario íntegro.
- **Documentación de la fase 10:** `docs/despliegue.md`, `docs/manual-de-usuario.md`, `docs/documento-final.md`, `scripts/desplegar.sh`.

## Anexo: lo agregado después de la fase 10

- **Conciliación de pagos** (`pagos:conciliar`, cada cinco minutos), el caso "el webhook no llega" del diseño. Tienda por tienda, consulta a la API de la pasarela los pagos con tarjeta pendientes con más de `pasarela.minutos_espera_conciliacion` (5) y menos de `pasarela.horas_conciliacion` (48). La verificación de estado, monto y moneda vive en un solo lugar, `ServicioPagos::aprobarSiLaPasarelaConfirma`, que usan el webhook y la conciliación; el pago se bloquea para que no se aplique dos veces. La auditoría registra el origen (`webhook` o `conciliacion`).
- **Módulo de clientes del panel.** Listado con pedidos pagados sobre el total, último pedido y monto comprado (solo pedidos pagados), búsqueda y detalle. Solo consulta: el comercio no edita los datos del comprador.
- **Cuenta del comprador** (guard `cliente`, una cuenta por tienda como dice el diseño). Registro, ingreso, recuperación y "Mis pedidos" bajo `/tienda/{slug}/cuenta`.
  - Para entrar hay que probar el correo (enlace de verificación o de contraseña). El comprador que ya compró como invitado reclama su cuenta desde su correo: un registro con un correo existente no cambia nada, solo le envía el enlace. Las respuestas no revelan qué correos existen.
  - **Sin tabla nueva para los tokens.** El enlace de contraseña es una URL firmada de 60 minutos con una huella HMAC de la contraseña actual, así que deja de servir al usarse. `password_reset_tokens` se usa para el personal y su llave es el correo, que en clientes se repite entre tiendas.
  - Los enlaces se firman dentro del job del correo: ningún secreto viaja en la cola.
  - **Aislamiento.** El middleware `auth` corre antes de resolver la tienda, así que la cuenta usa `cliente.cuenta` y `cliente.invitado`, que corren después y exigen, además del ámbito del proveedor, que el cliente sea de la tienda de la URL (`ServicioCuentaCliente::actual`).
  - El carrito de quien inició sesión queda a su nombre: es lo que habilita el recordatorio de carrito abandonado.
- **Tableros.** El del comercio muestra ventas de 30 días, lo que espera atención (pedidos por despachar o en revisión, comprobantes, devoluciones, reseñas, facturas con error) y la lista de poco stock (`plataforma.stock_bajo`, 3). El de plataforma suma pedidos pagados, monto vendido y facturas emitidas de todas las tiendas, recorriéndolas dentro de su ámbito (`ServicioMetricasPlataforma`, en caché diez minutos): solo agregados, como pide el diseño.
- **VM de 2 OCPU y 12 GB** (cambio de la asignación Always Free, 15/06/2026). Valores ajustados:
  - PHP-FPM: `pm.max_children` 8 por réplica y `pm.max_requests` 300.
  - MySQL: `innodb_buffer_pool_size` 1 536 MiB en una instancia, `performance_schema` apagado y `max_connections` 100.
  - Redis: `maxmemory` 256 MiB con `volatile-lru`.
  - Opcache: 128 MiB.
  - Worker: `--memory=200`.
  - Topes de memoria y CPU por servicio en el `docker-compose`.
  - La prueba de carga ya no tiene metas de latencia: su único umbral es `errores_aplicacion = 0`, y el resto del criterio se comprueba en la base con `inventario:verificar --tienda=carga`.
- **Cambio a Google Cloud** (29/11/2026, sección "Infraestructura y costo Q0"). La VM es una `e2-standard-2` amd64 de 2 vCPU y 8 GB. Los valores anteriores se conservan tal cual. Se agregan 2 GiB de swap para cubrir la construcción de imágenes, y `scripts/desplegar.sh` solo revisa `iptables` cuando `INPUT` rechaza por defecto.
- **Nombre comercial: Chapishopy** (30/11/2026; reemplaza a «TUTI · Tu Tienda Universal Guatemala», del 26/11). La carpeta, el repositorio y la base conservan el nombre técnico `tienda-universal`; lo que ven comercios y compradores sale de `APP_NAME` (`Chapishopy`) y `PLATAFORMA_LEMA` («Tu tienda en línea, hecha en Guatemala»):
  - logotipo, títulos de página y pies;
  - pie de los correos y remitente;
  - emisor del doble factor y certificador simulado del PDF.
  - El prefijo de la cookie de sesión, de la caché y de Redis se deriva de `APP_NAME`, así que pasa a `chapishopy-`. Por eso conviene fijarlo antes del primer despliegue: cambiarlo después cierra todas las sesiones abiertas y deja huérfanos los trabajos que estén en la cola.
  - `MarcaPlataformaTest` falla si alguna de las marcas anteriores reaparece en el código, la configuración, los datos de ejemplo, los scripts o Docker.

## Anexo: personalización ampliada de la vitrina (27/11/2026)

- **Sin tablas ni columnas nuevas.** Lo que el comercio elige además de plantilla, colores, logo y portada se guarda como un JSON en `tienda_configuraciones`, clave `vitrina_personalizacion`: justo el uso que el diseño le da a esa tabla ("lo que varía sin merecer columna"). Tiene ámbito de tienda y su llave única `(tienda_id, clave)` ya existía.
- **Qué se elige** (`App\Servicios\Vitrina\PersonalizacionVitrina`):
  - tipografía (según la plantilla, moderna, elegante, amable o ligera), esquinas, fondo (marfil, blanco, gris cálido o tinte del color) y pie (claro, tinte u oscuro);
  - portada suave o intensa, con texto pequeño, título, frase y texto del botón propios;
  - anuncio de una línea arriba de todas las páginas;
  - secciones de la portada (ventajas, categorías, destacados, novedades, sobre nosotros), cuáles se ven y en qué orden;
  - hasta cuatro ventajas con ícono, y un bloque "Sobre nosotros" de texto plano;
  - forma de las fotos de producto, tres o cuatro por fila en computadora y si se muestra la descripción corta;
  - redes (Facebook, Instagram, TikTok, YouTube) y botón flotante de WhatsApp con el teléfono de la tienda (`EnlaceWhatsApp`).
- **Seguridad.** Igual que los colores, todo vuelve a validarse al leerse: un valor fuera de la lista blanca cae al valor por defecto. Las vistas eligen clases y parciales con `match` y `@switch`, nunca con un texto de la base. Los textos se imprimen escapados (los saltos de línea los respeta `whitespace-pre-line`). Las redes exigen `https`, el host exacto de la red, sin usuario, contraseña ni puerto (`EnlaceRedSocial`). Se audita como `TiendaActualizada` con el campo `personalizacion`.
- **CSS sin estilos en línea.** El `<body>` lleva `data-tipografia`, `data-esquinas`, `data-fondo`, `data-portada` y `data-pie`; `app.css` traduce esos atributos a variables (`--radius-caja`, `--radius-control`, `--color-fondo-tienda`, `--fuente-titulos`). La CSP no cambia.
- **Fuentes.** Lora y Nunito se agregan en `vite.config.js` igual que Instrument Sans: se descargan al compilar y se sirven desde el propio dominio, sin abrir `font-src`. No es una dependencia nueva. Cada página precarga solo las que usa (`TemaVitrina::fuentes()` y el parámetro `fuentes` de `layouts.base`).
- **Valores por defecto más suaves.** Sin personalizar, la vitrina usa portada suave (tinte del color en lugar del bloque saturado), fondo marfil y pie claro. La franja fija "Precios en quetzales…" de la plantilla clásica pasó a ser el anuncio, que el comercio escribe o deja vacío.
- **Panel.** La pantalla de apariencia se organizó en Estilo, Portada, Secciones, Productos y "Logo, pie y redes", con ocho paletas sugeridas (todas con contraste de 6:1 o más sobre blanco, lo vigila una prueba) y una vista previa que usa las mismas clases que la vitrina. Sin JavaScript, el orden de las secciones se elige con un número.
- Pruebas: `PersonalizacionVitrinaTest` (de integración, con dos tiendas) y la unitaria del mismo nombre.

## Anexo: perfil del comprador e ingreso con Google (27/11/2026)

- **Perfil** (`PerfilController`, `ServicioPerfilCliente`), sin cambios al modelo: nombre, teléfono y NIT (CF se guarda como vacío); hasta cinco `direcciones_cliente` con una principal; cambio de contraseña con la actual, que rota la sesión y se audita como `ContrasenaCambiada`. El correo no se edita: es la identidad del comprador en la tienda.
  - Toda dirección se busca por `$cliente->direcciones()`: la de otro comprador o de otra tienda da 404.
  - Las direcciones guardadas se borran de verdad: son una comodidad, y cada pedido ya guarda su propia copia de la entrega (`direccion_entrega` y demás).
  - El checkout se llena con el NIT y la dirección principal.
- **Ingreso con Google** (autorizado por el responsable el 27/11/2026). Dos cambios sobre el diseño:
  - dependencia `laravel/socialite`;
  - columna `clientes.google_id` (`VARCHAR(64)`, opcional), única con `tienda_id`, igual que el correo: la misma cuenta de Google es un cliente distinto en cada tienda.
- **Flujo.** Google solo acepta retornos registrados, así que hay uno para la plataforma, `/cuenta/google/retorno`. El botón de la tienda guarda su id en la sesión; el retorno solo reenvía a `tienda/{slug}/cuenta/google/completar` con `code`, `state` y `error`, y ahí el middleware de siempre fija el ámbito. Socialite valida `state` contra la sesión. Se completa solo en la tienda donde empezó.
- **Reglas.** Solo correos con `email_verified`. Si ya había un cliente con ese correo, se vincula sin tocar sus datos (y queda verificado); si tenía otra cuenta de Google, se rechaza. Si no había, se crea verificado, sin avisos y con contraseña aleatoria. No se guarda token, foto ni otro dato de Google. Sin `GOOGLE_CLIENT_ID` no hay botón y las rutas dan 404.
- **Con la estrategia de subdominio** (hoy no se usa) la sesión tendría que compartirse con el dominio base (`SESSION_DOMAIN=.dominio`) para que el retorno vea la tienda.
- Pruebas: `PerfilCompradorTest` e `IngresoGoogleTest`.

## Anexo: plataforma ampliada y ajustes de la revisión (27 y 28/11/2026)

Cambios al modelo autorizados por el responsable el 27/11/2026:

| Cambio | Para qué |
| --- | --- |
| `administradores_plataforma.rol` (`superadministrador`, `soporte`, `monitoreo`) | Equipo con roles. Los permisos viven en `RolPlataforma` y se aplican con Gates (`plataforma.equipo`, `.planes`, `.tiendas`, `.impersonar`, `.soporte`, `.comunicados`). Ver es común a todos. Siempre queda un superadministrador activo |
| `planes.funciones` (JSON, nulo = todas) | Personalización incluida por plan (`FuncionPlan`: tipografías extra, secciones de portada, redes y WhatsApp, quitar la marca). La vitrina recorta lo no incluido (`PersonalizacionVitrina::limitadaA`) sin borrar lo guardado |
| `solicitudes_soporte`, `mensajes_soporte` | Centro de soporte y quejas. **Excepción a la regla de ámbito**, como la auditoría: el equipo tiene una bandeja común; la tienda llega solo por `$tienda->solicitudesSoporte()` y `SolicitudSoportePolicy`; el comprador por enlace firmado verificado contra la tienda de la URL. Notas internas invisibles fuera del equipo |
| `suscripciones.aviso_enviado` | Último aviso de vencimiento enviado (7 días, 1 día, vencida, suspendida). La actualización condicional sobre esta columna evita repetirlo |
| `marcas` (por tienda, borrado lógico, `vigente` en la llave única) y `productos.marca_id` | Marcas del catálogo y su página en la vitrina |
| `tiendas.descripcion`, `tiendas.rubro` (`RubroTienda`) | «De qué se trata la tienda» y el directorio público `/tiendas` por rubro |
| `comunicados` (sin `tienda_id`) | Avisos de la plataforma a todos los paneles, con vigencia y retiro |
| `clientes.google_id` (anexo anterior) | Ingreso con Google |

Sin cambios al modelo:

- **Paquetería.** Se usan `pedidos.courier` y `guia_envio`. La empresa sale de `plataforma.transportistas` (o «otra»), y empresa y guía son obligatorias al despachar un envío. El enlace de rastreo sale de una plantilla de configuración, vacía hasta confirmarla con cada empresa.
- **Doble factor perdido.** Primero, los códigos de recuperación. Si también se perdieron, soporte lo reinicia desde la ficha de la tienda, con motivo (`DosFactoresDesactivado` con `por_soporte`).
- **Enlace («slug»).** Ya no se llama «Dirección», queda en opciones avanzadas y se genera del nombre.
- Botón de guardar desactivado hasta que cambie algo en los formularios PUT o PATCH; «¡Últimas N unidades!» solo con stock bajo; tarjetas aceptadas (`pasarela.marcas_tarjeta`).
- **Cobro de la suscripción al registrarse.** Pendiente de una pasarela real.

## Anexo: fotos sin Cloudinary y su ajuste antes de subir (30/11/2026)

El usuario pidió que las fotos se guarden de verdad y que cada una se pueda ver y ajustar antes de
subirla. Sin credenciales de Cloudinary, `AlmacenSimulado` las cambiaba por un dibujo de relleno.

- **`AlmacenLocal`.** Es el almacén cuando no hay credenciales de Cloudinary. Guarda en el disco
  `imagenes` (`storage/app/public/imagenes`), que en Docker es un volumen compartido por `app1`,
  `app2`, el worker y el scheduler, y que Nginx sirve en solo lectura en `/storage/imagenes`. Con
  credenciales sigue mandando Cloudinary. `IMAGENES_ALMACEN` fuerza `local`, `cloudinary` o
  `simulado`; las pruebas usan `simulado`.
- **Cada foto se vuelve a codificar** con GD en WebP, en tres anchos (400, 800 y 1600) que reemplazan
  las transformaciones de Cloudinary. No se agranda una foto pequeña, se conserva la transparencia
  de un PNG y se aplica la orientación EXIF. El WebP no lleva metadatos: se pierden el GPS y el
  modelo de cámara, y nunca se sirve el archivo tal como lo subió el usuario.
- **Fotos sin archivo.** Los datos de ejemplo y lo subido con el almacén simulado no tienen archivo.
  `url()` devuelve para ellas el mismo relleno de antes.
- **`public_id`** sigue siendo `tiendas/{id}/{carpeta}/{ulid}`; borrar o leer otra forma se ignora,
  así que un `public_id` alterado no sale de la carpeta de imágenes.
- **Respaldo.** `scripts/respaldar.sh` guarda también `chapishopy-imagenes-*.tar.gz` (guía de
  despliegue, 8.1).
- **Imagen de Docker.** Se agregan las extensiones `gd` (JPEG y WebP) y `exif`. No es una dependencia
  de Composer ni de npm.
- **Editor en el navegador** (`resources/js/catalogo/ajuste-fotos.js`). Encuadra cada foto de
  producto antes de subirla: forma (por defecto la de la vitrina), acercamiento, arrastre, giro y
  centrado. Sube un JPEG nuevo de hasta 1600 px (antes 2000; ver el anexo del 01/12/2026). Todo se dibuja en `<canvas>`, sin URL `blob:` ni
  estilos en línea, así que la CSP no cambia. El servidor valida el archivo igual que antes.
- **Regla de `CLAUDE.md`.** Dice «Van a Cloudinary, nunca al disco de la aplicación». El volumen
  compartido respeta el motivo de esa regla (las dos réplicas ven lo mismo), pero el texto tiene que
  actualizarlo el responsable.

## Anexo: editor de la tienda y vitrina por secciones (30/11/2026)

El usuario pidió acercarse a Shopify: una tienda llamativa, «que valga la pena pagar», y que el
comercio pueda editar su página como quiera. Se hizo sin tablas nuevas ni dependencias.

- **Página de inicio por secciones.** Se guarda como JSON en `tienda_configuraciones`, clave
  `vitrina_bloques` (`PaginaInicio`), con ámbito de tienda. Cada sección tiene `id`, `tipo`,
  `visible` y `ajustes`.
- **Esquema único** (`EsquemaBloques`): 15 tipos con sus campos (texto, párrafo, opción, bandera,
  número, imagen, enlace, ícono, categoría, productos, fecha, esquema de colores y listas). De ahí
  salen la normalización y el formulario del editor, que lo recibe como JSON.
- **`NormalizadorBloques`** corre al guardar y al leer:
  - Tipos y campos fuera del esquema se descartan.
  - Textos recortados y sin caracteres de control, sin borrar caracteres válidos (`<` incluido);
    se imprimen siempre escapados.
  - Imágenes solo de `tiendas/{id}/bloques|apariencia/ULID` de la propia tienda.
  - Enlaces: `catalogo`, `ofertas`, `inicio`, `whatsapp`, `categoria|producto|pagina:ID` o `https`
    sin usuario ni puerto.
  - Hasta 30 secciones.
- **`ResolutorEnlaces`** busca los ids con el ámbito de la tienda: un id de otra tienda o
  despublicado no da enlace.
- **`PreparadorPagina`** carga lo que cada sección necesita; una sección sin contenido se omite.
  `CatalogoVitrina::paraSeccion` guarda en caché los productos de cada sección.
- **Sin guardar con el editor**, la página se arma con la personalización anterior
  (`ServicioEditorTienda::desdePersonalizacion`): ninguna vitrina cambió sola.
- **Planes.** Sin `FuncionPlan::SeccionesPortada` solo se muestran los tipos básicos y hasta seis
  secciones; sin `RedesYWhatsApp`, ningún llamado a WhatsApp. Lo guardado no se toca (`limitadaA`).
- **Editor** (`Panel\EditorTiendaController`, `resources/js/editor/editor.js`):
  - Pantalla completa, con la barra de impersonación (`x-barra-impersonacion`).
  - El JS arma el DOM con `createElement` y `textContent`, nunca con `innerHTML`.
  - Publicar es `PUT /panel/editor`. Invalida la caché de la vitrina, queda en la auditoría y borra
    del almacén las imágenes del editor que salieron de la página; nunca el banner de la apariencia.
  - Imágenes por `POST /panel/editor/imagenes`, validadas con `ImagenSegura`.
- **Vista previa en vivo.** Un formulario envía el borrador a un `<iframe>` (`POST
  /panel/editor/vista-previa`, 90 por minuto). Esa respuesta es la **única** que se deja enmarcar:
  `CabecerasSeguridad` lee el atributo `permitir_marco_propio` de la petición y pone `frame-ancestors
  'self'` y `X-Frame-Options: SAMEORIGIN`. Todas las demás siguen con `'none'` y `DENY` (lo vigila
  `EditorTiendaTest`).
- **`/productos`** (`vitrina.catalogo`): todos los productos, ordenados por novedad, precio
  (`withMin`) o nombre, con filtro de ofertas (`precio_comparacion > precio`, con `whereColumn`).
- **Vitrina más llamativa.** Portadas de borde a borde, carruseles y filas deslizables con
  desplazamiento nativo, cinta animada, cuenta regresiva y aparición al desplazarse
  (`resources/js/vitrina/secciones.js`); todo respeta «reducir movimiento». Las tarjetas muestran
  el % de descuento (con bcmath, solo para mostrar), «Nuevo» y la segunda foto al pasar el puntero.
  La portada de Apariencia y sus secciones pasaron al editor; el anuncio se quedó en Apariencia.
- **Pruebas:** `NormalizadorBloquesTest` y `EditorTiendaTest`. Cubren:
  - quién entra y qué se guarda;
  - el escapado;
  - los enlaces y las imágenes de otra tienda;
  - la vista previa y el marco;
  - los planes;
  - los productos elegidos y las ofertas;
  - la página de todos los productos.

## Anexo: tienda guiada, datos por tipo de tienda, menú y páginas con secciones (01/12/2026)

Pedido del usuario: que quien abre su tienda sin saber mucho avance en orden y sin errores, que cada
tipo de tienda pida los datos que le corresponden, y que la vitrina se personalice más sin HTML.

**Cambios al modelo, autorizados por el usuario el 01/12/2026:**

| Tabla o columna | Para qué |
| --- | --- |
| `campos_producto` | Datos que la tienda pide a sus productos. `tipo` (texto, número, lista, sí/no), `opciones` (JSON), `unidad`, `ayuda`, `origen` (`rubro` o `propio`), `obligatorio`, `orden`. Borrado lógico y `vigente` en la llave única `(tienda_id, nombre, vigente)` |
| `producto_especificaciones` | Valor de cada campo en cada producto. Única `(producto_id, campo_producto_id)` e índice `(tienda_id, campo_producto_id, valor)` para filtrar en la vitrina más adelante. Vaciar un valor borra la fila: es un atributo del producto, como su descripción |
| `planes.limite_campos_propios` | Nulo es sin límite. Gratis 0, Emprendedor 10, Comercio sin límite. Editable en Plataforma → Planes |
| `paginas.secciones` | JSON con las secciones de una página armada con el editor visual. Nulo: página de texto simple (Markdown), como antes |

**Lo demás, sin tocar el modelo:**

- **Rubro.** `RubroTienda` suma «Repuestos para vehículos» y define `camposBasicos()` por rubro. El
  registro pide el rubro. `ServicioCamposProducto::asegurarBasicos` crea los básicos al registrarse
  o la primera vez que se necesitan, y anota en `tienda_configuraciones` (`campos_rubro_sembrados`)
  qué rubros ya sembró: un campo que el dueño borró no vuelve, y cambiar de rubro agrega los nuevos
  sin tocar los existentes. La talla y el color siguen siendo opciones con variantes.
- **Puesta en marcha** (`ServicioPuestaEnMarcha`). Pasos en orden: doble factor, rubro, datos
  fiscales y de contacto, categorías, productos, envíos y cobros (esenciales) y apariencia y páginas
  (recomendados). Un paso se habilita cuando están hechos los esenciales anteriores.
  `ServicioTiendas::publicarDesdePanel` exige lo esencial y dice qué falta.
- **Categoría obligatoria** al crear un producto (`CrearProductoRequest`); sin categorías,
  «Nuevo producto» lleva a crearlas.
- **Menú de la vitrina** (`MenuVitrina`, `ServicioMenuVitrina`): JSON en `tienda_configuraciones`
  (`vitrina_menu`), normalizado al guardar y al leer. Modo automático (categorías) o propio, hasta
  8 enlaces con los mismos destinos que las secciones, botón destacado y estilo de una lista blanca.
  Los destinos se resuelven con `ResolutorEnlaces` dentro del ámbito: uno de otra tienda no aparece.
- **Páginas con secciones.** `PaginaSeccionesController` usa el mismo editor (`panel.editor.edit`)
  con otras direcciones; `DatosEditorSecciones` arma sus datos para la portada y para las páginas.
  Las secciones se guardan con `PaginaInicio` (mismo normalizador) y se pintan con
  `PreparadorPagina`, limitadas al plan. La vista previa es la única respuesta enmarcable, como en
  el editor de inicio.
- **Doble envío.** Todo formulario POST bloquea sus botones al enviarse (`interfaz.js`), salvo
  `data-envio-libre` o con `target`. Copia el `name`/`value` del botón pulsado a un campo oculto.
- **Portada** con altura «Baja» y nace mediana; **tarjetas de productos** de 2 a 6 por fila, también
  en el teléfono; «Testimonios» se muestra como «Reseñas» (la clave interna no cambió).
- **Fotos.** PHP y Nginx en Docker suben a 32 MB por envío (antes 12, menos que las 6 fotos de 5 MB
  que acepta la aplicación). El editor de fotos entrega 1600 px con calidad 0.85. Un envío demasiado
  grande muestra `errors/413` en lugar de un error genérico.
- **Pruebas:** `CamposProductoTest`, `CategoriaAntesDeProductoTest`, `MenuVitrinaTest`,
  `PaginasConSeccionesTest`, y las ampliadas de `PublicarTiendaTest`, `TablerosTest`,
  `TiendasPlataformaTest`, `NormalizadorBloquesTest` e `ImagenesProductoTest`.

## Anexo: logística del pedido (01/12/2026)

Revisión del flujo de compra a pedido del usuario; los cuatro arreglos los autorizó él.

- **Estados nuevos**, sin migración (la columna es texto de 20): `LISTO_RETIRO` («Listo para
  recoger») y `NO_ENTREGADO` («No se pudo entregar»). `EstadoPedido::siguientes()` es el máximo y
  `TransicionesPedido` lo recorta según el pedido:
  - `PENDIENTE → EN_PREPARACION` solo con contra entrega y su pago pendiente.
  - `EN_PREPARACION → EN_RUTA` solo para envíos; `→ LISTO_RETIRO` solo para retiro.
  - `EN_RUTA → ENTREGADO | NO_ENTREGADO` (ya no se cancela en camino).
  - `NO_ENTREGADO → EN_RUTA | CANCELADO`; `LISTO_RETIRO → ENTREGADO | CANCELADO`.
- **Contra entrega.** Al pasar a `ENTREGADO`, `ServicioEstadosPedido` aprueba el pago pendiente,
  lo deja en la auditoría y emite la factura (`EmitirDocumentoFiscal`, después de confirmar). Antes
  no hay factura. Sigue existiendo «Marcar como pagado» para quien pagó por adelantado.
- **Ventas.** `Pedido::scopeCobrados` (estado pagado sin un contra entrega pendiente) reemplaza a la
  lista de estados en el tablero, las métricas de plataforma y los clientes.
- **Código de retiro.** `Pedido::codigoRetiro()`: seis cifras de un HMAC con `APP_KEY`; no se guarda.
  Lo ven el comprador (correo y pedido) y la tienda (pedido y hoja).
- **Correos** al comprador: `PedidoListoRetiro`, `PedidoNoEntregado` y `PedidoEntregado`, por el mismo
  job de siempre.
- **Hoja de pedido** imprimible: `panel.pedidos.hoja` y `panel.pedidos.hojas` (los pagados, en
  preparación y contra entrega por preparar, hasta 50). Botón con `data-imprimir`.
- **Pruebas:** `LogisticaPedidoTest`.

## Anexo: recorrido de inicio (01/12/2026)

Pedido del usuario: que quien abre su tienda vaya paso a paso, como un recorrido, también para
personalizarla. Sin cambios al modelo.

- **Pasos** (`ServicioAsistenteInicio::PASOS`; orden cambiado el 02/12/2026, ver el anexo
  siguiente): bienvenida, tienda, categoría, producto, entrega, cobro, estilo, portada y abrir. Una
  pantalla por paso (`panel/asistente/paso.blade.php` y un parcial por paso), con avance y lista
  lateral.
- **Cada paso guarda por los servicios de siempre:** `ServicioTiendas::actualizarDatos`,
  `ServicioApariencia::actualizar` (conserva `mostrar_marca_plataforma`), `ServicioEditorTienda`
  con un diseño de `Disenos` y el texto del dueño en la portada o en la primera diapositiva,
  `ServicioCategorias`, `ServicioProductos` + `ServicioImagenes` (queda publicado),
  `ServicioEnvios::tarifaParaTodoElPais` y `guardarPunto`, `ServicioMetodosPago::guardar`, y
  `ServicioTiendas::publicarDesdePanel` para abrir.
- **Validación:** una solicitud por paso en `App\Http\Requests\Panel\Asistente`. La de tienda hereda
  la normalización y la autorización de `ActualizarTiendaRequest`; la de producto, las reglas de
  `CrearProductoRequest` (categoría de la tienda incluida).
- **Estado:** `tienda_configuraciones.asistente_inicio` (`omitido` o `terminado`). El tablero invita
  mientras la tienda no abre y no se dejó para después; lo hecho se calcula con
  `ServicioPuestaEnMarcha`, igual que la lista del tablero.
- **Solo el dueño** (`TiendaPolicy::update`).
- `RubroTienda::categoriasSugeridas()` da ideas de categorías por tipo de tienda.
- Ayuda plegable `x-ayuda-pantalla` en apariencia, menú, datos de productos, envíos y cobros.
- **Pruebas:** `AsistenteInicioTest`.

## Anexo: desbloqueo en orden y enlace de la tienda por plan (02/12/2026)

Pedidos del usuario: que el inicio sea obligatorio y que, conforme avanza, se desbloqueen las
funciones en un orden lógico («antes de crear productos tiene que haber categorías»); que al terminar
un punto de la lista se vea que se guardó y se vuelva a la lista o se siga paso a paso; y que el
enlace de la tienda sea el estándar hasta que pague, cuando podrá elegir uno propio. Sin tablas
nuevas.

- **Grupos y lo que los desbloquea** (`ServicioDesbloqueo::GRUPOS`, cada uno exige los pasos de
  `ServicioPuestaEnMarcha` anteriores):

  | Grupo | Secciones | Se desbloquea con |
  | --- | --- | --- |
  | (siempre) | Inicio, Recorrido, Mi tienda, Seguridad, Soporte | — |
  | `categorias` | Categorías | Tipo de tienda y datos fiscales |
  | `catalogo` | Productos, Marcas, Datos de productos | Primera categoría |
  | `entregas` | Envíos, Cobros | Primer producto publicado |
  | `vitrina` | Editor, Apariencia, Menú, Páginas, Cupones, Usuarios | Envíos y cobros |
  | `ventas` | Pedidos, Facturas, Devoluciones, Clientes, Reseñas | Abrir la tienda |

- **Solo durante la puesta en marcha:** tienda en `borrador`, recorrido no `terminado` y sin
  pedidos. Una tienda activa, suspendida o que ya abrió alguna vez no tiene candados.
  `ServicioTiendas::cambiarEstado` marca el recorrido `terminado` cuando la tienda pasa a `activa`
  (desde el panel o desde la plataforma), así que ocultarla después no vuelve a bloquear nada.
- **El servidor lo hace cumplir:** middleware `panel.desbloqueo:{grupo}`
  (`ExigirGrupoDesbloqueado`) en todas las rutas del grupo, también las de escritura y los POST del
  recorrido. El dueño va al primer paso esencial pendiente del recorrido; los demás, al tablero. En
  los grupos de rutas que ya tenían `->middleware('can:…')` se combinó en una lista: en un
  `RouteRegistrar`, un segundo `->middleware()` **reemplaza** al primero.
- **Menú:** `x-enlace-nav` con `bloqueado` muestra candado y el motivo propio de cada sección («Se
  desbloquea al crear su primera categoría»). Lo calcula un compositor de la vista
  `components.layouts.panel` (`bloqueosPanel`).
- **Recorrido obligatorio:** se quitó «Hacerlo después» (ruta `panel.asistente.omitir`) y «Lo haré
  por mi cuenta» del tablero. El orden pasó a ser el de la lista: tienda, categoría, producto,
  entrega, cobro, estilo, portada y abrir. Un paso esencial pendiente no se salta
  (`ServicioAsistenteInicio::permitido`); estilo y portada sí («Saltar por ahora»). Lo hecho se puede
  repasar. Las tiendas con el estado viejo `omitido` quedan en puesta en marcha.
- **Aviso al guardar:** el recorrido muestra «Se guardó» con el mensaje del paso y pasa al
  siguiente, con el botón «Siguiente». «Hacerlo» de la lista del tablero lleva al paso del recorrido
  (`ServicioPuestaEnMarcha`, clave `asistente`). Mientras dura la puesta en marcha, cada pantalla
  del panel muestra «← Volver a la lista».
- **Enlace de la tienda:** el registro ya no lo pide; `ServicioTiendas::enlaceDisponible` lo saca
  del nombre (`Str::slug`) y agrega `-2`, `-3`… si está ocupado o reservado (sin letras queda
  `tienda`, que está reservado, así que da `tienda-2`). Cambiarlo es la función de plan
  `FuncionPlan::EnlacePropio` (`enlace_propio`): la migración `2026_12_09_000001` se la da a los
  planes de pago con lista de funciones (Emprendedor y Comercio). Desde **Mi tienda**,
  `PUT panel.tienda.enlace` con `CambiarEnlaceTiendaRequest` (mismas reglas de slug, ignorando el
  propio); `ServicioTiendas::cambiarEnlace` revisa el plan, invalida la caché de la vitrina y audita
  el anterior y el nuevo. El enlace viejo deja de funcionar (404). Antes, la regla era que solo la
  plataforma lo cambiaba.
- **No incluye dominio propio** (`www.sutienda.com`): el usuario eligió solo cambiar el enlace.
  Un dominio propio cambia la resolución de la tienda, los certificados y el Caddyfile (vetado), y
  se planea aparte.
- **Pruebas:** `DesbloqueoPanelTest`, `EnlaceTiendaTest`; se ajustaron `AsistenteInicioTest` y
  `PantallasVitrinaPanelTest` al nuevo orden.

## Anexo: comprar con cuenta, stock visible y catálogo de ejemplo (02/12/2026)

Pedido del usuario al revisar en local: «el cliente debe tener su perfil para ver su historia y
pedidos; al volver solo queda el correlativo del pedido y no se sabe de quién es». Decidió que para
completar la compra hay que tener cuenta, que la tienda sigue abierta para mirar, y que el correo sirva
para mandar promociones. Sin cambios al modelo de datos.

- **Comprar exige cuenta.** El grupo `vitrina.checkout.*` lleva `cliente.cuenta`. Sin sesión, el
  checkout lleva a `cuenta/ingresar` (con `url.intended` al checkout); la pantalla dice «Ingrese para
  terminar su compra» y ofrece crear la cuenta. La cotización (JSON) responde 401 sin tocar el
  destino. Mirar el catálogo y llenar el carrito siguen sin cuenta. Ya **no se crean compradores
  invitados**: reemplaza el punto «Comprador sin cuenta» del anexo de la fase 4 y el hash de la
  contraseña del invitado fuera de la transacción (ya no hay hash en el checkout). Los invitados que
  ya existían reclaman su cuenta como antes.
- **El pedido es de la sesión.** `ServicioPedidos::crearDesdeCarrito($token, $datos, Cliente $cliente)`
  rechaza un cliente de otra tienda y guarda en su perfil el nombre, el teléfono y el NIT (si no es CF)
  que escribió. `CheckoutRequest` ya no recibe `email`; el checkout muestra el de la cuenta sin campo.
- **Registro que entra de una vez** (decisión del usuario frente a un código por correo). Con un
  correo nuevo, `ServicioCuentaCliente::registrar` crea la cuenta, inicia sesión (rotada, carrito
  asociado, auditoría con `metodo: registro`) y manda el correo de verificación. Para volver a
  entrar otro día hay que haberlo confirmado, como antes. Con un correo existente no entra nadie: se
  manda el enlace y la respuesta no lo revela. Una cuenta nueva no tiene historial que exponer.
  «Mi cuenta» avisa si falta confirmar y permite pedir el enlace otra vez
  (`POST cuenta/confirmacion`, `throttle:contrasena`).
- **Promociones.** El registro pregunta, sin marcar de antemano, si quiere recibir ofertas,
  descuentos y novedades (`acepta_marketing`). Solo cuentan quienes además confirmaron el correo
  (`Cliente::scopeAceptanPromociones`): el panel de Clientes los filtra y los cuenta. **El envío de
  campañas no existe todavía**: hace falta decidir si es una tabla nueva y cómo se da de baja.
- **Ofertas en la cuenta:** «Ofertas para usted» reutiliza `CatalogoVitrina::paraSeccion('ofertas')`.
- **Acceso a la cuenta** en el encabezado de las tres plantillas (`x-vitrina.boton-cuenta`), sin datos
  de la persona porque las páginas públicas pueden ir en caché.
- **Stock visible.** Reemplaza «nunca el stock exacto» del selector de variantes: el navegador recibe
  `disponibles` (el stock con tope de `CarritoItem::CANTIDAD_MAXIMA`, 99). La ficha dice «N
  disponibles» o «Más de 99 disponibles» (con pocas, sigue «¡Últimas N unidades!») y la cantidad no
  pasa de eso; el carrito dice hasta cuántas puede llevar. El servidor sigue validando al agregar y al
  comprar.
- **Recorrido sin botones repetidos.** Categorías y Productos ya no traen «Listo, seguir…» además del
  «Siguiente» de abajo; un paso con formulario ya hecho avanza con «Guardar y seguir» y abajo solo hay
  «Seguir sin cambios»; en el tablero, con la franja «Continuar el recorrido», la lista marca «Es el
  que sigue» en vez de otro «Hacerlo». Corrige además `siguientePendiente()`, que seguía el orden de
  `hechos()` y mandaba a «Su estilo» después de los datos.
- **Datos de ejemplo.** Doce productos por tienda con stock de 4 a 120, ofertas y variantes dentro del
  límite de cada plan; cada tienda con su rubro y un comprador `comprador@{slug}.test`.
  `PlanesSeeder` fija funciones y campos propios solo al crear el plan (desde cero quedaban en nulo y
  Gratis tenía todo).
- **Prueba de carga:** `CargaSeeder` siembra 200 compradores verificados y vuelve a abrir la tienda
  (estaba rota desde el 01/12: faltaban rubro y categoría, y el enlace ya no se elegía);
  `PLATAFORMA_LIMITE_INGRESO_IP` sube el límite de inicio de sesión solo en ese entorno.
- **Pruebas:** `CompraConCuentaTest`; se ajustaron las del checkout con el ayudante `pagar()`, que
  ahora compra con sesión, y `verCheckout()`.

## Anexo: armería, mapa, menú desplegable y tiendas nuevas (02/12/2026, noche)

Apuntes del usuario: «ubicación por mapa, con subcategorías, con stock, historia de compra y perfil de
usuarios, armería, ropa, tecnología, poder deseleccionar las categorías, menú de editor desplegable,
agregar armerías». Stock e historial ya estaban (anexo anterior). Lo demás se le preguntó antes.

- **Armería.** `RubroTienda::Armeria` (`armeria`, columna de texto: sin migración) con campos
  marca, calibre, material, compatibilidad y «Requiere licencia de la DIGECAM» (sí/no), y categorías
  sugeridas. La plataforma no gestiona licencias; los datos de ejemplo no incluyen armas ni municiones.
- **Quitar una categoría en el recorrido.** `DELETE panel.asistente.categoria.quitar`
  (`can:delete,categoria`, 403 con la de otra tienda). `ServicioCategorias::quitarVacia` solo borra
  (lógico) una categoría sin productos ni subcategorías; si no, lo explica.
- **Menú desplegable.** En modo automático, `x-vitrina.menu` lleva las subcategorías activas
  (`CatalogoVitrina::categorias()` ya las cargaba). En pantallas `md` y mayores, un `<details
  data-submenu>` con «Todo en …» y las subcategorías: funciona sin JavaScript y `vitrina.js` deja uno
  abierto a la vez (se cierra al pulsar fuera o con Escape). La fila de categorías de las plantillas
  clásica y minimalista deja de desplazarse de lado desde `md` para no cortar el desplegable. En el
  menú del teléfono de la plantilla moderna van con sangría. Un menú propio del dueño no cambia.
- **Ubicación por mapa** (autorizada: tabla tocada y dependencia nueva).
  - Migración `2026_12_10_000001`: `latitud`/`longitud` DECIMAL(9,6) nulas en `tiendas` y
    `direcciones_cliente`; `latitud_entrega`/`longitud_entrega` en `pedidos`, copiadas al comprar con
    envío (se congelan como los precios; al retirar en tienda quedan nulas).
  - Validación `ValidaUbicacion`: texto con hasta seis decimales, las dos o ninguna, dentro de
    Guatemala (latitud 13.5 a 18, longitud −92.5 a −88). Nunca pasan por float.
  - Interfaz: `x-mapa-elegir` (marcar tocando el mapa o con la ubicación del teléfono; campos ocultos)
    y `x-mapa-ver` (mapa más enlace «Abrir en el mapa» a openstreetmap.org, que sirve sin JavaScript y
    al imprimir). `resources/js/comun/mapa.js` con Leaflet 1.9.4, cargado con `import()` solo en las
    páginas que tienen un mapa; los de solo ver se arman al entrar en pantalla. Punto con
    `circleMarker`, sin las imágenes del marcador de Leaflet.
  - Dónde: Mi tienda y el paso «Su tienda» del recorrido; pie de la vitrina; checkout (envío) y
    direcciones del perfil; detalle del pedido y hoja impresa en el panel.
  - Cabeceras: `img-src` suma solo `https://tile.openstreetmap.org`; `Permissions-Policy` pasa a
    `geolocation=(self)`.
  - Los mosaicos públicos de OpenStreetMap son para poco tráfico: con mucho uso, un proveedor propio.
- **Tiendas de ejemplo:** Armería El Quetzal (Gratis, clásica), Moda La Ceiba (Emprendedor, moderna)
  y Tecno Kukulcán (Comercio, minimalista), cada una con cuatro categorías y ocho subcategorías, doce
  productos, su ubicación y un comprador `comprador@{slug}.test`.
- **Pruebas:** `UbicacionMapaTest`; nuevas en `CamposProductoTest`, `AsistenteInicioTest` y
  `MenuVitrinaTest`; se ajustó `CabecerasSeguridadTest`.

## Anexo: productos solo en vitrina (02/12/2026, noche)

Pedido del usuario: armas y municiones en el catálogo de la armería, pero «como vitrina, no así que se
pueda hacer compras». Antes se construyó un apartado con reserva de stock; el usuario prefirió solo
mostrarlas, con el precio y sin las existencias. El apartado se deshizo con `git revert` (nunca salió de
local) y su tabla no existe.

- **Migración `2026_12_12_000001`:** `productos.solo_vitrina` (bool) y `puntos_retiro.latitud` y
  `longitud` (DECIMAL(9,6)).
- **No se vende en línea:** `ServicioCarrito::varianteVendible` rechaza un producto `solo_vitrina`, el
  resumen del carrito lo avisa si cambió después de agregarlo y `ServicioPedidos::renglonesVendibles`
  lo rechaza al comprar.
- **No publica existencias:** `CatalogoVitrina::selector` manda `disponibles` y `quedan` en nulo; la
  ficha dice «Consulte existencias en la tienda». El precio sí se muestra.
- **Ficha:** aviso «Solo en vitrina» (en una armería, con DPI y licencia de la DIGECAM), sin cantidad
  ni botón de compra; «Dónde conseguirlo» con las sucursales activas (puntos de retiro) y su punto en
  el mapa, «Llamar a la tienda» y WhatsApp. Tarjeta con la insignia «Se compra en tienda».
- **Panel:** casilla «Solo vitrina» en el producto; mapa en el formulario de cada punto de retiro.
- **Pruebas:** `SoloVitrinaTest` (6).

## Anexo: campañas, avisos, rescate de cuentas, demostración y finanzas (02/12/2026, segunda sesión)

Pedidos del usuario en una misma sesión. Cada tabla nueva la aprobó él antes de crearla.

- **Migración `2026_12_13_000001`: `campanas` y `campana_envios`.** Correos de promoción de la tienda
  (función de plan `campanas_correo`). Texto plano que se imprime escapado; un botón opcional a la
  portada, los productos o una categoría. Solo a compradores que aceptaron promociones y confirmaron su
  correo, comprobado otra vez antes de cada envío. La llave única `(campana_id, cliente_id)` y la
  reserva del renglón antes de enviar impiden repetir un correo aunque el trabajo se reintente. Tope
  diario de toda la plataforma y máximo mensual por tienda (`config/plataforma.php`, `campanas`). Enlace
  firmado de baja y cabecera `List-Unsubscribe`. Borrado lógico.
- **Migración `2026_12_14_000001`: `users.contrasena_temporal_at`.** El superadministrador rescata la
  cuenta de un dueño o empleado: contraseña temporal, doble factor reiniciado, sesiones invalidadas
  (`remember_token` nuevo) y bitácora con motivo. El middleware `contrasena.propia` obliga a cambiarla
  antes de usar el panel (salvo perfil, doble factor e impersonación). El correo de aviso nunca lleva
  la contraseña.
- **Migración `2026_12_14_000002`: `notificaciones`.** La campanita del panel y de la plataforma, con
  el canal `database` de Laravel (uuid, `notifiable` polimórfico, `data`, `read_at`). Cada aviso guarda
  el **nombre de una ruta** del área y sus parámetros, nunca una URL; al abrirlo se comprueba que la
  ruta empiece por el área y exista. Durante la impersonación no se marca como leída. Excepción en
  `ModelosOperativosTest`: pertenece a su destinatario y solo se consulta por esa relación.
- **Tiendas de demostración.** Sin tablas: `DatosDemostracion` (datos fijos, sin Faker, que no existe
  con `--no-dev`), `PreparadorTiendaDemostracion` y `ServicioDemostracion`. Se cargan una vez,
  **suspendidas** (fuera del directorio), y el botón del superadministrador cambia su estado. El
  historial de pedidos se crea por el flujo real (carrito, pedido, estados) y se le pone la fecha de
  cuando ocurrió. Fotos en `database/demo/fotos`, bajadas de Pexels una vez con `demo:fotos`.
- **Migración `2026_12_14_000003`: `cobros_suscripcion` y `gastos_plataforma`.** Finanzas de la
  plataforma, solo para el superadministrador (permiso nuevo `plataforma.finanzas`).
  - `cobros_suscripcion`: lo que de verdad entró. `plan_id` y `suscripcion_id` se congelan desde la
    suscripción vigente, nunca del formulario. No se borra ni se edita: se anula (`anulado_at`,
    `anulado_por`, `anulado_motivo`).
  - `gastos_plataforma`: concepto, categoría, proveedor, monto DECIMAL(12,2), moneda `GTQ`/`USD`,
    `tipo_cambio` DECIMAL(10,4) guardado con el gasto (1 en quetzales), periodicidad mensual, anual o
    única, vigencia y borrado lógico.
  - **Balance del mes** (`ServicioFinanzas::resumenMes`): cobros no anulados con fecha en el mes,
    menos el peso mensual de cada gasto vigente (anual ÷ 12, único solo en su mes), todo en quetzales
    con bcmath y redondeado una sola vez, al total.
  - **Proyección**: suma de `precio_mensual` de las suscripciones de pago en estado efectivo activo,
    sin las tiendas de demostración; las de prueba se cuentan aparte. Gastos recurrentes: mensuales y
    anuales vigentes hoy.
  - **Comisiones**: informativas, recorriendo tienda por tienda en su ámbito (patrón de
    `ServicioMetricasPlataforma`), con caché de 10 minutos. Hoy no se cobran, así que no entran al
    balance.
  - **Diagnóstico de ofertas** (`simular`, no se guarda): pérdida mensual (rebaja × tiendas que pagan
    el plan, si la oferta alcanza a todas), margen con la oferta, tiendas nuevas para recuperar la
    pérdida y para volver al equilibrio (división redondeada hacia arriba en centavos enteros).
    Veredicto: *no conviene* si el precio queda en cero para todas o si recuperar exige más del doble
    de las tiendas que hoy pagan el plan; *conviene* si el margen sigue cubriendo los gastos;
    *conviene solo si llegan N tiendas* en otro caso.
  - **Reporte mensual en PDF** con Dompdf y las mismas restricciones que la factura (sin recursos
    remotos, sin PHP ni JavaScript, `chroot` en las vistas).
  - Excepciones en `ModelosOperativosTest`: son registros de la plataforma, no datos de una tienda.
- **Sin tabla:** consultor de NIT (`ConsultaNit`, con `ConsultaNitSimulada` mientras no haya
  certificador), menú de teléfono con subcategorías en las tres plantillas, registro por pasos,
  diálogos propios en lugar de `confirm()`/`alert()` y el superadministrador que no cambia su propio
  rol.
- **Pruebas nuevas:** `ConsultaNitTest`, `CampanasTest`, `MenuVitrinaTest`, `RegistroPorPasosTest`,
  `RecuperacionContrasenaTest` (7), `NotificacionesTest` (10), `DemostracionTest` (9) y
  `FinanzasTest` (10).

## Anexo: editor de logo (03/12/2026)

- **Sin tablas ni columnas nuevas.** El tamaño del logo en el encabezado (`logo_tamano`: chico,
  mediano o grande; por defecto mediano) es una opción más del JSON `vitrina_personalizacion` de
  `tienda_configuraciones`, con lista blanca en `PersonalizacionVitrina::OPCIONES`, igual que el resto
  de la personalización (anexo del 27/11/2026).
- **El ajuste ocurre en el navegador, antes de subir**, como las fotos de producto (anexo del
  30/11/2026): quitar márgenes, acercar, mover y girar sobre un `<canvas>`. El resultado viaja en
  **PNG** para no perder la transparencia; el servidor lo valida y lo guarda igual que cualquier logo
  (WebP con canal alfa). El navegador no decide nada que el servidor no vuelva a comprobar.
- **Fotos de la demostración:** siguen saliendo de Pexels (`demo:fotos`). Se evaluó Pixabay y no se
  cambió: pide lo mismo (llave y descargar las fotos) y no resolvía la falla, que era del entorno.

## Anexo: categorías solo en vitrina (03/12/2026)

Pedido del usuario: que armas y municiones nunca se puedan comprar ni facturar en línea aunque al
dueño se le olvide marcar un producto. Eligió la regla por categoría (en lugar de que toda armería
naciera en vitrina).

- **Migración `2026_12_15_000001`:** `categorias.solo_vitrina` (bool, falso por defecto).
- **La categoría manda:** `ServicioCategorias::actualizar` deja `solo_vitrina` en todos los productos
  de la categoría y de sus subcategorías cuando ella o su superior está marcada; también cuando una
  subcategoría entra a una marcada. Desmarcarla no libera nada: volver a vender en línea se decide
  producto por producto.
- **El producto no puede salir:** `ServicioProductos::crear` y `actualizar` fuerzan `solo_vitrina`
  si la categoría lo exige, aunque se desmarque la casilla o se mueva el producto. En el panel, la
  casilla sale fija con «Lo exige su categoría».
- **Segunda defensa:** `Producto::seVendeSoloEnTienda()` (producto marcado o categoría que lo exige)
  se revisa al agregar al carrito, en el resumen del carrito y en `ServicioPedidos` antes de crear
  el pedido, que es lo último antes del cobro y de la factura.
- **Demostración:** en la armería, «Armas» y «Municiones» vienen marcadas.
- **Pruebas:** `CategoriaSoloVitrinaTest` (6) y una comprobación en `DemostracionTest`.

## Anexo: pulido del 03/12/2026 (tarde): sesiones, contraseña de plataforma, campanita y vitrina

Pedidos del usuario: historial de inicios de sesión y cerrar las que no se usan; recuperar la
contraseña del superadministrador; que las notificaciones se vean; logos más visibles; portadas más
vistosas; menú lateral que se oculte sin chocar con la barra de soporte.

- **Tabla nueva `sesiones_acceso`** (migración `2026_12_16_000001`, autorizada por el usuario para el
  panel y la plataforma, sin compradores). Una fila por inicio de sesión: `guard` (`web` o
  `plataforma`), `usuario_id`, `ip`, `user_agent` (250), `iniciada_at`, `ultima_actividad_at`,
  `cerrada_at` y `motivo_cierre` (`MotivoCierreSesion`: salida, cerrada a distancia, cambio de
  contraseña). **No guarda el identificador de la sesión**: la sesión guarda el id de su fila en
  `sesion_acceso.{guard}` y el middleware `sesion.acceso:{guard}` la saca si su fila está cerrada.
  Por qué una tabla: en el servidor las sesiones viven en Redis y no se pueden listar ni cerrar una
  por una. Sin ámbito de tienda, como `notificaciones`: pertenece a su usuario y solo se consulta por
  `User::sesionesAcceso()` o `AdministradorPlataforma::sesionesAcceso()`, que filtran por guard. Se
  conserva 90 días (`model:prune`, 04:15). «Última actividad» se escribe a lo sumo cada 5 minutos.
- **Contraseña del equipo de plataforma por correo** (decisión del usuario: enlace y después el
  doble factor de siempre). Broker `plataforma` en la misma tabla `password_reset_tokens`, con la
  llave prefijada `plataforma:{correo}` (`getEmailForPasswordReset`): el enlace del panel y el de
  plataforma no se pisan aunque el correo sea el mismo. Solo cuentas activas. Al restablecer:
  `remember_token` nuevo, sesiones del historial cerradas, auditoría y correo de aviso.
- **Campanita:** `GET {área}.notificaciones.recientes` (límite `campanita`, 20 por minuto) devuelve
  cuántos sin leer y los seis últimos, sin la ruta interna. El navegador pregunta cada 30 s solo con
  la pestaña visible y con actividad en los últimos 10 minutos, para no mantener viva una sesión
  olvidada. Sin tablas nuevas.
- **Vitrina, sin tablas nuevas:** la sección Portada suma `estilo` (fondo, dividida, tarjeta,
  degradado, enmarcada, revista; por defecto «fondo», la de siempre) y `mostrar_logo` (bandera,
  activa). Los tamaños del logo del encabezado subieron un escalón.
- **Menú lateral:** la preferencia de ocultarlo va en la cookie `menu_lateral` (sin cifrar, solo se
  acepta el valor `oculto`). La barra de soporte publica su altura en `--alto-soporte`.
- **Personalización de páginas, sin tablas nuevas** (pedido: «que no se vean básicas»; el usuario
  eligió más estilos por sección, secciones nuevas y diseños listos). Todo vive en el JSON de
  secciones que ya existía:
  - Toda sección con colores, salvo Portada y Cinta, suma `textura` (liso, degradado, resplandor,
    puntos, rayas) y `forma` (recta, onda, curva, diagonal, recuadro). Por defecto liso y recta, así
    que lo guardado antes no cambia. La forma la recorta con una máscara la sección **siguiente**.
  - Tres tipos nuevos, avanzados (el plan sin «secciones avanzadas» no los muestra): `cifras`,
    `pasos` y `llamada` (banda de llamada a la acción).
  - `Disenos::paginas()`: «Sobre nosotros», «Cómo comprar», «Promoción» y «Contacto». Los ofrece
    el editor de una página secundaria; el de inicio y el asistente siguen con `Disenos::todos()`.

## Anexo: un solo editor de la tienda (03/12/2026, noche)

Pedido del usuario: «que ya no vayan separadas las cosas» (eligió «Un solo editor»; la primera etapa,
«Guardar y aplicar cambios» con Rehacer, ya estaba). **Sin tablas ni columnas nuevas.**

- **Pestañas Secciones, Estilo, Logo, Menú y Pie y redes** en el editor de la página de inicio
  (`panel.editor.edit?pestana=…`). Las de una página secundaria siguen solo con secciones: el estilo
  y el menú son de toda la tienda. `GET panel/apariencia` y `GET panel/menu` redirigen a su pestaña
  (mismo middleware y misma policy); sus `PUT` se conservan con las mismas validaciones.
- **Un solo guardado.** `PUT panel/editor` recibe `bloques` y, si vienen, `apariencia[...]` y
  `menu[...]` (`GuardarEditorTiendaRequest`). Cada parte se valida con las reglas de siempre
  (`ActualizarAparienciaRequest::reglasDeEstilo('apariencia.')` y
  `GuardarMenuVitrinaRequest::reglasMenu('menu.')`, con las referencias entre campos prefijadas). Si
  una parte falla, no se guarda ninguna. `ServicioEditorTienda::guardarTodo` lo hace en una
  transacción: apariencia (bloqueo de su fila), página y menú, en ese orden.
- **El logo se sube al elegirlo** (`POST panel/editor/logo`, límite `imagenes`) a
  `tiendas/{id}/apariencia/` y no se aplica: el guardado trae su `public_id` en `apariencia[logo]`.
  Solo se acepta un id de la apariencia de la misma tienda con el formato del almacén, y nunca el
  banner. Vacío quita el logo; el reemplazado se borra después de confirmar, y volver a mandar el
  mismo no lo borra. Un logo subido y nunca guardado queda en el almacén, igual que las imágenes de
  secciones sin guardar.
- **Vista previa con el borrador completo.** `POST panel/editor/vista-previa` acepta también
  `apariencia` y `menu` sin rechazar valores a medio escribir: `ServicioApariencia::borrador()` y
  `ServicioMenuVitrina::desdeFormulario()` aplican las mismas listas blancas que la vitrina, y lo que
  no pasa queda como está guardado. El menú y «Ubicaciones» del borrador llegan al compositor por el
  atributo de la petición `CompositorVitrina::BORRADOR`, que la vitrina pública nunca tiene. Nada se
  guarda.
- **Deshacer y Rehacer** guardan el estado completo (secciones y pestañas). En el navegador, el
  borrador de las pestañas es el formulario mismo (`resources/js/editor/ajustes-tienda.js`).

## Anexo: ficha del producto, avisos al comprador y huecos del flujo (04 y 05/12/2026)

Los huecos 1 a 10 los encontró el recorrido de `docs/flujo-de-la-aplicacion.md` (anexo B). Solo el
hueco 8 cambia el modelo de datos, con la decisión del usuario.

**Cambio al modelo: borrado lógico de `clientes`** (hueco 8, opción a del usuario, migración
`2026_12_18_000001_agregar_borrado_logico_a_clientes`).

- `deleted_at` y la columna generada `vigente` (1 si no está borrada, NULL si lo está). La llave única
  pasa de `(tienda_id, email)` a `(tienda_id, email, vigente)`, el mismo patrón que las demás tablas
  con borrado lógico: con `deleted_at` en la llave, dos cuentas vivas con el mismo correo no chocarían,
  porque en MySQL dos NULL no son iguales.
- **«Cerrar mi cuenta»**: el comprador confirma escribiendo su correo. Se borran nombre, teléfono, NIT,
  direcciones y Google; el correo pasa a un dominio `.invalid`, que nunca recibe correo. Pedidos y
  facturas no se tocan: sus relaciones cargan la cuenta cerrada (`withTrashed`, que solo alcanza al
  borrado lógico, no al ámbito de tienda) y la muestran como «Cuenta cerrada». Puede volver a
  registrarse con el mismo correo. La bitácora lo registra sin datos personales.

**Permisos: el empleado despacha** (hueco 6). `PedidoPolicy::cambiarEstado` le deja marcar en
preparación, en camino, listo para recoger, no se pudo entregar y entregado. No cancela, no marca
pagado, no manda a revisión y no marca «entregado y cobrado» un pedido de contra entrega. Lo revisa el
Form Request; el panel solo le muestra lo que puede elegir. Comprobantes y devoluciones siguen siendo
del dueño y el administrador.

**Avisos que faltaban** (sin tablas nuevas; usan `notificaciones` y el job de correos de siempre):

- **Quejas** (huecos 2, 3 y 10). La queja de un comprador y cada mensaje suyo avisan en la campanita al
  dueño y a los administradores (el empleado no, porque no puede responderla). Cada respuesta pública
  le llega por correo con el enlace firmado; al presentarla, solo si la presenta una cuenta con ese
  mismo correo, porque el formulario es público. La respuesta de la tienda la deja «esperando
  respuesta», igual que la de la plataforma.
- **Pedido cancelado y comprobante rechazado** (huecos 4 y 5): correos al comprador, también en las
  cancelaciones automáticas por vencimiento. El de cancelación dice si la tienda le devolverá un pago
  aprobado.
- **«Pedir una devolución»** (hueco 1) en el pedido entregado: abre el formulario de quejas con el tipo
  «Devolución o cambio» y el número de pedido. La columna del tipo es texto: sin migración.
- **Contra entrega sin atender** (04/12): a los 3 días en PENDIENTE
  (`plataforma.dias_aviso_contra_entrega`), un aviso a su tienda, una sola vez por pedido (el aviso
  guardado es la marca). Corre cada día a las 14:00 UTC (8:00 de Guatemala).

**Plataforma y operación:**

- **«Renovar mi plan»** (hueco 9) en los avisos de vencimiento y de solo lectura: abre «Pedir ayuda» con
  un tema de una lista fija. En solo lectura se permite abrir y responder solicitudes de soporte; lo
  demás sigue bloqueado. El cobro de la suscripción sigue manual.
- **Borradores abandonados** (hueco 7): `tiendas:retirar --borradores-inactivos=N` (N ≥ 30) lista las
  tiendas en borrador sin pedidos y sin cambios en N días. No retira nada ni se combina con
  `--confirmar`: retirar sigue siendo manual (suspender con motivo y retirar por dirección).
- **Imágenes huérfanas** (04/12): `imagenes:huerfanas --confirmar` corre cada día a las 04:30 y borra
  las del editor con más de 7 días que ningún dato de su tienda menciona.

**Vitrina y editor** (sin tablas ni columnas nuevas; todo va en la personalización de la vitrina, con
lista blanca):

- **Pestaña Ficha** (04/12): hasta tres garantías propias con ícono de una lista fija, información en
  pestañas, un texto de envíos y devoluciones común a todos los productos, y la fila de relacionados
  oculta o con otro título. Sin tocarla, la ficha queda igual.
- **Filtros por dato de producto** (04/12) en la categoría («Marca del vehículo: Toyota»). Salen de los
  datos de los productos visibles; uno que distingue a cada producto, como el número de parte, no
  aparece. Lo que llega en `f[campo]` se compara con los valores existentes: un valor inventado o de
  otra tienda no filtra nada.
- **Encabezado transparente sobre la portada** (aprobado el 04/12): solo en el inicio y solo si la
  primera sección es una portada con imagen de fondo o en tarjeta. Un script con nonce lo activa; sin
  JavaScript, el encabezado es el de siempre.
- **Recorte de las imágenes de las secciones** (aprobado el 04/12) antes de subirlas. La geometría pasó
  a `resources/js/comun/encuadre.js`, compartida con las fotos de producto. PNG o WebP conservan la
  transparencia.

## Anexo: ideas nuevas del 05/12/2026

Siete ideas elegidas por el usuario. Solo las dos últimas cambian el modelo de datos, con las tablas
que el usuario aprobó.

**Para el comercio** (sin tablas nuevas):

- **Exportar a Excel**: pedidos, clientes, productos y resumen contable en CSV (UTF-8 con BOM). Cada
  celda que empieza con `=`, `+`, `-`, `@`, tabulador o retorno lleva un apóstrofo delante, para que
  Excel no la ejecute como fórmula. Permiso `TiendaPolicy::exportar`, límite de 10 por minuto y
  registro `datos_exportados` en la bitácora.
- **Aviso de poco stock**: en «Mi tienda», cada tienda elige su mínimo (0 = solo al agotarse) y si
  quiere un resumen diario por correo. Se guarda en `tienda_configuraciones` (clave `aviso_stock`). La
  campanita, el inicio del panel y las estadísticas usan ese mismo mínimo. La tarea
  `inventario:resumen-stock-bajo` corre a las 14:05 UTC y manda un correo por tienda y día como máximo.
- **Estilos de un clic** en la pestaña Estilo del editor: ocho combinaciones de plantilla, paleta,
  letra, esquinas, fondo, pie, títulos, botones y tarjeta (`EstilosVitrina`). Solo llenan el
  formulario: se ven en la vista previa, se deshacen y se guardan con las validaciones de siempre. Si
  el plan no incluye tipografías, el estilo no cambia la letra.
- **Panel oscuro y letra grande**: preferencia de cada persona en su navegador (cookies `panel_tema` y
  `panel_letra`, sin cifrar y con lista blanca). El servidor la pone en el `<html>`, así que la página
  aparece ya con el tema, sin parpadeo. El modo oscuro redefine las escalas de color del tema. La vitrina
  y el editor de la tienda no cambian.

**Para el comprador:**

- **Volver a comprar** desde un pedido entregado: llena el carrito con lo que hay. Recorta a lo
  disponible y omite lo que ya no se vende.
- **Lista de deseos**: tabla nueva `favoritos` (`id`, `tienda_id`, `cliente_id`, `producto_id`,
  `created_at`; única `(tienda_id, cliente_id, producto_id)`).
  - Desde el corazón de la ficha se guarda o se quita.
  - «Mis favoritos» muestra solo lo que sigue a la venta.
  - Máximo 200 por comprador.
- **Avísame cuando haya**: tabla nueva `avisos_existencia` (`id`, `tienda_id`, `cliente_id`,
  `variante_id`, `created_at`, `avisado_at`; única `(tienda_id, cliente_id, variante_id)`).
  - Se pide solo sobre una variante agotada de un producto a la venta.
  - La tarea `inventario:avisar-existencias` corre cada 10 minutos. Reclama cada aviso con una
    actualización condicional antes de encolar el correo, así que sale una sola vez, sin importar por
    dónde volvió el stock.
  - Si al enviar ya no hay stock, el aviso vuelve a quedar pendiente.
  - Pedirlo otra vez, después de un aviso, lo deja pendiente de nuevo.
  - Máximo 50 pendientes por comprador.

Las dos tablas llevan el ámbito de tienda y una policy con el comprador como actor
(`FavoritoPolicy`, `AvisoExistenciaPolicy`). El ámbito separa las tiendas: otra tienda recibe 404. La
policy separa a los compradores de una misma tienda: otro comprador recibe 403.

Son marcas del comprador, no documentos, así que al quitarlas se borra la fila. «Cerrar mi cuenta»
también borra las suyas.

Sin cuenta, el corazón y «Avísame» llevan a ingresar con `volver=producto`. El regreso sale de una
lista cerrada: solo vuelve a la ficha si el producto está a la venta en esa tienda.
