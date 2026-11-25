<?php

namespace Tests\Feature\Vitrina;

use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 3: dos tiendas muestran catálogos y
 * apariencias distintas, y el carrito sobrevive a cerrar el navegador.
 */
class CierreFaseTresTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_dos_tiendas_con_catalogo_y_apariencia_propios_y_un_carrito_que_sobrevive(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela', 'nombre' => 'Textiles de Xela']);

        $this->enTienda($cafe, fn () => TiendaApariencia::firstOrFail()->forceFill([
            'plantilla' => PlantillaVitrina::Clasica, 'color_primario' => '#17644E',
        ])->save());
        $this->enTienda($textiles, fn () => TiendaApariencia::firstOrFail()->forceFill([
            'plantilla' => PlantillaVitrina::Moderna, 'color_primario' => '#9F1239',
        ])->save());

        $this->crearProductoSimple($cafe, 'Café de altura 1 lb', '85.00');
        $camisa = $this->crearProductoCombinado($textiles, 'Camisa típica bordada', '185.00');

        // Catálogos y apariencias distintas.
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('data-plantilla="clasica"', false)
            ->assertSee('--color-tienda: #17644E;', false)
            ->assertSee('Café de altura 1 lb')
            ->assertDontSee('Camisa típica bordada');

        $this->get(route('vitrina.portada', ['tienda' => 'textiles-xela']))
            ->assertOk()
            ->assertSee('data-plantilla="moderna"', false)
            ->assertSee('--color-tienda: #9F1239;', false)
            ->assertSee('Camisa típica bordada')
            ->assertDontSee('Café de altura 1 lb');

        // El comprador elige una combinación y la agrega al carrito.
        $variante = $this->enTienda($textiles, fn () => Variante::where('producto_id', $camisa->id)->orderBy('id')->firstOrFail());
        $token = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'textiles-xela']), ['variante_id' => $variante->id, 'cantidad' => 2])
            ->assertRedirect()
            ->getCookie('carrito_'.$textiles->id)
            ->getValue();

        // Cierra el navegador: sin sesión, solo con la cookie persistente.
        $this->flushSession();

        $this->withCookie('carrito_'.$textiles->id, $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'textiles-xela']))
            ->assertOk()
            ->assertSee('Camisa típica bordada')
            ->assertSee('Q370.00');
    }
}
