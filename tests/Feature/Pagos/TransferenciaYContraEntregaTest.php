<?php

namespace Tests\Feature\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Models\ComprobanteTransferencia;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Transferencia: el comprador sube su comprobante con el enlace firmado de su
 * pedido; el comercio lo valida o lo rechaza con un motivo. Contra entrega:
 * el comercio marca el pago al recibirlo. Ninguno se aprueba solo.
 */
class TransferenciaYContraEntregaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    /** @return array{0: Pedido, 1: Pago} */
    private function pedidoPorTransferencia(Tienda $tienda): array
    {
        $this->habilitarTransferencia($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertRedirect();
        $this->flushSession();

        $pedido = $this->pedidosDe($tienda)->last();

        return [$pedido, $this->enTienda($tienda, fn () => Pago::where('pedido_id', $pedido->id)->sole())];
    }

    private function urlComprobante(Tienda $tienda, Pedido $pedido): string
    {
        return URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
    }

    public function test_el_comprador_ve_las_instrucciones_y_sube_su_comprobante(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago] = $this->pedidoPorTransferencia($tienda);
        $this->assertSame(EstadoPago::Pendiente, $pago->estado);

        $this->get(URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]))
            ->assertOk()->assertSee('Banco Industrial')->assertSee('Subir comprobante');

        $this->post($this->urlComprobante($tienda, $pedido), ['comprobante' => UploadedFile::fake()->image('boleta.jpg', 800, 1200)])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($pago, $tienda) {
            $comprobante = ComprobanteTransferencia::sole();
            $this->assertSame($pago->id, $comprobante->pago_id);
            $this->assertStringStartsWith('tiendas/'.$tienda->id.'/comprobantes/', $comprobante->public_id);
        });
        // Subir el comprobante no aprueba nada.
        $this->assertSame(EstadoPedido::Pendiente, $this->enTienda($tienda, fn () => Pedido::find($pedido->id)->estado));
    }

    public function test_el_comprobante_exige_firma_y_una_imagen_real(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido] = $this->pedidoPorTransferencia($tienda);
        $imagen = UploadedFile::fake()->image('boleta.jpg');

        $this->post(route('vitrina.pedido.comprobante', ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]), ['comprobante' => $imagen])->assertForbidden();
        $this->post($this->urlComprobante($tienda, $pedido), [
            'comprobante' => UploadedFile::fake()->createWithContent('boleta.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('comprobante');

        $this->enTienda($tienda, fn () => $this->assertSame(0, ComprobanteTransferencia::count()));
    }

    public function test_el_comercio_valida_el_comprobante_y_el_pedido_queda_pagado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago] = $this->pedidoPorTransferencia($tienda);
        $this->post($this->urlComprobante($tienda, $pedido), ['comprobante' => UploadedFile::fake()->image('boleta.jpg')]);
        $comprobante = $this->enTienda($tienda, fn () => ComprobanteTransferencia::sole());
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->get(route('panel.pedidos.show', $pedido))->assertOk()->assertSee('Validar comprobante');
        $this->actingAs($dueno)->post(route('panel.comprobantes.validar', [$pedido, $comprobante]))->assertRedirect()->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($pedido, $pago, $comprobante, $dueno) {
            $this->assertSame(EstadoPedido::Pagado, Pedido::find($pedido->id)->estado);
            $this->assertSame(EstadoPago::Aprobado, Pago::find($pago->id)->estado);
            $this->assertSame($dueno->id, ComprobanteTransferencia::find($comprobante->id)->validado_por);
        });
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ComprobanteValidado)->exists());
    }

    public function test_un_comprobante_rechazado_lleva_motivo_y_se_puede_subir_otro(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $pago] = $this->pedidoPorTransferencia($tienda);
        $this->post($this->urlComprobante($tienda, $pedido), ['comprobante' => UploadedFile::fake()->image('boleta.jpg')]);
        $comprobante = $this->enTienda($tienda, fn () => ComprobanteTransferencia::sole());

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.comprobantes.rechazar', [$pedido, $comprobante]), ['motivo' => ''])->assertSessionHasErrors('motivo');
        $this->actingAs($this->duenoDe($tienda))->post(route('panel.comprobantes.rechazar', [$pedido, $comprobante]), ['motivo' => 'El monto no coincide'])->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($pedido, $pago, $comprobante) {
            $this->assertSame(EstadoPedido::Pendiente, Pedido::find($pedido->id)->estado);
            $this->assertSame(EstadoPago::Pendiente, Pago::find($pago->id)->estado);
            $this->assertSame('El monto no coincide', ComprobanteTransferencia::find($comprobante->id)->rechazado_motivo);
        });

        $this->get(URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]))
            ->assertSee('El monto no coincide')->assertSee('Subir comprobante');
        $this->post($this->urlComprobante($tienda, $pedido), ['comprobante' => UploadedFile::fake()->image('boleta2.jpg')])->assertSessionHasNoErrors();
        $this->enTienda($tienda, fn () => $this->assertSame(2, ComprobanteTransferencia::count()));
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ComprobanteRechazado)->exists());
    }

    public function test_un_comprobante_ajeno_no_se_valida_desde_otra_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        [$pedido] = $this->pedidoPorTransferencia($textiles);
        $this->post($this->urlComprobante($textiles, $pedido), ['comprobante' => UploadedFile::fake()->image('boleta.jpg')]);
        $comprobante = $this->enTienda($textiles, fn () => ComprobanteTransferencia::sole());

        $this->actingAs($this->duenoDe($cafe))->post(route('panel.comprobantes.validar', [$pedido, $comprobante]))->assertForbidden();

        $this->assertSame(EstadoPedido::Pendiente, $this->enTienda($textiles, fn () => Pedido::find($pedido->id)->estado));
    }

    public function test_el_pago_contra_entrega_se_aprueba_al_marcar_el_pedido_pagado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'contra_entrega']))->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($tienda)->sole();

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO', 'nota' => 'Cobrado al entregar'])->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($pedido) {
            $pago = Pago::where('pedido_id', $pedido->id)->sole();
            $this->assertSame(EstadoPago::Aprobado, $pago->estado);
            $this->assertSame('contra_entrega', $pago->metodo->value);
            $this->assertSame('120.00', $pago->monto);
        });
    }
}
