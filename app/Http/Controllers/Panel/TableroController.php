<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Multitienda\ContextoTienda;
use App\Servicios\Panel\ServicioPuestaEnMarcha;
use App\Servicios\Pedidos\ServicioResumenTienda;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TableroController extends Controller
{
    public function __invoke(Request $request, ContextoTienda $contexto, ServicioLimitesPlan $limites, ServicioResumenTienda $resumen, ServicioPuestaEnMarcha $puestaEnMarcha): View
    {
        $tienda = $contexto->tienda();
        $pasos = $puestaEnMarcha->pasos($tienda, $request->user());

        return view('panel.tablero', [
            'tienda' => $tienda,
            'resumen' => $resumen->resumen(),
            'pasos' => $pasos,
            'listaParaAbrir' => collect($pasos)->firstWhere('clave', 'abrir')['estado'] !== 'bloqueado',
            'suscripcion' => $tienda->suscripcionVigente,
            'empleadosActivos' => $limites->empleadosActivos($tienda),
            'productosEnVitrina' => Producto::visiblesEnVitrina()->count(),
        ]);
    }
}
