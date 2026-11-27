<?php

namespace App\Policies;

use App\Models\SolicitudSoporte;
use App\Models\User;

/**
 * Solicitudes de soporte desde el panel del comercio. La solicitud no lleva
 * ámbito de tienda (es registro de plataforma), así que esta policy es la
 * barrera que decide: solo las de su tienda. Dueño y administrador abren y
 * responden; el empleado consulta.
 */
class SolicitudSoportePolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, SolicitudSoporte $solicitud): bool
    {
        return $actor->perteneceA($solicitud->tienda_id);
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function responder(User $actor, SolicitudSoporte $solicitud): bool
    {
        return $this->view($actor, $solicitud) && $actor->gestionaCatalogo();
    }
}
