<?php

namespace App\Servicios\Vitrina;

use App\Models\CarritoItem;

/** Un renglón del carrito con su precio vigente, calculado en el servidor. */
final class LineaCarrito
{
    public function __construct(
        public readonly CarritoItem $item,
        public readonly string $nombre,
        public readonly ?string $slug,
        public readonly string $descripcionVariante,
        public readonly bool $conOpciones,
        public readonly ?string $imagen,
        public readonly string $precioUnitario,
        public readonly string $subtotal,
        public readonly bool $disponible,
        public readonly ?string $aviso,
        public readonly int $maximo,
    ) {}
}
