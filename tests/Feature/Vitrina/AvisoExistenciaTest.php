<?php

namespace Tests\Feature\Vitrina;

use App\Mail\ProductoDisponible;
use App\Models\AvisoExistencia;
use App\Models\Cliente;
use App\Models\Favorito;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioInventario;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * «Avísame cuando haya» (05/12/2026, tabla avisos_existencia aprobada por el
 * usuario): el comprador con cuenta pide aviso de una variante agotada y le
 * llega un correo, una sola vez, cuando la tienda la repone. Cada aviso es de
 * una tienda y de un comprador: el ámbito de tienda aísla las tiendas y la
 * policy aísla a los compradores.
 */
class AvisoExistenciaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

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

    private function pedirAviso(string $slug, Variante $variante)
    {
        return $this->post(route('vitrina.avisos-existencia.store', ['tienda' => $slug]), ['variante_id' => $variante->id]);
    }

    private function avisos(Tienda $tienda): int
    {
        return $this->enTienda($tienda, fn () => AvisoExistencia::count());
    }

    private function reponer(Tienda $tienda, Variante $variante, int $cantidad = 5): void
    {
        $this->enTienda($tienda, fn () => app(ServicioInventario::class)->entrada($variante, $cantidad, $this->duenoDe($tienda), 'Llegó mercadería'));
    }

    private function ficha(string $slug, Producto $producto): string
    {
        return route('vitrina.producto', ['tienda' => $slug, 'producto' => $producto->slug]);
    }

    public function test_el_comprador_pide_aviso_de_un_producto_agotado_y_lo_ve_en_su_cuenta(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café molido', stock: 0);
        $variante = $this->varianteDe($producto);
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');

        $this->get($this->ficha('alfa', $producto))->assertOk()->assertSee('Avísame cuando haya');

        $this->pedirAviso('alfa', $variante)->assertRedirect()->assertSessionHas('exito');
        // Pedirlo dos veces no duplica: la llave única lo garantiza.
        $this->pedirAviso('alfa', $variante)->assertRedirect();
        $this->assertSame(1, $this->avisos($this->alfa));

        $this->get($this->ficha('alfa', $producto))->assertOk()->assertSee('Le avisaremos por correo');
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'alfa']))->assertOk()
            ->assertSee('Avísame cuando haya')
            ->assertSee('Café molido');
    }

    public function test_no_se_pide_aviso_de_lo_que_hay_ni_de_otra_tienda_ni_de_lo_oculto(): void
    {
        $conStock = $this->varianteDe($this->crearProductoSimple($this->alfa, 'Con existencias', stock: 4));
        $deBeta = $this->varianteDe($this->crearProductoSimple($this->beta, 'De Beta', stock: 0));
        $oculto = $this->varianteDe($this->crearProductoSimple($this->alfa, 'Borrador', stock: 0, publicar: false));
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');

        $this->pedirAviso('alfa', $conStock)->assertSessionHasErrorsIn('aviso', 'variante_id');
        $this->pedirAviso('alfa', $deBeta)->assertNotFound();
        $this->pedirAviso('alfa', $oculto)->assertNotFound();
        $this->post(route('vitrina.avisos-existencia.store', ['tienda' => 'alfa']), ['variante_id' => 'x'])->assertSessionHasErrorsIn('aviso', 'variante_id');

        $this->assertSame(0, $this->avisos($this->alfa));
        $this->assertSame(0, $this->avisos($this->beta));
    }

    public function test_al_reponer_llega_un_correo_una_sola_vez_y_solo_de_esa_tienda(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café molido', stock: 0);
        $variante = $this->varianteDe($producto);
        $enBeta = $this->varianteDe($this->crearProductoSimple($this->beta, 'Chocolate de Beta', stock: 0));
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->crearCliente($this->beta, 'luis@correo.test');

        $this->ingresar('alfa', 'ana@correo.test');
        $this->pedirAviso('alfa', $variante)->assertRedirect();
        $this->salir('alfa');
        $this->ingresar('beta', 'luis@correo.test');
        $this->pedirAviso('beta', $enBeta)->assertRedirect();
        $this->salir('beta');

        // Sin reponer no sale nada.
        $this->artisan('inventario:avisar-existencias')->assertSuccessful();
        Mail::assertNothingSent();

        $this->reponer($this->alfa, $variante);
        $this->artisan('inventario:avisar-existencias')->assertSuccessful();
        $this->artisan('inventario:avisar-existencias')->assertSuccessful();

        Mail::assertSent(ProductoDisponible::class, 1);
        Mail::assertSent(ProductoDisponible::class, fn (ProductoDisponible $correo) => $correo->hasTo('ana@correo.test')
            && str_contains($correo->render(), 'Café molido')
            && str_contains($correo->render(), $this->ficha('alfa', $producto)));
        Mail::assertNotSent(ProductoDisponible::class, fn (ProductoDisponible $correo) => $correo->hasTo('luis@correo.test'));

        $this->enTienda($this->alfa, fn () => $this->assertNotNull(AvisoExistencia::firstOrFail()->avisado_at));
        $this->enTienda($this->beta, fn () => $this->assertNull(AvisoExistencia::firstOrFail()->avisado_at));
    }

    public function test_si_se_agota_otra_vez_se_puede_volver_a_pedir(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café molido', stock: 0);
        $variante = $this->varianteDe($producto);
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');
        $this->pedirAviso('alfa', $variante)->assertRedirect();

        $this->reponer($this->alfa, $variante, 1);
        $this->artisan('inventario:avisar-existencias')->assertSuccessful();
        $this->enTienda($this->alfa, fn () => app(ServicioInventario::class)->ajustarA($variante->fresh(), 0, $this->duenoDe($this->alfa), 'Se vendió en tienda'));

        $this->pedirAviso('alfa', $variante)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $this->avisos($this->alfa));
        $this->enTienda($this->alfa, fn () => $this->assertNull(AvisoExistencia::firstOrFail()->avisado_at));

        $this->reponer($this->alfa, $variante, 2);
        $this->artisan('inventario:avisar-existencias')->assertSuccessful();
        Mail::assertSent(ProductoDisponible::class, 2);
    }

    public function test_un_comprador_no_cancela_el_aviso_de_otro_ni_de_otra_tienda(): void
    {
        $variante = $this->varianteDe($this->crearProductoSimple($this->alfa, 'Café molido', stock: 0));
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->crearCliente($this->alfa, 'luis@correo.test');
        $this->crearCliente($this->beta, 'ana@correo.test');

        $this->ingresar('alfa', 'ana@correo.test');
        $this->pedirAviso('alfa', $variante)->assertRedirect();
        $aviso = $this->enTienda($this->alfa, fn () => AvisoExistencia::firstOrFail());
        $this->salir('alfa');

        // Otro comprador de la misma tienda: lo frena la policy.
        $this->ingresar('alfa', 'luis@correo.test');
        $this->delete(route('vitrina.avisos-existencia.destroy', ['tienda' => 'alfa', 'aviso' => $aviso->id]))->assertForbidden();
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'alfa']))->assertOk()->assertDontSee('Café molido');
        $this->salir('alfa');

        // La cuenta con el mismo correo en otra tienda: lo frena el ámbito de tienda.
        $this->ingresar('beta', 'ana@correo.test');
        $this->delete(route('vitrina.avisos-existencia.destroy', ['tienda' => 'beta', 'aviso' => $aviso->id]))->assertNotFound();
        $this->salir('beta');
        $this->assertSame(1, $this->avisos($this->alfa));

        // La dueña sí lo cancela.
        $this->ingresar('alfa', 'ana@correo.test');
        $this->delete(route('vitrina.avisos-existencia.destroy', ['tienda' => 'alfa', 'aviso' => $aviso->id]))->assertRedirect();
        $this->assertSame(0, $this->avisos($this->alfa));
    }

    public function test_el_visitante_ingresa_para_que_le_avisen(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café molido', stock: 0);

        $this->get($this->ficha('alfa', $producto))->assertOk()
            ->assertSee('Avísame cuando haya')
            ->assertSee(route('vitrina.cuenta.ingresar', ['tienda' => 'alfa', 'volver' => 'producto', 'producto' => $producto->slug]))
            ->assertDontSee(route('vitrina.avisos-existencia.store', ['tienda' => 'alfa']));

        $this->pedirAviso('alfa', $this->varianteDe($producto))->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'alfa']));
        $this->assertSame(0, $this->avisos($this->alfa));
    }

    public function test_cerrar_la_cuenta_borra_sus_favoritos_y_sus_avisos(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café molido', stock: 0);
        $this->crearCliente($this->alfa, 'ana@correo.test');
        $this->ingresar('alfa', 'ana@correo.test');
        $this->pedirAviso('alfa', $this->varianteDe($producto))->assertRedirect();
        $this->post(route('vitrina.favoritos.store', ['tienda' => 'alfa']), ['producto_id' => $producto->id])->assertRedirect();

        $this->delete(route('vitrina.cuenta.cerrar', ['tienda' => 'alfa']), ['confirmacion' => 'ana@correo.test'])->assertRedirect();

        $this->assertSame(0, $this->avisos($this->alfa));
        $this->assertSame(0, $this->enTienda($this->alfa, fn () => Favorito::count()));
    }
}
