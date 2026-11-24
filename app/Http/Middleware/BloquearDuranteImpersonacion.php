<?php

namespace App\Http\Middleware;

use App\Multitienda\ContextoImpersonacion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Soporte puede operar la tienda, pero nunca tocar las credenciales del dueño:
 * contraseña y doble factor quedan fuera de su alcance.
 */
class BloquearDuranteImpersonacion
{
    public function __construct(private readonly ContextoImpersonacion $impersonacion) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_if(
            $this->impersonacion->hayImpersonacion(),
            Response::HTTP_FORBIDDEN,
            'Esta sección no está disponible en una sesión de soporte.',
        );

        return $next($request);
    }
}
