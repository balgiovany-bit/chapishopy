<?php

namespace App\Enums;

/** borrador: aún no publicada. suspendida: detenida por la plataforma. */
enum EstadoTienda: string
{
    case Borrador = 'borrador';
    case Activa = 'activa';
    case Suspendida = 'suspendida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Activa => 'Activa',
            self::Suspendida => 'Suspendida',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Borrador => 'neutro',
            self::Activa => 'exito',
            self::Suspendida => 'peligro',
        };
    }
}
