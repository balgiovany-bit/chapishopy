<?php

namespace Tests\Feature\Catalogo;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Pedido del usuario (03/12/2026): las armas y municiones nunca se compran en
 * línea, aunque al dueño se le olvide marcar un producto. La categoría se
 * marca «Solo vitrina» una vez y todo lo que está en ella o en sus
 * subcategorías queda solo en vitrina sin poder desmarcarse. Y el pedido lo
 * vuelve a revisar: es lo último antes del cobro y de la factura.
 */
class CategoriaSoloVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    private Categoria $armas;

    private Categoria $pistolas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'armeria', 'rubro' => 'armeria']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->armas = $this->crearCategoria($this->tienda, 'Armas');
        $this->pistolas = $this->crearCategoria($this->tienda, 'Pistolas', ['parent_id' => $this->armas->id]);
    }

    private function marcar(Categoria $categoria, bool $solo = true): void
    {
        $this->actingAs($this->duenoDe($this->tienda))->put(route('panel.categorias.update', $categoria), [
            'nombre' => $categoria->nombre, 'parent_id' => $categoria->parent_id, 'activa' => '1', 'solo_vitrina' => $solo ? '1' : '0',
        ])->assertSessionHasNoErrors();
    }

    private function soloVitrina(Producto $producto): bool
    {
        return $this->enTienda($this->tienda, fn () => Producto::find($producto->id)->solo_vitrina);
    }

    public function test_marcar_la_categoria_deja_en_vitrina_todo_lo_que_tiene_y_sus_subcategorias(): void
    {
        $escopeta = $this->crearProductoSimple($this->tienda, 'Escopeta calibre 12', categoria: $this->armas);
        $glock = $this->crearProductoSimple($this->tienda, 'Pistola 9 mm', categoria: $this->pistolas);
        $funda = $this->crearProductoSimple($this->tienda, 'Funda', categoria: $this->crearCategoria($this->tienda, 'Fundas'));
        $ajena = $this->crearProductoSimple($this->otra, 'Pistola 9 mm', categoria: $this->crearCategoria($this->otra, 'Armas'));

        $this->marcar($this->armas);

        $this->assertTrue($this->enTienda($this->tienda, fn () => Categoria::find($this->armas->id)->solo_vitrina));
        $this->assertTrue($this->soloVitrina($escopeta));
        $this->assertTrue($this->soloVitrina($glock), 'La subcategoría hereda la regla.');
        $this->assertFalse($this->soloVitrina($funda));
        $this->assertFalse($this->enTienda($this->otra, fn () => Producto::find($ajena->id)->solo_vitrina), 'La otra tienda no se toca.');
    }

    public function test_un_producto_nuevo_o_movido_a_la_categoria_queda_en_vitrina_y_no_se_desmarca(): void
    {
        $this->marcar($this->armas);
        $dueno = $this->duenoDe($this->tienda);

        // Creado sin marcar la casilla, en una subcategoría.
        $revolver = $this->crearProductoSimple($this->tienda, 'Revólver .38', categoria: $this->pistolas, datos: ['solo_vitrina' => false]);
        $this->assertTrue($this->soloVitrina($revolver));

        // El dueño intenta desmarcarlo: sigue en vitrina, y la pantalla dice por qué.
        $this->actingAs($dueno)->put(route('panel.productos.update', $revolver), [
            'nombre' => 'Revólver .38', 'categoria_id' => $this->pistolas->id, 'solo_vitrina' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($this->soloVitrina($revolver));
        $this->actingAs($dueno)->get(route('panel.productos.edit', $revolver))->assertOk()->assertSee('Lo exige su categoría');

        // Un producto que se mueve a la categoría también queda.
        $municion = $this->crearProductoSimple($this->tienda, 'Munición 9 mm', categoria: $this->crearCategoria($this->tienda, 'Varios'));
        $this->actingAs($dueno)->put(route('panel.productos.update', $municion), [
            'nombre' => 'Munición 9 mm', 'categoria_id' => $this->armas->id, 'solo_vitrina' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($this->soloVitrina($municion));
    }

    public function test_una_subcategoria_que_entra_a_la_categoria_marcada_arrastra_sus_productos(): void
    {
        $this->marcar($this->armas);
        $rifles = $this->crearCategoria($this->tienda, 'Rifles');
        $rifle = $this->crearProductoSimple($this->tienda, 'Rifle .22', categoria: $rifles);
        $this->assertFalse($this->soloVitrina($rifle));

        $this->actingAs($this->duenoDe($this->tienda))->put(route('panel.categorias.update', $rifles), [
            'nombre' => 'Rifles', 'parent_id' => $this->armas->id, 'activa' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->soloVitrina($rifle));
    }

    public function test_el_pedido_se_rechaza_si_la_categoria_lo_exige_aunque_el_producto_diga_otra_cosa(): void
    {
        // Un producto que quedó desmarcado por cualquier vía (datos viejos, un error futuro).
        $pistola = $this->crearProductoSimple($this->tienda, 'Pistola 9 mm', '6850.00', 5, categoria: $this->pistolas);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '25.00');
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($pistola));
        $this->enTienda($this->tienda, fn () => Categoria::find($this->armas->id)->forceFill(['solo_vitrina' => true])->save());
        $this->assertFalse($this->soloVitrina($pistola));

        $this->pagar($this->tienda, $token, $this->datosCheckout())->assertSessionHasErrors();
        $this->assertCount(0, $this->pedidosDe($this->tienda));
        $this->post(route('vitrina.carrito.agregar', ['tienda' => 'armeria']), ['variante_id' => $this->varianteDe($pistola)->id, 'cantidad' => 1])
            ->assertSessionHasErrors('variante_id');
    }

    public function test_desmarcar_la_categoria_no_libera_los_productos_de_golpe(): void
    {
        $pistola = $this->crearProductoSimple($this->tienda, 'Pistola 9 mm', categoria: $this->pistolas);
        $this->marcar($this->armas);
        $this->marcar($this->armas, false);

        // Volver a venderlos en línea es una decisión producto por producto.
        $this->assertTrue($this->soloVitrina($pistola));
        $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.categorias.index'))->assertOk()->assertDontSee('Solo vitrina ·');
    }

    public function test_la_pantalla_de_categorias_ofrece_la_casilla_y_marca_las_que_la_tienen(): void
    {
        $dueno = $this->duenoDe($this->tienda);
        $this->actingAs($dueno)->get(route('panel.categorias.edit', $this->armas))->assertOk()->assertSee('name="solo_vitrina"', false);

        $this->marcar($this->armas);

        $this->actingAs($dueno)->get(route('panel.categorias.index'))->assertOk()->assertSee('Solo vitrina ·');
    }
}
