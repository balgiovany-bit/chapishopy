<?php

namespace App\Servicios\Pedidos;

use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\User;
use App\Servicios\Auditoria\ServicioAuditoria;
use App\Servicios\Catalogo\ServicioInventario;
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

            if (! $anterior->puedePasarA($nuevo)) {
                throw new ReglaCheckout("Un pedido {$this->minusculas($anterior)} no puede pasar a {$this->minusculas($nuevo)}.", 'estado');
            }

            $bloqueado->forceFill(['estado' => $nuevo]);
            if ($courier !== null) {
                $bloqueado->courier = $courier;
            }
            if ($guia !== null) {
                $bloqueado->guia_envio = $guia;
            }
            $bloqueado->save();

            $fila = new PedidoEstado(['estado_anterior' => $anterior, 'estado_nuevo' => $nuevo, 'nota' => $nota]);
            $fila->pedido()->associate($bloqueado);
            $fila->usuario()->associate($usuario);
            $fila->save();

            if (! $nuevo->retieneStock()) {
                $this->liberarStock($bloqueado, $usuario);
            }

            $this->auditoria->registrar(EventoAuditoria::PedidoEstadoCambiado, $bloqueado, [
                'numero' => $bloqueado->numero,
                'anterior' => $anterior,
                'nuevo' => $nuevo,
                'nota' => $nota,
            ]);

            return $bloqueado;
        });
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
