<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Encabezado transparente sobre la portada (aprobado por el usuario el
 * 04/12/2026). Con la opción encendida, en el inicio y solo si la primera
 * sección es una portada con foto de borde a borde detrás del texto, el
 * encabezado «De su color» va sin fondo y con letras claras sobre la foto, y
 * toma su color al bajar (vitrina.js). En cualquier otro caso, el de siempre.
 */
class EncabezadoTransparenteTest extends TestCase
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

    private function foto(Tienda $tienda): string
    {
        return 'tiendas/'.$tienda->id.'/bloques/01kaaaaaaaaaaaaaaaaaaaaaaa';
    }

    private function guardar(Tienda $tienda, array $vitrina, ?array $bloques = null): TestResponse
    {
        $bloques ??= [['tipo' => 'portada', 'ajustes' => ['titulo' => 'Bienvenidos', 'imagen' => $this->foto($tienda)]], ['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]];

        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode($bloques),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'vitrina' => $vitrina],
        ]);
    }

    private function encabezado(string $slug, string $ruta = 'vitrina.portada'): string
    {
        $html = $this->get(route($ruta, ['tienda' => $slug]))->assertOk()->getContent();
        preg_match('#<header[^>]*data-encabezado[^>]*>#', $html, $etiqueta);

        return $etiqueta[0] ?? '';
    }

    public function test_por_defecto_el_encabezado_no_es_transparente(): void
    {
        $this->guardar($this->alfa, [])->assertOk();

        $this->assertStringNotContainsString('data-transparente', $this->encabezado('alfa'));
    }

    public function test_encendido_y_con_foto_de_borde_a_borde_va_transparente_y_de_su_color(): void
    {
        $this->guardar($this->alfa, ['encabezado_portada' => 'transparente', 'encabezado' => 'clasico'])->assertOk();

        $etiqueta = $this->encabezado('alfa');
        $this->assertStringContainsString('data-transparente', $etiqueta);
        $this->assertStringContainsString('data-encabezado="color"', $etiqueta);

        $html = $this->get(route('vitrina.portada', ['tienda' => 'alfa']))->getContent();
        // El alto del encabezado se mide justo después de él, con el nonce de la página.
        $this->assertMatchesRegularExpression('#</header>\s*<script nonce="[^"]+">[^<]*--alto-encabezado#', $html);

        // La otra tienda sigue igual, y en las demás páginas tampoco cambia.
        $this->assertStringNotContainsString('data-transparente', $this->encabezado('beta'));
        $this->assertStringNotContainsString('data-transparente', $this->encabezado('alfa', 'vitrina.catalogo'));
        $this->assertStringContainsString('data-encabezado="clasico"', $this->encabezado('alfa', 'vitrina.catalogo'));
    }

    public function test_sin_foto_de_borde_a_borde_no_se_aplica(): void
    {
        $casos = [
            'sin foto' => [['tipo' => 'portada', 'ajustes' => ['titulo' => 'Hola']]],
            'foto a un lado' => [['tipo' => 'portada', 'ajustes' => ['titulo' => 'Hola', 'imagen' => $this->foto($this->alfa), 'estilo' => 'dividida']]],
            'en caja' => [['tipo' => 'portada', 'ajustes' => ['titulo' => 'Hola', 'imagen' => $this->foto($this->alfa), 'ancho' => 'caja']]],
            'otra sección primero' => [['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']], ['tipo' => 'portada', 'ajustes' => ['imagen' => $this->foto($this->alfa)]]],
        ];

        foreach ($casos as $caso => $bloques) {
            $this->guardar($this->alfa, ['encabezado_portada' => 'transparente'], $bloques)->assertOk();
            $this->assertStringNotContainsString('data-transparente', $this->encabezado('alfa'), $caso);
        }
    }

    public function test_un_valor_fuera_de_la_lista_se_rechaza_y_el_editor_ofrece_la_opcion(): void
    {
        $this->guardar($this->alfa, ['encabezado_portada' => 'invisible'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.encabezado_portada']);

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][encabezado_portada]"', false)
            ->assertSee('Transparente sobre la foto de la portada');
    }
}
