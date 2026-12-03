<?php

namespace Tests\Feature\Vitrina;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Ubicación por mapa (pedido del usuario, 02/12/2026): el dueño marca dónde
 * está su tienda y la vitrina la muestra; el comprador marca dónde le
 * entregan, en su dirección guardada o al comprar, y el pedido la conserva.
 * Solo coordenadas dentro de Guatemala, y las dos o ninguna.
 */
class UbicacionMapaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'armeria-xela']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
    }

    private function datosTienda(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Armería Xela', 'regimen_fiscal' => 'general',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id, 'direccion' => '6a. avenida 1-20',
        ];
    }

    public function test_el_dueno_marca_su_tienda_en_el_mapa_y_la_vitrina_la_muestra(): void
    {
        $dueno = $this->duenoDe($this->tienda);

        $this->actingAs($dueno)->get(route('panel.tienda.edit'))->assertOk()->assertSee('data-mapa-elegir', false);

        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda(['latitud' => '14.634915', 'longitud' => '-90.506882']))
            ->assertSessionHasNoErrors();
        $this->tienda->refresh();
        $this->assertSame('14.634915', $this->tienda->latitud);
        $this->assertSame('-90.506882', $this->tienda->longitud);
        $this->assertNull($this->otra->refresh()->latitud);

        // El mapa va solo en «Nuestras ubicaciones», no en el pie (pedido del usuario, 03/12/2026).
        $this->get(route('vitrina.portada', ['tienda' => 'armeria-xela']))->assertOk()->assertDontSee('data-mapa-ver', false);
        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertOk()
            ->assertSee('data-mapa-varios', false)
            ->assertSee('destination=14.634915,-90.506882', false);
        $this->get(route('vitrina.ubicaciones', ['tienda' => 'otra']))->assertNotFound();

        // Quitarla deja la tienda sin mapa.
        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda(['latitud' => '', 'longitud' => '']))->assertSessionHasNoErrors();
        $this->assertNull($this->tienda->refresh()->latitud);
    }

    public function test_solo_se_aceptan_coordenadas_de_guatemala_y_las_dos_juntas(): void
    {
        $dueno = $this->duenoDe($this->tienda);

        // Ciudad de México y un punto en el mar.
        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda(['latitud' => '19.432608', 'longitud' => '-99.133209']))
            ->assertSessionHasErrors(['latitud', 'longitud']);
        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda(['latitud' => '14.634915']))
            ->assertSessionHasErrors('longitud');
        $this->actingAs($dueno)->put(route('panel.tienda.update'), $this->datosTienda(['latitud' => '14,6', 'longitud' => 'abc']))
            ->assertSessionHasErrors(['latitud', 'longitud']);

        $this->assertNull($this->tienda->refresh()->latitud);
    }

    public function test_el_comprador_marca_su_direccion_y_el_pedido_la_conserva(): void
    {
        $this->crearTarifa($this->tienda, $this->guatemala, null, '25.00');
        $cliente = $this->compradorCon($this->tienda, 'ana@correo.test');

        // En su perfil.
        $this->actingAs($cliente, 'cliente')->post(route('vitrina.cuenta.direcciones.store', ['tienda' => 'armeria-xela']), [
            'nombre_contacto' => 'Ana López', 'telefono' => '55551234',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
            'direccion' => '3a. calle 4-15 zona 10', 'latitud' => '14.600112', 'longitud' => '-90.512345',
        ])->assertSessionHasNoErrors();
        $direccion = $this->enTienda($this->tienda, fn () => DireccionCliente::sole());
        $this->assertSame('14.600112', $direccion->latitud);

        // El checkout trae el punto de su dirección principal.
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($this->crearProductoSimple($this->tienda, 'Funda', '150.00', 10)));
        $this->verCheckout($this->tienda, $token)->assertOk()
            ->assertSee('data-mapa-elegir', false)
            ->assertSee('value="14.600112"', false);

        // Al comprar marca otro punto: el pedido guarda ese.
        $this->pagar($this->tienda, $token, $this->datosCheckout(['latitud' => '14.601000', 'longitud' => '-90.513000']))->assertRedirect();
        $pedido = $this->pedidosDe($this->tienda)->sole();
        $this->assertSame('14.601000', $pedido->latitud_entrega);
        $this->assertSame('-90.513000', $pedido->longitud_entrega);

        // La tienda lo ve en el pedido, con el enlace al mapa.
        $this->actingAs($this->duenoDe($this->tienda), 'web')->get(route('panel.pedidos.show', $pedido))->assertOk()
            ->assertSee('openstreetmap.org/?mlat=14.601000', false);
    }

    public function test_al_retirar_en_tienda_no_se_guarda_punto_de_entrega(): void
    {
        $punto = $this->crearPuntoRetiro($this->tienda);
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($this->crearProductoSimple($this->tienda, 'Funda', '150.00', 10)));

        $this->pagar($this->tienda, $token, $this->datosCheckout([
            'metodo_entrega' => 'retiro', 'punto_retiro_id' => $punto->id, 'latitud' => '14.601000', 'longitud' => '-90.513000',
        ]))->assertRedirect();

        $this->assertNull($this->pedidosDe($this->tienda)->sole()->latitud_entrega);
        $this->assertSame(0, $this->enTienda($this->otra, fn () => Cliente::count()));
    }

    public function test_las_cabeceras_permiten_el_mapa_y_la_ubicacion_solo_de_este_sitio(): void
    {
        $respuesta = $this->get(route('vitrina.portada', ['tienda' => 'armeria-xela']))->assertOk();

        $this->assertStringContainsString('https://tile.openstreetmap.org', $respuesta->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('geolocation=(self)', $respuesta->headers->get('Permissions-Policy'));
    }
}
