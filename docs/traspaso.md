# Chapishopy (proyecto tienda-universal): traspaso de contexto

Documento para retomar el trabajo en un chat nuevo sin perder el rumbo. Actualizado al **04/12/2026**
(el usuario aprobó todas las sugerencias pendientes: ver «Para retomar (04/12/2026)»). Debajo quedan,
como antecedentes, los cierres del 03/12.

**Regla vigente desde el 03/12/2026:** todo se trabaja **en local** (commits locales) hasta que el
usuario dé la aplicación por pulida. Nada de push ni despliegue mientras tanto, y cuando llegue el
momento, cada push pide su propia frase de autorización. **Excepción aprobada el 04/12:** la
actualización de Laravel puede subir sola y antes que el resto, también con su frase (punto 3 de abajo).

**Para retomar (04/12/2026). Empiece aquí.** Donde choque con lo de abajo, manda esto.

1. **Estado del código.** `main` local está **57 commits por delante** del espejo (con los de traspaso y documentación) (`espejo/main` =
   `09cbcf0`, lo que corre la VM). Árbol limpio. Suite completa: **850 en verde** (04/12, antes del
   último commit; `DemostracionTest` se volvió a correr después: 9 en verde). Pint limpio.
2. **Hecho el 04/12** (el usuario: «has todo lo que me has dicho, creo que son las mejores
   decisiones»), un commit por cambio:

   | Commit | Qué |
   | --- | --- |
   | `17434db` | La prueba del evaluador (7.0 y guía de despliegue) usa `tecno-kukulcan`: `cafe-antigua` está suspendida en la VM |
   | `625734f` | `imagenes:huerfanas --confirmar` corre sola cada día a las 04:30 (las de más de 7 días). Ya no se decide a mano |
   | `9cebeb0` | Reloj fijo (`freezeTime`) en las dos pruebas que fallaban según el segundo |
   | `0d680b5` | **Aviso de contra entrega sin atender**: a los 3 días en PENDIENTE, la campanita avisa al equipo de su tienda, una vez por pedido (`pedidos:avisar-contra-entrega`, 14:00 UTC = 8:00 en Guatemala; `plataforma.dias_aviso_contra_entrega`). Sin correo, por decisión del usuario |
   | `0eb7082` | **Pestaña «Ficha» del editor**: hasta 3 garantías propias bajo el botón de compra (sin ninguna, las de siempre), información en pestañas, texto «Envíos y devoluciones» para todos los productos, y relacionados ocultables o con otro título. En la personalización de la vitrina, sin tablas nuevas. La vista previa del editor no la muestra (es la portada): se guarda y se abre un producto |
   | `c9e2202` | **Filtros por dato de producto** en la categoría (`f[campo]=valor`): salen de los datos llenados en productos visibles; uno que distingue a cada producto (número de parte) no aparece; valores inventados o de otra tienda no filtran |
   | `437c94b` | Demostración: **«Entrar como dueño» abre otra pestaña** (pedido del usuario el 04/12) |

   Además: borradas las ramas `arreglo-correos` y `respaldo-antes-de-limpiar-correo` (la del correo
   personal); copiado y verificado (`sha256sum -c`) el respaldo de la VM del 04/12 (base e imágenes)
   en `C:\Users\<usuario>\respaldos-chapishopy\`. **El anterior en la laptop era del 30/11**:
   recordarle al usuario la copia semanal (7.2).
3. **Actualización urgente de Laravel, lista para subir sola.** Rama local `seguridad-laravel-13-45`
   = `espejo/main` + `ed6821a` (solo `composer.lock`, Laravel 13.45.0, CVE-2026-142610). Suite
   completa sobre esa rama: **709 en verde**; `composer audit` limpio. Es avance rápido de lo que
   corre la VM. **Falta la frase del usuario**, por ejemplo: «autorizo hacer push al espejo y
   desplegar solo la actualización de Laravel». Pasos: `git push espejo seguridad-laravel-13-45:main`;
   en la VM, `scripts/respaldar.sh` y `./scripts/desplegar.sh`; comprobar `/up`. **No poner
   `REDIS_PASSWORD` antes de este despliegue**: esa versión no tiene Redis con contraseña y, con ella
   puesta, Laravel falla (comprobado en el ensayo). Después, en local, `git merge espejo/main` en
   `main` (sin conflictos: es el mismo cambio que `1271820`) antes del push completo.
4. **Ensayo de restauración y despliegue (04/12, en un Docker local desechable, proyecto `ensayo`,
   correo en modo registro, ya borrado con sus volúmenes):**
   - `scripts/restaurar.sh` con el respaldo real del 04/12 (variable `CHAPISHOPY_COMPOSE`) y las
     fotos: funcionó; inventario íntegro (116 variantes, 45 pedidos). Es el primer ensayo de
     restauración con datos de producción.
   - Luego los pasos de `desplegar.sh` con el código de `main`: corren las dos migraciones
     (`sesiones_acceso` y costo), `comprobantes:privatizar` mueve **0** (la VM no tiene
     comprobantes), `/up` 200, `icono-64.png` 200 en las tres vitrinas, programador con las tareas
     nuevas, `demo:aplicar-apariencia` bien, `imagenes:huerfanas` 0, contra entrega 0.
   - `tiendas:retirar --suspendidas --confirmar` retiró 9 y dejó solo las tres de ejemplo.
     **`huerto-atitlan` está en borrador, no suspendida**: el comando no la toma. En la VM,
     suspenderla antes desde la plataforma, con motivo.
   - Para probar en local con el Nginx de producción sin Caddy: montar `produccion.conf` y mandar
     `X-Forwarded-Proto: https` (sin eso, `ForzarHttps` responde 301).
5. **Pendiente de lo aprobado el 04/12 (sin empezar, no hay código):** el **encabezado transparente
   sobre la portada** (diseño pensado: el encabezado «De su color» con fondo transparente y letras
   blancas sobre una portada con foto de borde a borde, solo en el inicio, que toma su color al
   bajar; medir su alto con un script con nonce justo después del `<header>`) y **recortar en el
   editor las imágenes de las secciones** (sacar la geometría de `catalogo/ajuste-fotos.js` a un
   módulo común). Los dos piden revisarlos en el navegador.
6. **Sigue igual:** nada sube ni se despliega sin la frase del usuario (cada push la suya); la cuenta
   #1 sigue desactivada; apagar `PASARELA_SIMULADOR` al terminar la evaluación; siguen abiertas las
   decisiones del usuario sobre `CLAUDE.md` (Cloudinary), los `credenciales-*.txt` fuera de la
   carpeta, el `php.ini` local y `http.sslverify`; ideas ofrecidas sin respuesta: estilos de un
   clic, modo oscuro, tamaño de letra, carrusel, asistente, exportar el resumen contable.
7. **Qué revisar en local (nuevo del 04/12):** Editor → pestaña **Ficha** (garantías, pestañas,
   envíos, relacionados) y luego un producto en la vitrina; una categoría de una tienda de
   repuestos con datos llenos para ver los **filtros**; en la plataforma, «Entrar como dueño» desde
   el botón de demostración. Para ver los cambios de JavaScript, `npm run dev` o `npm run build`.
8. **Flujo completo de la aplicación (04/12, tarde): `docs/flujo-de-la-aplicacion.md`.** El usuario
   pidió «un flujo completo de la aplicación… para el dueño de la aplicación, los otros roles, quien
   visita la página y quien va a comprar», y que «no quede nada sin reflejar o sin proceso». La
   primera versión (`c9bb28f`) salió en parte del manual y **el usuario la rechazó**: «NO TE GUÍES
   DEL MANUAL, GUÍATE DE LO QUE HEMOS HECHO, DE LO QUE EXISTE EN LA APLICACIÓN, LO QUE REALMENTE VA
   A VER CADA PERSONA». Se rehízo (`02995c1`) leyendo las vistas: menús según el rol, títulos,
   botones, campos y mensajes literales, pantalla por pantalla, para la plataforma (superadmin,
   soporte, monitoreo), el comercio (dueño, administrador, empleado), el visitante y el comprador.
   Tiene además las tareas automáticas, los estados, un pedido de punta a punta visto por los cuatro,
   el **anexo A** (las 273 rutas, cada una asignada a su paso y a quién la usa; si se agregan rutas,
   regenerarlo) y el **anexo B** (diez huecos). `09a503a` corrigió el manual (seis pestañas del
   editor, Ficha, filtros, aviso de contra entrega).
   **Los diez huecos del anexo B esperan decisión del usuario; ninguno está corregido.** Se le
   ofrecieron tres caminos sin respuesta todavía: (a) los avisos que faltan y el botón de
   devolución, (b) todos, uno por commit, (c) solo corregir el texto del correo. Los huecos:
   1. el correo «Pedido entregado» promete pedir una devolución desde el pedido, y no hay botón;
   2. las quejas de compradores no avisan a la tienda (solo a soporte de la plataforma);
   3. el comprador no recibe correo cuando le responden la queja;
   4. ni cuando su pedido se cancela (por la tienda o vencido a 60 min / 48 h);
   5. ni cuando le rechazan el comprobante;
   6. el empleado no puede mover pedidos (decidir si es lo deseado);
   7. una tienda en borrador para siempre no tiene salida (`tiendas:retirar` solo toma suspendidas);
   8. el comprador no puede cerrar su cuenta;
   9. «Su plan vence pronto… Renuévelo» no tiene botón; cambiar de plan va por Soporte y el cobro es
      manual;
   10. una queja respondida por la tienda vuelve a «abierta».
   Hallazgo al leer las pantallas: desde la ficha de una tienda, la plataforma también puede
   **publicar** una tienda en borrador. Los diagramas Mermaid no se validaron dibujados (no hay
   validador en el proyecto y agregarlo sería una dependencia nueva).

**Antecedente: para retomar (cierre del 03/12/2026, noche).**

1. **Estado del código.** `main` local está **43 commits por delante** del espejo (`espejo/main` =
   `09cbcf0`, que es lo que corre la VM). Son: `bfc58ce` (íconos PNG en nginx, el push que quedó
   bloqueado), ocho de traspaso (este incluido), los ocho del pulido de la tarde (`2dfc727` a
   `8da3182`, tabla en 7.1, «Hecho el 03/12/2026 (tarde)»), `7adf868`, el **editor único**, los
   cinco de **personalizaciones** (`0582f0a` a `3955e4a`) más sus arreglos `332801f` y `f224ad4`
   (en 7.1, «Hecho el 03/12/2026 (noche)»), los cinco del cierre (`fcd8c29` a `782e2f9`) y los tres
   de costo y estadísticas de plataforma (`aeb1475`, `09b0afe`, `c3b839b`), en 7.1, «Cierre del
   03/12/2026», y los nueve de la **inspección de ciberseguridad** (`1271820`, `ecedf3f`, `3e7eddb`,
   `70ad5fe`, `c6bf8ca`, `614e38c`, `56699cf`, `1d83940` y el de este traspaso), en 7.1, «Inspección de
   ciberseguridad». Árbol de trabajo limpio. **Al desplegar corre una migración más:**
   `2026_12_17_000001_agregar_costo_a_variantes_y_pedido_items` (dos columnas nulas, sin datos).
   **La VM sigue con Laravel 13.43.0, que tiene la CVE-2026-142610 (alta), hasta el próximo
   despliegue**: es el argumento más fuerte para no esperar mucho. **No se sube nada** hasta que el usuario dé
   la aplicación por pulida (regla de arriba).
2. **Cuando el usuario autorice subir** (con su frase, que nombre qué se sube): suite completa,
   `composer audit`, `npm audit`, `scripts/respaldar.sh` en la VM, `git push espejo main`,
   `./scripts/desplegar.sh` (corre la migración nueva `2026_12_16_000001_create_sesiones_acceso_table`)
   y `$C restart web` por la configuración de nginx de `bfc58ce`. Comprobar `/up`, que
   `icono-64.png` responda 200 en las tres vitrinas y que el programador de tareas siga vivo (poda de
   `sesiones_acceso` a las 04:15). A `origin` (GitLab) **nunca** se sube nada.
   **Antes de `desplegar.sh`**, en `.env.docker` de la VM: `REDIS_PASSWORD=` con
   `openssl rand -hex 32` (Redis la exige desde `c6bf8ca`; el script se detiene si falta; se cierran
   las sesiones abiertas). El script ya mueve los comprobantes al volumen privado nuevo
   (`comprobantes:privatizar --confirmar`). Comprobar después que un comprobante viejo se vea en el
   panel y que `/storage/imagenes/tiendas/N/comprobantes/...` dé 404. Después, en la VM:
   - `php artisan demo:aplicar-apariencia` (logo nuevo de Tecno Kukulcán).
   - **Retirar las tiendas antiguas** (el usuario, 03/12: «las tiendas quítalas, pendiente al
     despliegue»): primero `php artisan tiendas:retirar --suspendidas`, que solo las muestra; se
     revisa la lista (deben ser las diez antiguas, ninguna de las tres de ejemplo) y luego
     `php artisan tiendas:retirar --suspendidas --confirmar --motivo="Tiendas de prueba antiguas"`.
     Si alguna antigua no estuviera suspendida, se suspende antes desde la plataforma, con motivo.
   - `php artisan imagenes:huerfanas`, solo para ver cuántas hay; borrarlas (`--confirmar`) se
     decide con el usuario.
   - **Cuenta #1 de superadministrador: sigue desactivada** (decisión del usuario, 03/12/2026 por la
     noche). No se reactiva.
3. **Encender lo local** (sección 3): Docker Desktop y `bal_prestamo_mysql`, `php artisan serve`,
   `npm run dev` y `php artisan queue:work`. `migrate:status` no tiene pendientes: `sesiones_acceso`
   ya está aplicada en la base de desarrollo.
4. **Lo que el usuario va a revisar en local** (se le entregó esta lista):
   - **Seguridad**: entrar desde dos navegadores y cerrar uno desde el otro.
   - **Editor de la tienda**: texturas, bordes, Cifras, Pasos y Banda de llamada a la acción; los
     seis estilos de portada; en una página con secciones, **Diseños listos** (Sobre nosotros, Cómo
     comprar, Promoción, Contacto).
   - **`/plataforma/ingresar` → ¿Olvidó su contraseña?** (en local el correo va al registro).
   - **Ocultar menú**, también entrando como soporte a una tienda.
   - La campanita con un aviso nuevo (desplegable y aviso emergente).
   - **Editor único** (de la noche, todavía no se le ha entregado esta lista): en **Vitrina → Editor
     de la tienda**, las pestañas Estilo, Logo, Menú y Pie y redes; cambiar colores, subir un logo,
     armar el menú y ver todo en la vista previa antes de **Guardar y aplicar cambios**; Deshacer y
     Rehacer sobre cualquier pestaña; el punto naranja de «cambios sin guardar». **Apariencia** y
     **Menú de la tienda** ya no están en el menú lateral: su dirección lleva a la pestaña.
   - **Personalizaciones** (de la noche, tras su «quiero que haya mejores personalizaciones»): en
     **Logo**, «Quitar el fondo» con el logo de Armería El Quetzal (se probó con el archivo real y
     queda limpio), forma, placa, contorno y su color; el **encabezado** (claro, de su color o logo
     al centro, fijo o no, nombre junto al logo) y el **anuncio** con tres mensajes y su color. En
     **Estilo**, las tres tipografías nuevas, títulos del color de la tienda, grosor y fondo de los
     íconos, y **botones y tarjetas**.
   - **Del cierre** (todavía no se le ha entregado esta lista): **Estadísticas** en el menú lateral
     (dueño y administrador; cambiar de periodo, pasar el puntero por las barras, «Ver como tabla»);
     en **Pie y redes**, «Síganos» flotante (necesita alguna red registrada); el **logo nuevo de Tecno
     Kukulcán** en su vitrina, con placa blanca sobre el encabezado azul.
   Él dice qué falla y se corrige en local.
5. **Avisos que se le dieron y pueden volver como pedido:** las secciones nuevas son avanzadas (el
   plan Gratis no las muestra); el ícono de pestaña de Chapishopy sigue siendo el quetzal solo, no la
   canasta; la portada de Moda La Ceiba repite el logo porque su foto ya lo trae (se desmarca «Mostrar
   el logo»).
6. **Lo siguiente, si el usuario no trae otra cosa** (preguntar con opciones antes de empezar):
   - ~~**Editor único, segunda etapa**~~ **Hecho el 03/12 por la noche** (`7adf868`).
   - ~~Botón flotante de redes, estadísticas del dueño, tiendas antiguas, logo de Tecno Kukulcán,
     imágenes huérfanas~~ **Hechos al cierre del 03/12** (7.1, «Cierre del 03/12/2026»). La cuenta
     #1 se queda desactivada (decisión del usuario).
   - ~~Inspección de ciberseguridad~~ **Hecha el 03/12** (`docs/inspeccion-seguridad-2026-12-03.md`),
     con sus arreglos y la prueba dinámica contra la VM (el usuario autorizó todo). Quedan:
     **apagar `PASARELA_SIMULADOR` al terminar la evaluación** (paso en el informe, hallazgo 3) y,
     a elección del usuario, sacar los `credenciales-*.txt` de la carpeta del proyecto.
   - **Ideas que esperan respuesta del usuario** (se le ofrecieron): estilos completos de un clic
     (la recomendada), modo oscuro, tamaño de letra, carrusel en la portada, asistente de
     configuración; exportar el resumen contable.
7. **Cómo se trabaja** (memorias del usuario y CLAUDE.md): preguntar lo ambiguo con opciones; la
   prueba primero y fallando; un commit por cambio con Pint; tablas, dependencias y cambios de
   seguridad se preguntan antes; las credenciales (`credenciales-desarrollo.txt`,
   `credenciales-internet.txt`) no se leen ni se copian al chat; el usuario escribe las contraseñas
   él mismo; cada push y despliegue pide su propia autorización. La suite completa tarda más de seis
   minutos: correrla en segundo plano y no usar la base de pruebas a la vez.

**Antecedentes del 03/12/2026 (mañana y mediodía).** Lo que sigue se escribió antes del pulido de la
tarde; donde choque con los puntos de arriba, mandan los de arriba.

0. **Lo primero en la sesión siguiente** (el usuario: «déjalo para la próxima sesión»):
   - **Cuenta vieja de superadministrador (#1, la del correo del usuario).** El usuario perdió su
     contraseña; dice que **sí tiene sus códigos de recuperación**, pero «no le da opción de
     ingresar». Es lo esperado: los códigos reemplazan al **doble factor**, no a la contraseña.
     **Desde el 03/12/2026 (tarde, `1acfa22`, solo en local)** la plataforma sí tiene «¿Olvidó su
     contraseña?» por correo, a pedido del usuario: cuando se despliegue, la cuenta #1 se recupera
     reactivándola y pidiendo el enlace a su correo (después pide el doble factor de siempre). Hoy quedó
     **desactivada** (`activo=0`, con `ServicioEquipoPlataforma::cambiarEstado`, hecho por #2). No se
     puede borrar: `impersonaciones.administrador_id` es `restrictOnDelete` y la bitácora la cita.
     **Para recuperarla:** el usuario entra con la cuenta nueva, va a **Equipo**, la **reactiva** y
     usa **Restablecer contraseña** (elige él la contraseña; eso también reinicia el doble factor, así
     que los códigos viejos ya no hacen falta). Preguntarle antes si la quiere de vuelta o si basta
     con la nueva.
   - **Ícono de pestaña en internet: falta el push** de `bfc58ce` (nginx servía solo `.webp`; el
     ícono PNG da 404). El control de permisos bloqueó dos veces el push con una autorización
     genérica: pedir al usuario la frase exacta «autorizo hacer push al espejo y desplegar el arreglo
     del ícono». Luego `git push espejo main`, `./scripts/desplegar.sh` y `$C restart web` en la VM,
     y comprobar con curl que `icono-64.png` responde 200 en las tres vitrinas.
   - **Logo de Tecno Kukulcán:** en local sigue siendo el de Chapishopy (la portada es el dragón). Si
     el usuario lo cambia en local, `php artisan demo:guardar-apariencia`, commit, push con
     autorización, despliegue y `demo:aplicar-apariencia` en la VM.
   - **Credenciales de internet:** archivo nuevo **`credenciales-internet.txt`** en la raíz (excluido
     en `.git/info/exclude`), pedido por el usuario «solo las tres tiendas y el admin global, con
     instrucciones». Tiene: superadministrador nuevo `superadmin@chapishopy.duckdns.org` (#2, sin
     usar al cierre), los dueños `dueno@{slug}.test` de las tres tiendas con contraseña **temporal**
     (al entrar piden cambiarla y activar el doble factor) y cómo probar como comprador registrándose
     en la vitrina. Las contraseñas se generaron y escribieron sin mostrarse; **no se leen ni se
     copian al chat**. Lo de internet que se había agregado a `credenciales-desarrollo.txt` se quitó.
   - Cuidados que se le explicaron: el doble factor queda en un teléfono (una persona por cuenta; los
     demás entran por impersonación); la cuenta de superadministrador no se reparte; los dueños `.test`
     no reciben correo, así que su contraseña solo se rescata desde la plataforma.

1. **Desplegado el 03/12/2026 por la tarde** (el usuario: «quiero que lo despliegues»). La VM corre
   `d103161`: todo lo pulido del 30/11 al 03/12, el arreglo de correos `.test` incluido, y las 10
   migraciones aplicadas. Pasos: 702 pruebas en verde, `composer audit` y `npm audit` limpios,
   `scripts/respaldar.sh` (respaldo `chapishopy-20261203-160201.sql.gz`), `desplegar.sh`, `/up` en 200
   y registros sin errores.
   - **Antes del push se reescribió el historial local** (con autorización del usuario): un commit del
     02/12 dejaba en el traspaso un segundo correo personal del usuario que nunca estuvo en el espejo
     público. Se cambió por «su segundo correo» en los 96 commits sin subir y se actualizaron los
     números de commit citados aquí. La versión anterior queda en la rama local
     `respaldo-antes-de-limpiar-correo`, que **nunca se sube** (lleva el correo).
   - El espejo ya tenía `cb6d668` (el arreglo de correos, de la rama `arreglo-correos`); se unió con
     un merge sin cambios de código. La rama `arreglo-correos` ya no hace falta.
   - **Tiendas de ejemplo en internet:** `demo:cargar --mostrar` cargó Armería El Quetzal, Moda La
     Ceiba y Tecno Kukulcán con fotos y las dejó en el directorio (`/tienda/{slug}`). En la armería,
     Armas y Municiones quedaron «solo vitrina» (7 de 19 productos). **Siguen también las diez
     antiguas** (Café Antigua y las demás): ocultarlas o dejarlas lo decide el usuario.
   - **Acceso a la plataforma:** el usuario dice que perdió credenciales. El SSH funciona desde esta
     máquina. Si lo perdido es la cuenta de superadministrador, se crea otra con
     `plataforma:crear-administrador` en la VM; la contraseña la escribe él en la terminal.
   El `worker` se reinicia cada hora por «Maximum run time exceeded» (salida 0): es lo esperado.
1b. **Segundo pedido del 03/12 (tarde): «que se vean como las tengo acá»** (logo, portada, estilo),
   **el logo como favicon**, **bajar las demás tiendas** y **«no deja cambiar el logo, vuelve el
   anterior»**. Hecho en local, con 709 pruebas en verde:
   - **Editor de logo** (`4718014`): con «Ajustar el logo actual» el botón Guardar quedaba apagado, y
     tras «Cancelar» quedaba encendido sin logo que subir. Comprobado en Edge sin ventana por CDP, sin
     guardar nada. En local, el logo de Tecno Kukulcán es todavía el de Chapishopy (su portada es el
     dragón): es probable que sea el que no pudo cambiar.
   - **Favicon** (`9537d9a`): la vitrina usa el logo de la tienda como ícono (64 px transparente y
     180 px sobre blanco, cuadrado para no deformarlo), generado la primera vez y guardado junto al logo.
   - **Apariencia en el repositorio**: `demo:guardar-apariencia` (local) escribe
     `database/demo/apariencia/{slug}/` (JSON, `logo.webp`, `bloque-N.webp`) y
     `demo:aplicar-apariencia` (servidor) lo aplica. Categorías, productos y páginas van por nombre. La
     carga de demostración también la aplica. Ya se guardó la de las tres tiendas.
   - **En el servidor ya se hizo:** las 8 tiendas antiguas activas quedaron **suspendidas** con motivo
     (no se borró nada). Activas: solo las tres de ejemplo.
   - **Desplegado** con autorización del usuario (`09cbcf0`) y `demo:aplicar-apariencia` corrido en la
     VM: las tres vitrinas tienen logo, portada, colores y estilo de local (verificado con curl).
   - **Ícono de pestaña en internet: falta un push.** Nginx solo servía `.webp` desde el volumen y el
     ícono PNG daba 404. Arreglado en `bfc58ce` (solo `icono-64`/`icono-180`, `nginx -t` correcto),
     **sin subir**: el control de permisos bloqueó ese segundo push. Pasos: `git push espejo main`,
     `./scripts/desplegar.sh` en la VM y `$C restart web` (la configuración se monta desde el repo).
   - **Credenciales en internet** (pedido del usuario): a los dueños de las tres tiendas se les puso
     una contraseña **temporal** con el rescate de soporte (`restablecerPorSoporte`: al entrar pide
     cambiarla y activar el doble factor; queda en la bitácora). Se generaron y se anotaron al final de
     `credenciales-desarrollo.txt` sin mostrarlas. La cuenta de plataforma del usuario no se tocó.
   - Diferencias que **no** se llevan (no son de apariencia): en local «Teléfono Android 128 GB» de
     Tecno está sin publicar y la armería tiene la marca «CZ CHECO» sin productos.
2. **Encender lo local** (sección 3): Docker Desktop y `bal_prestamo_mysql`, `php artisan migrate:status`
   sin pendientes (todas las migraciones, incluida `sesiones_acceso` del 03/12, están aplicadas en la base de desarrollo),
   y luego `php artisan serve`, `npm run dev` y `php artisan queue:work`.
3. **Lo que el usuario va a probar** está en 7.1, «Qué revisar en local»: los puntos 15 a 23 de la
   sesión anterior y los **24 a 35** de esta (logo, menú del teléfono, NIT, campañas, rol propio,
   registro por pasos, diálogos, rescate de contraseña, campanita, demostración y finanzas). Él dice
   qué falla y se corrige en local.
4. **Lo siguiente, en este orden** (todo lo de 03/12 está en 7.1, «Hecho el 03/12/2026»):
   - **Editor único, segunda etapa** (el usuario eligió «Un solo editor»; la primera etapa está hecha):
     llevar **Estilo** (Apariencia), **Logo y encabezado** y **Menú de la tienda** como pestañas dentro
     del editor de la tienda, con la vista previa al lado y **un solo botón «Guardar y aplicar
     cambios»**; Deshacer y Rehacer valen para todo. Plan en 7.1, pedido 7.
   - ~~**Imágenes de categoría**~~ **Hecho el 03/12** (`f02d724`, `0613053`, `708b227`).
   - Pendientes de antes: **botón flotante de redes**, **estadísticas del dueño de cada tienda**
     (inventario en unidades y en dinero, ventas, contable). Empiezan preguntando con opciones. **«Las
     imágenes no están cargadas»** quedó resuelto para las tiendas de ejemplo (fotos reales); falta
     preguntar al usuario si veía otra cosa (una foto subida a mano).
5. **Fotos de la demostración: resuelto el 03/12.** La llave del usuario era de **Pixabay** (números,
   guion, letras y números), no de Pexels. Se cambió su nombre en `.env` a `PIXABAY_API_KEY` (sin
   leerla ni mostrarla), se configuraron los certificados en el `php.ini` del host (con copia
   `php.ini.antes-certificados-2026-12-03` al lado), `demo:fotos` bajó 43 fotos revisadas una por una
   y `demo:aplicar-fotos` las puso en las tres tiendas locales sin volver a sembrar.
6. **Decisiones que esperan al usuario:** qué hacer con las diez tiendas antiguas de la VM (Café
   Antigua y las demás), ahora que las tres de ejemplo ya están en internet.
7. **Datos locales al cierre:** Armería El Quetzal (Gratis), Moda La Ceiba (Emprendedor) y Tecno
   Kukulcán (Comercio), con `dueno@{slug}.test`, `empleado@{slug}.test` y `comprador@{slug}.test`
   (contraseña de la sección 3). Son las mismas tres que carga el botón de demostración, así que en
   local **Finanzas → Balance** muestra la proyección en cero: excluye las tiendas de demostración a
   propósito. Sin gastos ni cobros registrados.

**Dónde estamos:**

- La aplicación **está en internet**: <https://chapishopy.duckdns.org>, en una VM de Google Cloud, con
  HTTPS, datos de demostración, respaldo diario y la cuenta de plataforma del usuario con doble factor.
- Las fases 0 a 9 están cerradas. A la fase 10 solo le falta **la prueba del evaluador** desde un
  teléfono, que hace el usuario (7.0).
- **El usuario no da el proyecto por terminado.** Al recorrerla en internet dijo: «prácticamente la
  aplicación no sirve». Lo que se averiguó está en 7.1. El trabajo que sigue es **pulirla**.
- **Forma de trabajo decidida (30/11/2026): primero en local, después en internet.** El usuario prueba
  en `http://localhost:8000` y dice qué falla. Se corrige en local, él lo aprueba y solo entonces se
  sube y se despliega, con su autorización (sección 6, «Cómo llega un cambio al servidor»).
