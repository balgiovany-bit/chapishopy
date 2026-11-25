<?php

namespace Tests\Feature\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\WebhookEvento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * El webhook de la pasarela con los siete controles de CLAUDE.md §6, en orden:
 * token que identifica (no autentica), firma HMAC con el secreto de esa
 * tienda, ventana de tiempo, evento único, pedido de la tienda del token,
 * confirmación contra la API antes de PAGADO, y monto y moneda.
 */
class WebhookPasarelaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function estadoDe(Pedido $pedido): EstadoPedido
    {
        return $this->enTienda($pedido->tienda, fn () => Pedido::find($pedido->id)->estado);
    }

    private function pagoActual(Pago $pago): Pago
    {
        return $this->enTienda($pago->tienda, fn () => Pago::find($pago->id));
    }

    public function test_un_pago_aprobado_y_confirmado_mueve_el_pedido_a_pagado_sin_intervencion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->assertSame('205.00', $pago->monto);
        $this->pasarelaInforma($pago, 'aprobado');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertOk();

        $this->assertSame(EstadoPedido::Pagado, $this->estadoDe($pedido));
        $actual = $this->pagoActual($pago);
        $this->assertSame(EstadoPago::Aprobado, $actual->estado);
        $this->assertNotNull($actual->confirmado_at);

        $this->enTienda($tienda, function () use ($pedido) {
            $evento = WebhookEvento::sole();
            $this->assertTrue($evento->firma_valida);
            $this->assertNotNull($evento->procesado_at);
            $this->assertNull($evento->error);
            $ultimo = Pedido::find($pedido->id)->estados()->get()->last();
            $this->assertNull($ultimo->usuario_id);
            $this->assertSame('Pago confirmado por la pasarela.', $ultimo->nota);
        });
    }

    public function test_una_firma_invalida_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), 'secreto-falso')->assertUnauthorized();

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
        $this->enTienda($tienda, fn () => $this->assertFalse(WebhookEvento::sole()->firma_valida));
    }

    public function test_la_firma_con_el_secreto_de_otra_tienda_se_rechaza(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        [$pedido, $pago, $credencial] = $this->pedidoConTarjeta($cafe);
        [, $secretoAjeno] = $this->habilitarSimulador($textiles);
        $this->pasarelaInforma($pago, 'aprobado');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secretoAjeno)->assertUnauthorized();

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
    }

    public function test_un_mensaje_fuera_de_la_ventana_de_tiempo_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');

        // Firmado bien, pero capturado hace una hora y repetido ahora.
        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto, now()->subHour()->getTimestamp())->assertUnauthorized();

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
    }

    public function test_el_mismo_evento_entregado_dos_veces_se_procesa_una_sola_vez(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');
        $evento = $this->eventoDePago($pago, id: 'evt_repetido_0001');

        $this->entregarWebhook($credencial->token_webhook, $evento, $secreto)->assertOk();
        $this->entregarWebhook($credencial->token_webhook, $evento, $secreto)->assertOk()->assertJson(['resultado' => 'duplicado']);

        $this->enTienda($tienda, function () use ($pedido) {
            $this->assertSame(1, WebhookEvento::count());
            $this->assertSame(1, Pedido::find($pedido->id)->estados()->where('estado_nuevo', EstadoPedido::Pagado)->count());
        });
    }

    public function test_el_pedido_de_otra_tienda_no_se_procesa_con_el_token_de_esta(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        [, , $credencialCafe, $secretoCafe] = $this->pedidoConTarjeta($cafe);
        [$pedidoAjeno, $pagoAjeno] = $this->pedidoConTarjeta($textiles);
        $this->pasarelaInforma($pagoAjeno, 'aprobado');

        // El dueño de cafe firma con SU secreto un evento que apunta al pago de textiles.
        $this->entregarWebhook($credencialCafe->token_webhook, $this->eventoDePago($pagoAjeno), $secretoCafe)->assertStatus(422);

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedidoAjeno));
        $this->enTienda($cafe, fn () => $this->assertNotNull(WebhookEvento::sole()->error));
    }

    public function test_si_la_api_de_la_pasarela_no_confirma_no_se_marca_pagado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        // El webhook dice aprobado; la API dice que sigue pendiente.
        $this->pasarelaInforma($pago, 'pendiente');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertStatus(422);

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
        $this->assertSame(EstadoPago::Pendiente, $this->pagoActual($pago)->estado);
    }

    public function test_un_monto_o_una_moneda_distintos_al_pedido_se_rechazan(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);

        $this->pasarelaInforma($pago, 'aprobado', monto: '1.00');
        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertStatus(422);

        $this->pasarelaInforma($pago, 'aprobado', moneda: 'USD');
        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertStatus(422);

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
    }

    public function test_un_pago_rechazado_deja_el_pedido_pendiente_para_reintentar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'rechazado');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago, 'pago.rechazado'), $secreto)->assertOk();

        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($pedido));
        $this->assertSame(EstadoPago::Rechazado, $this->pagoActual($pago)->estado);
    }

    public function test_un_token_inexistente_o_mal_formado_da_404(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $evento = $this->eventoDePago($pago);

        $this->entregarWebhook($tienda->id.'.no-existe-este-token-de-webhook-xxxxxxxxxxx', $evento, $secreto)->assertNotFound();
        $this->entregarWebhook('sin-prefijo', $evento, $secreto)->assertNotFound();
        $this->entregarWebhook('999999.'.substr($credencial->token_webhook, strpos($credencial->token_webhook, '.') + 1), $evento, $secreto)->assertNotFound();
        $this->entregarWebhook($credencial->token_webhook, $evento, $secreto, proveedor: 'otra-pasarela')->assertNotFound();
    }

    public function test_lo_guardado_del_evento_no_incluye_la_firma_ni_el_token(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');

        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertOk();

        $this->enTienda($tienda, function () use ($credencial, $secreto) {
            $guardado = json_encode(WebhookEvento::sole()->payload);
            $this->assertStringNotContainsString('v1=', $guardado);
            $this->assertStringNotContainsString($secreto, $guardado);
            $this->assertStringNotContainsString($credencial->token_webhook, $guardado);
        });
    }
}
