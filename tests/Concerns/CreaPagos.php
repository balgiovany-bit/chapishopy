<?php

namespace Tests\Concerns;

use App\Models\CredencialPasarela;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Servicios\Pagos\Pasarelas\SimuladorPasarela;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

/**
 * Escenarios de pago con el simulador de pasarela: pedidos con tarjeta,
 * webhooks firmados (bien o mal) y el estado que la "API" de la pasarela
 * informa al confirmar. Requiere CreaEscenarios, CreaCatalogo y CreaCheckout.
 */
trait CreaPagos
{
    /**
     * Tienda con el simulador activo y un pedido pagado con tarjeta, aún pendiente.
     *
     * @return array{0: Pedido, 1: Pago, 2: CredencialPasarela, 3: string}
     */
    protected function pedidoConTarjeta(Tienda $tienda, string $precio = '170.00'): array
    {
        [$credencial, $secreto] = $this->habilitarSimulador($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura '.Str::random(4), $precio, 10));

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'tarjeta']))->assertRedirect();
        $this->flushSession();

        $pedido = $this->pedidosDe($tienda)->last();
        $pago = $this->enTienda($tienda, fn () => Pago::where('pedido_id', $pedido->id)->sole());

        return [$pedido, $pago, $credencial, $secreto];
    }

    /** La "API" del simulador: lo que la pasarela responde al confirmar la transacción. */
    protected function pasarelaInforma(Pago $pago, string $estado, ?string $monto = null, string $moneda = 'GTQ'): void
    {
        app(SimuladorPasarela::class)->fijarEstado($pago->referencia_externa, $estado, $monto ?? $pago->monto, $moneda);
    }

    /** @return array{id: string, tipo: string, datos: array<string, string>} */
    protected function eventoDePago(Pago $pago, string $tipo = 'pago.aprobado', ?string $monto = null, ?string $id = null): array
    {
        return [
            'id' => $id ?? 'evt_'.Str::random(16),
            'tipo' => $tipo,
            'datos' => [
                'transaccion' => $pago->referencia_externa,
                'monto' => $monto ?? $pago->monto,
                'moneda' => 'GTQ',
            ],
        ];
    }

    /** Entrega un webhook firmado con HMAC SHA-256 sobre "marca.cuerpo", como lo firma el simulador. */
    protected function entregarWebhook(string $token, array $evento, string $secreto, ?int $marca = null, string $proveedor = 'simulador'): TestResponse
    {
        $cuerpo = json_encode($evento, JSON_THROW_ON_ERROR);
        $marca ??= now()->getTimestamp();
        $firma = 't='.$marca.',v1='.hash_hmac('sha256', $marca.'.'.$cuerpo, $secreto);

        return $this->call('POST', route('webhooks.pasarela', ['proveedor' => $proveedor, 'token' => $token]), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_FIRMA' => $firma,
        ], $cuerpo);
    }
}
