<?php

namespace App\Policies;

use App\Models\DocumentoFiscal;
use App\Models\User;

/**
 * Todo el equipo consulta y descarga los documentos fiscales; dueño y
 * administrador reintentan una emisión con error. Segunda barrera además del
 * ámbito: el documento es de su tienda.
 */
class DocumentoFiscalPolicy
{
    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, DocumentoFiscal $documento): bool
    {
        return $actor->perteneceA($documento->tienda_id);
    }

    public function update(User $actor, DocumentoFiscal $documento): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($documento->tienda_id);
    }
}
