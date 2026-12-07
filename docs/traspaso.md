# Chapishopy (proyecto tienda-universal): traspaso de contexto

Documento para retomar el trabajo en un chat nuevo. Actualizado al **05/12/2026**. Aquí está solo lo
vigente; la bitácora de cada sesión (lo hecho del 26/11 al 04/12, sus listas de revisión y los
antecedentes) pasó a `docs/traspaso-historial.md`. Cuando las secciones 8 y 9 citan «7.1» (la
bitácora del pulido, no la lista para desplegar de aquí) o «5.3» a «5.6», esas partes están en el
historial.

**Regla vigente desde el 03/12/2026:** todo se trabaja **en local** (commits locales) hasta que el
usuario dé la aplicación por pulida. Nada de push ni despliegue mientras tanto, y cuando llegue el
momento, cada push pide su propia frase de autorización, que nombre qué se sube. La única excepción,
la actualización de Laravel, **ya subió y se desplegó el 05/12** con su frase (7.1, paso 1).

## Hecho el 07/12/2026 (revisión del usuario en local)

| Commit | Qué |
| --- | --- |
| `7f806d7`, `464e7eb` | **Falla corregida:** al «Entrar como dueño» en varias tiendas seguidas (pestañas abiertas), la plataforma se cerraba y la tercera mandaba a ingresar. `login()` destruía la sesión anterior y una petición atrasada de otra pestaña la recibía vacía. Ahora se rota antes de `login()` y la anterior no se destruye. Más probable en la VM (dos réplicas de PHP-FPM); allá conviene repetir la prueba de tres tiendas seguidas |
| `311a83f`, `496b1ba` | **Falla corregida:** el botón «Mostrar» de la contraseña no funcionaba en la vitrina (registro, ingreso, cambio de contraseña): `vitrina.js` no lo encendía |
| `d354d8e`, `dc41b13` | **Campanita como soporte:** la regla se queda (soporte no le apaga los avisos al dueño, el usuario lo confirmó), pero la campanita y la lista lo dicen, no ofrecen «Marcar todas» y esa acción ya no responde que las marcó. Las leídas siguen en gris en la lista (decisión del usuario) |
| `ca03638`, `8be6e7b` | **Pestañas de «Mi cuenta» del comprador** (opción elegida: una sección a la vez): la activa subrayada con el color de la tienda, misma barra en «Mis favoritos», al guardar vuelve a la misma pestaña, un error abre la suya; «Contraseña» pasó a **Seguridad** con «Cerrar mi cuenta». Sin JavaScript se ve todo |

Antes de subir, verificado el 07/12: suite completa **936 en verde** (7 123 aserciones), Pint limpio,
`composer audit` y `npm audit` sin hallazgos, y revisión de secretos de **todo** el historial:
ningún commit trae `.env`, `.env.docker`, `auth.json` ni `credenciales-*.txt`, y no hay llaves ni
contraseñas con valor. El correo personal del usuario aparece en una línea de este documento que se
agregó y borró el 30/11 (`50a84bf`/`4c52f92`, ya en el espejo) y como autor de los commits; no es un
secreto. Nada de lo del 07/12 trae migraciones, dependencias ni variables nuevas. El SSH a la VM desde
el asistente quedó bloqueado por el control de permisos; el sitio respondió 200 por HTTPS.

**Desplegado el 07/12** con la frase del usuario («Autorizo hacer push al espejo y desplegar en la VM
todo lo trabajado del 03/12 al 07/12»). Pasos 3 a 8 de 7.1 hechos:
- `REDIS_PASSWORD` generada en la VM sin mostrarla (64 caracteres); copia previa en
  `.env.docker.respaldo-20261207` (600, se puede borrar cuando todo esté bien).
- Respaldo `chapishopy-20261207-143851`, copiado a la laptop y verificado con `sha256sum -c`.
- Push `ed6821a..4526702`; `desplegar.sh` con las 5 migraciones en `DONE`. **Ojo:** el script se
  actualizó a sí mismo con el `git pull` y bash siguió con la versión vieja, que no traía
  `comprobantes:privatizar`; se corrió aparte: 0 comprobantes en el volumen público. En el próximo
  despliegue ya corre la versión nueva.
- Comprobado: `/up`, las tres vitrinas, panel y plataforma en 200; íconos de las tres tiendas 200; la
  ruta pública de comprobantes 404; HSTS y CSP presentes; sin migraciones pendientes;
  `inventario:verificar` íntegro (116 variantes, 45 pedidos); el programador corre
  `inventario:avisar-existencias` y `pagos:conciliar`; registros sin errores; `demo:aplicar-apariencia`
  hecho.
- **Pendiente del paso 9:** retirar las 9 tiendas antiguas suspendidas (ids 1–8 y 10; la lista se
  comprobó sin `--confirmar`, ninguna de ejemplo). El control de permisos bloqueó el
  `--confirmar` por ser destructivo: necesita la frase del usuario. `huerto-atitlan` (id 9, borrador)
  la suspende el usuario desde la plataforma con motivo. Después, la prueba del evaluador (7.0).

**Recorrido guiado (07/12, después del despliegue; solo en local, sin subir).** Pedido del usuario:
indicaciones cortas la primera vez que dueño, empleado y comprador usan las pantallas donde más se
equivocan. Decisiones (recomendación aceptada por el usuario): JavaScript propio sin dependencias
(`resources/js/comun/recorrido.js`); lo visto se guarda en `localStorage` del navegador, **sin tabla
ni columna nueva**; los pasos se declaran en la vista con `data-guia`, `data-guia-texto` y opcionales
`data-guia-titulo` y `data-guia-objetivo` (para señalar el menú o la campanita del layout). Arranca solo
con los pasos que la persona no ha visto (si aparece uno nuevo, por ejemplo el del comprobante, solo
sale ese); el botón «Guía de esta pantalla» / «¿Cómo comprar?» los repite todos. No arranca si hay un
error de formulario a la vista, en la vista previa del editor ni como soporte (`data-recorrido-apagado`
en el `<main>` del panel). Pantallas: tablero, pedidos (lista y detalle), productos (lista, nuevo y
edición), ficha de producto, carrito, checkout, página del pedido, ingresar, crear cuenta y «Mi
cuenta». **«Volver a ver las guías»** (borra lo visto en ese navegador) está en *Soporte y quejas* del
panel y en «Mi cuenta» del comprador. Pruebas en `RecorridoGuiadoTest` (nueve). Verificado antes de
subir: suite completa **945 en verde** (7 220 aserciones), Pint limpio, `composer audit` y
`npm audit` sin hallazgos; lo pendiente de subir son solo vistas, JS, CSS, pruebas y este documento
(sin migraciones, dependencias ni variables nuevas).

## Empiece aquí (05/12/2026)

**Hasta dónde leer:** esta sección, la 0 y la 7 bastan para retomar. Las secciones 2, 3, 8 y 9 se
consultan antes de tocar el servidor, el entorno o una decisión ya tomada.

**Compruebe el estado con git, no con este texto:** `git status --short` (debe salir limpio),
`git rev-list --count espejo/main..main` (al 07/12: **107**, con el commit de este traspaso) y
`git log --oneline -12`. Si los números no coinciden, alguien trabajó después de este traspaso:
manda lo que diga git.

1. **Código.** `main` local, árbol limpio. `espejo/main` = `ed6821a` (03/12 + Laravel 13.45.0) es
   lo que corre la VM desde el 05/12; `main` ya lo tiene unido (`624b257`). Suite
   completa: **931 en verde**, 7 027 aserciones (05/12, al cerrar las ideas nuevas: 9 min 55 s). Pint limpio; `composer audit`
   y `npm audit` sin hallazgos (05/12).
