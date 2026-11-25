<?php

namespace App\Mail;

use App\Models\Carrito;
use App\Models\Tienda;
use Illuminate\Mail\Mailables\Content;

/** Al cliente que lo aceptó: dejó productos en su carrito. Uno solo por carrito. */
class RecordatorioCarrito extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Carrito $carrito, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Sus productos siguen en el carrito de {$this->tienda->nombre}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.recordatorio-carrito');
    }
}
