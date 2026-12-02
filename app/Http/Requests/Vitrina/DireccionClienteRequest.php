<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Concerns\ValidaUbicacion;
use App\Http\Requests\Solicitud;
use App\Rules\TelefonoGuatemala;
use Illuminate\Validation\Rule;

/** Dirección de envío guardada. El municipio debe ser del departamento elegido. */
class DireccionClienteRequest extends Solicitud
{
    use ValidaUbicacion;

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'telefono' => TelefonoGuatemala::normalizar($this->input('telefono')),
            'es_principal' => $this->boolean('es_principal'),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre_contacto' => ['required', 'string', 'min:2', 'max:120'],
            'telefono' => ['required', 'string', new TelefonoGuatemala],
            'departamento_id' => ['required', 'integer', Rule::exists('departamentos', 'id')],
            'municipio_id' => [
                'required', 'integer',
                Rule::exists('municipios', 'id')->where('departamento_id', (int) $this->input('departamento_id')),
            ],
            'direccion' => ['required', 'string', 'max:255'],
            // Mismo largo que acepta el checkout, para que la dirección guardada siempre se pueda usar.
            'referencia' => ['nullable', 'string', 'max:255'],
            'es_principal' => ['boolean'],
        ] + $this->reglasUbicacion();
    }

    public function messages(): array
    {
        return ['municipio_id.exists' => 'El municipio no pertenece al departamento elegido.'] + $this->mensajesUbicacion();
    }

    public function attributes(): array
    {
        return [
            'nombre_contacto' => 'quién recibe',
            'telefono' => 'el teléfono',
            'departamento_id' => 'el departamento',
            'municipio_id' => 'el municipio',
            'direccion' => 'la dirección',
            'referencia' => 'la referencia',
        ];
    }
}
