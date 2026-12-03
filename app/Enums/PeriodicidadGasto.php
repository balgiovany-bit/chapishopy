<?php

namespace App\Enums;

/** Cada cuánto se paga un gasto. El balance lo lleva siempre a su peso mensual. */
enum PeriodicidadGasto: string
{
    case Mensual = 'mensual';
    case Anual = 'anual';
    case Unica = 'unica';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Mensual => 'Mensual',
            self::Anual => 'Anual (se reparte en 12 meses)',
            self::Unica => 'Una sola vez',
        };
    }

    public function corta(): string
    {
        return match ($this) {
            self::Mensual => 'al mes',
            self::Anual => 'al año',
            self::Unica => 'una vez',
        };
    }
}
