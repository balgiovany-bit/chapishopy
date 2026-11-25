<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;

/** Instrucciones de transferencia y aceptación de pago contra entrega. Solo el dueño. */
class GuardarMetodosPagoRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['contra_entrega' => $this->boolean('contra_entrega')]);
    }

    public function rules(): array
    {
        return [
            'transferencia_instrucciones' => ['nullable', 'string', 'max:1000'],
            'contra_entrega' => ['boolean'],
        ];
    }

    public function attributes(): array
    {
        return ['transferencia_instrucciones' => 'las instrucciones de transferencia'];
    }
}
