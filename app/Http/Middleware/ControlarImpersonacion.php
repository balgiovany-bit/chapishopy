<?php

namespace App\Http\Middleware;

use App\Enums\EventoAuditoria;
use App\Enums\MotivoFinImpersonacion;
use App\Multitienda\ContextoImpersonacion;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Plataforma\ServicioImpersonacion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Vigila la impersonación en cada petición del panel: la cierra cuando caduca
 * o deja de ser coherente, publica la barra visible y registra en la bitácora
 * cada acción que modifica algo, con el administrador real.
 */
class ControlarImpersonacion
{
    public function __construct(
        private readonly ServicioImpersonacion $impersonaciones,
        private readonly ContextoImpersonacion $contexto,
        private readonly ServicioAuditoria $auditoria,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->impersonaciones->haySesionDeImpersonacion($request)) {
            return $next($request);
        }

        $impersonacion = $this->impersonaciones->vigenteDeSesion($request);

        if ($impersonacion === null) {
            $cerrada = $this->impersonaciones->finalizarDeSesion($request, MotivoFinImpersonacion::Invalida);

            $destino = Auth::guard('plataforma')->check() && $cerrada
                ? route('plataforma.tiendas.show', $cerrada->tienda_id)
                : route('plataforma.ingresar');

            return redirect($destino)->with('aviso', 'La sesión de soporte terminó: caducó o dejó de ser válida.');
        }

        $this->contexto->establecer($impersonacion);
        View::share('impersonacion', $impersonacion);

        $respuesta = $next($request);

        if (! $request->isMethodSafe() && ! $request->routeIs('panel.impersonacion.finalizar')) {
            $this->auditoria->registrar(EventoAuditoria::AccionImpersonada, datos: [
                'ruta' => $request->route()?->getName(),
                'metodo' => $request->method(),
                'estado_http' => $respuesta->getStatusCode(),
            ]);
        }

        return $respuesta;
    }
}
