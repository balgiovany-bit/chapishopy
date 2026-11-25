<?php

namespace Tests\Concerns;

use App\Enums\RegimenFiscal;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Rules\NitGuatemala;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Escenarios de facturación: tiendas con sus datos fiscales completos y
 * pedidos que llegan a PAGADO por el panel (contra entrega), que es lo que
 * dispara la emisión. Requiere CreaEscenarios, CreaCatalogo y CreaCheckout.
 */
trait CreaFacturas
{
    /** NIT válido (con su dígito verificador) a partir de una base de siete dígitos. */
    protected function nitValido(string $base = '1234567'): string
    {
        return $base.NitGuatemala::verificadorDe($base);
    }

    protected function crearTiendaFacturable(string $slug, RegimenFiscal $regimen = RegimenFiscal::General, array $atributos = []): Tienda
    {
        return $this->crearTiendaPublica($atributos + [
            'slug' => $slug,
            'nombre' => 'Tienda '.$slug,
            'nit' => $this->nitValido(),
            'regimen_fiscal' => $regimen,
            'direccion' => '6a. avenida 10-20 zona 1',
            'departamento_id' => $this->guatemala->id,
            'municipio_id' => $this->capital->id,
        ]);
    }

    /**
     * Pedido de contra entrega por $cantidad × $precio + Q35 de envío, que el
     * dueño marca PAGADO desde el panel. Con la cola síncrona de las pruebas,
     * el documento se emite en ese momento.
     */
    protected function pedidoPagado(Tienda $tienda, string $precio = '85.00', int $cantidad = 2, array $datos = []): Pedido
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura '.Str::random(4), $precio, 20));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, $cantidad), $this->datosCheckout($datos))->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($tienda)->last();

        $this->actingAs($this->duenoDe($tienda))
            ->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])
            ->assertSessionHasNoErrors();
        $this->flushSession();

        return $pedido;
    }

    /** Pedido pagado y llevado por los estados logísticos hasta ENTREGADO. */
    protected function pedidoEntregado(Tienda $tienda, string $precio = '85.00', int $cantidad = 3, array $datos = []): Pedido
    {
        $pedido = $this->pedidoPagado($tienda, $precio, $cantidad, $datos);
        $dueno = $this->duenoDe($tienda);

        foreach ([
            ['estado' => 'EN_PREPARACION'],
            ['estado' => 'EN_RUTA', 'courier' => 'Cargo Expreso', 'guia_envio' => 'CE-1'],
            ['estado' => 'ENTREGADO'],
        ] as $paso) {
            $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), $paso)->assertSessionHasNoErrors();
        }
        $this->flushSession();

        return $pedido;
    }

    /** Notas de crédito del pedido, de la más antigua a la más reciente. */
    protected function notasDe(Pedido $pedido): Collection
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => DocumentoFiscal::where('pedido_id', $pedido->id)
            ->where('tipo_dte', 'NCRE')->orderBy('id')->get());
    }

    protected function documentoDe(Pedido $pedido): ?DocumentoFiscal
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => DocumentoFiscal::where('pedido_id', $pedido->id)->where('principal', 1)->first());
    }

    protected function xpathDe(DocumentoFiscal $documento): DOMXPath
    {
        $dom = new DOMDocument;
        $this->assertTrue($dom->loadXML($documento->xml), 'El XML del documento es válido.');
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('dte', 'http://www.sat.gob.gt/dte/fel/0.2.0');

        return $xpath;
    }

    protected function urlFactura(Tienda $tienda, Pedido $pedido): string
    {
        return URL::temporarySignedRoute('vitrina.pedido.factura', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
    }
}
