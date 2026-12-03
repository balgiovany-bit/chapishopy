<?php

namespace App\Mail;

use App\Models\Campana;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Headers;

/**
 * Campaña de una tienda a un comprador que aceptó promociones. Lleva el enlace
 * para darse de baja en el cuerpo y en la cabecera List-Unsubscribe, que los
 * clientes de correo muestran como «Cancelar suscripción». En la prueba que se
 * manda el propio equipo no hay enlace de baja.
 */
class CampanaPromocional extends CorreoDeTienda
{
    public function __construct(
        Tienda $tienda,
        public readonly Campana $campana,
        public readonly string $enlaceBoton,
        public readonly ?string $nombre,
        public readonly ?string $enlaceBaja,
    ) {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return $this->enlaceBaja === null ? '[Prueba] '.$this->campana->asunto : $this->campana->asunto;
    }

    public function headers(): Headers
    {
        return new Headers(text: $this->enlaceBaja === null ? [] : ['List-Unsubscribe' => '<'.$this->enlaceBaja.'>']);
    }

    public function content(): Content
    {
        return new Content(view: 'correos.campana');
    }
}
