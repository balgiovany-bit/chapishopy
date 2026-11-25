<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** A la tienda: entró un pedido. */
class AvisoNuevoPedido extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Nuevo pedido #{$this->pedido->numero}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.aviso-nuevo-pedido');
    }
}
