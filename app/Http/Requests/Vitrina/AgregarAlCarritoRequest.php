<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Models\CarritoItem;

/**
 * Solo la variante y la cantidad. Cualquier precio o total que mande el
 * navegador se ignora: no está en las reglas y no llega al servicio. Que la
 * variante sea de esta tienda y se pueda vender lo decide el servicio, con el
 * ámbito de tienda.
 */
class AgregarAlCarritoRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'variante_id' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.CarritoItem::CANTIDAD_MAXIMA],
        ];
    }

    public function messages(): array
    {
        return [
            'variante_id.required' => 'Elija una opción del producto.',
            'cantidad.max' => 'Puede llevar hasta :max unidades por producto.',
        ];
    }

    public function attributes(): array
    {
        return ['variante_id' => 'la opción', 'cantidad' => 'la cantidad'];
    }
}
