<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El nombre de la plataforma (APP_NAME) y su lema (PLATAFORMA_LEMA) salen de
 * la configuración: cambiar la marca es cambiar dos valores, no las vistas.
 */
class MarcaPlataformaTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_y_el_ingreso_muestran_el_nombre_y_el_lema_configurados(): void
    {
        config(['app.name' => 'Marca de prueba', 'plataforma.lema' => 'Lema de prueba']);

        foreach ([route('inicio'), route('panel.ingresar'), route('registro.create')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('Marca de prueba')
                ->assertSee('Lema de prueba')
                ->assertDontSee('Tienda Universal');
        }
    }

    public function test_la_marca_por_defecto_es_tuti(): void
    {
        $this->assertSame('Tu Tienda Universal Guatemala', config('plataforma.lema'));
        $this->assertStringContainsString('APP_NAME="TUTI"', file_get_contents(base_path('.env.example')));
        $this->assertStringContainsString('APP_NAME="TUTI"', file_get_contents(base_path('.env.docker.example')));
    }
}
