<?php

namespace App\Jobs;

use App\Models\Campana;
use App\Models\Tienda;
use App\Models\User;
use App\Multitienda\ContextoTienda;
use App\Servicios\Correos\ServicioCampanas;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Mail;

/** El correo de prueba de una campaña, a quien lo pidió (del equipo de esa misma tienda). */
class EnviarPruebaCampana implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $tiendaId,
        public readonly int $campanaId,
        public readonly int $usuarioId,
    ) {}

    public function handle(ServicioCampanas $campanas): void
    {
        $tienda = Tienda::find($this->tiendaId);

        if ($tienda === null) {
            return;
        }

        app(ContextoTienda::class)->ejecutarEn($tienda, function () use ($campanas) {
            $campana = Campana::with('categoria')->find($this->campanaId);
            $usuario = User::where('tienda_id', $this->tiendaId)->find($this->usuarioId);

            if ($campana !== null && $usuario !== null) {
                Mail::to($usuario->email)->send($campanas->correoDePrueba($campana, $usuario));
            }
        });
    }
}
