<?php

namespace App\Enums;

enum EstadoResena: string
{
    case Pendiente = 'pendiente';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Por moderar',
            self::Aprobada => 'Publicada',
            self::Rechazada => 'Rechazada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Pendiente => 'aviso',
            self::Aprobada => 'exito',
            self::Rechazada => 'peligro',
        };
    }
}
