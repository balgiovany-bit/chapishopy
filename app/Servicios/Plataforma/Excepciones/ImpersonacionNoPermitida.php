<?php

namespace App\Servicios\Plataforma\Excepciones;

use DomainException;

/** Regla de negocio que impide la impersonación; su mensaje se puede mostrar. */
class ImpersonacionNoPermitida extends DomainException {}
