<?php

namespace App\Policies;

use App\Models\Pagina;
use App\Models\User;

/**
 * Páginas de contenido: dueño y administrador las gestionan como el catálogo;
 * el empleado consulta. La pertenencia a la tienda se verifica aunque el
 * ámbito ya la haya filtrado: dos barreras, no una.
 */
class PaginaPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function create(User $actor): bool
    {
        return $actor->gestionaCatalogo();
    }

    public function update(User $actor, Pagina $pagina): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($pagina->tienda_id);
    }

    public function delete(User $actor, Pagina $pagina): bool
    {
        return $this->update($actor, $pagina);
    }
}
