<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de las reseñas impide la operación. El mensaje se puede mostrar. */
class ReglaResena extends DomainException {}