2. **Hecho el 05/12** (el usuario: «has lo que me dijiste, pon al día todo y que se vaya finalizando
   el proyecto»), en local, un commit por cambio y con sus pruebas:

   | Commit | Qué |
   | --- | --- |
   | `8c5614c` | **Quejas** (huecos 2, 3 y 10): campanita a dueño y administradores con cada queja o respuesta de un comprador; correo al comprador con cada respuesta (y al presentarla, solo si la presentó con su cuenta: el formulario es público); la respuesta de la tienda deja la queja «esperando respuesta» |
   | `5898abd` | **Correos al comprador** (huecos 4 y 5): «Pedido cancelado» (con el motivo; si pagó, que la tienda le devolverá el dinero), también en las cancelaciones automáticas por vencimiento, y «Comprobante rechazado» con el motivo |
   | `2559082` | **«Pedir una devolución»** (hueco 1) en el pedido entregado: abre el formulario de quejas con el pedido y la categoría nueva «Devolución o cambio» ya puestos. Sin migración (la columna es texto) |
   | `fb7f8f7` | **«Renovar mi plan»** (hueco 9) en los avisos de vencimiento y solo lectura; «Pedir un cambio de plan» con el tema puesto. Soporte (crear y responder) funciona en solo lectura. El cobro sigue manual |
   | `5b3886e` | **Encabezado transparente sobre la portada** (aprobado el 04/12): opción «Sobre la portada del inicio» en Editor → Logo. Solo en el inicio, si la primera sección es una portada con imagen de fondo o en tarjeta, de borde a borde; toma su color al bajar o al abrir un menú. Revisado en Edge, computadora y teléfono |
   | `242494e` | **Recorte de las imágenes de las secciones** (aprobado el 04/12): diálogo de encuadre antes de subir (seis formas, acercar, mover, girar, «Usar sin recortar»); la geometría pasó a `resources/js/comun/encuadre.js`, compartida con las fotos de producto. PNG o WebP conserva la transparencia. Revisado en Edge |
   | `1212311`, `a5e3031` | Flujo de la aplicación (anexo B con el estado de cada hueco) y manual al día |
   | `c2a2d4d` | Este traspaso, corto, con la bitácora en `docs/traspaso-historial.md` |
   | `ae956fe` | **El empleado despacha** (hueco 6; el usuario: «ejecuta lo que puedas»): en preparación, en camino, listo para recoger, no se pudo entregar y entregado. No cancela, no marca pagado, no manda a revisión, no valida comprobantes ni marca «entregado y cobrado» la contra entrega (`PedidoPolicy::cambiarEstado`, revisado en el Form Request; el panel solo le muestra lo que puede elegir) |
   | `ed6821a` en la VM | **Laravel 13.45.0 desplegado** (CVE-2026-142610), con la frase del usuario («Autorizo solo Laravel»): respaldo `chapishopy-20261205-173447` en la VM, push de la rama al espejo (avance rápido), `desplegar.sh`; `/up`, vitrinas, panel y plataforma en 200, sin migraciones pendientes ni errores. `REDIS_PASSWORD` en la VM vale `null` (sin contraseña), que es lo correcto para esa versión. Rama `seguridad-laravel-13-45` unida a `main` (`624b257`) y borrada |
   | Fuera del código | Respaldo del 05/12 copiado a la laptop y verificado; `php.ini` local con los límites de fotos (8M y 32M, con copia del original); `http.sslverify false` de `git` limitado al GitLab institucional (antes valía para todos los servidores; GitHub probado con la verificación encendida) |
   | `4e55a65` | **Borradores abandonados** (hueco 7): `tiendas:retirar --borradores-inactivos=N` (30 o más) solo los lista: borrador, sin pedidos, sin cambios en la tienda ni en sus productos en N días. No retira nada: eso sigue siendo manual, con motivo |

3. **«Cerrar mi cuenta» del comprador** (hueco 8; el usuario eligió la opción a): `21108dd`. Se
   borran nombre, correo (queda en `.invalid`, que nunca recibe correo), teléfono, NIT, direcciones y
   Google; la cuenta queda con borrado lógico. Pedidos y facturas no se tocan; la tienda los ve a
   nombre de «Cuenta cerrada». Migración nueva `2026_12_18_000001_agregar_borrado_logico_a_clientes`
   (`deleted_at` y `vigente`, con la llave única `(tienda_id, email, vigente)` como en las demás
   tablas con borrado lógico); probada en la base de desarrollo, también al revertirla. **Ya no queda
   ningún hueco del flujo por decidir.**

   **Después, el mismo 05/12** (el usuario: «quiero que la aplicación esté sin fallas y con nuevas
   ideas»; eligió las siete y aprobó las dos tablas). Cada cambio tiene primero sus pruebas en un commit
   «(aún fallan)». El detalle está en el anexo del 05/12 de `diseno-logico-v2.md`:

   | Commit | Qué |
   | --- | --- |
   | `2297a68` | **Falla corregida:** las estadísticas de plataforma daban 500 en la segunda visita (la caché guardaba fechas que la lista blanca de deserialización rechaza) |
   | `b6f38d1` | Prueba que recorre todas las pantallas GET como dueño, administrador, empleado, plataforma, visitante y comprador, y falla con cualquier 5xx (unas 630 visitas) |
   | `014f695` | **Exportar a Excel** (CSV): pedidos, clientes, productos y resumen contable, sin fórmulas ejecutables, con límite y bitácora |
   | `d7955da` | **Volver a comprar** desde un pedido entregado |
   | `c71eb70`, `b156bd7` | **Aviso de poco stock**: lo elige el dueño en Mi tienda → «Aviso de poco stock», de 0 a 999 unidades (0 = solo al agotarse). Si nunca lo cambia, vale 3 (`PLATAFORMA_STOCK_BAJO`). La campanita avisa una sola vez, cuando una variante cruza el mínimo hacia abajo; el inicio y las estadísticas usan el mismo mínimo. Un solo mínimo por tienda, no por producto. Resumen por correo opcional (apagado por defecto): uno al día a las 14:05 UTC (8:05 de Guatemala), solo si hay algo que reponer |
   | `65bdf87` | **Estilos de un clic** en Editor → Estilo |
   | `62120f9` | **Modo oscuro y letra grande** en el panel, por persona (botones del menú lateral) |
   | `ee6818b` | **Lista de deseos**: tabla `favoritos`, corazón en la ficha y «Mis favoritos» |
   | `afdbf84` | **Avísame cuando haya**: tabla `avisos_existencia` y tarea `inventario:avisar-existencias` cada 10 minutos; «Cerrar mi cuenta» borra favoritos y avisos |

   Las dos migraciones nuevas ya corrieron en la base de desarrollo. Para verlo en local: en la
   vitrina, con un comprador de correo normal, guarde un favorito y pida aviso de un producto agotado.
   Después, en el panel, déle entrada de stock y corra `php artisan inventario:avisar-existencias` (o
   deje corriendo `schedule:work`).
4. **Qué revisar en local (nuevo del 05/12):** Editor → **Logo** → «Sobre la portada del inicio» →
   Transparente, y ver el inicio de la tienda arriba y al bajar; Editor → **Secciones** → elegir la
   imagen de una portada (sale el recorte); un pedido entregado en la vitrina («Pedir una
   devolución»); la campanita del dueño al presentar una queja; los correos de cancelación,
   comprobante rechazado y respuesta a una queja; entrar como
   empleado y despachar un pedido; en **Mi cuenta** de un comprador de prueba, «Cerrar mi cuenta».
   **Ojo con los correos** (comprobado el 05/12): el comprador de los datos de ejemplo
   (`comprador@{slug}.test`) **no recibe ningún correo**, ni por Gmail ni en Mailpit:
   `OmitirDominiosReservados` descarta siempre `.test`, `.example` e `.invalid`. Para verlos, cree en
   la vitrina un comprador con un correo normal. Con el `.env` de hoy (**Gmail real**, sección 3) le
   llegan de verdad; para no enviarlos, cambie en `.env` `MAIL_HOST=127.0.0.1` y `MAIL_PORT=1025`,
   reinicie el worker y véalos en Mailpit (`http://localhost:8025`), que los atrapa todos. Para volver
   a Gmail: `smtp.gmail.com` y `587`. Para ver los cambios de JavaScript, `npm run dev` o
   `npm run build`.
5. **Lo que no cambia:** nada sube ni se despliega sin la frase del usuario (cada push la suya); a
   `origin` (GitLab) nunca; la cuenta #1 de plataforma sigue desactivada; apagar
   `PASARELA_SIMULADOR` al terminar la evaluación.

## 0. Mensaje para abrir el chat nuevo

Copie y pegue esto como primer mensaje:

