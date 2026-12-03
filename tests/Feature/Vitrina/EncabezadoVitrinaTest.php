<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Models\TiendaApariencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Encabezado de la vitrina (pedido del usuario, 03/12/2026: «mejores
 * personalizaciones»). El dueño elige uno de los tres encabezados sin cambiar
 * de plantilla (claro con buscador, de su color o con el logo al centro), si
 * se queda fijo al bajar y si el nombre acompaña al logo. Por defecto, todo
 * queda como lo trae la plantilla.
 */
class EncabezadoVitrinaTest extends TestCase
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

    private function guardarVitrina(Tienda $tienda, array $vitrina, string $plantilla = 'clasica'): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => $plantilla, 'vitrina' => $vitrina],
        ]);
    }

    private function portada(string $slug): TestResponse
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    /** El atributo de una etiqueta <header>, leído del HTML. */
    private function encabezado(string $slug): string
    {
        preg_match('#<header[^>]*data-encabezado[^>]*>#', $this->portada($slug)->getContent(), $etiqueta);

        return $etiqueta[0] ?? '';
    }

    public function test_por_defecto_cada_plantilla_trae_su_encabezado(): void
    {
        $this->guardarVitrina($this->beta, [], 'moderna')->assertOk();

        $this->assertStringContainsString('data-encabezado="clasico"', $this->encabezado('alfa'));
        $this->assertStringContainsString('sticky top-0', $this->encabezado('alfa'));
        $this->assertStringContainsString('data-encabezado="color"', $this->encabezado('beta'));
    }

    public function test_la_minimalista_sigue_sin_quedarse_fija(): void
    {
        $this->guardarVitrina($this->alfa, [], 'minimalista')->assertOk();

        $this->assertStringContainsString('data-encabezado="centrado"', $this->encabezado('alfa'));
        $this->assertStringNotContainsString('sticky', $this->encabezado('alfa'));
    }

    public function test_el_dueno_cambia_el_encabezado_sin_cambiar_de_plantilla_y_solo_en_su_tienda(): void
    {
        $this->guardarVitrina($this->alfa, ['encabezado' => 'centrado', 'encabezado_al_bajar' => 'fijo'])->assertOk();

        $encabezado = $this->encabezado('alfa');
        $this->assertStringContainsString('data-encabezado="centrado"', $encabezado);
        $this->assertStringContainsString('sticky top-0', $encabezado);
        $this->assertSame('clasica', $this->enTienda($this->alfa, fn () => TiendaApariencia::first()->plantilla->value));
        $this->assertStringContainsString('data-encabezado="clasico"', $this->encabezado('beta'));
    }

    public function test_el_encabezado_de_su_color_y_que_se_desplaza(): void
    {
        $this->guardarVitrina($this->alfa, ['encabezado' => 'color', 'encabezado_al_bajar' => 'normal'])->assertOk();

        $encabezado = $this->encabezado('alfa');
        $this->assertStringContainsString('data-encabezado="color"', $encabezado);
        $this->assertStringContainsString('bg-tienda', $encabezado);
        $this->assertStringNotContainsString('sticky', $encabezado);
    }

    public function test_el_nombre_puede_acompanar_al_logo(): void
    {
        $this->enTienda($this->alfa, fn () => TiendaApariencia::firstOrCreate([])->fill(['logo_public_id' => 'tiendas/'.$this->alfa->id.'/apariencia/'.str_repeat('a', 26)])->save());

        $this->portada('alfa')->assertDontSee('data-nombre-con-logo', false);

        $this->guardarVitrina($this->alfa, ['nombre_con_logo' => '1'])->assertOk();

        $this->portada('alfa')->assertSee('data-nombre-con-logo', false);
    }

    public function test_valores_fuera_de_la_lista_se_rechazan(): void
    {
        $this->guardarVitrina($this->alfa, ['encabezado' => 'flotante', 'encabezado_al_bajar' => 'saltar'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.encabezado', 'apariencia.vitrina.encabezado_al_bajar']);
    }

    public function test_el_editor_trae_las_opciones_del_encabezado(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][encabezado]"', false)
            ->assertSee('name="apariencia[vitrina][encabezado_al_bajar]"', false)
            ->assertSee('name="apariencia[vitrina][nombre_con_logo]"', false);
    }
}
