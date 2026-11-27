<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\CategoriaSolicitud;
use App\Enums\EstadoSolicitud;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Filtros de la bandeja de soporte. Sin estado: todas menos las cerradas. */
class FiltrarSoporteRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::in([...array_map(fn ($e) => $e->value, EstadoSolicitud::cases()), 'todas'])],
            'categoria' => ['nullable', Rule::enum(CategoriaSolicitud::class)],
            'origen' => ['nullable', Rule::in(['comercio', 'comprador'])],
            'asignada' => ['nullable', Rule::in(['mias', 'sin'])],
        ];
    }
}
