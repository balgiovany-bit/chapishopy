<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Estilos comunes de las secciones (03/12/2026, pedido del usuario: «aumentar
 * la personalización de las páginas para que no se vean básicas»): textura del
 * fondo y forma del borde inferior. Salen de listas blancas; una sección
 * guardada antes queda lisa y recta, como siempre.
 */
class EstilosSeccionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function guardar(Tienda $tienda, array $ajustes)
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode([['tipo' => 'texto', 'ajustes' => $ajustes + ['titulo' => 'Hola']]])]);
    }

    private function portada(string $slug)
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_las_secciones_con_colores_traen_textura_y_forma(): void
    {
        foreach (EsquemaBloques::tipos() as $clave => $tipo) {
            if (! isset($tipo['campos']['esquema']) || in_array($clave, ['portada', 'cinta'], true)) {
                continue;
            }
            $this->assertSame('liso', $tipo['campos']['textura']['defecto'] ?? null, "textura en {$clave}");
            $this->assertSame('recta', $tipo['campos']['forma']['defecto'] ?? null, "forma en {$clave}");
            $this->assertGreaterThanOrEqual(4, count($tipo['campos']['textura']['opciones']));
            $this->assertGreaterThanOrEqual(4, count($tipo['campos']['forma']['opciones']));
        }

        // La portada tiene sus propios estilos; el separador no tiene colores.
        $this->assertArrayNotHasKey('forma', EsquemaBloques::tipo('portada')['campos']);
        $this->assertArrayNotHasKey('textura', EsquemaBloques::tipo('espacio')['campos']);
    }

    public function test_sin_elegir_la_seccion_queda_lisa_y_recta(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->guardar($alfa, [])->assertOk();

        $this->portada('alfa')->assertSee('Hola')->assertDontSee('data-textura=', false)->assertDontSee('data-forma=', false);
    }

    public function test_cada_fondo_y_forma_se_ve_solo_en_su_tienda(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $beta = $this->crearTiendaPublica(['slug' => 'beta']);
        $this->guardar($beta, [])->assertOk();
        $campos = EsquemaBloques::tipo('texto')['campos'];

        foreach (array_keys($campos['textura']['opciones']) as $fondo) {
            $this->guardar($alfa, ['textura' => $fondo])->assertOk();
            $html = $this->portada('alfa');
            $fondo === 'liso' ? $html->assertDontSee('data-textura=', false) : $html->assertSee('data-textura="'.$fondo.'"', false);
        }
        foreach (array_keys($campos['forma']['opciones']) as $forma) {
            $this->guardar($alfa, ['forma' => $forma])->assertOk();
            $html = $this->portada('alfa');
            $forma === 'recta' ? $html->assertDontSee('data-forma=', false) : $html->assertSee('data-forma="'.$forma.'"', false);
        }

        $this->portada('beta')->assertDontSee('data-textura=', false)->assertDontSee('data-forma=', false);
    }

    public function test_un_valor_fuera_de_la_lista_queda_liso_y_recto(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);

        $this->guardar($alfa, ['textura' => 'x" onload="alert(1)', 'forma' => 'onda" style="x'])->assertOk();

        $this->portada('alfa')->assertSee('Hola')
            ->assertDontSee('data-textura=', false)->assertDontSee('data-forma=', false)
            ->assertDontSee('onload="alert(1)', false);
    }
}
