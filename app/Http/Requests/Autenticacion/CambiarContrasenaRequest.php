<?php

namespace App\Http\Requests\Autenticacion;

use App\Http\Requests\Solicitud;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class CambiarContrasenaRequest extends Solicitud
{
    public function rules(): array
    {
        // El guard activo lo fija el middleware auth de la ruta.
        $guard = Auth::getDefaultDriver();

        return [
            'contrasena_actual' => ['required', 'string', "current_password:{$guard}"],
            'password' => ['required', 'string', 'confirmed', 'different:contrasena_actual', Password::defaults()],
        ];
    }

    public function attributes(): array
    {
        return ['password' => 'la nueva contraseña'];
    }
}
