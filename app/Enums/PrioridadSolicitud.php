<?php

namespace App\Enums;

enum PrioridadSolicitud: string
{
    case Baja = 'baja';
    case Normal = 'normal';
    case Alta = 'alta';
    case Urgente = 'urgente';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Baja => 'Baja',
            self::Normal => 'Normal',
            self::Alta => 'Alta',
            self::Urgente => 'Urgente',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Urgente => 'peligro',
            self::Alta => 'aviso',
            default => 'neutro',
        };
    }
}
