<?php

namespace App\Mail;

use App\Enums\AvisoSuscripcion as Aviso;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * De la plataforma al dueño: su suscripción vence pronto, venció o se
 * suspendió. Lo firma la plataforma (no la tienda), sin reply-to de la tienda.
 */
class AvisoSuscripcion extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Suscripcion $suscripcion, public readonly Aviso $aviso, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return $this->aviso->asunto().' · '.$this->tienda->nombre;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), (string) config('app.name')),
            subject: $this->asunto(),
        );
    }

    public function content(): Content
    {
        return new Content(view: 'correos.aviso-suscripcion');
    }
}
