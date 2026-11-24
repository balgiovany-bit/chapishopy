<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Multitienda\ContextoTienda;
use App\Servicios\ServicioLimitesPlan;
use Illuminate\View\View;

class TableroController extends Controller
{
    public function __invoke(ContextoTienda $contexto, ServicioLimitesPlan $limites): View
    {
        $tienda = $contexto->tienda();

        return view('panel.tablero', [
            'tienda' => $tienda,
            'suscripcion' => $tienda->suscripcionVigente,
            'empleadosActivos' => $limites->empleadosActivos($tienda),
        ]);
    }
}
