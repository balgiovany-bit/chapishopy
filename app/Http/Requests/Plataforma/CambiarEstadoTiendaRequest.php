<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoTienda;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class CambiarEstadoTiendaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoTienda::class)],
            'motivo' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }
}
