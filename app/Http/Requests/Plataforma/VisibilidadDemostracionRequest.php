<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;

/** Mostrar u ocultar las tiendas de demostración. */
class VisibilidadDemostracionRequest extends Solicitud
{
    public function rules(): array
    {
        return ['visible' => ['required', 'boolean']];
    }
}
