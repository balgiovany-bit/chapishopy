<?php

namespace App\Jobs;

use App\Models\CredencialPasarela;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pagos\Pasarelas\SimuladorPasarela;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;

/**
 * La pasarela simulada avisa a la aplicación como lo haría una real: un POST
 * HTTP al webhook de la tienda, firmado con su secreto.
 *
 * Sigue la regla de los jobs: recibe el id de la tienda (no modelos) y trabaja
 * dentro de su ámbito. El id del evento sale de la transacción y del tipo,
 * así que un reintento envía el mismo evento y el webhook lo procesa una vez.
 */
class EnviarWebhookSimulado implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    /** @var list<int> */
    public array $backoff = [5, 30, 120, 600];

    public function __construct(
        public readonly int $tiendaId,
        public readonly string $referencia,
        public readonly string $tipo,
    ) {}

    public function handle(SimuladorPasarela $simulador): void
    {
        $tienda = Tienda::findOrFail($this->tiendaId);

        app(ContextoTienda::class)->ejecutarEn($tienda, function () use ($simulador) {
            $credencial = CredencialPasarela::where('proveedor', SimuladorPasarela::PROVEEDOR)->where('activa', true)->firstOrFail();
            $transaccion = $simulador->transaccion($this->referencia) ?? throw new \RuntimeException('Transacción simulada inexistente.');

            $cuerpo = json_encode([
                'id' => 'evt_'.substr(hash('sha256', $this->referencia.'|'.$this->tipo), 0, 32),
                'tipo' => $this->tipo,
                'datos' => [
                    'transaccion' => $this->referencia,
                    'monto' => $transaccion['monto'],
                    'moneda' => $transaccion['moneda'],
                ],
            ], JSON_THROW_ON_ERROR);

            Http::withHeaders([
                'X-Firma' => $simulador->firmar($cuerpo, $credencial->secreto_webhook),
                'Accept' => 'application/json',
            ])
                ->withBody($cuerpo, 'application/json')
                ->timeout(15)
                ->post(route('webhooks.pasarela', ['proveedor' => SimuladorPasarela::PROVEEDOR, 'token' => $credencial->token_webhook]))
                ->throw();
        });
    }
}
