<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;

class IniciarImpersonacionRequest extends Solicitud
{
    /** Bolsa de errores propia: la ficha de tienda tiene varios formularios. */
    protected $errorBag = 'impersonacion';

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:15', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.min' => 'Explique el motivo con al menos :min caracteres (por ejemplo, el número de ticket y qué se va a revisar).',
        ];
    }
}
