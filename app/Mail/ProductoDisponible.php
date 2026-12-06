<?php

namespace App\Mail;

use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Mail\Mailables\Content;

/** Al comprador que pidió «Avísame cuando haya»: la variante volvió a tener existencias. Uno por aviso. */
class ProductoDisponible extends CorreoDeTienda
{
    public function __construct(Tienda $tienda, public readonly Variante $variante, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        return "Ya hay {$this->variante->producto->nombre} en {$this->tienda->nombre}";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.producto-disponible');
    }
}
