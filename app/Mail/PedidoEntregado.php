<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: su pedido se entregó; desde el enlace puede opinar o pedir una devolución. */
class PedidoEntregado extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Su pedido #{$this->pedido->numero} fue entregado";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-entregado');
    }
}
