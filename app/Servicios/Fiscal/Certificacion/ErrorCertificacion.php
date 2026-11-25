<?php

namespace App\Servicios\Fiscal\Certificacion;

use RuntimeException;

/** Rechazo definitivo del documento. Su mensaje se muestra a la tienda: nunca lleva datos internos. */
class ErrorCertificacion extends RuntimeException {}
