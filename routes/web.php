<?php

use App\Enums\RolPlataforma;
use App\Http\Controllers\DirectorioController;
use App\Http\Controllers\InicioController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\Panel\Catalogo;
use App\Http\Controllers\PasarelaSimuladaController;
use App\Http\Controllers\Plataforma;
use App\Http\Controllers\RegistroTiendaController;
use App\Http\Controllers\Vitrina;
use App\Models\Campana;
use App\Models\CampoProducto;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Cupon;
use App\Models\Devolucion;
use App\Models\DocumentoFiscal;
use App\Models\Marca;
use App\Models\Pagina;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\Resena;
use App\Models\TarifaEnvio;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sitio público
|--------------------------------------------------------------------------
*/

Route::get('/', InicioController::class)->name('inicio');
Route::get('tiendas', DirectorioController::class)->middleware('throttle:busqueda')->name('directorio');

// Retorno único de Google para toda la plataforma: reenvía a la tienda donde empezó el ingreso.
Route::get('cuenta/google/retorno', [Vitrina\IngresoGoogleController::class, 'retorno'])->middleware('throttle:inicio-sesion')->name('cuenta.google.retorno');

Route::middleware('guest:web')->group(function () {
    Route::get('registro', [RegistroTiendaController::class, 'create'])->name('registro.create');
    Route::post('registro', [RegistroTiendaController::class, 'store'])->middleware('throttle:registro')->name('registro.store');
});

/*
|--------------------------------------------------------------------------
| Vitrina pública de cada tienda
|--------------------------------------------------------------------------
| La tienda sale de la URL (middleware tienda.publica) según la estrategia
| de plataforma.resolucion_tienda. Cambiar a subdominio es cambiar esa
| configuración: las rutas y los controladores son los mismos.
*/

