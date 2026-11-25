<?php

namespace App\Policies;

use App\Models\Cupon;
use App\Models\User;

/** Todo el equipo consulta; dueño y administrador modifican, solo en su tienda. */
class CuponPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Cupon $cupon): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($cupon->tienda_id);
    }
}
