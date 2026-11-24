<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;

class FiltrarProductosRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:publicado,borrador'],
        ];
    }
}
