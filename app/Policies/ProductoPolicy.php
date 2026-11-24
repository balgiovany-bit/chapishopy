<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\User;

/**
 * Catálogo: todo el equipo lo consulta; dueño y administrador lo modifican.
 * Segunda capa además del ámbito: el producto debe ser de la tienda del usuario.
 */
class ProductoPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Producto $producto): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($producto->tienda_id);
    }

    public function delete(User $actor, Producto $producto): bool
    {
        return $this->update($actor, $producto);
    }
}
