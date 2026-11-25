<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/**
 * Qué vuelve de un pedido: por renglón, cuántas unidades y si reingresan al
 * inventario. Que los renglones sean del pedido y no se devuelva más de lo
 * vendido lo decide ServicioDevoluciones, con los renglones bloqueados.
 */
class RegistrarDevolucionRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'min:3', 'max:255'],
            'items' => ['nullable', 'array', 'max:200'],
            'items.*' => ['array'],
            'items.*.cantidad' => ['required', 'integer', 'min:0', 'max:9999'],
            'items.*.reingresa' => ['nullable', 'boolean'],
            'devolver_envio' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'motivo' => 'el motivo',
            'items.*.cantidad' => 'la cantidad',
        ];
    }

    /** @return array<int, array{cantidad: int, reingresa: bool}> */
    public function renglones(): array
    {
        $renglones = [];

        foreach ($this->validated('items') ?? [] as $id => $renglon) {
            if (ctype_digit((string) $id)) {
                $renglones[(int) $id] = ['cantidad' => (int) $renglon['cantidad'], 'reingresa' => (bool) ($renglon['reingresa'] ?? false)];
            }
        }

        return $renglones;
    }
}
