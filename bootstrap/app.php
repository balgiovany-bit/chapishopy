<?php

use App\Enums\EventoAuditoria;
use App\Http\Middleware\BloquearDuranteImpersonacion;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\ControlarImpersonacion;
use App\Http\Middleware\EvitarCache;
use App\Http\Middleware\ExigirAdministradorActivo;
use App\Http\Middleware\ExigirContrasenaPropia;
use App\Http\Middleware\ExigirCuentaCliente;
use App\Http\Middleware\ExigirDosFactores;
use App\Http\Middleware\ExigirGrupoDesbloqueado;
use App\Http\Middleware\ExigirUtf8Valido;
use App\Http\Middleware\ForzarHttps;
use App\Http\Middleware\RedirigirClienteConSesion;
use App\Http\Middleware\ResolverTiendaActiva;
use App\Http\Middleware\ResolverTiendaPublica;
use App\Http\Middleware\VerificarSesionAcceso;
use App\Multitienda\PerteneceATienda;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Panel\PreferenciasPanel;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Webhooks de pasarelas: sin sesión, cookies ni CSRF (los envía un servidor, no un navegador).
        then: fn () => Route::group([], base_path('routes/webhooks.php')),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForzarHttps::class);
        // Global, no del grupo web: así también la llevan las respuestas de error que
        // produce un middleware de ruta (un 404 de tienda.publica, un 403 de tenencia).
        $middleware->append(CabecerasSeguridad::class);
        $middleware->append(ExigirUtf8Valido::class);

        // Preferencias de interfaz que escribe el navegador: menú lateral oculto o no,
        // panel oscuro y letra grande. No son secretos y solo se acepta un valor de cada una.
        $middleware->encryptCookies(except: ['menu_lateral', PreferenciasPanel::COOKIE_TEMA, PreferenciasPanel::COOKIE_LETRA]);

        $middleware->alias([
            'impersonacion' => ControlarImpersonacion::class,
            'tienda.activa' => ResolverTiendaActiva::class,
            'tienda.publica' => ResolverTiendaPublica::class,
            'dos.factores' => ExigirDosFactores::class,
            'contrasena.propia' => ExigirContrasenaPropia::class,
            'sin.impersonacion' => BloquearDuranteImpersonacion::class,
            'sin.cache' => EvitarCache::class,
            'cliente.cuenta' => ExigirCuentaCliente::class,
            'cliente.invitado' => RedirigirClienteConSesion::class,
            'plataforma.activa' => ExigirAdministradorActivo::class,
            'panel.desbloqueo' => ExigirGrupoDesbloqueado::class,
            'sesion.acceso' => VerificarSesionAcceso::class,
        ]);

        // La tenencia se resuelve ANTES de vincular modelos de la ruta: si no,
        // {producto} se busca sin tienda activa y el ámbito (que falla cerrado)
        // no lo encuentra. Orden: autenticación → impersonación → tienda → bindings.
        $middleware->prependToPriorityList(SubstituteBindings::class, ControlarImpersonacion::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolverTiendaActiva::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, ResolverTiendaPublica::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('plataforma', 'plataforma/*')
            ? route('plataforma.ingresar')
            : route('panel.ingresar'));

        $middleware->redirectUsersTo(fn (Request $request) => $request->is('plataforma', 'plataforma/*')
            ? route('plataforma.inicio')
            : route('panel.inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // En el panel, un registro con ámbito de tienda que no se encuentra (de
        // otra tienda o inexistente) responde 403: ambos casos se ven iguales,
        // así que no se revela qué ids existen en otras tiendas.
        $exceptions->map(ModelNotFoundException::class, function (ModelNotFoundException $e) {
            $conAmbito = in_array(PerteneceATienda::class, class_uses_recursive($e->getModel()), true);

            return $conAmbito && request()->is('panel', 'panel/*')
                ? new AccessDeniedHttpException('El recurso no pertenece a su tienda.', $e)
                : $e;
        });

        // Todo acceso denegado (policy o abort 403) queda en la bitácora.
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            try {
                app(ServicioAuditoria::class)->registrar(EventoAuditoria::AccesoDenegado, datos: [
                    'ruta' => $request->route()?->getName(),
                    'metodo' => $request->method(),
                    'ruta_url' => $request->path(),
                ]);
            } catch (Throwable $error) {
                report($error);
            }

            return null;
        });
    })->create();
