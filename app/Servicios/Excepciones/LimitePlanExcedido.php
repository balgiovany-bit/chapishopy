<?php

namespace App\Servicios\Excepciones;

use DomainException;

/** El plan de la tienda no permite la operación. Su mensaje se puede mostrar. */
class LimitePlanExcedido extends DomainException {}
