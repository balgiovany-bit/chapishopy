<?php

namespace App\Console\Commands;

use App\Enums\EstadoPedido;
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
        $limite = now()->subMinutes((int) config('plataforma.minutos_pedido_pendiente'));
        $liberados = 0;

        Tienda::orderBy('id')->each(function (Tienda $tienda) use ($contexto, $estados, $limite, &$liberados) {
            $contexto->ejecutarEn($tienda, function () use ($estados, $limite, &$liberados) {
                Pedido::where('estado', EstadoPedido::Pendiente)
                    ->where('created_at', '<', $limite)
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
