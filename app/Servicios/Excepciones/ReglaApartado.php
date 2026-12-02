<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla del apartado impide la operación. El mensaje se puede mostrar y va al campo indicado. */
class ReglaApartado extends DomainException
{
    public function __construct(string $mensaje, public readonly string $campo = 'variante_id')
    {
        parent::__construct($mensaje);
    }
}
