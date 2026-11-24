<?php

namespace App\Http\Requests\Panel;

use App\Enums\RolUsuario;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class GuardarUsuarioRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'rol' => ['required', Rule::in(array_map(fn (RolUsuario $rol) => $rol->value, RolUsuario::asignables()))],
        ];
    }

    public function messages(): array
    {
        return ['email.unique' => 'Ese correo ya tiene una cuenta en la plataforma.'];
    }
}
