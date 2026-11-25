<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoPedido;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

class FiltrarPedidosRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoPedido::class)],
            'buscar' => ['nullable', 'string', 'max:120'],
        ];
    }
}
