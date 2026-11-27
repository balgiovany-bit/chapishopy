<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\RolPlataforma;
use App\Http\Requests\Solicitud;
use App\Models\AdministradorPlataforma;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Alta y edición de un miembro del equipo. Al crear se pide la contraseña
 * inicial; al editar solo nombre y rol (el correo es su identidad y la
 * contraseña tiene su propio formulario). El rol sale del enum.
 */
class MiembroEquipoRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        $reglas = [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'rol' => ['required', 'string', Rule::enum(RolPlataforma::class)],
        ];

        if ($this->isMethod('post')) {
            $reglas['email'] = ['required', 'string', 'email', 'max:255', Rule::unique(AdministradorPlataforma::class, 'email')];
            $reglas['password'] = ['required', 'string', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        return ['nombre' => 'el nombre', 'email' => 'el correo', 'rol' => 'el rol', 'password' => 'la contraseña'];
    }
}
