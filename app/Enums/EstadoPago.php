<?php

namespace App\Enums;

enum EstadoPago: string
{
    case Pendiente = 'pendiente';
    case Aprobado = 'aprobado';
    case Rechazado = 'rechazado';
    case Anulado = 'anulado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Aprobado => 'Aprobado',
            self::Rechazado => 'Rechazado',
            self::Anulado => 'Anulado',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'aviso',
            self::Aprobado => 'exito',
            self::Rechazado, self::Anulado => 'peligro',
        };
    }
}
