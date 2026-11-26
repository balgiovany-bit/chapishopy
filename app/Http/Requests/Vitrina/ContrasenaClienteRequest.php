<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

class ContrasenaClienteRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'la contraseña'];
    }
}
