<?php

namespace Tests\Feature\Catalogo;

use App\Enums\EstadoTienda;
use App\Enums\RubroTienda;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El catálogo se arma en orden: primero una categoría, después los productos.
 * Sin categoría, «Nuevo producto» lleva a crearla y el servidor exige una
 * categoría propia en cada producto. Las categorías de otra tienda no cuentan.
 */
class CategoriaAntesDeProductoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_sin_categoria_crear_producto_lleva_a_crear_la_categoria(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'nueva']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearCategoria($otra, 'De la otra tienda');

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.productos.create'))
            ->assertRedirect(route('panel.categorias.index'))
            ->assertSessionHas('aviso', fn (string $m) => str_contains($m, 'categoría'));

        $this->post(route('panel.productos.store'), ['nombre' => 'Café', 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => '1'])
            ->assertSessionHasErrors('categoria_id');
        $this->assertFalse($this->enTienda($tienda, fn () => Producto::exists()));
    }

    public function test_con_categoria_se_crea_el_producto_y_la_categoria_es_obligatoria(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'nueva']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $categoria = $this->crearCategoria($tienda, 'Cafés');

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.productos.create'))->assertOk();

        $this->post(route('panel.productos.store'), ['nombre' => 'Café', 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => '1'])
            ->assertSessionHasErrors('categoria_id');

        $this->post(route('panel.productos.store'), ['nombre' => 'Café', 'categoria_id' => $categoria->id, 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($this->enTienda($tienda, fn () => Producto::where('categoria_id', $categoria->id)->exists()));
    }

    public function test_en_el_tablero_las_categorias_van_antes_que_los_productos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'nueva', 'estado' => EstadoTienda::Borrador]);
        $tienda->forceFill(['rubro' => RubroTienda::Alimentos, 'nit' => 'CF', 'telefono' => '55551234', 'municipio_id' => null])->save();
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.inicio'))->assertOk()
            ->assertSeeInOrder(['data-paso="categorias"', 'data-paso="productos"'], false)
            ->assertSee('data-paso="productos" data-estado="bloqueado"', false);
    }
}
