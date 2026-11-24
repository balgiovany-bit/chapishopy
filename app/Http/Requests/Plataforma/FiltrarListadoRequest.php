<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Filtros de los listados de plataforma (tiendas, auditoría, impersonaciones). */
class FiltrarListadoRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'buscar' => ['nullable', 'string', 'max:100'],
            'estado' => ['nullable', Rule::enum(EstadoTienda::class)],
            'evento' => ['nullable', Rule::enum(EventoAuditoria::class)],
            'tienda' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
