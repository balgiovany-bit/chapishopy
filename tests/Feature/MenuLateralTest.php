<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El menú lateral se puede ocultar en la computadora y, durante una sesión de
 * soporte, empieza debajo de la barra del cronómetro en lugar de quedar tapado.
 */
class MenuLateralTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_el_panel_ofrece_ocultar_el_menu_y_nace_visible(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('data-menu-lateral="visible"', false)
            ->assertSee('data-menu-ocultar', false)
            ->assertSee('Ocultar menú');
    }

    public function test_el_panel_recuerda_el_menu_oculto(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->withUnencryptedCookie('menu_lateral', 'oculto')->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('data-menu-lateral="oculto"', false);
    }

    public function test_un_valor_desconocido_de_la_cookie_deja_el_menu_visible(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->withUnencryptedCookie('menu_lateral', '"><script>')->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('data-menu-lateral="visible"', false)
            ->assertDontSee('"><script>', false);
    }

    public function test_la_plataforma_tambien_oculta_el_menu(): void
    {
        $admin = $this->crearAdministrador();

        $this->actingAs($admin, 'plataforma')->get(route('plataforma.inicio'))
            ->assertOk()
            ->assertSee('data-menu-ocultar', false)
            ->assertSee('data-menu-lateral="visible"', false);

        $this->actingAs($admin, 'plataforma')->withUnencryptedCookie('menu_lateral', 'oculto')->get(route('plataforma.inicio'))
            ->assertSee('data-menu-lateral="oculto"', false);
    }

    public function test_en_soporte_el_menu_empieza_debajo_de_la_barra(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => 'Ticket 9: revisar el menú lateral con la barra de soporte']);

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('data-barra-soporte', false)
            ->assertSee('top-(--alto-soporte)', false)
            ->assertDontSee('lg:top-0 lg:h-screen', false);
    }
}
