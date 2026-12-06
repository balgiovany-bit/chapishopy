<?php

namespace App\Policies;

use App\Models\Cliente;
use App\Models\Favorito;

/**
 * Favoritos del comprador (guard «cliente»). El ámbito de tienda ya separa las
 * tiendas; esto separa a los compradores de una misma tienda.
 */
class FavoritoPolicy
{
    public function delete(Cliente $cliente, Favorito $favorito): bool
    {
        return (int) $favorito->cliente_id === (int) $cliente->id && (int) $favorito->tienda_id === (int) $cliente->tienda_id;
    }
}
