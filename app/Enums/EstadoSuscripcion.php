<?php

namespace App\Enums;

enum EstadoSuscripcion: string
{
    case Prueba = 'PRUEBA';
    case Activa = 'ACTIVA';
    case Vencida = 'VENCIDA';
    case Cancelada = 'CANCELADA';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Prueba => 'Periodo de prueba',
            self::Activa => 'Activa',
            self::Vencida => 'Vencida',
            self::Cancelada => 'Cancelada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Prueba => 'info',
            self::Activa => 'exito',
            self::Vencida => 'aviso',
            self::Cancelada => 'peligro',
        };
    }

    public function permiteOperar(): bool
    {
        return in_array($this, [self::Prueba, self::Activa], true);
    }
}
