<?php

namespace App\Http\Middleware;

use App\Servicios\Vitrina\ServicioCuentaCliente;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Páginas de la cuenta del comprador. Corre después de tienda.publica a
 * propósito: el guard "cliente" busca al comprador con el ámbito de la tienda
 * de la URL, y además se exige que sea de esa tienda (ServicioCuentaCliente::
 * actual). La sesión iniciada en otra tienda aquí no cuenta y se pide
 * ingresar. (El middleware "auth" corre antes de resolver la tienda y no
 * serviría.)
 */
class ExigirCuentaCliente
{
    public function __construct(private readonly ServicioCuentaCliente $cuentas) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->cuentas->actual() === null) {
            // Una consulta del navegador (la cotización del checkout) no debe volverse el destino al ingresar.
            abort_if($request->expectsJson(), 401);

            return redirect()->guest(route('vitrina.cuenta.ingresar'));
        }

        return $next($request);
    }
}
