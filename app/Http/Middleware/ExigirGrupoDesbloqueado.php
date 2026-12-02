<?php

namespace App\Http\Middleware;

use App\Multitienda\ContextoTienda;
use App\Servicios\Panel\ServicioAsistenteInicio;
use App\Servicios\Panel\ServicioDesbloqueo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * panel.desbloqueo:{grupo}. Una sección que la tienda todavía no desbloquea
 * no se abre aunque se escriba la dirección a mano: el dueño va al paso del
 * recorrido que le falta y los demás al tablero. Corre después de tienda.activa.
 */
class ExigirGrupoDesbloqueado
{
    public function __construct(
        private readonly ContextoTienda $contexto,
        private readonly ServicioDesbloqueo $desbloqueo,
        private readonly ServicioAsistenteInicio $asistente,
    ) {}

    public function handle(Request $request, Closure $next, string $grupo): Response
    {
        $tienda = $this->contexto->tienda();
        $motivo = $this->desbloqueo->motivo($tienda, $grupo);

        if ($motivo === null) {
            return $next($request);
        }

        $destino = $request->user()?->esDueno()
            ? route('panel.asistente.mostrar', $this->asistente->pasoPendienteEsencial($tienda))
            : route('panel.inicio');

        return redirect($destino)->with('info', 'Esa sección todavía está bloqueada. '.$motivo);
    }
}