- **Credenciales:** `credenciales-desarrollo.txt` (local y lo antiguo del servidor) y
  `credenciales-internet.txt` (lo vigente del servidor, desde el 03/12), ambos en la raíz y fuera de
  Git. **No los lea en voz alta ni los copie en el chat.**
- **Pulido subido y desplegado el 03/12/2026** (punto 1): el espejo y la VM quedaron en `d103161` y
  después en `09cbcf0` (apariencia de las tiendas de ejemplo). Lo de la tarde está solo en local. Lo
  que trae, por día:
  - 03/12: **editor de logo** (recortar márgenes, acercar, mover, girar, PNG con transparencia,
    vista previa y tamaño chico, mediano o grande), **fotos reales de Pixabay** en las tiendas de
    ejemplo, **«Nuestras ubicaciones»** (todas las tiendas físicas en un mapa) y en el editor
    **«Guardar y aplicar cambios»** con **Rehacer**. Detalle en 7.1, «Hecho el 03/12/2026».
  - 02/12 (segunda sesión): logo del quetzal, menú de teléfono en las tres plantillas, **consultor de
    NIT**, **campañas por correo**, nadie cambia su propio rol, **registro por pasos**, **diálogos
    propios** al estilo SweetAlert, **rescate de contraseña** por el superadministrador,
    **campanita de avisos**, **botón de demostración** y **finanzas de la plataforma** con
    diagnóstico de ofertas. Detalle en 7.1, «Hecho el 02/12/2026 (segunda sesión)».
  - 02/12 (cierre): armas y municiones **solo en vitrina**: se muestran con precio y dónde
    conseguirlas, sin venderse en línea ni publicar existencias. Antes se hizo un apartado con reserva
    y el usuario prefirió la vitrina: se deshizo con `git revert`. Detalle en 7.1, «Hecho el
    02/12/2026 (solo vitrina)».
  - 02/12 (noche): las tiendas de ejemplo pasaron a ser **Armería El Quetzal, Moda La Ceiba y Tecno
    Kukulcán**, con subcategorías; tipo de tienda **Armería**; **ubicación por mapa** (OpenStreetMap)
    para la tienda y el comprador; **menú desplegable** con subcategorías; **quitar una categoría**
    elegida por error en el recorrido. Detalle en 7.1, «Hecho el 02/12/2026 (noche)».
  - 02/12 (tarde): **comprar exige cuenta** y el pedido queda en «Mi cuenta» del comprador, el
    registro entra de una vez, **stock visible** en la ficha, filtro de **promociones** en Clientes,
    recorrido de inicio **sin botones repetidos** y **las tres tiendas con 12 productos** cada una.
    Detalle en 7.1, «Hecho el 02/12/2026 (tarde)». **La base local se volvió a sembrar** (ver abajo).
  - 02/12: **el panel se desbloquea en orden** mientras la tienda se pone en marcha, el recorrido es
    **obligatorio** y avisa «Se guardó», y el **enlace de la tienda** sale del nombre (cambiarlo es
    de los planes de pago). Detalle en 7.1, «Hecho el 02/12/2026». Una migración nueva
    (`2026_12_09_000001`, solo datos), ya aplicada en la base de desarrollo.
  - 30/11: **editor de la tienda** y **vitrina por secciones** (7.1, «Hecho en el pulido»).
  - 01/12: **recorrido de inicio** (asistente de nueve pasos), datos de producto por tipo de tienda,
    categoría antes que producto, **logística del pedido** (contra entrega cobrada al entregar,
    entrega fallida, retiro con código, hoja imprimible), menú editable, páginas secundarias con
    secciones, editor de texto visual con vista previa, memoria al volver, bloqueo de doble envío,
    portada centrada y más baja, tamaño de tarjetas y fotos que ya llegan (7.1, «Hecho el
    01/12/2026»). Dos migraciones nuevas, ya aplicadas en la base de desarrollo.
