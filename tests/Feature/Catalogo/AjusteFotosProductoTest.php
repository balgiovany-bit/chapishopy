<?php

namespace Tests\Feature\Catalogo;

use App\Enums\PlantillaVitrina;
use App\Models\Producto;
use App\Models\TiendaApariencia;
use App\Models\User;
use App\Servicios\Catalogo\ServicioProductos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El editor de fotos (recorte, zoom y giro) corre en el navegador; aquí se
 * comprueba que la pantalla lo trae y que propone la forma que usa la vitrina
 * de esa tienda, no la de otra.
 */
class AjusteFotosProductoTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function producto(User $dueno, PlantillaVitrina $plantilla): Producto
    {
        return $this->enTienda($dueno->tienda, function () use ($dueno, $plantilla) {
            TiendaApariencia::firstOrCreate([])->fill(['plantilla' => $plantilla])->save();

            return app(ServicioProductos::class)->crear([
                'nombre' => 'Huipil', 'tiene_opciones' => false, 'sku' => null, 'precio' => '350.00', 'stock' => 1,
            ], $dueno);
        });
    }

    public function test_la_pantalla_del_producto_trae_el_editor_de_fotos(): void
    {
        $dueno = $this->crearDueno();
        $producto = $this->producto($dueno, PlantillaVitrina::Clasica);

        $this->actingAs($dueno, 'web')->get(route('panel.productos.edit', $producto))
            ->assertOk()
            ->assertSee('data-ajuste-fotos', false)
            ->assertSee('data-editor-foto', false)
            ->assertSee('Ajustar foto');
    }

    public function test_propone_la_forma_de_foto_de_la_vitrina_de_cada_tienda(): void
    {
        $clasica = $this->crearDueno();
        $moderna = $this->crearDueno();
        $productoClasica = $this->producto($clasica, PlantillaVitrina::Clasica);
        $productoModerna = $this->producto($moderna, PlantillaVitrina::Moderna);

        $this->actingAs($clasica, 'web')->get(route('panel.productos.edit', $productoClasica))
            ->assertSee('data-forma="cuadrada"', false);

        $this->actingAs($moderna, 'web')->get(route('panel.productos.edit', $productoModerna))
            ->assertSee('data-forma="vertical"', false);
    }
}
