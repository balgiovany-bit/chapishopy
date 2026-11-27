<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;

/**
 * Reinicio del doble factor del dueño cuando perdió el teléfono y los códigos
 * de recuperación. El motivo debe decir cómo se verificó que es el dueño.
 */
class ReiniciarDosFactoresRequest extends Solicitud
{
    protected $errorBag = 'dos_factores';

    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:20', 'max:500']];
    }

    public function messages(): array
    {
        return ['motivo.min' => 'Explique con al menos :min caracteres cómo verificó que es el dueño (por ejemplo, el número de ticket y la llamada).'];
    }
}
