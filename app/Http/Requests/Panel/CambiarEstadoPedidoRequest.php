<?php

namespace App\Http\Requests\Panel;

use App\Enums\EstadoPedido;
use App\Enums\MetodoEntrega;
use App\Http\Requests\Solicitud;
use App\Models\Pedido;
use Illuminate\Validation\Rule;

/**
 * La transición permitida la valida ServicioEstadosPedido; aquí la forma y
 * si quien pide el cambio puede elegir ese estado (PedidoPolicy::cambiarEstado:
 * el empleado despacha, pero no cancela ni toca dinero).
 * Al despachar un envío (EN_RUTA) la empresa y la guía son obligatorias: la
 * empresa sale de plataforma.transportistas o se escribe en "otra".
 */
class CambiarEstadoPedidoRequest extends Solicitud
{
    public const OTRA = 'otra';

    public function authorize(): bool
    {
        $pedido = $this->route('pedido');

        return $pedido instanceof Pedido
            && (bool) $this->user()?->can('cambiarEstado', [$pedido, EstadoPedido::tryFrom((string) $this->input('estado'))]);
    }

    public function rules(): array
    {
        $pedido = $this->route('pedido');
        $despachaEnvio = $this->input('estado') === EstadoPedido::EnRuta->value
            && $pedido instanceof Pedido && $pedido->metodo_entrega === MetodoEntrega::Envio;
        $obligatorio = $despachaEnvio ? 'required' : 'nullable';

        return [
            'estado' => ['required', Rule::enum(EstadoPedido::class)],
            'nota' => ['nullable', 'string', 'max:500'],
            'courier' => [$obligatorio, 'string', Rule::in([...array_keys(config('plataforma.transportistas', [])), self::OTRA])],
            'courier_otro' => ['nullable', 'required_if:courier,'.self::OTRA, 'string', 'max:80'],
            'guia_envio' => [$obligatorio, 'string', 'max:80'],
        ];
    }

    /** Nombre de la empresa que se guarda: la de la lista o la que escribió. */
    public function courier(): ?string
    {
        $courier = $this->validated('courier');

        return $courier === self::OTRA ? $this->validated('courier_otro') : $courier;
    }

    public function messages(): array
    {
        return [
            'courier.required' => 'Elija la empresa de envío.',
            'courier.in' => 'Elija una empresa de la lista o «Otra».',
            'courier_otro.required_if' => 'Escriba el nombre de la empresa de envío.',
            'guia_envio.required' => 'Escriba el número de guía para que el comprador pueda rastrear su paquete.',
        ];
    }

    public function attributes(): array
    {
        return ['estado' => 'el estado', 'nota' => 'la nota', 'courier' => 'la empresa de envío', 'courier_otro' => 'la empresa', 'guia_envio' => 'el número de guía'];
    }
}
