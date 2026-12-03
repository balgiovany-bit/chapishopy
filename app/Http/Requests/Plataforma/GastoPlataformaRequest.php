<?php

namespace App\Http\Requests\Plataforma;

use App\Enums\CategoriaGasto;
use App\Enums\PeriodicidadGasto;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Gasto de la plataforma. En dólares el tipo de cambio es obligatorio; en quetzales se ignora. */
class GastoPlataformaRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        if (is_string($this->input('moneda'))) {
            $this->merge(['moneda' => mb_strtoupper(trim($this->input('moneda')))]);
        }
    }

    public function rules(): array
    {
        return [
            'concepto' => ['required', 'string', 'min:3', 'max:120'],
            'categoria' => ['required', 'string', Rule::enum(CategoriaGasto::class)],
            'proveedor' => ['nullable', 'string', 'max:120'],
            'monto' => ['required', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'moneda' => ['required', 'string', Rule::in(['GTQ', 'USD'])],
            'tipo_cambio' => ['nullable', 'required_if:moneda,USD', 'decimal:0,4', 'min:1', 'max:100'],
            'periodicidad' => ['required', 'string', Rule::enum(PeriodicidadGasto::class)],
            'vigente_desde' => ['required', 'date'],
            'vigente_hasta' => ['nullable', 'date', 'after_or_equal:vigente_desde'],
            'notas' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['tipo_cambio.required_if' => 'Un gasto en dólares necesita el tipo de cambio con que se pagó.'];
    }

    public function attributes(): array
    {
        return [
            'concepto' => 'el concepto', 'categoria' => 'la categoría', 'proveedor' => 'el proveedor', 'monto' => 'el monto',
            'moneda' => 'la moneda', 'tipo_cambio' => 'el tipo de cambio', 'periodicidad' => 'la periodicidad',
            'vigente_desde' => 'el inicio', 'vigente_hasta' => 'el fin', 'notas' => 'las notas',
        ];
    }
}