$rutasVitrina = function () {
    Route::get('/', [Vitrina\CatalogoController::class, 'portada'])->name('portada');
    Route::get('productos', [Vitrina\CatalogoController::class, 'catalogo'])->name('catalogo');
    Route::get('categoria/{categoria}', [Vitrina\CatalogoController::class, 'categoria'])->name('categoria');
    Route::get('marca/{marca}', [Vitrina\CatalogoController::class, 'marca'])->name('marca');
    Route::get('producto/{producto}', [Vitrina\CatalogoController::class, 'producto'])->name('producto');
    Route::get('buscar', [Vitrina\CatalogoController::class, 'buscar'])->middleware('throttle:busqueda')->name('buscar');
    Route::get('paginas/{pagina}', [Vitrina\CatalogoController::class, 'pagina'])->name('pagina');
    Route::get('ubicaciones', Vitrina\UbicacionController::class)->name('ubicaciones');
    Route::get('feed.xml', Vitrina\FeedController::class)->middleware('throttle:busqueda')->name('feed');

    // Lo que muestra datos de un comprador no se guarda en caché.
    Route::middleware('sin.cache')->group(function () {
        // Quejas y sugerencias: el seguimiento es por enlace firmado (sin caducidad) y de esta tienda.
        Route::prefix('quejas')->name('quejas.')->controller(Vitrina\QuejaController::class)->group(function () {
            Route::get('nueva', 'create')->name('create');
            Route::post('/', 'store')->middleware('throttle:quejas')->name('store');
            Route::get('{solicitud}', 'show')->whereNumber('solicitud')->middleware('signed')->name('show');
            Route::post('{solicitud}/mensajes', 'responder')->whereNumber('solicitud')->middleware(['signed', 'throttle:quejas'])->name('responder');
        });

        // Baja de promociones: enlace firmado sin caducidad que llega en cada campaña. El comprador es de esta tienda.
        Route::get('promociones/baja/{cliente}', [Vitrina\BajaPromocionesController::class, 'show'])->whereNumber('cliente')->middleware('signed')->name('promociones.baja');
        Route::post('promociones/baja/{cliente}', [Vitrina\BajaPromocionesController::class, 'store'])->whereNumber('cliente')->middleware(['signed', 'throttle:contrasena']);

        // Cuenta del comprador: de esta tienda y solo de esta (guard "cliente" con el ámbito de la URL).
        Route::prefix('cuenta')->name('cuenta.')->controller(Vitrina\CuentaController::class)->group(function () {
            Route::middleware('cliente.invitado')->group(function () {
                Route::get('ingresar', 'ingresar')->name('ingresar');
                Route::post('ingresar', 'ingresarStore')->middleware('throttle:inicio-sesion')->name('ingresar.store');
                Route::get('registro', 'registro')->name('registro');
                Route::post('registro', 'registroStore')->middleware('throttle:registro')->name('registro.store');
                Route::get('recuperar', 'recuperar')->name('recuperar');
                Route::post('recuperar', 'recuperarStore')->middleware('throttle:contrasena')->name('recuperar.store');
                Route::get('google', [Vitrina\IngresoGoogleController::class, 'redirigir'])->middleware('throttle:inicio-sesion')->name('google');
                Route::get('google/completar', [Vitrina\IngresoGoogleController::class, 'completar'])->middleware('throttle:inicio-sesion')->name('google.completar');
            });
            // Enlaces firmados que llegan por correo.
            Route::get('verificar/{cliente}/{huella}', 'verificar')->middleware('signed')->name('verificar');
            Route::get('contrasena/{cliente}/{huella}', 'contrasena')->middleware('signed')->name('contrasena');
            Route::post('contrasena/{cliente}/{huella}', 'contrasenaStore')->middleware(['signed', 'throttle:contrasena'])->name('contrasena.store');
            Route::middleware('cliente.cuenta')->group(function () {
                Route::get('/', 'show')->name('show');
                Route::put('avisos', 'avisos')->name('avisos');
                Route::post('confirmacion', 'reenviarConfirmacion')->middleware('throttle:contrasena')->name('confirmacion');
                Route::post('salir', 'salir')->name('salir');
                // Perfil: datos, direcciones guardadas y contraseña. Las direcciones se buscan por el cliente de la sesión.
                Route::put('datos', [Vitrina\PerfilController::class, 'datos'])->name('datos');
                Route::post('direcciones', [Vitrina\PerfilController::class, 'agregarDireccion'])->middleware('throttle:carrito')->name('direcciones.store');
                Route::put('direcciones/{direccion}', [Vitrina\PerfilController::class, 'actualizarDireccion'])->whereNumber('direccion')->name('direcciones.update');
                Route::delete('direcciones/{direccion}', [Vitrina\PerfilController::class, 'eliminarDireccion'])->whereNumber('direccion')->name('direcciones.destroy');
                Route::put('seguridad', [Vitrina\PerfilController::class, 'contrasena'])->middleware('throttle:contrasena')->name('seguridad');
                Route::delete('/', [Vitrina\PerfilController::class, 'cerrar'])->middleware('throttle:contrasena')->name('cerrar');
                // Lista de deseos: el favorito a quitar lo encuentra el ámbito de tienda y lo autoriza su policy.
                Route::get('favoritos', [Vitrina\FavoritoController::class, 'index'])->name('favoritos');
            });
        });

        // «Avísame cuando haya»: el aviso a cancelar lo encuentra el ámbito de tienda y lo autoriza su policy.
        Route::middleware('cliente.cuenta')->prefix('avisos-existencia')->name('avisos-existencia.')->controller(Vitrina\AvisoExistenciaController::class)->group(function () {
            Route::post('/', 'store')->middleware('throttle:carrito')->name('store');
            Route::delete('{aviso}', 'destroy')->whereNumber('aviso')->middleware('throttle:carrito')->name('destroy');
        });

        Route::middleware('cliente.cuenta')->prefix('favoritos')->name('favoritos.')->controller(Vitrina\FavoritoController::class)->group(function () {
            Route::post('/', 'store')->middleware('throttle:carrito')->name('store');
            Route::delete('{favorito}', 'destroy')->whereNumber('favorito')->middleware('throttle:carrito')->name('destroy');
        });

        Route::prefix('carrito')->name('carrito.')->controller(Vitrina\CarritoController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::middleware('throttle:carrito')->group(function () {
                Route::post('items', 'agregar')->name('agregar');
                Route::patch('items/{item}', 'actualizar')->whereNumber('item')->name('actualizar');
                Route::delete('items/{item}', 'quitar')->whereNumber('item')->name('quitar');
            });
        });

        // Comprar exige cuenta en esta tienda (decisión del usuario, 02/12/2026); mirar y llenar el carrito, no.
        Route::prefix('checkout')->name('checkout.')->middleware('cliente.cuenta')->controller(Vitrina\CheckoutController::class)->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/', 'store')->middleware('throttle:checkout')->name('store');
            Route::get('cotizacion', 'cotizar')->middleware('throttle:carrito')->name('cotizar');
            Route::get('nit', Vitrina\ConsultaNitController::class)->middleware('throttle:consulta-nit')->name('nit');
        });

        // Enlace firmado con caducidad: nadie recorre pedidos ajenos cambiando el número.
        Route::prefix('pedidos/{numero}')->whereNumber('numero')->middleware('signed')->controller(Vitrina\PedidoController::class)->group(function () {
            Route::get('/', 'show')->name('pedido.show');
            Route::post('comprobante', 'subirComprobante')->middleware('throttle:imagenes-vitrina')->name('pedido.comprobante');
            Route::get('pagar', 'pagarConTarjeta')->middleware('throttle:checkout')->name('pedido.pagar');
            Route::get('factura', 'factura')->middleware('throttle:checkout')->name('pedido.factura');
            Route::post('resenas', 'resenar')->middleware('throttle:checkout')->name('pedido.resena');
            Route::post('volver-a-comprar', 'volverAComprar')->middleware('throttle:carrito')->name('pedido.volver-a-comprar');
            Route::get('notas/{documento}', 'notaDeCredito')->whereNumber('documento')->middleware('throttle:checkout')->name('pedido.nota');
        });
    });
};

$grupoVitrina = config('plataforma.resolucion_tienda') === 'subdominio'
    ? Route::domain('{tienda}.'.config('plataforma.dominio_base'))
    : Route::prefix('tienda/{tienda}');

$grupoVitrina->where(['tienda' => '[a-z0-9]+(?:-[a-z0-9]+)*'])
    ->middleware('tienda.publica')
    ->name('vitrina.')
    ->group($rutasVitrina);

