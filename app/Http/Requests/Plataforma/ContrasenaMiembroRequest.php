<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

/** Contraseña temporal que el superadministrador le asigna a un miembro del equipo. */
class ContrasenaMiembroRequest extends Solicitud
{
    protected $errorBag = 'contrasena';

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'la contraseña'];
    }
}
