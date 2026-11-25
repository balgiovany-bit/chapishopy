<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

class ResponderResenaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'respuesta' => ['required', 'string', 'min:2', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['respuesta' => 'la respuesta'];
    }
}
