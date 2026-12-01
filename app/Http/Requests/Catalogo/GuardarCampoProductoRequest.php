<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;
use App\Models\CampoProducto;
use Illuminate\Validation\Rule;

/**
 * Un campo de producto. Al crearlo se elige el tipo; después ya no cambia.
 * Las opciones de una lista llegan en un cuadro de texto, una por renglón (o
 * separadas por comas), y se convierten en lista antes de validar.
 */
class GuardarCampoProductoRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();
        $this->merge(['obligatorio' => $this->boolean('obligatorio')]);

        $opciones = $this->input('opciones');
        if (is_string($opciones)) {
            $partes = preg_split('/[\r\n,]+/u', $opciones) ?: [];
            $this->merge(['opciones' => array_values(array_unique(array_filter(array_map('trim', $partes), fn (string $parte) => $parte !== '')))]);
        }
    }

    public function rules(): array
    {
        $creando = $this->isMethod('post');

        return [
            'nombre' => ['required', 'string', 'min:2', 'max:60'],
            'tipo' => $creando ? ['required', 'string', Rule::in(array_keys(CampoProducto::TIPOS))] : ['exclude'],
            'opciones' => [$creando ? 'required_if:tipo,lista' : 'nullable', 'array', 'min:2', 'max:30'],
            'opciones.*' => ['string', 'max:60'],
            'unidad' => ['nullable', 'string', 'max:15'],
            'ayuda' => ['nullable', 'string', 'max:150'],
            'obligatorio' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'opciones.required_if' => 'Escriba las opciones de la lista, una por renglón.',
            'opciones.min' => 'Una lista necesita al menos dos opciones.',
        ];
    }

    public function attributes(): array
    {
        return ['nombre' => 'el nombre', 'tipo' => 'el tipo', 'opciones' => 'las opciones', 'unidad' => 'la unidad', 'ayuda' => 'la ayuda'];
    }
}
