<?php

namespace App\Enums;

/** Cómo se muestra un comunicado en el panel de las tiendas. */
enum TonoComunicado: string
{
    case Info = 'info';
    case Aviso = 'aviso';
    case Mantenimiento = 'mantenimiento';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Info => 'Novedad',
            self::Aviso => 'Aviso importante',
            self::Mantenimiento => 'Mantenimiento',
        };
    }

    /** Tipo del componente <x-alerta>. */
    public function alerta(): string
    {
        return match ($this) {
            self::Info => 'info',
            self::Aviso, self::Mantenimiento => 'aviso',
        };
    }
}
