<?php

namespace Tests\Feature\Vitrina;

use App\Enums\FuncionPlan;
use App\Models\Tienda;
use App\Servicios\Vitrina\PersonalizacionVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Botón flotante de redes sociales (pendiente acordado con el usuario,
 * 03/12/2026). Como el de WhatsApp, pero a la izquierda: «Síganos» se abre y
 * muestra los perfiles que la tienda registró en «Pie y redes». Sin
 * JavaScript (<details>), solo con redes válidas y dentro de la función
 * «Redes y WhatsApp» del plan.
 */
class RedesFlotantesTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private const REDES = [
        'facebook' => 'https://www.facebook.com/tienda-alfa',
        'instagram' => 'https://www.instagram.com/tienda.alfa',
    ];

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

    /** El bloque flotante, del HTML de la portada. */
    private function flotante(string $slug): string
    {
        $html = $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk()->getContent();
        preg_match('#<details[^>]*data-redes-flotantes.*?</details>#s', $html, $bloque);

        return $bloque[0] ?? '';
    }

    public function test_por_defecto_no_aparece(): void
    {
        $this->guardarVitrina($this->alfa, ['redes' => self::REDES])->assertOk();

        $this->assertSame('', $this->flotante('alfa'));
    }

    public function test_el_dueno_lo_activa_solo_en_su_tienda(): void
    {
        $this->guardarVitrina($this->alfa, ['redes' => self::REDES, 'redes_flotantes' => '1'])->assertOk();
        $this->guardarVitrina($this->beta, ['redes' => ['tiktok' => 'https://www.tiktok.com/@beta']])->assertOk();

        $bloque = $this->flotante('alfa');
        $this->assertStringContainsString('Síganos', $bloque);
        $this->assertStringContainsString('href="https://www.facebook.com/tienda-alfa"', $bloque);
        $this->assertStringContainsString('href="https://www.instagram.com/tienda.alfa"', $bloque);
        $this->assertStringContainsString('aria-label="Instagram de Tienda Alfa"', $bloque);
        $this->assertStringContainsString('rel="noopener noreferrer me"', $bloque);
        $this->assertStringNotContainsString('tiktok', $bloque);

        $this->assertSame('', $this->flotante('beta'));
    }

    public function test_sin_redes_registradas_no_aparece_aunque_este_activo(): void
    {
        $this->guardarVitrina($this->alfa, ['redes_flotantes' => '1'])->assertOk();

        $this->assertSame('', $this->flotante('alfa'));
    }

    public function test_sin_la_funcion_del_plan_se_apaga_sin_perder_lo_guardado(): void
    {
        $p = PersonalizacionVitrina::desdeArreglo(['redes' => self::REDES, 'redes_flotantes' => true]);

        $this->assertTrue($p->redesFlotantes);
        $this->assertFalse($p->limitadaA([])->redesFlotantes);
        $this->assertTrue($p->limitadaA([FuncionPlan::RedesYWhatsApp])->redesFlotantes);
    }

    public function test_un_valor_que_no_es_casilla_se_rechaza(): void
    {
        $this->guardarVitrina($this->alfa, ['redes_flotantes' => 'tal vez'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.redes_flotantes']);
    }

    public function test_el_editor_trae_la_casilla(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][redes_flotantes]"', false);
    }
}
