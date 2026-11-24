<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\Panel;
use App\Http\Controllers\Plataforma;
use App\Http\Controllers\RegistroTiendaController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sitio público
|--------------------------------------------------------------------------
*/

Route::get('/', InicioController::class)->name('inicio');

Route::middleware('guest:web')->group(function () {
    Route::get('registro', [RegistroTiendaController::class, 'create'])->name('registro.create');
    Route::post('registro', [RegistroTiendaController::class, 'store'])->middleware('throttle:registro')->name('registro.store');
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

    Route::middleware(['auth:web', 'auth.session', 'impersonacion'])->group(function () {
        Route::post('salir', [Panel\SesionController::class, 'destroy'])->name('salir');
        Route::post('impersonacion/finalizar', [Panel\ImpersonacionController::class, 'destroy'])->name('impersonacion.finalizar');

        Route::middleware(['tienda.activa', 'dos.factores:panel'])->group(function () {
            Route::get('/', Panel\TableroController::class)->name('inicio');

            Route::prefix('usuarios')->name('usuarios.')->controller(Panel\UsuarioController::class)->group(function () {
                Route::get('/', 'index')->middleware('can:viewAny,'.User::class)->name('index');
                Route::get('crear', 'create')->middleware('can:create,'.User::class)->name('create');
                Route::post('/', 'store')->middleware('can:create,'.User::class)->name('store');
                Route::get('{usuario}/editar', 'edit')->middleware('can:update,usuario')->name('edit');
                Route::put('{usuario}', 'update')->middleware('can:update,usuario')->name('update');
            });

            Route::get('tienda', [Panel\TiendaController::class, 'edit'])->name('tienda.edit');
            Route::put('tienda', [Panel\TiendaController::class, 'update'])->name('tienda.update');

            // Credenciales del dueño: fuera del alcance de una sesión de soporte.
            Route::middleware('sin.impersonacion')->group(function () {
                Route::get('perfil', [Panel\PerfilController::class, 'edit'])->name('perfil.edit');
                Route::put('perfil/contrasena', [Panel\PerfilController::class, 'actualizarContrasena'])->name('perfil.contrasena');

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
    });

    Route::middleware(['auth:plataforma', 'auth.session', 'dos.factores:plataforma'])->group(function () {
        Route::post('salir', [Plataforma\SesionController::class, 'destroy'])->name('salir');
        Route::get('/', Plataforma\TableroController::class)->name('inicio');

        Route::prefix('tiendas')->name('tiendas.')->controller(Plataforma\TiendaController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('crear', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{tienda}', 'show')->name('show');
            Route::patch('{tienda}/estado', 'cambiarEstado')->name('estado');
            Route::post('{tienda}/suscripcion', 'cambiarSuscripcion')->name('suscripcion');
        });
        Route::post('tiendas/{tienda}/impersonar', [Plataforma\ImpersonacionController::class, 'store'])->name('tiendas.impersonar');

        Route::get('impersonaciones', [Plataforma\ImpersonacionController::class, 'index'])->name('impersonaciones.index');
        Route::get('auditoria', [Plataforma\AuditoriaController::class, 'index'])->name('auditoria.index');
        Route::get('planes', [Plataforma\PlanController::class, 'index'])->name('planes.index');

        Route::get('perfil', [Plataforma\PerfilController::class, 'edit'])->name('perfil.edit');
        Route::put('perfil/contrasena', [Plataforma\PerfilController::class, 'actualizarContrasena'])->name('perfil.contrasena');

        Route::prefix('seguridad/dos-factores')->name('dos-factores.')->controller(Plataforma\DosFactoresController::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::post('/', 'store')->middleware('throttle:dos-factores')->name('store');
            Route::post('reiniciar', 'reiniciar')->name('reiniciar');
            Route::post('codigos', 'regenerarCodigos')->name('codigos');
            Route::delete('/', 'destroy')->name('destroy');
        });
    });
});
