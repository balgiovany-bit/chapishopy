<?php

namespace App\Http\Middleware;

use App\Servicios\Autenticacion\ServicioSesionesAcceso;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Saca a una sesión que su dueño cerró desde otro dispositivo (Seguridad →
 * «Sesiones e inicios de sesión»). Parámetro: el guard del área.
 */
class VerificarSesionAcceso
{
    public function __construct(private readonly ServicioSesionesAcceso $sesiones) {}

    public function handle(Request $request, Closure $next, string $guard): Response
    {
        $usuario = Auth::guard($guard)->user();

        if ($usuario !== null && ! $this->sesiones->sigueAbierta($guard, $usuario, $request)) {
            Auth::guard($guard)->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->route(($guard === 'plataforma' ? 'plataforma' : 'panel').'.ingresar')
                ->with('aviso', 'Su sesión se cerró desde otro dispositivo. Ingrese de nuevo.');
        }

        return $next($request);
    }
}
