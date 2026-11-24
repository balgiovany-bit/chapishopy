<?php

namespace App\Multitienda\Excepciones;

use LogicException;

/** Se intentó crear un registro operativo sin tienda activa. Es un error de programación. */
class SinTiendaActiva extends LogicException
{
    public function __construct(string $modelo)
    {
        parent::__construct("No hay tienda activa para crear {$modelo}.");
    }
}
