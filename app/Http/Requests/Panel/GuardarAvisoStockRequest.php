<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioAvisoStock;

/** «Aviso de poco stock» en Mi tienda: el mínimo de la tienda y si quiere el resumen por correo. Solo el dueño. */
class GuardarAvisoStockRequest extends Solicitud
{
    public function authorize(): bool
    {
        return $this->user()->can('update', app(ContextoTienda::class)->tienda());
    }

    public function rules(): array
    {
        return [
            'minimo' => ['required', 'integer', 'min:0', 'max:'.ServicioAvisoStock::MINIMO_MAXIMO],
            'correo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'minimo.required' => 'Escriba cuántas unidades.',
            'minimo.integer' => 'Escriba un número entero de unidades.',
            'minimo.min' => 'El mínimo no puede ser negativo.',
            'minimo.max' => 'El mínimo puede ser hasta '.ServicioAvisoStock::MINIMO_MAXIMO.' unidades.',
        ];
    }
}
