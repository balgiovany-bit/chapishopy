<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Páginas con datos de una persona (panel, plataforma, carrito, checkout,
 * pedido): ni el navegador ni un proxy intermedio las guardan. Con el botón
 * "atrás" en una computadora compartida, otra persona vería el pedido.
 */
class EvitarCache
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'no-store, private');

        return $respuesta;
    }
}
