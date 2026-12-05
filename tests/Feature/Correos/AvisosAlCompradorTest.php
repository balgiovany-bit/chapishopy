<?php

namespace Tests\Feature\Correos;

use App\Mail\ComprobanteRechazado;
use App\Mail\PedidoCancelado;
use App\Models\ComprobanteTransferencia;
use App\Models\Pedido;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * Huecos 4 y 5 del flujo: el comprador se entera por correo cuando su pedido
 * se cancela (por la tienda o por vencido) y cuando la tienda rechaza su
 * comprobante, con el motivo y el enlace firmado a su pedido.
 */
class AvisosAlCompradorTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    private function pedidoPorTransferencia(Tienda $tienda, string $email = 'ana@correo.test'): Pedido
    {
        $this->habilitarTransferencia($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'transferencia', 'email' => $email]))->assertRedirect();
        $this->flushSession();

        return $this->pedidosDe($tienda)->last();
    }

    public function test_al_cancelar_la_tienda_el_comprador_recibe_el_motivo_y_su_enlace(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pedidoPorTransferencia($tienda);

        $this->actingAs($this->duenoDe($tienda))
            ->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO', 'nota' => 'Se nos agotó el café de altura.'])
            ->assertSessionHasNoErrors();

        Mail::assertSent(PedidoCancelado::class, function (PedidoCancelado $correo) use ($pedido) {
            $html = $correo->render();

            return $correo->hasTo('ana@correo.test')
                && $correo->pedido->is($pedido)
                && str_contains($correo->enlace, '/tienda/cafe-antigua/pedidos/'.$pedido->numero)
                && str_contains($correo->enlace, 'signature=')
                && str_contains($html, 'Se nos agotó el café de altura.')
                && ! str_contains($html, 'devolverle');
        });
        Mail::assertSent(PedidoCancelado::class, 1);
        $this->assertNotSame($tienda->id, $otra->id);
    }

    public function test_el_pedido_vencido_tambien_avisa_al_comprador(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido] = $this->pedidoConTarjeta($tienda);

        $this->travel((int) config('pasarela.minutos_pago_tarjeta') + 1)->minutes();
        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();

        Mail::assertSent(PedidoCancelado::class, fn (PedidoCancelado $correo) => $correo->pedido->is($pedido)
            && str_contains($correo->render(), 'el pago no llegó dentro del plazo'));
    }

    public function test_si_ya_habia_pagado_el_correo_dice_que_la_tienda_le_devuelve_el_dinero(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);

        $this->actingAs($this->duenoDe($tienda))
            ->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO'])
            ->assertSessionHasNoErrors();

        Mail::assertSent(PedidoCancelado::class, fn (PedidoCancelado $correo) => $correo->hasTo('ana@correo.test')
            && str_contains($correo->render(), 'devolverle'));
    }

    public function test_el_comprobante_rechazado_llega_con_el_motivo_y_el_enlace_para_subir_otro(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pedidoPorTransferencia($tienda);
        $this->post(URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]), [
            'comprobante' => UploadedFile::fake()->image('boleta.jpg'),
        ]);
        $comprobante = $this->enTienda($tienda, fn () => ComprobanteTransferencia::sole());

        $this->actingAs($this->duenoDe($tienda))
            ->post(route('panel.comprobantes.rechazar', [$pedido, $comprobante]), ['motivo' => 'El monto <b>no coincide</b>'])
            ->assertSessionHasNoErrors();

        Mail::assertSent(ComprobanteRechazado::class, function (ComprobanteRechazado $correo) use ($pedido) {
            $html = $correo->render();

            return $correo->hasTo('ana@correo.test')
                && $correo->pedido->is($pedido)
                && str_contains($correo->enlace, '/tienda/cafe-antigua/pedidos/'.$pedido->numero)
                && str_contains($correo->enlace, 'signature=')
                && str_contains($html, 'El monto &lt;b&gt;no coincide&lt;/b&gt;');
        });
    }
}
