<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

class AvisosClienteRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'acepta_marketing' => ['required', 'boolean'],
        ];
    }
}
