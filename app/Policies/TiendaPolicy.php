<?php

namespace App\Policies;

use App\Models\Tienda;
use App\Models\User;

/** Configuración general de la tienda desde el panel. */
class TiendaPolicy
{
    public function view(User $actor, Tienda $tienda): bool
    {
        return $actor->perteneceA($tienda);
    }

    public function update(User $actor, Tienda $tienda): bool
    {
        return $actor->esDueno() && $actor->perteneceA($tienda);
    }
}
