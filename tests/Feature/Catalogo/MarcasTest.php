<?php

namespace Tests\Feature\Catalogo;

use App\Models\Marca;
use App\Models\Producto;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Marcas del catálogo: cada tienda tiene las suyas (trait de ámbito y policy),
 * el producto elige una y la vitrina muestra la marca y sus productos. Una
 * marca de otra tienda no se puede usar, ver ni editar.
 */
class MarcasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function crearMarca(Tienda $tienda, string $nombre): Marca
    {
        $this->actingAs($this->duenoDe($tienda))->post(route('panel.marcas.store'), ['nombre' => $nombre])->assertSessionHasNoErrors();

        return $this->enTienda($tienda, fn () => Marca::where('nombre', $nombre)->sole());
    }

    private function producto(Tienda $tienda, int $id): Producto
    {
        return $this->enTienda($tienda, fn () => Producto::findOrFail($id));
    }

    public function test_el_dueno_crea_una_marca_la_asigna_y_la_vitrina_la_muestra(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $marca = $this->crearMarca($tienda, 'Finca El Pilar');
        $this->assertSame('finca-el-pilar', $marca->slug);

        $producto = $this->crearProductoSimple($tienda, 'Café molido', datos: ['marca_id' => $marca->id]);
        $this->assertSame($marca->id, $this->producto($tienda, $producto->id)->marca_id);
        $this->crearProductoSimple($tienda, 'Taza de barro');

        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $producto->slug]))->assertOk()
            ->assertSee('Finca El Pilar')
            ->assertSee(route('vitrina.marca', ['tienda' => 'cafe-antigua', 'marca' => 'finca-el-pilar']), false);

        $this->get(route('vitrina.marca', ['tienda' => 'cafe-antigua', 'marca' => 'finca-el-pilar']))->assertOk()
            ->assertSee('Café molido')
            ->assertDontSee('Taza de barro');
    }

    public function test_se_cambia_la_marca_desde_la_edicion_del_producto(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $marca = $this->crearMarca($tienda, 'Finca El Pilar');
        $producto = $this->crearProductoSimple($tienda, 'Café molido');

        $this->put(route('panel.productos.update', $producto), [
            'nombre' => 'Café molido', 'marca_id' => $marca->id, 'categoria_id' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($marca->id, $this->producto($tienda, $producto->id)->marca_id);
    }

    public function test_una_marca_de_otra_tienda_no_se_usa_ni_se_ve_ni_se_edita(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $ajena = $this->crearMarca($cafe, 'Finca El Pilar');
        $producto = $this->crearProductoSimple($otra, 'Camisa');

        $this->actingAs($this->duenoDe($otra));
        $this->put(route('panel.productos.update', $producto), ['nombre' => 'Camisa', 'marca_id' => $ajena->id])->assertSessionHasErrors('marca_id');
        $this->post(route('panel.productos.store'), ['nombre' => 'Otra camisa', 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => '1', 'marca_id' => $ajena->id])
            ->assertSessionHasErrors('marca_id');
        $this->get(route('panel.marcas.edit', $ajena))->assertForbidden();
        $this->put(route('panel.marcas.update', $ajena), ['nombre' => 'Robada'])->assertForbidden();
        $this->delete(route('panel.marcas.destroy', $ajena))->assertForbidden();
        $this->get(route('panel.marcas.index'))->assertOk()->assertDontSee('Finca El Pilar');

        $this->get(route('vitrina.marca', ['tienda' => 'otra', 'marca' => 'finca-el-pilar']))->assertNotFound();
        $this->assertSame('Finca El Pilar', $this->enTienda($cafe, fn () => Marca::findOrFail($ajena->id)->nombre));
    }

    public function test_el_empleado_no_administra_marcas(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->get(route('panel.marcas.index'))->assertOk();
        $this->actingAs($empleado)->post(route('panel.marcas.store'), ['nombre' => 'Nueva'])->assertForbidden();
    }

    public function test_al_borrar_una_marca_sus_productos_quedan_sin_marca_y_el_nombre_se_puede_reusar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $marca = $this->crearMarca($tienda, 'Finca El Pilar');
        $producto = $this->crearProductoSimple($tienda, 'Café molido', datos: ['marca_id' => $marca->id]);

        $this->delete(route('panel.marcas.destroy', $marca))->assertRedirect();

        $this->assertNull($this->producto($tienda, $producto->id)->marca_id);
        $this->assertSoftDeleted('marcas', ['id' => $marca->id]);
        $this->assertSame('finca-el-pilar', $this->crearMarca($tienda, 'Finca El Pilar')->slug, 'El borrado lógico libera el enlace.');
        $this->assertSame('finca-el-pilar-2', $this->crearMarca($tienda, 'Finca  El Pilar')->slug);
    }
}
