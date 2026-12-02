<?php

namespace Tests\Feature\Vitrina;

use App\Models\Producto;
use App\Models\PuntoRetiro;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Productos «solo vitrina» (decisión del usuario, 02/12/2026): armas y
 * municiones se muestran con su precio y dónde conseguirlas, pero no se
 * compran ni se apartan en línea, y no se publica cuántas hay. Los
 * accesorios de la misma tienda se compran como siempre.
 */
class SoloVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    private Producto $pistola;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'armeria', 'rubro' => 'armeria', 'telefono' => '22334455']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->pistola = $this->crearProductoSimple($this->tienda, 'Pistola 9 mm', '6850.00', 5, datos: ['solo_vitrina' => true]);
        $sucursal = $this->crearPuntoRetiro($this->tienda, 'Sala de ventas zona 1');
        $this->enTienda($this->tienda, fn () => $sucursal->forceFill(['latitud' => '14.634915', 'longitud' => '-90.506882'])->save());
        $this->crearPuntoRetiro($this->otra, 'Sucursal ajena');
    }

    private function ruta(string $nombre, array $parametros = []): string
    {
        return route($nombre, ['tienda' => 'armeria'] + $parametros);
    }

    public function test_la_ficha_muestra_precio_y_donde_conseguirlo_pero_no_vende_ni_dice_cuantas_hay(): void
    {
        $respuesta = $this->get($this->ruta('vitrina.producto', ['producto' => $this->pistola->slug]))->assertOk()
            ->assertSee('Solo en vitrina')
            ->assertSee('Q6,850.00')
            ->assertSee('Consulte existencias en la tienda')
            ->assertSee('licencia vigente de la DIGECAM')
            ->assertSee('Dónde conseguirlo')
            ->assertSee('Sala de ventas zona 1')
            ->assertSee('data-mapa-ver', false)
            ->assertSee('wa.me', false)
            ->assertDontSee('Sucursal ajena')
            ->assertDontSee('Agregar al carrito')
            ->assertDontSee('5 disponibles')
            ->assertDontSee('name="cantidad"', false);

        // Ni siquiera en los datos del selector viaja el stock.
        $variante = $respuesta->viewData('selector')['variantes'][0];
        $this->assertNull($variante['disponibles']);
        $this->assertNull($variante['quedan']);
    }

    public function test_no_entra_al_carrito_ni_se_compra(): void
    {
        $this->post($this->ruta('vitrina.carrito.agregar'), ['variante_id' => $this->varianteDe($this->pistola)->id, 'cantidad' => 1])
            ->assertSessionHasErrors('variante_id');

        // Un accesorio que pasa a «solo vitrina» con el carrito ya lleno tampoco se cobra.
        $funda = $this->crearProductoSimple($this->tienda, 'Funda', '350.00', 10);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '25.00');
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($funda));
        $this->enTienda($this->tienda, fn () => $funda->forceFill(['solo_vitrina' => true])->save());

        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.carrito.show'))->assertOk()
            ->assertSee('Ahora solo está en vitrina');
        $this->pagar($this->tienda, $token, $this->datosCheckout())->assertSessionHasErrors();
        $this->assertCount(0, $this->pedidosDe($this->tienda));
    }

    public function test_los_accesorios_de_la_misma_tienda_se_compran_como_siempre(): void
    {
        $funda = $this->crearProductoSimple($this->tienda, 'Funda', '350.00', 10);

        $this->get($this->ruta('vitrina.producto', ['producto' => $funda->slug]))->assertOk()
            ->assertSee('Agregar al carrito')
            ->assertSee('10 disponibles')
            ->assertDontSee('Solo en vitrina');
        $this->llenarCarrito($this->tienda, $this->varianteDe($funda));
    }

    public function test_la_tarjeta_avisa_que_se_compra_en_la_tienda(): void
    {
        $this->get($this->ruta('vitrina.catalogo'))->assertOk()->assertSee('Se compra en tienda');
    }

    public function test_el_dueno_marca_un_producto_como_solo_vitrina(): void
    {
        $revolver = $this->crearProductoSimple($this->tienda, 'Revólver .38', '5200.00', 3);
        $dueno = $this->duenoDe($this->tienda);

        $this->actingAs($dueno, 'web')->get(route('panel.productos.edit', $revolver))->assertOk()->assertSee('Solo vitrina');
        $this->actingAs($dueno, 'web')->put(route('panel.productos.update', $revolver), [
            'nombre' => 'Revólver .38', 'solo_vitrina' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($revolver->refresh()->solo_vitrina);
    }

    public function test_la_sucursal_se_marca_en_el_mapa_solo_en_esta_tienda(): void
    {
        $dueno = $this->duenoDe($this->tienda);
        $punto = $this->enTienda($this->tienda, fn () => PuntoRetiro::where('nombre', 'Sala de ventas zona 1')->sole());

        $this->actingAs($dueno, 'web')->get(route('panel.puntos-retiro.edit', $punto))->assertOk()->assertSee('data-mapa-elegir', false);
        $this->actingAs($dueno, 'web')->put(route('panel.puntos-retiro.update', $punto), [
            'nombre' => 'Sala de ventas zona 1', 'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
            'direccion' => '6a. avenida 1-20', 'activo' => '1', 'latitud' => '14.640000', 'longitud' => '-90.510000',
        ])->assertSessionHasNoErrors();

        $this->assertSame('14.640000', $punto->refresh()->latitud);

        $ajena = $this->enTienda($this->otra, fn () => PuntoRetiro::sole());
        $this->actingAs($dueno, 'web')->get(route('panel.puntos-retiro.edit', $ajena))->assertForbidden();
    }
}
