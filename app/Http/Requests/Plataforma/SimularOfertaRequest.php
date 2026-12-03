<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/**
 * Datos de la oferta a diagnosticar. Sin plan elegido solo se muestra el
 * formulario. Se da el precio nuevo o el descuento, no los dos.
 */
class SimularOfertaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'plan_id' => ['nullable', 'integer', Rule::exists('planes', 'id')],
            'precio' => ['exclude_without:plan_id', 'nullable', 'required_without:descuento', 'decimal:0,2', 'min:0', 'max:9999999999.99'],
            'descuento' => ['exclude_without:plan_id', 'nullable', 'required_without:precio', 'prohibits:precio', 'decimal:0,1', 'gt:0', 'max:100'],
            'meses' => ['exclude_without:plan_id', 'required', 'integer', 'min:1', 'max:24'],
            'alcance' => ['exclude_without:plan_id', 'required', 'string', Rule::in(['nuevas', 'todas'])],
        ];
    }

    public function messages(): array
    {
        return [
            'precio.required_without' => 'Escriba el precio de la oferta o el porcentaje de descuento.',
            'descuento.required_without' => 'Escriba el precio de la oferta o el porcentaje de descuento.',
            'descuento.prohibits' => 'Use el precio o el descuento, no los dos.',
        ];
    }

    public function attributes(): array
    {
        return ['plan_id' => 'el plan', 'precio' => 'el precio de la oferta', 'descuento' => 'el descuento', 'meses' => 'los meses', 'alcance' => 'a quién aplica'];
    }
}
