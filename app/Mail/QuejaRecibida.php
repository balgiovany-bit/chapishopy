<?php

namespace App\Mail;

use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador con cuenta: recibimos su queja; el enlace privado para seguirla. */
class QuejaRecibida extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly SolicitudSoporte $solicitud, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return 'Recibimos su mensaje';
    }

    public function content(): Content
    {
        return new Content(view: 'correos.queja-recibida');
    }
}
