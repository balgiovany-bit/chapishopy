<?php

namespace App\Http\Requests\Panel;

use App\Enums\MetodoReembolso;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class RegistrarReembolsoRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'metodo_reembolso' => ['required', Rule::enum(MetodoReembolso::class)],
            // Monto con dos decimales como texto: se compara con bcmath, nunca como flotante.
            'monto_reembolsado' => ['required', 'string', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'metodo_reembolso' => 'el método de reembolso',
            'monto_reembolsado' => 'el monto reembolsado',
        ];
    }

    public function monto(): string
    {
        return bcadd((string) $this->validated('monto_reembolsado'), '0', 2);
    }
}
