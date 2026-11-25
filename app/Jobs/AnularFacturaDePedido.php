<?php

namespace App\Jobs;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Fiscal\ServicioDocumentosFiscales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Un pedido se canceló: su factura certificada se corrige con una NCRE por el
 * total, y una factura que aún no se certificó se anula. Idempotente.
 */
class AnularFacturaDePedido implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $tiendaId,
        public readonly int $pedidoId,
    ) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return config('fel.esperas_reintento');
    }

    public function handle(): void
    {
        $tienda = Tienda::find($this->tiendaId);

        if ($tienda === null) {
            return;
        }

        app(ContextoTienda::class)->ejecutarEn($tienda, function () {
            $pedido = Pedido::find($this->pedidoId);

            if ($pedido?->estado === EstadoPedido::Cancelado) {
                app(ServicioDocumentosFiscales::class)->anularPorCancelacion($pedido);
            }
        });
    }
}
