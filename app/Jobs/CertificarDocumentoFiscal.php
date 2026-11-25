<?php

namespace App\Jobs;

use App\Enums\EstadoDocumentoFiscal;
use App\Models\DocumentoFiscal;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Fiscal\ServicioDocumentosFiscales;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Certifica un documento fiscal ya creado (una NCRE recién aprobada, o
 * cualquier documento que la tienda pidió reintentar). Recibe ids y trabaja en
 * el ámbito de su tienda; si el documento ya está certificado o anulado, no
 * hace nada.
 */
class CertificarDocumentoFiscal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(
        public readonly int $tiendaId,
        public readonly int $documentoId,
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
            $documento = DocumentoFiscal::with('pedido')->find($this->documentoId);

            if ($documento === null || in_array($documento->estado, [EstadoDocumentoFiscal::Certificado, EstadoDocumentoFiscal::Anulado], true)) {
                return;
            }

            // Una factura solo se certifica si su pedido sigue pagado; si se canceló, la anula AnularFacturaDePedido.
            if ($documento->principal === 1 && ! $documento->pedido->estado->fuePagado()) {
                return;
            }

            app(ServicioDocumentosFiscales::class)->certificar($documento);
        });
    }
}
