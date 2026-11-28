<?php

namespace App\Policies;

use App\Models\Marca;
use App\Models\User;

/**
 * Marcas: dueño y administrador las gestionan como el catálogo; el empleado
 * consulta. La pertenencia se verifica aunque el ámbito ya la filtró.
 */
class MarcaPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Marca $marca): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($marca->tienda_id);
    }

    public function delete(User $actor, Marca $marca): bool
    {
        return $this->update($actor, $marca);
    }
}
