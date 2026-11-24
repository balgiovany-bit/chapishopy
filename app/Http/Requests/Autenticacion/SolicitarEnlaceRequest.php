<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;

class SolicitarEnlaceRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }
}
