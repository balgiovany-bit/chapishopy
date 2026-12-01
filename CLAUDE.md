# Chapishopy — Instrucciones del proyecto

Plataforma SaaS multi-tenant de comercio electrónico para Guatemala. Un solo despliegue de
Laravel donde varios comercios independientes se registran y cada uno administra su catálogo,
inventario, pedidos y clientes con su propia URL pública, aislados entre sí por `tienda_id`.

El diseño lógico completo (34 tablas, flujos, decisiones) está en `docs/diseno-logico-v2.md`.
Este archivo contiene lo que hay que respetar al escribir
código y se basta a sí mismo: si algo de aquí contradice al documento, se pregunta antes de decidir.

---

## 1. Reglas inviolables

Estas once reglas no se negocian ni se "simplifican por ahora". Romper cualquiera produce fugas de
datos entre comercios, pérdida de dinero o facturas inválidas.

1. **`tienda_id` jamás se lee de la petición en el panel de administración.** Sale del usuario
   autenticado. Nunca de un campo oculto, de la URL ni del cuerpo del formulario.
2. **Todo modelo operativo lleva el trait de ámbito de tienda.** Sin excepciones. Un modelo nuevo
   sin el trait es una fuga esperando a ocurrir.
3. **Prohibido `DB::table()`, `DB::select()` y SQL crudo** salvo autorización explícita del
   responsable, porque el global scope no los alcanza. Si parece imprescindible, se pregunta primero.
4. **El dinero es `DECIMAL(12,2)` y se opera con `bcmath`.** Nunca `float`, nunca `round()` sobre
   flotantes, nunca aritmética de dinero en JavaScript que luego se envíe al servidor.
5. **El total siempre se recalcula en el servidor.** El precio que ve el cliente es informativo.
   Ningún monto que venga del navegador entra en un cobro, una factura o un pedido.
6. **Los precios se congelan en el pedido.** `pedido_items` guarda `precio_unitario`, `nombre_producto`
   y `sku` como datos propios, no como referencia al producto.
7. **El stock vive en las variantes, nunca en el producto.** Un producto sin opciones recibe una
   variante única con huella vacía.
8. **Leer y descontar stock es una sola operación indivisible.** Nunca leer, comprobar en PHP y
   después actualizar.
9. **Los consecutivos nunca se generan con `MAX + 1`.** Contador propio con bloqueo dentro de la
   transacción.
10. **Toda operación que mueve dinero o stock lleva llave de idempotencia.** Checkout, webhook y
    emisión de documento fiscal.
11. **Nada se borra físicamente.** Borrado lógico en productos, variantes, pedidos, tiendas, páginas
    y categorías. Y el `deleted_at` entra en las llaves únicas.

---

## 2. Stack y entorno

| Componente | Versión | Nota |
| --- | --- | --- |
| PHP | 8.4 | `bcmath` habilitada, obligatoria para cálculo de IVA |
| Laravel | 13.x | |
| MySQL | 8.0 en contenedor | `utf8mb4` / `utf8mb4_unicode_ci` |
| Redis | En contenedor | Sesión, caché y colas |
| Blade | — | Motor de vistas |
| JavaScript Vanilla modular | — | Un archivo por módulo, cargado con `@vite` |
| Vite | — | Compilación de recursos |

Carpeta del proyecto: `C:\dev\tienda-universal`. Base de datos `tienda_universal`. Son nombres técnicos: la marca que ven los usuarios es **Chapishopy** y sale de `APP_NAME`.

**Dependencias prohibidas sin autorización expresa:** React, Vue, Angular, Alpine.js, Livewire,
jQuery, motores de plantillas distintos de Blade, y cualquier paquete de Composer o npm que no esté
ya en `composer.json` / `package.json`. Si una tarea parece necesitar un paquete nuevo, se propone y
se espera respuesta; no se instala y luego se avisa.

Este proyecto **no** está sujeto al estándar institucional de la Compañía de Ingeniería de Software
y usa MySQL, no Informix. Las convenciones de capas y validación de aquí son propias del proyecto.

---

## 3. Idioma del código

