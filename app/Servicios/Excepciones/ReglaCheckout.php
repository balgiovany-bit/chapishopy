<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de la compra o del pedido impide la operación. El mensaje se puede mostrar y va al campo indicado. */
class ReglaCheckout extends DomainException
{
    public function __construct(string $mensaje, public readonly string $campo = 'carrito')
    {
        parent::__construct($mensaje);
    }
}
