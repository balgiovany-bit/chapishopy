<?php

namespace Tests\Feature\Correos;

use App\Mail\AvisoNuevoPedido;
use App\Mail\AvisoPagoTardio;
use App\Mail\DocumentoFiscalEmitido;
use App\Mail\PedidoEnRuta;
use App\Mail\PedidoRecibido;
use App\Models\Devolucion;
use App\Models\PedidoItem;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * Correos transaccionales (fase 8). Salen por la cola, cada uno en el ámbito
 * de su tienda: el comprador recibe su pedido, su guía y su factura con el
 * PDF adjunto; la tienda recibe el aviso de un pedido nuevo y del pago que
 * llegó tarde. Los enlaces al pedido van firmados.
 */
class CorreosTransaccionalesTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    public function test_el_comprador_recibe_su_factura_por_correo_con_el_pdf_adjunto(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);
        $factura = $this->documentoDe($pedido);

        Mail::assertSent(DocumentoFiscalEmitido::class, function (DocumentoFiscalEmitido $correo) use ($factura) {
            $adjuntos = $correo->attachments();

            return $correo->hasTo('ana@correo.test')
                && $correo->documento->is($factura)
                && count($adjuntos) === 1
                && $adjuntos[0]->as === 'FACT-'.$factura->serieSat().'-'.$factura->numeroSat().'.pdf'
                && $adjuntos[0]->mime === 'application/pdf';
        });
        Mail::assertSent(DocumentoFiscalEmitido::class, 1);
    }

    public function test_al_confirmar_la_compra_el_comprador_recibe_su_pedido_con_enlace_firmado_y_la_tienda_un_aviso(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Taza <b>fina</b>', '85.00', 5));
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout())->assertRedirect();

        Mail::assertSent(PedidoRecibido::class, function (PedidoRecibido $correo) use ($tienda) {
            $html = $correo->render();

            return $correo->hasTo('ana@correo.test')
                && $correo->hasReplyTo($tienda->email)
                && str_contains($correo->enlace, '/tienda/cafe-antigua/pedidos/')
                && str_contains($correo->enlace, 'signature=')
                && str_contains($html, 'Taza &lt;b&gt;fina&lt;/b&gt;')
                && ! str_contains($html, '<b>fina</b>');
        });
        Mail::assertSent(AvisoNuevoPedido::class, fn (AvisoNuevoPedido $correo) => $correo->hasTo($this->duenoDe($tienda)->email));
    }

    public function test_al_salir_en_ruta_el_comprador_recibe_el_courier_y_la_guia(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda);

        Mail::assertSent(PedidoEnRuta::class, fn (PedidoEnRuta $correo) => $correo->hasTo('ana@correo.test')
            && str_contains($correo->render(), 'Cargo Expreso')
            && str_contains($correo->render(), 'CE-1')
            && $correo->pedido->is($pedido));
    }

    public function test_la_nota_de_credito_tambien_llega_por_correo(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda, '85.00', 3);
        $item = $this->enTienda($tienda, fn () => PedidoItem::where('pedido_id', $pedido->id)->firstOrFail());
        $this->actingAs($this->duenoDe($tienda))->post(route('panel.devoluciones.store', $pedido), [
            'motivo' => 'No era la talla', 'items' => [$item->id => ['cantidad' => 1, 'reingresa' => '1']],
        ]);
        $devolucion = $this->enTienda($tienda, fn () => Devolucion::sole());
        $this->actingAs($this->duenoDe($tienda))->post(route('panel.devoluciones.aprobar', $devolucion))->assertSessionHasNoErrors();

        $nota = $this->notasDe($pedido)->sole();
        Mail::assertSent(DocumentoFiscalEmitido::class, fn (DocumentoFiscalEmitido $correo) => $correo->documento->is($nota)
            && str_starts_with($correo->attachments()[0]->as, 'NCRE-'));
    }

    public function test_el_pago_que_llega_tarde_avisa_a_la_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        [$pedido, $pago, $credencial, $secreto] = $this->pedidoConTarjeta($tienda);
        $this->travel((int) config('pasarela.minutos_pago_tarjeta') + 1)->minutes();
        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();

        $this->pasarelaInforma($pago, 'aprobado');
        $this->entregarWebhook($credencial->token_webhook, $this->eventoDePago($pago), $secreto)->assertOk();

        Mail::assertSent(AvisoPagoTardio::class, fn (AvisoPagoTardio $correo) => $correo->hasTo($this->duenoDe($tienda)->email)
            && $correo->pedido->is($pedido));
    }

    public function test_los_correos_de_dos_tiendas_no_se_mezclan(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);

        $this->pedidoPagado($cafe);
        $this->pedidoPagado($otra, datos: ['email' => 'beto@correo.test']);

        foreach ([[$cafe, 'ana@correo.test'], [$otra, 'beto@correo.test']] as [$tienda, $comprador]) {
            Mail::assertSent(PedidoRecibido::class, fn (PedidoRecibido $correo) => $correo->hasTo($comprador)
                && $correo->hasReplyTo($tienda->email)
                && str_contains($correo->enlace, '/tienda/'.$tienda->slug.'/')
                && $correo->pedido->tienda_id === $tienda->id);
            Mail::assertSent(DocumentoFiscalEmitido::class, fn (DocumentoFiscalEmitido $correo) => $correo->hasTo($comprador)
                && $correo->documento->tienda_id === $tienda->id);
        }
        Mail::assertNotSent(PedidoRecibido::class, fn (PedidoRecibido $correo) => $correo->hasTo('ana@correo.test') && $correo->pedido->tienda_id === $otra->id);
        $this->assertNotSame(Tienda::find($cafe->id)->email, Tienda::find($otra->id)->email);
    }
}
