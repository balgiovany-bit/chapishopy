<?php

namespace App\Mail;

use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** A la tienda: llegó el pago de un pedido que ya se había cancelado; quedó en revisión. */
class AvisoPagoTardio extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Pedido $pedido, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "El pedido #{$this->pedido->numero} necesita su revisión";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.aviso-pago-tardio');
    }
}
