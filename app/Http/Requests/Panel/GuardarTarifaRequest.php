<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Rules\Monto;
use Illuminate\Validation\Rule;

/**
 * Tarifa de envío a un municipio o, sin municipio, a todo el departamento.
 * Una zona tiene una sola tarifa (también cuando el municipio es nulo).
 */
class GuardarTarifaRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activa' => $this->boolean('activa')]);
    }

    public function rules(): array
    {
        $tarifa = $this->route('tarifa');

        return [
            'departamento_id' => [
                'required', 'integer', Rule::exists('departamentos', 'id'),
                Rule::unique('tarifas_envio', 'departamento_id')
                    ->where('tienda_id', app(ContextoTienda::class)->id())
                    ->where('municipio_clave', (int) $this->input('municipio_id'))
                    ->ignore($tarifa?->id),
            ],
            'municipio_id' => ['nullable', 'integer', Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id'))],
            'costo' => ['required', 'string', new Monto(permitirCero: true)],
            'dias_estimados' => ['nullable', 'integer', 'min:0', 'max:60'],
            'monto_envio_gratis' => ['nullable', 'string', new Monto],
            'activa' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'departamento_id.unique' => 'Esa zona ya tiene una tarifa. Edítela en lugar de crear otra.',
            'municipio_id.exists' => 'El municipio no pertenece al departamento elegido.',
        ];
    }

    public function attributes(): array
    {
        return [
            'departamento_id' => 'el departamento',
            'municipio_id' => 'el municipio',
            'costo' => 'el costo',
            'dias_estimados' => 'los días estimados',
            'monto_envio_gratis' => 'el monto para envío gratis',
        ];
    }
}
