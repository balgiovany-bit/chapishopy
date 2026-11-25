<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de la devolución impide la operación. El mensaje se puede mostrar y va al campo indicado. */
class ReglaDevolucion extends DomainException
{
    public function __construct(string $mensaje, public readonly string $campo = 'devolucion')
    {
        parent::__construct($mensaje);
    }
}
