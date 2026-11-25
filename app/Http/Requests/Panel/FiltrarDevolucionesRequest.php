<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoDevolucion;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class FiltrarDevolucionesRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoDevolucion::class)],
        ];
    }
}
