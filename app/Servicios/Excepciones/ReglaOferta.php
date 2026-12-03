<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Los datos de una oferta no tienen sentido (por ejemplo, un precio que no rebaja nada). Su mensaje se puede mostrar. */
class ReglaOferta extends DomainException
{
    public function __construct(string $mensaje, public readonly string $campo = 'precio')
    {
        parent::__construct($mensaje);
    }
}
