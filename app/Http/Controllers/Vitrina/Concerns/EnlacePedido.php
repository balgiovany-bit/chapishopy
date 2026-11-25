<?php

namespace App\Http\Controllers\Vitrina\Concerns;

use App\Models\Pedido;
use Illuminate\Support\Facades\URL;

/** Enlaces firmados y con caducidad del pedido del comprador: el número solo no basta. */
trait EnlacePedido
{
    protected function enlacePedido(Pedido $pedido, string $ruta = 'vitrina.pedido.show'): string
    {
        return URL::temporarySignedRoute($ruta, now()->addDays((int) config('plataforma.dias_enlace_pedido')), ['numero' => $pedido->numero]);
    }
}
