<?php

namespace App\Policies;

use App\Models\User;

/**
 * Administración de las cuentas de una tienda. Solo el dueño la hace, y solo
 * sobre cuentas de su propia tienda.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->esDueno();
    }

    public function create(User $actor): bool
    {
        return $actor->esDueno();
    }

    public function update(User $actor, User $usuario): bool
    {
        // Su propia cuenta la cambia en "Mi perfil"; el otro dueño no existe.
        return $actor->esDueno()
            && $usuario->perteneceA($actor->tienda_id)
            && $usuario->isNot($actor)
            && ! $usuario->esDueno();
    }
}
