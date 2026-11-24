<?php

namespace App\Http\Middleware;

use App\Models\Tienda;
use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fija la tienda activa del panel a partir del usuario autenticado (nunca de
 * la petición) y verifica que la tienda y su suscripción permitan operar.
 * No decide permisos: eso lo hacen las policies.
 */
class ResolverTiendaActiva
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ContextoImpersonacion $impersonacion,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user('web');
        $tienda = Tienda::with('suscripcionVigente.plan')->find($usuario->tienda_id);
        $soporte = $this->impersonacion->hayImpersonacion();

        if ($tienda === null || (! $usuario->activo && ! $soporte)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('panel.ingresar')->withErrors(['email' => 'Su cuenta no está disponible.']);
        }

        $this->contexto->establecer($tienda);
        $usuario->setRelation('tienda', $tienda);
        View::share('tiendaActiva', $tienda);

        // Soporte puede entrar aunque la tienda esté detenida, para ayudar a resolverlo.
        if (! $soporte && ! $tienda->estaActiva()) {
            return response()->view('panel.estado.suspendida', ['tienda' => $tienda], Response::HTTP_FORBIDDEN);
        }

        $suscripcion = $tienda->suscripcionVigente;

        if (! $soporte && ($suscripcion === null || ! $suscripcion->permiteOperar())) {
            return response()->view('panel.estado.suscripcion', [
                'tienda' => $tienda,
                'suscripcion' => $suscripcion,
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
