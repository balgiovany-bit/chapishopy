<?php

namespace App\Http\Middleware;

use App\Multitienda\ContextoTienda;
use App\Multitienda\Resolucion\EstrategiaResolucion;
use App\Multitienda\Resolucion\PorSegmentoRuta;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\TemaVitrina;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware de tenencia de los frentes públicos (vitrina y cuenta del
 * comprador). La tienda sale de la URL según la estrategia configurada.
 *
 * - Tienda inexistente, borrada o en borrador: 404, como si no existiera.
 * - Tienda suspendida o suscripción suspendida/cancelada: página de aviso.
 * - Suscripción vencida: sigue abierta durante el periodo de gracia.
 */
class ResolverTiendaPublica
{
    public function __construct(
        private readonly EstrategiaResolucion $estrategia,
        private readonly ContextoTienda $contexto,
        private readonly ServicioApariencia $apariencia,
        private readonly ServicioLimitesPlan $limites,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $tienda = $this->estrategia->resolver($request);

        abort_if($tienda === null, Response::HTTP_NOT_FOUND);

        $tienda->loadMissing('suscripcionVigente.plan');
        $suscripcionApagada = $tienda->suscripcionVigente === null || ! $tienda->suscripcionVigente->permiteOperar();

        if ($tienda->estaSuspendida() || ($tienda->esPublica() && $suscripcionApagada)) {
            return response()->view('vitrina.no-disponible', ['tienda' => $tienda], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        abort_unless($tienda->esPublica(), Response::HTTP_NOT_FOUND);

        $this->contexto->establecer($tienda);

        // La apariencia lleva ámbito de tienda: se carga ya con el contexto fijado.
        $tienda->load('apariencia');
        View::share('tiendaPublica', $tienda);
        // Solo se aplica lo que incluye el plan vigente (ServicioLimitesPlan es el único que lo decide).
        View::share('tema', TemaVitrina::desde($tienda->apariencia, $this->apariencia->personalizacion(), $this->limites->funcionesDe($tienda)));

        // route('vitrina.*') dentro de la vitrina no necesita repetir la tienda.
        URL::defaults([PorSegmentoRuta::PARAMETRO => $tienda->slug]);

        return $next($request);
    }
}