- **Tablas y columnas en español**, como el modelo de datos: `tiendas`, `variantes`,
  `movimientos_inventario`, `nit_facturacion`.
- **Clases, métodos y variables en español** para que no quede mitad y mitad:
  `ServicioInventario`, `calcularTotal()`, `$pedido`.
- **Excepción:** lo que Laravel impone se queda como está. La tabla `users`, el modelo `User`, los
  métodos de framework (`boot`, `casts`, `rules`) y las convenciones de Eloquent no se traducen.
- Comentarios en español, breves, y solo donde el código no se explica solo.

---

## 4. Capas y responsabilidades

Cada pieza hace una sola cosa. Mezclar responsabilidades es motivo de rechazo del cambio.

| Capa | Hace | No hace |
| --- | --- | --- |
| Rutas | Declarar endpoints, agrupar por middleware, poner nombre | Lógica de ningún tipo |
| Middleware | Resolver la tienda activa y el estado de la suscripción | Decidir permisos |
| Form Requests | Validar y normalizar la entrada | Tocar la base de datos |
| Controladores | Recibir, delegar, responder | Reglas de negocio, consultas grandes |
| Servicios | Reglas de negocio: cobrar, facturar, descontar stock, verificar límites del plan | Responder HTTP |
| Modelos | Datos, relaciones, scopes, casts | Lógica de proceso |
| Jobs | Trabajo diferido: documentos fiscales, correos, feeds | Nada que deba ser inmediato |
| Policies | Quién puede hacer qué sobre cada recurso | Filtrar por tienda (eso lo hace el scope) |

Las rutas van agrupadas por módulo con `prefix` y `name`, y toda ruta de módulo lleva su middleware.
Cada módulo carga su JS con `@vite('resources/js/{modulo}/{modulo}.js')`.

---

## 5. Los tres guards

| Guard | Tabla | Quién es |
| --- | --- | --- |
| `web` | `users` | Dueño y empleados del comercio |
| `cliente` | `clientes` | Compradores |
| `plataforma` | `administradores_plataforma` | Administradores del SaaS |

Son tres tablas distintas a propósito. Nunca se unifican, nunca se agrega una bandera `es_admin` a
`users`, y un usuario de un guard no puede autenticarse en otro.

El administrador de plataforma no tiene `tienda_id`. **No existe forma de consultar sin ámbito de
tienda; existe forma de cambiar de ámbito**, que es la impersonación: registrada en
`impersonaciones` con motivo, con caducidad de 30 minutos y con barra visible en la interfaz. Nunca
se crea una ruta "de administrador" que consulte sin scope.

---

## 6. Filtros de seguridad obligatorios

Ningún cambio se da por terminado sin que todos estos apliquen donde corresponda.

### Entrada

- Validación en servidor en **todo** endpoint que escribe, con Form Request. La validación del
  navegador no cuenta como control de seguridad, solo como comodidad.
- `$fillable` explícito en cada modelo. **Nunca** `$guarded = []`.
- **Nunca** `Modelo::create($request->all())` ni `$modelo->update($request->all())`. Siempre
  `$request->validated()` o `$request->safe()->only([...])`.
- Normalización en `prepareForValidation()`: `trim`, correos a minúsculas, cadenas vacías a `null`.
- Nunca se borran caracteres válidos "por si acaso": eso corrompe datos sin aportar seguridad.

### Consultas

- Eloquent y Query Builder con parámetros vinculados. Prohibida la concatenación de variables en SQL.
- Vinculación con ámbito en rutas anidadas (`scopeBindings`), para que `/productos/5/variantes/9`
  falle si la variante 9 no pertenece al producto 5.
- Solo las columnas necesarias. Nada de `select *` en endpoints que devuelven JSON.

### Salida

- Blade escapa por defecto. `{!! !!}` está **prohibido** sobre cualquier dato que venga de un usuario
  o de la base de datos. La única excepción es el contenido de `paginas`: se guarda en **Markdown**
  y se imprime solo como salida de `RenderizadorMarkdown`, configurado con `html_input = escape` y
  `allow_unsafe_links = false`. El comercio no escribe HTML, así que no hay HTML que sanear. Nunca se
  usa `Str::markdown()` sin esa configuración: sus valores por defecto permiten HTML y `javascript:`.
