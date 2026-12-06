<?php

namespace App\Http\Requests\Vitrina;

use App\Http\Requests\Solicitud;

/**
 * «Avísame cuando haya» de la ficha. Solo se valida la forma: que la variante
 * sea de esta tienda, esté a la venta y esté agotada lo comprueba
 * ServicioAvisosExistencia con el ámbito de tienda.
 */
class GuardarAvisoExistenciaRequest extends Solicitud
{
    /** Bolsa propia: el formulario de compra de la misma ficha también usa variante_id. */
    protected $errorBag = 'aviso';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'variante_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
