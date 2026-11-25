<?php

namespace App\Jobs;

use App\Enums\TipoCorreo;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Correos\ServicioCorreos;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Envía un correo de una tienda fuera de la petición web. Recibe el id de la
 * tienda y el del registro (pedido, documento o carrito), nunca modelos, y
 * arma el correo dentro del ámbito de esa tienda. El envío es lo último que
 * hace: un reintento solo ocurre si el envío falló.
 */
class EnviarCorreoDeTienda implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [30, 120, 600, 1800];

    public function __construct(
        public readonly int $tiendaId,
        public readonly TipoCorreo $tipo,
        public readonly int $registroId,
    ) {}

    public function handle(ServicioCorreos $correos): void
    {
        $tienda = Tienda::find($this->tiendaId);

        if ($tienda === null) {
            return;
        }

        app(ContextoTienda::class)->ejecutarEn($tienda, fn () => $correos->enviar($this->tipo, $this->registroId));
    }
}
