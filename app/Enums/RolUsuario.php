<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Dueno = 'DUENO';
    case Empleado = 'EMPLEADO';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Dueno => 'Dueño',
            self::Empleado => 'Empleado',
        };
    }

    /** Roles que el dueño puede asignar desde el panel. Solo hay un dueño por tienda. */
    public static function asignables(): array
    {
        return [self::Empleado];
    }
}
