<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

/** Opción nueva (nombre y valores) o valores nuevos para una opción existente. */
class OpcionRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'nombre' => [$this->routeIs('*.opciones.store') ? 'required' : 'exclude', 'string', 'max:40'],
            'valores' => ['required', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'el nombre de la opción', 'valores' => 'los valores'];
    }
}
