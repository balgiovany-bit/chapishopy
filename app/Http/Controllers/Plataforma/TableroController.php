<?php

namespace App\Http\Controllers\Plataforma;

use App\Enums\EstadoTienda;
use App\Http\Controllers\Controller;
use App\Models\Impersonacion;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use App\Servicios\Plataforma\ServicioMetricasPlataforma;
use Illuminate\View\View;

class TableroController extends Controller
{
    public function __invoke(ServicioMetricasPlataforma $metricas): View
    {
        return view('plataforma.tablero', [
            'metricas' => $metricas->ultimos30Dias(),
            'tiendasActivas' => Tienda::where('estado', EstadoTienda::Activa)->count(),
            'tiendasSuspendidas' => Tienda::where('estado', EstadoTienda::Suspendida)->count(),
            'tiendasNuevasMes' => Tienda::where('created_at', '>=', now()->subDays(30))->count(),
            'impersonacionesVigentes' => Impersonacion::whereNull('terminada_at')->where('expira_at', '>', now())->count(),
            'ultimasTiendas' => Tienda::with('suscripcionVigente.plan:id,nombre')->latest()->limit(5)->get(['id', 'nombre', 'slug', 'estado', 'created_at']),
            'ultimosEventos' => RegistroAuditoria::with('tienda:id,nombre')->latest('id')->limit(8)
                ->get(['id', 'tienda_id', 'evento', 'actor_tipo', 'actor_id', 'administrador_real_id', 'created_at']),
        ]);
    }
}
