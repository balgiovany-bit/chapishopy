<?php

namespace App\Mail;

use App\Models\MensajeSoporte;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al comprador: la tienda o la plataforma respondió su queja; el texto y el enlace para contestar. */
class QuejaRespondida extends CorreoDeTienda
{
    public function __construct(
        Tienda $tienda,
        public readonly SolicitudSoporte $solicitud,
        public readonly MensajeSoporte $mensaje,
        public readonly string $enlace,
    ) {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return 'Respondieron su mensaje: '.$this->solicitud->asunto;
    }

    public function content(): Content
    {
        return new Content(view: 'correos.queja-respondida');
    }
}
