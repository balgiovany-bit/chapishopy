<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla de la apariencia o de las páginas impide la operación. Su mensaje se puede mostrar. */
class ReglaContenido extends DomainException {}
