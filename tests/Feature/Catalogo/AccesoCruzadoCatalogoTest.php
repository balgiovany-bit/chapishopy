<?php

namespace Tests\Feature\Catalogo;

use App\Enums\EventoAuditoria;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Servicios\Catalogo\ServicioProductos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Un test por recurso que intenta el acceso cruzado y espera 403 (diseño v2,
 * "Aislamiento entre tiendas"). Los recursos del catálogo son modelos con
 * ámbito: un id ajeno responde igual que uno inexistente, con 403.
 */
class AccesoCruzadoCatalogoTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function productoDe(User $dueno, string $nombre = 'Camisa típica'): Producto
    {
        return $this->enTienda($dueno->tienda, fn () => app(ServicioProductos::class)->crear([
            'nombre' => $nombre,
            'tiene_opciones' => false,
            'sku' => null,
            'precio' => '150.00',
            'stock' => 3,
        ], $dueno));
    }

    public function test_el_listado_de_productos_solo_muestra_los_propios(): void
    {
        $duenoA = $this->crearDueno();
        $duenoB = $this->crearDueno();
        $this->productoDe($duenoA, 'Huipil de Santiago Atitlán');
        $this->productoDe($duenoB, 'Café de Huehuetenango');

        $this->actingAs($duenoA)->get(route('panel.productos.index'))
            ->assertOk()
            ->assertSee('Huipil de Santiago Atitlán')
            ->assertDontSee('Café de Huehuetenango');
    }

    public function test_ver_editar_o_borrar_un_producto_ajeno_recibe_403(): void
    {
        $duenoA = $this->crearDueno();
        $productoB = $this->productoDe($this->crearDueno());

        $this->actingAs($duenoA)->get(route('panel.productos.edit', $productoB))->assertForbidden();
        $this->actingAs($duenoA)->put(route('panel.productos.update', $productoB), ['nombre' => 'Robado'])->assertForbidden();
        $this->actingAs($duenoA)->delete(route('panel.productos.destroy', $productoB))->assertForbidden();
        $this->actingAs($duenoA)->post(route('panel.productos.publicar', $productoB))->assertForbidden();

        $this->enTienda($productoB->tienda, function () use ($productoB) {
            $this->assertSame('Camisa típica', Producto::find($productoB->id)->nombre);
        });
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::AccesoDenegado)->where('actor_id', $duenoA->id)->exists());
    }

    public function test_un_id_inexistente_responde_igual_que_uno_ajeno(): void
    {
        $this->actingAs($this->crearDueno())->get(route('panel.productos.edit', 999999))->assertForbidden();
    }

    public function test_una_variante_ajena_no_se_alcanza_por_ruta_anidada(): void
    {
        $duenoA = $this->crearDueno();
        $productoA = $this->productoDe($duenoA);
        $productoB = $this->productoDe($this->crearDueno());
        $varianteB = $this->enTienda($productoB->tienda, fn () => $productoB->variantes()->first());

        $this->actingAs($duenoA)
            ->delete(route('panel.productos.variantes.destroy', [$productoA, $varianteB]))
            ->assertForbidden();
    }

    public function test_una_variante_de_otro_producto_propio_no_se_alcanza(): void
    {
        $dueno = $this->crearDueno();
        $productoA = $this->productoDe($dueno, 'Uno');
        $productoB = $this->productoDe($dueno, 'Dos');
        $varianteB = $this->enTienda($dueno->tienda, fn () => $productoB->variantes()->first());

        // scopeBindings: /productos/A/variantes/{variante de B} no existe.
        $this->actingAs($dueno)
            ->delete(route('panel.productos.variantes.destroy', [$productoA, $varianteB]))
            ->assertForbidden();
    }

    public function test_las_categorias_ajenas_no_se_editan_ni_se_asignan(): void
    {
        $duenoA = $this->crearDueno();
        $duenoB = $this->crearDueno();
        $categoriaB = $this->enTienda($duenoB->tienda, fn () => Categoria::create(['nombre' => 'Textiles', 'slug' => 'textiles']));

        $this->actingAs($duenoA)->get(route('panel.categorias.edit', $categoriaB))->assertForbidden();

        // El <select> no limita las opciones: el servidor valida que la categoría sea de la tienda.
        $this->actingAs($duenoA)->post(route('panel.productos.store'), [
            'nombre' => 'Producto con categoría ajena',
            'categoria_id' => $categoriaB->id,
            'tiene_opciones' => '0',
            'precio' => '10.00',
            'stock' => 1,
        ])->assertSessionHasErrors('categoria_id');
    }

    public function test_un_empleado_ve_el_catalogo_pero_no_lo_modifica(): void
    {
        $dueno = $this->crearDueno();
        $empleado = $this->crearEmpleado($dueno->tienda);
        $producto = $this->productoDe($dueno);

        $this->actingAs($empleado)->get(route('panel.productos.index'))->assertOk();
        $this->actingAs($empleado)->get(route('panel.productos.create'))->assertForbidden();
        $this->actingAs($empleado)->put(route('panel.productos.update', $producto), ['nombre' => 'X'])->assertForbidden();
    }
}
