<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\User;

/**
 * Todo el equipo consulta a los clientes de su tienda. Nadie del comercio
 * edita los datos del comprador: son suyos. Segunda barrera además del ámbito.
 */
class ClientePolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Cliente $cliente): bool
    {
        return $actor->perteneceA($cliente->tienda_id);
    }
}
