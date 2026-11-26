<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Pagina;
use App\Models\Producto;
use App\Models\TiendaApariencia;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pedidos\ServicioResumenTienda;
use App\Servicios\ServicioLimitesPlan;
use App\Servicios\Vitrina\TemaVitrina;
use Illuminate\View\View;

class TableroController extends Controller
{
    public function __invoke(ContextoTienda $contexto, ServicioLimitesPlan $limites, ServicioResumenTienda $resumen): View
    {
        $tienda = $contexto->tienda();

        return view('panel.tablero', [
            'tienda' => $tienda,
            'resumen' => $resumen->resumen(),
            'suscripcion' => $tienda->suscripcionVigente,
            'empleadosActivos' => $limites->empleadosActivos($tienda),
            'productosEnVitrina' => Producto::visiblesEnVitrina()->count(),
            'paginasPublicadas' => Pagina::where('publicada', true)->count(),
            'aparienciaPersonalizada' => TiendaApariencia::query()
                ->where(fn ($q) => $q->whereNotNull('logo_public_id')->orWhere('color_primario', '!=', TemaVitrina::PRIMARIO_POR_DEFECTO))
                ->exists(),
        ]);
    }
}
