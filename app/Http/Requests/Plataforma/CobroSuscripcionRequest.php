<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\MetodoCobro;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Cobro de suscripción que ya entró. El plan no se recibe: sale de la suscripción vigente de la tienda. */
class CobroSuscripcionRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'tienda_id' => ['required', 'integer', Rule::exists('tiendas', 'id')],
            'monto' => ['required', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'cobrado_el' => ['required', 'date', 'before_or_equal:today'],
            'periodo_desde' => ['nullable', 'date'],
            'periodo_hasta' => ['nullable', 'date', 'after_or_equal:periodo_desde'],
            'metodo' => ['required', 'string', Rule::enum(MetodoCobro::class)],
            'referencia' => ['nullable', 'string', 'max:80'],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['cobrado_el.before_or_equal' => 'Solo se registra lo que ya entró: la fecha no puede ser futura.'];
    }

    public function attributes(): array
    {
        return [
            'tienda_id' => 'la tienda', 'monto' => 'el monto', 'cobrado_el' => 'la fecha del cobro', 'periodo_desde' => 'el inicio del periodo',
            'periodo_hasta' => 'el fin del periodo', 'metodo' => 'el método', 'referencia' => 'la referencia', 'notas' => 'las notas',
        ];
    }
}
