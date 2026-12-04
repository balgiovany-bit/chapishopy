<?php

namespace Tests\Feature\Vitrina;

use App\Enums\FuncionPlan;
use App\Enums\PlantillaVitrina;
use App\Models\Tienda;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Tipografías, color de los títulos e íconos (pedido del usuario, 03/12/2026:
 * «más tipografías y colores», «que los íconos sean ajustables»). Tres
 * tipografías nuevas (dentro de las tipografías adicionales del plan), el
 * color de los títulos de sección, el grosor de los íconos y el fondo de los
 * íconos de «Ventajas». Todo de listas blancas; por defecto, como siempre.
 */
class TipografiaIconosTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa', 'nombre' => 'Tienda Alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta', 'nombre' => 'Tienda Beta']);
    }

    private function guardarVitrina(Tienda $tienda, array $vitrina): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode([['tipo' => 'ventajas', 'ajustes' => ['titulo' => 'Por qué comprarnos']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'vitrina' => $vitrina],
        ]);
    }

    private function portada(string $slug): TestResponse
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_por_defecto_todo_queda_como_siempre(): void
    {
        $this->guardarVitrina($this->alfa, [])->assertOk();

        $this->portada('alfa')
            ->assertSee('data-titulos="oscuro"', false)
            ->assertSee('data-iconos="normal"', false)
            ->assertSee('data-iconos-fondo="suave"', false)
            ->assertSee('marco-icono', false);
    }

    public function test_el_dueno_elige_titulos_e_iconos_solo_en_su_tienda(): void
    {
        $this->guardarVitrina($this->alfa, ['tipografia' => 'clasica', 'color_titulos' => 'tienda', 'iconos' => 'grueso', 'iconos_fondo' => 'relleno'])->assertOk();
        $this->guardarVitrina($this->beta, [])->assertOk();

        $this->portada('alfa')
            ->assertSee('data-tipografia="clasica"', false)
            ->assertSee('data-titulos="tienda"', false)
            ->assertSee('data-iconos="grueso"', false)
            ->assertSee('data-iconos-fondo="relleno"', false);
        $this->portada('beta')->assertSee('data-titulos="oscuro"', false)->assertSee('data-iconos="normal"', false);
    }

    public function test_las_tipografias_nuevas_cargan_su_fuente_y_son_del_plan(): void
    {
        $p = PersonalizacionVitrina::desdeArreglo(['tipografia' => 'fuerte']);
        $this->assertSame(['instrument-sans', 'oswald'], $p->fuentes(PlantillaVitrina::Clasica));
        $this->assertSame(['montserrat'], PersonalizacionVitrina::desdeArreglo(['tipografia' => 'geometrica'])->fuentes(PlantillaVitrina::Clasica));
        $this->assertSame(['instrument-sans', 'playfair-display'], PersonalizacionVitrina::desdeArreglo(['tipografia' => 'clasica'])->fuentes(PlantillaVitrina::Clasica));

        // Sin «tipografías adicionales» en el plan vuelve a la de la plantilla; lo guardado no se pierde.
        $this->assertSame('plantilla', $p->limitadaA([])->tipografia);
        $this->assertSame('fuerte', $p->limitadaA([FuncionPlan::TipografiasExtra])->tipografia);
    }

    public function test_valores_fuera_de_la_lista_se_rechazan(): void
    {
        $this->guardarVitrina($this->alfa, ['tipografia' => 'comic-sans', 'color_titulos' => '#000', 'iconos' => '9', 'iconos_fondo' => 'brillo'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.tipografia', 'apariencia.vitrina.color_titulos', 'apariencia.vitrina.iconos', 'apariencia.vitrina.iconos_fondo']);
    }

    /**
     * Las muestras de grosor llevan data-iconos (el CSS las pinta igual que la
     * vitrina) y rompieron el editor, que buscaba su plantilla de íconos con
     * el mismo atributo y se caía al iniciar. La plantilla tiene nombre propio.
     */
    public function test_las_muestras_de_iconos_no_chocan_con_la_plantilla_del_editor(): void
    {
        $html = $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<template data-plantilla-iconos>'));
        $this->assertStringNotContainsString('<template data-iconos', $html);
        $this->assertStringContainsString("q('template[data-plantilla-iconos]')", file_get_contents(resource_path('js/editor/editor.js')));
    }

    public function test_el_editor_trae_las_opciones(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][tipografia]" value="fuerte"', false)
            ->assertSee('name="apariencia[vitrina][color_titulos]"', false)
            ->assertSee('name="apariencia[vitrina][iconos]"', false)
            ->assertSee('name="apariencia[vitrina][iconos_fondo]"', false);
    }
}
