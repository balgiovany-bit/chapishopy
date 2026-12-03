<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Botones y tarjetas de producto (pedido del usuario, 03/12/2026: «mejores
 * personalizaciones»). Estilo de los botones, marco de las tarjetas y color
 * de la etiqueta de oferta, de listas blancas. Por defecto, como siempre.
 */
class BotonesTarjetasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa', 'nombre' => 'Tienda Alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta', 'nombre' => 'Tienda Beta']);
        foreach ([$this->alfa, $this->beta] as $tienda) {
            $producto = $this->crearProductoSimple($tienda, 'Mochila de viaje', '90.00');
            $this->enTienda($tienda, fn () => Variante::where('producto_id', $producto->id)->update(['precio_comparacion' => '120.00']));
        }
    }

    private function guardarVitrina(Tienda $tienda, array $vitrina, string $plantilla = 'clasica'): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => $plantilla, 'vitrina' => $vitrina],
        ]);
    }

    private function catalogo(string $slug): TestResponse
    {
        return $this->get(route('vitrina.catalogo', ['tienda' => $slug]))->assertOk();
    }

    /** La etiqueta <article> de la primera tarjeta. */
    private function tarjeta(string $slug): string
    {
        preg_match('#<article[^>]*data-tarjeta[^>]*>#', $this->catalogo($slug)->getContent(), $etiqueta);

        return $etiqueta[0] ?? '';
    }

    public function test_por_defecto_todo_queda_como_siempre(): void
    {
        $this->catalogo('alfa')
            ->assertSee('data-botones="relleno"', false)
            ->assertSee('bg-tienda-secundario text-tienda-secundario-texto px-2.5 py-1 text-xs font-bold', false);
        $this->assertStringContainsString('data-tarjeta="borde"', $this->tarjeta('alfa'));
        $this->assertStringContainsString('ring-stone-200/70', $this->tarjeta('alfa'));
    }

    public function test_cada_plantilla_conserva_su_tarjeta(): void
    {
        $this->guardarVitrina($this->alfa, [], 'moderna')->assertOk();
        $this->guardarVitrina($this->beta, [], 'minimalista')->assertOk();

        $this->assertStringContainsString('data-tarjeta="sombra"', $this->tarjeta('alfa'));
        $this->assertStringContainsString('data-tarjeta="plana"', $this->tarjeta('beta'));
    }

    public function test_el_dueno_cambia_botones_tarjetas_y_etiqueta_solo_en_su_tienda(): void
    {
        $this->guardarVitrina($this->alfa, ['botones' => 'contorno', 'tarjeta' => 'sombra', 'etiqueta_oferta' => 'rojo'])->assertOk();

        $this->catalogo('alfa')
            ->assertSee('data-botones="contorno"', false)
            ->assertSee('bg-red-600 text-white px-2.5 py-1 text-xs font-bold', false);
        $this->assertStringContainsString('hover:shadow-elevada', $this->tarjeta('alfa'));

        $this->catalogo('beta')->assertSee('data-botones="relleno"', false)->assertDontSee('bg-red-600 text-white px-2.5', false);
        $this->assertStringContainsString('data-tarjeta="borde"', $this->tarjeta('beta'));
    }

    public function test_valores_fuera_de_la_lista_se_rechazan(): void
    {
        $this->guardarVitrina($this->alfa, ['botones' => 'neon', 'tarjeta' => 'x" onmouseover="alert(1)', 'etiqueta_oferta' => '#ff0000'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.botones', 'apariencia.vitrina.tarjeta', 'apariencia.vitrina.etiqueta_oferta']);
    }

    public function test_el_editor_trae_las_opciones(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][botones]"', false)
            ->assertSee('name="apariencia[vitrina][tarjeta]"', false)
            ->assertSee('name="apariencia[vitrina][etiqueta_oferta]"', false);
    }
}
