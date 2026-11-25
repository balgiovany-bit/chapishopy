<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoPedido;
use App\Http\Requests\Solicitud;
use Illuminate\Validation\Rule;

/** La transición permitida la valida ServicioEstadosPedido; aquí solo la forma. */
class CambiarEstadoPedidoRequest extends Solicitud
{
    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
            'nota' => ['nullable', 'string', 'max:500'],
            'courier' => ['nullable', 'string', 'max:80'],
            'guia_envio' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function attributes(): array
    {
        return ['estado' => 'el estado', 'nota' => 'la nota', 'courier' => 'la empresa de envío', 'guia_envio' => 'el número de guía'];
    }
}
