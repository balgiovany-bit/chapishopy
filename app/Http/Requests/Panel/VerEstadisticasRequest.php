<?php

namespace App\Http\Requests\Panel;

use App\Enums\PeriodoEstadisticas;
use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use Illuminate\Validation\Rule;

/** Estadísticas de la tienda: dueño y administrador, de una lista de periodos. */
class VerEstadisticasRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('verEstadisticas', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return [
            'periodo' => ['nullable', 'string', Rule::enum(PeriodoEstadisticas::class)],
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
}