> Retomamos el proyecto Chapishopy (nombre técnico Tienda Universal) en `C:\dev\tienda-universal`.
> Antes de hacer nada, lea `CLAUDE.md` y `docs/traspaso.md`: la sección «Empiece aquí», la 0 y la 7
> bastan; lo demás se consulta cuando haga falta. Compruebe el estado con git, como dice «Empiece
> aquí». La aplicación está publicada en https://chapishopy.duckdns.org, pero la seguimos puliendo
> **en local** (http://localhost:8000) y nada sube a internet hasta que yo lo diga. Encienda lo local
> (sección 3). Lo primero: recuérdeme que todo lo hecho desde el 03/12 sigue en local esperando que
> yo dé la aplicación por pulida (7.1). Después siga con lo que yo le pase al revisar en local. Pruebas primero, un commit por cambio, nada de push ni de cambios en el servidor sin mi
> autorización, y al final deme el reporte.

---

## 1. Resumen

- **Qué es.** SaaS multi-tenant de comercio electrónico para Guatemala: un solo Laravel donde cada
  comercio tiene catálogo, inventario, pedidos, cobros y factura electrónica, aislado de los demás
  por `tienda_id`.
- **Marca.** **Chapishopy**, con el lema «Tu tienda en línea, hecha en Guatemala» (30/11/2026). Antes
  fue TUTI y Tienda Universal: donde el historial diga TUTI, léase Chapishopy. Los nombres técnicos
  se conservan a propósito: la carpeta `C:\dev\tienda-universal`, el remoto de GitLab y las bases
  `tienda_universal` y `tienda_universal_pruebas`. `MarcaPlataformaTest` falla si la marca anterior
  reaparece en el código.
- **Dónde está.** Las diez fases están hechas; la 10 se cierra con la prueba del evaluador (7.0). La
  VM corre `ed6821a` (lo del 03/12 con Laravel 13.45.0); todo lo posterior está en local, esperando
  la autorización (7.1).
- **Pruebas.** La suite completa tarda más de seis minutos: córrala en segundo plano y no use la base
  de pruebas a la vez. Las dos pruebas que fallaban según el segundo del reloj
  (`InicioSesionTest::test_tras_cinco_intentos_fallidos_se_bloquea` y
  `CheckoutTest::test_el_doble_envio_con_la_misma_llave_no_duplica_el_pedido`) usan reloj fijo desde
  el 04/12 (`9cebeb0`).

**Lea antes de escribir código:**

1. `CLAUDE.md` (raíz): once reglas inviolables, capas, filtros de seguridad, fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño (34 tablas, flujos; el 01/12/2026 se sumaron `campos_producto` y `producto_especificaciones`). **Sus anexos al final** registran, fase por fase, dónde el código difiere del texto y por qué.
3. `docs/flujo-de-la-aplicacion.md`: lo que ve cada persona, pantalla por pantalla, sacado del código.
4. Este documento.

## 2. Reglas del usuario que no se negocian

Son instrucciones textuales del usuario. Aplican en cada sesión:

1. **"Nada de push hasta que yo lo autorice."** Cada push necesita su propia autorización, también al espejo. Que haya autorizado uno no vale para el siguiente. A `origin` (GitLab) no se sube nada: lo pidió así el 28/11.
2. **Antes de cualquier push**, verifique y repórtelo (sección 6):
   - Ningún commit toca `.env`, `.env.docker`, `auth.json` ni `credenciales-desarrollo.txt`, en todo el historial: el espejo es público.
   - El contenido no trae llaves, tokens, contraseñas ni datos personales.
3. **"Un secreto que entra al historial se considera comprometido aunque después se borre."** Si pasa, se rota. Borrarlo no basta.
4. **El servidor es de producción** (sección 3.1). Puede mirar estado y registros. Para desplegar, editar `.env.docker`, tocar datos o cambiar la VM, pida autorización antes. **El usuario escribe las contraseñas en la VM; nunca las pida por el chat.**
5. **El usuario delega.** Lo dijo así: "decida usted y continúe; solo deme el reporte". Pregunte solo lo de la sección 10 de `CLAUDE.md`, es decir:
   - el modelo de datos o una tabla nueva;
   - una dependencia nueva;
   - la estrategia multi-tenant o los guards;
   - impuestos o el XML del DTE;
   - cualquier atajo de seguridad.
6. **Al darle instrucciones al usuario**, un solo comando por mensaje, y se espera su salida antes de seguir.
7. **Tono del reporte final.** En español, claro, con lo que se hizo, lo que se verificó y lo que falta.

## 3. Entorno local (verificado el 28/11/2026)

| Qué | Dónde |
| --- | --- |
| Proyecto | `C:\dev\tienda-universal`. Se trabaja con el **PHP 8.4 del host**, no dentro de Docker |
| MySQL | Contenedor `bal_prestamo_mysql`, puerto **3311** (compartido con otro proyecto) |
| Bases | `tienda_universal` (desarrollo, con datos de ejemplo) y `tienda_universal_pruebas` (configurada en `phpunit.xml`). Las pruebas corren contra MySQL, no SQLite |
| Correo | **Gmail real** desde el 27/11 (`smtp.gmail.com:587`, contraseña de aplicación del usuario en `.env`, remitente `${MAIL_USERNAME}`). Los correos salen de verdad: no encole correos a direcciones de los datos de ejemplo que puedan existir. Mailpit (`tienda_mailpit`, <http://127.0.0.1:8025>) queda para volver a pruebas locales cambiando `MAIL_HOST`/`MAIL_PORT` |
| Docker | Si la sesión de Windows se reinicia, Docker Desktop queda apagado: enciéndalo (o `Start-Process "C:\Program Files\Docker\Docker\Docker Desktop.exe"`) y luego `docker start bal_prestamo_mysql tienda_mailpit` |
| Credenciales de desarrollo | `credenciales-desarrollo.txt` en la raíz (fuera de Git) |
| Sesión, caché, colas | `database` en desarrollo. Redis se usa en el `docker-compose` |
| Fotos | Sin credenciales de Cloudinary se usa `AlmacenLocal`: `storage/app/public/imagenes`, servido por el enlace `public/storage` (`php artisan storage:link`, ya creado). Las fotos de los datos de ejemplo no tienen archivo y muestran el dibujo de relleno. Al 01/12 **nunca se había guardado una foto real en local** |
| PHP del host | `C:\Users\<usuario>\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.ini`. Desde el 05/12 tiene `upload_max_filesize = 8M` y `post_max_size = 32M` (la aplicación acepta 6 fotos de 5 MB); el original quedó en `php.ini.respaldo-2026-12-05`. En Docker ya están en 6M y 32M |
| Vite | Si `npm run dev` corre, `public/hot` apunta a él. Si se apaga, borre `public/hot`; `npm run build` se corrió el 05/12, con todo lo de ese día |
| Remoto | `https://gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git` |

**Si las pruebas fallan con "conexión rechazada"**, Docker Desktop está apagado. Enciéndalo y luego:

```bash
docker start bal_prestamo_mysql tienda_mailpit
```

**Para ver la aplicación funcionando** hacen falta dos procesos en segundo plano:

```bash
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work --tries=5 --sleep=1 --memory=256
```

Sin el worker:

- el pago con tarjeta del simulador se queda pendiente;
- no se emiten facturas;
- no salen correos.

Después de cambiar código o `.env`, **reinicie el worker**.

**Estilos y JavaScript.** Si existe `public/hot`, las páginas cargan los recursos desde `npm run dev`
(puerto 5173): enciéndalo, o borre `public/hot` y use lo compilado. `npm run build` se corrió por
última vez el 05/12/2026, con todo lo de ese día. Cambiar un `.js` o una clase de Tailwind sin
`npm run dev` encendido obliga a volver a compilar.

**Al empezar una sesión nueva**, compruebe en este orden (un comando por mensaje si se lo pide al
usuario): Docker Desktop y `bal_prestamo_mysql` encendidos, `php artisan migrate:status` sin
pendientes, y luego el servidor, el worker y Vite. Lo que encendió una sesión anterior del
asistente ya está apagado.

**Comandos frecuentes:**

```bash
php artisan test                      # 931 pruebas; tarda unos 10 minutos
vendor/bin/pint                       # formato
composer audit && npm audit           # antes de cada entrega
npm run build                         # recursos (las pruebas no lo necesitan)
php artisan inventario:verificar      # integridad del stock contra su libro de movimientos
php artisan schedule:work             # tareas programadas en desarrollo
```

**Cuentas de desarrollo.** Todas usan la contraseña `Contrasena-Prueba-2026`, y el detalle está en la parte 1 de `credenciales-desarrollo.txt` (actualizado el 02/12/2026, noche, con las tiendas nuevas). El dueño y el administrador activan el doble factor en su primer ingreso; después de volver a sembrar, ninguna cuenta lo tiene configurado.

- **Solo tres tiendas de ejemplo, una por plan** (decisión del usuario, 30/11/2026: diez eran demasiadas para revisarlas a mano). La base local se volvió a sembrar desde cero el 30/11 y dos veces el **02/12** (tarde y noche), siempre con su permiso y con respaldo previo en `C:\Users\<usuario>\respaldos-chapishopy\`. El doble factor de todas las cuentas se configura de nuevo en el primer ingreso.
- **Desde el 02/12 (noche) las tres tiendas son Armería El Quetzal (Gratis), Moda La Ceiba (Emprendedor) y Tecno Kukulcán (Comercio)**, decisión del usuario. Cada una con 4 categorías y 8 subcategorías, 12 productos con stock de 6 a 120, ofertas, variantes, su ubicación en el mapa y un **comprador conocido**: `comprador@{slug}.test` (correo confirmado, acepta promociones). En la armería, los accesorios se compran en línea y las **armas y municiones solo están en vitrina** (7 productos), con dos sucursales en el mapa.
- **En el servidor siguen las diez tiendas** sembradas el 30/11. Reducirlas allá obliga a volver a sembrar la VM: se planea con el usuario y con un respaldo.
- El servidor y el worker que se encienden desde una sesión del asistente se apagan al cerrar esa sesión. En el chat nuevo, vuelva a encenderlos.

| Área | URL | Correo |
| --- | --- | --- |
| Plataforma | `/plataforma/ingresar` | `admin@chapishopy.test` |
| Panel, dueño | `/panel/ingresar` | `dueno@armeria-el-quetzal.test` (Gratis), `dueno@moda-la-ceiba.test` (Emprendedor), `dueno@tecno-kukulcan.test` (Comercio) |
| Panel, empleado | `/panel/ingresar` | `empleado@{slug}.test` |
| Vitrina | `/tienda/{slug}` | Mirar y llenar el carrito, sin cuenta. Comprar exige cuenta: `comprador@{slug}.test` o una nueva en `/tienda/{slug}/cuenta/registro` |

Tiendas de ejemplo para la vitrina:

- En local: `armeria-el-quetzal` (clásica), `moda-la-ceiba` (moderna) y `tecno-kukulcan` (minimalista), cada una con su catálogo propio.
- En el servidor están las tres de ejemplo, a la vista, y las diez antiguas (`cafe-antigua` y las demás) **suspendidas** desde el 03/12: la prueba del evaluador (7.0) usa `tecno-kukulcan`.
- Ya no hay tiendas de ejemplo en borrador ni suspendidas. Para ver esos estados, cámbielos desde Plataforma → Tiendas.

### 3.1 Servidor en producción (desde el 30/11/2026)

| Qué | Valor |
| --- | --- |
| Dirección | <https://chapishopy.duckdns.org> (DuckDNS, apunta a la IP estática `chapishopy-ip`) |
| Máquina | Google Cloud `e2-standard-2`, `us-south1-a`, Ubuntu 24.04.5, `x86_64`, 2 vCPU, 7.7 GiB, disco de 30 GB, swap de 2 GiB |
| SSH | Usuario `chapishopy`, con la llave `chapishopy` en `.ssh` del equipo del usuario: `ssh -i ~/.ssh/chapishopy chapishopy@<IP>`. La IP sale de `nslookup chapishopy.duckdns.org`. Desde Git Bash, la ruta de la llave es `/c/Users/<usuario>/.ssh/chapishopy` |
| Código en la VM | `~/chapishopy`, clonado del espejo público por HTTPS |
| Configuración | `~/chapishopy/.env.docker`, con permisos `600`. `APP_ENV=production`, `DEPENDENCIAS_DESARROLLO=true` (para la demostración), Gmail real y `DEMO_CONTRASENA` |
| Compose | `C="docker compose --env-file .env.docker -f docker-compose.yml -f docker-compose.produccion.yml"`. Contenedores `chapishopy-*` |
| Cuentas | Plataforma (03/12): **#2 `superadmin@chapishopy.duckdns.org`**, la vigente; #1, la del usuario, **desactivada** porque perdió la contraseña (historial, antecedentes del 03/12). Tiendas de ejemplo: ver `credenciales-internet.txt`. Antes: Demostración: `dueno@<slug>.test` y `empleado@<slug>.test` con la `DEMO_CONTRASENA` que eligió el usuario. **No existe `admin@chapishopy.test` en la VM** |
| Respaldos | Cron diario a las 9:30 UTC (3:30 en Guatemala) en `~/chapishopy/respaldos/`, con 14 conservados. Copias en la laptop, en `C:\Users\<usuario>\respaldos-chapishopy\`, verificadas con `sha256sum -c` |
| Crédito | Prueba gratuita de 300 USD, a unos 61 USD al mes. **Vence el 1/3/2027.** Nunca se pasa a cuenta de pago |
| Otros | Agente de operaciones de Google apagado a propósito. Instantáneas diarias del disco (`default-schedule-1`). UDP 443 cerrado (sin HTTP/3, es opcional). En la VM queda una llave `~/.ssh/github_despliegue` sin uso, que solo serviría si el espejo pasa a privado |

**Lo que se hace en la VM y lo que no.** Antes de cambiar algo en el servidor (desplegar, editar
`.env.docker`, tocar datos), pregunte al usuario. Mirar registros y estado no necesita permiso. El
usuario escribe él mismo las contraseñas y llaves de `.env.docker`, nunca por el chat. Las llaves
aleatorias se pueden generar en la VM sin mostrarlas, como se hizo el 30/11.

## 4. Estado por fase

| # | Fase | Estado | Prueba que lo demuestra |
| --- | --- | --- | --- |
| 0 | Entorno | ✅ | — |
| 1 | Fundación multi-tenant y plataforma | ✅ | `AccesoCruzadoUsuariosTest` (403), `ImpersonacionTest` |
| 2 | Catálogo con variantes | ✅ | `CierreFaseDosTest`, `AccesoCruzadoCatalogoTest` |
| 3 | Vitrina pública | ✅ | `CierreFaseTresTest`, `AccesoCruzadoCarritoTest` |
| 4 | Checkout y logística | ✅ | `ConcurrenciaUltimaUnidadTest` (dos procesos reales), `CheckoutTest` |
| 5 | Pagos | ✅ con simulador | `CierreFaseCincoTest`, `WebhookPasarelaTest` (los 7 controles), `PagoTardioTest`, `ConciliacionPagosTest` |
| 6 | Facturación FEL | ✅ con certificación simulada | `CierreFaseSeisTest` (FACT y FPEQ), `CalculadoraFiscalTest` |
| 7 | Devoluciones | ✅ | `DevolucionesTest` (parcial, reingreso, NCRE) |
| 8 | Correos y canales | ✅ en Mailpit | `CorreosTransaccionalesTest` (factura con PDF adjunto), `CarritoAbandonadoTest` |
| 9 | Endurecimiento y carga | ✅ | `docs/prueba-de-carga.md` (k6, 150 usuarios), `InventarioIntegroTest` |
| 10 | Despliegue y documentación | ⏳ **Publicada** en https://chapishopy.duckdns.org (30/11/2026); falta la prueba del evaluador (7.0) | Se cierra cuando el evaluador entra desde su teléfono y completa una compra |

**Comprobado en vivo**, además de las pruebas:

- Compra con tarjeta en el simulador → webhook → pedido pagado → factura en PDF.
- Correos en Mailpit con el PDF adjunto.
- Cuenta del comprador: reclamarla desde el correo y aislamiento de sesión entre tiendas.

## 5. Qué se construyó y dónde está

### 5.1 Por fase

| Fase | Lo esencial | Dónde |
| --- | --- | --- |
| 1 | `ContextoTienda` (scoped) + scope `AmbitoTienda` que **falla cerrado** + trait `PerteneceATienda`. Tres guards: `web`, `cliente`, `plataforma`. Doble factor TOTP, impersonación de 30 minutos, auditoría, planes y suscripciones | `app/Multitienda/`, `app/Servicios/Autenticacion/`, `app/Servicios/Plataforma/` |
| 2 | Productos, opciones (máximo 3), variantes con huella, inventario con libro de movimientos y descuento atómico | `app/Servicios/Catalogo/` |
| 3 | Vitrina con tres plantillas, caché por tienda, carrito con cookie, páginas en Markdown | `app/Servicios/Vitrina/`, `app/Servicios/Contenido/` |
| 4 | Checkout atómico, contadores con bloqueo, envíos, puntos de retiro, cupones, estados del pedido | `app/Servicios/Pedidos/` |
| 5 | Pagos: tarjeta en el simulador, transferencia con comprobante y contra entrega. Webhook con los 7 controles. Credenciales cifradas con llave propia | `app/Servicios/Pagos/` |
| 6 | IVA hacia adentro con un solo redondeo; XML `fel/0.2.0`; certificador simulado; PDF con QR generado del XML | `app/Servicios/Fiscal/` |
| 7 | Devoluciones parciales, NCRE con `ReferenciasNota`, anulación al cancelar | `app/Servicios/Devoluciones/` |
| 8 | Seis correos por un solo job, `EnviarCorreoDeTienda`; carrito abandonado; reseñas; `feed.xml`; WhatsApp | `app/Mail/`, `app/Jobs/` |
| 9 | Docker con Nginx, 2 réplicas de PHP-FPM, worker, scheduler, MySQL y Redis; k6; `inventario:verificar` | `docker/`, `docker-compose*.yml`, `tests/carga/` |
| 10 | Caddy con HTTPS, `scripts/desplegar.sh`, guías de despliegue, manual y documento final | `docker-compose.produccion.yml`, `docs/` |

### 5.2 Después de la fase 10

Todo está descrito en el último anexo del diseño:

- **`pagos:conciliar`**, cada 5 minutos. Recupera los pagos cuyo webhook nunca llegó, preguntándole a la pasarela. Comparte la lógica con el webhook en `ServicioPagos::aprobarSiLaPasarelaConfirma`.
- **Módulo Clientes** del panel: `Panel/ClienteController` y `ClientePolicy`.
- **Cuenta del comprador** en `/tienda/{slug}/cuenta`:
  - Usa el guard `cliente` y los middlewares `cliente.cuenta` y `cliente.invitado`.
  - Verificación por correo, recuperación de contraseña y reclamo de la cuenta de invitado.
  - El enlace de contraseña es de un solo uso: se firma con un HMAC de la contraseña vigente.
  - El checkout invita a ingresar (`volver=checkout`) y regresa al checkout.
- **Tableros.** El del comercio muestra ventas, lo que espera atención y el poco stock. El de plataforma muestra agregados de todas las tiendas, recorridas dentro de su ámbito.
- **Pulido de interfaz.** El paso "Configure envíos y cobros" del tablero es real.

Lo construido del 26/11 en adelante (5.3 a 5.6 y la bitácora del pulido) está en
`docs/traspaso-historial.md`; el detalle técnico, en los anexos de `docs/diseno-logico-v2.md`.

## 6. Repositorio

Hay **dos remotos**:

| Remoto | URL | Estado al 30/11/2026 |
| --- | --- | --- |
| `origin` | GitLab institucional (`gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git`) | Sigue en `29bedc5`. El usuario pidió el 28/11 que los commits **no** se suban ahí. No se toca sin que lo pida |
| `espejo` | `https://github.com/balgiovany-bit/chapishopy` (**público**) | En `ed6821a` (05/12/2026: lo del 03/12 con Laravel 13.45.0), lo que corre la VM, que clona de aquí. `main` local va por delante («Empiece aquí») |

- **Cada push necesita su autorización expresa**, también al espejo (sección 2, regla 1).
- Como el espejo es **público**, antes de cada push revise el **historial completo**, no solo lo pendiente: archivos de secretos, llaves con valor y datos personales. El 30/11 salió limpio.
- Los commits de pruebas que «aún fallan» van seguidos de su implementación.

**Cómo llega un cambio al servidor:**

1. Commit local, con pruebas en verde y Pint.
2. Revisar secretos y pedir autorización para el push.
3. `git push espejo main`.
4. Pedir autorización para desplegar y correr `cd ~/chapishopy && ./scripts/desplegar.sh` en la VM. El script hace `git pull`, construye, migra y reinicia.
5. Comprobar `https://chapishopy.duckdns.org/up` y los registros (`$C logs --since 10m app1 app2 worker scheduler`).

Un cambio que toca solo `docs/` no necesita despliegue: basta un `git pull` en la VM.

**Tiendas de ejemplo en el servidor, sin entrar a la plataforma:** `$C exec -T app1 php artisan
demo:cargar --mostrar` carga Armería El Quetzal, Moda La Ceiba y Tecno Kukulcán con sus fotos (vienen
en la imagen, en `database/demo/fotos`) y las deja en el directorio. Correrlo otra vez no duplica nada.
Sin `--mostrar` quedan ocultas, como con el botón.

## 7. Lo que falta

**Todos los pendientes, en una tabla.** Lo que no está aquí está hecho o pertenece al historial.

| Qué | Quién | Desde | Bloquea a |
| --- | --- | --- | --- |
| Dar la aplicación por pulida y autorizar el push y el despliegue completos | Usuario | 03/12 | Todo lo hecho desde el 03/12 en internet (7.1, pasos 3 a 9) |
| Revisar en local lo nuevo del 05/12 («Empiece aquí», punto 4) | Usuario | 05/12 | Dar la aplicación por pulida |
| Prueba del evaluador desde un teléfono (7.0) | Usuario | 30/11 | El cierre de la fase 10. Hacerla **después** del despliegue completo |
| Apagar `PASARELA_SIMULADOR` en la VM | Asistente, con autorización | 03/12 | Nada; va al terminar la evaluación |
| Copia semanal de los respaldos a la laptop (7.2). La última copiada es `chapishopy-20261205-173447` (05/12, verificada con `sha256sum -c`); la próxima, hacia el 12/12 | Usuario | — | Poder restaurar si la VM se pierde |
| Mudar la aplicación antes del **1/3/2027** (7.2) | Usuario y asistente | — | Que la aplicación siga en línea: ese día vence el crédito |
| Regla de `CLAUDE.md` sobre Cloudinary (las fotos van al volumen `imagenes`) | Usuario | 02/12 | Nada; el asistente no tiene permiso para editarla |
| Sacar `credenciales-*.txt` de la carpeta del proyecto (el asistente no los lee ni los mueve) | Usuario | 02/12 | Nada |
| Ideas ofrecidas sin respuesta: estilos de un clic, modo oscuro, tamaño de letra, carrusel en la portada, asistente de configuración, exportar el resumen contable | Usuario | 03/12 | Nada |
| Pasarela real, certificador FEL, Cloudinary, códigos INE, precios de los planes (7.5) | Terceros | — | Nada de la entrega |

### 7.0 Cerrar la fase 10: la prueba del evaluador (la hace el usuario)


Desde un **teléfono**, con datos móviles:

1. Entrar a `https://chapishopy.duckdns.org/tienda/tecno-kukulcan` y agregar un producto al carrito.
   (Hasta el 03/12 decía `cafe-antigua`, que ya está suspendida en la VM y no sirve para la prueba.)
2. Pulsar **Finalizar compra**, **crear su cuenta** con su correo real (desde el 02/12 comprar exige
   cuenta; entra de una vez y vuelve al checkout), y completar con un municipio, CF y **pago con tarjeta**.
3. En el simulador, elegir **Aprobar pago**.
4. El pedido debe pasar a **Pagado**. Comprobar que se descarga la factura y que llegan a su Gmail la confirmación y el PDF.

**Al 30/11 todavía no la había hecho.** Si algo falla, revise
`$C logs --since 30m worker app1 app2` en la VM y la carpeta de spam. Con esa prueba se cierra la fase 10.

### 7.1 Lista para desplegar, en orden

Cada paso que sube algo o cambia la VM necesita la frase del usuario, que nombre qué se sube. Que
autorice uno no autoriza el siguiente. `$C` es el compose de producción (3.1). A `origin` nunca.

1. ~~**Solo Laravel, primero.**~~ **Hecho el 05/12** («Empiece aquí», punto 2). La VM corre `ed6821a`.
2. ~~**En local, `git merge espejo/main` en `main`.**~~ **Hecho el 05/12** (`624b257`, sin conflictos).
   Antes del push completo: suite completa, Pint, `composer audit` y `npm audit`.
3. **Revisión de secretos del historial completo** (sección 6): el espejo es público.
4. **`REDIS_PASSWORD` en `.env.docker` de la VM**, generada con `openssl rand -hex 32` sin mostrarla
   (Redis la exige desde `c6bf8ca`; `desplegar.sh` se detiene si falta o si vale `null`, que es lo que
   tiene hoy). Cierra las sesiones
   abiertas. Lo escribe el usuario o se genera en la VM; nunca por el chat.
5. **Respaldo** en la VM: `scripts/respaldar.sh`, y copiarlo a la laptop.
6. **Push completo** (con su frase): `git push espejo main`.
7. **Desplegar** (con su frase): `./scripts/desplegar.sh`, y después `$C restart web` (la
   configuración de nginx cambió en `bfc58ce`). Corren cinco migraciones:
   `2026_12_16_000001_create_sesiones_acceso_table`,
   `2026_12_17_000001_agregar_costo_a_variantes_y_pedido_items` (columnas nulas, sin datos),
   `2026_12_18_000001_agregar_borrado_logico_a_clientes` (cambia la llave única de `clientes`) y las
   dos tablas nuevas del 05/12, `2026_12_19_000001_create_favoritos_table` y
   `2026_12_19_000002_create_avisos_existencia_table` (vacías). El
   script mueve los comprobantes al volumen privado (`comprobantes:privatizar --confirmar`). Los
   cambios del 05/12 no traen dependencias nuevas.
8. **Comprobar:** `/up` 200; `icono-64.png` 200 en las tres vitrinas; un comprobante viejo se ve en el
   panel y `/storage/imagenes/tiendas/N/comprobantes/...` da 404; el programador sigue vivo (poda de
   `sesiones_acceso` a las 04:15, `imagenes:huerfanas --confirmar` a las 04:30, aviso de contra
   entrega a las 14:00 UTC, resumen de poco stock a las 14:05 y `inventario:avisar-existencias` cada
   10 minutos); `$C logs --since 10m app1 app2 worker scheduler` sin errores. Luego
   `php artisan demo:aplicar-apariencia` (logo nuevo de Tecno Kukulcán).
9. **Retirar las tiendas antiguas** (el usuario, 03/12: «las tiendas quítalas, pendiente al
   despliegue»):
   - Suspender antes **`huerto-atitlan`** desde la plataforma, con motivo: está en borrador y el
     comando solo toma suspendidas.
   - `php artisan tiendas:retirar --suspendidas`, que solo muestra la lista: deben ser las antiguas
     (diez con `huerto-atitlan`), ninguna de las tres de ejemplo.
   - `php artisan tiendas:retirar --suspendidas --confirmar --motivo="Tiendas de prueba antiguas"`.
   - Para ver si quedan otros borradores abandonados: `php artisan tiendas:retirar
     --borradores-inactivos=30` (solo lista; las que deban irse se suspenden con motivo y se retiran
     por `--slug`).
   - Después, la prueba del evaluador (7.0).

### 7.2 Operación del servidor (rutina)

- **Cada semana**, el usuario copia los respaldos a su laptop:
  `scp -i "$env:USERPROFILE\.ssh\chapishopy" "chapishopy@<IP>:chapishopy/respaldos/chapishopy-*" "$env:USERPROFILE\respaldos-chapishopy\"`.
- **Antes del 1/3/2027**, mudar la aplicación siguiendo la guía, sección 8.2. El crédito vence y Google detiene la VM. Recuérdeselo desde febrero.
- **Espacio en disco.** Al 30/11 hay 21 GB libres. Cada despliegue deja imágenes viejas: `docker image prune -f` de vez en cuando.
- **Opcional:** la prueba de carga contra la VM, siguiendo `docs/prueba-de-carga.md`, «Cómo correrla contra la VM». Ponga el correo en modo registro y, al terminar, `down -v` y despliegue de nuevo. **Ojo:** `down -v` borra la base de la demostración y la cuenta del usuario. Hágala solo con su permiso y con un respaldo recién copiado.

### 7.3 Correo real con Gmail

- **En local**, `.env` usa Gmail desde el 27/11.
- **En la VM**, `.env.docker` lo tiene configurado desde el 30/11.
- Falta confirmar la entrega de punta a punta con la prueba del evaluador (7.0).

### 7.4 Activar Google para los compradores (cuando el usuario quiera)

1. En <https://console.cloud.google.com> cree un proyecto y configure la **pantalla de consentimiento OAuth**: tipo externo, nombre Chapishopy y solo `email`, `profile` y `openid`.
2. Entre a **Credenciales → ID de cliente de OAuth → Aplicación web** y registre como URI de redirección `https://chapishopy.duckdns.org/cuenta/google/retorno`. Agregue también `http://localhost:8000/cuenta/google/retorno` para pruebas locales.
3. El usuario escribe `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` en `.env.docker` (y en `.env` si prueba en local). Luego se despliega.

### 7.5 Dependen de terceros (no bloquean la entrega)

| Pendiente | Mientras no esté |
| --- | --- |
| Sandbox de una pasarela real (Recurrente u otra) | Se cobra con el simulador. La pasarela real entra como otra implementación de `PasarelaPagos`, sin tocar el webhook |
| Contrato con un certificador FEL | Facturas con `CertificadorSimulado`, sin validez fiscal (el PDF lo advierte) |
| Credenciales de Cloudinary | Opcionales. Sin ellas, las fotos van al volumen `imagenes` (historial, 7.1, punto 1) |
| Fuente oficial de códigos INE de municipio | Quedan vacíos |
| Precios definitivos de los planes | Provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449 |

Lo que quedó sin confirmar del esquema FEL está en los anexos de las fases 6 y 7.

## 8. Decisiones ya tomadas (no reabrir sin preguntar)

1. El correo de `users` es **único global**, no por tienda.
2. Roles:
   - `administrador`: gestiona catálogo y páginas igual que el dueño, pero no usuarios, datos de la tienda, apariencia ni credenciales;
   - `empleado`: consulta, y desde el 05/12 despacha pedidos (en preparación, en camino, listo para
     recoger, no entregado y entregado), sin cancelar, cobrar ni validar comprobantes.
3. Plantillas de vitrina: `clasica`, `moderna` y `minimalista` (enum `PlantillaVitrina`).
4. Doble factor con QR generado en el servidor (`bacon/bacon-qr-code`), con `Cache-Control: no-store`.
5. **Borrado lógico en llaves únicas** con la columna generada `vigente`. Toda tabla nueva con borrado lógico y llave única usa ese patrón.
6. En el panel, un registro de otra tienda responde **403**; en la vitrina, **404**.
7. Una tienda nace en `borrador`. El dueño la publica; la plataforma la suspende o reactiva.
8. **Páginas en Markdown**, mostradas solo con `RenderizadorMarkdown`. Es la única salida `{!! !!}` permitida.
9. **Caché.** `cache.serializable_classes` es una lista blanca, y toda llave lleva la tienda.
10. **Servicios sin estado de tienda.** Ningún singleton guarda una `Tienda`; lo vigila `ServiciosSinEstadoDeTiendaTest`.
11. **Jobs:**
    - Reciben `int $tiendaId` y los ids que necesiten, nunca modelos.
    - Ejecutan todo dentro de `ContextoTienda::ejecutarEn`.
    - Se despachan con `afterCommit`.
12. **Contadores** propios en `contadores`. Nacen con la tienda (`ServicioContadores::asegurar`).
13. **Pago tardío.** Un pedido `CANCELADO` que recibe su pago pasa a `REVISION`, y solo lo hace el sistema.
14. **NIT y CUI** se validan con algoritmo propio, porque no hay API pública gratuita.
15. **Facturación:**
    - IVA hacia adentro (÷ 1.12) con un solo redondeo, repartido por mayor residuo; FPEQ sin desglose.
    - El PDF no se guarda: se genera del XML al descargarlo.
16. `DEVUELTO` lo pone solo el sistema y no libera stock.
17. **Marca Chapishopy** (30/11/2026; antes TUTI, del 26/11), según la sección 5.3.
18. **Ingreso con Google** (27/11/2026) con Socialite y `clientes.google_id`, solo correos verificados y retorno único reenviado a la tienda (5.5).
19. **No hay superusuario sin ámbito.** El usuario preguntó el 27/11 por uno que "pueda hacer de todo": el administrador de plataforma ve los agregados, la bitácora y las tiendas, y opera dentro de una tienda solo por impersonación (30 minutos, con motivo y registrada). Un acceso que salte el ámbito contradice `CLAUDE.md` (sección 5) y se pregunta antes.
20. **Servidor** (29/11/2026, decisión del usuario):
    - **Google Cloud**, prueba gratuita, `e2-standard-2` amd64 de 2 vCPU y 8 GB; si se rechaza la tarjeta, Hetzner amd64.
    - **Los topes no se recortan:** dos réplicas y 6 400 MiB.
    - **TLS** con Caddy y Let's Encrypt contra DuckDNS, sin túneles. **El Caddyfile no se toca.**
    - **Nunca se pasa a cuenta de pago.** Al cerrar la prueba, se muda la aplicación con la guía, sección 8.2.
    - **El firewall interno** de la VM no se toca sin inspeccionarlo antes. Se inspeccionó el 30/11 y no hubo que cambiar nada.
21. **Datos de demostración fuera de desarrollo** (30/11/2026): exigen `DEMO_CONTRASENA` (12 caracteres o más, distinta de la de prueba) y no crean la cuenta de plataforma. La única cuenta de plataforma en la VM es la que se crea con `plataforma:crear-administrador`.
22. **Espejo público en GitHub** (30/11/2026, decisión del usuario). Por eso las revisiones de secretos cubren todo el historial.
23. **Datos de producto por tipo de tienda** (01/12/2026): dos tablas (`campos_producto`, `producto_especificaciones`), no JSON, para poder filtrar después. Campos propios solo en planes de pago: Gratis 0, Emprendedor 10, Comercio sin límite.
24. **Para abrir la tienda se exige lo esencial** (01/12/2026): tipo de tienda, datos fiscales y de contacto, una categoría, un producto, envíos y cobros. Colores, logo y páginas son recomendados, no bloquean.
25. **Categoría obligatoria al crear un producto** (01/12/2026). Las subcategorías siguen siendo opcionales.
26. **Páginas: principal y secundarias** (01/12/2026). La principal es la de inicio. Las secundarias pueden ir con secciones (columna `paginas.secciones`) o en texto. No hay páginas dentro de páginas.
27. **Recuperar credenciales por correo** (01/12/2026, recomendación aceptada): ya existía para el panel y el comprador. Sin SMS. El doble factor perdido se recupera con los códigos o con soporte de la plataforma.
28. **Por ahora solo en local** (01/12/2026): nada se sube ni se despliega hasta que el usuario termine de revisar.
29. **Logística del pedido** (01/12/2026, autorizado por el usuario): contra entrega se prepara sin cobrar y **se factura al entregar**; «No se pudo entregar» (`NO_ENTREGADO`) y «Listo para recoger» (`LISTO_RETIRO`) son estados propios; **en camino no se cancela**. El código de retiro se deriva con HMAC de la llave de la aplicación: no se guarda, pero **cambia si se rota `APP_KEY`**.
30. **Recorrido de inicio** (01/12/2026, aprobado por el usuario): sin cambios al modelo; su estado (`asistente_inicio`: `terminado`; el viejo `omitido` ya no se usa) va en `tienda_configuraciones`. Solo el dueño. «Entregas» crea una tarifa por departamento con el mismo costo (`ServicioEnvios::tarifaParaTodoElPais`), sin duplicar.
31. **Desbloqueo en orden y recorrido obligatorio** (02/12/2026, el usuario aprobó el orden): datos → categorías → productos → envíos y cobros → vitrina → abrir → ventas. Solo mientras la tienda está en borrador, sin pedidos y sin haber abierto nunca. Lo hace cumplir el servidor, no solo el menú. No hay «dejar para después»; estilo y portada sí se pueden saltar.
32. **Enlace de la tienda** (02/12/2026, decisión del usuario): sale del nombre al registrarse y no se escribe; **cambiarlo** es función de los planes de pago (`enlace_propio`). Reemplaza la regla anterior de que solo la plataforma lo cambiaba. **Dominio propio: no**, por ahora.
33. **Comprar exige cuenta** (02/12/2026, decisión del usuario): la tienda está abierta para mirar y
    llenar el carrito; terminar la compra pide ingresar o registrarse. Ya no hay compradores invitados.
34. **El registro con correo nuevo entra de una vez** (02/12/2026, el usuario eligió esto frente a un
    código por correo): confirma el correo después; para volver a entrar otro día hay que haberlo
    confirmado. Un correo que ya existe solo recibe el enlace.
35. **Stock visible** (02/12/2026, pedido del usuario): la ficha dice cuántas unidades hay, con tope de
    99. Reemplaza la regla de no publicar el stock alto.
36. **Promociones solo a correos confirmados** que las aceptaron; la casilla del registro no viene
    marcada. El envío de campañas se decidió en la decisión 40.
37. **Tiendas de ejemplo: armería, ropa y tecnología** (02/12/2026, noche, decisión del usuario), una por
    plan. Reemplazan a Café, Textiles y Cerámica en local. En la armería, armas y municiones **solo
    están en vitrina** (decisión 39).
38. **Ubicación por mapa con OpenStreetMap y Leaflet** (02/12/2026, autorizado): la tienda y el
    comprador; coordenadas DECIMAL(9,6) dentro de Guatemala, las dos o ninguna; la del pedido se
    congela al comprar. Google Maps se descartó por la llave y el cobro.
39. **Solo vitrina** (02/12/2026, decisión del usuario): lo marcado «Solo vitrina» se muestra con su
    precio y dónde conseguirlo, pero no se vende en línea ni publica sus existencias. Reemplaza al
    apartado, que el usuario descartó el mismo día. Pensado para armas y municiones (licencia de la
    DIGECAM), pero sirve a cualquier rubro.
40. **Campañas por correo** (02/12/2026, segunda sesión, aprobado con sus dos tablas): solo a correos
    confirmados que aceptaron promociones, una sola vez por campaña, con tope diario de la plataforma
    y mensual por tienda, función de los planes de pago. Reemplaza lo pendiente de la decisión 36.
41. **Diálogos propios en lugar de SweetAlert** (02/12/2026): el estilo sin la dependencia, que además
    obligaba a aflojar la CSP.
42. **Rescate de cuenta por el superadministrador** (02/12/2026): contraseña temporal con motivo, que se
    comunica por otro medio y se cambia al entrar; reinicia el doble factor. El correo nunca la lleva.
43. **Avisos en la campanita** (02/12/2026, tabla `notificaciones` aprobada): guardan el nombre de la
    ruta, nunca una URL.
44. **Demostración** (02/12/2026): tres tiendas con **datos fijos** (sin Faker), cargadas una vez y
    ocultas; el botón del superadministrador las muestra. Fotos de Pexels con la llave del usuario en
    `.env`, guardadas en el repositorio.
45. **Finanzas de la plataforma** (02/12/2026, tablas `cobros_suscripcion` y `gastos_plataforma`
    aprobadas): solo el superadministrador, todo en quetzales con el tipo de cambio guardado en cada
    gasto; la comisión por ventas es informativa y no entra al balance. El **diagnóstico de ofertas**
    se decide por **equilibrio y margen** (elección del usuario) y no se guarda.
46. **Fotos de la demostración: Pixabay** (03/12/2026). La llave del usuario es de Pixabay; el comando
    acepta las dos fuentes y usa Pixabay si tiene llave. Para tiendas ya cargadas, **se cambia solo el
    relleno** (`demo:aplicar-fotos`), no se vuelve a sembrar (elección del usuario).
47. **Editor de logo en el navegador, sin dependencias** (03/12/2026). El logo sale en **PNG** (el JPEG
    pierde la transparencia) y su tamaño en el encabezado es una opción más de la personalización de
    la vitrina (lista blanca, sin tabla ni columna nueva). La posición al centro es el estilo de
    encabezado «Logo al centro» (Editor → Logo → Encabezado).
48. **Nuestras ubicaciones** (03/12/2026): una página por tienda, activa por defecto y desactivable,
    con la ubicación de Mi tienda y las tiendas físicas (`puntos_retiro`, sin tabla nueva). Enlace en
    el menú de arriba, no solo en el pie (pedido del usuario).
49. **Un solo editor** (03/12/2026, elegido por el usuario): Secciones, Estilo, Logo y Menú en una
    pantalla con un solo «Guardar y aplicar cambios» y Deshacer/Rehacer para todo. Hecha la primera
    etapa y, el mismo 03/12 por la noche, la segunda (`7adf868`).
50. **Armas y municiones, regla por categoría** (03/12/2026, elegida por el usuario entre: por
    categoría, toda armería nace en vitrina, o las dos). La categoría marcada «solo vitrina» manda
    sobre sus productos y subcategorías; desmarcarla no libera nada. El pedido revisa también la
    categoría. Cambio al modelo de datos autorizado con esa elección (`categorias.solo_vitrina`).
51. **El empleado despacha** (05/12/2026, «ejecuta lo que puedas»): mueve el pedido por la entrega,
    pero no cancela, no marca pagado, no manda a revisión, no valida comprobantes ni cobra la contra
    entrega (`PedidoPolicy::cambiarEstado`). Reemplaza al «solo consulta» de la decisión 2 en pedidos.
52. **«Cerrar mi cuenta» del comprador** (05/12/2026, opción a del usuario): borrado lógico de
    `clientes` con sus datos personales borrados; pedidos y facturas se conservan a nombre de «Cuenta
    cerrada». Cambio al modelo autorizado con esa elección (`clientes.deleted_at` y `vigente`).

## 9. Trampas aprendidas (evitan horas de depuración)

### Multi-tenant y pruebas

- **Orden de middleware.** La tenencia corre **antes** de `SubstituteBindings` (`prependToPriorityList`).
- **`auth` corre antes que `tienda.publica`.** Por eso la cuenta del comprador usa middlewares propios y `ServicioCuentaCliente::actual()`. Nunca use `Auth::guard('cliente')->user()` a secas: en las pruebas conserva al usuario de la petición anterior.
- **`tests/TestCase.php`** reinicia las instancias *scoped* y los controladores de las rutas en cada petición. Sin eso, se mezclaban tiendas.
- **Datos de prueba.** Cree modelos operativos dentro de `$this->enTienda(...)` y siempre al menos dos tiendas.
- **Atributos al seleccionar columnas.** `preventLazyLoading` y `preventAccessingMissingAttributes` están activos: incluya `tienda_id` y todo lo que la vista use.
- **`select()` después de `withCount` o `withSum`** borra los agregados. Ponga el `select()` antes.
- **Cookies en pruebas.** No viajan solas entre peticiones: use `withCookie`. Para otro visitante, `$this->defaultCookies = []`.
- **Avisos flash.** Si no se sigue la redirección, el aviso aparece en la petición siguiente. Use `flushSession()`.
- **Búsqueda FULLTEXT.** No ve filas sin confirmar, así que sus pruebas usan `DatabaseTruncation`.
- **Concurrencia real.** `tests/Concurrencia/comprar.php` lanza procesos hijos y solo corre contra la base de pruebas.
- **Pruebas que adelantan meses** vencen la suscripción. Mueva las fechas de los datos, no el reloj, y use mitad de mes.
- **Facturas en pruebas.** La cola es síncrona. Para probar fallas del certificador, use `Queue::fake()` y corra el job a mano.
- **Memoria.** Cada pedido pagado genera su PDF; `phpunit.xml` fija 512 MB.
- **Texto con tildes.** Use `mb_substr`, no `substr`.

### Código

- **Blade: no mezclar `@php(...)` en línea con bloques `@php … @endphp` en la misma plantilla.** El
  compilador empareja mal y una variable del bloque queda indefinida («Undefined variable»). Use solo
  bloques.
- **`@include` hereda las variables del que lo incluye**, también la del `@foreach`: un formulario de
  alta incluido después de una lista sale prellenado con el último elemento. Pase la variable explícita
  (`['gasto' => null]`).

- **Prohibido:** `DB::table`, `DB::raw`, `whereRaw`, `orderByRaw` y `withoutGlobalScopes`. Un `grep` lo verifica antes de cada commit.
- **Dinero.** Siempre como cadena con `bcmath`; para mostrarlo, `<x-dinero>` o `Dinero::formatear`.
- **CSP.** Nada de `style=""` ni `on*` en línea. Colores dinámicos con variables CSS en `<style nonce>`.
- **Transacciones.** No calcule bcrypt ni nada lento dentro de una transacción con bloqueos: la prueba de carga lo encontró.
- **`<x-fecha>`.** Sin espacios dentro de `<time>`.

### Infraestructura y herramientas

- **Worker.** Carga el código una sola vez: reinícielo después de cada cambio.
- **Docker Compose.** Siempre con `--env-file .env.docker`. En Git Bash, anteponga `MSYS_NO_PATHCONV=1` para rutas como `/scripts`.
- **MySQL con varias instancias de buffer pool** redondea su tamaño hacia arriba (1 536 → 2 048). Por eso va `--innodb-buffer-pool-instances=1`.
- **Nginx sin keepalive hacia PHP-FPM.** Con `fastcgi_keep_conn` se agotaban los procesos.
- **Nginx y las IP de PHP.** El upstream lleva `resolve`. Si se quita, recrear `app1` o `app2` sin recrear `web` da 502 en todo. Un k6 con todas las respuestas en "saturación" y cero pedidos es este síntoma.
- **Probar la infraestructura sin tocar nada más.**
  - Un proyecto aparte: `docker compose -p tutiprueba --env-file .env.docker -f docker-compose.yml -f docker-compose.carga.yml -f OVERRIDE.yml`.
  - En el `OVERRIDE.yml` del scratchpad, el puerto de `web` se cambia con `ports: !override ["8099:80"]`.
  - Los scripts de `scripts/` aceptan ese comando en `CHAPISHOPY_COMPOSE`.
  - Reconstruya la imagen antes: la vieja no trae las migraciones nuevas.
  - Al terminar, `down -v` con el mismo `-p`, y compruebe que no quedan contenedores, volúmenes ni red.
- **`public/hot` viejo** deja las páginas sin estilos: bórrelo si `npm run dev` no está corriendo.
- **En la VM:**
  - Los contenedores `app1` y `app2` corren `php artisan optimize` al arrancar, así que guardan la configuración en caché. Después de editar `.env.docker`, use `./scripts/desplegar.sh` o `$C up -d --force-recreate`: un `restart` **no** vuelve a leer el archivo.
  - Un `$C run --rm app1 …` no corre `optimize` y lee el entorno directo. Por eso `-e APP_ENV=demo` sirve para sembrar.
  - Para consultar MySQL sin escribir la contraseña: `$C exec -T mysql sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot $MYSQL_DATABASE -e "…"'`.
  - Para correr comandos largos por SSH desde aquí, mándelos a un registro (`> ~/despliegue-N.log`) y ejecútelos en segundo plano: un despliegue tarda varios minutos.
- **Git Bash convierte las rutas que empiezan con `/`**, también dentro de variables. Un `for p in /tienda/x; do curl "https://dominio$p"` se vuelve `C:/Program Files/Git/tienda/x`. Use `MSYS_NO_PATHCONV=1` o escriba la URL completa.
- **Windows:**
  - Escriba archivos con la herramienta de archivos. Python escribe CRLF y los heredocs pierden las barras invertidas de `App\...`.
  - Si necesita un script de Python, escríbalo a un archivo en el scratchpad.
  - `curl` en la consola manda las tildes como Latin-1. Codifíquelas en la URL (`L%C3%B3pez`).
- **Capturas.** Edge headless (`msedge --headless=new --screenshot`) tiene un viewport mínimo de 496 px.
  - Para capturar el panel sin tocar la base de desarrollo, una prueba desechable en el scratchpad guarda el HTML. Como `TestCase` usa `withoutVite()`, hay que insertar a mano el `<link>` del CSS compilado (`public/build/manifest.json`).
- **Fuentes de Vite.** `@fonts([...])` recibe los alias (`instrument-sans`), no el nombre de la familia; con el nombre lanza `ViteException` y la página da 500.
- **Barras invertidas en la terminal del asistente** (01/12/2026). En un heredoc de Bash, `\\` llega como `\`, así que un script de Python con `App\\Models` falla o escribe mal. Para reemplazos en PHP, escriba un JSON con la herramienta de archivos y aplíquelo con un script pequeño (`rep.py` en el scratchpad de esa sesión: `[[archivo, [[viejo, nuevo]]]]`, exige una sola coincidencia).
- **`php artisan tinker archivo.php`** se queda esperando la entrada. Use `tinker --execute="require base_path('storage/app/probe_x.php');"` y borre el archivo.
- **Probar JavaScript sin dependencias.** Edge headless con `--dump-dom` corre scripts en `file://`, pero **no** importa módulos desde `file://`: incruste el código en un `<script>` clásico. Dentro de un `<script>`, una cadena con `</script>` cierra la etiqueta: pártala (`'<' + '/script>'`).
- **Bloqueo global de doble envío** (`interfaz.js`). Escucha en el documento y bloquea los botones de todo POST. Un formulario que no debe bloquearse lleva `data-envio-libre` o `target`, y un botón con `formtarget` tampoco bloquea. Una prueba que espera un botón activo tras enviar debe tenerlo en cuenta.
- **Prueba de página de error.** Con `APP_DEBUG=true`, la página de depuración muestra el código de la prueba, y un `assertSee` puede pasar por eso. Ponga `config(['app.debug' => false])`.
- **Dos `->middleware()` en un grupo de rutas** (02/12/2026). En un `RouteRegistrar`
  (`Route::prefix(...)->middleware(A)->name(...)->middleware(B)`), el segundo **reemplaza** al
  primero: se pierde un candado o una policy sin aviso. Póngalos en una sola lista. En una ruta suelta
  (`Route::get(...)->middleware(A)->middleware(B)`) sí se suman, pero por claridad también van en lista.
- **Una tienda nueva de prueba en borrador tiene candados** (02/12/2026). Una prueba que entra al panel
  con una tienda `EstadoTienda::Borrador` sin datos ni categorías recibe redirecciones. Complete los
  pasos, use una tienda activa o marque el recorrido `terminado` en `tienda_configuraciones`.
- **`migrate:fresh` tumba el worker** que esté corriendo (borra sus tablas): vuelva a encenderlo.
- **`php artisan migrate --env=testing`** sin `.env.testing` migra la base de **desarrollo**, no la de
  pruebas (las pruebas migran solas con `RefreshDatabase`).
- **Comprar exige cuenta en las pruebas** (02/12/2026). `pagar()` de `CreaCheckout` pone la sesión del
  comprador del correo de los datos (lo crea verificado) y la quita después; `verCheckout()` abre el
  checkout igual. No use `actingAs($cliente, 'cliente')` para eso: cambia el guard por defecto y un
  `actingAs($usuario)` posterior entraría como comprador.
- **Un heredoc de Bash con barras invertidas** sigue comiéndoselas también en scripts de Python
  (`'\\'` llega como `'\'`). Para reemplazos en PHP use la herramienta de edición.
- **`cat > archivo` sin entrada** en la terminal del asistente se queda esperando para siempre. Escriba
  los scripts con la herramienta de archivos en el scratchpad y córralos con `python -I ruta`.
- **Edge headless con `--virtual-time-budget` y esperas fijas** (03/12/2026). El tiempo virtual corre
  más rápido que la decodificación real de una imagen (`createImageBitmap`), así que un
  `setTimeout(1000)` en la página de prueba vence antes de que el editor abra y la prueba «falla» sin
  error. Espere la condición (`while (!dialogo.open) await esperar(100)`) y lea el resultado con
  `--dump-dom` en un `<pre>` de la página. La ruta de Edge sale de
  `HKLM:\SOFTWARE\Microsoft\Windows\CurrentVersion\App Paths\msedge.exe`.
- **El PHP del host no tiene certificados raíz** (03/12/2026): toda petición HTTPS desde `php artisan`
  en esta máquina da `cURL error 60`. Para diagnosticar sin tocar `php.ini`, pase
  `Http::withOptions(['verify' => 'C:/Program Files/Git/usr/ssl/certs/ca-bundle.crt'])` en una
  sonda del scratchpad. Nunca imprima la llave: muestre solo su largo y si tiene espacios o comillas.
- **`php artisan test --parallel`** no funciona: falta `brianium/paratest` (no se instala sin
  preguntar). La suite completa tarda unos 6 minutos en serie.

## 10. Mapa de documentos

| Documento | Para qué |
| --- | --- |
| `CLAUDE.md` | Reglas del proyecto (manda sobre todo) |
| `docs/diseno-logico-v2.md` | Diseño y anexos de implementación por fase |
| `docs/flujo-de-la-aplicacion.md` | Lo que ve cada persona, pantalla por pantalla; anexo A (rutas) y anexo B (huecos y su estado) |
| `docs/manual-de-usuario.md` | Manual para comercios, compradores y plataforma |
| `docs/despliegue.md` | Guía paso a paso de Google Cloud, DuckDNS, Caddy, la operación, el respaldo (8.1) y la mudanza (8.2) |
| `scripts/desplegar.sh`, `scripts/respaldar.sh`, `scripts/restaurar.sh` | Desplegar, respaldar la base y restaurarla, en la VM |
| `docs/inspeccion-seguridad-2026-12-03.md` | Inspección de ciberseguridad del 03/12 y sus arreglos |
| `docs/prueba-de-carga.md` | Prueba k6: resultados, criterio de éxito en la VM y cómo repetirla |
| `docs/documento-final.md` | Documento de entrega del proyecto |
| `docs/plan-fase-6.md` | Plan histórico de la facturación FEL |
| `docs/traspaso.md` | Este documento: lo vigente |
| `docs/traspaso-historial.md` | Bitácora de las sesiones del 26/11 al 04/12 y los antecedentes |
| `C:\Users\<usuario>\respaldos-chapishopy\` | Copias de los respaldos de la VM en la laptop (fuera del repositorio) |
