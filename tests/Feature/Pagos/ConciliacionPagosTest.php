<?php

namespace Tests\Feature\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Models\CredencialPasarela;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoEstado;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * Conciliación (diseño, "Cuando algo falla": el webhook no llega). Una tarea
 * programada pregunta a la pasarela por los pagos con tarjeta que siguen
 * pendientes y aplica lo que la API confirma, con la misma verificación de
 * monto y moneda que el webhook. No toca pagos recién creados: al webhook se
 * le da tiempo de llegar.
 */
class ConciliacionPagosTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function estado(Pedido $pedido): EstadoPedido
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => Pedido::find($pedido->id)->estado);
    }

    private function pago(Pago $pago): Pago
    {
        return $this->enTienda(Tienda::findOrFail($pago->tienda_id), fn () => Pago::find($pago->id));
    }

    public function test_un_pago_aprobado_sin_webhook_se_concilia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        [$pedido, $pago] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');

        // Recién creado: se le da tiempo al webhook.
        $this->artisan('pagos:conciliar')->assertSuccessful();
        $this->assertSame(EstadoPago::Pendiente, $this->pago($pago)->estado);

        $this->travel((int) config('pasarela.minutos_espera_conciliacion') + 1)->minutes();
        $this->artisan('pagos:conciliar')->expectsOutputToContain('Pagos conciliados: 1')->assertSuccessful();

        $this->assertSame(EstadoPago::Aprobado, $this->pago($pago)->estado);
        $this->assertSame(EstadoPedido::Pagado, $this->estado($pedido));
        $this->enTienda($tienda, fn () => $this->assertTrue(
            RegistroAuditoria::where('evento', EventoAuditoria::PagoConfirmado)->where('datos->origen', 'conciliacion')->exists()
        ));

        // Si el webhook llega después, no repite nada.
        $credencial = $this->enTienda($tienda, fn () => CredencialPasarela::sole());
        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $this->enTienda($tienda, fn () => $credencial->secreto_webhook))->assertOk();
        $this->assertSame(1, $this->enTienda($tienda, fn () => PedidoEstado::where('pedido_id', $pedido->id)->where('estado_nuevo', EstadoPedido::Pagado)->count()));
    }

    public function test_un_pago_rechazado_en_la_pasarela_se_marca_rechazado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        [$pedido, $pago] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'rechazado');
        $this->travel((int) config('pasarela.minutos_espera_conciliacion') + 1)->minutes();

        $this->artisan('pagos:conciliar')->assertSuccessful();

        $this->assertSame(EstadoPago::Rechazado, $this->pago($pago)->estado);
        $this->assertSame(EstadoPedido::Pendiente, $this->estado($pedido));
    }

    public function test_un_monto_distinto_no_se_aprueba(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        [$pedido, $pago] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado', '1.00');
        $this->travel((int) config('pasarela.minutos_espera_conciliacion') + 1)->minutes();

        $this->artisan('pagos:conciliar')->assertSuccessful();

        $this->assertSame(EstadoPago::Pendiente, $this->pago($pago)->estado);
        $this->assertSame(EstadoPedido::Pendiente, $this->estado($pedido));
    }

    public function test_cada_tienda_se_concilia_con_su_propia_credencial(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedidoCafe, $pagoCafe] = $this->pedidoConTarjeta($cafe);
        [$pedidoOtra, $pagoOtra] = $this->pedidoConTarjeta($otra);
        $this->pasarelaInforma($pagoCafe, 'aprobado');
        // La otra tienda no aprobó nada: su pago sigue pendiente en la pasarela.
        $this->travel((int) config('pasarela.minutos_espera_conciliacion') + 1)->minutes();

        $this->artisan('pagos:conciliar')->assertSuccessful();

        $this->assertSame(EstadoPedido::Pagado, $this->estado($pedidoCafe));
        $this->assertSame(EstadoPedido::Pendiente, $this->estado($pedidoOtra));
        $this->assertSame(EstadoPago::Pendiente, $this->pago($pagoOtra)->estado);
    }

    public function test_los_pagos_viejos_quedan_fuera_de_la_ventana(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        [, $pago] = $this->pedidoConTarjeta($tienda);
        $this->pasarelaInforma($pago, 'aprobado');
        $this->travel((int) config('pasarela.horas_conciliacion') + 1)->hours();

        $this->artisan('pagos:conciliar')->expectsOutputToContain('Pagos conciliados: 0')->assertSuccessful();
    }
}
