<?php

namespace Tests\Feature\Panel;

use App\Models\Tienda;
use App\Servicios\Panel\PreferenciasPanel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Panel oscuro y letra grande (05/12/2026): preferencia de cada persona en su
 * navegador, sin tablas. Va en dos cookies que el servidor lee para pintar el
 * <html> ya con el tema, sin parpadeo. Solo valores de una lista blanca; la
 * vitrina de la tienda no cambia.
 */
class PreferenciasPanelTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    protected function setUp(): void
    {
        parent::setUp();
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->crearTiendaPublica(['slug' => 'beta']);
    }

    public function test_sin_preferencias_el_panel_es_claro_y_con_letra_normal(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.inicio'))
            ->assertOk()
            ->assertDontSee('data-tema=', false)
            ->assertDontSee('data-letra=', false)
            ->assertSee('data-preferencia-panel="tema" data-valor="oscuro" aria-pressed="false"', false)
            ->assertSee('data-preferencia-panel="letra" data-valor="grande" aria-pressed="false"', false)
            ->assertSee('Modo oscuro')
            ->assertSee('Letra grande');
    }

    public function test_la_pagina_nace_con_las_preferencias_del_navegador(): void
    {
        $this->withUnencryptedCookie(PreferenciasPanel::COOKIE_TEMA, 'oscuro')
            ->withUnencryptedCookie(PreferenciasPanel::COOKIE_LETRA, 'grande')
            ->actingAs($this->duenoDe($this->alfa), 'web')
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('<html lang="es" class="h-full scroll-smooth" data-tema="oscuro" data-letra="grande">', false)
            ->assertSee('data-preferencia-panel="tema" data-valor="oscuro" aria-pressed="true"', false)
            ->assertSee('data-preferencia-panel="letra" data-valor="grande" aria-pressed="true"', false);
    }

    public function test_es_de_cada_persona_no_solo_del_dueno(): void
    {
        $this->withUnencryptedCookie(PreferenciasPanel::COOKIE_LETRA, 'grande')
            ->actingAs($this->crearEmpleado($this->alfa), 'web')
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('data-letra="grande"', false)
            ->assertDontSee('data-tema=', false);
    }

    public function test_un_valor_raro_en_la_cookie_se_ignora(): void
    {
        $this->withUnencryptedCookie(PreferenciasPanel::COOKIE_TEMA, '"><script>alert(1)</script>')
            ->withUnencryptedCookie(PreferenciasPanel::COOKIE_LETRA, 'enorme')
            ->actingAs($this->duenoDe($this->alfa), 'web')
            ->get(route('panel.inicio'))
            ->assertOk()
            ->assertDontSee('data-tema=', false)
            ->assertDontSee('data-letra=', false)
            ->assertDontSee('<script>alert(1)', false);

        $this->assertSame(['tema' => null, 'letra' => null], PreferenciasPanel::desde(request()));
    }

    public function test_la_vitrina_no_cambia_con_las_preferencias_del_panel(): void
    {
        $this->withUnencryptedCookie(PreferenciasPanel::COOKIE_TEMA, 'oscuro')
            ->withUnencryptedCookie(PreferenciasPanel::COOKIE_LETRA, 'grande')
            ->get(route('vitrina.portada', ['tienda' => 'alfa']))
            ->assertOk()
            ->assertDontSee('data-tema=', false)
            ->assertDontSee('data-letra=', false);
    }
}
