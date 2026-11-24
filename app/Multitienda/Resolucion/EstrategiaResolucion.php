<?php

namespace App\Multitienda\Resolucion;

use App\Models\Tienda;
use Illuminate\Http\Request;

/**
 * Responde cuál es la tienda de una petición pública. El middleware no sabe de
 * rutas ni de dominios: le pregunta a la estrategia configurada.
 */
interface EstrategiaResolucion
{
    public function resolver(Request $request): ?Tienda;
}
