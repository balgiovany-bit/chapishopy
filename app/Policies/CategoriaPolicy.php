<?php

namespace App\Policies;

use App\Models\Categoria;
use App\Models\User;

/** Mismas reglas que el resto del catálogo. */
class CategoriaPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Categoria $categoria): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($categoria->tienda_id);
    }

    public function delete(User $actor, Categoria $categoria): bool
    {
        return $this->update($actor, $categoria);
    }
}
