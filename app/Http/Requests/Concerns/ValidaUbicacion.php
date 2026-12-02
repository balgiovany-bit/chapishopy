<?php

namespace App\Http\Requests\Concerns;

/**
 * Un punto del mapa: latitud y longitud con hasta seis decimales, las dos o
 * ninguna, y dentro de Guatemala (con un margen pequeño en la frontera). Se
 * reciben como texto y se guardan en DECIMAL(9,6): nunca pasan por float.
 */
trait ValidaUbicacion
{
    /** @return array<string, list<string>> */
    protected function reglasUbicacion(): array
    {
        return [
            'latitud' => ['nullable', 'required_with:longitud', 'string', 'regex:/^-?\d{1,2}(\.\d{1,6})?$/', 'numeric', 'between:13.5,18'],
            'longitud' => ['nullable', 'required_with:latitud', 'string', 'regex:/^-?\d{1,3}(\.\d{1,6})?$/', 'numeric', 'between:-92.5,-88'],
        ];
    }

    /** @return array<string, string> */
    protected function mensajesUbicacion(): array
    {
        return [
            'latitud.between' => 'El punto del mapa debe estar en Guatemala.',
            'longitud.between' => 'El punto del mapa debe estar en Guatemala.',
            'latitud.regex' => 'Marque el punto tocando el mapa.',
            'longitud.regex' => 'Marque el punto tocando el mapa.',
            'latitud.required_with' => 'Marque el punto tocando el mapa.',
            'longitud.required_with' => 'Marque el punto tocando el mapa.',
        ];
    }
}
