<?php

namespace App\Http\Requests\Panel;

use App\Enums\RolUsuario;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** El correo no se cambia aquí: es la identidad de inicio de sesión del empleado. */
class ActualizarUsuarioRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'rol' => ['required', Rule::in(array_map(fn (RolUsuario $rol) => $rol->value, RolUsuario::asignables()))],
            'activo' => ['required', 'boolean'],
        ];
    }
}
