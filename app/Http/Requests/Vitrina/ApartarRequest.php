<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Models\CarritoItem;

/**
 * Apartar unidades de un producto que no se compra en línea. Que la variante
 * se pueda apartar y que la sucursal sea de esta tienda lo decide el
 * servicio, con el ámbito de tienda. Ningún monto viene del navegador.
 */
class ApartarRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'llave_idempotencia' => ['required', 'uuid'],
            'variante_id' => ['required', 'integer'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.CarritoItem::CANTIDAD_MAXIMA],
            'punto_retiro_id' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'punto_retiro_id.required' => 'Elija en qué sucursal lo recoge.',
            'llave_idempotencia.*' => 'El formulario venció. Recargue la página.',
        ];
    }

    public function attributes(): array
    {
        return ['cantidad' => 'la cantidad'];
    }
}
