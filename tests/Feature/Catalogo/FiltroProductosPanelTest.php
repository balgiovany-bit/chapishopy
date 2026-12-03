<?php

namespace Tests\Feature\Catalogo;

use App\Models\Categoria;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Reporte del usuario (03/12/2026): en Productos el buscador «no filtra por
 * categorías y publicadas». Los productos viven en subcategorías, así que
 * elegir la categoría principal no traía nada; y los selectores no filtraban
 * hasta pulsar «Filtrar».
 */
class FiltroProductosPanelTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'moda']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);

        $mujer = $this->crearCategoria($this->tienda, 'Mujer');
        $vestidos = $this->crearCategoria($this->tienda, 'Vestidos', ['parent_id' => $mujer->id]);
        $blusas = $this->crearCategoria($this->tienda, 'Blusas', ['parent_id' => $mujer->id]);
        $calzado = $this->crearCategoria($this->tienda, 'Calzado');

        $this->crearProductoSimple($this->tienda, 'Vestido floral', categoria: $vestidos);
        $this->crearProductoSimple($this->tienda, 'Blusa de lino', categoria: $blusas, publicar: false);
        $this->crearProductoSimple($this->tienda, 'Tenis blancos', categoria: $calzado);
        $this->crearProductoSimple($this->otra, 'Vestido ajeno', categoria: $this->crearCategoria($this->otra, 'Mujer'));
    }

    private function listar(array $filtros)
    {
        return $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.productos.index', $filtros))->assertOk();
    }

    private function idDe(string $nombre): int
    {
        return $this->enTienda($this->tienda, fn () => Categoria::where('nombre', $nombre)->value('id'));
    }

    public function test_la_categoria_principal_incluye_sus_subcategorias(): void
    {
        $this->listar(['categoria' => $this->idDe('Mujer')])
            ->assertSee('Vestido floral')->assertSee('Blusa de lino')
            ->assertDontSee('Tenis blancos')->assertDontSee('Vestido ajeno');

        $this->listar(['categoria' => $this->idDe('Blusas')])
            ->assertSee('Blusa de lino')->assertDontSee('Vestido floral');
    }

    public function test_filtra_por_publicados_y_sin_publicar_y_se_combina_con_la_busqueda(): void
    {
        $this->listar(['estado' => 'publicado'])->assertSee('Vestido floral')->assertSee('Tenis blancos')->assertDontSee('Blusa de lino');
        $this->listar(['estado' => 'borrador'])->assertSee('Blusa de lino')->assertDontSee('Vestido floral');
        $this->listar(['buscar' => 'vestido', 'categoria' => $this->idDe('Mujer'), 'estado' => 'publicado'])
            ->assertSee('Vestido floral')->assertDontSee('Blusa de lino')->assertDontSee('Vestido ajeno');
    }

    public function test_sin_resultados_lo_dice_y_ofrece_quitar_los_filtros(): void
    {
        $this->listar(['buscar' => 'sombrero'])
            ->assertSee('Ningún producto coincide')
            ->assertSee('Quitar filtros')
            ->assertDontSee('Cree su primer producto');
    }

    public function test_los_selectores_filtran_al_cambiar_y_las_subcategorias_van_bajo_su_categoria(): void
    {
        $html = $this->listar([])->assertSee('data-enviar-al-cambiar', false)->getContent();

        // Cada principal con sus subcategorías justo debajo.
        $this->assertMatchesRegularExpression('/>Mujer<.*?>— Blusas<.*?>— Vestidos</s', $html);
        $this->assertDoesNotMatchRegularExpression('/>Mujer<\/option>\s*<option[^>]*>Calzado/', $html);
    }

    public function test_una_categoria_de_otra_tienda_no_muestra_nada_ajeno(): void
    {
        $ajena = $this->enTienda($this->otra, fn () => Categoria::where('nombre', 'Mujer')->value('id'));

        $this->listar(['categoria' => $ajena])->assertDontSee('Vestido ajeno')->assertDontSee('Vestido floral');
    }
}
