<?php

namespace App\Http\Requests\Panel\Asistente;

use App\Http\Requests\Solicitud;
use App\Rules\Monto;
use Illuminate\Validation\Rule;

/** Paso «Entregas»: envío a todo el país con un costo, retiro en tienda, o los dos. */
class AsistenteEntregaRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['envio' => $this->boolean('envio'), 'retiro' => $this->boolean('retiro')]);
    }

    public function rules(): array
    {
        return [
            // Al menos una forma de entregar.
            'envio' => ['boolean', 'accepted_if:retiro,false'],
            'retiro' => ['boolean'],
            'costo' => ['exclude_unless:envio,true', 'required', 'string', new Monto(permitirCero: true)],
            'dias_estimados' => ['exclude_unless:envio,true', 'nullable', 'integer', 'min:0', 'max:60'],
            'punto_nombre' => ['exclude_unless:retiro,true', 'required', 'string', 'min:2', 'max:120'],
            'punto_direccion' => ['exclude_unless:retiro,true', 'required', 'string', 'max:255'],
            'punto_horario' => ['exclude_unless:retiro,true', 'nullable', 'string', 'max:160'],
            'punto_departamento_id' => ['exclude_unless:retiro,true', 'required', 'integer', Rule::exists('departamentos', 'id')],
            'punto_municipio_id' => ['exclude_unless:retiro,true', 'required', 'integer', Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('punto_departamento_id'))],
        ];
    }

    public function messages(): array
    {
        return ['envio.accepted_if' => 'Elija al menos una forma de entregar: envío o retiro en tienda.'];
    }

    public function attributes(): array
    {
        return [
            'costo' => 'el costo de envío', 'dias_estimados' => 'los días de entrega',
            'punto_nombre' => 'el nombre del lugar', 'punto_direccion' => 'la dirección', 'punto_horario' => 'el horario',
            'punto_departamento_id' => 'el departamento', 'punto_municipio_id' => 'el municipio',
        ];
    }
}
