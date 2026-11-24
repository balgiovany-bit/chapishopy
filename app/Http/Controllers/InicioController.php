<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use Illuminate\View\View;

/** Página pública de la plataforma. */
class InicioController extends Controller
{
    public function __invoke(): View
    {
        return view('inicio', [
            'planes' => Plan::where('activo', true)->orderBy('precio_mensual')
                ->get(['id', 'codigo', 'nombre', 'descripcion', 'precio_mensual', 'limite_productos', 'limite_usuarios', 'dias_prueba']),
        ]);
    }
}
