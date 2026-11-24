<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** Una regla del catálogo impide la operación. Su mensaje se puede mostrar. */
class ReglaCatalogo extends DomainException {}
