<?php

namespace App\Http\Requests\Plataforma;

use App\Http\Requests\Solicitud;

/** Un cobro no se borra: se anula con un motivo que queda en la bitácora. */
class AnularCobroRequest extends Solicitud
{
    protected $errorBag = 'anular';

    public function rules(): array
    {
        return ['motivo' => ['required', 'string', 'min:10', 'max:255']];
    }

    public function attributes(): array
    {
        return ['motivo' => 'el motivo'];
    }
}
