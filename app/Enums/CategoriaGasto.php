<?php

namespace App\Enums;

/** En qué se va el dinero de la plataforma. */
enum CategoriaGasto: string
{
    case Infraestructura = 'infraestructura';
    case Dominio = 'dominio';
    case Correo = 'correo';
    case Pasarela = 'pasarela';
    case Facturacion = 'facturacion';
    case Software = 'software';
    case Personal = 'personal';
    case Publicidad = 'publicidad';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Infraestructura => 'Servidores e infraestructura',
            self::Dominio => 'Dominio y certificados',
            self::Correo => 'Envío de correo',
            self::Pasarela => 'Pasarela de pago',
            self::Facturacion => 'Certificador FEL',
            self::Software => 'Licencias y servicios',
            self::Personal => 'Personal',
            self::Publicidad => 'Publicidad',
            self::Otro => 'Otro',
        };
    }
}
