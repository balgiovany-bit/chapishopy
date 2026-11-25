<?php

namespace App\Mail;

use App\Models\Tienda;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Base de los correos que una tienda envía. El remitente técnico es el de la
 * plataforma (MAIL_FROM_ADDRESS, el único verificado), con el nombre de la
 * tienda; las respuestas van al correo de contacto de la tienda.
 *
 * No se encola por sí mismo: lo envía un job que recibe ids y trabaja en el
 * ámbito de su tienda (un Mailable encolado deserializaría modelos sin tienda).
 */
abstract class CorreoDeTienda extends Mailable
{
    public function __construct(public readonly Tienda $tienda) {}

    abstract protected function asunto(): string;

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), $this->tienda->nombre),
            replyTo: filled($this->tienda->email) ? [new Address($this->tienda->email, $this->tienda->nombre)] : [],
            subject: $this->asunto(),
        );
    }
}
