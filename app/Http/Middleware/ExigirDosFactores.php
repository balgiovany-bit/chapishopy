<?php

namespace App\Http\Middleware;

use App\Multitienda\ContextoImpersonacion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Obliga a configurar el doble factor a quien la política se lo exige (dueño
 * de tienda y administrador de plataforma) antes de usar su área.
 *
 * Uso: ->middleware('dos.factores:panel') o 'dos.factores:plataforma'.
 */
class ExigirDosFactores
{
    public function __construct(private readonly ContextoImpersonacion $impersonacion) {}

    public function handle(Request $request, Closure $next, string $area): Response
    {
        $usuario = $request->user();

        // Bajo impersonación el doble factor ya lo superó el administrador.
        if ($usuario === null || $this->impersonacion->hayImpersonacion()) {
            return $next($request);
        }

        if (! $usuario->exigeDosFactores() || $usuario->tieneDosFactoresActivos()) {
            return $next($request);
        }

        if ($request->routeIs("{$area}.dos-factores.*")) {
            return $next($request);
        }

        return redirect()
            ->route("{$area}.dos-factores.edit")
            ->with('aviso', 'Por seguridad, su cuenta debe activar el doble factor antes de continuar.');
    }
}
