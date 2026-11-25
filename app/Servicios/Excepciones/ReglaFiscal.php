<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de facturación impide la operación. El mensaje se puede mostrar a la tienda. */
class ReglaFiscal extends DomainException {}
