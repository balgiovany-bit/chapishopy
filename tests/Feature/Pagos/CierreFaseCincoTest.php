<?php

namespace Tests\Feature\Pagos;

use App\Enums\EstadoPedido;
use App\Jobs\EnviarWebhookSimulado;
use App\Models\Pago;
use App\Models\Pedido;
use App\Servicios\Pagos\Pasarelas\SimuladorPasarela;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as PeticionHttp;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 5: un pago con tarjeta en el simulador mueve
 * el pedido a PAGADO sin intervención del comercio. El comprador paga en la
 * página de la pasarela; la pasarela avisa por un webhook firmado que entra
 * por la misma ruta y los mismos controles que usaría una pasarela real.
 */
class CierreFaseCincoTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    public function test_un_pago_con_tarjeta_en_el_simulador_deja_el_pedido_pagado_sin_intervencion(): void
    {
        $this->crearUbicaciones();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarSimulador($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));

        // 1. Checkout con tarjeta: el comprador va a la página de la pasarela.
        $aPasarela = $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 2), $this->datosCheckout(['metodo_pago' => 'tarjeta']))
            ->assertRedirect()
            ->headers->get('Location');
        $this->assertStringContainsString('/pasarela-simulada/', $aPasarela);
        $pedido = $this->pedidosDe($tienda)->sole();

        // 2. La pasarela muestra el cobro y el comprador lo aprueba.
        $this->get($aPasarela)->assertOk()->assertSee('Q205.00')->assertSee('Aprobar pago');
        Queue::fake();
        $this->post($aPasarela, ['decision' => 'aprobar'])->assertRedirect();
        Queue::assertPushed(EnviarWebhookSimulado::class);

        // 3. La pasarela avisa por webhook: se captura la petición real que envía...
        Http::fake();
        Queue::pushedJobs()[EnviarWebhookSimulado::class][0]['job']->handle(app(SimuladorPasarela::class));
        $enviada = null;
        Http::assertSent(function (PeticionHttp $peticion) use (&$enviada) {
            $enviada = $peticion;

            return str_contains($peticion->url(), '/webhooks/simulador/') && $peticion->hasHeader('X-Firma');
        });

        // ...y se entrega a la aplicación tal cual, con su firma.
        $this->call('POST', $enviada->url(), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_FIRMA' => $enviada->header('X-Firma')[0],
        ], $enviada->body())->assertOk();

        // 4. Nadie tocó el panel: el pedido quedó pagado.
        $this->enTienda($tienda, function () use ($pedido) {
            $this->assertSame(EstadoPedido::Pagado, Pedido::find($pedido->id)->estado);
            $this->assertNotNull(Pago::where('pedido_id', $pedido->id)->sole()->confirmado_at);
        });
    }
}
