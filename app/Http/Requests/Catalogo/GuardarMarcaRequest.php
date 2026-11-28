<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

/** Nombre de una marca. El enlace lo genera el servicio. */
class GuardarMarcaRequest extends Solicitud
{
    public function rules(): array
    {
        return ['nombre' => ['required', 'string', 'min:2', 'max:80']];
    }

    public function attributes(): array
    {
        return ['nombre' => 'el nombre'];
    }
}
