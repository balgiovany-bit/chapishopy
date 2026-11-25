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
 * Páginas de contenido: el HTML se sanea con lista blanca al guardar (es la
 * única salida sin escapar de la vitrina), el slug es único por tienda con
 * borrado lógico y el acceso cruzado recibe 403 en el panel.
 */
class PaginasContenidoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function crearPagina(Tienda $tienda, array $datos = []): Pagina
    {
        $this->actingAs($this->duenoDe($tienda))
            ->post(route('panel.paginas.store'), $datos + [
                'titulo' => 'Quiénes somos',
                'contenido' => '<p>Somos una familia cafetalera.</p>',
                'publicada' => '1',
            ])
            ->assertSessionHasNoErrors();

        // La redirección consumiría el aviso "Página creada"; aquí no se sigue, así que se descarta.
        $this->flushSession();

        return $this->enTienda($tienda, fn () => Pagina::latest('id')->firstOrFail());
    }

    public function test_el_contenido_se_sanea_al_guardar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $pagina = $this->crearPagina($tienda, [
            'contenido' => '<h2 onclick="robar()">Historia</h2><script>alert(1)</script>'
                .'<p style="background:url(x)">Desde <strong>1950</strong> <img src=x onerror=alert(1)></p>'
                .'<a href="javascript:alert(1)">truco</a> <a href="https://cafe.example/finca">finca</a>'
                .'<iframe src="https://malo.example"></iframe>',
        ]);

        $this->assertSame(
            '<h2>Historia</h2><p>Desde <strong>1950</strong> </p>truco <a href="https://cafe.example/finca" rel="nofollow noopener noreferrer">finca</a>',
            $pagina->contenido,
        );

        $this->get(route('vitrina.pagina', ['tienda' => 'cafe-antigua', 'pagina' => $pagina->slug]))
            ->assertOk()
            ->assertSee('<strong>1950</strong>', false)
            ->assertDontSee('<script', false)
            ->assertDontSee('onerror', false);
    }

    public function test_el_texto_sin_etiquetas_se_convierte_en_parrafos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $pagina = $this->crearPagina($tienda, ['contenido' => "Enviamos a toda Guatemala.\nDe lunes a viernes.\n\nPolítica de cambios: 8 días & < 3 usos"]);

        $this->assertSame('<p>Enviamos a toda Guatemala.<br>De lunes a viernes.</p><p>Política de cambios: 8 días &amp; &lt; 3 usos</p>', $pagina->contenido);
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
            'titulo' => 'Quiénes somos', 'contenido' => '<p>Actualizado</p>', 'publicada' => '1',
        ])->assertRedirect();
        $this->enTienda($tienda, fn () => $this->assertSame('<p>Actualizado</p>', Pagina::find($pagina->id)->contenido));

        $this->actingAs($empleado)->get(route('panel.paginas.index'))->assertOk();
        $this->actingAs($empleado)->get(route('panel.paginas.create'))->assertForbidden();
        $this->actingAs($empleado)->put(route('panel.paginas.update', $pagina->id), ['titulo' => 'x', 'contenido' => 'x'])->assertForbidden();
    }
}
