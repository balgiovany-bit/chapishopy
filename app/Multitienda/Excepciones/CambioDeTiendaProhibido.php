<?php

namespace App\Multitienda\Excepciones;

use LogicException;

/** Se intentó asignar o mover un registro a una tienda distinta de la activa. */
class CambioDeTiendaProhibido extends LogicException
{
    public function __construct(string $modelo)
    {
        parent::__construct("No se permite asignar {$modelo} a una tienda distinta de la activa.");
    }
}
