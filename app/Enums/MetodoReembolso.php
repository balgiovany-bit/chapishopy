<?php

namespace App\Enums;

/** Cómo devolvió la tienda el dinero. El sistema no mueve fondos: solo lo registra. */
enum MetodoReembolso: string
{
    case Transferencia = 'transferencia';
    case Pasarela = 'pasarela';
    case Efectivo = 'efectivo';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Transferencia => 'Transferencia bancaria',
            self::Pasarela => 'Reverso en la pasarela de pago',
            self::Efectivo => 'Efectivo',
            self::Otro => 'Otro',
        };
    }
}
