<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

class FiltrarClientesRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:120'],
            'promociones' => ['nullable', 'boolean'],
        ];
    }
}
