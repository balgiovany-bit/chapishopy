<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: la tienda no pudo validar su comprobante; el motivo y el enlace para subir otro. */
class ComprobanteRechazado extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $motivo, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Revise el comprobante de su pedido #{$this->pedido->numero}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.comprobante-rechazado');
    }
}
