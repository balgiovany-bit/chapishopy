<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;

class IniciarSesionRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
