<?php

namespace App\Http\Middleware;

use App\Enums\EstadoSuscripcion;
use App\Models\Tienda;
use App\Multitienda\ContextoImpersonacion;
use App\Multitienda\ContextoTienda;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de tenencia del panel: fija la tienda activa a partir del usuario
 * autenticado (nunca de la petición) y aplica el estado de la suscripción:
 *
 * - prueba y activa: panel completo.
 * - vencida: panel completo con aviso de periodo de gracia.
 * - suspendida, cancelada o tienda suspendida por la plataforma: solo lectura.
 *
 * No decide permisos: eso lo hacen las policies.
 */
class ResolverTiendaActiva
{
    /**
     * Lo que se permite escribir en solo lectura: las credenciales propias y
     * escribirle a soporte, que es lo que el aviso pide para regularizar.
     */
    private const RUTAS_PERMITIDAS_EN_SOLO_LECTURA = ['panel.perfil.*', 'panel.dos-factores.*', 'panel.soporte.store', 'panel.soporte.responder'];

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

        $estado = $tienda->suscripcionVigente?->estadoEfectivo();
        $soloLectura = $tienda->estaSuspendida() || $estado === null || ! $estado->permiteOperar();

        View::share('tiendaActiva', $tienda);
        View::share('estadoSuscripcion', $estado);
        View::share('modoSoloLectura', $soloLectura);

        // Soporte puede escribir aunque la tienda esté detenida, para ayudar a resolverlo.
        if ($soloLectura && ! $soporte && ! $request->isMethodSafe() && ! $request->routeIs(...self::RUTAS_PERMITIDAS_EN_SOLO_LECTURA)) {
            return back()->with('error', $this->motivoSoloLectura($tienda, $estado));
        }

        return $next($request);
    }

    private function motivoSoloLectura(Tienda $tienda, ?EstadoSuscripcion $estado): string
    {
        return match (true) {
            $tienda->estaSuspendida() => 'La tienda está suspendida por la plataforma: el panel está en solo lectura.',
            $estado === EstadoSuscripcion::Cancelada => 'La suscripción está cancelada: el panel está en solo lectura.',
            default => 'La suscripción está suspendida: el panel está en solo lectura hasta que se regularice el pago.',
        };
    }
}
