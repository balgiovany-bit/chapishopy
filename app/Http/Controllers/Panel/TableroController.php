<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Multitienda\ContextoTienda;
use Illuminate\View\View;

class TableroController extends Controller
{
    public function __invoke(ContextoTienda $contexto): View
    {
        $tienda = $contexto->tienda();

        return view('panel.tablero', [
            'tienda' => $tienda,
            'suscripcion' => $tienda->suscripcionVigente,
            'usuariosActivos' => $tienda->usuarios()->where('activo', true)->count(),
        ]);
    }
}
