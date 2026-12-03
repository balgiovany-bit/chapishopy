<?php

namespace App\Enums;

/** Una campaña se escribe en borrador; al enviarla pasa a enviando y, cuando no quedan pendientes, a enviada. */
enum EstadoCampana: string
{
    case Borrador = 'borrador';
    case Enviando = 'enviando';
    case Enviada = 'enviada';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Borrador => 'Borrador',
            self::Enviando => 'Enviándose',
            self::Enviada => 'Enviada',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Borrador => 'neutro',
            self::Enviando => 'aviso',
            self::Enviada => 'exito',
        };
    }
}
