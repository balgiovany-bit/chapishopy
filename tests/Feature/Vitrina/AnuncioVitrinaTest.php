<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Franja del anuncio (pedido del usuario, 03/12/2026: «anuncio y portada»).
 * Hasta tres mensajes que se turnan (sin JavaScript se ve el primero) y el
 * color de la franja, de una lista blanca. Por defecto, como siempre.
 */
class AnuncioVitrinaTest extends TestCase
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
            'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'vitrina' => $vitrina],
        ]);
    }

    /** La franja del anuncio, del HTML de la portada. */
    private function franja(string $slug): string
    {
        $html = $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk()->getContent();
        preg_match('#<div data-anuncio.*?</div>\s*</div>#s', $html, $franja);

        return $franja[0] ?? '';
    }

    public function test_un_solo_mensaje_se_ve_como_siempre_y_no_rota(): void
    {
        $this->guardarVitrina($this->alfa, ['anuncio' => 'Envío gratis desde Q300'])->assertOk();

        $franja = $this->franja('alfa');
        $this->assertStringContainsString('Envío gratis desde Q300', $franja);
        $this->assertStringContainsString('bg-tienda text-tienda-texto', $franja);
        $this->assertStringNotContainsString('data-anuncios-rotan', $franja);
        $this->assertSame('', $this->franja('beta'), 'Sin anuncio no hay franja');
    }

    public function test_tres_mensajes_se_turnan_y_sin_js_se_ve_el_primero(): void
    {
        $this->guardarVitrina($this->alfa, ['anuncio' => 'Uno', 'anuncio_2' => 'Dos', 'anuncio_3' => 'Tres', 'anuncio_color' => 'oscuro'])->assertOk();

        $franja = $this->franja('alfa');
        $this->assertStringContainsString('data-anuncios-rotan', $franja);
        $this->assertStringContainsString('bg-stone-900 text-white', $franja);
        $this->assertSame(1, preg_match_all('#<p data-anuncio-texto\s*>#', $franja), 'Solo el primero se ve sin JavaScript');
        $this->assertSame(2, preg_match_all('#<p data-anuncio-texto\s+hidden\s*>#', $franja));
        $this->assertStringContainsString('Tres', $franja);
    }

    public function test_los_mensajes_secundarios_bastan_sin_el_primero(): void
    {
        $this->guardarVitrina($this->alfa, ['anuncio' => '', 'anuncio_2' => 'Solo el segundo'])->assertOk();

        $franja = $this->franja('alfa');
        $this->assertMatchesRegularExpression('#<p data-anuncio-texto\s*>Solo el segundo</p>#', $franja);
        $this->assertStringNotContainsString('data-anuncios-rotan', $franja);
    }

    public function test_el_anuncio_se_escapa_y_los_valores_raros_se_rechazan(): void
    {
        $this->guardarVitrina($this->alfa, ['anuncio_2' => '<img src=x onerror=alert(1)>'])->assertOk();
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $this->franja('alfa'));

        $this->guardarVitrina($this->alfa, ['anuncio_color' => 'arcoiris', 'anuncio_3' => str_repeat('a', 121)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.anuncio_color', 'apariencia.vitrina.anuncio_3']);
    }

    public function test_el_editor_trae_los_tres_mensajes_y_el_color(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][anuncio_2]"', false)
            ->assertSee('name="apariencia[vitrina][anuncio_3]"', false)
            ->assertSee('name="apariencia[vitrina][anuncio_color]"', false);
    }
}
