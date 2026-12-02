<?php

namespace App\Enums;

enum TipoMovimientoInventario: string
{
    case Entrada = 'entrada';
    case Venta = 'venta';
    case Devolucion = 'devolucion';
    case Ajuste = 'ajuste';
    case Liberacion = 'liberacion';
    case Apartado = 'apartado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Entrada => 'Entrada',
            self::Venta => 'Venta',
            self::Devolucion => 'Devolución',
            self::Ajuste => 'Ajuste',
            self::Liberacion => 'Liberación',
            self::Apartado => 'Apartado',
        };
    }
}
