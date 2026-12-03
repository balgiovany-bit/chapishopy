<?php

namespace App\Mail;

use App\Models\Tienda;
use App\Models\User;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * De la plataforma al dueño o empleado: soporte restableció su contraseña.
 * No lleva la contraseña temporal; si no lo pidió, sabe que debe avisar.
 */
class AvisoContrasenaRestablecida extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly User $usuario, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return 'Restablecimos su contraseña · '.$this->tienda->nombre;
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
        return new Content(view: 'correos.aviso-contrasena-restablecida');
    }
}
