<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

/** Cambio de contraseña con sesión iniciada. La actual la comprueba el servicio. */
class CambiarContrasenaClienteRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'password_actual' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['password_actual' => 'la contraseña actual', 'password' => 'la contraseña nueva'];
    }
}
