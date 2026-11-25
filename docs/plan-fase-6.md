# Plan de la fase 6: Facturación FEL

> **Ejecutado.** El responsable aprobó las seis decisiones de la sección 2 tal como se recomendaron
> ("todo como recomienda", 25/11/2026). La fase 6 quedó cerrada; lo que el código hizo distinto o
> dejó sin verificar está en el anexo de la fase 6 de `docs/diseno-logico-v2.md`.

Estado al 25/11/2026. Las fases 0 a 5 están cerradas y subidas a `origin/main` (`31bd037`).
Este documento dice qué se construye en la fase 6, en qué orden y **qué decisiones necesitan su
visto bueno antes de empezar**: varias tocan puntos que `CLAUDE.md` §10 prohíbe decidir sin preguntar.

---

## 1. Qué se entrega

**Criterio de cierre (del plan de fases):** el comprador descarga su factura con el desglose correcto,
probado en los dos regímenes.

En concreto, al terminar la fase:

1. Cuando un pedido pasa a `PAGADO`, se emite su documento fiscal **en la cola**, nunca dentro de la
   petición. Pasa igual si lo marca el webhook de la pasarela, la validación de un comprobante o la
   tienda a mano (contra entrega, o un pedido en `REVISION`).
2. Una tienda del **régimen general** emite una **FACT**: gravable = total ÷ 1.12, IVA = total − gravable.
3. Una tienda de **pequeño contribuyente** emite una **FPEQ**: gravable = total, `monto_iva` = 0, sin desglose.
4. El documento guarda su **XML con la estructura del DTE** y un UUID de autorización. La
   certificación es simulada, igual que la pasarela de la fase 5.
5. El comprador descarga el **PDF con su código QR** desde la página de su pedido (enlace firmado). La
   tienda lo ve y lo descarga en el panel.
6. Un reintento de la cola, un doble clic o un webhook repetido **no facturan dos veces**.

Queda fuera, para su fase: la nota de crédito (NCRE, fase 7) y el envío de la factura por correo (fase 8).

---

## 2. Decisiones que necesito que usted apruebe

Son las que `CLAUDE.md` §10 no me deja tomar solo. Para cada una dejo mi recomendación.

### 2.1 Librería para el PDF (dependencia nueva)

Hoy no hay ninguna en `composer.json`. Opciones:

| Opción | A favor | En contra |
| --- | --- | --- |
| **`dompdf/dompdf`** (recomendada) | PHP puro, sin binarios ni servicios externos; convierte una vista Blade a PDF; funciona igual en Docker y en Oracle Cloud | CSS limitado (sin flexbox ni grid modernos): la factura se maqueta con tablas |
| `barryvdh/laravel-dompdf` | Envoltorio cómodo para Laravel | Es un paquete más encima del anterior, sin necesidad real |
| Sin librería: página HTML imprimible | Cero dependencias | No es un archivo "descargable" como pide el criterio de cierre |

El QR se hace con `bacon/bacon-qr-code`, que ya está instalado, y va como SVG dentro del PDF.

### 2.2 Cálculo del impuesto por renglón

El diseño dice: **se redondea una sola vez, al nivel del documento**. El XML del DTE, en cambio, lleva
gravable e IVA **por renglón**, y la suma de los renglones debe dar exactamente los totales del documento.

**Propuesta:** se calcula el gravable y el IVA del documento (÷ 1.12, `bcmath`, un solo redondeo) y
después se **reparte entre los renglones** en proporción a su importe. Los centavos que sobren del
redondeo se asignan a los renglones con mayor residuo (método del mayor residuo). Así:

- el total del documento es exactamente lo cobrado;
- la suma de los renglones es exactamente el total del documento;
- nunca se calcula `total × 0.12`.

El envío va como un renglón más del documento, de servicio. El descuento del cupón, como descuento
sobre los renglones de producto. **Esto es tocar el cálculo de impuestos: necesito su aprobación.**

### 2.3 Estructura del XML del DTE

Se arma con el esquema FEL que publica la SAT (versión vigente, que confirmo en la documentación
técnica de la SAT antes de escribirlo). El XML lleva:

- **Emisor:** NIT, nombre comercial, código de establecimiento, afiliación IVA (`GEN` o `PEQ`), dirección.
- **Receptor:** NIT o `CF` y nombre.
- **Frases:** las que exige cada régimen.
- **Ítems:** cantidad, descripción, precio, descuento y, en FACT, su impuesto.
- **Totales.**

