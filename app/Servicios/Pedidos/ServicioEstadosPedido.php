<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Enums\MetodoPago;
use App\Enums\TipoCorreo;
use App\Enums\TipoMovimientoInventario;
use App\Jobs\AnularFacturaDePedido;
use App\Jobs\EmitirDocumentoFiscal;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Correos\ServicioCorreos;
use App\Servicios\Excepciones\ReglaCheckout;
use Illuminate\Support\Facades\DB;

/**
 * El único camino para cambiar el estado de un pedido. Cada cambio se valida
 * contra la tabla de transiciones de EstadoPedido, deja su fila en
 * pedido_estados y su registro de auditoría. Al cancelar, el stock vuelve al
 * inventario una sola vez (pedidos.stock_liberado_at).
 */
class ServicioEstadosPedido
{
    public function __construct(
        private readonly ServicioInventario $inventario,
        private readonly ServicioAuditoria $auditoria,
        private readonly TransicionesPedido $transiciones,
    ) {}

    /** @throws ReglaCheckout */
    public function cambiar(
        Pedido $pedido,
        EstadoPedido $nuevo,
        ?User $usuario = null,
        ?string $nota = null,
        ?string $courier = null,
        ?string $guia = null,
    ): Pedido {
        return DB::transaction(function () use ($pedido, $nuevo, $usuario, $nota, $courier, $guia) {
            $bloqueado = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();
            $anterior = $bloqueado->estado;

            if (! $this->transiciones->permite($bloqueado, $nuevo)) {
                throw new ReglaCheckout("Un pedido {$this->minusculas($anterior)} no puede pasar a {$this->minusculas($nuevo)}.", 'estado');
            }

            if ($courier !== null) {
                $bloqueado->courier = $courier;
            }
            if ($guia !== null) {
                $bloqueado->guia_envio = $guia;
            }

            // Un pedido en revisión por pago tardío ya no tiene su stock: si sigue adelante, se vuelve a apartar.
            if ($nuevo->retieneStock() && $bloqueado->stock_liberado_at !== null) {
                $this->apartarDeNuevo($bloqueado, $usuario);
            }

            return $this->registrarCambio($bloqueado, $anterior, $nuevo, $usuario, $nota);
        });
    }

    /**
     * El pago llegó (o se validó) cuando el pedido ya estaba cancelado y su
     * stock liberado. No se deja cancelado con el dinero cobrado: pasa a
     * REVISION para que la tienda decida si lo despacha o lo reembolsa. Es
     * la única salida de CANCELADO y solo la toma el sistema, nunca el panel.
     */
    public function revisarPagoTardio(Pedido $pedido, ?User $usuario, string $nota): Pedido
    {
        return DB::transaction(function () use ($pedido, $usuario, $nota) {
            $bloqueado = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

            if ($bloqueado->estado !== EstadoPedido::Cancelado) {
                return $bloqueado;
            }

            return $this->registrarCambio($bloqueado, EstadoPedido::Cancelado, EstadoPedido::Revision, $usuario, $nota);
        });
    }

    /**
     * Todo lo vendido volvió por devoluciones aprobadas. Solo lo usa
     * ServicioDevoluciones, dentro de su transacción; el panel no ofrece este
     * cambio porque la devolución es la que reingresa stock y emite la NCRE.
     */
    public function marcarDevuelto(Pedido $pedido, ?User $usuario, string $nota): Pedido
    {
        $bloqueado = Pedido::whereKey($pedido->id)->lockForUpdate()->firstOrFail();

        if ($bloqueado->estado !== EstadoPedido::Entregado) {
            throw new ReglaCheckout('Solo un pedido entregado pasa a devuelto.', 'estado');
        }

        return $this->registrarCambio($bloqueado, EstadoPedido::Entregado, EstadoPedido::Devuelto, $usuario, $nota);
    }

