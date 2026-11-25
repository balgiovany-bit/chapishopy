<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;
use App\Models\CarritoItem;

class CambiarCantidadRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'cantidad' => ['required', 'integer', 'min:1', 'max:'.CarritoItem::CANTIDAD_MAXIMA],
        ];
    }

    public function messages(): array
    {
        return ['cantidad.max' => 'Puede llevar hasta :max unidades por producto.'];
    }

    public function attributes(): array
    {
        return ['cantidad' => 'la cantidad'];
    }
}
