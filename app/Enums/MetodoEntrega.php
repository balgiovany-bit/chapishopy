<?php

namespace App\Enums;

enum MetodoEntrega: string
{
    case Envio = 'envio';
    case Retiro = 'retiro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Envio => 'Envío a domicilio',
            self::Retiro => 'Retiro en punto',
        };
    }
}
