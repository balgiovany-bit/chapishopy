<?php

namespace Tests\Feature\Vitrina;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Producto;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Acceso cruzado de carritos: entre tiendas (el token de una no sirve en otra)
 * y entre visitantes de la misma tienda (un renglón ajeno no se toca).
 */
class AccesoCruzadoCarritoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function varianteDe(Producto $producto): Variante
    {
        return $this->enTienda($producto->tienda, fn () => Variante::where('producto_id', $producto->id)->firstOrFail());
    }

    public function test_el_token_de_una_tienda_no_abre_un_carrito_en_otra(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $variante = $this->varianteDe($this->crearProductoSimple($cafe, 'Café de altura'));

        $token = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), ['variante_id' => $variante->id, 'cantidad' => 1])
            ->getCookie('carrito_'.$cafe->id)->getValue();

        // El mismo token presentado como carrito de la otra tienda.
        $this->withCookie('carrito_'.$textiles->id, $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'textiles-xela']))
            ->assertOk()
            ->assertDontSee('Café de altura')
            ->assertSee('Su carrito está vacío');

        $this->enTienda($textiles, fn () => $this->assertSame(0, Carrito::count()));
    }

    public function test_no_se_agrega_al_carrito_una_variante_de_otra_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $huipil = $this->varianteDe($this->crearProductoSimple($textiles, 'Huipil'));

        $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), ['variante_id' => $huipil->id, 'cantidad' => 1])
            ->assertSessionHasErrors('variante_id');

        foreach ([$cafe, $textiles] as $tienda) {
            $this->enTienda($tienda, fn () => $this->assertSame(0, CarritoItem::count()));
        }
    }

    public function test_un_visitante_no_modifica_el_renglon_de_otro_visitante(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', stock: 10));
        $agregarUrl = route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']);

        $this->post($agregarUrl, ['variante_id' => $variante->id, 'cantidad' => 2])->assertRedirect();
        $ajeno = $this->enTienda($tienda, fn () => CarritoItem::sole());

        $this->flushSession();
        $tokenIntruso = $this->post($agregarUrl, ['variante_id' => $variante->id, 'cantidad' => 1])
            ->getCookie('carrito_'.$tienda->id)->getValue();

        $this->withCookie('carrito_'.$tienda->id, $tokenIntruso)
            ->patch(route('vitrina.carrito.actualizar', ['tienda' => 'cafe-antigua', 'item' => $ajeno->id]), ['cantidad' => 9])
            ->assertNotFound();
        $this->withCookie('carrito_'.$tienda->id, $tokenIntruso)
            ->delete(route('vitrina.carrito.quitar', ['tienda' => 'cafe-antigua', 'item' => $ajeno->id]))
            ->assertNotFound();

        $this->enTienda($tienda, fn () => $this->assertSame(2, CarritoItem::find($ajeno->id)->cantidad));
    }

    public function test_un_renglon_de_otra_tienda_no_se_alcanza_cambiando_el_slug(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $variante = $this->varianteDe($this->crearProductoSimple($cafe, 'Café de altura'));

        $token = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), ['variante_id' => $variante->id, 'cantidad' => 1])
            ->getCookie('carrito_'.$cafe->id)->getValue();
        $renglon = $this->enTienda($cafe, fn () => CarritoItem::sole());

        $this->withCookie('carrito_'.$textiles->id, $token)
            ->delete(route('vitrina.carrito.quitar', ['tienda' => 'textiles-xela', 'item' => $renglon->id]))
            ->assertNotFound();

        $this->enTienda($cafe, fn () => $this->assertNotNull(CarritoItem::find($renglon->id)));
    }
}
