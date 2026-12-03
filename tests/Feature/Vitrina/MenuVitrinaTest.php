<?php

namespace Tests\Feature\Vitrina;

use App\Enums\PlantillaVitrina;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Servicios\Vitrina\MenuVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Menú de la vitrina. Por defecto muestra las categorías; el dueño puede
 * armar el suyo (hasta 8 enlaces), elegir su estilo y poner un botón
 * destacado en el encabezado. Solo se guardan destinos de la lista o enlaces
 * https; un destino de otra tienda no se muestra.
 */
class MenuVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_sin_menu_propio_se_ven_las_categorias(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearCategoria($tienda, 'Cafés especiales');

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk()->assertSee('Cafés especiales');
    }

    /** Pedido del usuario (02/12/2026): el menú se despliega con las subcategorías. */
    public function test_las_categorias_con_subcategorias_se_despliegan_en_el_menu(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'ropa-xela']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $ropa = $this->crearCategoria($tienda, 'Ropa');
        $this->crearCategoria($tienda, 'Camisas', ['parent_id' => $ropa->id]);
        $this->crearCategoria($tienda, 'Calzado');
        $this->crearCategoria($otra, 'Subcategoría ajena', ['parent_id' => $this->crearCategoria($otra, 'Ajena')->id]);

        $html = $this->get(route('vitrina.portada', ['tienda' => 'ropa-xela']))->assertOk()
            ->assertSee('data-submenu', false)
            ->assertSee('Todo en Ropa')
            ->assertSee('Camisas')
            ->assertSee(route('vitrina.categoria', ['tienda' => 'ropa-xela', 'categoria' => 'camisas']), false)
            ->assertDontSee('Subcategoría ajena')
            ->getContent();

        // Calzado no tiene subcategorías: es un enlace simple, sin desplegable.
        $this->assertSame(1, substr_count($html, 'data-submenu'));

        // En la plantilla moderna, el menú del teléfono las muestra debajo de su categoría.
        $this->enTienda($tienda, fn () => TiendaApariencia::firstOrCreate([])->fill(['plantilla' => PlantillaVitrina::Moderna])->save());
        $this->get(route('vitrina.portada', ['tienda' => 'ropa-xela']))->assertOk()->assertSee('data-subcategoria-movil', false);
    }

    /**
     * Pedido del usuario (02/12/2026, «dale como tú recomiendas»): en el teléfono, las
     * plantillas clásica y minimalista también abren un menú con las subcategorías con
     * sangría, en vez de la fila que se desliza de lado.
     */
    public function test_las_tres_plantillas_tienen_menu_de_telefono_con_subcategorias(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'ropa-xela']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $ropa = $this->crearCategoria($tienda, 'Ropa');
        $this->crearCategoria($tienda, 'Camisas', ['parent_id' => $ropa->id]);

        foreach (PlantillaVitrina::cases() as $plantilla) {
            $this->enTienda($tienda, fn () => TiendaApariencia::firstOrCreate([])->fill(['plantilla' => $plantilla])->save());

            $html = $this->get(route('vitrina.portada', ['tienda' => 'ropa-xela']))->assertOk()
                ->assertSee('data-menu-movil', false)
                ->getContent();

            $this->assertSame(1, substr_count($html, 'data-menu-movil'), "Plantilla {$plantilla->value}: un solo menú de teléfono.");
            $this->assertSame(1, substr_count($html, 'data-subcategoria-movil'), "Plantilla {$plantilla->value}: Camisas con sangría bajo Ropa.");
        }
    }

    public function test_el_dueno_arma_su_menu_con_boton_y_estilo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $categoria = $this->crearCategoria($tienda, 'Cafés especiales');
        $ajena = $this->crearCategoria($otra, 'Categoría ajena');

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.editor.edit', ['pestana' => 'menu']))->assertOk()
            ->assertSee('Cafés especiales')->assertDontSee('Categoría ajena');

        $this->put(route('panel.menu.update'), [
            'modo' => 'propio',
            'estilo' => 'pildora',
            'elementos' => [
                ['texto' => 'Nuestro café', 'destino' => 'categoria:'.$categoria->id],
                ['texto' => 'Promociones', 'destino' => 'ofertas'],
                ['texto' => 'Blog', 'destino' => 'otro', 'url' => 'https://blog.cafe-antigua.gt'],
                ['texto' => 'Robado', 'destino' => 'categoria:'.$ajena->id],
                ['texto' => '', 'destino' => 'catalogo'],
            ],
            'boton_texto' => 'Compre aquí',
            'boton_destino' => 'catalogo',
        ])->assertSessionHasNoErrors()->assertRedirect(route('panel.editor.edit', ['pestana' => 'menu']));

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk()
            ->assertSeeInOrder(['Nuestro café', 'Promociones', 'Blog'])
            ->assertSee(route('vitrina.categoria', ['tienda' => 'cafe-antigua', 'categoria' => $categoria->slug]), false)
            ->assertSee('https://blog.cafe-antigua.gt', false)
            ->assertSee('Compre aquí')
            ->assertSee('data-menu-estilo="pildora"', false)
            ->assertDontSee('Robado');

        // La otra tienda conserva su menú automático.
        $this->get(route('vitrina.portada', ['tienda' => 'otra']))->assertOk()
            ->assertSee('Categoría ajena')
            ->assertDontSee('Nuestro café');
    }

    public function test_se_descartan_enlaces_inseguros(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))->put(route('panel.menu.update'), [
            'modo' => 'propio',
            'estilo' => 'simple',
            'elementos' => [['texto' => 'Truco', 'destino' => 'otro', 'url' => 'javascript:alert(1)']],
        ])->assertSessionHasErrors('elementos.0.url');

        $this->put(route('panel.menu.update'), [
            'modo' => 'propio',
            'estilo' => 'inventado',
            'elementos' => [['texto' => 'Inicio', 'destino' => 'inicio']],
        ])->assertSessionHasErrors('estilo');

        $this->assertNull($this->enTienda($tienda, fn () => TiendaConfiguracion::where('clave', MenuVitrina::CLAVE)->value('valor')));
    }

    public function test_un_menu_guardado_a_mano_con_basura_se_normaliza_al_leerlo(): void
    {
        $menu = MenuVitrina::desdeJson(json_encode([
            'modo' => 'propio',
            'estilo' => '<script>',
            'elementos' => array_fill(0, 20, ['texto' => str_repeat('x', 80), 'enlace' => 'http://inseguro.gt']),
            'boton' => ['texto' => 'Ok', 'enlace' => 'catalogo'],
        ]));

        $this->assertSame('simple', $menu->estilo);
        $this->assertSame([], $menu->elementos, 'Un enlace http (sin s) no se acepta');
        $this->assertSame(['texto' => 'Ok', 'enlace' => 'catalogo'], $menu->boton);
    }

    public function test_solo_el_dueno_cambia_el_menu(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->get(route('panel.menu.edit'))->assertForbidden();
        $this->put(route('panel.menu.update'), ['modo' => 'automatico', 'estilo' => 'simple'])->assertForbidden();
    }
}