- Nunca se expone el mensaje interno de una excepción al usuario final. Se registra con `report()` y
  se responde con un mensaje genérico.

### Sesión y autenticación

- Cookies `Secure`, `HttpOnly`, `SameSite=Lax`.
- Rotación de sesión al iniciar sesión y al cambiar contraseña.
- Hash de contraseñas el de Laravel. Nunca MD5, nunca SHA sin sal, nunca comparación con `==`.
- Doble factor obligatorio para el dueño de la tienda y para el administrador de plataforma.
- Limitación de tasa en inicio de sesión, recuperación de contraseña, checkout y búsqueda.

### Archivos subidos

- Se valida el **contenido real** del archivo, no la extensión ni el tipo que declara el navegador.
- Lista blanca: JPG, PNG, WebP. **SVG no**, porque admite scripts.
- Límite de tamaño por archivo y por petición.
- Van a Cloudinary, nunca al disco de la aplicación.
- El nombre se genera; nunca se usa el que trae el archivo.

### Secretos

- `.env` fuera de Git, verificado. `/auth.json` también.
- Llaves distintas entre desarrollo y producción.
- Las credenciales de pasarela de cada tienda se guardan **cifradas** con una llave dedicada,
  distinta de `APP_KEY`. El panel permite reemplazarlas pero nunca las devuelve: muestra los últimos
  cuatro caracteres.
- Ninguna llave, token ni firma aparece en logs, en reportes de excepción ni en el `payload`
  guardado de un webhook.
- Un secreto que estuvo alguna vez en un repositorio se considera comprometido aunque se borre del
  historial: se rota, no se borra.

### Webhooks de pago

Los siete controles, todos, en este orden:

1. El token opaco de la URL identifica la tienda. **Identifica, no autentica.**
2. Firma HMAC SHA-256 verificada con el secreto **de esa tienda**.
3. Ventana de tiempo en la firma, para que un mensaje capturado hace horas no se reutilice.
4. Índice único en `webhook_eventos.evento_externo_id`: un evento entregado dos veces se procesa una.
5. El pedido referido debe pertenecer a la tienda del token. Si no, se registra con error y no se procesa.
6. Confirmación contra la API de la pasarela antes de marcar `PAGADO`. El webhook avisa; la API confirma.
7. Verificación de monto y moneda contra el total del pedido.

### Transporte

- HTTPS obligatorio con redirección y HSTS.
- Cabeceras en todas las respuestas: CSP, `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`. La CSP debe permitir el origen del CDN de imágenes sin abrir todos.

### Registro de auditoría

Se registran: inicios de sesión fallidos y exitosos, accesos denegados por policy, cambios de estado
de pedido, validaciones de comprobante, emisión y anulación de documentos fiscales, cambios de
credenciales, y toda acción hecha bajo impersonación con el administrador real.

No se registran jamás: contraseñas, tokens, firmas de webhook ni dato alguno de tarjeta.

### Fuera de alcance por diseño

La aplicación **nunca** recibe, procesa ni almacena números de tarjeta. El comprador los ingresa en
la pantalla de la pasarela. Lo único que vuelve es un identificador de transacción y un estado. Si
alguna vez una tarea parece requerir capturar un número de tarjeta, la respuesta es no.

---

## 7. Errores frecuentes y cómo se evitan

Catálogo de trampas conocidas. Antes de dar por terminado un módulo, se revisa esta lista.

### Multi-tenant

| Error | Forma correcta |
| --- | --- |
| Crear un modelo nuevo sin el trait de ámbito | Todo modelo operativo lo lleva; se verifica en el test |
| Confiar solo en el scope y no escribir la policy | Las dos capas, siempre. Una sola defensa es una sola línea que alguien puede borrar |
| Probar con una sola tienda en la base | Los seeds crean tres, una por plan, y las pruebas siempre al menos dos. Un bug de aislamiento es invisible con una sola |
| Usar `withoutGlobalScopes()` para "arreglar" una consulta que no devuelve nada | Eso desactiva el aislamiento. Si una consulta no devuelve lo esperado, el problema es otro |
| Un reporte o exportación escrito con SQL crudo | El global scope no lo alcanza. Ahí es donde se filtran los datos en sistemas por lo demás bien hechos |

