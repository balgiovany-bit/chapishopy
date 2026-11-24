<?php

use App\Enums\EventoAuditoria;
use App\Http\Middleware\BloquearDuranteImpersonacion;
use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\ControlarImpersonacion;
use App\Http\Middleware\ExigirDosFactores;
use App\Http\Middleware\ForzarHttps;
use App\Http\Middleware\ResolverTiendaActiva;
use App\Http\Middleware\ResolverTiendaPublica;
use App\Servicios\Auditoria\ServicioAuditoria;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForzarHttps::class);
        $middleware->web(append: [CabecerasSeguridad::class]);

        $middleware->alias([
            'impersonacion' => ControlarImpersonacion::class,
            'tienda.activa' => ResolverTiendaActiva::class,
            'tienda.publica' => ResolverTiendaPublica::class,
            'dos.factores' => ExigirDosFactores::class,
            'sin.impersonacion' => BloquearDuranteImpersonacion::class,
        ]);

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
