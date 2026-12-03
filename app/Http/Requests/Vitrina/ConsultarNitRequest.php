<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/** NIT que escribe el comprador en el checkout. El dígito verificador lo comprueba el servicio. */
class ConsultarNitRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'nit' => ['required', 'string', 'max:20'],
        ];
    }
}
