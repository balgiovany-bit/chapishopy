<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/** Que el producto esté en el pedido y no se haya calificado ya lo decide ServicioResenas. */
class ResenaRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', 'min:1'],
            'calificacion' => ['required', 'integer', 'between:1,5'],
            'comentario' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'calificacion' => 'la calificación',
            'comentario' => 'el comentario',
        ];
    }
}
