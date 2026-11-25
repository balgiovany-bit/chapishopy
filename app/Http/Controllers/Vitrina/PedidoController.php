<?php

namespace App\Http\Controllers\Vitrina;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use Illuminate\View\View;

/**
 * El comprador consulta su pedido con un enlace firmado y con caducidad (la
 * ruta lleva el middleware "signed"): nadie recorre pedidos ajenos cambiando
 * el número. El pedido se busca dentro de la tienda de la URL.
 */
class PedidoController extends Controller
{
    public function show(int $numero): View
    {
        $pedido = Pedido::where('numero', $numero)
            ->with(['items', 'estados', 'puntoRetiro', 'municipio:id,nombre', 'departamento:id,nombre'])
            ->firstOrFail();

        return view('vitrina.pedido', ['pedido' => $pedido]);
    }
}
