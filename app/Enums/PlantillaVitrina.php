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

    public function descripcion(): string
    {
        return match ($this) {
            self::Clasica => 'Encabezado blanco con menú de categorías y tarjetas con borde. Sirve para casi todo.',
            self::Moderna => 'Encabezado de color, portada grande y tarjetas redondeadas con sombra.',
            self::Minimalista => 'Mucho espacio en blanco, logo centrado y fotos protagonistas.',
        };
    }

    /**
     * Componente Blade de la plantilla. La vista sale de este match, nunca de
     * un texto guardado en la base.
     */
    public function componente(): string
    {
        return match ($this) {
            self::Clasica => 'vitrina.plantillas.clasica',
            self::Moderna => 'vitrina.plantillas.moderna',
            self::Minimalista => 'vitrina.plantillas.minimalista',
        };
    }
}
