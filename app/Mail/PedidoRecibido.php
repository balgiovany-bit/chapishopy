<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: su pedido quedó registrado, con el detalle y el enlace firmado para seguirlo. */
class PedidoRecibido extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Recibimos su pedido #{$this->pedido->numero}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-recibido');
    }
}
