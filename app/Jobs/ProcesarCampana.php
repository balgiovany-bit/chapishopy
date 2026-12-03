<?php

namespace App\Jobs;

use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Correos\ServicioCampanas;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Envía una campaña por lotes. Recibe ids, nunca modelos, y trabaja en el
 * ámbito de su tienda. Si quedan pendientes (lote lleno o tope del día), se
 * vuelve a programar a sí mismo. Repetirlo no duplica nada: cada renglón de
 * campana_envios se reserva antes de enviar.
 */
class ProcesarCampana implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(
        public readonly int $tiendaId,
        public readonly int $campanaId,
    ) {}

    public function handle(ServicioCampanas $campanas): void
    {
        $tienda = Tienda::find($this->tiendaId);

        if ($tienda === null) {
            return;
        }

        $seguirEn = app(ContextoTienda::class)->ejecutarEn($tienda, fn () => $campanas->procesarLote($this->campanaId));

        if ($seguirEn !== null) {
            self::dispatch($this->tiendaId, $this->campanaId)->delay(now()->addSeconds($seguirEn));
        }
    }
}
