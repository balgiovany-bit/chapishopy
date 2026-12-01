<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: la entrega no se pudo hacer; la tienda se comunicará para volver a enviarlo. */
class PedidoNoEntregado extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "No pudimos entregar su pedido #{$this->pedido->numero}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-no-entregado');
    }
}
