<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/**
 * Al comprador: su pedido se canceló, con la nota del cambio (la que el panel
 * marca como visible para él). Si ya había pagado, le dice que la tienda le
 * devuelve el dinero: el reembolso es de la tienda, no de la plataforma.
 */
class PedidoCancelado extends CorreoDeTienda
{
    public function __construct(
        Tienda $tienda,
        public readonly Pedido $pedido,
        public readonly ?string $motivo,
        public readonly bool $pagado,
        public readonly string $enlace,
    ) {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Su pedido #{$this->pedido->numero} fue cancelado";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.pedido-cancelado');
    }
}
