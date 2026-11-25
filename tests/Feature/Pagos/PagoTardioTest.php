<?php

namespace Tests\Feature\Pagos;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Models\ComprobanteTransferencia;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Tienda;
use App\Models\Variante;
use App\Models\WebhookEvento;
use App\Servicios\Catalogo\ServicioInventario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * El pago que llega cuando el pedido ya se liberó (se canceló y su stock
 * volvió al inventario). Hay dinero de por medio: el pedido no se queda
 * cancelado con el cobro hecho, pasa a REVISION y la tienda decide. Si lo
 * marca pagado, el stock se vuelve a apartar o la tienda recibe un error;
 * si lo cancela, el stock no se libera por segunda vez.
 */
class PagoTardioTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function pedidoActual(Pedido $pedido): Pedido
    {
        return $this->enTienda($pedido->tienda, fn () => Pedido::find($pedido->id));
    }

    private function stockDe(Pedido $pedido): int
    {
        return $this->enTienda($pedido->tienda, fn () => Variante::find(PedidoItem::where('pedido_id', $pedido->id)->sole()->variante_id)->stock);
    }

    /** Pedido con tarjeta cuyo plazo venció: la tarea lo cancela y libera el stock. Luego la pasarela aprueba. */
    private function pagoConTarjetaTardio(Tienda $tienda): Pedido
    {
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->assertSame(9, $this->stockDe($pedido));

        $this->travel((int) config('pasarela.minutos_pago_tarjeta') + 1)->minutes();
        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();
        $this->assertSame(EstadoPedido::Cancelado, $this->pedidoActual($pedido)->estado);
        $this->assertSame(10, $this->stockDe($pedido));

        $this->pasarelaInforma($pago, 'aprobado');
        $evento = $this->eventoDePago($pago, id: 'evt_tardio_'.$pedido->id);
        $this->entregarWebhook($credencial->token_webhook, $evento, $secreto)->assertOk();
        // El reintento de la pasarela no repite nada.
        $this->entregarWebhook($credencial->token_webhook, $evento, $secreto)->assertOk()->assertJson(['resultado' => 'duplicado']);

        return $pedido;
    }

    public function test_un_pago_con_tarjeta_que_llega_despues_de_liberar_el_pedido_lo_deja_en_revision(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $pedido = $this->pagoConTarjetaTardio($tienda);

        $actual = $this->pedidoActual($pedido);
        $this->assertSame(EstadoPedido::Revision, $actual->estado);
        $this->assertNotNull($actual->stock_liberado_at, 'El stock sigue liberado hasta que la tienda decida.');
        $this->assertSame(10, $this->stockDe($pedido));

        $this->enTienda($tienda, function () use ($pedido) {
            $this->assertSame(EstadoPago::Aprobado, Pago::where('pedido_id', $pedido->id)->sole()->estado);
            $this->assertSame(1, WebhookEvento::whereNotNull('evento_externo_id')->count());
            $ultimo = Pedido::find($pedido->id)->estados->last();
            $this->assertSame(EstadoPedido::Cancelado, $ultimo->estado_anterior);
            $this->assertSame(EstadoPedido::Revision, $ultimo->estado_nuevo);
        });

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertSee('El pago llegó después de que el pedido se canceló');
    }

    public function test_al_marcar_pagado_un_pedido_en_revision_el_stock_se_vuelve_a_apartar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pagoConTarjetaTardio($tienda);

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasNoErrors();

        $actual = $this->pedidoActual($pedido);
        $this->assertSame(EstadoPedido::Pagado, $actual->estado);
        $this->assertNull($actual->stock_liberado_at);
        $this->assertSame(9, $this->stockDe($pedido));

        // Si después se cancela, el stock vuelve una vez más (estaba apartado de nuevo).
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO'])->assertSessionHasNoErrors();
        $this->assertSame(10, $this->stockDe($pedido));
    }

    public function test_sin_stock_suficiente_un_pedido_en_revision_no_se_marca_pagado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pagoConTarjetaTardio($tienda);
        $this->enTienda($tienda, function () use ($pedido) {
            $variante = Variante::find(PedidoItem::where('pedido_id', $pedido->id)->sole()->variante_id);
            app(ServicioInventario::class)->ajustarA($variante, 0, nota: 'Se vendió en la tienda física');
        });

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasErrors('estado');

        $actual = $this->pedidoActual($pedido);
        $this->assertSame(EstadoPedido::Revision, $actual->estado);
        $this->assertNotNull($actual->stock_liberado_at);
        $this->assertSame(0, $this->stockDe($pedido));
    }

    public function test_cancelar_un_pedido_en_revision_no_libera_el_stock_por_segunda_vez(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pagoConTarjetaTardio($tienda);

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO', 'nota' => 'Reembolsado al comprador'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoPedido::Cancelado, $this->pedidoActual($pedido)->estado);
        $this->assertSame(10, $this->stockDe($pedido));
    }

    public function test_un_comprobante_validado_despues_de_liberar_el_pedido_lo_deja_en_revision(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarTransferencia($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($tienda)->sole();

        // El comprador subió el comprobante a tiempo; la tienda lo revisa cuando el plazo ya venció.
        $url = URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
        $this->post($url, ['comprobante' => UploadedFile::fake()->image('boleta.jpg')])->assertRedirect();
        $comprobante = $this->enTienda($tienda, fn () => ComprobanteTransferencia::sole());
        $this->travel((int) config('plataforma.minutos_pedido_pendiente') + 1)->minutes();
        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();
        $this->assertSame(EstadoPedido::Cancelado, $this->pedidoActual($pedido)->estado);

        $dueno = $this->duenoDe($tienda);
        $this->actingAs($dueno)->get(route('panel.pedidos.show', $pedido))->assertOk()->assertSee('Validar comprobante');
        $this->actingAs($dueno)->post(route('panel.comprobantes.validar', [$pedido, $comprobante]))->assertSessionHasNoErrors();

        $this->assertSame(EstadoPedido::Revision, $this->pedidoActual($pedido)->estado);
        $this->assertSame(5, $this->stockDe($pedido));
    }
}
