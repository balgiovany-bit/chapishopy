<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\TipoDte;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class FiltrarDocumentosRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoDocumentoFiscal::class)],
            'tipo' => ['nullable', Rule::enum(TipoDte::class)],
        ];
    }
}
