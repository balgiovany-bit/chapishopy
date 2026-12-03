<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

/**
 * Contraseña temporal para un dueño o empleado que no puede recuperarla por
 * correo. El motivo debe decir cómo se verificó su identidad.
 */
class RestablecerContrasenaUsuarioRequest extends Solicitud
{
    protected $errorBag = 'contrasena';

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:20', 'max:500'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'la contraseña temporal'];
    }

    public function messages(): array
    {
        return ['motivo.min' => 'Explique con al menos :min caracteres cómo verificó su identidad (por ejemplo, el número de ticket y la videollamada).'];
    }
}
