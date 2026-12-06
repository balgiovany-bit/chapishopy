<?php

namespace App\Mail;

use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Support\Collection;

/** Al dueño, una vez al día si lo pidió: lo que está por agotarse o ya se agotó. */
class ResumenStockBajo extends CorreoDeTienda
{
    /** Renglones como máximo en el correo; el resto se ve en el panel. */
    public const MAXIMO = 50;

    /** @param  Collection<int, Variante>  $variantes */
    public function __construct(Tienda $tienda, public readonly Collection $variantes, public readonly int $minimo, public readonly string $enlace)
    {
        parent::__construct($tienda);
    }

    protected function asunto(): string
    {
        $cantidad = $this->variantes->count();

        return $cantidad === 1 ? 'Un producto con poco stock' : "{$cantidad} productos con poco stock";
    }

    public function content(): Content
    {
        return new Content(view: 'correos.resumen-stock-bajo');
    }
}
