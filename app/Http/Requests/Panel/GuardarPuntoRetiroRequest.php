<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Concerns\ValidaUbicacion;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class GuardarPuntoRetiroRequest extends Solicitud
{
    use ValidaUbicacion;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['activo' => $this->boolean('activo')]);
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'departamento_id' => ['required', 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => ['required', 'integer', Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id'))],
            'direccion' => ['required', 'string', 'max:255'],
            'horario' => ['nullable', 'string', 'max:160'],
            'activo' => ['boolean'],
        ] + $this->reglasUbicacion();
    }

    public function messages(): array
    {
        return ['municipio_id.exists' => 'El municipio no pertenece al departamento elegido.'] + $this->mensajesUbicacion();
    }

    public function attributes(): array
    {
        return [
            'nombre' => 'el nombre',
            'departamento_id' => 'el departamento',
            'municipio_id' => 'el municipio',
            'direccion' => 'la dirección',
            'horario' => 'el horario',
        ];
    }
}
