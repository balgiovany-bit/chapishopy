<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\PeriodoEstadisticas;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Estadísticas de la plataforma: periodo de una lista y si suma las tiendas de ejemplo. El permiso lo pide la ruta. */
class VerEstadisticasPlataformaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'periodo' => ['nullable', 'string', Rule::enum(PeriodoEstadisticas::class)],
            'ejemplo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['periodo' => 'Elija un periodo de la lista.'];
    }

    public function periodo(): PeriodoEstadisticas
    {
        return PeriodoEstadisticas::tryFrom((string) $this->validated('periodo')) ?? PeriodoEstadisticas::TreintaDias;
    }

    public function conEjemplo(): bool
    {
        return (bool) $this->validated('ejemplo');
    }
}
