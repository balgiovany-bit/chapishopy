<?php

namespace App\Http\Requests\Vitrina;

use App\Enums\MetodoEntrega;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** Parámetros de la cotización en vivo del checkout. No incluye montos. */
class CotizarCheckoutRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'metodo_entrega' => ['nullable', Rule::enum(MetodoEntrega::class)],
            'departamento_id' => ['nullable', 'integer', 'min:1'],
            'municipio_id' => ['nullable', 'integer', 'min:1'],
            'punto_retiro_id' => ['nullable', 'integer', 'min:1'],
            'cupon' => ['nullable', 'string', 'max:40'],
        ];
    }
}
