<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: su pedido espera en la tienda, con la dirección, el horario y su código de retiro. */
class PedidoListoRetiro extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Su pedido #{$this->pedido->numero} está listo para recoger";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-listo-retiro');
    }
}
