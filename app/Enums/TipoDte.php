<?php

namespace App\Enums;

/** Los tres tipos de DTE que emite Tienda Universal, de los diez del catálogo de la SAT. */
enum TipoDte: string
{
    case Fact = 'FACT';
    case Fpeq = 'FPEQ';
    case Ncre = 'NCRE';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Fact => 'Factura',
            self::Fpeq => 'Factura de pequeño contribuyente',
            self::Ncre => 'Nota de crédito',
        };
    }
}
