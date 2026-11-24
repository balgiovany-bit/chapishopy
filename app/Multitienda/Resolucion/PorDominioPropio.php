<?php

namespace App\Multitienda\Resolucion;

use App\Models\Tienda;
use Illuminate\Http\Request;
use LogicException;

/**
 * mitienda.com mapeado en una tabla. Trabajo futuro según el diseño v2: la
 * tabla de dominios no existe todavía, así que elegir esta estrategia falla de
 * forma explícita en lugar de dejar la vitrina sin tienda en silencio.
 */
class PorDominioPropio implements EstrategiaResolucion
{
    public function resolver(Request $request): ?Tienda
    {
        throw new LogicException('La resolución por dominio propio aún no está implementada.');
    }
}
