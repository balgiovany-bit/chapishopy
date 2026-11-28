<?php

namespace App\Enums;

/** Rubro de la tienda, para agruparla en el directorio público de la plataforma. */
enum RubroTienda: string
{
    case Alimentos = 'alimentos';
    case Ropa = 'ropa';
    case Artesania = 'artesania';
    case Hogar = 'hogar';
    case Belleza = 'belleza';
    case Joyeria = 'joyeria';
    case Tecnologia = 'tecnologia';
    case Libros = 'libros';
    case Ferreteria = 'ferreteria';
    case Deportes = 'deportes';
    case Mascotas = 'mascotas';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Alimentos => 'Alimentos y bebidas',
            self::Ropa => 'Ropa y calzado',
            self::Artesania => 'Artesanía y textiles',
            self::Hogar => 'Hogar y decoración',
            self::Belleza => 'Belleza y cuidado personal',
            self::Joyeria => 'Joyería y accesorios',
            self::Tecnologia => 'Tecnología',
            self::Libros => 'Libros y papelería',
            self::Ferreteria => 'Ferretería y construcción',
            self::Deportes => 'Deportes',
            self::Mascotas => 'Mascotas',
            self::Otro => 'Otros',
        };
    }
}
