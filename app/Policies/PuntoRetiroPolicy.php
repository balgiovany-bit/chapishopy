<?php

namespace App\Policies;

use App\Models\PuntoRetiro;
use App\Models\User;

/** Todo el equipo consulta; dueño y administrador modifican, solo en su tienda. */
class PuntoRetiroPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, PuntoRetiro $punto): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($punto->tienda_id);
    }
}
