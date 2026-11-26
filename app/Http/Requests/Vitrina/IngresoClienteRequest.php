<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

class IngresoClienteRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return ['email' => 'el correo', 'password' => 'la contraseña'];
    }
}
