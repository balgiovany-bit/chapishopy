<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MetodoEntrega;
use App\Enums\MetodoPago;
use App\Models\Pago;
use App\Models\Pedido;

/**
 * Qué estados puede tomar un pedido según cómo se paga y cómo se entrega.
 * EstadoPedido::siguientes() es el máximo; aquí se recorta:
 *
 * - PENDIENTE → EN_PREPARACION solo si se cobra contra entrega (y el pago
 *   sigue pendiente): los demás se preparan después de cobrar.
 * - EN_PREPARACION → EN_RUTA solo para envíos; → LISTO_RETIRO solo para
 *   retiro en tienda.
 * - NO_ENTREGADO solo existe para envíos (lo pone EN_RUTA).
 */
class TransicionesPedido
{
    /** @return list<EstadoPedido> */
    public function siguientes(Pedido $pedido): array
    {
        $esRetiro = $pedido->metodo_entrega === MetodoEntrega::Retiro;

        return array_values(array_filter($pedido->estado->siguientes(), fn (EstadoPedido $nuevo) => match (true) {
            $pedido->estado === EstadoPedido::Pendiente && $nuevo === EstadoPedido::EnPreparacion => $this->cobraAlEntregar($pedido),
            $nuevo === EstadoPedido::EnRuta => ! $esRetiro,
            $nuevo === EstadoPedido::ListoRetiro => $esRetiro,
            default => true,
        }));
    }

    public function permite(Pedido $pedido, EstadoPedido $nuevo): bool
    {
        return in_array($nuevo, $this->siguientes($pedido), true);
    }

    /** Contra entrega con el pago todavía pendiente: se cobra al entregar. */
    public function cobraAlEntregar(Pedido $pedido): bool
    {
        return Pago::where('pedido_id', $pedido->id)
            ->where('metodo', MetodoPago::ContraEntrega)
            ->where('estado', EstadoPago::Pendiente)
            ->exists();
    }
}
