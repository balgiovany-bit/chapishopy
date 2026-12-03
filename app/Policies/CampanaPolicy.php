<?php

namespace App\Policies;

use App\Models\Campana;
use App\Models\User;

/** Todo el equipo consulta las campañas; dueño y administrador las escriben, prueban y envían, solo en su tienda. */
class CampanaPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Campana $campana): bool
    {
        return $actor->perteneceA($campana->tienda_id);
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Campana $campana): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($campana->tienda_id);
    }
}
