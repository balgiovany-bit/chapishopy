<?php

namespace App\Enums;

/**
 * Los tres layouts de la vitrina. Se resuelven a una vista existente, nunca a
 * un nombre de archivo que venga de la base.
 */
enum PlantillaVitrina: string
{
    case Clasica = 'clasica';
    case Moderna = 'moderna';
    case Minimalista = 'minimalista';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Clasica => 'Clásica',
            self::Moderna => 'Moderna',
            self::Minimalista => 'Minimalista',
        };
    }
}
