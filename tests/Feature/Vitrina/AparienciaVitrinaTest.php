<?php

namespace Tests\Feature\Vitrina;

use App\Enums\PlantillaVitrina;
use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Personalización sin ejecución de código: colores hexadecimales inyectados
 * como variables CSS, plantilla de un enum, logo y banner validados por
 * contenido.
 */
class AparienciaVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function apariencia(Tienda $tienda): TiendaApariencia
    {
        return $this->enTienda($tienda, fn () => TiendaApariencia::firstOrFail());
    }

    private function configurar(Tienda $tienda, array $datos): void
    {
        $this->enTienda($tienda, fn () => TiendaApariencia::firstOrFail()->forceFill($datos)->save());
    }

    public function test_dos_tiendas_muestran_apariencias_distintas(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->configurar($cafe, ['plantilla' => PlantillaVitrina::Clasica, 'color_primario' => '#17644E', 'color_secundario' => '#FBB324']);
        $this->configurar($textiles, ['plantilla' => PlantillaVitrina::Moderna, 'color_primario' => '#7C2D12', 'color_secundario' => '#1D4ED8']);

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('data-plantilla="clasica"', false)
            ->assertSee('--color-tienda: #17644E;', false)
            ->assertDontSee('#7C2D12', false);

        $this->get(route('vitrina.portada', ['tienda' => 'textiles-xela']))
            ->assertOk()
            ->assertSee('data-plantilla="moderna"', false)
            ->assertSee('--color-tienda: #7C2D12;', false)
            ->assertSee('--color-tienda-secundario: #1D4ED8;', false)
            ->assertDontSee('#17644E', false);
    }

    public function test_las_variables_de_color_van_en_un_bloque_con_nonce(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $respuesta = $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk();

        preg_match("/'nonce-([^']+)'/", $respuesta->headers->get('Content-Security-Policy'), $coincidencia);
        $this->assertNotEmpty($coincidencia, 'La CSP debe llevar nonce.');
        $respuesta->assertSee('<style nonce="'.$coincidencia[1].'">', false);
        // Ningún estilo en línea: la CSP lo bloquearía.
        $this->assertStringNotContainsString(' style="', $respuesta->getContent());
    }

    public function test_el_dueno_cambia_colores_plantilla_logo_y_banner(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))
            ->put(route('panel.apariencia.update'), [
                'color_primario' => '#0f766e',
                'color_secundario' => '#B45309',
                'plantilla' => 'minimalista',
                'mostrar_marca_plataforma' => '1',
                'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
                'banner' => UploadedFile::fake()->image('banner.jpg', 1600, 500),
            ])
            ->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']))
            ->assertSessionHasNoErrors();

        $apariencia = $this->apariencia($tienda);
        $this->assertSame('#0F766E', $apariencia->color_primario);
        $this->assertSame('#B45309', $apariencia->color_secundario);
        $this->assertSame(PlantillaVitrina::Minimalista, $apariencia->plantilla);
        $this->assertStringStartsWith('tiendas/'.$tienda->id.'/apariencia/', $apariencia->logo_public_id);
        $this->assertStringStartsWith('tiendas/'.$tienda->id.'/apariencia/', $apariencia->banner_public_id);

        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertSee('data-plantilla="minimalista"', false);
    }

    public function test_un_color_que_no_es_hexadecimal_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);

        foreach (['red', '#FFF', '#12345G', '#123456;} body{display:none', '#123456</style><script>alert(1)</script>', 'url(javascript:x)'] as $malicioso) {
            $this->actingAs($dueno)
                ->put(route('panel.apariencia.update'), ['color_primario' => $malicioso, 'color_secundario' => '#FBB324', 'plantilla' => 'clasica'])
                ->assertSessionHasErrors('color_primario');
        }

        $this->assertSame('#17644E', $this->apariencia($tienda)->color_primario);
    }

    public function test_una_plantilla_fuera_del_enum_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        foreach (['../../../.env', 'panel.tablero', 'Clasica', 'errors.500'] as $plantilla) {
            $this->actingAs($this->duenoDe($tienda))
                ->put(route('panel.apariencia.update'), ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => $plantilla])
                ->assertSessionHasErrors('plantilla');
        }
    }

    public function test_un_svg_no_se_acepta_como_logo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $svg = UploadedFile::fake()->createWithContent('logo.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($this->duenoDe($tienda))
            ->put(route('panel.apariencia.update'), ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'logo' => $svg])
            ->assertSessionHasErrors('logo');

        $this->assertNull($this->apariencia($tienda)->logo_public_id);
    }

    public function test_el_empleado_y_el_administrador_no_cambian_la_apariencia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);
        $administrador = User::factory()->for($tienda)->state(['rol' => RolUsuario::Administrador])->create();
        $datos = ['color_primario' => '#000000', 'color_secundario' => '#000000', 'plantilla' => 'moderna'];

        $this->actingAs($empleado)->get(route('panel.apariencia.edit'))->assertForbidden();
        $this->actingAs($empleado)->put(route('panel.apariencia.update'), $datos)->assertForbidden();
        $this->actingAs($administrador)->put(route('panel.apariencia.update'), $datos)->assertForbidden();

        $this->assertSame('#17644E', $this->apariencia($tienda)->color_primario);
    }

    public function test_la_apariencia_ignora_un_tienda_id_enviado_en_el_formulario(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);

        $this->actingAs($this->duenoDe($cafe))
            ->put(route('panel.apariencia.update'), [
                'tienda_id' => $textiles->id,
                'color_primario' => '#111111',
                'color_secundario' => '#222222',
                'plantilla' => 'moderna',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('#111111', $this->apariencia($cafe)->color_primario);
        $this->assertSame('#17644E', $this->apariencia($textiles)->color_primario);
    }
}
