<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El logo de la tienda (pedido del usuario, 02/12/2026: «el logo no se puede
 * editar como debe ser»). Se ajusta en el navegador antes de subirlo
 * (recortar márgenes, acercar, mover y girar, en PNG para no perder la
 * transparencia) y el comercio elige su tamaño en el encabezado. El tamaño
 * sale de una lista blanca; por defecto es el de siempre.
 */
class LogoVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private const COLORES = ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica'];

    private function conLogo(Tienda $tienda, array $vitrina = []): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda))->put(route('panel.apariencia.update'), self::COLORES + [
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
            'vitrina' => $vitrina,
        ]);
    }

    private function portada(string $slug): TestResponse
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_sin_elegir_el_logo_conserva_el_tamano_de_siempre(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $this->conLogo($tienda)->assertSessionHasNoErrors();

        // 03/12/2026, pedido del usuario: «los logos de las tiendas deben ser más vistos». El mediano creció.
        $this->portada('cafe-antigua')->assertSee('data-logo-tamano="mediano"', false)->assertSee('h-12 max-w-56', false);
    }

    public function test_la_portada_muestra_el_logo_de_la_tienda_y_el_dueno_puede_quitarlo(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->conLogo($cafe);

        $this->portada('cafe-antigua')->assertSee('data-logo-portada', false);
        // Sin logo no hay placa vacía.
        $this->portada('textiles-xela')->assertDontSee('data-logo-portada', false);

        $this->actingAs($this->duenoDe($cafe), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode([['tipo' => 'portada', 'ajustes' => ['mostrar_logo' => false]]])])
            ->assertOk();

        $this->portada('cafe-antigua')->assertDontSee('data-logo-portada', false);
    }

    public function test_el_dueno_agranda_su_logo_y_solo_cambia_su_vitrina(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->conLogo($textiles);

        $this->conLogo($cafe, ['logo_tamano' => 'grande'])->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']))->assertSessionHasNoErrors();

        $this->portada('cafe-antigua')->assertSee('data-logo-tamano="grande"', false);
        $this->portada('textiles-xela')->assertSee('data-logo-tamano="mediano"', false);
    }

    public function test_un_tamano_fuera_de_la_lista_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica();

        $this->conLogo($tienda, ['logo_tamano' => 'h-96'])->assertSessionHasErrors('vitrina.logo_tamano');
    }

    public function test_la_apariencia_ofrece_el_editor_el_tamano_y_la_vista_previa(): void
    {
        $tienda = $this->crearTiendaPublica();

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.editor.edit', ['pestana' => 'logo']))->assertOk()
            ->assertSee('data-editor-logo', false)
            ->assertSee('data-dialogo-logo', false)
            ->assertSee('data-logo-vista', false)
            ->assertSee('name="apariencia[vitrina][logo_tamano]"', false)
            ->assertSee('Quitar márgenes');
    }

    /** Desde el 03/12/2026 el logo es una pestaña del editor de la tienda, no otra pantalla. */
    public function test_el_editor_de_la_tienda_trae_la_pestana_del_logo(): void
    {
        $tienda = $this->crearTiendaPublica();

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.editor.edit'))->assertOk()
            ->assertSee('data-pestana="logo"', false)
            ->assertSee('name="apariencia[logo]"', false)
            ->assertDontSee(route('panel.apariencia.edit').'#contacto', false);
    }
}
