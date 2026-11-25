<?php

namespace App\Policies;

use App\Models\Devolucion;
use App\Models\User;

/**
 * Todo el equipo consulta las devoluciones; dueño y administrador las
 * registran, aprueban, rechazan y registran el reembolso. Segunda barrera
 * además del ámbito: la devolución es de su tienda.
 */
class DevolucionPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function update(User $actor, Devolucion $devolucion): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($devolucion->tienda_id);
    }
}
