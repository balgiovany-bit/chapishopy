<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Dueno = 'dueno';
    case Administrador = 'administrador';
    case Empleado = 'empleado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dueno => 'Dueño',
            self::Administrador => 'Administrador',
            self::Empleado => 'Empleado',
        };
    }

    /** Roles que el dueño puede asignar desde el panel. Solo hay un dueño por tienda. */
    public static function asignables(): array
    {
        return [self::Administrador, self::Empleado];
    }
}
