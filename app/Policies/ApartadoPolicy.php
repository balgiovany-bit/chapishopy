<?php

namespace App\Policies;

use App\Models\Apartado;
use App\Models\User;

/**
 * Todo el equipo consulta los apartados; dueño y administrador los entregan o
 * cancelan. Segunda barrera además del ámbito: el apartado es de su tienda.
 */
class ApartadoPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function update(User $actor, Apartado $apartado): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($apartado->tienda_id);
    }
}
