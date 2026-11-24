<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

class RestablecerContrasenaRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'token' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
