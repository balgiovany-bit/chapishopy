<?php

namespace App\Policies;

use App\Models\CampoProducto;
use App\Models\User;

/**
 * Campos de producto: dueño y administrador los gestionan como el catálogo;
 * el empleado consulta. La pertenencia se verifica aunque el ámbito ya filtró.
 */
class CampoProductoPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, CampoProducto $campo): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($campo->tienda_id);
    }

    public function delete(User $actor, CampoProducto $campo): bool
    {
        return $this->update($actor, $campo);
    }
}
