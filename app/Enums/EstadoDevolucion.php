<?php

namespace App\Enums;

enum EstadoDevolucion: string
{
    case Solicitada = 'solicitada';
    case Aprobada = 'aprobada';
    case Rechazada = 'rechazada';
    case Completada = 'completada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Solicitada => 'Por revisar',
            self::Aprobada => 'Aprobada, falta reembolso',
            self::Rechazada => 'Rechazada',
            self::Completada => 'Reembolsada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Solicitada => 'aviso',
            self::Aprobada => 'info',
            self::Rechazada => 'peligro',
            self::Completada => 'exito',
        };
    }

    /** Ya movió stock y emitió su nota de crédito. */
    public function aplicada(): bool
    {
        return in_array($this, [self::Aprobada, self::Completada], true);
    }
}
