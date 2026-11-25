<?php

namespace Tests\Feature\Fiscal;

use App\Models\DocumentoFiscal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Los documentos fiscales de una tienda no se ven, no se descargan ni se
 * reintentan desde otra: 403 en el panel, 404 en la vitrina. Dentro de la
 * tienda, el empleado consulta y descarga pero no reintenta.
 */
class AccesoCruzadoDocumentosTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    public function test_el_panel_de_otra_tienda_no_ve_ni_descarga_ni_reintenta_el_documento(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $documento = $this->documentoDe($this->pedidoPagado($cafe));
        $propio = $this->documentoDe($this->pedidoPagado($otra));
        $intruso = $this->duenoDe($otra);

        $this->actingAs($intruso)->get(route('panel.documentos.pdf', $documento))->assertForbidden();
        $this->actingAs($intruso)->get(route('panel.documentos.xml', $documento))->assertForbidden();
        $this->actingAs($intruso)->post(route('panel.documentos.reintentar', $documento))->assertForbidden();

        $listado = $this->actingAs($intruso)->get(route('panel.documentos.index'))->assertOk();
        $listado->assertSee($propio->uuid_autorizacion)->assertDontSee($documento->uuid_autorizacion);

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.documentos.pdf', $documento))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->duenoDe($cafe))->get(route('panel.documentos.xml', $documento))->assertOk()->assertHeader('Content-Type', 'application/xml');
    }

    public function test_la_vitrina_de_otra_tienda_no_entrega_la_factura(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoPagado($cafe);

        // El mismo número de pedido, firmado, pero bajo la URL de otra tienda.
        $url = URL::temporarySignedRoute('vitrina.pedido.factura', now()->addDay(), ['tienda' => 'otra', 'numero' => $pedido->numero]);
        $this->get($url)->assertNotFound();
    }

    public function test_el_empleado_descarga_pero_no_reintenta(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $documento = $this->documentoDe($this->pedidoPagado($cafe));
        $empleado = $this->crearEmpleado($cafe);

        $this->actingAs($empleado)->get(route('panel.documentos.index'))->assertOk();
        $this->actingAs($empleado)->get(route('panel.documentos.pdf', $documento))->assertOk();
        $this->actingAs($empleado)->post(route('panel.documentos.reintentar', $documento))->assertForbidden();
        $this->assertSame(1, $this->enTienda($cafe, fn () => DocumentoFiscal::count()));
    }
}
