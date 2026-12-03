<?php

namespace Tests\Feature\Vitrina;

use App\Models\Pagina;
use App\Models\Tienda;
use App\Servicios\Vitrina\Bloques\Disenos;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Diseños listos para páginas secundarias (03/12/2026, pedido del usuario:
 * «diseños de página listos»): «Sobre nosotros», «Cómo comprar», «Promoción»
 * y «Contacto». El editor de una página ofrece estos; el de la página de
 * inicio y el asistente siguen con los suyos.
 */
class DisenosPaginaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function paginaConSecciones(Tienda $tienda): Pagina
    {
        $this->actingAs($this->duenoDe($tienda), 'web')->post(route('panel.paginas.store'), [
            'titulo' => 'Quiénes somos', 'modo' => 'secciones', 'publicada' => '1',
        ])->assertSessionHasNoErrors();

        return $this->enTienda($tienda, fn () => Pagina::where('titulo', 'Quiénes somos')->sole());
    }

    public function test_cada_diseno_de_pagina_usa_secciones_que_existen(): void
    {
        $paginas = Disenos::paginas();
        $this->assertGreaterThanOrEqual(4, count($paginas));
        $this->assertSame([], array_intersect_key($paginas, Disenos::todos()), 'Las claves no se repiten con las de inicio');

        foreach ($paginas as $clave => $diseno) {
            $bloques = Disenos::bloques($clave);
            $this->assertCount(count($diseno['bloques']), $bloques, $clave);
            foreach ($bloques as $bloque) {
                $this->assertTrue(EsquemaBloques::existe($bloque['tipo']), "{$clave}: {$bloque['tipo']}");
            }
        }
    }

    public function test_el_editor_de_una_pagina_ofrece_los_disenos_de_pagina_y_el_de_inicio_los_suyos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'alfa']);
        $pagina = $this->paginaConSecciones($tienda);

        $dePagina = $this->get(route('panel.paginas.secciones.edit', $pagina))->assertOk()->viewData('datosEditor')['disenos'];
        $this->assertArrayHasKey('nosotros', $dePagina);
        $this->assertArrayNotHasKey('impacto', $dePagina);

        $deInicio = $this->get(route('panel.editor.edit'))->assertOk()->viewData('datosEditor')['disenos'];
        $this->assertArrayHasKey('impacto', $deInicio);
        $this->assertArrayNotHasKey('nosotros', $deInicio);
    }

    public function test_un_diseno_de_pagina_guardado_se_ve_en_la_vitrina(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->crearTiendaPublica(['slug' => 'beta']);
        $pagina = $this->paginaConSecciones($tienda);

        $this->putJson(route('panel.paginas.secciones.update', $pagina), ['bloques' => json_encode(Disenos::bloques('nosotros'))])->assertOk();

        $html = $this->get(route('vitrina.pagina', ['tienda' => 'alfa', 'pagina' => $pagina->slug]))->assertOk();
        foreach (Disenos::bloques('nosotros') as $bloque) {
            $html->assertSee('data-tipo="'.$bloque['tipo'].'"', false);
        }
    }
}