Se guarda completo en `documentos_fiscales.xml`. **También es decisión suya (§10).**

### 2.4 Datos fiscales del emisor que faltan en el modelo

`tiendas` ya tiene `nit` y `regimen_fiscal`. El XML necesita además el **código de establecimiento** y
el **nombre comercial** (el nombre de la tienda puede servir para el segundo).

**Propuesta:** agregar a `tiendas` una columna `codigo_establecimiento` (por omisión `1`), editable por
el dueño en "Mi tienda". Además, no emitir mientras la tienda no tenga NIT. **Cambia el modelo de
datos: necesito su aprobación.**

### 2.5 Serie y número del documento

En FEL real, la serie y el número **los asigna el certificador** a partir del UUID de autorización. El
diseño prevé un consecutivo propio en `contadores`.

**Propuesta:** quedarse con las dos cosas.

- Un **correlativo interno** por tienda con `ServicioContadores`, clave `documentos_fiscales`. Sirve
  para la llave única `(tienda_id, serie, numero)` y no deja huecos.
- El **UUID simulado**, del que se derivan la serie y el número "de la SAT" que se muestran en el PDF,
  como lo haría un certificador.

Cuando haya certificador real, la serie y el número que él devuelva reemplazan a los derivados.

### 2.6 Dónde vive el PDF

El diseño tiene `pdf_path`.

**Propuesta:** **no guardar el archivo** y generarlo al descargarlo, a partir del documento ya
certificado. El XML, los montos y el UUID están guardados y no cambian, así que el PDF sale idéntico
cada vez. Con eso no hay archivo que almacenar en Cloudinary ni en disco. `pdf_path` queda nulo y se
anota en el anexo. La alternativa es subirlo a Cloudinary como archivo privado al emitir.

---

## 3. Lo que ya existe y se reutiliza

| Pieza | Para qué sirve en la fase 6 |
| --- | --- |
| `ServicioContadores` | Correlativo de documentos sin `MAX + 1` |
| `App\Servicios\Dinero` (`bcmath`, redondeo único) | Desglose del IVA |
| `ServicioEstadosPedido` | Punto único donde un pedido pasa a `PAGADO`: de ahí sale el despacho del job |
| Regla de jobs (traspaso §5.14) | El job recibe `tienda_id` y `pedido_id`, y corre en `ContextoTienda::ejecutarEn` |
| `NitGuatemala` | NIT del receptor ya validado en el checkout; `CF` si no dio uno |
| `bacon/bacon-qr-code` | QR de verificación |
| Enlace firmado del pedido | Descarga de la factura por el comprador |
| Patrón "interfaz + simulador" de la pasarela | `Certificador` con `CertificadorSimulado` |

---

## 4. Orden de trabajo

Como en cada fase: **pruebas primero**, commiteadas aparte con "(aún fallan)", y un commit por cambio.

### Paso 1. Pruebas (deben fallar)

- **Cálculo, prueba unitaria:**
  - FACT sobre Q112.00 → gravable Q100.00, IVA Q12.00.
  - Un total que no divide exacto (Q205.00 → Q183.04 + Q21.96).
  - Varios renglones donde la suma de los repartos es exactamente el total.
  - FPEQ → IVA 0.
  - Un caso que demuestre que nunca se usa `× 0.12`.
- **Emisión:**
  - Pedido pagado en tienda general → FACT.
  - Pedido pagado en tienda de pequeño contribuyente → FPEQ.
  - Pedido no pagado → nada.
- **Idempotencia:**
  - El job corrido dos veces deja un solo documento.
  - Dos jobs simultáneos chocan en el índice único `(pedido_id, principal)`.
- **Aislamiento:**
  - La tienda A no ve ni descarga la factura de la tienda B: 403 en el panel, 404 en la vitrina.
  - Dos jobs de tiendas distintas procesados en secuencia no se mezclan.
- **Descarga:** el comprador descarga su PDF con enlace firmado; sin firma, 403.
- **Fallo del certificador:** el documento queda en `error` con `intentos` incrementado, sin exponer
  el mensaje interno, y se puede reintentar desde el panel.
- **Cierre de fase:** prueba de extremo a extremo con dos tiendas, una de cada régimen: compra → pago →
  job → descarga del PDF con el desglose correcto.

