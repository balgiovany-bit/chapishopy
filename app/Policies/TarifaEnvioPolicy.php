<?php

namespace App\Policies;

use App\Models\TarifaEnvio;
use App\Models\User;

/** Todo el equipo consulta; dueño y administrador modifican, solo en su tienda. */
class TarifaEnvioPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, TarifaEnvio $tarifa): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($tarifa->tienda_id);
    }
}
