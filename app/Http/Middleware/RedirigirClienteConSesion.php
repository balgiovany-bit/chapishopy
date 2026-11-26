<?php

namespace App\Http\Middleware;

use App\Servicios\Vitrina\ServicioCuentaCliente;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Ingreso, registro y recuperación: quien ya tiene sesión en esta tienda va a su cuenta. */
class RedirigirClienteConSesion
{
    public function __construct(private readonly ServicioCuentaCliente $cuentas) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->cuentas->actual() !== null) {
            return redirect()->route('vitrina.cuenta.show');
        }

        return $next($request);
    }
}