    private function registrarCambio(Pedido $bloqueado, EstadoPedido $anterior, EstadoPedido $nuevo, ?User $usuario, ?string $nota): Pedido
    {
        $bloqueado->forceFill(['estado' => $nuevo])->save();

        $fila = new PedidoEstado(['estado_anterior' => $anterior, 'estado_nuevo' => $nuevo, 'nota' => $nota]);
        $fila->pedido()->associate($bloqueado);
        $fila->usuario()->associate($usuario);
        $fila->save();

        // Solo la cancelación libera el stock apartado. En DEVUELTO, lo que vuelve al
        // inventario lo decide cada renglón de la devolución (lo dañado no reingresa).
        if ($nuevo === EstadoPedido::Cancelado) {
            $this->liberarStock($bloqueado, $usuario);
        }

        // Pagado: la factura se emite en la cola, solo si la transacción del cambio se confirma.
        if ($nuevo === EstadoPedido::Pagado) {
            EmitirDocumentoFiscal::dispatch($bloqueado->tienda_id, $bloqueado->id)->afterCommit();
        }

        // Contra entrega: entregar es cobrar. El pago se aprueba y la factura se emite ahora.
        if ($nuevo === EstadoPedido::Entregado) {
            $this->cobrarContraEntrega($bloqueado);
        }

        $correo = match ($nuevo) {
            EstadoPedido::EnRuta => TipoCorreo::PedidoEnRuta,
            EstadoPedido::ListoRetiro => TipoCorreo::PedidoListoRetiro,
            EstadoPedido::NoEntregado => TipoCorreo::PedidoNoEntregado,
            EstadoPedido::Entregado => TipoCorreo::PedidoEntregado,
            EstadoPedido::Cancelado => TipoCorreo::PedidoCancelado,
            default => null,
        };
        if ($correo !== null) {
            ServicioCorreos::encolar($correo, $bloqueado->tienda_id, $bloqueado->id);
        }

        // Cancelado: una factura ya certificada se corrige con una NCRE; una aún sin certificar se anula.
        if ($nuevo === EstadoPedido::Cancelado) {
            AnularFacturaDePedido::dispatch($bloqueado->tienda_id, $bloqueado->id)->afterCommit();
        }

        $this->auditoria->registrar(EventoAuditoria::PedidoEstadoCambiado, $bloqueado, [
            'numero' => $bloqueado->numero,
            'anterior' => $anterior,
            'nuevo' => $nuevo,
            'nota' => $nota,
        ]);

        return $bloqueado;
    }

    /** Aprueba el pago contra entrega pendiente del pedido, si lo hay, y emite su factura. */
    private function cobrarContraEntrega(Pedido $pedido): void
    {
        $pago = Pago::where('pedido_id', $pedido->id)
            ->where('metodo', MetodoPago::ContraEntrega)
            ->where('estado', EstadoPago::Pendiente)
            ->lockForUpdate()
            ->first();

        if ($pago === null) {
            return;
        }

        $pago->forceFill(['estado' => EstadoPago::Aprobado, 'confirmado_at' => now()])->save();
        $this->auditoria->registrar(EventoAuditoria::PagoConfirmado, $pago, ['pedido' => $pedido->numero, 'monto' => $pago->monto, 'origen' => 'contra_entrega']);
        EmitirDocumentoFiscal::dispatch($pedido->tienda_id, $pedido->id)->afterCommit();
    }

    /**
     * Vuelve a descontar el stock de un pedido que lo había liberado, con el
     * mismo orden de bloqueo que la compra. Si un renglón no alcanza, la
     * excepción revierte la transacción entera, renglones anteriores incluidos.
     *
     * @throws ReglaCheckout
     */
    private function apartarDeNuevo(Pedido $pedido, ?User $usuario): void
    {
        foreach ($pedido->items()->with('variante')->orderBy('variante_id')->get() as $item) {
            if ($item->variante === null || ! $this->inventario->descontar($item->variante, $item->cantidad, TipoMovimientoInventario::Venta, $pedido, $usuario)) {
                throw new ReglaCheckout("No hay existencias suficientes de «{$item->nombre_producto}» para volver a apartar este pedido.", 'estado');
            }
        }

        $pedido->stock_liberado_at = null;
    }

    /** Devuelve el stock apartado, una sola vez por pedido. */
    private function liberarStock(Pedido $pedido, ?User $usuario): void
    {
        if ($pedido->stock_liberado_at !== null) {
            return;
        }

        foreach ($pedido->items()->with('variante')->orderBy('variante_id')->get() as $item) {
            if ($item->variante !== null) {
                $this->inventario->liberar($item->variante, $item->cantidad, $pedido, $usuario);
            }
        }

        $pedido->forceFill(['stock_liberado_at' => now()])->save();
    }

    private function minusculas(EstadoPedido $estado): string
    {
        return mb_strtolower($estado->etiqueta());
    }
}