### Concurrencia y dinero

| Error | Forma correcta |
| --- | --- |
| Leer el stock, comprobar en PHP, luego descontar | Actualización condicional en una sola sentencia, y revisar filas afectadas |
| Bloquear filas en el orden en que llegan | Bloquear siempre ordenado por identificador, o habrá interbloqueos |
| `$numero = Pedido::max('numero') + 1` | Contador propio con bloqueo dentro de la transacción |
| Operación de varias tablas sin transacción | Pedido, renglones y movimientos de inventario van en una sola transacción |
| `float` o `round()` para montos | `DECIMAL(12,2)` y `bcmath` |
| Redondear renglón por renglón y después sumar | Se redondea una sola vez, al nivel del documento |
| Calcular el IVA como `total * 0.12` | En Guatemala el precio ya lo incluye: gravable = total ÷ 1.12, IVA = total − gravable |
| Aplicar desglose de IVA a un pequeño contribuyente | FPEQ no desglosa impuesto: `monto_iva` va en 0 |
| Aceptar el total que manda el formulario | Se recalcula leyendo la base de datos |

### Eloquent y rendimiento

| Error | Forma correcta |
| --- | --- |
| Consulta dentro de un bucle (problema N+1) | `with()` para cargar relaciones por adelantado |
| Listar sin paginar | Paginación siempre en listados de catálogo, pedidos y clientes |
| Falta de índice en llaves foráneas y en columnas por las que se filtra | Índice en `tienda_id` y en toda columna de filtro frecuente |
| `$guarded = []` "para avanzar más rápido" | `$fillable` explícito desde la primera versión |
| Lógica de negocio dentro del modelo o de la vista | Va en un servicio |
| Accessor que dispara consultas | Un accessor solo transforma datos que ya están cargados |

### Migraciones y base de datos

| Error | Forma correcta |
| --- | --- |
| Editar una migración ya ejecutada y volver a correrla | Se crea una migración nueva. En equipo, editar una ya aplicada rompe el entorno de los demás |
| `migrate:fresh` sin pensar | Borra todo. Nunca contra una base con datos que importen |
| Índice único sin considerar el borrado lógico | `deleted_at` entra en la llave única |
| Olvidar el índice único del pivote de variantes | Más la columna `huella`, que es lo que impide dos variantes con la misma combinación |
| Charset distinto entre tablas | `utf8mb4` / `utf8mb4_unicode_ci` en todo |
| Fechas sin zona horaria consistente | Todo en UTC en la base, se muestra en hora de Guatemala |
| Columna de dinero como `FLOAT` o `DOUBLE` | `DECIMAL(12,2)` |

### Colas y trabajos diferidos

| Error | Forma correcta |
| --- | --- |
| Job que al reintentarse duplica el efecto | Idempotente siempre: el índice único es lo que lo garantiza, no la buena intención |
| Enviar correos o facturar dentro de la petición web | Va a la cola. Si el tercero tarda, el comprador no debe esperar |
| Job que recibe un modelo completo en vez de un identificador | Se pasa el id y se recarga dentro del job |
| `try/catch` que se traga la excepción sin registrarla | Se registra con `report()` siempre |

### Entorno y repositorio

| Error | Forma correcta |
| --- | --- |
| Subir `.env` al repositorio | Está ignorado y ya se verificó. No se designora "temporalmente" |
| Llaves o tokens escritos en el código o en un mensaje | Van en `.env` |
| Subir `vendor/` o `node_modules/` | Ignorados |
| Dejar `dd()`, `dump()`, `var_dump()` o `console.log` en el código entregado | Se limpian antes del commit |
| `APP_DEBUG=true` en el despliegue | `false` en producción, siempre |
| Commit gigante de "todo lo de hoy" | Un commit por cambio con sentido propio |

### JavaScript

