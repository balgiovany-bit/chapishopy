<?php

namespace App\Policies;

use App\Models\Resena;
use App\Models\User;

/** Todo el equipo ve las reseñas; dueño y administrador las moderan y responden. */
class ResenaPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function update(User $actor, Resena $resena): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($resena->tienda_id);
    }
}
