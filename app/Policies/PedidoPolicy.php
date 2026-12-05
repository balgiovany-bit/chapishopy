<?php

namespace App\Policies;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\User;
use App\Servicios\Pedidos\TransicionesPedido;

/**
 * Todo el equipo consulta los pedidos. Dueño y administrador cambian
 * cualquier estado; el empleado despacha, pero no cancela ni toca dinero
 * (decisión del 05/12/2026, hueco 6 del flujo). Segunda barrera además del
 * ámbito: el pedido es de su tienda.
 */
class PedidoPolicy
{
    /** Lo que el empleado puede marcar: el camino del paquete, nada que cobre o deshaga. */
    private const ESTADOS_DE_DESPACHO = [
        EstadoPedido::EnPreparacion,
        EstadoPedido::EnRuta,
        EstadoPedido::ListoRetiro,
        EstadoPedido::NoEntregado,
        EstadoPedido::Entregado,
    ];

    public function __construct(private readonly TransicionesPedido $transiciones) {}

    public function viewAny(User $actor): bool
    {
        return true;
    }

    public function view(User $actor, Pedido $pedido): bool
    {
        return $actor->perteneceA($pedido->tienda_id);
    }

    /** Pagos, comprobantes y devoluciones: solo dueño y administrador. */
    public function update(User $actor, Pedido $pedido): bool
    {
        return $actor->gestionaCatalogo() && $actor->perteneceA($pedido->tienda_id);
    }

    /** Entrar al cambio de estado; qué estado puede elegir lo dice cambiarEstado(). */
    public function despachar(User $actor, Pedido $pedido): bool
    {
        return $actor->perteneceA($pedido->tienda_id);
    }

    public function cambiarEstado(User $actor, Pedido $pedido, ?EstadoPedido $nuevo): bool
    {
        if (! $actor->perteneceA($pedido->tienda_id)) {
            return false;
        }
        if ($actor->gestionaCatalogo()) {
            return true;
        }

        // «Entregado» de contra entrega registra el cobro: eso no es despachar.
        return in_array($nuevo, self::ESTADOS_DE_DESPACHO, true)
            && ! ($nuevo === EstadoPedido::Entregado && $this->transiciones->cobraAlEntregar($pedido));
    }
}
