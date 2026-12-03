<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Estilos de la portada (03/12/2026, pedido del usuario: «buscar otros estilos
 * de portada que sean más vistosos»). El estilo sale de una lista blanca; una
 * portada guardada antes conserva el de siempre, «Imagen de fondo».
 */
class EstilosPortadaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function guardar(Tienda $tienda, array $ajustes)
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode([['tipo' => 'portada', 'ajustes' => $ajustes + ['titulo' => 'Bienvenidos']]])]);
    }

    private function portada(string $slug)
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_sin_elegir_estilo_la_portada_es_la_de_siempre(): void
    {
        $this->crearTiendaPublica(['slug' => 'alfa']);

        $this->portada('alfa')->assertSee('data-portada-estilo="fondo"', false);
    }

    public function test_cada_estilo_de_la_lista_se_guarda_y_se_ve_solo_en_su_tienda(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->crearTiendaPublica(['slug' => 'beta']);

        $estilos = array_keys(EsquemaBloques::tipo('portada')['campos']['estilo']['opciones']);
        $this->assertContains('dividida', $estilos);
        $this->assertGreaterThanOrEqual(5, count($estilos));

        foreach ($estilos as $estilo) {
            $this->guardar($alfa, ['estilo' => $estilo])->assertOk();
            $this->portada('alfa')->assertSee('data-portada-estilo="'.$estilo.'"', false)->assertSee('Bienvenidos');
            $this->portada('beta')->assertSee('data-portada-estilo="fondo"', false);
        }
    }

    public function test_un_estilo_fuera_de_la_lista_vuelve_al_de_siempre(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);

        $this->guardar($alfa, ['estilo' => 'x" onload="alert(1)'])->assertOk();

        $this->portada('alfa')->assertSee('data-portada-estilo="fondo"', false)->assertDontSee('onload="alert(1)', false);
    }
}