- **Visto solo con pruebas automáticas, nunca en el navegador con sesión iniciada:** el recorrido
  de inicio (también sin botones repetidos y con la ✕ de categorías), el editor de texto visual, la
  hoja de pedido impresa, las pantallas de logística, el filtro de promociones en Clientes, la
  casilla «Solo vitrina» y los mapas para marcar un punto (Mi tienda, puntos de retiro, checkout y
  direcciones). Sí se vieron en el navegador, sin sesión: la ficha con stock, el ingreso, el menú
  desplegable, el mapa del pie y la ficha «solo vitrina».
  Las capturas o el recorrido en vivo son lo primero si el usuario reporta algo raro ahí.
- **Lo que dijo el usuario al cerrar el 01/12/2026:** «aún no he revisado todo, por ahora forma
  local». Es decir: **no** se sube ni se despliega nada. Lo siguiente es que él revise en local con
  la lista de 7.1, «Qué revisar en local», y diga qué falla.
- **El 02/12/2026 empezó a revisar en local:** registró su propia tienda, **GiosGios** (`giosgios`,
  plan Gratis, borrador, tipo Alimentos, doble factor activo, con su correo de Gmail). De ahí salieron
  los pedidos del 02/12. Al cerrar pidió: «deja el traspaso para el próximo chat». No autorizó push ni
  despliegue.
- **El 02/12/2026 por la tarde** pidió llenar las tres tiendas, que el comprador tenga perfil con su
  historial (comprar con cuenta), correo para promociones, stock visible, reiniciar lo de su correo y
  revisar los botones duplicados del recorrido. Eligió **volver a sembrar toda la base local**: se
  borraron **GiosGios** y **Panadería Bal** (de su segundo correo) y los pedidos de prueba. Hay
  respaldo previo en `C:\Users\<usuario>\respaldos-chapishopy\local-tienda_universal-2026-12-02-antes-de-sembrar.sql`.
  Su correo quedó libre para registrarse de nuevo y repetir el recorrido de inicio. No autorizó push
  ni despliegue.
- **El 02/12/2026 por la noche** pasó apuntes rápidos (mapa, subcategorías, armería, ropa, tecnología,
  deseleccionar categorías, menú desplegable) y pidió que se le preguntara lo dudoso; se hizo. Luego
  pidió armas y municiones: primero para apartar y al final **solo en vitrina** (el apartado se revirtió).
  Al cerrar: «prepara el traspaso para la próxima sesión». **No autorizó push ni despliegue.**
- **Consultor de NIT:** el usuario lo aprobó en la segunda sesión del 02/12 y está hecho, con la
  versión simulada (7.1, idea 11). El nombre real lo dará el certificador FEL que se contrate.
- **Al cerrar la segunda sesión dijo:** «estoy revisando todo, entonces me dices cuando vuelva a
  revisar». Se le entregó la lista de 7.1, puntos 24 a 35. **No autorizó push ni despliegue.**
- **Pendiente del usuario en su equipo:** subir en su `php.ini` los límites de fotos
  (`upload_max_filesize = 8M`, `post_max_size = 32M`) y reiniciar `php artisan serve`. Sin eso,
  las fotos de más de 2 MB no llegan en local (sección 3).
- **Decisión pendiente del usuario:** actualizar en `CLAUDE.md` la regla «Van a Cloudinary, nunca al
  disco de la aplicación». Las fotos ya van al volumen compartido `imagenes`, y el asistente no
  tiene permiso para editar esa regla.

## 0. Mensaje para abrir el chat nuevo

Copie y pegue esto como primer mensaje:

