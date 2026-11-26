<?php

namespace App\Mail;

use App\Enums\TipoCorreo;
use App\Models\Cliente;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/**
 * Al comprador: el enlace para confirmar su correo, reclamar la cuenta de
 * sus compras como invitado o definir una contraseña nueva. Personal y con
 * caducidad; nunca lleva la contraseña.
 */
class EnlaceCuentaCliente extends CorreoDeTienda
{
    public function __construct(
        Tienda $tienda,
        public readonly Cliente $cliente,
        public readonly TipoCorreo $motivo,
        public readonly string $enlace,
    ) {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return match ($this->motivo) {
            TipoCorreo::CuentaVerificar => "Confirme su correo en {$this->tienda->nombre}",
            TipoCorreo::CuentaReclamar => "Active su cuenta en {$this->tienda->nombre}",
            default => "Defina una contraseña nueva en {$this->tienda->nombre}",
        };
    }

    public function content(): Content
    {
        return new Content(view: 'correos.enlace-cuenta');
    }
}
