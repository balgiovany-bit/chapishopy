<?php

namespace App\Console\Commands;

use App\Enums\EstadoPedido;
use App\Enums\MetodoPago;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Excepciones\ReglaCheckout;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use Illuminate\Console\Command;
use Throwable;

/**
 * El stock se aparta al crear el pedido, no al pagarlo. Esta tarea cancela
 * los pedidos que siguen PENDIENTE pasado el plazo y devuelve su stock (una
 * sola vez, con su movimiento de tipo liberacion). Recorre tienda por tienda
 * dentro de su ámbito: no hay consulta sin tienda.
 */
class LiberarPedidosVencidos extends Command
{
    protected $signature = 'pedidos:liberar-vencidos';

    protected $description = 'Cancela los pedidos pendientes vencidos y devuelve su stock';

    public function handle(ContextoTienda $contexto, ServicioEstadosPedido $estados): int
    {
        // Cada método vence a su ritmo: la tarjeta en minutos, la transferencia en horas,
        // y el contra entrega nunca solo (se paga al recibir).
        $limiteTransferencia = now()->subMinutes((int) config('plataforma.minutos_pedido_pendiente'));
        $limiteTarjeta = now()->subMinutes((int) config('pasarela.minutos_pago_tarjeta'));
        $liberados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $estados, $limiteTransferencia, $limiteTarjeta, &$liberados) {
            $contexto->ejecutarEn($tienda, function () use ($estados, $limiteTransferencia, $limiteTarjeta, &$liberados) {
                Pedido::where('estado', EstadoPedido::Pendiente)
                    ->where(fn ($vencidos) => $vencidos
                        ->where(fn ($q) => $q->where('created_at', '<', $limiteTransferencia)->whereHas('pagos', fn ($pago) => $pago->where('metodo', MetodoPago::Transferencia)))
                        ->orWhere(fn ($q) => $q->where('created_at', '<', $limiteTarjeta)->whereHas('pagos', fn ($pago) => $pago->where('metodo', MetodoPago::Tarjeta)))
                        // Pedidos anteriores a los pagos (sin pago registrado): el plazo general.
                        ->orWhere(fn ($q) => $q->where('created_at', '<', $limiteTransferencia)->whereDoesntHave('pagos')))
                    ->orderBy('id')
                    ->each(function (Pedido $pedido) use ($estados, &$liberados) {
                        try {
                            $estados->cambiar($pedido, EstadoPedido::Cancelado, nota: 'Cancelado automáticamente: el pago no llegó dentro del plazo.');
                            $liberados++;
                        } catch (ReglaCheckout) {
                            // Otro proceso lo cambió entre la consulta y el bloqueo: ya no está pendiente.
                        } catch (Throwable $error) {
                            report($error);
                        }
                    });
            });
        });

        $this->info("Pedidos liberados: {$liberados}.");

        return self::SUCCESS;
    }
}
