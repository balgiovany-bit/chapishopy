<?php

namespace Tests\Feature\Vitrina;

use App\Models\PuntoRetiro;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * «Nuestras ubicaciones» (pedido del usuario, 03/12/2026): toda tienda con
 * local físico muestra en una página, con un solo mapa, su ubicación
 * principal (Mi tienda) y sus tiendas físicas activas (los puntos de retiro),
 * para que el comprador decida si recoge o pide envío. El enlace va en el menú
 * de arriba, no solo en el pie. Quien no tiene local lo desactiva.
 */
class UbicacionesVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $cafe;

    private Tienda $textiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();

        $this->cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $this->cafe->forceFill(['direccion' => '4a. calle oriente 12', 'latitud' => '14.557100', 'longitud' => '-90.733300'])->save();
        $this->crearProductoSimple($this->cafe, 'Café molido');
        $this->conCoordenadas($this->crearPuntoRetiro($this->cafe, 'Sucursal Zona 10'), '14.597000', '-90.507000');
        $this->crearPuntoRetiro($this->cafe, 'Bodega sin mapa');
        $cerrada = $this->crearPuntoRetiro($this->cafe, 'Sucursal cerrada');
        $this->enTienda($this->cafe, fn () => $cerrada->forceFill(['activo' => false])->save());

        $this->textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->crearProductoSimple($this->textiles, 'Huipil');
        $this->conCoordenadas($this->crearPuntoRetiro($this->textiles, 'Local de Xela'), '14.834700', '-91.518000');
    }

    private function conCoordenadas(PuntoRetiro $punto, string $latitud, string $longitud): void
    {
        $this->enTienda($punto->tienda, fn () => $punto->forceFill(['latitud' => $latitud, 'longitud' => $longitud])->save());
    }

    private function ubicaciones(string $slug): TestResponse
    {
        return $this->get(route('vitrina.ubicaciones', ['tienda' => $slug]));
    }

    public function test_muestra_la_principal_y_las_tiendas_fisicas_activas_en_un_solo_mapa(): void
    {
        $this->ubicaciones('cafe-antigua')->assertOk()
            ->assertSee('Nuestras ubicaciones')
            ->assertSee('Café Antigua')
            ->assertSee('Sucursal Zona 10')
            ->assertSee('Bodega sin mapa')
            ->assertDontSee('Sucursal cerrada')
            ->assertDontSee('Local de Xela')
            ->assertSee('data-mapa-varios', false)
            ->assertSee('Puede recoger aquí sus compras en línea')
            ->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=14.597000,-90.507000', false);
    }

    public function test_el_menu_de_arriba_lleva_a_las_ubicaciones(): void
    {
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk()
            ->assertSee(route('vitrina.ubicaciones', ['tienda' => 'cafe-antigua']), false);
    }

    public function test_quien_no_tiene_local_fisico_lo_desactiva_y_solo_cambia_su_tienda(): void
    {
        $this->actingAs($this->duenoDe($this->cafe))->put(route('panel.apariencia.update'), [
            'color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica',
            'vitrina' => ['mostrar_ubicaciones' => '0'],
        ])->assertSessionHasNoErrors();
        auth()->logout();

        $this->ubicaciones('cafe-antigua')->assertNotFound();
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertDontSee(route('vitrina.ubicaciones', ['tienda' => 'cafe-antigua']), false);
        $this->ubicaciones('textiles-xela')->assertOk()->assertSee('Local de Xela');
    }

    public function test_sin_ninguna_ubicacion_no_hay_pagina_ni_enlace(): void
    {
        $nueva = $this->crearTiendaPublica(['slug' => 'tienda-en-linea']);
        $this->crearProductoSimple($nueva, 'Gorra');

        $this->ubicaciones('tienda-en-linea')->assertNotFound();
        $this->get(route('vitrina.portada', ['tienda' => 'tienda-en-linea']))
            ->assertDontSee(route('vitrina.ubicaciones', ['tienda' => 'tienda-en-linea']), false);
    }

    public function test_la_principal_no_se_repite_si_una_tienda_fisica_esta_en_el_mismo_lugar(): void
    {
        $this->conCoordenadas($this->crearPuntoRetiro($this->cafe, 'Local central'), '14.557100', '-90.733300');

        $respuesta = $this->ubicaciones('cafe-antigua')->assertOk()->assertSee('Local central');
        $this->assertSame(1, substr_count($respuesta->getContent(), 'destination=14.557100,-90.733300'));
    }

    public function test_los_textos_del_comercio_se_escapan(): void
    {
        $this->crearPuntoRetiro($this->cafe, '<script>alert(1)</script>');

        $this->ubicaciones('cafe-antigua')->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_la_apariencia_ofrece_el_interruptor(): void
    {
        $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.editor.edit', ['pestana' => 'pie']))->assertOk()
            ->assertSee('name="apariencia[vitrina][mostrar_ubicaciones]"', false)
            ->assertSee('Nuestras ubicaciones');
    }
}
