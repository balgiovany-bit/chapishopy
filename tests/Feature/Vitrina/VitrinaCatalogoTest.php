<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EstadoTienda;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Catalogo\ServicioProductos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * La vitrina pública solo muestra lo publicado de la tienda de la URL: productos
 * activos, variantes activas, categorías activas y nada borrado.
 */
class VitrinaCatalogoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_dos_tiendas_muestran_cada_una_su_propio_catalogo(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'nombre' => 'Café Antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela', 'nombre' => 'Textiles de Xela']);
        $this->crearProductoSimple($cafe, 'Café de altura 1 lb');
        $this->crearProductoSimple($textiles, 'Huipil de Santiago Atitlán');

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('Café Antigua')
            ->assertSee('Café de altura 1 lb')
            ->assertDontSee('Huipil de Santiago Atitlán');

        $this->get(route('vitrina.portada', ['tienda' => 'textiles-xela']))
            ->assertOk()
            ->assertSee('Huipil de Santiago Atitlán')
            ->assertDontSee('Café de altura 1 lb');
    }

    public function test_un_producto_de_otra_tienda_no_se_alcanza_por_la_url_de_esta(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $huipil = $this->crearProductoSimple($textiles, 'Huipil');

        $this->get(route('vitrina.producto', ['tienda' => 'textiles-xela', 'producto' => $huipil->slug]))->assertOk();
        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $huipil->slug]))->assertNotFound();
    }

    public function test_solo_se_muestra_lo_publicado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $inactiva = $this->crearCategoria($tienda, 'Temporada pasada', ['activa' => false]);

        $this->crearProductoSimple($tienda, 'Visible en la vitrina');
        $borrador = $this->crearProductoSimple($tienda, 'Producto en borrador', publicar: false);
        $borrado = $this->crearProductoSimple($tienda, 'Producto borrado');
        $sinVariantes = $this->crearProductoSimple($tienda, 'Sin variantes activas');
        $enCategoriaInactiva = $this->crearProductoSimple($tienda, 'En categoría apagada', categoria: $inactiva);

        $this->enTienda($tienda, function () use ($borrado, $sinVariantes) {
            app(ServicioProductos::class)->eliminar($borrado);
            Variante::where('producto_id', $sinVariantes->id)->update(['activa' => false]);
        });

        $portada = $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk();
        $portada->assertSee('Visible en la vitrina');

        foreach ([$borrador, $borrado, $sinVariantes, $enCategoriaInactiva] as $oculto) {
            $portada->assertDontSee($oculto->nombre);
            $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $oculto->slug]))->assertNotFound();
        }

        $this->get(route('vitrina.categoria', ['tienda' => 'cafe-antigua', 'categoria' => $inactiva->slug]))->assertNotFound();
    }

    public function test_el_listado_por_categoria_es_paginado_e_incluye_subcategorias(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cafe = $this->crearCategoria($tienda, 'Café');
        $molido = $this->crearCategoria($tienda, 'Molido', ['parent_id' => $cafe->id]);
        $accesorios = $this->crearCategoria($tienda, 'Accesorios');

        foreach (range(1, 12) as $numero) {
            $this->crearProductoSimple($tienda, sprintf('Café en grano %02d', $numero), categoria: $cafe);
        }
        $this->crearProductoSimple($tienda, 'Café molido fino', categoria: $molido);
        $this->crearProductoSimple($tienda, 'Taza de barro', categoria: $accesorios);

        $primera = $this->get(route('vitrina.categoria', ['tienda' => 'cafe-antigua', 'categoria' => 'cafe']))->assertOk();
        $primera->assertSee('13 productos')->assertDontSee('Taza de barro');
        $this->assertCount(12, $primera->viewData('productos')->items());

        $segunda = $this->get(route('vitrina.categoria', ['tienda' => 'cafe-antigua', 'categoria' => 'cafe', 'pagina' => 2]))->assertOk();
        $this->assertCount(1, $segunda->viewData('productos')->items());
    }

    public function test_una_categoria_de_otra_tienda_da_404(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $ropa = $this->crearCategoria($textiles, 'Ropa típica');

        $this->get(route('vitrina.categoria', ['tienda' => 'textiles-xela', 'categoria' => $ropa->slug]))->assertOk();
        $this->get(route('vitrina.categoria', ['tienda' => 'cafe-antigua', 'categoria' => $ropa->slug]))->assertNotFound();
    }

    public function test_el_detalle_marca_la_combinacion_agotada_y_permite_hallarla_por_huella(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $camisa = $this->crearProductoCombinado($tienda);

        $agotada = $this->enTienda($tienda, function () use ($camisa) {
            $variante = Variante::where('producto_id', $camisa->id)->with('valores')->orderBy('id')->firstOrFail();
            app(ServicioInventario::class)->ajustarA($variante, 0);

            return $variante;
        });

        $respuesta = $this->get(route('vitrina.producto', ['tienda' => 'textiles-xela', 'producto' => $camisa->slug]))
            ->assertOk()
            ->assertSee('Talla')
            ->assertSee('Color')
            ->assertSee('data-selector-variantes', false);

        $variantes = collect($respuesta->viewData('selector')['variantes'])->keyBy('huella');
        $this->assertCount(4, $variantes);
        $this->assertFalse($variantes[$agotada->huella]['disponible']);
        $this->assertSame($agotada->id, $variantes[$agotada->huella]['id']);
        $this->assertSame(3, $variantes->where('disponible', true)->count());
        // El navegador recibe precios para mostrarlos, nunca stock exacto.
        $this->assertArrayNotHasKey('stock', $variantes->first());
    }

    public function test_una_tienda_en_borrador_no_tiene_vitrina(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'en-preparacion', 'estado' => EstadoTienda::Borrador]);
        $producto = $this->crearProductoSimple($tienda, 'Aún no se vende');

        $this->get(route('vitrina.portada', ['tienda' => 'en-preparacion']))->assertNotFound();
        $this->get(route('vitrina.producto', ['tienda' => 'en-preparacion', 'producto' => $producto->slug]))->assertNotFound();
    }

    public function test_editar_el_catalogo_invalida_el_cache_de_la_vitrina(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $producto = $this->crearProductoSimple($tienda, 'Nombre anterior');
        $categoria = $this->crearCategoria($tienda, 'Café');

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertSee('Nombre anterior');

        $this->enTienda($tienda, function () use ($producto, $categoria) {
            app(ServicioProductos::class)->actualizar($producto, ['nombre' => 'Nombre nuevo', 'categoria_id' => $categoria->id]);
            app(ServicioCategorias::class)->actualizar($categoria, ['nombre' => 'Café de especialidad']);
        });

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertSee('Nombre nuevo')
            ->assertSee('Café de especialidad')
            ->assertDontSee('Nombre anterior');
    }

    public function test_una_venta_que_agota_el_stock_se_refleja_en_la_vitrina(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $producto = $this->crearProductoSimple($tienda, 'Última taza', stock: 1);

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertDontSee('Agotado');

        $this->enTienda($tienda, function () use ($producto) {
            $variante = Variante::where('producto_id', $producto->id)->firstOrFail();
            app(ServicioInventario::class)->ajustarA($variante, 0);
        });

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertSee('Agotado');
    }
}
