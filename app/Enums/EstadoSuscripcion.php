<?php

namespace App\Enums;

/**
 * Estados de la suscripción y lo que permite cada uno (diseño v2):
 * prueba y activa operan completo; vencida es periodo de gracia con aviso;
 * suspendida y cancelada apagan la vitrina y dejan el panel en solo lectura.
 */
enum EstadoSuscripcion: string
{
    case Prueba = 'prueba';
    case Activa = 'activa';
    case Vencida = 'vencida';
    case Suspendida = 'suspendida';
    case Cancelada = 'cancelada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Prueba => 'Periodo de prueba',
            self::Activa => 'Activa',
            self::Vencida => 'Vencida, en periodo de gracia',
            self::Suspendida => 'Suspendida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Prueba => 'info',
            self::Activa => 'exito',
            self::Vencida => 'aviso',
            self::Suspendida, self::Cancelada => 'peligro',
        };
    }

    /** Panel completo y vitrina encendida. */
    public function permiteOperar(): bool
    {
        return in_array($this, [self::Prueba, self::Activa, self::Vencida], true);
    }
}
