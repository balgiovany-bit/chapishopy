<?php

namespace App\Jobs;

use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Fiscal\ServicioDocumentosFiscales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Emite la factura de un pedido pagado. Sigue la regla de los jobs: recibe
 * ids, no modelos, y trabaja dentro del ámbito de su tienda. Es idempotente:
 * repetirlo encuentra el documento existente (índice único) y no lo duplica.
 */
class EmitirDocumentoFiscal implements ShouldQueue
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

            if ($pedido !== null) {
                app(ServicioDocumentosFiscales::class)->emitirParaPedido($pedido);
            }
        });
    }
}
