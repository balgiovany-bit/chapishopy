<?php

namespace Tests\Feature\Vitrina;

use App\Models\Cliente;
use App\Models\Favorito;
use App\Models\Tienda;
use App\Servicios\Catalogo\ServicioProductos;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Lista de deseos (05/12/2026, tabla favoritos aprobada por el usuario): el
 * comprador con cuenta guarda productos con el corazón de la ficha y los ve en
 * «Mis favoritos». Cada favorito es de una tienda y de un comprador: el ámbito
 * de tienda aísla las tiendas y la policy aísla a los compradores.
 */
class FavoritosTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta']);
    }

    private function crearCliente(Tienda $tienda, string $email): Cliente
    {
        return $this->enTienda($tienda, fn () => Cliente::factory()->create(['email' => $email, 'nombre' => 'Ana López', 'nit' => null]));
    }

    private function ingresar(string $slug, string $email): void
    {
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => $slug]), ['email' => $email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasNoErrors();
    }

    private function salir(string $slug): void
    {
        $this->post(route('vitrina.cuenta.salir', ['tienda' => $slug]));
    }

    private function favoritos(Tienda $tienda): int
    {
        return $this->enTienda($tienda, fn () => Favorito::count());
    }

    public function test_el_comprador_guarda_un_favorito_lo_ve_en_su_cuenta_y_lo_quita(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de Huehuetenango');
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');
        $ficha = route('vitrina.producto', ['tienda' => 'alfa', 'producto' => $producto->slug]);

        $this->get($ficha)->assertOk()->assertSee('Guardar en favoritos');

        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])
            ->assertRedirect()->assertSessionHas('exito');
        // El doble clic no duplica: la llave única lo garantiza.
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])->assertRedirect();
        $this->assertSame(1, $this->favoritos($this->alfa));

        $this->get($ficha)->assertOk()->assertSee('Quitar de favoritos');
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'alfa']))->assertOk()->assertSee(route('vitrina.cuenta.favoritos', ['tienda' => 'alfa']));
        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'alfa']))->assertOk()->assertSee('Café de Huehuetenango');

        $favorito = $this->enTienda($this->alfa, fn () => Favorito::firstOrFail());
        $this->delete(route('vitrina.favoritos.destroy', ['tienda' => 'alfa', 'favorito' => $favorito->id]))->assertRedirect();
        $this->assertSame(0, $this->favoritos($this->alfa));
        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'alfa']))->assertOk()->assertDontSee('Café de Huehuetenango');
    }

    public function test_un_comprador_no_toca_los_favoritos_de_otro_ni_de_otra_tienda(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de Huehuetenango');
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->crearCliente($this->alfa, 'luis@correo.test');
        $this->crearCliente($this->beta, 'ana@correo.test');

        $this->ingresar('alfa', 'ana@correo.test');
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])->assertRedirect();
        $favorito = $this->enTienda($this->alfa, fn () => Favorito::firstOrFail());
        $this->salir('alfa');

        // Otro comprador de la misma tienda: lo frena la policy.
        $this->ingresar('alfa', 'luis@correo.test');
        $this->delete(route('vitrina.favoritos.destroy', ['tienda' => 'alfa', 'favorito' => $favorito->id]))->assertForbidden();
        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'alfa']))->assertOk()->assertDontSee('Café de Huehuetenango');
        $this->salir('alfa');

        // La cuenta con el mismo correo en otra tienda: lo frena el ámbito de tienda.
        $this->ingresar('beta', 'ana@correo.test');
        $this->delete(route('vitrina.favoritos.destroy', ['tienda' => 'beta', 'favorito' => $favorito->id]))->assertNotFound();
        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'beta']))->assertOk()->assertDontSee('Café de Huehuetenango');

        $this->assertSame(1, $this->favoritos($this->alfa));
        $this->assertSame(0, $this->favoritos($this->beta));
    }

    public function test_no_guarda_productos_de_otra_tienda_ni_ocultos(): void
    {
        $deBeta = $this->crearProductoSimple($this->beta, 'Producto de Beta');
        $borrador = $this->crearProductoSimple($this->alfa, 'Borrador', publicar: false);
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');

        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $deBeta->id])->assertNotFound();
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $borrador->id])->assertNotFound();
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => 'uno'])->assertSessionHasErrors('producto_id');

        $this->assertSame(0, $this->favoritos($this->alfa));
        $this->assertSame(0, $this->favoritos($this->beta));
    }

    public function test_el_visitante_ingresa_y_vuelve_al_producto(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de Huehuetenango');
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $ingresar = route('vitrina.cuenta.ingresar', ['tienda' => 'alfa', 'volver' => 'producto', 'producto' => $producto->slug]);

        $this->get(route('vitrina.producto', ['tienda' => 'alfa', 'producto' => $producto->slug]))
            ->assertOk()
            ->assertSee($ingresar)
            ->assertDontSee(route('vitrina.favoritos.store', ['tienda' => 'alfa']));

        // Guardar sin cuenta pide ingresar.
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])
            ->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'alfa']));

        $this->get($ingresar)->assertOk();
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => 'alfa']), ['email' => 'ana@correo.test', 'password' => UserFactory::CONTRASENA])
            ->assertRedirect(route('vitrina.producto', ['tienda' => 'alfa', 'producto' => $producto->slug]));
    }

    public function test_volver_a_un_producto_que_no_existe_lleva_a_la_cuenta(): void
    {
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->crearProductoSimple($this->beta, 'Solo en Beta');

        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'alfa', 'volver' => 'producto', 'producto' => 'solo-en-beta']))->assertOk();
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => 'alfa']), ['email' => 'ana@correo.test', 'password' => UserFactory::CONTRASENA])
            ->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'alfa']));
    }

    public function test_la_lista_solo_muestra_lo_que_sigue_a_la_venta(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de Huehuetenango');
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])->assertRedirect();

        $this->enTienda($this->alfa, fn () => app(ServicioProductos::class)->despublicar($producto));

        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'alfa']))->assertOk()
            ->assertDontSee('Café de Huehuetenango')
            ->assertSee('Todavía no tiene favoritos');
    }
}
