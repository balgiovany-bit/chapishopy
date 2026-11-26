<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rules\Password;

/** Que el correo no exista ya en la tienda no se valida aquí: revelaría qué correos tienen cuenta. */
class RegistroClienteRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['email'];

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', Password::min(10)->letters()->numbers()],
            'acepta_marketing' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['email' => 'el correo', 'password' => 'la contraseña'];
    }
}
