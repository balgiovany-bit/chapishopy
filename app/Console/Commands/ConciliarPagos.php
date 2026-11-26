<?php

namespace App\Console\Commands;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\CredencialPasarela;
use App\Models\Pago;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Pagos\Pasarelas\ProveedoresPasarela;
use App\Servicios\Pagos\ServicioPagos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Diseño, "Cuando algo falla": si el webhook no llega, esta tarea pregunta a
 * la pasarela por los pagos con tarjeta que siguen pendientes y aplica lo que
 * su API confirma, con la misma verificación de monto y moneda que el webhook
 * (ServicioPagos::aprobarSiLaPasarelaConfirma). Cada tienda se consulta con su
 * propia credencial y dentro de su ámbito. Deja pasar unos minutos para que el
 * webhook llegue primero, y no revisa pagos fuera de la ventana.
 */
class ConciliarPagos extends Command
{
    protected $signature = 'pagos:conciliar';

    protected $description = 'Consulta a la pasarela los pagos con tarjeta pendientes y aplica lo que confirma';

    public function handle(ContextoTienda $contexto, ProveedoresPasarela $proveedores, ServicioPagos $pagos): int
    {
        $desde = now()->subHours((int) config('pasarela.horas_conciliacion'));
        $hasta = now()->subMinutes((int) config('pasarela.minutos_espera_conciliacion'));
        $conciliados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $proveedores, $pagos, $desde, $hasta, &$conciliados) {
            $contexto->ejecutarEn($tienda, function () use ($proveedores, $pagos, $desde, $hasta, &$conciliados) {
                Pago::where('metodo', MetodoPago::Tarjeta)
                    ->where('estado', EstadoPago::Pendiente)
                    ->whereNotNull('referencia_externa')
                    ->whereBetween('created_at', [$desde, $hasta])
                    ->orderBy('id')
                    ->each(function (Pago $pago) use ($proveedores, $pagos, &$conciliados) {
                        try {
                            if ($this->conciliar($pago, $proveedores, $pagos)) {
                                $conciliados++;
                            }
                        } catch (Throwable $error) {
                            // La pasarela no respondió: se intenta en la próxima corrida.
                            report($error);
                        }
                    });
            });
        });

        $this->info("Pagos conciliados: {$conciliados}.");

        return self::SUCCESS;
    }

    /** @return bool si el pago cambió de estado */
    private function conciliar(Pago $pago, ProveedoresPasarela $proveedores, ServicioPagos $pagos): bool
    {
        return DB::transaction(function () use ($pago, $proveedores, $pagos) {
            // Bloqueado: si el webhook llega a la vez, uno de los dos encuentra el pago ya resuelto.
            $bloqueado = Pago::with('pedido')->whereKey($pago->id)->lockForUpdate()->first();
            $pasarela = $proveedores->para((string) $bloqueado?->proveedor);
            $credencial = CredencialPasarela::where('proveedor', $bloqueado?->proveedor)->where('activa', true)->first();

            if ($bloqueado === null || $bloqueado->estado !== EstadoPago::Pendiente || $pasarela === null || $credencial === null) {
                return false;
            }

            $confirmacion = $pasarela->consultar($credencial, $bloqueado->referencia_externa);

            if ($confirmacion['estado'] === 'rechazado') {
                $bloqueado->forceFill(['estado' => EstadoPago::Rechazado])->save();

                return true;
            }

            if ($confirmacion['estado'] !== 'aprobado') {
                return false;
            }

            $motivo = $pagos->aprobarSiLaPasarelaConfirma($bloqueado, $confirmacion, 'conciliacion');

            if ($motivo !== null && ! str_starts_with($motivo, 'Pago aprobado sobre')) {
                $this->warn("Pago {$bloqueado->id}: {$motivo}");

                return false;
            }

            return true;
        });
    }
}
