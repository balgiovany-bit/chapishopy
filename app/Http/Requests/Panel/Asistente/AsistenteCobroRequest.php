<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Paso «Cobros»: transferencia con sus datos de banco y contra entrega; al menos una. */
class AsistenteCobroRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['transferencia' => $this->boolean('transferencia'), 'contra_entrega' => $this->boolean('contra_entrega')]);
    }

    public function rules(): array
    {
        return [
            'transferencia' => ['boolean'],
            'contra_entrega' => ['boolean', 'accepted_if:transferencia,false'],
            'banco' => ['exclude_unless:transferencia,true', 'required', 'string', 'max:80'],
            'tipo_cuenta' => ['exclude_unless:transferencia,true', 'nullable', Rule::in(['monetaria', 'de ahorro'])],
            'cuenta' => ['exclude_unless:transferencia,true', 'required', 'string', 'max:40', 'regex:/^[0-9 -]+$/'],
            'titular' => ['exclude_unless:transferencia,true', 'required', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'contra_entrega.accepted_if' => 'Elija al menos una forma de cobrar: transferencia o contra entrega.',
            'cuenta.regex' => 'El número de cuenta solo lleva números y guiones.',
        ];
    }

    public function attributes(): array
    {
        return ['banco' => 'el banco', 'cuenta' => 'el número de cuenta', 'titular' => 'a nombre de quién está la cuenta'];
    }
}
