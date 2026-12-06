<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/**
 * El corazón de la ficha. Solo se valida la forma: que el producto sea de esta
 * tienda y esté a la venta lo comprueba ServicioFavoritos con el ámbito de tienda.
 */
class GuardarFavoritoRequest extends Solicitud
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'producto_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
