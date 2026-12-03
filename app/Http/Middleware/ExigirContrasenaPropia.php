<?php

namespace App\Http\Middleware;

use App\Multitienda\ContextoImpersonacion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quien entra con la contraseña temporal que le puso soporte solo puede
 * cambiarla (y configurar el doble factor, que va antes). Va después de
 * ExigirDosFactores en la pila del panel.
 */
class ExigirContrasenaPropia
{
    public function __construct(private readonly ContextoImpersonacion $impersonacion) {}

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user('web');

        if ($usuario === null || ! $usuario->tieneContrasenaTemporal() || $this->impersonacion->hayImpersonacion()) {
            return $next($request);
        }

        if ($request->routeIs('panel.perfil.*', 'panel.dos-factores.*')) {
            return $next($request);
        }

        return redirect()
            ->route('panel.perfil.edit')
            ->with('aviso', 'Está usando una contraseña temporal. Cámbiela por una suya para continuar.');
    }
}
