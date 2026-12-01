<?php

namespace Tests\Feature\Vitrina;

use App\Models\Pagina;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Páginas secundarias armadas con secciones (galería, texto, preguntas…) con
 * el mismo editor visual de la página de inicio, sin HTML ni Markdown. Las de
 * texto simple siguen igual. Una tienda no abre ni edita las de otra.
 */
class PaginasConSeccionesTest extends TestCase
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

    private function crearPaginaConSecciones(Tienda $tienda, string $titulo): Pagina
    {
        $this->actingAs($this->duenoDe($tienda), 'web')->post(route('panel.paginas.store'), [
            'titulo' => $titulo, 'modo' => 'secciones', 'publicada' => '1',
        ])->assertSessionHasNoErrors();

        $pagina = $this->enTienda($tienda, fn () => Pagina::where('titulo', $titulo)->sole());
        $this->assertNotNull($pagina->secciones);

        return $pagina;
    }

    private function bloques(string $titulo): array
    {
        return [['tipo' => 'texto', 'ajustes' => ['titulo' => $titulo, 'texto' => 'Somos una familia de caficultores.']]];
    }

    public function test_el_dueno_crea_una_pagina_con_secciones_la_edita_y_la_vitrina_la_muestra(): void
    {
        $this->actingAs($this->duenoDe($this->alfa))->post(route('panel.paginas.store'), [
            'titulo' => 'Nuestra historia', 'modo' => 'secciones', 'publicada' => '1',
        ])->assertRedirect();
        $pagina = $this->enTienda($this->alfa, fn () => Pagina::where('titulo', 'Nuestra historia')->sole());

        $this->get(route('panel.paginas.secciones.edit', $pagina))->assertOk()
            ->assertSee('Nuestra historia')
            ->assertSee('data-datos-editor', false);

        $this->putJson(route('panel.paginas.secciones.update', $pagina), ['bloques' => json_encode($this->bloques('Desde 1952'))])
            ->assertOk()->assertJsonPath('bloques.0.tipo', 'texto');

        $this->get(route('vitrina.pagina', ['tienda' => 'alfa', 'pagina' => $pagina->slug]))->assertOk()
            ->assertSee('Nuestra historia')
            ->assertSee('Desde 1952')
            ->assertSee('Somos una familia de caficultores.');
    }

    public function test_la_vista_previa_pinta_el_borrador_sin_guardarlo(): void
    {
        $pagina = $this->crearPaginaConSecciones($this->alfa, 'Galería');

        $this->post(route('panel.paginas.secciones.vista-previa', $pagina), ['bloques' => json_encode($this->bloques('Borrador sin guardar'))])
            ->assertOk()->assertSee('Borrador sin guardar');

        $this->get(route('vitrina.pagina', ['tienda' => 'alfa', 'pagina' => $pagina->slug]))->assertOk()
            ->assertDontSee('Borrador sin guardar');
    }

    public function test_las_paginas_de_texto_simple_siguen_igual(): void
    {
        $this->actingAs($this->duenoDe($this->alfa))->post(route('panel.paginas.store'), [
            'titulo' => 'Envíos', 'modo' => 'texto', 'contenido' => 'Enviamos a **toda** Guatemala.', 'publicada' => '1',
        ])->assertSessionHasNoErrors();
        $pagina = $this->enTienda($this->alfa, fn () => Pagina::where('titulo', 'Envíos')->sole());

        $this->assertNull($pagina->secciones);
        $this->get(route('vitrina.pagina', ['tienda' => 'alfa', 'pagina' => $pagina->slug]))->assertOk()
            ->assertSee('<strong>toda</strong>', false);
    }

    public function test_una_tienda_no_abre_ni_edita_las_secciones_de_otra(): void
    {
        $ajena = $this->crearPaginaConSecciones($this->beta, 'Ajena');

        $this->actingAs($this->duenoDe($this->alfa), 'web');
        $this->get(route('panel.paginas.secciones.edit', $ajena))->assertForbidden();
        $this->putJson(route('panel.paginas.secciones.update', $ajena), ['bloques' => json_encode($this->bloques('Intruso'))])->assertForbidden();
        $this->post(route('panel.paginas.secciones.vista-previa', $ajena), ['bloques' => json_encode($this->bloques('Intruso'))])->assertForbidden();

        $this->get(route('vitrina.pagina', ['tienda' => 'beta', 'pagina' => $ajena->slug]))->assertOk()->assertDontSee('Intruso');
    }

    public function test_el_empleado_no_edita_las_secciones(): void
    {
        $pagina = $this->crearPaginaConSecciones($this->alfa, 'Galería');

        $this->actingAs($this->crearEmpleado($this->alfa), 'web')
            ->get(route('panel.paginas.secciones.edit', $pagina))->assertForbidden();
    }

    public function test_la_lista_separa_la_pagina_principal_de_las_secundarias(): void
    {
        $this->crearPaginaConSecciones($this->alfa, 'Galería');

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.paginas.index'))->assertOk()
            ->assertSeeInOrder(['Página principal', route('panel.editor.edit'), 'Páginas secundarias', 'Galería']);
    }
}
