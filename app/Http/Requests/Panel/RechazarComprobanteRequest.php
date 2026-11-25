<?php

namespace App\Http\Requests\Panel;

use App\Http\Requests\Solicitud;

/** Un comprobante se rechaza siempre con un motivo que el comprador pueda leer. */
class RechazarComprobanteRequest extends Solicitud
{
    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:3', 'max:255']];
    }

    public function attributes(): array
    {
        return ['motivo' => 'el motivo'];
    }
}
