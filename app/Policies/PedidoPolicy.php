<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\User;

/**
 * Todo el equipo consulta los pedidos; dueño y administrador cambian su
 * estado. Segunda barrera además del ámbito: el pedido es de su tienda.
 */
class PedidoPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Pedido $pedido): bool
    {
        return $actor->perteneceA($pedido->tienda_id);
    }

    public function update(User $actor, Pedido $pedido): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($pedido->tienda_id);
    }
}
