<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/** «Cerrar mi cuenta»: confirma escribiendo su correo. Que sea el suyo lo comprueba el servicio. */
class CerrarCuentaClienteRequest extends Solicitud
{
    protected array $camposEnMinusculas = ['confirmacion'];

    public function rules(): array
    {
        return [
            'confirmacion' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['confirmacion.required' => 'Escriba el correo de su cuenta para confirmar.'];
    }
}
