<?php

namespace Tests\Feature\Fiscal;

use App\Enums\RegimenFiscal;
use App\Enums\TipoDte;
use App\Models\ComprobanteTransferencia;
use App\Servicios\Fiscal\RenderizadorFactura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 6: el comprador descarga su factura con el
 * desglose correcto, probado en los dos regímenes. Recorrido completo en dos
 * tiendas: compra por transferencia, comprobante, validación de la tienda,
 * emisión en la cola y descarga desde la página del pedido.
 */
class CierreFaseSeisTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    public function test_el_comprador_descarga_su_factura_con_el_desglose_correcto_en_los_dos_regimenes(): void
    {
        $this->crearUbicaciones();
        $casos = [
            ['cafe-antigua', RegimenFiscal::General, '1234567', TipoDte::Fact, '183.04', '21.96'],
            ['artesanias', RegimenFiscal::PequenoContribuyente, '7654321', TipoDte::Fpeq, '205.00', '0.00'],
        ];

        foreach ($casos as [$slug, $regimen, $baseNit, $tipo, $gravable, $iva]) {
            $tienda = $this->crearTiendaFacturable($slug, $regimen, ['nit' => $this->nitValido($baseNit)]);
            $this->habilitarTransferencia($tienda);
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
            $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5));

            // 1. Compra por transferencia y comprobante.
            $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 2), $this->datosCheckout([
                'metodo_pago' => 'transferencia', 'nit' => '576937-k', 'nombre_facturacion' => 'Luis Pérez',
            ]))->assertRedirect();
            $this->flushSession();
            $pedido = $this->pedidosDe($tienda)->sole();
            $paginaPedido = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => $slug, 'numero' => $pedido->numero]);
            $this->get($paginaPedido)->assertOk()->assertDontSee('Descargar factura');
            $this->post(URL::temporarySignedRoute('vitrina.pedido.comprobante', now()->addDay(), ['tienda' => $slug, 'numero' => $pedido->numero]), [
                'comprobante' => UploadedFile::fake()->image('boleta.jpg'),
            ])->assertRedirect();

            // 2. La tienda valida: el pedido queda pagado y la cola emite el documento.
            $comprobante = $this->enTienda($tienda, fn () => ComprobanteTransferencia::sole());
            $this->actingAs($this->duenoDe($tienda))->post(route('panel.comprobantes.validar', [$pedido, $comprobante]))->assertSessionHasNoErrors();
            $documento = $this->documentoDe($pedido);
            $this->assertSame($tipo, $documento->tipo_dte, $slug);
            $this->assertSame(['205.00', $gravable, $iva], [$documento->total, $documento->monto_gravable, $documento->monto_iva], $slug);

            // 3. El comprador ve el enlace y descarga el PDF.
            $this->get($paginaPedido)->assertOk()->assertSee('Descargar factura');
            $pdf = $this->get($this->urlFactura($tienda, $pedido))->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $pdf->getContent());

            // 4. Lo que el PDF muestra es el desglose del documento.
            $html = $this->enTienda($tienda, fn () => app(RenderizadorFactura::class)->html($documento));
            $this->assertStringContainsString('Q'.$gravable, $html, $slug);
            $this->assertStringContainsString('Luis Pérez', $html, $slug);
            $this->assertStringContainsString($documento->uuid_autorizacion, $html, $slug);
        }
    }
}
