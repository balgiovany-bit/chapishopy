<?php

namespace Tests\Feature\Vitrina;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El carrito vive en base de datos, identificado por una cookie persistente.
 * Guarda variantes y cantidades, nunca precios: el total se recalcula siempre.
 */
class CarritoPersistenteTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function cookieDe(Tienda $tienda): string
    {
        return 'carrito_'.$tienda->id;
    }

    private function varianteDe(Producto $producto): Variante
    {
        return $this->enTienda($producto->tienda, fn () => Variante::where('producto_id', $producto->id)->orderBy('id')->firstOrFail());
    }

    private function agregar(Tienda $tienda, Variante $variante, int $cantidad = 1, array $cookies = []): TestResponse
    {
        return $this->withCookies($cookies)->post(route('vitrina.carrito.agregar', ['tienda' => $tienda->slug]), [
            'variante_id' => $variante->id,
            'cantidad' => $cantidad,
        ]);
    }

    public function test_agregar_crea_el_carrito_y_una_cookie_persistente(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00'));

        $respuesta = $this->agregar($tienda, $variante, 2)->assertRedirect(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']));

        $cookie = $respuesta->getCookie($this->cookieDe($tienda), false);
        $this->assertNotNull($cookie, 'Falta la cookie del carrito.');
        // Persistente: no muere al cerrar el navegador.
        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());

        $token = $respuesta->getCookie($this->cookieDe($tienda))->getValue();
        $carrito = $this->enTienda($tienda, fn () => Carrito::with('items')->sole());
        // En la base queda la huella del token, no el token.
        $this->assertNotSame($token, $carrito->token);
        $this->assertSame(hash('sha256', $token), $carrito->token);
        $this->assertSame(2, $carrito->items->sole()->cantidad);
    }

    public function test_el_carrito_sobrevive_a_cerrar_el_navegador(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00'));

        $token = $this->agregar($tienda, $variante, 3)->getCookie($this->cookieDe($tienda))->getValue();

        // "Cerrar el navegador": se pierde la sesión, queda solo la cookie persistente.
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->withCookie($this->cookieDe($tienda), $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('Café de altura')
            ->assertSee('Q255.00');

        // Sin la cookie es otro visitante: carrito vacío. (withCookie persiste entre peticiones de la prueba.)
        $this->flushSession();
        $this->defaultCookies = [];
        $this->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertDontSee('Café de altura')
            ->assertSee('Su carrito está vacío');
    }

    public function test_el_carrito_guarda_cantidades_no_precios_y_el_total_se_recalcula(): void
    {
        $this->assertNotContains('precio', Schema::getColumnListing('carrito_items'));
        $this->assertNotContains('subtotal', Schema::getColumnListing('carrito_items'));

        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $producto = $this->crearProductoSimple($tienda, 'Café de altura', '85.00');
        $variante = $this->varianteDe($producto);
        $token = $this->agregar($tienda, $variante, 2)->getCookie($this->cookieDe($tienda))->getValue();

        $this->withCookie($this->cookieDe($tienda), $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertSee('Q170.00');

        // El comercio cambia el precio: el carrito no lo tenía congelado.
        $this->enTienda($tienda, fn () => app(ServicioVariantes::class)->actualizarLote($producto, [
            $variante->id => ['sku' => $variante->sku, 'precio' => '90.50', 'precio_comparacion' => null, 'stock' => 5, 'peso_gramos' => null, 'activa' => true],
        ], $this->duenoDe($tienda)));

        $this->withCookie($this->cookieDe($tienda), $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertSee('Q181.00')
            ->assertDontSee('Q170.00');
    }

    public function test_el_precio_enviado_por_el_navegador_se_ignora(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00'));

        $token = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), [
            'variante_id' => $variante->id,
            'cantidad' => 1,
            'precio' => '0.01',
            'total' => '0.01',
        ])->getCookie($this->cookieDe($tienda))->getValue();

        $this->withCookie($this->cookieDe($tienda), $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertSee('Q85.00')
            ->assertDontSee('Q0.01');
    }

    public function test_agregar_dos_veces_la_misma_variante_suma_en_un_solo_renglon(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', stock: 10));

        $token = $this->agregar($tienda, $variante, 2)->getCookie($this->cookieDe($tienda))->getValue();
        $this->agregar($tienda, $variante, 3, [$this->cookieDe($tienda) => $token]);

        $renglon = $this->enTienda($tienda, fn () => CarritoItem::sole());
        $this->assertSame(5, $renglon->cantidad);
    }

    public function test_no_se_puede_pedir_mas_de_lo_que_hay_en_existencia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Última taza', stock: 2));

        $this->agregar($tienda, $variante, 3)->assertSessionHasErrors('cantidad');

        $this->enTienda($tienda, fn () => $this->assertSame(0, CarritoItem::count()));
    }

    public function test_no_se_agrega_una_variante_inactiva_ni_de_un_producto_sin_publicar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $sinPublicar = $this->varianteDe($this->crearProductoSimple($tienda, 'Borrador', publicar: false));
        $publicado = $this->crearProductoSimple($tienda, 'Publicado');
        $inactiva = $this->varianteDe($publicado);
        $this->enTienda($tienda, fn () => Variante::whereKey($inactiva->id)->update(['activa' => false]));

        $this->agregar($tienda, $sinPublicar)->assertSessionHasErrors('variante_id');
        $this->agregar($tienda, $inactiva)->assertSessionHasErrors('variante_id');

        $this->enTienda($tienda, fn () => $this->assertSame(0, CarritoItem::count()));
    }

    public function test_cambiar_la_cantidad_y_quitar_un_renglon(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 10));
        $token = $this->agregar($tienda, $variante)->getCookie($this->cookieDe($tienda))->getValue();
        $renglon = $this->enTienda($tienda, fn () => CarritoItem::sole());
        $cookies = [$this->cookieDe($tienda) => $token];

        $this->withCookies($cookies)
            ->patch(route('vitrina.carrito.actualizar', ['tienda' => 'cafe-antigua', 'item' => $renglon->id]), ['cantidad' => 4])
            ->assertRedirect();
        $this->enTienda($tienda, fn () => $this->assertSame(4, CarritoItem::sole()->cantidad));

        $this->withCookies($cookies)
            ->delete(route('vitrina.carrito.quitar', ['tienda' => 'cafe-antigua', 'item' => $renglon->id]))
            ->assertRedirect();
        $this->enTienda($tienda, fn () => $this->assertSame(0, CarritoItem::count()));
    }

    public function test_un_producto_que_deja_de_publicarse_no_suma_al_total(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cafe = $this->crearProductoSimple($tienda, 'Café de altura', '85.00');
        $taza = $this->crearProductoSimple($tienda, 'Taza de barro', '45.00');
        $token = $this->agregar($tienda, $this->varianteDe($cafe))->getCookie($this->cookieDe($tienda))->getValue();
        $this->agregar($tienda, $this->varianteDe($taza), cookies: [$this->cookieDe($tienda) => $token]);

        $this->enTienda($tienda, fn () => app(ServicioProductos::class)->despublicar($taza));

        $respuesta = $this->withCookie($this->cookieDe($tienda), $token)
            ->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))
            ->assertSee('Ya no está disponible');
        $this->assertSame('85.00', $respuesta->viewData('resumen')->subtotal);
    }

    public function test_ver_la_vitrina_no_crea_carritos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $producto = $this->crearProductoSimple($tienda, 'Café de altura');

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk()->assertCookieMissing($this->cookieDe($tienda));
        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $producto->slug]))->assertOk();
        $this->get(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']))->assertOk();

        $this->enTienda($tienda, fn () => $this->assertSame(0, Carrito::count()));
    }
}
