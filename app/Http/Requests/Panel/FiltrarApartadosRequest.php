<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoApartado;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class FiltrarApartadosRequest extends Solicitud
{
    public function rules(): array
    {
        return ['estado' => ['nullable', Rule::enum(EstadoApartado::class)]];
    }

    /** Por defecto, los que esperan que el comprador los recoja. */
    public function estado(): EstadoApartado
    {
        return EstadoApartado::tryFrom((string) $this->validated('estado')) ?? EstadoApartado::Activo;
    }
}
