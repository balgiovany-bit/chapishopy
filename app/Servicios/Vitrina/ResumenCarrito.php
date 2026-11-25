<?php

namespace App\Servicios\Vitrina;

/**
 * El carrito con montos recalculados desde la base. Solo suman los renglones
 * que se pueden vender ahora; los demás se muestran con su aviso.
 */
final class ResumenCarrito
{
    /**
     * @param  list<LineaCarrito>  $lineas
     */
    public function __construct(
        public readonly array $lineas,
        public readonly string $subtotal,
        public readonly int $unidades,
    ) {}

    public static function vacio(): self
    {
        return new self([], '0.00', 0);
    }

    public function estaVacio(): bool
    {
        return $this->lineas === [];
    }

    public function hayAvisos(): bool
    {
        foreach ($this->lineas as $linea) {
            if (! $linea->disponible) {
                return true;
            }
        }

        return false;
    }
}
