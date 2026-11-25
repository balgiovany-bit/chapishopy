<?php

namespace Tests\Feature\Fiscal;

use App\Enums\EstadoDocumentoFiscal;
use App\Enums\RegimenFiscal;
use App\Enums\TipoDte;
use App\Jobs\EmitirDocumentoFiscal;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Servicios\Fiscal\Certificacion\Certificador;
use App\Servicios\Fiscal\Certificacion\CertificadorSimulado;
use App\Servicios\Fiscal\RenderizadorFactura;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Emisión del documento fiscal: se dispara cuando el pedido pasa a PAGADO,
 * corre en la cola, elige FACT o FPEQ según el régimen de la tienda, guarda
 * el XML del DTE y no factura dos veces aunque el trabajo se repita.
 */
class EmisionDocumentoFiscalTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function correrTrabajo(Pedido $pedido): void
    {
        (new EmitirDocumentoFiscal($pedido->tienda_id, $pedido->id))->handle();
    }

    public function test_un_pedido_pagado_en_regimen_general_emite_una_fact_con_el_iva_desglosado(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearTiendaFacturable('otra');

        $pedido = $this->pedidoPagado($tienda, '85.00', 2, ['nit' => '576937-k', 'nombre_facturacion' => 'Luis Pérez']);

        $documento = $this->documentoDe($pedido);
        $this->assertNotNull($documento);
        $this->assertSame(TipoDte::Fact, $documento->tipo_dte);
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $documento->estado);
        $this->assertSame(RegimenFiscal::General, $documento->regimen);
        $this->assertSame(['205.00', '183.04', '21.96'], [$documento->total, $documento->monto_gravable, $documento->monto_iva]);
        $this->assertSame(['576937K', 'Luis Pérez'], [$documento->nit_receptor, $documento->nombre_receptor]);
        $this->assertSame(['FACT', 1], [$documento->serie, $documento->numero]);
        $this->assertMatchesRegularExpression('/^[0-9A-F]{8}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{12}$/', $documento->uuid_autorizacion);
        $this->assertNotNull($documento->fecha_certificacion);

        $xpath = $this->xpathDe($documento);
        $this->assertSame('FACT', $xpath->evaluate('string(//dte:DatosGenerales/@Tipo)'));
        $this->assertSame('GTQ', $xpath->evaluate('string(//dte:DatosGenerales/@CodigoMoneda)'));
        $this->assertSame('GEN', $xpath->evaluate('string(//dte:Emisor/@AfiliacionIVA)'));
        $this->assertSame($tienda->nit, $xpath->evaluate('string(//dte:Emisor/@NITEmisor)'));
        $this->assertSame('1', $xpath->evaluate('string(//dte:Emisor/@CodigoEstablecimiento)'));
        $this->assertSame('576937K', $xpath->evaluate('string(//dte:Receptor/@IDReceptor)'));
        $this->assertSame('1', $xpath->evaluate('string(//dte:Frase/@TipoFrase)'));
        $this->assertSame(2.0, $xpath->evaluate('count(//dte:Item)'));
        $this->assertSame('S', $xpath->evaluate('string(//dte:Item[2]/@BienOServicio)'));
        $this->assertSame('151.79', $xpath->evaluate('string(//dte:Item[1]//dte:MontoGravable)'));
        $this->assertSame('18.21', $xpath->evaluate('string(//dte:Item[1]//dte:MontoImpuesto)'));
        $this->assertSame('21.96', $xpath->evaluate('string(//dte:TotalImpuesto[@NombreCorto="IVA"]/@TotalMontoImpuesto)'));
        $this->assertSame('205.00', $xpath->evaluate('string(//dte:GranTotal)'));

        // Serie y número como los deriva el certificador del UUID de autorización.
        $uuid = $documento->uuid_autorizacion;
        $this->assertSame($uuid, $xpath->evaluate('string(//dte:NumeroAutorizacion)'));
        $this->assertSame(substr($uuid, 0, 8), $xpath->evaluate('string(//dte:NumeroAutorizacion/@Serie)'));
        $this->assertSame((string) hexdec(substr(str_replace('-', '', $uuid), 8, 8)), $xpath->evaluate('string(//dte:NumeroAutorizacion/@Numero)'));
        $this->assertSame(substr($uuid, 0, 8), $documento->serieSat());
    }

    public function test_un_pequeno_contribuyente_emite_una_fpeq_sin_desglose_de_impuesto(): void
    {
        $tienda = $this->crearTiendaFacturable('artesanias', RegimenFiscal::PequenoContribuyente);
        $this->crearTiendaFacturable('otra');

        $documento = $this->documentoDe($this->pedidoPagado($tienda));

        $this->assertSame(TipoDte::Fpeq, $documento->tipo_dte);
        $this->assertSame(['205.00', '205.00', '0.00'], [$documento->total, $documento->monto_gravable, $documento->monto_iva]);
        $xpath = $this->xpathDe($documento);
        $this->assertSame('FPEQ', $xpath->evaluate('string(//dte:DatosGenerales/@Tipo)'));
        $this->assertSame('PEQ', $xpath->evaluate('string(//dte:Emisor/@AfiliacionIVA)'));
        $this->assertSame(1.0, $xpath->evaluate('count(//dte:Frase[@TipoFrase="3"][@CodigoEscenario="1"])'));
        $this->assertSame(0.0, $xpath->evaluate('count(//dte:Impuestos)'));
        $this->assertSame(0.0, $xpath->evaluate('count(//dte:TotalImpuestos)'));
        $this->assertSame('205.00', $xpath->evaluate('string(//dte:GranTotal)'));
    }

    public function test_un_pedido_que_no_esta_pagado_no_emite_nada(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout())->assertRedirect();
        $pedido = $this->pedidosDe($tienda)->sole();

        $this->correrTrabajo($pedido);

        $this->assertNull($this->documentoDe($pedido));
    }

    public function test_el_trabajo_repetido_no_factura_dos_veces(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);
        $uuid = $this->documentoDe($pedido)->uuid_autorizacion;

        $this->correrTrabajo($pedido);
        $this->correrTrabajo($pedido);

        $this->enTienda($tienda, function () use ($pedido, $uuid) {
            $this->assertSame(1, DocumentoFiscal::where('pedido_id', $pedido->id)->count());
            $this->assertSame($uuid, DocumentoFiscal::sole()->uuid_autorizacion);
            $this->assertSame(1, DocumentoFiscal::sole()->numero);
        });
    }

    public function test_la_numeracion_es_propia_de_cada_tienda_y_sin_huecos(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);

        $primero = $this->pedidoPagado($cafe);
        $ajeno = $this->pedidoPagado($otra);
        $segundo = $this->pedidoPagado($cafe);

        $this->assertSame([1, 2], [$this->documentoDe($primero)->numero, $this->documentoDe($segundo)->numero]);
        $this->assertSame(1, $this->documentoDe($ajeno)->numero);

        // Cada trabajo emitió con los datos de su propia tienda.
        $this->assertSame($cafe->nit, $this->xpathDe($this->documentoDe($segundo))->evaluate('string(//dte:Emisor/@NITEmisor)'));
        $this->assertSame($otra->nit, $this->xpathDe($this->documentoDe($ajeno))->evaluate('string(//dte:Emisor/@NITEmisor)'));
        $this->assertSame($otra->id, $this->documentoDe($ajeno)->tienda_id);
    }

    public function test_sin_nit_de_la_tienda_queda_en_error_y_se_reintenta_al_completarlo(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua', atributos: ['nit' => null]);
        $pedido = $this->pedidoPagado($tienda);

        $documento = $this->documentoDe($pedido);
        $this->assertSame(EstadoDocumentoFiscal::Error, $documento->estado);
        $this->assertStringContainsString('NIT', $documento->error);
        $this->assertSame(1, $documento->intentos);
        $this->assertNull($documento->uuid_autorizacion);

        $dueno = $this->duenoDe($tienda);
        $this->actingAs($dueno)->get(route('panel.pedidos.show', $pedido))->assertOk()->assertSee('Reintentar emisión');

        $tienda->forceFill(['nit' => $this->nitValido()])->save();
        $this->actingAs($dueno)->post(route('panel.documentos.reintentar', $documento))->assertRedirect()->assertSessionHasNoErrors();

        $actual = $this->documentoDe($pedido);
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $actual->estado);
        $this->assertSame($documento->numero, $actual->numero, 'El reintento conserva el número: no deja huecos.');
        $this->assertNull($actual->error);
    }

    public function test_una_falla_del_certificador_queda_en_error_sin_mostrar_el_mensaje_interno(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->app->instance(Certificador::class, new class implements Certificador
        {
            public function certificar(DocumentoFiscal $documento, string $xml): array
            {
                throw new RuntimeException('Conexión rechazada por 10.0.0.5 con llave sk_interna');
            }

            public function urlVerificacion(DocumentoFiscal $documento): ?string
            {
                return null;
            }

            public function esSimulado(): bool
            {
                return true;
            }
        });

        Queue::fake();
        $pedido = $this->pedidoPagado($tienda);
        Queue::assertPushed(EmitirDocumentoFiscal::class, fn ($trabajo) => $trabajo->tiendaId === $tienda->id && $trabajo->pedidoId === $pedido->id);

        try {
            $this->correrTrabajo($pedido);
            $this->fail('Una falla pasajera se relanza para que la cola reintente.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('10.0.0.5', $e->getMessage());
        }

        $documento = $this->documentoDe($pedido);
        $this->assertSame(EstadoDocumentoFiscal::Error, $documento->estado);
        $this->assertSame(1, $documento->intentos);
        $this->assertStringNotContainsString('10.0.0.5', $documento->error);
        $this->assertStringNotContainsString('sk_interna', $documento->error);
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertDontSee('10.0.0.5')->assertDontSee('sk_interna');

        // Con el certificador de vuelta, el reintento emite.
        $this->app->instance(Certificador::class, app(CertificadorSimulado::class));
        $this->correrTrabajo($pedido);
        $this->assertSame(EstadoDocumentoFiscal::Certificado, $this->documentoDe($pedido)->estado);
        $this->assertSame(2, $this->documentoDe($pedido)->intentos);
    }

    public function test_el_comprador_descarga_su_factura_con_el_enlace_firmado(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);

        $respuesta = $this->get($this->urlFactura($tienda, $pedido))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
        $this->assertStringContainsString('attachment;', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $respuesta->headers->get('Cache-Control'));

        $this->get(route('vitrina.pedido.factura', ['tienda' => $tienda->slug, 'numero' => $pedido->numero]))->assertForbidden();
    }

    public function test_la_factura_muestra_el_desglose_y_advierte_que_es_simulada(): void
    {
        $general = $this->crearTiendaFacturable('cafe-antigua');
        $pequeno = $this->crearTiendaFacturable('artesanias', RegimenFiscal::PequenoContribuyente, ['nit' => $this->nitValido('7654321')]);
        $renderizador = app(RenderizadorFactura::class);

        $fact = $this->enTienda($general, fn () => $renderizador->html($this->documentoDe($this->pedidoPagado($general))));
        $this->assertStringContainsString('Q183.04', $fact);
        $this->assertStringContainsString('Q21.96', $fact);
        $this->assertStringContainsString('Q205.00', $fact);
        $this->assertStringContainsString('Sujeto a pagos trimestrales ISR', $fact);
        $this->assertStringContainsString('sin validez fiscal', $fact);

        $fpeq = $this->enTienda($pequeno, fn () => $renderizador->html($this->documentoDe($this->pedidoPagado($pequeno))));
        $this->assertStringContainsString('No genera derecho a crédito fiscal', $fpeq);
        $this->assertStringContainsString('Q205.00', $fpeq);
        $this->assertStringNotContainsString('IVA', $fpeq);
    }

    public function test_la_pagina_del_pedido_ofrece_la_descarga_solo_cuando_ya_esta_certificada(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);
        $enlace = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);

        $this->get($enlace)->assertOk()->assertSee('Descargar factura');

        $sinNit = $this->crearTiendaFacturable('sin-nit', atributos: ['nit' => null]);
        $pendiente = $this->pedidoPagado($sinNit);
        $this->get(URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'sin-nit', 'numero' => $pendiente->numero]))
            ->assertOk()->assertDontSee('Descargar factura');
        $this->get($this->urlFactura($sinNit, $pendiente))->assertNotFound();
    }

    public function test_el_establecimiento_y_el_regimen_de_isr_de_la_tienda_van_en_el_dte(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->put(route('panel.tienda.update'), [
            'nombre' => $tienda->nombre,
            'nit' => $tienda->nit,
            'regimen_fiscal' => 'general',
            'codigo_establecimiento' => '3',
            'escenario_isr' => '2',
            'direccion' => $tienda->direccion,
            'departamento_id' => $this->guatemala->id,
            'municipio_id' => $this->capital->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->get(route('panel.tienda.edit'))->assertOk()->assertSee('Código de establecimiento');

        $documento = $this->documentoDe($this->pedidoPagado($tienda));
        $xpath = $this->xpathDe($documento);
        $this->assertSame('3', $xpath->evaluate('string(//dte:Emisor/@CodigoEstablecimiento)'));
        $this->assertSame('2', $xpath->evaluate('string(//dte:Frase[@TipoFrase="1"]/@CodigoEscenario)'));
        $this->assertStringContainsString('Sujeto a retención definitiva ISR', $this->enTienda($tienda, fn () => app(RenderizadorFactura::class)->html($documento)));

        $this->actingAs($dueno)->put(route('panel.tienda.update'), [
            'nombre' => $tienda->nombre, 'regimen_fiscal' => 'general', 'escenario_isr' => '3', 'codigo_establecimiento' => '0',
        ])->assertSessionHasErrors(['escenario_isr', 'codigo_establecimiento']);
    }
}
