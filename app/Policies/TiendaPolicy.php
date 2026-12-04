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

    /** Ventas, contabilidad e inventario en dinero: dueño y administrador, no el empleado. */
    public function verEstadisticas(User $actor, Tienda $tienda): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($tienda);
    }
}