| Error | Forma correcta |
| --- | --- |
| Insertar datos de la base con `innerHTML` | `textContent`, o creación segura de nodos |
| Parámetros en URL sin codificar | `encodeURIComponent` |
| Funciones globales sueltas | Un módulo por archivo, sin globales |
| Validar solo en el navegador | El navegador es comodidad; el servidor es el control |
| Confiar en que el `<select>` limita las opciones | El servidor valida que el valor exista y pertenezca a la tienda |

---

## 8. Cómo trabajar

- **Una fase a la vez**, en el orden del plan. No se adelanta trabajo de una fase posterior aunque
  parezca fácil.
- **Un paso a la vez al dar instrucciones al usuario**: un solo comando por mensaje, nunca la lista
  completa de golpe. Se espera la salida antes de seguir.
- **El test de aislamiento se escribe antes que el recurso que protege** y debe fallar primero.
- Cada fase tiene criterio de cierre explícito. Una fase no está lista porque uno se cansó de ella.
- Antes de proponer una dependencia nueva, se pregunta.
- Antes de cambiar una decisión del documento de diseño, se pregunta y se actualiza el documento.
- Cuando el código contradiga al documento, gana el código, pero el documento se corrige.

### Fases

| # | Fase | Cerrada cuando |
| --- | --- | --- |
| 0 | Entorno | Laravel responde contra MySQL |
| 1 | Fundación multi-tenant y plataforma | Un test de acceso cruzado recibe 403 y una impersonación queda registrada y caduca |
| 2 | Catálogo con variantes combinatorias | Un producto con dos opciones y seis variantes se publica, y el límite del plan rechaza la séptima |
| 3 | Vitrina pública | Dos tiendas muestran catálogos y apariencias distintas; el carrito sobrevive a cerrar el navegador |
| 4 | Checkout y logística | Dos compras simultáneas de la última unidad: una pasa, la otra se rechaza. El doble clic no duplica el pedido |
| 5 | Pagos | Un pago en sandbox mueve el pedido a `PAGADO` sin intervención; una firma inválida o de otra tienda se rechaza |
| 6 | Facturación FEL | Factura descargable con desglose correcto, probada en los dos regímenes |
| 7 | Devoluciones | Devolución parcial reingresa stock y emite NCRE por el monto devuelto |
| 8 | Correos y canales | Llega un correo real a una bandeja real con la factura adjunta |
| 9 | Endurecimiento y carga | Reporte de k6 con 150 usuarios simultáneos y el inventario íntegro |
| 10 | Despliegue y documentación | El evaluador entra desde su teléfono y completa una compra |

### Revisión antes de cerrar cualquier cambio

1. ¿El modelo nuevo lleva el trait de ámbito y su policy?
2. ¿La validación está en un Form Request y no en el controlador?
3. ¿El controlador quedó delgado?
4. ¿Hay alguna consulta que salte Eloquent?
5. ¿Algún monto viene del navegador?
6. ¿Las operaciones de varias tablas están en transacción?
7. ¿El job es idempotente?
8. ¿Hay `{!! !!}` sobre datos de usuario?
9. ¿Quedó algún `dd()` o `console.log`?
10. ¿Hay test de acceso cruzado para este recurso?
11. ¿Se probó con dos tiendas distintas, no con una?

---

## 9. Comandos

```
php artisan serve
npm run dev
php artisan migrate
php artisan test
php artisan queue:work
php artisan schedule:work
vendor\bin\pint
composer audit
npm audit
```

`composer audit` y `npm audit` se corren antes de cada entrega. Las versiones quedan fijadas en
`composer.lock` y `package-lock.json`.

---

## 10. Lo que no se decide sin preguntar

- Cambiar el modelo de datos o agregar una tabla que no esté en el diseño.
- Agregar cualquier dependencia de Composer o npm.
- Cambiar la estrategia multi-tenant, los guards o la forma de resolver la tienda.
- Tocar el cálculo de impuestos o la estructura del XML del DTE.
- Cualquier atajo que implique capturar datos de tarjeta, desactivar un scope, saltar una validación
  o exponer un endpoint sin middleware.

Si una tarea parece exigir alguna de estas cosas, se detiene y se pregunta. Avanzar con una
suposición en estos puntos cuesta más que esperar la respuesta.