> Retomamos el proyecto Chapishopy (nombre técnico Tienda Universal) en `C:\dev\tienda-universal`.
> Antes de hacer nada, lea en este orden: `CLAUDE.md`, `docs/traspaso.md` (empiece por «Para retomar
> (04/12/2026)») y los anexos al final de `docs/diseno-logico-v2.md`. La aplicación está publicada en
> https://chapishopy.duckdns.org, pero no la doy por terminada: la seguimos puliendo **en local**
> (http://localhost:8000) y nada sube a internet hasta que yo lo diga. Encienda lo local (sección 3).
> Lo primero: recuérdeme que la actualización de seguridad de Laravel está lista para subir sola
> (punto 3) y que espera mi frase de autorización. Después siga con lo pendiente del 04/12 (punto 5:
> encabezado transparente sobre la portada y recorte de las imágenes de las secciones), preguntándome
> con opciones lo que tenga duda, y con lo que yo le pase al revisar en local (punto 7). Pregúnteme
> también qué hacer con los diez huecos del flujo de la aplicación (punto 8,
> `docs/flujo-de-la-aplicacion.md`, anexo B). Pruebas
> primero, un commit por cambio, nada de push ni de cambios en el servidor sin mi autorización, y al
> final deme el reporte.

---

## 1. Resumen

- **Qué es.** SaaS multi-tenant de comercio electrónico para Guatemala: un solo Laravel donde cada comercio tiene catálogo, inventario, pedidos, cobros y factura electrónica, aislado de los demás por `tienda_id`.
- **Marca.** **Chapishopy**, con el lema «Tu tienda en línea, hecha en Guatemala» (30/11/2026). Antes fue TUTI y Tienda Universal: donde el resto del documento diga TUTI, léase Chapishopy. Los nombres técnicos se conservan a propósito: la carpeta `C:\dev\tienda-universal`, el remoto de GitLab y las bases `tienda_universal` y `tienda_universal_pruebas`. Nadie los ve, y renombrarlos obliga a mover datos sin ganar nada. `MarcaPlataformaTest` falla si la marca anterior reaparece en el código.
- **Pruebas.** **657 en verde** (02/12/2026, segunda sesión). Antes, 599 (02/12/2026, cierre; el apartado y sus 12 pruebas se retiraron), 593 (02/12, noche), 585 (02/12, tarde), 575 (02/12, mañana), 562 (01/12/2026) y 505 (30/11/2026, noche). `InicioSesionTest::test_tras_cinco_intentos_fallidos_se_bloquea` puede fallar si el segundo cambia a mitad de la prueba (espera «60 segundos» y ve «59»): corre bien sola. Pint limpio. `composer audit` y `npm audit` sin hallazgos el 02/12/2026 (con Leaflet 1.9.4): repítalos antes de la próxima entrega.
  `CheckoutTest::test_el_doble_envio_con_la_misma_llave_no_duplica_el_pedido` puede fallar si el segundo cambia entre dos peticiones (compara dos enlaces firmados): corre bien sola.
- **Lo hecho el 01/12/2026:** 23 commits de pulido, todos en local. Tabla completa en 7.1, «Hecho el
  01/12/2026», y detalle técnico en los últimos anexos de `docs/diseno-logico-v2.md`. El usuario los
  pidió y aprobó uno a uno; las decisiones están en la sección 8 (23 a 30).
- **Lo hecho el 30/11/2026**, en orden:
  1. Cambio de marca a Chapishopy.
  2. La VM preparada: firewall revisado sin cambios, swap y Docker.
  3. Una **corrección de seguridad**: los datos de demostración ya no usan la contraseña pública fuera de desarrollo ni crean la cuenta de plataforma (`DatosDemostracionTest`).
  4. El push al espejo público de GitHub.
  5. El despliegue, la demostración, el respaldo diario y la cuenta de plataforma del usuario.
- **Lo que sigue.**
  - Que el usuario **revise en local** lo del 30/11 al 02/12 (7.1, «Qué revisar en local», veintitrés
    puntos) y diga qué falla. Se corrige en local, con pruebas, un commit por cambio.
  - Cuando él lo apruebe, **el push y el despliegue, cada uno con su autorización**. Es **urgente
    antes del 4/12**: ese día la VM empezaría a mandar avisos de suscripción a direcciones `.test`,
    y el arreglo ya está hecho en local (7.1, punto 5). **Se le recordó el 02/12** y no autorizó
    nada todavía: si el chat nuevo es el 3/12 o antes, recuérdeselo de primero; puede autorizar
    solo ese arreglo. Al desplegar todo corren diez migraciones nuevas (`2026_12_08_000001`,
    `2026_12_08_000002`, `2026_12_09_000001`, `2026_12_10_000001`, `2026_12_12_000001`,
    `2026_12_13_000001`, `2026_12_14_000001`, `2026_12_14_000002`, `2026_12_14_000003` y
    `2026_12_15_000001`) y se
    instala Leaflet (`npm ci` dentro de la construcción de la imagen); haga un respaldo antes
    (`scripts/respaldar.sh`). Antes del push, la revisión de secretos de todo el historial (sección 6).
  - **Ojo al desplegar:** desde el 02/12 **comprar exige cuenta**. En la VM, los compradores
    invitados que ya existen reclaman su cuenta con el enlace; la prueba del evaluador (7.0) ahora
    pasa por crear la cuenta en el checkout.
  - La prueba del evaluador, que hace el usuario (7.0).
  - El **pulido** (7.1), con las ideas para seguir del editor.
  - La operación del servidor (7.2), con la mudanza antes del **1/3/2027**.

**Lea antes de escribir código:**

1. `CLAUDE.md` (raíz): once reglas inviolables, capas, filtros de seguridad, fases. Manda sobre todo lo demás.
2. `docs/diseno-logico-v2.md`: el diseño (34 tablas, flujos; el 01/12/2026 se sumaron `campos_producto` y `producto_especificaciones`). **Sus anexos al final** registran, fase por fase, dónde el código difiere del texto y por qué.
3. Este documento.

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
| PHP del host | `C:\Users\<usuario>\AppData\Local\Microsoft\WinGet\Packages\PHP.PHP.8.4_Microsoft.Winget.Source_8wekyb3d8bbwe\php.ini`. Trae `upload_max_filesize = 2M` y `post_max_size = 8M`: el usuario debe subirlos a `8M` y `32M` (la aplicación acepta 6 fotos de 5 MB). En Docker ya están en 6M y 32M |
| Vite | Si `npm run dev` corre, `public/hot` apunta a él. Si se apaga, borre `public/hot`; `npm run build` se corrió el 01/12 |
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
última vez el 01/12/2026, con todo lo de ese día. Cambiar un `.js` o una clase de Tailwind sin
`npm run dev` encendido obliga a volver a compilar.

**Al empezar una sesión nueva**, compruebe en este orden (un comando por mensaje si se lo pide al
usuario): Docker Desktop y `bal_prestamo_mysql` encendidos, `php artisan migrate:status` sin
pendientes, y luego el servidor, el worker y Vite. Lo que encendió una sesión anterior del
asistente ya está apagado.

**Comandos frecuentes:**

```bash
php artisan test                      # 575 pruebas; tarda unos 4 minutos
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
| Cuentas | Plataforma (03/12): **#2 `superadmin@chapishopy.duckdns.org`**, la vigente; #1, la del usuario, **desactivada** porque perdió la contraseña (punto 0). Tiendas de ejemplo: ver `credenciales-internet.txt`. Antes: Demostración: `dueno@<slug>.test` y `empleado@<slug>.test` con la `DEMO_CONTRASENA` que eligió el usuario. **No existe `admin@chapishopy.test` en la VM** |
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

### 5.3 Último tramo (26/11/2026)

**Redimensionado para la VM de 2 OCPU y 12 GB.** Los valores están en `docker-compose.yml`, `docker/php/www.conf` y `docker/php/php.ini`. La justificación de cada uno está en `docs/despliegue.md`, sección 2.1.

> Este reparto se hizo para Oracle y **se conserva sin recortar** en la VM de Google Cloud de 8 GB
> (decisión del usuario, 29/11/2026). Ver la sección 7.1.

| Servicio | Memoria | CPU | Valor clave |
| --- | ---: | ---: | --- |
| mysql | 2 560 MiB | 1.5 | Buffer pool de 1 536 MiB en **una** instancia; `performance_schema` apagado; `max_connections` 100 |
| app1 / app2 | 1 024 MiB c/u | 1.0 | `pm.max_children` 8, `pm.max_requests` 300, opcache 128 MiB |
| worker | 512 MiB | 0.75 | `--memory=200` |
| scheduler | 384 MiB | 0.5 | — |
| redis | 512 MiB | 0.5 | `maxmemory` 256 MiB con `volatile-lru` |
| caddy | 256 MiB | 0.5 | — |
| web (Nginx) | 128 MiB | 0.5 | — |
| **Total** | **6 400 MiB** | | Quedan 5 888 MiB para el sistema, Docker, la caché de disco y la construcción de imágenes |

Además:

- **Imágenes arm64.** Todas las imágenes tienen variante oficial `linux/arm64`, verificado en Docker Hub.
- **iptables de Oracle.** `docs/despliegue.md`, sección 2, paso 4:
  - Calcula la posición del `REJECT` e inserta las reglas antes.
  - Las guarda **antes** de instalar Docker.
  - `scripts/desplegar.sh` avisa si faltan.
- **Prueba de carga.** Su único umbral es `errores_aplicacion = 0`. El criterio de éxito tiene 4 condiciones y está en `docs/prueba-de-carga.md`. Se comprobó en local con los topes aplicados: 1 187 pedidos, edición limitada 50 de 50, cero errores.
- **Marca** (hoy Chapishopy; ver la nota del 30/11 al inicio).
  - Sale de `APP_NAME="Chapishopy"` y de `config('plataforma.lema')` (`PLATAFORMA_LEMA`, cuyo valor por defecto es "Tu tienda en línea, hecha en Guatemala"). Ninguna vista lleva el nombre escrito, y `MarcaPlataformaTest` lo vigila.
  - El prefijo de la cookie de sesión, de la caché y de Redis se deriva de `APP_NAME` y pasó a `chapishopy-`. Cambiar el nombre después de abrir al público cierra las sesiones y deja huérfanos los trabajos en cola.

### 5.4 Personalización de la vitrina (27/11/2026)

El usuario pidió una vitrina "bonita pero no cansada para la vista" y que el comercio pueda personalizarla a fondo. Detalle técnico en el último anexo del diseño; uso en el manual (sección "Vitrina").

- **Sin cambios al modelo de datos.** Todo va como JSON en `tienda_configuraciones`, clave `vitrina_personalizacion`. Lo lee `ServicioApariencia::personalizacion()` y lo normaliza `PersonalizacionVitrina`, que valida contra listas blancas al guardar y otra vez al leer.
- **Qué puede cambiar el dueño:** tipografía, esquinas, fondo, portada suave o intensa con textos propios, anuncio, secciones y su orden, ventajas con ícono, "Sobre nosotros", forma de las fotos, productos por fila, descripción corta, pie, redes y botón de WhatsApp.
- **Panel → Apariencia** en cinco partes, con ocho paletas sugeridas y vista previa en vivo (`panel/apariencia/vista-previa.blade.php`, lógica en `resources/js/contenido/contenido.js`).
- **Por defecto, más descanso visual:** portada suave, fondo marfil, pie claro. La franja fija de la plantilla clásica ahora es el anuncio configurable.
- **CSS:** atributos `data-*` en el `<body>` y variables (`rounded-caja`, `rounded-control`, `bg-fondo-tienda`, `font-titulos`). Toda vista nueva de la vitrina debe usarlas en lugar de `rounded-2xl` o `font-serif` fijos.
- **Fuentes:** Lora y Nunito en `vite.config.js`. Los alias son `instrument-sans`, `lora` y `nunito` (no el nombre de la familia).
- **Comprobado en vivo:** capturas de las tres vitrinas, de la pantalla de apariencia y de una vitrina personalizada.

### 5.5 Perfil del comprador e ingreso con Google (27/11/2026)

Detalle en el último anexo del diseño; uso en el manual (sección 2).

- **Perfil** en `/tienda/{slug}/cuenta`: datos (nombre, teléfono, NIT), hasta cinco direcciones con una principal y cambio de contraseña. El checkout se llena con el NIT y la dirección principal. Sin cambios al modelo.
- **Ingreso con Google**, autorizado por el usuario: dependencia `laravel/socialite` y columna `clientes.google_id` (migración `2026_12_05_000001`, ya aplicada en la base de desarrollo).
- **Está apagado** mientras `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET` estén vacíos: sin botón y con las rutas en 404. Las credenciales las crea el usuario (7.4).
- **Retorno único:** `/cuenta/google/retorno`. Es la URI que se registra en Google Cloud.
- **Credenciales de desarrollo:** `credenciales-desarrollo.txt` en la raíz, excluido de Git solo en esta máquina (`.git/info/exclude`). No lo suba ni lo copie a la VM.

### 5.6 Plataforma ampliada y ajustes de la revisión (27 y 28/11/2026)

Todo autorizado por el usuario; detalle en el último anexo del diseño y en el manual.

- **Equipo de plataforma con roles** (superadministrador, soporte, monitoreo) en Plataforma → Equipo.
- **Planes editables** con funciones de personalización por plan. La migración dejó **Gratis** solo con lo básico, **Emprendedor** con todo menos quitar la marca y **Comercio** con todo. Por eso Café de Altura Antigua (plan Gratis) ya no muestra tipografías extra, redes ni WhatsApp.
- **Centro de soporte y quejas**: comercios desde el panel; compradores desde «Quejas y sugerencias», con enlace firmado; bandeja común del equipo.
- **Comunicados** a todos los paneles, y **avisos de suscripción** por correo (`suscripciones:avisar`, cada hora).
- **Paquetería**: lista de empresas, empresa y guía obligatorias al despachar, etapas para el comprador. Los enlaces de rastreo (`plataforma.transportistas`) están vacíos hasta confirmarlos con cada empresa.
- **Marcas**, **descripción y rubro** de la tienda y **directorio** `/tiendas`.
- **Ajustes de la revisión**:
  - «Dirección» pasó a llamarse «Enlace» y se genera solo.
  - El botón de guardar se activa solo con cambios.
  - Flujo de subcategorías, aviso de últimas unidades y tarjetas aceptadas.
  - Reinicio del doble factor por soporte.
  - Detalles del producto.
- **Trampas nuevas (sección 9):**
  - Después de una petición con `auth:plataforma`, `actingAs($usuario)` sin guard autentica en `plataforma`. En pruebas que cambian de área, use `actingAs($usuario, 'web')`.
  - `preg_replace` con un patrón mal escapado devuelve `null`, y `file_put_contents` deja el archivo vacío. Así se vaciaron dos veces `bootstrap/app.php` y `config/cache.php` (restaurados desde Git). Edite con la herramienta de edición, no con scripts.

## 6. Repositorio

Hay **dos remotos**:

| Remoto | URL | Estado al 30/11/2026 |
| --- | --- | --- |
| `origin` | GitLab institucional (`gitlab.mindef.mil.gt/alumnos26/tienda-universal-bal.git`) | Sigue en `29bedc5`. El usuario pidió el 28/11 que los commits **no** se suban ahí. No se toca sin que lo pida |
| `espejo` | `https://github.com/balgiovany-bit/chapishopy` (**público**) | Al día con `main` local (`d103161`, 03/12/2026). Es de donde clona la VM |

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

## 7. Lo que falta, en orden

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

### 7.1 Pulido de la aplicación (el trabajo que sigue)

**Lo que dijo el usuario el 30/11/2026:**

- «No doy por terminado, creo que falta pulir la aplicación».
- Después de recorrerla en internet: «**prácticamente la aplicación no sirve**». No dijo qué falló: rechazó la pregunta para concretarlo y pasó a pedir las credenciales para probar en local.

**Lo que mostraron los registros del servidor** (nginx y Laravel, las 3 horas anteriores):

- **Ningún error 5xx ni excepción.** Todas las páginas que abrió respondieron 200.
- Abrió la plataforma completa, varias vitrinas, productos, páginas, carrito vacío y las pantallas de ingreso, registro y recuperación del comprador.
- **No hubo ninguna compra ni ningún «agregar al carrito».**
- Abrió `/panel/ingresar` pero **no envió el formulario**: no entró como dueño. Es probable que no tuviera a mano la `DEMO_CONTRASENA`, que ahora está en `credenciales-desarrollo.txt`.
- Lo único que dio error fueron robots buscando `.git`, `.env`, `backup.sql` y similares, todos con 404.
- Un `GET /plataforma/salir` dio 405, porque cerrar sesión es por `POST`. Revise si algún enlace de salida usa `GET`.

**Diagnóstico probable, que el usuario todavía no ha confirmado:** la aplicación funciona, pero **la
demostración se ve vacía y falsa**. Las causas son los puntos 1 y 1b de la tabla de abajo:

- **Fotos de relleno** en todos los productos.
- **Un catálogo genérico repetido**: 8 de las 10 tiendas tienen los mismos 3 productos («Producto de muestra», «Artículo de temporada», «Playera estampada», aunque sean una librería o una ferretería). Solo Café Antigua y Textiles Xela tienen productos propios, y también son 3.

**Qué hacer:**

- **Primero, pídale al usuario la lista concreta** de lo que no sirve después de probar en local. No arregle nada por suposición.
- Mientras tanto, proponga un recorrido ordenado. Cada pantalla de la vitrina, el panel y la plataforma se revisa **en el teléfono (375 px) y en escritorio**.
- Para las capturas, use Edge headless (trampas, sección 9).
- Cada ajuste lleva su prueba, su commit y Pint (sección 8 de `CLAUDE.md`).

**Hecho en el pulido (30/11/2026), en local y sin subir.** Commits desde `50a84bf`, en orden:

| Commit | Qué |
| --- | --- |
| Datos de ejemplo | Tres tiendas, una por plan: Café (Gratis), Textiles (Emprendedor), Cerámica (Comercio) |
| Prueba de la frase 9/22 | Calcula en hora de Guatemala; fallaba el último día del mes después de las 18:00 |
| Tablas en el teléfono | `.tabla` es `relative`: las etiquetas `sr-only` ensanchaban la página al doble |
| Editor de fotos | Recortar, acercar, mover y girar cada foto de producto antes de subirla (canvas, sin dependencias) |
| `AlmacenLocal` | Fotos en el volumen `imagenes` en WebP de 400, 800 y 1600 px; GD y exif en la imagen; Nginx las sirve; `respaldar.sh` las respalda. Probado en un Docker aparte |
| Correos reservados | `OmitirDominiosReservados`: nunca se envía a `.test`, `.example` ni `example.org` |
| Editor de la tienda y vitrina por secciones | Ver el último anexo del diseño. 15 tipos de sección, diseños listos, vista previa en vivo, deshacer, planes. También la página `/productos` y las tarjetas con % de descuento, «Nuevo» y segunda foto |

- **Cómo se probó el editor.** Con Edge por CDP en la app real, haciendo el recorrido completo:
  ingresar, editar con vista previa, agregar una sección, aplicar un diseño y publicar. Sin errores de
  JavaScript, en escritorio y a 390 px.
  - Para ingresar se puso un secreto de doble factor conocido a `dueno@textiles-xela.test` y **se
    quitó al terminar**.
  - Textiles de Xela quedó publicada con el diseño «Impacto».
- **El editor en el teléfono** funciona, pero sin vista previa en vivo (no hay espacio). Se publica y
  se mira la tienda.

**Qué revisar en local** (pendiente del usuario al 01/12/2026). Recorrer en escritorio y en el
teléfono (375 px), con las cuentas de la sección 3:

1. **Registro** (`/registro`): pide el tipo de tienda. Crear una tienda de «Repuestos para vehículos».
2. **Tablero** de esa tienda: los pasos se habilitan en orden; «Abrir mi tienda» no aparece hasta
   tener lo esencial.
3. **Categorías → Productos**: sin categoría, «Nuevo producto» lleva a crearla. El producto pide
   marca, modelo y años del vehículo; la vitrina los muestra en «Especificaciones».
4. **Datos de productos**: quitar uno, volver otro obligatorio; con plan Gratis no deja agregar
   propios, con Emprendedor sí.
5. **Editor de la tienda**: portada con «Altura del texto» y cuatro alturas; productos con
   «Tamaño de las tarjetas»; la sección «Reseñas». Revisar Textiles de Xela: el texto debe estar en
   medio.
6. **Menú de la tienda**: menú propio, botón destacado y estilo.
7. **Páginas**: la principal y las secundarias. Una «Con secciones» (editor visual) y una «Texto
   simple» (seleccionar y dar formato, vista previa al lado). **La edición en vivo del texto no se
   probó con sesión iniciada**: solo el traductor a Markdown, en Edge con 12 casos.
8. **Fotos**, después de subir los límites del `php.ini`: subir varias a un producto.
9. **Volver**: entrar a un producto desde la página 2 de la lista y regresar con «← Productos».
10. **Doble clic** al pagar en el simulador, validar un comprobante o reembolsar: un solo envío.
11. **Logística**: un pedido contra entrega de punta a punta (preparar, despachar, marcar entregado y
    cobrado, ver la factura); uno que no se pudo entregar (reintentar y cancelar); uno de retiro con
    su código; **Imprimir hoja** y **Imprimir hojas por despachar** (vista de impresión del navegador).
12. **Recorrido de inicio**: registrar una tienda nueva y seguir los nueve pasos hasta abrirla, en
    escritorio y en el teléfono; salir a la mitad y retomarlo desde el menú (ya no hay «Hacerlo
    después»).
13. **Desbloqueo en orden** (02/12, con GiosGios, que está a medias): el menú muestra candados y qué
    desbloquea cada sección; escribir a mano `/panel/productos` lleva al paso que falta; cada paso
    cumplido abre su grupo; al guardar en el recorrido sale «Se guardó» y «Siguiente»; en las demás
    pantallas, «← Volver a la lista».
14. **Enlace de la tienda** (02/12): en `/registro` ya no hay campo de enlace, solo la vista previa
    que sale del nombre. En **Mi tienda**, con plan Gratis dice «Disponible en los planes de pago»;
    con Textiles (Emprendedor) o Cerámica (Comercio) se puede cambiar y el viejo da 404.
15. **Comprar con cuenta** (02/12, tarde): agregar al carrito sin cuenta; «Finalizar compra» pide
    ingresar o crear la cuenta y regresa al checkout con el carrito; crear una cuenta nueva entra de
    una vez; el pedido aparece en **Mi cuenta → Mis pedidos**; cerrar sesión y volver a entrar (pide
    confirmar el correo si no lo hizo). Use un correo real suyo para ver llegar la confirmación.
16. **Stock visible:** la ficha dice «N disponibles» y el + no pasa de ahí; al cambiar talla o color
    cambia el número; el carrito dice «Puede llevar hasta N».
17. **Promociones:** casilla al registrarse (sin marcar), **Mi cuenta → Promociones por correo**, y
    en el panel **Clientes** la columna y el filtro «Solo quienes aceptan promociones».
18. **Recorrido sin botones repetidos:** registrar de nuevo su tienda y recorrerlo; cada pantalla con
    un solo botón para avanzar; en el tablero, «Continuar el recorrido» y la lista con «Es el que
    sigue».
19. **Armería** (02/12, noche): en `/registro` aparece el tipo «Armería»; el recorrido sugiere sus
    categorías y el producto pide calibre, compatibilidad y si requiere licencia.
20. **Quitar categorías en el recorrido:** cada categoría elegida tiene su ✕; con productos no se
    quita y lo explica.
21. **Menú desplegable:** en la computadora, cada categoría con subcategorías se abre con «Todo en …»
    y sus subcategorías; en la plantilla moderna, el menú del teléfono las muestra con sangría.
22. **Mapa:** en Mi tienda o en el paso «Su tienda», marcar la tienda (tocando el mapa o con «Usar mi
    ubicación») y verla al pie de la vitrina; como comprador, marcar el punto en una dirección y al
    comprar con envío; en el panel, verlo en el pedido y en la hoja impresa. **Visto en el navegador
    solo el mapa del pie y el menú**: el de elegir (panel, checkout, perfil) se probó con pruebas.
23. **Solo vitrina:** en Armería El Quetzal, abrir un arma o una munición: precio, aviso, «Consulte
    existencias en la tienda», las dos sucursales en el mapa, llamar y WhatsApp, sin botón de compra;
    en el listado, la insignia «Se compra en tienda»; como dueño, marcar otro producto «Solo vitrina»
    y ubicar un punto de retiro en el mapa (Envíos). **Visto en el navegador:** la ficha de la pistola.

**Hecho el 01/12/2026**, en local y sin subir, un commit por cambio (detalle en el último anexo del
diseño):

| Commit | Qué |
| --- | --- |
| Bloquear botones | Todo formulario POST bloquea sus botones al enviarse; arregla también «Aprobar pago» del simulador, que perdía su valor |
| Portada más baja | Altura «Baja», nace mediana, títulos menores |
| Datos por tipo de tienda | Tablas `campos_producto` y `producto_especificaciones`, `planes.limite_campos_propios` (Gratis 0, Emprendedor 10, Comercio sin límite). Rubro «Repuestos para vehículos» |
| Puesta en marcha | El registro pide el rubro; el tablero habilita los pasos en orden; no se abre sin lo esencial |
| Tarjetas y reseñas | Tamaño de tarjetas de 2 a 6 por fila; «Testimonios» pasa a «Reseñas» |
| Menú de la tienda | Menú propio de hasta 8 enlaces, botón destacado y estilo (JSON en `tienda_configuraciones`) |
| Fotos | 32 MB por envío en Docker, editor a 1600 px, página 413 que explica qué hacer |
| Categoría primero | Sin categoría no se crean productos |
| Páginas con secciones | Columna `paginas.secciones`; el mismo editor visual para páginas secundarias |
| Recuperar contraseña | Prueba de punta a punta del flujo del panel, que ya existía |
| Portada centrada | El texto quedaba pegado abajo (clases en conflicto). Ajuste «Altura del texto» y tope de 40rem a «pantalla completa» |
| Memoria al volver | Menú lateral y listas recuerdan dónde estaba la persona (sesión del navegador) |
| Logística del pedido | Contra entrega se cobra y factura al entregar; estados «No se pudo entregar» (reintentar o cancelar) y «Listo para recoger» con código de retiro; hoja de pedido imprimible; correos de listo, no entregado y entregado; el tablero solo cuenta lo cobrado |
| Recorrido de inicio | Asistente de nueve pasos (`panel.asistente.*`) que guarda por los servicios del panel; invitación en el tablero; ayuda «¿Qué hago aquí?» en apariencia, menú, datos de productos, envíos y cobros |
| Editor de texto visual | Las páginas de texto se editan seleccionando y pulsando formato, con vista previa al lado; se sigue guardando Markdown. El traductor se probó en Edge con 12 casos; la edición en vivo no se ha recorrido con sesión iniciada |

- **Fotos en local.** La causa de que no se vieran: en la base local nunca se guardó una foto real
  (las de ejemplo no tienen archivo) y el PHP del equipo acepta 2 MB por archivo y 8 MB por envío.
  El usuario debe subir esos límites en su `php.ini` (`upload_max_filesize = 8M`,
  `post_max_size = 32M`) y reiniciar `php artisan serve`. En la VM ya quedan en 32 MB al desplegar.
- **Pruebas:** 562 en verde al cerrar el 01/12/2026 (pruebas nuevas: `CamposProductoTest`,
  `CategoriaAntesDeProductoTest`, `MenuVitrinaTest`, `PaginasConSeccionesTest`,
  `RecuperarContrasenaPanelTest`, `LogisticaPedidoTest`, `AsistenteInicioTest`).

**Hecho el 02/12/2026**, en local y sin subir, un commit por cambio (detalle en el último anexo del
diseño, «desbloqueo en orden y enlace de la tienda por plan»):

| Commit | Qué |
| --- | --- |
| Enlace de la tienda | El registro ya no pide el enlace: sale del nombre, con `-2`, `-3`… si está ocupado o reservado. Cambiarlo es la función de plan `enlace_propio` (Emprendedor y Comercio), desde Mi tienda; el viejo da 404. Migración `2026_12_09_000001` (solo datos) |
| Desbloqueo en orden | Mientras la tienda se pone en marcha: datos → Categorías → Productos, Marcas y Datos de productos → Envíos y Cobros → vitrina, Cupones y Usuarios → al abrir, Pedidos, Facturas, Devoluciones, Clientes y Reseñas. Candado en el menú con su motivo; middleware `panel.desbloqueo` en el servidor. Recorrido obligatorio (sin «Hacerlo después»), en el orden de la lista, sin saltar esenciales; aviso «Se guardó» y «Siguiente»; «Hacerlo» de la lista lleva al paso; «← Volver a la lista» en cada pantalla |
| Documentación | Anexo del diseño, manual y este traspaso |

- **No hecho a propósito:** dominio propio (`www.sutienda.com`) para los planes de pago. El usuario
  eligió solo cambiar el enlace; el dominio propio toca la resolución de la tienda, los certificados
  y el Caddyfile (vetado) y se planea aparte si lo pide.
- **Visto solo con pruebas, no en el navegador:** el menú con candados, la barra «Volver a la lista»,
  el aviso «Se guardó» y la tarjeta del enlace en Mi tienda. Si el usuario reporta algo de cómo se
  ven, empiece por una captura.
- **Pruebas nuevas:** `DesbloqueoPanelTest` y `EnlaceTiendaTest`. Se ajustaron `AsistenteInicioTest`
  y `PantallasVitrinaPanelTest` al nuevo orden. 575 en verde.

**Hecho el 02/12/2026 (tarde)**, en local y sin subir, un commit por cambio (detalle en el último
anexo del diseño, «comprar con cuenta, stock visible y catálogo de ejemplo»):

| Commit | Qué |
| --- | --- |
| Stock visible | La ficha dice cuántas hay (tope 99) y limita la cantidad; el carrito, hasta cuántas puede llevar. Reemplaza «nunca el stock exacto» |
| Comprar con cuenta | Checkout con `cliente.cuenta`; ingresar o registrarse y volver con el carrito; el registro con correo nuevo entra de una vez; el pedido es del cliente con sesión y actualiza su perfil; «Mi cuenta» con ofertas, aviso de confirmar correo y reenvío; ícono de cuenta en el encabezado. Prueba de carga con compradores sembrados y `CargaSeeder` arreglado |
| Promociones en Clientes | Columna, filtro y conteo de quienes aceptan promociones y confirmaron el correo |
| Recorrido | Un solo botón para avanzar por pantalla y en el tablero; «Continuar el recorrido» ya no salta a «Su estilo» |
| Datos de ejemplo | 12 productos por tienda, rubro, comprador conocido; `PlanesSeeder` fija funciones al crear |
| Documentación | Anexo del diseño, manual, prueba de carga y este traspaso |

- **Comprobado en vivo** (servidor local, con `curl` y cookies): carrito sin cuenta → checkout pide
  ingresar → vuelve al checkout → compra → pedido #1 en «Mi cuenta»; el doble envío devuelve el mismo
  pedido; el stock bajó de 60 a 58 y `inventario:verificar` salió íntegro. Capturas de la ficha y del
  ingreso en escritorio y teléfono. **No se recorrió el panel con sesión** (pide doble factor): el
  recorrido sin botones repetidos y el filtro de promociones se vieron solo con pruebas.
- **Pendiente de decidir: el envío de promociones.** Hoy se recoge el permiso y el panel muestra a
  quién se le puede escribir, pero **no hay forma de mandar una campaña**. Hacerlo pide decidir con el
  usuario: una tabla nueva (`campanas` o similar, sección 10 de `CLAUDE.md`), el enlace para darse de
  baja en cada correo y el límite de envíos de Gmail (unos 500 al día). Se pregunta antes.
- **La prueba de carga no se ha repetido** con el ingreso del comprador (`docs/prueba-de-carga.md`).
- **Pruebas nuevas:** `CompraConCuentaTest` (8) y una prueba nueva en `AsistenteInicioTest` y otra en `ClientesPanelTest`. Se ajustaron `CheckoutTest`, `CuentaCompradorTest`,
  `CredencialesPasarelaTest`, `AjustesRevisionTest`, `AsistenteInicioTest`, `DesbloqueoPanelTest`,
  `ClientesPanelTest` y la de concurrencia.

**Hecho el 02/12/2026 (noche)**, a partir de los apuntes del usuario («ubicación por mapa, con
subcategorías, con stock, historia de compra y perfil de usuarios, armería, ropa, tecnología, poder
deseleccionar las categorías, menú de editor desplegable, agregar armerías»). Las dudas se le
preguntaron y respondió: reemplazar las tiendas, mapa para la tienda y el comprador con
OpenStreetMap, y que lo de deseleccionar es el recorrido y lo desplegable es el menú de la vitrina.
Stock e historial ya estaban hechos esa tarde.

| Commit | Qué |
| --- | --- |
| Armería | Tipo de tienda `RubroTienda::Armeria` con sus campos y categorías sugeridas |
| Quitar categoría | ✕ en cada categoría del recorrido; solo si está vacía (`ServicioCategorias::quitarVacia`); 403 con la de otra tienda |
| Menú desplegable | `<details data-submenu>` en la computadora; sangría en el menú del teléfono de la plantilla moderna |
| Mapa | Leaflet 1.9.4 (npm, autorizado), migración `2026_12_10_000001` (coordenadas en tiendas, direcciones y pedidos), CSP `img-src` a `tile.openstreetmap.org`, `geolocation=(self)` |
| Tiendas nuevas | Armería El Quetzal, Moda La Ceiba y Tecno Kukulcán con subcategorías y ubicación |

- **Migraciones nuevas:** `2026_12_10_000001_agregar_ubicacion_por_mapa` y
  `2026_12_12_000001_agregar_solo_vitrina_y_ubicacion_de_sucursales`, ya aplicadas en local. Al
  desplegar corren con las otras tres pendientes (cinco en total). La `2026_12_11_000001` de apartados
  se retiró con el revert y nunca salió de local.
- **El mapa usa los mosaicos públicos de OpenStreetMap.** Su política pide poco tráfico y la
  atribución visible (ya está). Si la tienda crece, hay que pasar a un proveedor de mosaicos propio
  o de pago. Los mapas se arman solo al verse en pantalla.
- **Pendiente: el menú desplegable en el teléfono** de las plantillas clásica y minimalista. Su fila
  de categorías se desliza de lado y un desplegable quedaría cortado; ahí la categoría lleva a su
  página, que lista sus subcategorías. Si el usuario lo quiere, hace falta un menú de teléfono como
  el de la plantilla moderna.

**Hecho el 02/12/2026 (solo vitrina)**. Pedido del usuario: el catálogo de la armería con armas y
municiones. Primero pidió apartarlas y se construyó un apartado con reserva de stock (tabla
`apartados`, código, vencimiento). Luego dijo: «o simplemente que sea como vitrina, no así que se
pueda hacer compras de las armas y munición», y eligió **vitrina con precio y sin existencias**.

| Commit | Qué |
| --- | --- |
| Apartados (luego revertidos) | Se hizo y se deshizo con `git revert` (`2fba3e6`, `332bddb`) |
| Solo vitrina | `productos.solo_vitrina` y ubicación de `puntos_retiro`; fuera del carrito y del checkout; ficha con precio, «Consulte existencias», «Dónde conseguirlo» en el mapa, llamar y WhatsApp; insignia «Se compra en tienda» |
| Armería de ejemplo | Siete armas y municiones solo en vitrina y una segunda sucursal |

- Si el usuario vuelve a querer el apartado, está en el historial: `git revert 2fba3e6 332bddb`
  lo restituye, con ajustes para convivir con `solo_vitrina`.
- **Pruebas nuevas:** `SoloVitrinaTest` (6). La base local se volvió a sembrar con respaldo previo
  (`local-tienda_universal-2026-12-02-antes-de-vitrina.sql`).

**Hecho el 02/12/2026 (segunda sesión)**, en local y sin subir, un commit por cambio (detalle en el
último anexo de `docs/diseno-logico-v2.md`):

| Commit | Qué |
| --- | --- |
| `2a65517` | El quetzal de Chapishopy como logotipo, favicon e ícono de pantalla de inicio |
| `deaba70` | Menú de teléfono con subcategorías en las tres plantillas (componente `menu-movil`) |
| `e16755b` | Consultor de NIT en el checkout: dígito verificador y nombre, con `ConsultaNitSimulada` |
| `7e32ceb` | Campañas por correo (tablas `campanas` y `campana_envios`, función de los planes de pago) |
| `e17b204` | Nadie del equipo de plataforma cambia su propio rol |
| `43f7b77` | Registro de tienda en cuatro pasos con línea de progreso |
| `91f4492` | Diálogos de confirmación y avisos flotantes propios (`dialogos.js`), sin dependencia |
| `39a5b28` | El superadministrador rescata la cuenta de un dueño o empleado (contraseña temporal) |
| `d0bfdf5` | Campanita de avisos en el panel y en la plataforma (tabla `notificaciones`) |
| `435a7ad` | Botón de demostración: tres tiendas con historial, ocultas hasta mostrarlas |
| `e60b263` | Finanzas de la plataforma: balance, proyección, cobros, gastos, diagnóstico de ofertas y PDF |

- **Decisiones del usuario en esta sesión:** las tablas de campañas, notificaciones y finanzas; la
  demostración con **datos fijos** (sin Faker); las fotos con **su llave de Pexels en `.env`**; el
  diagnóstico de ofertas por **equilibrio y margen**. Sección 8, decisiones 40 a 45.
- **Visto en el navegador** (capturas con Edge): el botón de demostración, el balance con su gráfica,
  el diagnóstico de ofertas, los gastos y el PDF mensual. **Solo con pruebas:** la campanita, el
  rescate de contraseña, las campañas, el registro por pasos y los diálogos.

**Hecho el 03/12/2026**, en local y sin subir (el usuario pidió «hazlo y ve la posibilidad de
cambiar a pixabay.com», y luego «continúa solo lo que falta y prepara el traspaso»):

| Commit | Qué |
| --- | --- |
| `e1a46c4` | Editor de logo: recortar, acercar, mover, girar y elegir el tamaño |
| `c52aced` | `demo:fotos` se detiene y explica la causa cuando falla el entorno |
| `bc154a0` | `demo:fotos` baja de Pixabay, elige la foto que coincide y no la repite |
| `4f8bbe6` | Fotos de los productos de demostración (43, Pixabay, con `creditos.json`) |
| `5a7a057` | `demo:aplicar-fotos` pone las fotos en las tiendas de ejemplo ya cargadas |
| `48fc952` | Nuestras ubicaciones: todas las tiendas físicas en un solo mapa |
| `1e3d64b` | Editor: «Guardar y aplicar cambios» en lugar de «Publicar», y Rehacer |
| `260fa07` | El mapa de la tienda sale solo en Nuestras ubicaciones, no en el pie (pedido del usuario con captura: «quiero que ya no aparezca eso, solo en el apartado»). La ficha de un producto «solo en vitrina» conserva sus mapas de sucursales |
| `8c80862` | Traspaso y manual al 03/12 |
| `f02d724` | Categorías sin imagen muestran la foto de su primer producto (opción **a** del pedido 8, elegida por el usuario: «la recomendación»). `CatalogoVitrina::fotosDeCategorias()`: imagen propia o, si no, la primera foto del primer producto visible con foto de la categoría o sus subcategorías, en el orden de la página de la categoría. Una consulta con límite por grupo, en la caché de la vitrina. `FotoCategoriaTest` (3) |
| `0613053` | Fotos para las categorías principales de las tiendas de ejemplo (opción **c**): `demo:fotos` también baja una por categoría principal a `database/demo/fotos/{tienda}/categorias/`, el cargador la pone al crear la categoría y `demo:aplicar-fotos` la pone donde falta, sin tocar la del dueño |
| `708b227` | Las 14 fotos de categoría, revisadas a mano (tres búsquedas ajustadas). Ya aplicadas en las tres tiendas locales |
| `1073fd5` | Mi tienda: «Sus tiendas físicas» con las que ya existen (Editar), «Agregar otra tienda física» (página propia, `panel.puntos-retiro.create`, también desde Envíos) y el interruptor de «Nuestras ubicaciones» (`panel.tienda.ubicaciones`, `ServicioApariencia::mostrarUbicaciones`). Al guardar un local se vuelve a Mi tienda. `TiendasFisicasMiTiendaTest` (4) |
| `1128009` | Armas y municiones: **categoría «solo vitrina»** (columna nueva `categorias.solo_vitrina`, migración `2026_12_15_000001`, autorizada por el usuario al elegir la regla por categoría). Ver decisión 50 y el anexo del diseño. Aplicada en la base local y en la armería de ejemplo. `CategoriaSoloVitrinaTest` (6) |
| `0341a7a` | Productos del panel: el filtro por categoría principal incluye sus subcategorías (antes no traía nada, porque los productos viven en subcategorías), el selector las agrupa, categoría y estado filtran al elegirlos (`data-enviar-al-cambiar` en `panel.js`) y sin resultados ofrece «Quitar filtros». `FiltroProductosPanelTest` (5) |

- **Pruebas:** la suite completa pasó con **681** antes del último commit; después se sumó 1 de
  `EditorTiendaTest` (pasan las 33 del editor, páginas, logo y desbloqueo): **682 en total**.
- **Mensajes del usuario del 03/12, en orden:** «haslo y ve la posibilidad de cambiar a picabay.coom»;
  «continue solo lo que falta y prepara el traspaso»; «quiero que funcione para que cargue las fotos y
  ya tengo colocada la llave que es numérica dividido por un guion…»; «que ya no vayan separadas las
  cosas… todo en una sección… que diga guardar y aplicar cambios en lugar de publicar… deshacer y
  rehacer»; «que todas las tiendas tengan un apartado donde diga nuestras ubicaciones físicas… en un
  mapa… ubicación por GPS… agregar varias tiendas físicas»; respuestas a las preguntas (abajo); «quiero
  saber si ya todo está bien, otra opción debería ser poner alguna imagen a las categorías».
- **Respuestas del usuario a las preguntas del 03/12:** fotos → **cambiar solo el relleno** (no volver
  a sembrar); ubicaciones → «que todos tengan ubicación, pero también en su edición puedan agregar más
  tiendas y, si no tuvieran ubicación física, puedan desactivar esa opción»; edición → **un solo
  editor**.
- **Fotos de la demostración, cómo quedó:**
  - `demo:fotos` usa **Pixabay** si hay `PIXABAY_API_KEY`, si no **Pexels** (`--fuente` para forzar).
    De Pixabay pide 20 resultados y elige la foto **no usada** con más palabras de la búsqueda en sus
    etiquetas, prefiriendo fotos reales a las hechas con IA. Reintenta cortes de red, distingue el
    error de certificado, guarda lo bajado si topa el límite (429) y nunca muestra la llave (Pixabay
    la lleva en la URL: por eso no se imprime ningún mensaje crudo de excepción).
  - Las 43 fotos se revisaron en hojas de contacto: hubo dos rondas de búsquedas corregidas
    (`DatosDemostracion::FOTOS`). Quedan aproximaciones aceptables: cepillos para la baqueta, rifle con
    mira telescópica para la mira réflex. Algunas fotos muestran marcas ajenas pequeñas (una bocina, un
    aceite, unos audífonos).
  - `demo:aplicar-fotos`: en las tres tiendas de ejemplo cambia el relleno (registro de imagen sin
    archivo) por la foto; no toca productos con una foto real ni otras tiendas; solo con el almacén
    local (`AlmacenLocal::guardada`). Se corrió en local: 19 + 12 + 12 fotos puestas.
  - Entorno del host: `php.ini` de WinGet con `curl.cainfo` y `openssl.cafile` apuntando al paquete
    de certificados de Git. Sin eso, ningún HTTPS sale desde `php artisan` (Gemini tampoco).
- **«Nuestras ubicaciones», cómo quedó:** ruta `vitrina.ubicaciones` (`/ubicaciones`),
  `UbicacionesVitrina` (servicio) y `UbicacionController` (delgado). Junta la ubicación de **Mi
  tienda** y las **tiendas físicas activas** (la tabla de siempre, `puntos_retiro`, que ya tenía punto
  GPS en el mapa y horario; en Envíos el bloque se llama ahora «Tiendas físicas y puntos de
  retiro»). Un solo mapa (`[data-mapa-varios]` en `mapa.js`, nombres con `textContent`), la lista con
  «Cómo llegar» (Google Maps) y la marca «Puede recoger aquí sus compras en línea». La principal no se
  repite si un local está en el mismo punto. Enlace **«Ubicaciones» al final del menú de arriba** (en
  `CompositorVitrina` como `menu['extras']`, fuera del límite de enlaces) y «Verlas en el mapa» en el
  checkout al elegir recoger. **Desactivable** en Apariencia → «Logo, pie y redes» (bandera
  `mostrar_ubicaciones` en la personalización, activa por defecto); sin ninguna ubicación, no hay
  página ni enlace. 7 pruebas en `UbicacionesVitrinaTest` (dos tiendas, inactivas, desactivar, vacía,
  escape, repetida, interruptor). Visto en la vitrina de Armería: lista y enlace del menú; el mapa se
  arma (el DOM tiene sus mosaicos y puntos) pero las capturas sin pantalla lo muestran en gris, igual
  que el mapa del pie que ya funcionaba: **revisarlo en el navegador**.
- **Editor, primera etapa:** «Guardar y aplicar cambios» («Guardar» en el teléfono) en lugar de
  «Publicar», **Rehacer** junto a Deshacer (Ctrl+Y o Ctrl+Mayús+Z; un cambio nuevo vacía lo que se
  podía rehacer) y textos de estado acordes. Visto en captura en computadora y teléfono.
- **Visto en el navegador** (Edge headless sobre la pantalla real de Apariencia de Moda La Ceiba, con
  `npm run dev`): el diálogo abre al elegir el archivo, recorta los márgenes transparentes, muestra el
  damero, el zoom y los botones; «Usar este logo» cierra el diálogo, deja en el campo un PNG nuevo
  (25 KB el original, 15 KB recortado), dispara `logo-ajustado` y repinta la vista previa al tamaño
  elegido. **No se probó en un teléfono real** (pellizcar y arrastrar con el dedo).

**Hecho el 03/12/2026 (tarde)**, en local y sin subir, un commit por cambio. Pedido del usuario:
«que haya un historial de inicio de sesiones y que se puedan cerrar las que no se están utilizando, el
logo al principio que sea más notable de Chapishopy y los de las tiendas deben ser más vistos… otros
estilos de portada más vistosos, el sidebar debe ocultarse pero sin incongruencias (en soporte no se
ocultaba bajo el cronómetro de 30 minutos), la recuperación de contraseña también, aumentar la
personalización de las páginas para que no se vean básicas, y que las notificaciones se vean». Detalle
técnico en el último anexo del diseño.

| Commit | Qué |
| --- | --- |
| `2dfc727` | Menú lateral: botón «Ocultar menú» en la computadora (se recuerda en la cookie `menu_lateral`) y empieza debajo de la barra de soporte, que publica su altura en `--alto-soporte`. `MenuLateralTest` (5) |
| `a704142` | Logos: la canasta de Chapishopy en grande en la portada del sitio, en el ingreso y en el encabezado (`public/img/marca/`); el logo de cada tienda un escalón más grande y, en la portada de la tienda, en grande (casilla «Mostrar el logo», activa por defecto) |
| `c623c68` | Portada: estilos dividida, tarjeta, degradado, enmarcada y revista, además de la de siempre. `EstilosPortadaTest` (3) |
| `8f5ad68` | Campanita: desplegable con los últimos seis avisos, aviso emergente al llegar uno nuevo y número que se actualiza solo (cada 30 s, solo con la pestaña visible y actividad reciente) |
| `1acfa22` | Plataforma: «¿Olvidó su contraseña?» por correo y luego el doble factor (broker `plataforma`, enlaces que no se cruzan con los del panel). `RecuperarContrasenaPlataformaTest` (4) |
| `6b331d4` | Historial de inicios de sesión en «Seguridad» (panel y plataforma), cerrar una o todas las demás. **Tabla nueva `sesiones_acceso`, autorizada por el usuario** (migración `2026_12_16_000001`, ya corrida en la base local; en la VM se corre al desplegar). `SesionesAccesoTest` (6) |
| `dee0ab5` | Secciones: textura del fondo y forma del borde de abajo en todas las que tienen colores; secciones nuevas Cifras, Pasos y Banda de llamada a la acción (avanzadas). `EstilosSeccionTest` (4), `SeccionesNuevasTest` (3) |
| `8da3182` | Diseños listos para páginas secundarias: Sobre nosotros, Cómo comprar, Promoción y Contacto. `DisenosPaginaTest` (3) |

- **Respuestas del usuario a las preguntas:** sesiones → **panel y plataforma**, sin compradores;
  contraseña → **enlace por correo y después el doble factor**; avisos → **emergente al llegar y
  campanita más visible**; páginas → **más estilos por sección, diseños listos y secciones nuevas**.
- **Pruebas:** la suite completa pasó con **731** con el historial de sesiones; después se sumaron 10
  (secciones y diseños). Las 288 de vitrina y unitarias pasan con todo.
- **Visto en el navegador** (capturas con Edge): menú oculto con y sin barra de soporte, logos, los
  seis estilos de portada, la campanita con su desplegable y el aviso emergente, la página «olvido»
  de plataforma, y una página de prueba con todas las texturas, formas y secciones nuevas en
  computadora y teléfono. **Solo con pruebas:** el correo real de restablecimiento y la lista de
  sesiones en la pantalla de Seguridad.
- **Para revisar:** el ícono de pestaña sigue siendo el quetzal solo (no la canasta). La portada de
  Moda La Ceiba repite el logo porque su foto ya lo trae: el dueño puede desmarcar «Mostrar el logo».

**Hecho el 03/12/2026 (noche)**, en local y sin subir. El usuario: «sigue trabajando, haz lo que tengas
que hacer pero hazlo bien hecho». Se tomó lo siguiente ya aprobado: la **segunda etapa del editor
único** (pedido 7 de 7.1). Detalle técnico en el último anexo del diseño; uso en el manual.

| Commit | Qué |
| --- | --- |
| `7adf868` | Pestañas **Secciones, Estilo, Logo, Menú y Pie y redes** en el editor de la página de inicio, con la misma vista previa (que ya pinta el estilo y el menú sin guardar) y **un solo «Guardar y aplicar cambios»** que guarda todo en una transacción, validado con las mismas reglas de Apariencia y Menú. El logo se sube al elegirlo y se aplica al guardar. Deshacer y Rehacer valen para todo; un punto naranja marca la pestaña con cambios. Apariencia y Menú redirigen a su pestaña y salen del menú lateral; sus pantallas se retiraron. `EditorUnicoTest` (10) |

- **Pruebas:** suite completa **751 en verde**. Pint limpio. Sin dependencias nuevas ni tablas.
- **Visto en el navegador** (Edge sin ventana, con la página del editor volcada desde una prueba):
  las cinco pestañas en computadora y teléfono, las paletas, las flechas del teclado entre pestañas,
  el menú (renglón «otro sitio», subir y bajar), Deshacer y Rehacer de colores y menú, y el punto de
  cambios. **Solo con pruebas, no en el navegador con sesión:** la vista previa con el borrador
  dentro del marco, la subida real del logo desde el editor y el guardado desde el botón (la prueba
  `test_el_formulario_de_las_pestanas_se_guarda_tal_como_viene` envía el formulario renderizado tal
  como lo arma el navegador).
- **Decisiones tomadas sin preguntar** (dentro de lo aprobado): cinco pestañas y no cuatro, porque
  el pie y las redes no son «encabezado»; el anuncio va en la pestaña Logo (es la franja de arriba);
  las páginas secundarias siguen solo con secciones y un acceso al editor de la tienda; los `PUT` de
  Apariencia y Menú se conservan (mismas validaciones, los usan las pruebas) y redirigen al editor.
- **Pendiente conocido:** un logo subido y nunca guardado queda en el almacén, igual que las
  imágenes de secciones sin guardar (ya pasaba). Si se quiere, una tarea de limpieza.
- **Trampa encontrada:** una variable CSS definida en una sección no llega a su hermana; por eso
  `--forma-alto` se define en la que tiene la forma **y** en la siguiente.

**Más personalizaciones (03/12/2026, noche, después del editor único).** El usuario, con una captura
de la pestaña Logo: «quiero que haya mejores personalizaciones». Se le preguntó con opciones y marcó
las cuatro (encabezado, botones y tarjetas, anuncio y portada, tipografías y colores), y agregó «que
los íconos sean ajustables y los logos también, que se pueda elegir el contorno, y otras sugerencias
tuyas»; del logo, «tiene un fondo y no se ve estético». Todo en `vitrina_personalizacion` (JSON):
**sin tablas ni dependencias nuevas**. Cada opción sale de una lista blanca y su primera opción deja
la tienda como estaba.

| Commit | Qué |
| --- | --- |
| `0582f0a` | **Logo:** «Quitar el fondo» (`QuitadorFondoLogo`, con GD: toma el color dominante del borde; si no es liso, avisa y no toca nada; vuelve transparente ese color con orilla suave y recorta el margen) crea un logo nuevo que se aplica al guardar, como una subida. Forma (tal como es, redondeada, círculo), placa (blanca, de su color, oscura), contorno (fino, grueso) y su color. Las muestras usan los colores de la tienda. `AlmacenImagenes::contenido()` nuevo en los tres almacenes. `PresentacionLogoTest` (10) |
| `8db7c6a` | **Encabezado:** los tres encabezados salen de las plantillas a `components/vitrina/encabezados/` y cualquiera sirve con cualquier plantilla; fijo al bajar o no; nombre junto al logo (computadora). Las casillas de la personalización quedan en una sola lista (`PersonalizacionVitrina::BANDERAS`). `EncabezadoVitrinaTest` (7) |
| `5a4a671` | **Botones y tarjetas:** botones rellenos, solo contorno, píldora o mayúsculas (`data-botones` + CSS); tarjeta con borde, con sombra o sin marco; color de la etiqueta de oferta. `BotonesTarjetasTest` (5) |
| `610d987` | **Tipografías, títulos e íconos:** Clásica (Playfair Display), Fuerte (Oswald) y Geométrica (Montserrat), dentro de «tipografías adicionales» del plan; títulos de sección del color de la tienda; grosor del trazo de los íconos; fondo de los íconos de «Ventajas». Los botones de las secciones también siguen el estilo de botón. `TipografiaIconosTest` (5) |
| `332801f` | **Arreglo, lo vio el usuario** («no me cargan los nuevos estilos»): el editor no iniciaba. Su plantilla de íconos se buscaba con `[data-iconos]`, el mismo atributo de las muestras de grosor de `610d987`; ahora es `template[data-plantilla-iconos]`. Las pruebas no corren JavaScript y la revisión en el navegador del editor fue anterior a esas muestras. Prueba en `TipografiaIconosTest` |
| `3955e4a` | **Anuncio:** hasta tres mensajes que se turnan cada cinco segundos (pausa bajo el puntero; sin JavaScript o con movimiento reducido, el primero) y color de la franja. `AnuncioVitrinaTest` (5) |

- **Pruebas:** suite completa **783 en verde**. Pint limpio.
- **Visto en el navegador** (Edge sin ventana, páginas volcadas desde una prueba): las muestras del
  logo con círculo, placa y contorno en los colores de la tienda y Deshacer; los tres encabezados con
  otra plantilla, en computadora y teléfono; botón de contorno, mayúsculas, etiqueta roja y
  tarjetas; Oswald y Playfair cargando; íconos gruesos y finos; el anuncio turnándose.
- **Quitar el fondo, probado con el logo real** de Armería El Quetzal (cuadro gris oscuro): el ave y
  el texto quedan limpios sobre blanco y sobre café, en 0,3 s. En producción (Cloudinary) baja el
  logo en PNG desde el CDN; eso **no se probó** (no hay Cloudinary en local).
- **Lección:** un atributo `data-*` nuevo en el panel se busca antes en `resources/js` (`grep "\[data-nombre"`), y
  el editor se abre en el navegador después de **cada** cambio de sus pestañas, no solo al principio.
- **Fuentes nuevas:** el plugin de Vite las descarga de Bunny al compilar, como las otras tres. Al
  desplegar, la compilación necesita salida a internet (ya la necesitaba). Hubo que reiniciar
  `npm run dev` para que las tomara.
- **No se hizo y se le dijo:** portada (ya tiene sus estilos y diseños listos en el editor de
  secciones), modo oscuro y tamaño de letra; títulos y texto con letras elegidas por separado (se
  ofrecieron parejas probadas en su lugar).
- `f224ad4` **Arreglo, lo vio el usuario** («la página se corre y se queda en blanco»): al mostrar
  una sección, la vista previa llamaba `scrollIntoView` dentro del iframe, que es del mismo origen y
  desplaza también la página del panel. Ahora la vista previa se desplaza sola con `scrollTo`, el
  área y el marco usan `overflow-clip` y `fijarPagina()` devuelve el panel a su sitio. El usuario lo
  confirmó: «ya no se corre y los editores están bien». Prueba en `EditorUnicoTest`.

**Cierre del 03/12/2026 (noche).** El usuario: «haz todo lo que quedó a medias; las tiendas quítalas,
pendiente al despliegue; inactiva aún la cuenta; lo demás procede». Todo en local, sin tablas ni
dependencias nuevas.

| Commit | Qué |
| --- | --- |
| `fcd8c29` | **Retirar tiendas:** `tiendas:retirar --suspendidas` o `--slug=…`; sin `--confirmar` solo muestra, y retirar exige `--motivo`. Borrado lógico (`ServicioTiendas::retirar`), evento de bitácora `tienda_retirada` con el motivo; una tienda activa no se retira. La vitrina da 404 y el dueño queda fuera del panel («Su cuenta no está disponible»). Se corre al desplegar (punto 2 de «Para retomar»). `RetirarTiendasTest` (6) |
| `ae832a3` | **«Síganos» flotante:** casilla en Pie y redes (`redes_flotantes`); abajo a la izquierda para no chocar con WhatsApp ni con el aviso del carrito; `<details>`, sin JavaScript; solo con redes válidas y con la función Redes y WhatsApp del plan. `RedesFlotantesTest` (6) |
| `c88fc7d` | **Estadísticas** (`/panel/estadisticas`, menú lateral, dueño y administrador por `TiendaPolicy::verEstadisticas`; el empleado recibe 403). Periodos de 7 y 30 días, este mes, mes anterior y este año, en hora de Guatemala. Ventas cobradas (sin contra entrega por cobrar), pedidos, ticket promedio, descuentos y envíos; gráfica por día (por mes en el año) en **SVG**, porque la CSP no permite estilos en línea, con su tabla; los cinco más vendidos por el nombre congelado en el pedido; resumen contable (devoluciones aplicadas, neto, facturado, IVA de facturas menos el de notas de crédito por fecha de certificación, comisión); inventario de variantes activas en unidades y **a precio de venta** (no hay costo registrado). `ServicioEstadisticas`, solo Eloquent con ámbito y bcmath. `EstadisticasTest` (9) |
| `68d06b4` | **Logo de Tecno Kukulcán** (propuesta del asistente, aplicada en local; se cambia en el editor): pirámide escalonada con la serpiente de luz del equinoccio en la alfarda y plumas que terminan en nodos de circuito, en `#387085` y `#F4C95D`, con «TECNO KUKULCÁN». Sobre el encabezado de color se perdía, así que lleva **placa blanca redondeada**. Guardado con `demo:guardar-apariencia`. **Aviso:** la imagen de su portada trae dibujado otro logo («KUKULKÁN, tecnología de vanguardia», con K) |
| `782e2f9` | **Imágenes huérfanas:** `imagenes:huerfanas [--dias=7] [--confirmar]`. Solo el volumen local (`AlmacenListable`); con Cloudinary no hace nada, porque listar exige mandar el secreto. Solo las carpetas del editor (`apariencia`, `bloques`); se queda todo lo que la apariencia, las configuraciones o las páginas (también las borradas) mencionen, lo reciente y lo de las tiendas retiradas. No está programado: en local encontró 12 (logos que se probaron hoy) y no se borraron. `ImagenesHuerfanasTest` (5) |
| `aeb1475` | **Costo de compra** (el usuario: «sí, hazlo»): columna `variantes.costo` (nula = sin registrar) en la tabla de variantes del panel, y `pedido_items.costo_unitario`, que se congela al comprar como el precio. Interno: nunca sale a la vitrina (`CatalogoVitrina` elige sus columnas; la prueba lo comprueba). Si el formulario no manda el campo, no lo borra. Diseño lógico actualizado. `CostoVarianteTest` (5) |
| `09b0afe` | **Ganancia e inventario a costo** en Estadísticas: de los renglones con costo, lo vendido, el costo, la ganancia y el margen (un decimal, antes de cupones y devoluciones); los sin costo se cuentan aparte. `EstadisticasTest` (12) |
| `c3b839b` | **Estadísticas de plataforma** (el usuario: «también para el superadministrador»), en `/plataforma/estadisticas` con el permiso de finanzas: el mismo `ServicioEstadisticas` del panel, tienda por tienda dentro de su ámbito, **solo sumas** (sin filas, nombres ni más vendidos de un comercio, como pide el diseño; el detalle, entrando como soporte). Tiendas de ejemplo solo si se piden; diez minutos en caché. La gráfica pasa a `components/grafica-ventas`. `EstadisticasPlataformaTest` (6) |

- **Pruebas:** suite completa al cierre **811 en verde** antes de los tres últimos y **825 en verde**
  después (8,2 minutos). Pint limpio.

**Inspección de ciberseguridad (03/12/2026).** El usuario: «quiero que le hagas una inspección de
ciberseguridad a la aplicación». Revisión estática de código, configuración, dependencias e historial
de Git; el informe completo, con los siete hallazgos y lo que se comprobó bien, está en
`docs/inspeccion-seguridad-2026-12-03.md`. Sin prueba dinámica contra la VM (pide autorización).

| Commit | Qué |
| --- | --- |
| `1271820` | **Laravel 13.45.0** por la CVE-2026-142610 (alta: un número con exponente extremo en una validación numérica agota CPU y memoria). Solo `laravel/framework` en `composer.lock`. `composer audit` y `npm audit` quedan limpios |
| `ecedf3f` | El disco `local` pasa a `'serve' => false`: ya no existen las rutas GET y PUT de `storage/{path}`, que nadie usaba. Prueba en `SeguridadTransversalTest` |
| `3e7eddb` | El informe y el traspaso |

Después el usuario autorizó las decisiones pendientes («tienes mi autorización sobre esas decisiones»):

| Commit | Qué |
| --- | --- |
| `70ad5fe` | **Comprobantes en un disco privado** (hallazgo 2): `AlmacenComprobantes` con el disco y el volumen `comprobantes`, que Nginx no monta; la imagen la entrega `panel.comprobantes.imagen` con `can:view` del pedido y `no-store`; `comprobantes:privatizar` mueve los existentes (lo corre `desplegar.sh`); `respaldar.sh` lo respalda aparte. `ComprobantesPrivadosTest` (7) |
| `c6bf8ca` | **Redis con contraseña** (hallazgo 5): `--requirepass` con `REDIS_PASSWORD`; `desplegar.sh` se detiene si falta |
| `614e38c` | `credenciales-*.txt` en el `.gitignore` (hallazgo 7) |
| `56699cf` | **HSTS una sola vez** (hallazgo 8, de la prueba dinámica): `header >Strict-Transport-Security` en Caddy |
| `1d83940` | Informe y traspaso al día |

- **Prueba dinámica contra la VM**, solo lectura: HTTPS, cabeceras, cookies, puertos (solo 22, 80 y
  443), SSH solo con llave, y ninguna ruta sensible responde. Tabla en el informe.
- **Pasarela simulada:** se mantiene durante la evaluación (sin ella no se completa una compra con
  tarjeta); al terminar, `PASARELA_SIMULADOR=false`.
- **Pruebas:** suite completa **826 en verde** tras los dos primeros arreglos y **833 en verde** al
  cierre de la inspección (8,2 minutos). Pint limpio. `composer audit` y `npm audit` sin hallazgos.
- **Visto en el navegador:** Estadísticas en computadora y teléfono (con datos inventados solo en el
  diagnóstico, porque la base local no tiene ventas cobradas); la vitrina de Tecno Kukulcán con el
  logo nuevo en computadora y teléfono.

**Pedidos al cierre de la segunda sesión (02/12/2026):**

1. ~~**El editor de logo no funciona**~~ **Hecho el 03/12/2026 (`e1a46c4`)**, como se propuso, salvo la
   **posición (izquierda o centro)**, que sigue en la idea 2 del editor. Cómo quedó:
   - `resources/js/comun/editor-logo.js` (nuevo, sin dependencias; lo carga `panel.js`) y el diálogo
     `components/editor-logo.blade.php` (uno por página). Se activa en todo `<input data-editor-logo>`.
     Dibuja todo en `<canvas>` porque la CSP no permite URL `blob:` ni estilos en línea.
   - **Quitar márgenes**: si la imagen tiene transparencia, recorta lo transparente; si no, lo casi
     blanco (canal > 244). Deja un respiro del 3 %. Luego acercar (1 a 4), mover (arrastrar, flechas),
     pellizcar o rueda, girar de a 90° y centrar. Escape o Cancelar vacían el campo.
   - **Sale en PNG** (máximo 1 200 px de lado) con fondo transparente; el servidor lo guarda en WebP con
     alfa como siempre (`AlmacenLocal`). La validación del archivo en el servidor no cambió.
   - **Vista previa** sobre fondo claro y oscuro en Apariencia; **«Ajustar el logo actual»** baja el
     guardado (1 600 px) y lo abre en el editor.
   - **Tamaño en el encabezado**: `logo_tamano` en `PersonalizacionVitrina::OPCIONES` (chico, mediano,
     grande; por defecto mediano, el tamaño de siempre), en el JSON de `vitrina_personalizacion`, sin
     tabla nueva. `claseLogo()` da las clases y `anchoLogo()` pide 800 px para el grande.
     `components/vitrina/logo.blade.php` las usa y marca `data-logo-tamano`.
   - El paso «Su estilo» del recorrido usa el mismo editor. El **editor de la tienda** tiene arriba
     «Logo y encabezado», que lleva a `apariencia#contacto` (sin `data-volver`, que perdería el `#`).
   - Pruebas en `tests/Feature/Vitrina/LogoVitrinaTest.php`: tamaño por defecto, una tienda agranda el
     suyo y la otra no cambia, un valor fuera de la lista se rechaza, la pantalla trae editor y
     tamaño, y el editor de la tienda enlaza al logo.

   Diagnóstico original del 02/12 (para referencia):
   - **No existe un editor de logo.** En Apariencia → «Logo, pie y redes»
     (`panel/apariencia/edit.blade.php`) y en el paso «Su estilo» del recorrido
     (`panel/asistente/pasos/estilo.blade.php`) solo hay un `<input type="file">`. Las fotos de producto
     sí tienen editor en el navegador (`resources/js/catalogo/ajuste-fotos.js`: forma, acercamiento,
     posición y giro); el logo no: no se recorta, no se acerca, no se gira y no se ve antes de guardar.
   - **El tamaño en la vitrina es fijo:** `components/vitrina/logo.blade.php` lo pinta a `h-10` (40 px;
     `h-14` en grande) y como máximo 192 px de ancho. Un logo con márgenes blancos o muy ancho se ve
     diminuto, y el comercio no puede agrandarlo ni centrarlo.
   - **El editor visual de la tienda no incluye el logo** (`panel/editor/edit.blade.php`): está en otra
     pantalla, así que quien lo busca en el editor no lo encuentra. Es la idea 2 de abajo («Editor del
     encabezado y del pie: logo centrado»).
   - La transparencia **sí** se conserva al guardar (`AlmacenLocal` pasa a color verdadero con alfa y
     guarda WebP), así que el PNG transparente no es el problema.
   - **Propuesta para llevarle** (preguntar antes de empezar): un editor de logo reutilizando
     `ajuste-fotos.js` (recortar, acercar, girar, quitar márgenes), pero que **suba PNG o WebP y no
     JPEG**, porque el JPEG pierde la transparencia; vista previa de cómo queda en el encabezado; tamaño
     del logo (chico, mediano, grande) y posición (izquierda o centro) guardados en la personalización
     de la vitrina, sin tabla nueva; y un acceso al logo desde el editor de la tienda. Prueba primero,
     un commit.
2. **Los botones de redes sociales no aparecen; debería ser un botón flotante** (pedido del usuario).
   Hoy las redes solo se muestran en el **pie** de la vitrina (`components/vitrina/pie.blade.php`) y
   dependen de la función de plan `redes_whatsapp` (`FuncionPlan::RedesYWhatsApp`), que el plan
   **Gratis no incluye**: en Armería El Quetzal nunca salen. Revisar primero si en una tienda de pago
   con redes guardadas tampoco aparecen (entonces es un error). Lo que pide: un **botón flotante** en
   la vitrina, abajo a un lado, que abra las redes de la tienda (y WhatsApp), visible en el teléfono y
   en la computadora y que no tape el carrito ni el botón de comprar. Preguntar con opciones si se
   respeta la función de plan o si las redes pasan a todos los planes (eso cambia lo que vende cada
   plan). Enlaces con `rel="noopener"`, solo URL https de la red que corresponde, sin `{!! !!}`.
3. **Las imágenes no están cargadas** (dicho por el usuario, sin más detalle). Lo comprobado al cierre:
   `database/demo/fotos` **no tiene ninguna foto** (solo la carpeta `moda-la-ceiba`, vacía), así que
   los productos de las tres tiendas llevan la imagen de relleno. Las fotos reales llegan cuando el
   usuario escriba `PEXELS_API_KEY` en `.env` y corra `php artisan demo:fotos`; después hay que volver a
   cargar los productos de ejemplo para que suban (preguntar antes de volver a sembrar: borra lo que
   él haya creado). En local `.env` no define `IMAGENES_ALMACEN` ni Cloudinary, así que se usa el
   almacén local. Comprobar además, con el usuario, si **una foto subida a mano** desde el panel
   tampoco se ve: si es así es otro error (revisar el almacén local, la ruta pública de las imágenes y
   los límites del `php.ini`, que siguen pendientes de su lado). Preguntar con opciones dónde no
   cargan: vitrina, panel, logo o productos de ejemplo.
   - **Lo averiguado el 03/12.** El usuario escribió la llave y corrió `demo:fotos` (22:22 del 02/12).
     Terminó sin ninguna foto: tres carpetas vacías y `creditos.json` con `[]`, que **no se
     commitea** (`database/demo/` sigue sin seguimiento). Con una sonda que no imprime la llave
     salieron **dos causas**: el PHP del host no tiene certificados raíz (`cURL error 60`; `curl.cainfo`
     y `openssl.cafile` vacíos en el `php.ini` de WinGet) y, con el certificado de Git puesto solo en la
     sonda, **Pexels responde 401** (la llave mide 34 caracteres; está mal copiada o no es de Pexels).
     Los dos arreglos los hace el usuario (ver «Para retomar», punto 5). Ojo: lo mismo le pasaría a la
     **IA de Gemini** si se prueba desde `php artisan serve` en esta máquina; en la VM los contenedores
     sí traen certificados.
   - **`c52aced`:** ante un error de conexión o un 401/403, `demo:fotos` se detiene en la primera
     petición, dice qué revisar (sin mostrar la llave) y no crea carpetas vacías. Antes repetía el error
     con los 45 productos y solo decía «ConnectionException».
   - **Pixabay** (pedido del usuario: «ve la posibilidad de cambiar a pixabay.com»). Se evaluó con su
     documentación (<https://pixabay.com/api/docs/>): también pide una llave gratuita con cuenta,
     licencia libre para uso comercial, **prohíbe enlazar sus URL de forma permanente** (hay que
     descargar las fotos, como ya hace `demo:fotos`), pide guardar en caché las búsquedas 24 horas y no
     permite descargas masivas sistemáticas; el límite publicado era de unas 100 peticiones por minuto.
     **No resuelve nada de lo que falla** (los certificados y la llave), y Pexels ya está programado y
     probado, así que **no se cambió** (decisión 46). Si el usuario aun así lo quiere, el cambio es una
     opción `--fuente=pixabay` en `demo:fotos` con `PIXABAY_API_KEY` en `.env` y `config/services.php`,
     sin dependencias nuevas.
4. **Estadísticas del dueño de cada tienda.** Palabras del usuario: «el dueño de cada tienda tiene
   que ver las estadísticas que tiene en productos, todo su inventario ya en número, ventas y todo lo
   que se relaciona en la estadística contable de cada tienda; eso facilita lo que queremos lograr».
   Es el equivalente, para el comercio, de las finanzas de la plataforma (decisión 45). Propuesta para
   llevarle, **preguntando antes de empezar**:
   - **Inventario:** unidades por producto y variante, valor del inventario a precio de venta,
     agotados y con stock bajo (`config('plataforma.stock_bajo')`), movimientos del periodo
     (`movimientos_inventario`).
   - **Ventas:** pedidos cobrados, monto vendido, ticket promedio, más vendidos, por método de pago y
     por día o mes, con la misma gráfica de columnas (`x-plataforma.grafica-balance` como modelo) y
     su tabla de respaldo.
   - **Contable:** IVA de las facturas certificadas (débito fiscal), notas de crédito y devoluciones,
     comisión que generó para la plataforma, descuentos por cupones; exportación del mes en PDF como el
     reporte de finanzas.
   - **Ojo, decisión del usuario:** hoy **no existe el costo del producto** (ni en `productos` ni en
     `variantes`). Sin él no hay ganancia ni valor del inventario a costo. Agregarlo es **cambiar el
     modelo de datos**: se pregunta antes (regla de `CLAUDE.md`, sección 10).
   - Reglas que aplican: todo dentro del ámbito de la tienda (nada de SQL crudo ni
     `withoutGlobalScopes`), dinero con bcmath, qué roles lo ven (¿solo el dueño, o también el
     administrador?) y prueba de acceso cruzado con dos tiendas.
5. ~~**Fotos reales en la demostración**~~ **Hecho el 03/12/2026** (ver «Hecho el 03/12/2026»).
6. ~~**Nuestras ubicaciones**~~ **Hecho el 03/12/2026** (`48fc952`). Si el usuario pide más: una
   sección movible «Nuestras ubicaciones» en el editor para la portada (se le ofreció y eligió la
   página), o separar «tienda física» de «punto de retiro» (cambia el modelo de datos: preguntar).
7. **Un solo editor** (elegido por el usuario el 03/12: «que ya no vayan separadas las cosas…»).
   **Primera etapa hecha** (`1e3d64b`): «Guardar y aplicar cambios» y Rehacer. **Segunda etapa, lo
   que sigue:**
   - Hoy hay tres pantallas: **Editor de la tienda** (`panel/editor/edit.blade.php` +
     `resources/js/editor/editor.js`, borrador de bloques en `PaginaInicio`, guarda por `PUT` JSON),
     **Apariencia** (`panel/apariencia/edit.blade.php`, formulario que guarda al momento con
     `ActualizarAparienciaRequest` → `ServicioApariencia`, con su propia vista previa) y **Menú de la
     tienda** (`panel.menu.*`, `MenuVitrina`).
   - Propuesta aprobada: pestañas **Secciones · Estilo · Logo y encabezado · Menú** en el panel
     lateral del editor, con la misma vista previa (el iframe ya pinta la vitrina real con el
     borrador). **Un solo «Guardar y aplicar cambios»** que mande bloques, apariencia y menú juntos
     (un endpoint nuevo que valide con los Form Requests de siempre y guarde en una transacción), y el
     historial de Deshacer/Rehacer sobre el estado completo. Nada cambia en la tienda hasta guardar:
     la apariencia pasa a ser borrador como las secciones.
   - Cuidar: la vista previa debe recibir también la apariencia y el menú del borrador; el editor de
     logo (`editor-logo.js`) sube un archivo, así que el guardado único va como `multipart` o el logo
     se sube aparte al elegirlo (como hoy las imágenes de las secciones, `subirImagen`); Apariencia y
     Menú siguen existiendo como rutas que redirigen a la pestaña, para no romper enlaces (asistente,
     recorrido, avisos de plan). Pruebas primero; una por pestaña y una del guardado único con dos
     tiendas.
8. **Imágenes de categoría — decidido y hecho el 03/12: (a) + (c)** (`f02d724`, `0613053`, `708b227`).
   Quedan sin hacer (b) y (d), por si el usuario las pide después. Texto original: Lo que ya existe:
   la columna `categorias.imagen_public_id`, subir y quitar la imagen **al editar** una categoría
   (`panel/catalogo/categorias/edit.blade.php`) y la sección «Comprar por categoría» de la portada,
   que la muestra; sin imagen pinta la **inicial** del nombre, que no dice qué es. Opciones para
   preguntarle: (a) sin imagen propia, usar **la foto del primer producto** de la categoría; (b) pedir
   la imagen también **al crear** la categoría y en el recorrido de inicio; (c) poner imágenes a las
   categorías de las tiendas de ejemplo (con `demo:fotos`); (d) mostrarla también en el menú
   desplegable y arriba de la página de la categoría. Se pueden combinar; (a) y (c) no cambian nada
   para el comercio.

**Qué revisar en local, segunda sesión del 02/12** (sigue a los puntos 1 a 23 de abajo):

24. **Logo:** el quetzal en el menú, la pestaña del navegador y al guardar en la pantalla de inicio.
25. **Menú del teléfono** (375 px) en las plantillas clásica y minimalista: botón de menú con las
    subcategorías con sangría.
26. **NIT en el checkout:** escribir `1234567-9` y salir del campo: se llena el nombre (NIT ficticio de
    `config/fel.php`); un NIT con dígito equivocado lo marca.
27. **Campañas** (Moda La Ceiba o Tecno Kukulcán, planes de pago): crear una, mandarse la prueba y
    enviarla; con el plan Gratis (Armería) dice que es de los planes de pago. El correo llega a Mailpit
    con el enlace de baja.
28. **Rol propio:** en Plataforma → Equipo, su propia ficha muestra el rol sin opciones.
29. **Registro por pasos** (`/registro`): cuatro pasos con línea de progreso; Enter pasa al siguiente;
    un error del servidor abre el paso que lo tiene.
30. **Diálogos:** cualquier botón con confirmación (retirar un comunicado, anular, ocultar la tienda)
    abre la ventana propia; los mensajes de éxito salen como aviso flotante.
31. **Rescatar una cuenta:** Plataforma → Tiendas → una tienda → «Rescatar una cuenta»; poner una
    contraseña temporal a `empleado@…`, entrar con ella y comprobar que obliga a cambiarla.
32. **Campanita:** hacer un pedido en una tienda y ver el aviso en el panel; abrirlo lleva al pedido.
    En la plataforma, registrar una tienda nueva y ver el aviso.
33. **Demostración:** el botón flotante abajo a la derecha de la plataforma; mostrar y ocultar las
    tiendas; «Entrar como dueño».
34. **Fotos de la demostración:** después de `php artisan demo:fotos`, revisar que cada foto
    corresponda a su producto antes del commit.
35. **Finanzas** (Plataforma → Finanzas): registrar dos o tres gastos (uno en dólares con tipo de
    cambio, uno anual), un cobro y anularlo; ver el balance y la gráfica (cursor sobre un mes);
    descargar el **Reporte en PDF**; en **Diagnóstico de ofertas**, probar un 30 % solo para nuevas y
    un 50 % para todas. Como Soporte o Monitoreo, Finanzas no aparece.

**Qué revisar en local, 03/12:**

36. **Editor de logo** (Apariencia → «Logo, pie y redes», como dueño de Moda La Ceiba): elegir un logo
    con márgenes blancos o transparentes; se abre el editor ya recortado. Acercar, arrastrar, girar,
    desmarcar «Quitar márgenes», «Usar este logo», ver la vista previa en claro y oscuro, cambiar el
    tamaño a grande, **Guardar apariencia** y abrir la vitrina. Probar «Ajustar el logo actual», el
    paso «Su estilo» del recorrido y el acceso «Logo y encabezado» del editor de la tienda. **En el
    teléfono:** pellizcar para acercar y arrastrar con el dedo.
37. **Fotos de la demostración:** ya están en las tres tiendas locales. Recorrer las vitrinas
    (Armería, Moda La Ceiba, Tecno Kukulcán) y decir si alguna foto no le gusta: se cambia la búsqueda
    en `DatosDemostracion::FOTOS`, se borra ese archivo y se corren `demo:fotos` y
    `demo:aplicar-fotos` (no toca lo demás).
38. **Nuestras ubicaciones:** en la vitrina de Armería, el enlace «Ubicaciones» del menú de arriba;
    la página con el mapa y sus puntos, «Cómo llegar» y la marca de retiro. En el checkout, al elegir
    recoger, «Verlas en el mapa». En el panel: Envíos → «Tiendas físicas y puntos de retiro» para
    agregar otra con su punto en el mapa (botón «Usar mi ubicación»), y Apariencia → «Logo, pie y
    redes» → desmarcar «Página “Nuestras ubicaciones”» para que desaparezcan página y enlace. El pie ya no lleva mapa: solo la dirección en texto.
39. **Editor:** hacer dos o tres cambios, **Deshacer** y **Rehacer** (también Ctrl+Z y Ctrl+Y), y
    **Guardar y aplicar cambios**; en el teléfono el botón dice «Guardar».
40. **Imágenes de categoría:** en la portada de las tres tiendas de ejemplo, «Comprar por categoría»
    con foto en cada tarjeta. Quitar la imagen de una categoría (panel → Categorías → editar →
    quitar imagen) y ver que la tarjeta pasa a la foto de su primer producto, no a la inicial.
41. **Mi tienda → Sus tiendas físicas:** la lista con Editar, «Agregar otra tienda física» (con su
    mapa) y «Ocultar la página» / «Mostrar la página»; comprobar en la vitrina que «Ubicaciones»
    desaparece y vuelve.
42. **Armas y municiones:** en la armería, Categorías muestra «Armas» y «Municiones» con candado;
    editar una pistola y ver la casilla fija «Lo exige su categoría»; en la vitrina no hay botón de
    compra. Mover un accesorio a «Armas» y ver que queda solo en vitrina.
43. **Productos → filtros:** elegir «Mujer» (o «Armas») muestra lo de sus subcategorías; cambiar
    categoría o estado filtra sin pulsar «Filtrar»; una búsqueda sin resultados ofrece «Quitar filtros».

**Ideas para seguir con el editor**, de más a menos valor.

1. ~~Páginas con secciones~~ **Hecho el 01/12/2026.**
2. **Editor del encabezado y del pie**: el menú propio ya está (01/12/2026) y el tamaño del logo
   también (03/12/2026). Faltan logo centrado y encabezado transparente sobre la portada.
3. ~~Filtros por especificación en la vitrina~~ **Hecho el 04/12/2026** (`c9e2202`).
4. ~~Ficha de producto editable~~ **Hecho el 04/12/2026** (`0eb7082`).
5. **Recortar en el editor** las imágenes de las secciones, reutilizando `ajuste-fotos.js`.
6. ~~Imágenes huérfanas del editor~~ **Hecho**: comando el 03/12 y limpieza diaria el 04/12 (`625734f`).
   Antes: **Imágenes que se suben al editor y nunca se publican** quedan huérfanas en el almacén: hacía falta
   una limpieza programada.
7. **IA** para la descripción del producto desde su foto, con la API de Gemini y una llave que crea el
   usuario. Antes se pregunta: es un servicio externo y en el plan gratis Google usa los datos.
8. **Demostración con fotos reales** (en curso: el usuario corrió `demo:fotos` y falló por los
   certificados del PHP del host y una llave rechazada; ver «Para retomar», punto 5). Los datos de ejemplo usan el relleno neutro de
   `AlmacenSimulado`. Las fotos las sube el usuario, o se acuerda una fuente con licencia.
9. ~~Aviso de contra entrega estancado~~ **Hecho el 04/12/2026** (`0d680b5`), por la campanita.
   Antes: **Aviso de contra entrega estancado.** Un pedido contra entrega que nadie atiende retiene su
   stock para siempre: un aviso a la tienda tras unos días (tarea programada y correo).
10. **Datos de demostración al día.** El 02/12 se sumaron rubro, 12 productos por tienda y un
    comprador conocido. Faltan campos de producto, menú y páginas con secciones. Volver a sembrar la
    base local borra lo que el usuario haya creado; se pregunta antes.
11. ~~Consultor de NIT~~ **Hecho el 02/12/2026 (segunda sesión)**, como se propuso: Al facturar, escribir el NIT
    y que se llene el nombre. Lo da el certificador FEL con su contrato (Infile, Digifact, Grupo CDS;
    casi todos solo el nombre, no la dirección), no hay API pública de la SAT. Propuesta: una
    interfaz `ConsultaNit` con implementación simulada, como `CertificadorSimulado`, y la real
    cuando haya certificador. Sin tablas nuevas.
12. ~~`PlanesSeeder` no fija `funciones`~~ **Hecho el 02/12/2026**: las fija al crear el plan, sin
    pisar lo editado. (La base local tenía las tres en nulo: Gratis tenía todo hasta que se resembró.)

**Pendientes ya comprobados, de más a menos visibles:**

| # | Qué | Detalle | Quién decide |
| --- | --- | --- | --- |
| 1 | ~~Las fotos de producto no se guardan~~ **Resuelto en local el 30/11/2026, falta desplegar** | `AlmacenLocal` guarda en el volumen `imagenes` de Docker, en WebP de 400, 800 y 1600 px; Nginx lo sirve y `respaldar.sh` lo respalda. Además, un editor en el navegador recorta y gira cada foto antes de subirla (anexo final del diseño). Probado en un proyecto de Docker aparte: las cuatro réplicas ven la misma foto, Nginx la sirve, y el respaldo y la restauración funcionan. **Pendiente del usuario:** actualizar en `CLAUDE.md` la regla «Van a Cloudinary, nunca al disco de la aplicación» (el asistente no tiene permiso para editarla) | Desplegar con autorización. Cloudinary sigue siendo opcional y manda si tiene credenciales |
| 1b | **Catálogo de ejemplo pobre y repetido** (**resuelto en local el 02/12/2026**: 12 productos por tienda; en el servidor sigue igual hasta volver a sembrar la VM) | `CatalogoSeeder`: 8 tiendas usan `GENERICO` (3 productos iguales), y todas tienen solo 3. Para que la demostración se vea real hace falta un catálogo propio por rubro, de 8 a 12 productos con descripciones. Cambiarlo en internet obliga a volver a sembrar: con `down -v` o borrando datos se pierde la cuenta del usuario y lo que haya creado, así que hay que planearlo con él y con un respaldo | Proponer y preguntar |
| 2 | Funciones por plan en la demostración | Café de Altura Antigua está en el plan Gratis, así que no muestra tipografías extra, redes ni WhatsApp. Para lucir la vitrina conviene subirla de plan desde Plataforma → Tiendas | Usuario |
| 3 | Ingreso con Google apagado en producción | Faltan `GOOGLE_CLIENT_ID` y `GOOGLE_CLIENT_SECRET`. La URI de retorno es `https://chapishopy.duckdns.org/cuenta/google/retorno`. Pasos en 7.4 | Usuario |
| 4 | Enlaces de rastreo de paquetería vacíos | `plataforma.transportistas`. El comprador ve la empresa y la guía, pero no un enlace | Usuario: necesita confirmar el formato de cada empresa |
| 5 | ~~Avisos de suscripción a direcciones `.test`~~ **Resuelto en local el 30/11/2026, falta desplegar** | `OmitirDominiosReservados` quita de todo correo los dominios que no existen (`.test`, `.example`, `.invalid`, `.localhost` y `example.com/.net/.org`), y si no queda nadie no lo envía. **Urgente en la VM:** las tiendas de prueba vencen el 11/12 y el aviso de 7 días sale el 4/12 | Desplegar antes del 4/12 |
| 6 | HSTS duplicado | La cabecera `Strict-Transport-Security` sale dos veces: la pone Laravel (`CabecerasSeguridad`) y la pone Caddy. Los navegadores la aceptan, así que es solo estética. Arreglarlo implica tocar el Caddyfile (`header >Strict-Transport-Security …`), y **eso está vetado sin preguntar** (decisión 20) | Preguntar |
| 7 | Precios de los planes | Provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449 | Usuario |
| 8 | HTTP/3 | Requiere abrir UDP 443 en el firewall de la VPC (guía, sección 2). Es opcional | Usuario |

**Fuera de la aplicación, en el equipo del usuario.** Su `.gitconfig` global tiene `http.sslverify false`
para todos los servidores. Se le recomendó limitarlo al GitLab institucional, con
`git config --global --unset http.sslverify` y
`git config --global http.https://gitlab.mindef.mil.gt/.sslVerify false`. Lo hace él, porque el
asistente no tiene permiso para esa prueba. Pregúntele si ya lo hizo.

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
| Credenciales de Cloudinary | Opcionales. Sin ellas, las fotos van al volumen `imagenes` (ver 7.1, punto 1) |
| Fuente oficial de códigos INE de municipio | Quedan vacíos |
| Precios definitivos de los planes | Provisionales: Gratis Q0, Emprendedor Q149, Comercio Q449 |

Lo que quedó sin confirmar del esquema FEL está en los anexos de las fases 6 y 7.

### 7.6 Historia del servidor (referencia)

- **Oracle Cloud se descartó** el 29/11 por «Capacidad insuficiente en la unidad VM.Standard.A1.Flex» en los tres dominios de Ashburn. La región de la cuenta no se puede cambiar. Azure for Students y DigitalOcean piden correo institucional. Si Google hubiera fallado, el plan B era Hetzner amd64.
- **Topes sin recortar:** dos réplicas de PHP y 6 400 MiB (5.3). En Google, 2 vCPU son dos hilos de un mismo núcleo, más o menos la mitad del procesador de Oracle.
- **Commits del 29/11:**
  - guía adaptada a Google Cloud (`318f8b3`);
  - Nginx que vuelve a resolver `app1` y `app2` (`2eb8a65`, que evita el 502 al recrear PHP sin recrear Nginx);
  - respaldo, restauración y mudanza (`4e745f2`).
- **Cómo se probó el respaldo (29/11, en local):**
  - 1 104 pedidos, y luego respaldo, `down -v` y restauración en 15 s;
  - `CHECKSUM TABLE` idéntico en las 52 tablas;
  - se rechazan un archivo truncado y una confirmación equivocada.
- **El 30/11**, en la VM real, `respaldar.sh` funcionó y la copia a la laptop pasó `sha256sum -c`. **La restauración todavía no se ha ensayado en la VM.**

## 8. Decisiones ya tomadas (no reabrir sin preguntar)

1. El correo de `users` es **único global**, no por tienda.
2. Roles:
   - `administrador`: gestiona catálogo y páginas igual que el dueño, pero no usuarios, datos de la tienda, apariencia ni credenciales;
   - `empleado`: solo consulta.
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
    marcada. El envío de campañas está pendiente de decidir (7.1).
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
48. **Nuestras ubicaciones** (03/12/2026): una página por tienda, activa por defecto y desactivable,
    con la ubicación de Mi tienda y las tiendas físicas (`puntos_retiro`, sin tabla nueva). Enlace en
    el menú de arriba, no solo en el pie (pedido del usuario).
50. **Armas y municiones, regla por categoría** (03/12/2026, elegida por el usuario entre: por
    categoría, toda armería nace en vitrina, o las dos). La categoría marcada «solo vitrina» manda
    sobre sus productos y subcategorías; desmarcarla no libera nada. El pedido revisa también la
    categoría. Cambio al modelo de datos autorizado con esa elección (`categorias.solo_vitrina`).
49. **Un solo editor** (03/12/2026, elegido por el usuario): Secciones, Estilo, Logo y Menú en una
    pantalla con un solo «Guardar y aplicar cambios» y Deshacer/Rehacer para todo. Hecha la primera
    etapa; la segunda está planeada en 7.1, pedido 7.
47. **Editor de logo en el navegador, sin dependencias** (03/12/2026). El logo sale en **PNG** (el JPEG
    pierde la transparencia) y su tamaño en el encabezado es una opción más de la personalización de
    la vitrina (lista blanca, sin tabla ni columna nueva). La posición (izquierda o centro) queda para
    la idea 2 del editor.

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
- **Blade.** Un `@php(...)` corto antes de un bloque `@php ... @endphp` rompe la compilación.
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
| `docs/despliegue.md` | Guía paso a paso de Google Cloud, DuckDNS, Caddy, la operación, el respaldo (8.1) y la mudanza (8.2) |
| `scripts/desplegar.sh`, `scripts/respaldar.sh`, `scripts/restaurar.sh` | Desplegar, respaldar la base y restaurarla, en la VM |
| `docs/prueba-de-carga.md` | Prueba k6: resultados, criterio de éxito en la VM y cómo repetirla |
| `docs/manual-de-usuario.md` | Manual para comercios, compradores y plataforma |
| `docs/documento-final.md` | Documento de entrega del proyecto |
| `docs/plan-fase-6.md` | Plan histórico de la facturación FEL |
| `docs/traspaso.md` | Este documento |
| `C:\Users\<usuario>\respaldos-chapishopy\` | Copias de los respaldos de la VM en la laptop (fuera del repositorio) |
