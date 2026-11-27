<?php

namespace App\Http\Middleware;

use App\Models\AdministradorPlataforma;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un miembro del equipo desactivado pierde el acceso de inmediato, aunque
 * tenga una sesión abierta: no basta con impedirle volver a ingresar.
 */
class ExigirAdministradorActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $administrador = Auth::guard('plataforma')->user();

        if ($administrador instanceof AdministradorPlataforma && ! $administrador->activo) {
            Auth::guard('plataforma')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('plataforma.ingresar')->with('error', 'Su cuenta del equipo de la plataforma está desactivada.');
        }

        return $next($request);
    }
}
