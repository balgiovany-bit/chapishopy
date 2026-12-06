<?php

namespace App\Policies;

use App\Models\AvisoExistencia;
use App\Models\Cliente;

/**
 * «Avísame cuando haya» del comprador (guard «cliente»). El ámbito de tienda
 * ya separa las tiendas; esto separa a los compradores de una misma tienda.
 */
class AvisoExistenciaPolicy
{
    public function delete(Cliente $cliente, AvisoExistencia $aviso): bool
    {
        return (int) $aviso->cliente_id === (int) $cliente->id && (int) $aviso->tienda_id === (int) $cliente->tienda_id;
    }
}
