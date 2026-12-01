<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\Pagina;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Páginas de contenido: se escriben en Markdown y se renderizan con el HTML
 * de entrada escapado (es la única salida sin escapar de la vitrina), el slug
 * es único por tienda con borrado lógico y el acceso cruzado recibe 403.
 */
class PaginasContenidoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function crearPagina(Tienda $tienda, array $datos = []): Pagina
    {
        $this->actingAs($this->duenoDe($tienda))
            ->post(route('panel.paginas.store'), $datos + [
                'titulo' => 'Quiénes somos',
                'contenido' => 'Somos una familia **cafetalera**.',
                'publicada' => '1',
            ])
            ->assertSessionHasNoErrors();

        // La redirección consumiría el aviso "Página creada"; aquí no se sigue, así que se descarta.
        $this->flushSession();

        return $this->enTienda($tienda, fn () => Pagina::latest('id')->firstOrFail());
    }

    public function test_el_contenido_se_guarda_en_markdown_y_el_html_escrito_se_muestra_como_texto(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $escrito = "## Historia\n\nDesde **1950**. <script>alert(1)</script> <img src=x onerror=alert(1)>\n\n"
            .'[truco](javascript:alert(1)) y [nuestra finca](https://cafe.example/finca)';

        $pagina = $this->crearPagina($tienda, ['contenido' => $escrito]);

        // Se guarda tal como lo escribió el comercio: no hay nada que sanear al guardar.
        $this->assertSame($escrito, $pagina->contenido);

        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $pagina->slug]))
            ->assertOk()
            ->assertSee('<h2>Historia</h2>', false)
            ->assertSee('<strong>1950</strong>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('href="https://cafe.example/finca"', false)
            ->assertDontSee('<script>alert', false)
            ->assertDontSee('<img src=x', false)
            ->assertDontSee('href="javascript:', false);
    }

    public function test_el_editor_visual_muestra_el_texto_con_formato_y_sin_html_ejecutable(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pagina = $this->crearPagina($tienda, ['contenido' => "## Historia\n\nDesde **1950**. <script>alert(1)</script> [truco](javascript:alert(1))"]);

        // El editor parte del mismo HTML que ve el comprador: el de RenderizadorMarkdown.
        $this->get(route('panel.paginas.edit', $pagina))->assertOk()
            ->assertSee('data-editor-visual="campo-contenido"', false)
            ->assertSee('contenteditable', false)
            ->assertSee('<h2>Historia</h2>', false)
            ->assertSee('<strong>1950</strong>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertDontSee('href="javascript:', false);

        // Una página nueva abre el editor vacío y la vista previa a un lado.
        $this->get(route('panel.paginas.create'))->assertOk()
            ->assertSee('data-editor-visual="campo-contenido"', false)
            ->assertSee('data-vista-previa-pagina', false);
    }

    public function test_los_parrafos_y_saltos_de_linea_se_respetan(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $pagina = $this->crearPagina($tienda, ['contenido' => "Enviamos a toda Guatemala.\n\nPolítica de cambios: 8 días & < 3 usos"]);

        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $pagina->slug]))
            ->assertSee('<p>Enviamos a toda Guatemala.</p>', false)
            ->assertSee('<p>Política de cambios: 8 días &amp; &lt; 3 usos</p>', false);
    }

    public function test_la_vista_previa_renderiza_sin_guardar_y_solo_para_quien_edita(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))
            ->post(route('panel.paginas.vista-previa'), ['titulo' => 'Envíos', 'contenido' => '**Rápido** <script>x</script>'])
            ->assertOk()
            ->assertSee('<strong>Rápido</strong>', false)
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>x', false);

        $this->enTienda($tienda, fn () => $this->assertSame(0, Pagina::count()));

        $this->actingAs($this->crearEmpleado($tienda))
            ->post(route('panel.paginas.vista-previa'), ['titulo' => 'x', 'contenido' => 'x'])
            ->assertForbidden();
    }

    public function test_solo_la_vista_previa_del_recuadro_se_deja_enmarcar_y_acepta_texto_vacio(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->actingAs($this->duenoDe($tienda));

        $this->post(route('panel.paginas.vista-previa', ['marco' => 1]), ['titulo' => 'Envíos', 'contenido' => ''])
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('aquí verá cómo queda');

        $this->post(route('panel.paginas.vista-previa'), ['titulo' => 'Envíos', 'contenido' => 'Hola'])
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_la_migracion_convierte_a_markdown_las_paginas_guardadas_en_html(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $antiguas = collect([$cafe, $textiles])->map(fn (Tienda $tienda) => $this->enTienda($tienda, function () {
            $pagina = new Pagina(['titulo' => 'Envíos', 'contenido' => 'x', 'publicada' => true]);
            $pagina->slug = 'envios';
            $pagina->contenido = '<h2>Envíos</h2><p>A <strong>toda</strong> Guatemala.</p><ul><li>Capital</li></ul>';
            $pagina->save();

            return $pagina;
        }));
        $this->enTienda($cafe, fn () => $antiguas[0]->delete());

        (require database_path('migrations/2026_11_28_000001_convertir_paginas_a_markdown.php'))->up();

        foreach ([[$cafe, $antiguas[0]], [$textiles, $antiguas[1]]] as [$tienda, $pagina]) {
            $this->enTienda($tienda, fn () => $this->assertSame(
                "## Envíos\n\nA **toda** Guatemala.\n\n- Capital",
                Pagina::withTrashed()->find($pagina->id)->contenido,
            ));
        }
    }

    public function test_solo_las_paginas_publicadas_se_ven_en_la_vitrina(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $publicada = $this->crearPagina($tienda, ['titulo' => 'Envíos']);
        $borrador = $this->crearPagina($tienda, ['titulo' => 'Política interna', 'publicada' => '0']);

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertSee('Envíos')
            ->assertDontSee('Política interna');
        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $publicada->slug]))->assertOk();
        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $borrador->slug]))->assertNotFound();
    }

    public function test_la_pagina_de_otra_tienda_no_se_ve_por_la_url_de_esta(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $pagina = $this->crearPagina($textiles, ['titulo' => 'Nuestras tejedoras']);

        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $pagina->slug]))->assertNotFound();
    }

    public function test_editar_o_borrar_una_pagina_ajena_recibe_403(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $ajena = $this->crearPagina($textiles, ['titulo' => 'Nuestras tejedoras']);
        $intruso = $this->duenoDe($cafe);

        $this->actingAs($intruso)->get(route('panel.paginas.index'))->assertOk()->assertDontSee('Nuestras tejedoras');
        $this->actingAs($intruso)->get(route('panel.paginas.edit', $ajena->id))->assertForbidden();
        $this->actingAs($intruso)->put(route('panel.paginas.update', $ajena->id), ['titulo' => 'Robada', 'contenido' => 'x'])->assertForbidden();
        $this->actingAs($intruso)->delete(route('panel.paginas.destroy', $ajena->id))->assertForbidden();

        $this->enTienda($textiles, fn () => $this->assertSame('Nuestras tejedoras', Pagina::find($ajena->id)->titulo));
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::AccesoDenegado)->where('actor_id', $intruso->id)->exists());
    }

    public function test_el_slug_se_libera_al_borrar_y_es_independiente_por_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $primera = $this->crearPagina($cafe, ['titulo' => 'Envíos']);
        $this->assertSame('envios', $primera->slug);
        $this->assertSame('envios', $this->crearPagina($textiles, ['titulo' => 'Envíos'])->slug);
        $this->assertSame('envios-2', $this->crearPagina($cafe, ['titulo' => 'Envíos'])->slug);

        $this->actingAs($this->duenoDe($cafe))->delete(route('panel.paginas.destroy', $primera->id))->assertRedirect();

        $this->enTienda($cafe, function () use ($primera) {
            $this->assertSoftDeleted(Pagina::withTrashed()->find($primera->id));
        });
        $this->assertSame('envios', $this->crearPagina($cafe, ['titulo' => 'Envíos', 'slug' => 'envios'])->slug);
    }

    public function test_el_administrador_gestiona_paginas_y_el_empleado_solo_consulta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pagina = $this->crearPagina($tienda);
        $administrador = User::factory()->for($tienda)->state(['rol' => RolUsuario::Administrador])->conDosFactores()->create();
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($administrador)->put(route('panel.paginas.update', $pagina->id), [
            'titulo' => 'Quiénes somos', 'contenido' => 'Contenido *actualizado*', 'publicada' => '1',
        ])->assertRedirect();
        $this->enTienda($tienda, fn () => $this->assertSame('Contenido *actualizado*', Pagina::find($pagina->id)->contenido));

        $this->actingAs($empleado)->get(route('panel.paginas.index'))->assertOk();
        $this->actingAs($empleado)->get(route('panel.paginas.create'))->assertForbidden();
        $this->actingAs($empleado)->put(route('panel.paginas.update', $pagina->id), ['titulo' => 'x', 'contenido' => 'x'])->assertForbidden();
    }
}
