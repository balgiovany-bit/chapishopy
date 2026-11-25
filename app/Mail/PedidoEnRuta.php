<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: su pedido salió, con el courier y la guía. */
class PedidoEnRuta extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Su pedido #{$this->pedido->numero} va en camino";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-en-ruta');
    }
}