### Paso 2. Esquema

- Migración de `documentos_fiscales`, tal como está en el diseño, con sus tres índices únicos. El
  `devolucion_id` queda nulo hasta la fase 7.
- `codigo_establecimiento` en `tiendas`, si se aprueba el punto 2.4.
- IVA y techo de pequeño contribuyente en configuración con fecha de vigencia
  (diseño, "Dos valores que no van fijos en el código").

### Paso 3. Servicios

- `CalculadoraFiscal`: desglose por régimen y reparto por renglón.
- `GeneradorXmlDte`: arma el XML con `DOMDocument`, sin concatenar cadenas.
- `Certificador`, una interfaz con su implementación `CertificadorSimulado`: UUID y fecha de certificación.
- `ServicioDocumentosFiscales`: crear en `pendiente`, certificar, marcar `error` o reintentar.
- `ConsultorNit`, interfaz con una implementación local que valida el formato (diseño, "El NIT en el
  checkout"). La consulta del nombre por NIT llega con un certificador real.

### Paso 4. Cola

- Job `EmitirDocumentoFiscal(tiendaId, pedidoId)`, idempotente por índice único, con reintentos y
  espera creciente entre ellos.
- Se despacha **después de confirmar la transacción** (`afterCommit`) cuando el pedido pasa a `PAGADO`.

### Paso 5. Interfaces

- **Panel:**
  - Sección "Factura" en el pedido: estado, serie, número, UUID, descarga del PDF y botón de
    reintentar si quedó en `error`.
  - Listado de documentos con filtro y paginación.
- **Vitrina:** botón "Descargar factura" en la página del pedido cuando el documento ya está certificado.
- **PDF:** vista Blade maquetada con tablas, con el QR y el desglose (o la leyenda de pequeño
  contribuyente en FPEQ).

### Paso 6. Datos de ejemplo y documentación

- El seeder deja al menos **una tienda en cada régimen**. Atiende la decisión abierta 4 del diseño.
- Anexo de la fase 6 en `docs/diseno-logico-v2.md` y traspaso actualizado.
- Verificación final, en este orden:
  1. `pint`.
  2. Búsquedas de depuración y de SQL crudo.
  3. Suite completa, `composer audit` y `npm audit`.
  4. Prueba en vivo: comprar, pagar con el simulador y descargar la factura.

---

## 5. Riesgos y cómo se evitan

| Riesgo | Mitigación |
| --- | --- |
| Diferencia de un centavo entre la suma de los renglones y el total | Reparto por mayor residuo y prueba que suma los renglones |
| Facturar dos veces por reintento de la cola | Índice único `(pedido_id, principal)`; la prueba corre el job dos veces y en paralelo |
| Job que se ejecuta con el contexto de otra tienda | Recibe ids y corre en `ejecutarEn`; prueba con dos tiendas en secuencia |
| Facturar dentro de la petición web | Solo por cola, después de confirmar la transacción |
| Tienda sin NIT configurado | No se emite: el documento queda en `error` con un mensaje claro para la tienda, y se reintenta al completar el dato |
| Pedido pagado que después se cancela | No se anula la factura en esta fase: le corresponde una NCRE (fase 7). Mientras tanto el panel avisa que el pedido tiene factura emitida |
| Cambio de la tasa del IVA | Configuración con fecha de vigencia; el documento guarda el régimen y los montos con que se emitió |

---

## 6. Pendientes que siguen abiertos de fases anteriores

| Pendiente | Efecto |
| --- | --- |
| Sandbox de una pasarela real | Solo se cobra con el simulador |
| Credenciales de Cloudinary | Imágenes y comprobantes en el almacén simulado |
| Aviso al comercio del pago tardío (`REVISION`) | Hoy solo aparece en el panel; el correo llega en la fase 8 |
| Códigos INE de municipio | Siguen vacíos |

---

## 7. Lo que necesito de usted para arrancar

Una respuesta a cada punto de la sección 2. Basta con algo como "todo como recomienda", o indicar cuál
cambia:

1. Librería PDF: `dompdf/dompdf`.
2. Reparto del impuesto por renglón con mayor residuo, envío como renglón de servicio.
3. XML con el esquema FEL vigente de la SAT.
4. Columna `codigo_establecimiento` en `tiendas`.
5. Correlativo interno, más serie y número derivados del UUID.
6. PDF generado al descargar, sin guardar archivo.
