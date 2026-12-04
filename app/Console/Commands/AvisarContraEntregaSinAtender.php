<?php

namespace App\Console\Commands;

use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Notificaciones\ServicioNotificaciones;
use Illuminate\Console\Command;
use Throwable;

/**
 * Un pedido contra entrega no vence solo: se cobra al entregar. Si nadie lo
 * atiende, aparta su stock para siempre. Esta tarea avisa por la campanita a
 * la tienda cuando lleva varios días PENDIENTE, una sola vez por pedido.
 * Recorre tienda por tienda dentro de su ámbito.
 */
class AvisarContraEntregaSinAtender extends Command
{
    protected $signature = 'pedidos:avisar-contra-entrega';

    protected $description = 'Avisa a cada tienda de sus pedidos contra entrega que nadie atiende';

    public function handle(ContextoTienda $contexto, ServicioNotificaciones $notificaciones): int
    {
        $dias = max(1, (int) config('plataforma.dias_aviso_contra_entrega'));
        $limite = now()->subDays($dias);
        $avisados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $notificaciones, $dias, $limite, &$avisados) {
            $contexto->ejecutarEn($tienda, function () use ($notificaciones, $dias, $limite, &$avisados) {
                Pedido::where('estado', EstadoPedido::Pendiente)
                    ->where('created_at', '<', $limite)
                    ->whereHas('pagos', fn ($pago) => $pago->where('metodo', MetodoPago::ContraEntrega))
                    ->orderBy('id')
                    ->each(function (Pedido $pedido) use ($notificaciones, $dias, &$avisados) {
                        try {
                            $avisados += $notificaciones->contraEntregaSinAtender($pedido, $dias) ? 1 : 0;
                        } catch (Throwable $error) {
                            report($error);
                        }
                    });
            });
        });

        $this->info("Pedidos contra entrega avisados: {$avisados}.");

        return self::SUCCESS;
    }
}
