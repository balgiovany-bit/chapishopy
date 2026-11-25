<?php

namespace App\Enums;

/** Se aplica sobre el subtotal, nunca sobre el total con envío. */
enum TipoCupon: string
{
    case Porcentaje = 'porcentaje';
    case MontoFijo = 'monto_fijo';
    case EnvioGratis = 'envio_gratis';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Porcentaje => 'Porcentaje del subtotal',
            self::MontoFijo => 'Monto fijo',
            self::EnvioGratis => 'Envío gratis',
        };
    }
}
