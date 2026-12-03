<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de las campañas impide la operación. Su mensaje se puede mostrar, junto al campo que corresponde. */
class ReglaCampana extends DomainException
{
    public function __construct(string $mensaje, public readonly string $campo = 'campana')
    {
        parent::__construct($mensaje);
    }
}
