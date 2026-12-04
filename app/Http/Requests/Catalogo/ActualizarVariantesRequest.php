<?php

namespace App\Http\Requests\Catalogo;

use App\Http\Requests\Solicitud;
use App\Rules\Monto;

/** Edición en lote de la tabla de variantes. Que cada id sea de este producto lo verifica el servicio. */
class ActualizarVariantesRequest extends Solicitud
{
    protected function prepareForValidation(): void
    {
        $variantes = $this->input('variantes');

        if (! is_array($variantes)) {
            return;
        }

        foreach ($variantes as $id => $fila) {
            if (! is_array($fila)) {
                continue;
            }
            foreach (['sku', 'precio', 'precio_comparacion', 'costo', 'stock', 'peso_gramos'] as $campo) {
                if (isset($fila[$campo]) && is_string($fila[$campo])) {
                    $fila[$campo] = trim($fila[$campo]) === '' ? null : trim($fila[$campo]);
                }
            }
            $fila['activa'] = filter_var($fila['activa'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $variantes[$id] = $fila;
        }

        $this->merge(['variantes' => $variantes]);
    }

    public function rules(): array
    {
        return [
            'variantes' => ['required', 'array', 'min:1', 'max:500'],
            'variantes.*.sku' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9-]+$/'],
            'variantes.*.precio' => ['required', 'string', new Monto],
            'variantes.*.precio_comparacion' => ['nullable', 'string', new Monto],
            // Costo de compra: interno, opcional y puede ser cero (un obsequio).
            'variantes.*.costo' => ['nullable', 'string', new Monto(permitirCero: true)],
            'variantes.*.stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'variantes.*.peso_gramos' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variantes.*.activa' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return ['variantes.*.sku.regex' => 'El SKU solo admite letras, números y guiones.'];
    }

    public function attributes(): array
    {
        return [
            'variantes.*.sku' => 'el SKU',
            'variantes.*.precio' => 'el precio',
            'variantes.*.precio_comparacion' => 'el precio anterior',
            'variantes.*.costo' => 'el costo',
            'variantes.*.stock' => 'el stock',
            'variantes.*.peso_gramos' => 'el peso',
        ];
    }
}
