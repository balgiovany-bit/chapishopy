<?php

namespace App\Multitienda;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Filtra toda consulta Eloquent por la tienda activa.
 *
 * Falla cerrado: sin tienda activa la consulta no devuelve nada (whereIn vacío
 * se compila como "0 = 1"), en lugar de devolver los datos de todas.
 */
class AmbitoTienda implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $tiendaId = app(ContextoTienda::class)->id();
        $columna = $model->qualifyColumn('tienda_id');

        if ($tiendaId === null) {
            $builder->whereIn($columna, []);

            return;
        }

        $builder->where($columna, $tiendaId);
    }
}
