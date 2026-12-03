<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;
use Carbon\CarbonImmutable;

/** Mes del balance o del reporte (AAAA-MM). Vacío: el mes en curso. */
class MesFinanzasRequest extends Solicitud
{
    public function rules(): array
    {
        return ['mes' => ['nullable', 'date_format:Y-m']];
    }

    public function attributes(): array
    {
        return ['mes' => 'el mes'];
    }

    public function mes(): CarbonImmutable
    {
        $mes = $this->validated('mes');

        return $mes ? CarbonImmutable::createFromFormat('!Y-m', $mes)->startOfMonth() : CarbonImmutable::now()->startOfMonth();
    }
}
