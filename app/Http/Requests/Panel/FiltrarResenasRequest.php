<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoResena;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class FiltrarResenasRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoResena::class)],
        ];
    }
}
