<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Servicios\Plataforma\ServicioDirectorio;
use Illuminate\View\View;

/** Página pública de la plataforma. */
class InicioController extends Controller
{
    public function __invoke(ServicioDirectorio $directorio): View
    {
        return view('inicio', [
            'tiendas' => $directorio->tiendas()->take(6),
            'planes' => Plan::where('activo', true)
                ->orderBy('orden')
                ->orderBy('precio_mensual')
                ->get([
                    'id', 'slug', 'nombre', 'descripcion', 'precio_mensual', 'limite_productos',
                    'limite_variantes_producto', 'limite_imagenes_producto', 'limite_empleados', 'comision_porcentaje',
                ]),
        ]);
    }
}
