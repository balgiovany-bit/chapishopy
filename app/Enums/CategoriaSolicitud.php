<?php

namespace App\Enums;

/** Categoría de una solicitud. El comprador solo elige entre las de comprador. */
enum CategoriaSolicitud: string
{
    case SoporteTecnico = 'soporte_tecnico';
    case Facturacion = 'facturacion';
    case Pagos = 'pagos';
    case CambioCuenta = 'cambio_cuenta';
    case Queja = 'queja';
    case Devolucion = 'devolucion';
    case Sugerencia = 'sugerencia';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::SoporteTecnico => 'Soporte técnico',
            self::Facturacion => 'Facturación electrónica',
            self::Pagos => 'Cobros y pagos',
            self::CambioCuenta => 'Cambio en mi cuenta o plan',
            self::Queja => 'Queja',
            self::Devolucion => 'Devolución o cambio',
            self::Sugerencia => 'Sugerencia',
            self::Otro => 'Otro',
        };
    }

    /** @return list<self> */
    public static function deComercio(): array
    {
        return [self::SoporteTecnico, self::Facturacion, self::Pagos, self::CambioCuenta, self::Queja, self::Sugerencia, self::Otro];
    }

    /** @return list<self> */
    public static function deComprador(): array
    {
        return [self::Queja, self::Devolucion, self::Sugerencia, self::Otro];
    }
}
