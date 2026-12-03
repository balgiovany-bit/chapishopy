<?php

namespace App\Enums;

/**
 * Roles del equipo de la plataforma. Los permisos se deciden aquí y en ningún
 * otro lado: las Gates de AppServiceProvider solo preguntan a este enum.
 * Ninguno da acceso a datos de una tienda sin impersonar.
 */
enum RolPlataforma: string
{
    case Superadministrador = 'superadministrador';
    case Soporte = 'soporte';
    case Monitoreo = 'monitoreo';

    /** Permisos (nombres de las Gates). Ver solo es común a todos. */
    public const EQUIPO = 'plataforma.equipo';

    public const PLANES = 'plataforma.planes';

    public const TIENDAS = 'plataforma.tiendas';

    public const IMPERSONAR = 'plataforma.impersonar';

    public const SOPORTE = 'plataforma.soporte';

    public const COMUNICADOS = 'plataforma.comunicados';

    /** Balance, cobros, gastos y diagnóstico de ofertas: solo la dirección. */
    public const FINANZAS = 'plataforma.finanzas';

    public const PERMISOS = [self::EQUIPO, self::PLANES, self::TIENDAS, self::IMPERSONAR, self::SOPORTE, self::COMUNICADOS, self::FINANZAS];

    public function puede(string $permiso): bool
    {
        return match ($this) {
            self::Superadministrador => in_array($permiso, self::PERMISOS, true),
            self::Soporte => in_array($permiso, [self::IMPERSONAR, self::SOPORTE], true),
            self::Monitoreo => false,
        };
    }

    public function etiqueta(): string
    {
        return match ($this) {
            self::Superadministrador => 'Superadministrador',
            self::Soporte => 'Soporte',
            self::Monitoreo => 'Monitoreo',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Superadministrador => 'Todo: equipo, planes, tiendas, finanzas, comunicados, soporte e impersonación.',
            self::Soporte => 'Atiende solicitudes y quejas, y entra a una tienda como soporte (con motivo).',
            self::Monitoreo => 'Solo consulta: tableros, tiendas, auditoría y solicitudes.',
        };
    }
}
