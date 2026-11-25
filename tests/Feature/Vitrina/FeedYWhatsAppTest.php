<?php

namespace Tests\Feature\Vitrina;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Canales: el feed XML de catálogo (formato de Google Merchant) con solo lo
 * visible de cada tienda, y el enlace wa.me para escribirle a la tienda.
 */
class FeedYWhatsAppTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_el_feed_lista_solo_lo_visible_de_la_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($cafe, 'Café & chocolate', '85.00', 5);
        $this->crearProductoSimple($cafe, 'Taza agotada', '40.00', 0);
        $this->crearProductoSimple($cafe, 'Borrador', '10.00', 5, publicar: false);
        $this->crearProductoSimple($otra, 'Producto ajeno', '99.00', 5);

        $respuesta = $this->get(route('vitrina.feed', ['tienda' => 'cafe-antigua']))->assertOk();
        $this->assertStringStartsWith('application/xml', $respuesta->headers->get('Content-Type'));

        $dom = new DOMDocument;
        $this->assertTrue($dom->loadXML($respuesta->getContent()), 'El feed es XML válido aunque un nombre lleve "&".');
        $x = new DOMXPath($dom);
        $x->registerNamespace('g', 'http://base.google.com/ns/1.0');

        $titulos = array_map(fn ($nodo) => $nodo->textContent, iterator_to_array($x->query('//item/g:title')));
        sort($titulos);
        $this->assertSame(['Café & chocolate', 'Taza agotada'], $titulos);
        $this->assertSame('85.00 GTQ', $x->evaluate('string(//item[g:title="Café & chocolate"]/g:price)'));
        $this->assertSame('in_stock', $x->evaluate('string(//item[g:title="Café & chocolate"]/g:availability)'));
        $this->assertSame('out_of_stock', $x->evaluate('string(//item[g:title="Taza agotada"]/g:availability)'));
        $this->assertSame('Café Antigua', $x->evaluate('string(//item[g:title="Café & chocolate"]/g:brand)'));
        $this->assertStringContainsString('/tienda/cafe-antigua/producto/', $x->evaluate('string(//item[g:title="Café & chocolate"]/g:link)'));
    }

    public function test_la_ficha_ofrece_whatsapp_solo_si_la_tienda_tiene_telefono(): void
    {
        $conTelefono = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'telefono' => '55551234']);
        $sinTelefono = $this->crearTiendaPublica(['slug' => 'otra', 'telefono' => null]);
        $producto = $this->crearProductoSimple($conTelefono, 'Café de altura', '85.00', 5);
        $ajeno = $this->crearProductoSimple($sinTelefono, 'Café de altura', '85.00', 5);

        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $producto->slug]))
            ->assertOk()->assertSee('https://wa.me/50255551234?text=', false)->assertSee('Preguntar por WhatsApp');
        $this->get(route('vitrina.producto', ['tienda' => 'otra', 'producto' => $ajeno->slug]))
            ->assertOk()->assertDontSee('wa.me', false);
    }
}
