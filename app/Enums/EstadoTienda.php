<?php

namespace App\Enums;

enum EstadoTienda: string
{
    case Activa = 'ACTIVA';
    case Suspendida = 'SUSPENDIDA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Activa => 'Activa',
            self::Suspendida => 'Suspendida',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Activa => 'exito',
            self::Suspendida => 'peligro',
        };
    }
}
