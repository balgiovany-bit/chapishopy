<?php

namespace App\Enums;

/** Cómo pagó la tienda su suscripción. */
enum MetodoCobro: string
{
    case Transferencia = 'transferencia';
    case Deposito = 'deposito';
    case Tarjeta = 'tarjeta';
    case Efectivo = 'efectivo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Transferencia => 'Transferencia',
            self::Deposito => 'Depósito',
            self::Tarjeta => 'Tarjeta (por la pasarela)',
            self::Efectivo => 'Efectivo',
        };
    }
}
