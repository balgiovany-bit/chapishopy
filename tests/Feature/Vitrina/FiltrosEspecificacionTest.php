<?php

namespace Tests\Feature\Vitrina;

use App\Enums\RubroTienda;
use App\Models\CampoProducto;
use App\Models\Categoria;
use App\Models\Tienda;
use App\Servicios\Catalogo\ServicioCamposProducto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Filtros por especificación en la página de categoría (idea 3 del editor,
 * 04/12/2026): «Marca del vehículo: Toyota». Salen de los datos de producto
 * que la tienda llenó. Un dato que distingue a cada producto (el número de
 * parte) no sirve de filtro y no aparece. Lo que llega por la dirección se
 * compara con la lista de valores posibles: un valor inventado no filtra
 * nada ni rompe la página.
 */
class FiltrosEspecificacionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Categoria $repuestos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'repuestos-xela', 'rubro' => RubroTienda::Repuestos]);
        $this->enTienda($this->tienda, fn () => app(ServicioCamposProducto::class)->asegurarBasicos($this->tienda));
        $this->repuestos = $this->crearCategoria($this->tienda, 'Motor');

        $this->repuesto('Bomba de agua Hilux', 'Toyota', 'Nuevo', 'BA-100');
        $this->repuesto('Filtro de aceite Corolla', 'Toyota', 'Usado', 'FA-200');
        $this->repuesto('Radiador Frontier', 'Nissan', 'Nuevo', 'RA-300');
    }

    private function campo(Tienda $tienda, string $nombre): CampoProducto
    {
        return $this->enTienda($tienda, fn () => CampoProducto::where('nombre', $nombre)->sole());
    }

    private function repuesto(string $nombre, string $marca, string $estado, string $parte, ?Tienda $tienda = null, ?Categoria $categoria = null): void
    {
        $tienda ??= $this->tienda;
        $this->crearProductoSimple($tienda, $nombre, '250.00', 4, $categoria ?? $this->repuestos, datos: ['especificaciones' => [
            $this->campo($tienda, 'Marca del vehículo')->id => $marca,
            $this->campo($tienda, 'Estado')->id => $estado,
            $this->campo($tienda, 'Número de parte')->id => $parte,
        ]]);
    }

    private function url(array $filtros = []): string
    {
        return route('vitrina.categoria', ['tienda' => 'repuestos-xela', 'categoria' => $this->repuestos->slug] + ($filtros === [] ? [] : ['f' => $filtros]));
    }

    public function test_la_categoria_ofrece_los_filtros_que_tienen_sentido(): void
    {
        $this->get($this->url())->assertOk()
            ->assertSee('data-filtros-especificacion', false)
            ->assertSeeInOrder(['Marca del vehículo', 'Nissan', 'Toyota'])
            ->assertSee('Estado')
            ->assertDontSee('BA-100')
            ->assertSee('3 productos');
    }

    public function test_filtrar_por_uno_y_por_dos_valores(): void
    {
        $marca = $this->campo($this->tienda, 'Marca del vehículo')->id;
        $estado = $this->campo($this->tienda, 'Estado')->id;

        $this->get($this->url([$marca => 'Toyota']))->assertOk()
            ->assertSee('Bomba de agua Hilux')->assertSee('Filtro de aceite Corolla')->assertDontSee('Radiador Frontier')
            ->assertSee('2 productos')
            ->assertSee('Quitar filtros');

        $this->get($this->url([$marca => 'Toyota', $estado => 'Nuevo']))->assertOk()
            ->assertSee('Bomba de agua Hilux')->assertDontSee('Filtro de aceite Corolla')->assertDontSee('Radiador Frontier');
    }

    public function test_un_valor_o_un_campo_inventado_no_filtra_ni_rompe(): void
    {
        $marca = $this->campo($this->tienda, 'Marca del vehículo')->id;

        $this->get($this->url([$marca => 'Ferrari']))->assertOk()->assertSee('3 productos');
        $this->get($this->url([999999 => 'Toyota']))->assertOk()->assertSee('3 productos');
        $this->get($this->url(['x' => ['a' => 'b']]))->assertOk()->assertSee('3 productos');
        $this->get(route('vitrina.categoria', ['tienda' => 'repuestos-xela', 'categoria' => $this->repuestos->slug, 'f' => 'Toyota']))->assertOk()->assertSee('3 productos');
    }

    public function test_los_filtros_de_otra_tienda_no_se_mezclan(): void
    {
        $otra = $this->crearTiendaPublica(['slug' => 'otra', 'rubro' => RubroTienda::Repuestos]);
        $this->enTienda($otra, fn () => app(ServicioCamposProducto::class)->asegurarBasicos($otra));
        $motor = $this->crearCategoria($otra, 'Motor');
        $this->repuesto('Pistón Mazda', 'Mazda', 'Nuevo', 'PI-1', $otra, $motor);
        $this->repuesto('Biela Mazda', 'Mazda', 'Usado', 'BI-2', $otra, $motor);

        $this->get($this->url())->assertOk()->assertDontSee('Mazda');

        // El campo de la otra tienda, usado en esta, se ignora.
        $ajeno = $this->campo($otra, 'Marca del vehículo')->id;
        $this->get($this->url([$ajeno => 'Mazda']))->assertOk()->assertSee('3 productos');
    }

    public function test_sin_datos_de_producto_no_hay_barra_de_filtros(): void
    {
        $ropa = $this->crearTiendaPublica(['slug' => 'ropa']);
        $camisas = $this->crearCategoria($ropa, 'Camisas');
        $this->crearProductoSimple($ropa, 'Camisa típica', '150.00', 3, $camisas);

        $this->get(route('vitrina.categoria', ['tienda' => 'ropa', 'categoria' => $camisas->slug]))->assertOk()
            ->assertDontSee('data-filtros-especificacion', false);
    }
}