/*
|--------------------------------------------------------------------------
| Pasarela simulada
|--------------------------------------------------------------------------
| La "página de la pasarela" del simulador. Solo existe con
| config('pasarela.simulador'); el controlador responde 404 si no.
*/

Route::prefix('pasarela-simulada/{referencia}')->name('pasarela-simulada.')->middleware(['sin.cache', 'throttle:checkout'])
    ->controller(PasarelaSimuladaController::class)->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/', 'resolver')->name('resolver');
    });

/*
|--------------------------------------------------------------------------
| Panel del comercio (guard web)
|--------------------------------------------------------------------------
| La tienda activa sale del usuario autenticado (middleware tienda.activa),
| nunca de la URL ni del formulario.
*/

Route::prefix('panel')->name('panel.')->group(function () {
    Route::middleware('guest:web')->group(function () {
        Route::get('ingresar', [Panel\SesionController::class, 'create'])->name('ingresar');
        Route::post('ingresar', [Panel\SesionController::class, 'store'])->middleware('throttle:inicio-sesion')->name('ingresar.store');
        Route::get('ingresar/verificacion', [Panel\DesafioDosFactoresController::class, 'create'])->name('desafio');
        Route::post('ingresar/verificacion', [Panel\DesafioDosFactoresController::class, 'store'])->middleware('throttle:dos-factores')->name('desafio.store');

        Route::get('contrasena/olvido', [Panel\ContrasenaController::class, 'solicitar'])->name('contrasena.solicitar');
        Route::post('contrasena/olvido', [Panel\ContrasenaController::class, 'enviar'])->middleware('throttle:contrasena')->name('contrasena.enviar');
        Route::get('contrasena/restablecer/{token}', [Panel\ContrasenaController::class, 'restablecer'])->name('contrasena.restablecer');
        Route::post('contrasena/restablecer', [Panel\ContrasenaController::class, 'actualizar'])->middleware('throttle:contrasena')->name('contrasena.actualizar');
    });

    Route::middleware(['auth:web', 'auth.session', 'sesion.acceso:web', 'impersonacion', 'sin.cache'])->group(function () {
        Route::post('salir', [Panel\SesionController::class, 'destroy'])->name('salir');
        Route::post('impersonacion/finalizar', [Panel\ImpersonacionController::class, 'destroy'])->name('impersonacion.finalizar');

        Route::middleware(['tienda.activa', 'dos.factores:panel', 'contrasena.propia'])->group(function () {
            Route::get('/', Panel\TableroController::class)->name('inicio');
            // Dueño y administrador (lo decide TiendaPolicy en el Form Request).
            Route::get('estadisticas', Panel\EstadisticasController::class)->middleware('panel.desbloqueo:ventas')->name('estadisticas');

            Route::prefix('notificaciones')->name('notificaciones.')->controller(Panel\NotificacionController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('recientes', 'recientes')->middleware('throttle:campanita')->name('recientes');
                Route::post('leer-todas', 'leerTodas')->name('leer-todas');
                Route::post('{notificacion}/abrir', 'abrir')->whereUuid('notificacion')->name('abrir');
            });

            Route::prefix('usuarios')->middleware('panel.desbloqueo:vitrina')->name('usuarios.')->controller(Panel\UsuarioController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.User::class)->name('index');
                Route::get('crear', 'create')->middleware('can:create,'.User::class)->name('create');
                Route::post('/', 'store')->middleware('can:create,'.User::class)->name('store');
                Route::get('{usuario}/editar', 'edit')->middleware('can:update,usuario')->name('edit');
                Route::put('{usuario}', 'update')->middleware('can:update,usuario')->name('update');
            });

            Route::get('tienda', [Panel\TiendaController::class, 'edit'])->name('tienda.edit');
            Route::put('tienda', [Panel\TiendaController::class, 'update'])->name('tienda.update');
            Route::put('tienda/enlace', [Panel\TiendaController::class, 'enlace'])->name('tienda.enlace');
            Route::put('tienda/ubicaciones', [Panel\TiendaController::class, 'ubicaciones'])->name('tienda.ubicaciones');
            Route::put('tienda/aviso-stock', [Panel\TiendaController::class, 'avisoStock'])->name('tienda.aviso-stock');
            Route::post('tienda/publicar', [Panel\TiendaController::class, 'publicar'])->name('tienda.publicar');
            Route::post('tienda/ocultar', [Panel\TiendaController::class, 'ocultar'])->name('tienda.ocultar');

            // Asistente de inicio: una tarea por pantalla (solo el dueño, lo decide la policy en el controlador).
            Route::prefix('asistente')->name('asistente.')->controller(Panel\AsistenteInicioController::class)->group(function () {
                Route::post('tienda', 'tienda')->name('tienda');
                Route::post('estilo', 'estilo')->middleware(['panel.desbloqueo:vitrina', 'throttle:imagenes'])->name('estilo');
                Route::post('portada', 'portada')->middleware(['panel.desbloqueo:vitrina', 'throttle:imagenes'])->name('portada');
                Route::post('categoria', 'categoria')->middleware('panel.desbloqueo:categorias')->name('categoria');
                Route::delete('categoria/{categoria}', 'quitarCategoria')->whereNumber('categoria')->middleware(['panel.desbloqueo:categorias', 'can:delete,categoria'])->name('categoria.quitar');
                Route::post('producto', 'producto')->middleware(['panel.desbloqueo:catalogo', 'throttle:imagenes'])->name('producto');
                Route::post('entrega', 'entrega')->middleware('panel.desbloqueo:entregas')->name('entrega');
                Route::post('cobro', 'cobro')->middleware('panel.desbloqueo:entregas')->name('cobro');
                Route::post('abrir', 'abrir')->name('abrir');
                Route::get('{paso?}', 'mostrar')->whereAlpha('paso')->name('mostrar');
            });

            // Ventas: pedidos, envíos y cupones.
            Route::prefix('pedidos')->middleware('panel.desbloqueo:ventas')->name('pedidos.')->controller(Panel\PedidoController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Pedido::class)->name('index');
                // Antes de {pedido}: «hojas» no es un número de pedido.
                Route::get('hojas', 'hojas')->middleware('can:viewAny,'.Pedido::class)->name('hojas');
                Route::get('{pedido}', 'show')->middleware('can:view,pedido')->name('show');
                // Todo el equipo entra; qué estado puede elegir cada rol lo decide CambiarEstadoPedidoRequest.
                Route::patch('{pedido}/estado', 'cambiarEstado')->middleware('can:despachar,pedido')->name('estado');
                Route::get('{pedido}/hoja', 'hoja')->middleware('can:view,pedido')->name('hoja');
            });
            // La imagen del comprobante la ve quien ve el pedido; validarlo pide poder cambiarlo.
            Route::get('pedidos/{pedido}/comprobantes/{comprobante}/imagen/{ancho}', [Panel\ComprobanteController::class, 'imagen'])
                ->whereIn('ancho', ['400', '800', '1600'])->middleware(['panel.desbloqueo:ventas', 'can:view,pedido'])->name('comprobantes.imagen');
            Route::prefix('pedidos/{pedido}/comprobantes/{comprobante}')->name('comprobantes.')->middleware(['panel.desbloqueo:ventas', 'can:update,pedido'])
                ->controller(Panel\ComprobanteController::class)->group(function () {
                    Route::post('validar', 'validar')->name('validar');
                    Route::post('rechazar', 'rechazar')->name('rechazar');
                });

            // Devoluciones: todo el equipo consulta; dueño y administrador registran, aprueban y reembolsan.
            Route::get('devoluciones', [Panel\DevolucionController::class, 'index'])->middleware(['panel.desbloqueo:ventas', 'can:viewAny,'.Devolucion::class])->name('devoluciones.index');
            Route::post('pedidos/{pedido}/devoluciones', [Panel\DevolucionController::class, 'store'])->middleware(['panel.desbloqueo:ventas', 'can:update,pedido'])->name('devoluciones.store');
            Route::prefix('devoluciones/{devolucion}')->name('devoluciones.')->middleware(['panel.desbloqueo:ventas', 'can:update,devolucion'])
                ->controller(Panel\DevolucionController::class)->group(function () {
                    Route::post('aprobar', 'aprobar')->name('aprobar');
                    Route::post('rechazar', 'rechazar')->name('rechazar');
                    Route::post('reembolso', 'reembolso')->name('reembolso');
                });

            // Clientes: todo el equipo consulta; nadie edita los datos del comprador.
            Route::get('clientes', [Panel\ClienteController::class, 'index'])->middleware(['panel.desbloqueo:ventas', 'can:viewAny,'.Cliente::class])->name('clientes.index');
            Route::get('clientes/{cliente}', [Panel\ClienteController::class, 'show'])->middleware(['panel.desbloqueo:ventas', 'can:view,cliente'])->name('clientes.show');

            // Exportar a Excel: dueño y administrador (lo decide TiendaPolicy::exportar en cada Form Request).
            Route::prefix('exportar')->name('exportar.')->middleware('throttle:exportaciones')->controller(Panel\ExportacionController::class)->group(function () {
                Route::get('pedidos', 'pedidos')->middleware('panel.desbloqueo:ventas')->name('pedidos');
                Route::get('clientes', 'clientes')->middleware('panel.desbloqueo:ventas')->name('clientes');
                Route::get('productos', 'productos')->middleware('panel.desbloqueo:catalogo')->name('productos');
                Route::get('contabilidad', 'contabilidad')->middleware('panel.desbloqueo:ventas')->name('contabilidad');
            });

            // Campañas por correo: todo el equipo consulta; dueño y administrador escriben, prueban y envían.
            Route::prefix('campanas')->name('campanas.')->middleware('panel.desbloqueo:ventas')->controller(Panel\CampanaController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Campana::class)->name('index');
                Route::get('crear', 'create')->middleware('can:create,'.Campana::class)->name('create');
                Route::post('/', 'store')->middleware('can:create,'.Campana::class)->name('store');
                Route::get('{campana}', 'show')->middleware('can:view,campana')->name('show');
                Route::get('{campana}/editar', 'edit')->middleware('can:update,campana')->name('edit');
                Route::put('{campana}', 'update')->middleware('can:update,campana')->name('update');
                Route::post('{campana}/prueba', 'prueba')->middleware(['can:update,campana', 'throttle:contrasena'])->name('prueba');
                Route::post('{campana}/enviar', 'enviar')->middleware('can:update,campana')->name('enviar');
            });

            // Reseñas: todo el equipo las ve; dueño y administrador las moderan.
            Route::get('resenas', [Panel\ResenaController::class, 'index'])->middleware(['panel.desbloqueo:ventas', 'can:viewAny,'.Resena::class])->name('resenas.index');
            Route::prefix('resenas/{resena}')->name('resenas.')->middleware(['panel.desbloqueo:ventas', 'can:update,resena'])
                ->controller(Panel\ResenaController::class)->group(function () {
                    Route::post('aprobar', 'aprobar')->name('aprobar');
                    Route::post('rechazar', 'rechazar')->name('rechazar');
                    Route::post('responder', 'responder')->name('responder');
                });

            // Soporte y quejas: registro de plataforma; SolicitudSoportePolicy deja ver solo los de esta tienda.
            Route::prefix('soporte')->name('soporte.')->controller(Panel\SoporteController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('nueva', 'create')->name('create');
                Route::post('/', 'store')->middleware('throttle:carrito')->name('store');
                Route::get('{solicitud}', 'show')->whereNumber('solicitud')->middleware('can:view,solicitud')->name('show');
                Route::post('{solicitud}/mensajes', 'responder')->whereNumber('solicitud')->middleware(['can:responder,solicitud', 'throttle:carrito'])->name('responder');
            });

            // Facturación: todo el equipo consulta y descarga; dueño y administrador reintentan.
            Route::prefix('documentos')->middleware('panel.desbloqueo:ventas')->name('documentos.')->controller(Panel\DocumentoFiscalController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.DocumentoFiscal::class)->name('index');
                Route::get('{documento}/pdf', 'pdf')->middleware('can:view,documento')->name('pdf');
                Route::get('{documento}/xml', 'xml')->middleware('can:view,documento')->name('xml');
                Route::post('{documento}/reintentar', 'reintentar')->middleware('can:update,documento')->name('reintentar');
            });

            // Cobros: solo el dueño (lo decide TiendaPolicy). Las credenciales, además, fuera de una sesión de soporte.
            Route::get('pagos', [Panel\PagoController::class, 'edit'])->middleware('panel.desbloqueo:entregas')->name('pagos.edit');
            Route::put('pagos/metodos', [Panel\PagoController::class, 'guardarMetodos'])->middleware('panel.desbloqueo:entregas')->name('pagos.metodos');
            Route::put('pagos/credenciales', [Panel\PagoController::class, 'guardarCredenciales'])->middleware(['panel.desbloqueo:entregas', 'sin.impersonacion'])->name('pagos.credenciales');

            Route::prefix('envios')->middleware('panel.desbloqueo:entregas')->controller(Panel\EnvioController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.TarifaEnvio::class)->name('envios.index');
                Route::post('tarifas', 'guardarTarifa')->middleware('can:create,'.TarifaEnvio::class)->name('tarifas.store');
                Route::get('tarifas/{tarifa}/editar', 'editarTarifa')->middleware('can:update,tarifa')->name('tarifas.edit');
                Route::put('tarifas/{tarifa}', 'actualizarTarifa')->middleware('can:update,tarifa')->name('tarifas.update');
                Route::get('puntos/crear', 'crearPunto')->middleware('can:create,'.PuntoRetiro::class)->name('puntos-retiro.create');
                Route::post('puntos', 'guardarPunto')->middleware('can:create,'.PuntoRetiro::class)->name('puntos-retiro.store');
                Route::get('puntos/{punto}/editar', 'editarPunto')->middleware('can:update,punto')->name('puntos-retiro.edit');
                Route::put('puntos/{punto}', 'actualizarPunto')->middleware('can:update,punto')->name('puntos-retiro.update');
            });

            Route::prefix('cupones')->middleware('panel.desbloqueo:vitrina')->name('cupones.')->controller(Panel\CuponController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Cupon::class)->name('index');
                Route::get('crear', 'create')->middleware('can:create,'.Cupon::class)->name('create');
                Route::post('/', 'store')->middleware('can:create,'.Cupon::class)->name('store');
                Route::get('{cupon}/editar', 'edit')->middleware('can:update,cupon')->name('edit');
                Route::put('{cupon}', 'update')->middleware('can:update,cupon')->name('update');
            });

            // Vitrina: apariencia (solo el dueño, lo decide la policy) y páginas de contenido.
            Route::get('apariencia', [Panel\AparienciaController::class, 'edit'])->middleware('panel.desbloqueo:vitrina')->name('apariencia.edit');
            Route::put('apariencia', [Panel\AparienciaController::class, 'update'])->middleware(['panel.desbloqueo:vitrina', 'throttle:imagenes'])->name('apariencia.update');
            Route::get('menu', [Panel\MenuVitrinaController::class, 'edit'])->middleware('panel.desbloqueo:vitrina')->name('menu.edit');
            Route::put('menu', [Panel\MenuVitrinaController::class, 'update'])->middleware('panel.desbloqueo:vitrina')->name('menu.update');

            // Editor de la página de inicio (solo el dueño, lo decide la policy en el controlador).
            Route::prefix('editor')->middleware('panel.desbloqueo:vitrina')->name('editor.')->controller(Panel\EditorTiendaController::class)->group(function () {
                Route::get('/', 'edit')->name('edit');
                Route::put('/', 'update')->name('update');
                Route::post('vista-previa', 'vistaPrevia')->middleware('throttle:editor-vista-previa')->name('vista-previa');
                Route::post('imagenes', 'subirImagen')->middleware('throttle:imagenes')->name('imagenes');
                Route::post('logo', 'subirLogo')->middleware('throttle:imagenes')->name('logo');
                Route::post('logo/sin-fondo', 'quitarFondoLogo')->middleware('throttle:imagenes')->name('logo-sin-fondo');
            });

            Route::prefix('paginas')->middleware('panel.desbloqueo:vitrina')->name('paginas.')->controller(Panel\PaginaController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Pagina::class)->name('index');
                Route::get('crear', 'create')->middleware('can:create,'.Pagina::class)->name('create');
                Route::post('/', 'store')->middleware('can:create,'.Pagina::class)->name('store');
                Route::post('vista-previa', 'vistaPrevia')->middleware(['can:create,'.Pagina::class, 'throttle:vista-previa'])->name('vista-previa');
                Route::get('{pagina}/editar', 'edit')->middleware('can:update,pagina')->name('edit');
                Route::put('{pagina}', 'update')->middleware('can:update,pagina')->name('update');
                Route::delete('{pagina}', 'destroy')->middleware('can:delete,pagina')->name('destroy');
            });

            // Páginas armadas con secciones: el mismo editor visual de la página de inicio.
            Route::prefix('paginas/{pagina}/secciones')->name('paginas.secciones.')->controller(Panel\PaginaSeccionesController::class)
                ->middleware(['panel.desbloqueo:vitrina', 'can:update,pagina'])->group(function () {
                    Route::get('/', 'edit')->name('edit');
                    Route::put('/', 'update')->name('update');
                    Route::post('vista-previa', 'vistaPrevia')->middleware('throttle:editor-vista-previa')->name('vista-previa');
                    Route::post('imagenes', 'subirImagen')->middleware('throttle:imagenes')->name('imagenes');
                });

            // Catálogo. Las rutas anidadas usan scopeBindings: /productos/A/variantes/{de B} no existe.
            Route::prefix('marcas')->middleware('panel.desbloqueo:catalogo')->name('marcas.')->controller(Catalogo\MarcaController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Marca::class)->name('index');
                Route::post('/', 'store')->middleware('can:create,'.Marca::class)->name('store');
                Route::get('{marca}/editar', 'edit')->middleware('can:update,marca')->name('edit');
                Route::put('{marca}', 'update')->middleware('can:update,marca')->name('update');
                Route::delete('{marca}', 'destroy')->middleware('can:delete,marca')->name('destroy');
            });

            Route::prefix('campos')->middleware('panel.desbloqueo:catalogo')->name('campos.')->controller(Catalogo\CampoProductoController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.CampoProducto::class)->name('index');
                Route::post('/', 'store')->middleware('can:create,'.CampoProducto::class)->name('store');
                Route::put('{campo}', 'update')->middleware('can:update,campo')->name('update');
                Route::delete('{campo}', 'destroy')->middleware('can:delete,campo')->name('destroy');
            });

            Route::prefix('categorias')->middleware('panel.desbloqueo:categorias')->name('categorias.')->controller(Catalogo\CategoriaController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.Categoria::class)->name('index');
                Route::post('/', 'store')->middleware('can:create,'.Categoria::class)->name('store');
                Route::get('{categoria}/editar', 'edit')->middleware('can:update,categoria')->name('edit');
                Route::put('{categoria}', 'update')->middleware('can:update,categoria')->name('update');
                Route::delete('{categoria}', 'destroy')->middleware('can:delete,categoria')->name('destroy');
            });

            Route::prefix('productos')->middleware('panel.desbloqueo:catalogo')->name('productos.')->group(function () {
                Route::controller(Catalogo\ProductoController::class)->group(function () {
                    Route::get('/', 'index')->middleware('can:viewAny,'.Producto::class)->name('index');
                    Route::get('crear', 'create')->middleware('can:create,'.Producto::class)->name('create');
                    Route::post('/', 'store')->middleware('can:create,'.Producto::class)->name('store');
                    Route::get('{producto}/editar', 'edit')->middleware('can:update,producto')->name('edit');
                    Route::put('{producto}', 'update')->middleware('can:update,producto')->name('update');
                    Route::delete('{producto}', 'destroy')->middleware('can:delete,producto')->name('destroy');
                    Route::post('{producto}/publicar', 'publicar')->middleware('can:update,producto')->name('publicar');
                    Route::post('{producto}/despublicar', 'despublicar')->middleware('can:update,producto')->name('despublicar');
                });

                Route::middleware('can:update,producto')->scopeBindings()->group(function () {
                    Route::post('{producto}/opciones', [Catalogo\OpcionController::class, 'store'])->name('opciones.store');
                    Route::post('{producto}/opciones/{opcion}/valores', [Catalogo\OpcionController::class, 'agregarValores'])->name('opciones.valores');
                    Route::delete('{producto}/opciones/{opcion}', [Catalogo\OpcionController::class, 'destroy'])->name('opciones.destroy');

                    Route::post('{producto}/variantes/generar', [Catalogo\VarianteController::class, 'generar'])->name('variantes.generar');
                    Route::put('{producto}/variantes', [Catalogo\VarianteController::class, 'actualizar'])->name('variantes.actualizar');
                    Route::delete('{producto}/variantes/{variante}', [Catalogo\VarianteController::class, 'destroy'])->name('variantes.destroy');

                    Route::post('{producto}/imagenes', [Catalogo\ImagenController::class, 'store'])->middleware('throttle:imagenes')->name('imagenes.store');
                    Route::delete('{producto}/imagenes/{imagen}', [Catalogo\ImagenController::class, 'destroy'])->name('imagenes.destroy');
                });
            });

            // Credenciales del dueño: fuera del alcance de una sesión de soporte.
            Route::middleware('sin.impersonacion')->group(function () {
                Route::get('perfil', [Panel\PerfilController::class, 'edit'])->name('perfil.edit');
                Route::put('perfil/contrasena', [Panel\PerfilController::class, 'actualizarContrasena'])->name('perfil.contrasena');
                Route::delete('perfil/sesiones', [Panel\PerfilController::class, 'cerrarOtrasSesiones'])->name('perfil.sesiones.destroy-otras');
                Route::delete('perfil/sesiones/{sesion}', [Panel\PerfilController::class, 'cerrarSesion'])->whereNumber('sesion')->name('perfil.sesiones.destroy');

                Route::prefix('seguridad/dos-factores')->name('dos-factores.')->controller(Panel\DosFactoresController::class)->group(function () {
                    Route::get('/', 'edit')->name('edit');
                    Route::post('/', 'store')->middleware('throttle:dos-factores')->name('store');
                    Route::post('reiniciar', 'reiniciar')->name('reiniciar');
                    Route::post('codigos', 'regenerarCodigos')->name('codigos');
                    Route::delete('/', 'destroy')->name('destroy');
                });
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Plataforma (guard plataforma)
|--------------------------------------------------------------------------
| No existe ruta que consulte datos de tiendas sin ámbito: para operar una
| tienda se impersona, con motivo y caducidad.
*/

Route::prefix('plataforma')->name('plataforma.')->group(function () {
    Route::middleware('guest:plataforma')->group(function () {
        Route::get('ingresar', [Plataforma\SesionController::class, 'create'])->name('ingresar');
        Route::post('ingresar', [Plataforma\SesionController::class, 'store'])->middleware('throttle:inicio-sesion')->name('ingresar.store');
        Route::get('ingresar/verificacion', [Plataforma\DesafioDosFactoresController::class, 'create'])->name('desafio');
        Route::post('ingresar/verificacion', [Plataforma\DesafioDosFactoresController::class, 'store'])->middleware('throttle:dos-factores')->name('desafio.store');

        Route::get('contrasena/olvido', [Plataforma\ContrasenaController::class, 'solicitar'])->name('contrasena.solicitar');
        Route::post('contrasena/olvido', [Plataforma\ContrasenaController::class, 'enviar'])->middleware('throttle:contrasena')->name('contrasena.enviar');
        Route::get('contrasena/restablecer/{token}', [Plataforma\ContrasenaController::class, 'restablecer'])->name('contrasena.restablecer');
        Route::post('contrasena/restablecer', [Plataforma\ContrasenaController::class, 'actualizar'])->middleware('throttle:contrasena')->name('contrasena.actualizar');
    });

    // Ver es común a todo el equipo; cada acción que cambia algo exige el permiso de su rol (RolPlataforma).
    Route::middleware(['auth:plataforma', 'plataforma.activa', 'auth.session', 'sesion.acceso:plataforma', 'dos.factores:plataforma', 'sin.cache'])->group(function () {
        Route::post('salir', [Plataforma\SesionController::class, 'destroy'])->name('salir');
        Route::get('/', Plataforma\TableroController::class)->name('inicio');
        // Agregados de todas las tiendas, recorridas dentro de su ámbito: solo el superadministrador.
        Route::get('estadisticas', Plataforma\EstadisticasController::class)->middleware('can:'.RolPlataforma::FINANZAS)->name('estadisticas');

        Route::prefix('notificaciones')->name('notificaciones.')->controller(Plataforma\NotificacionController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('recientes', 'recientes')->middleware('throttle:campanita')->name('recientes');
            Route::post('leer-todas', 'leerTodas')->name('leer-todas');
            Route::post('{notificacion}/abrir', 'abrir')->whereUuid('notificacion')->name('abrir');
        });

        // Botón flotante de la demostración: solo el superadministrador.
        Route::prefix('demostracion')->name('demostracion.')->controller(Plataforma\DemostracionController::class)
            ->middleware('can:'.RolPlataforma::TIENDAS)->group(function () {
                Route::post('cargar', 'cargar')->middleware('throttle:6,1')->name('cargar');
                Route::patch('visibilidad', 'visibilidad')->name('visibilidad');
            });

        Route::prefix('tiendas')->name('tiendas.')->controller(Plataforma\TiendaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::middleware('can:'.RolPlataforma::TIENDAS)->group(function () {
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::patch('{tienda}/estado', 'cambiarEstado')->name('estado');
                Route::post('{tienda}/suscripcion', 'cambiarSuscripcion')->name('suscripcion');
                // Solo usuarios de esa tienda: otro da 404 (scopeBindings).
                Route::put('{tienda}/usuarios/{usuario}/contrasena', 'restablecerContrasena')
                    ->whereNumber('usuario')->scopeBindings()->name('usuarios.contrasena');
            });
            Route::get('{tienda}', 'show')->name('show');
        });
        Route::post('tiendas/{tienda}/impersonar', [Plataforma\ImpersonacionController::class, 'store'])
            ->middleware('can:'.RolPlataforma::IMPERSONAR)->name('tiendas.impersonar');
        Route::post('tiendas/{tienda}/dos-factores', [Plataforma\TiendaController::class, 'reiniciarDosFactores'])
            ->middleware('can:'.RolPlataforma::SOPORTE)->name('tiendas.dos-factores');

        Route::prefix('equipo')->name('equipo.')->controller(Plataforma\EquipoController::class)
            ->middleware('can:'.RolPlataforma::EQUIPO)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{administrador}/editar', 'edit')->whereNumber('administrador')->name('edit');
                Route::put('{administrador}', 'update')->whereNumber('administrador')->name('update');
                Route::patch('{administrador}/estado', 'cambiarEstado')->whereNumber('administrador')->name('estado');
                Route::put('{administrador}/contrasena', 'restablecerContrasena')->whereNumber('administrador')->name('contrasena');
            });

        // Bandeja de soporte: todo el equipo la ve; responder y cambiar estado exige el permiso de soporte.
        Route::prefix('soporte')->name('soporte.')->controller(Plataforma\SoporteController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('{solicitud}', 'show')->whereNumber('solicitud')->name('show');
            Route::middleware('can:'.RolPlataforma::SOPORTE)->group(function () {
                Route::post('{solicitud}/mensajes', 'responder')->whereNumber('solicitud')->name('responder');
                Route::patch('{solicitud}', 'update')->whereNumber('solicitud')->name('update');
            });
        });

        Route::prefix('comunicados')->name('comunicados.')->controller(Plataforma\ComunicadoController::class)
            ->middleware('can:'.RolPlataforma::COMUNICADOS)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::patch('{comunicado}/retirar', 'retirar')->whereNumber('comunicado')->name('retirar');
            });

        // Finanzas de la plataforma: solo el superadministrador, incluso para ver.
        Route::prefix('finanzas')->name('finanzas.')->middleware('can:'.RolPlataforma::FINANZAS)->group(function () {
            Route::get('/', [Plataforma\FinanzasController::class, 'index'])->name('index');
            Route::get('simulador', [Plataforma\FinanzasController::class, 'simulador'])->name('simulador');
            Route::get('reporte', [Plataforma\FinanzasController::class, 'reporte'])->middleware('throttle:10,1')->name('reporte');

            Route::prefix('cobros')->name('cobros.')->controller(Plataforma\CobroSuscripcionController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::patch('{cobro}/anular', 'anular')->whereNumber('cobro')->name('anular');
            });

            Route::prefix('gastos')->name('gastos.')->controller(Plataforma\GastoPlataformaController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::get('{gasto}/editar', 'edit')->whereNumber('gasto')->name('edit');
                Route::put('{gasto}', 'update')->whereNumber('gasto')->name('update');
                Route::delete('{gasto}', 'destroy')->whereNumber('gasto')->name('destroy');
            });
        });

        Route::get('impersonaciones', [Plataforma\ImpersonacionController::class, 'index'])->name('impersonaciones.index');
        Route::get('auditoria', [Plataforma\AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::prefix('planes')->name('planes.')->controller(Plataforma\PlanController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::middleware('can:'.RolPlataforma::PLANES)->group(function () {
                Route::get('crear', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{plan}/editar', 'edit')->whereNumber('plan')->name('edit');
                Route::put('{plan}', 'update')->whereNumber('plan')->name('update');
            });
        });

        Route::get('perfil', [Plataforma\PerfilController::class, 'edit'])->name('perfil.edit');
        Route::put('perfil/contrasena', [Plataforma\PerfilController::class, 'actualizarContrasena'])->name('perfil.contrasena');
        Route::delete('perfil/sesiones', [Plataforma\PerfilController::class, 'cerrarOtrasSesiones'])->name('perfil.sesiones.destroy-otras');
        Route::delete('perfil/sesiones/{sesion}', [Plataforma\PerfilController::class, 'cerrarSesion'])->whereNumber('sesion')->name('perfil.sesiones.destroy');

        Route::prefix('seguridad/dos-factores')->name('dos-factores.')->controller(Plataforma\DosFactoresController::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::post('/', 'store')->middleware('throttle:dos-factores')->name('store');
            Route::post('reiniciar', 'reiniciar')->name('reiniciar');
            Route::post('codigos', 'regenerarCodigos')->name('codigos');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });
});
