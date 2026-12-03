<?php

namespace Tests\Feature\Vitrina;

use App\Enums\RolUsuario;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Contenido\QuitadorFondoLogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Presentación del logo (pedido del usuario, 03/12/2026: «el logo tiene un
 * fondo y no se ve estético», «que se pueda elegir el contorno»). El dueño
 * elige forma, placa detrás, contorno y su color, todo de listas blancas, y
 * puede quitar el fondo liso de su logo: eso crea una imagen nueva que se
 * aplica al guardar, como una subida.
 */
class PresentacionLogoTest extends TestCase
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

    private function conLogo(Tienda $tienda): string
    {
        $logo = 'tiendas/'.$tienda->id.'/apariencia/'.str_repeat('a', 26);
        $this->enTienda($tienda, fn () => TiendaApariencia::firstOrCreate([])->fill(['logo_public_id' => $logo])->save());

        return $logo;
    }

    private function guardarVitrina(Tienda $tienda, array $vitrina): TestResponse
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')->putJson(route('panel.editor.update'), [
            'bloques' => json_encode([['tipo' => 'texto', 'ajustes' => ['titulo' => 'Hola']]]),
            'apariencia' => ['color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica', 'vitrina' => $vitrina],
        ]);
    }

    private function portada(string $slug): TestResponse
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    /** PNG con fondo liso $fondo y un rectángulo $color en el centro. */
    private function png(array $fondo, array $color, bool $ruido = false): string
    {
        $imagen = imagecreatetruecolor(200, 100);
        imagefill($imagen, 0, 0, imagecolorallocate($imagen, ...$fondo));
        if ($ruido) {
            for ($x = 0; $x < 200; $x++) {
                imageline($imagen, $x, 0, $x, 99, imagecolorallocate($imagen, $x, 255 - $x, ($x * 7) % 255));
            }
        }
        imagefilledrectangle($imagen, 80, 30, 119, 69, imagecolorallocate($imagen, ...$color));
        ob_start();
        imagepng($imagen);

        return (string) ob_get_clean();
    }

    public function test_sin_elegir_nada_el_logo_se_ve_como_siempre(): void
    {
        $this->conLogo($this->alfa);

        $this->portada('alfa')
            ->assertSee('data-logo-forma="original"', false)
            ->assertSee('h-12 max-w-56 sm:h-14 sm:max-w-64 w-auto object-contain"', false)
            ->assertDontSee('ring-tienda', false);
    }

    public function test_el_dueno_elige_circulo_placa_y_contorno_solo_en_su_tienda(): void
    {
        $this->conLogo($this->alfa);
        $this->conLogo($this->beta);

        $this->guardarVitrina($this->alfa, ['logo_forma' => 'circulo', 'logo_marco' => 'blanco', 'logo_contorno' => 'fino', 'logo_contorno_color' => 'secundario'])
            ->assertOk();

        $this->portada('alfa')
            ->assertSee('data-logo-forma="circulo"', false)
            ->assertSee('aspect-square rounded-full object-cover', false)
            ->assertSee('bg-white p-1', false)
            ->assertSee('ring-2 ring-tienda-secundario', false);
        $this->portada('beta')->assertSee('data-logo-forma="original"', false)->assertDontSee('rounded-full object-cover', false);
    }

    public function test_un_contorno_sin_grosor_no_pinta_nada(): void
    {
        $this->conLogo($this->alfa);
        $this->guardarVitrina($this->alfa, ['logo_contorno' => 'ninguno', 'logo_contorno_color' => 'oscuro'])->assertOk();

        $this->portada('alfa')->assertDontSee('ring-stone-900', false);
    }

    public function test_valores_fuera_de_la_lista_se_rechazan(): void
    {
        $this->guardarVitrina($this->alfa, ['logo_forma' => 'estrella', 'logo_contorno_color' => 'red; background:url(x)'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['apariencia.vitrina.logo_forma', 'apariencia.vitrina.logo_contorno_color']);
    }

    public function test_el_editor_trae_las_opciones_de_presentacion(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.editor.edit'))
            ->assertOk()
            ->assertSee('name="apariencia[vitrina][logo_forma]"', false)
            ->assertSee('name="apariencia[vitrina][logo_marco]"', false)
            ->assertSee('name="apariencia[vitrina][logo_contorno]"', false)
            ->assertSee('name="apariencia[vitrina][logo_contorno_color]"', false)
            ->assertSee('data-quitar-fondo', false);
    }

    public function test_quitar_el_fondo_vuelve_transparente_el_color_liso_y_recorta_el_margen(): void
    {
        $resultado = app(QuitadorFondoLogo::class)->procesar($this->png([31, 42, 44], [212, 175, 55]));

        $this->assertNotNull($resultado);
        $imagen = imagecreatefromstring($resultado);
        // Recortado al dibujo (40 × 40) con un margen pequeño.
        $this->assertLessThanOrEqual(50, imagesx($imagen));
        $this->assertGreaterThanOrEqual(40, imagesx($imagen));
        // Esquina transparente, centro opaco y del mismo color.
        $this->assertSame(127, (imagecolorat($imagen, 0, 0) >> 24) & 0x7F);
        $centro = imagecolorat($imagen, intdiv(imagesx($imagen), 2), intdiv(imagesy($imagen), 2));
        $this->assertSame(0, ($centro >> 24) & 0x7F);
        $this->assertSame([212, 175, 55], [($centro >> 16) & 0xFF, ($centro >> 8) & 0xFF, $centro & 0xFF]);
    }

    public function test_un_fondo_que_no_es_liso_no_se_toca(): void
    {
        $this->assertNull(app(QuitadorFondoLogo::class)->procesar($this->png([0, 0, 0], [212, 175, 55], ruido: true)));
        $this->assertNull(app(QuitadorFondoLogo::class)->procesar('no es una imagen'));
    }

    public function test_quitar_el_fondo_crea_un_logo_nuevo_que_se_aplica_al_guardar(): void
    {
        $logo = $this->conLogo($this->alfa);
        $almacen = Mockery::mock(AlmacenImagenes::class);
        $almacen->shouldReceive('contenido')->once()->with($logo)->andReturn($this->png([31, 42, 44], [212, 175, 55]));
        $almacen->shouldReceive('subir')->once()
            ->withArgs(fn (UploadedFile $archivo, string $carpeta) => $carpeta === 'tiendas/'.$this->alfa->id.'/apariencia'
                && imagecreatefromstring((string) $archivo->getContent()) !== false)
            ->andReturn('tiendas/'.$this->alfa->id.'/apariencia/'.str_repeat('b', 26));
        $almacen->shouldReceive('url')->andReturn('https://imagenes.test/logo.png');
        $this->app->instance(AlmacenImagenes::class, $almacen);

        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->postJson(route('panel.editor.logo-sin-fondo'), ['logo' => $logo])
            ->assertOk()
            ->assertJson(['public_id' => 'tiendas/'.$this->alfa->id.'/apariencia/'.str_repeat('b', 26)])
            ->assertJsonStructure(['url', 'grande']);

        $this->assertSame($logo, $this->enTienda($this->alfa, fn () => TiendaApariencia::first()->logo_public_id), 'No se aplica hasta guardar');
    }

    public function test_no_quita_el_fondo_de_un_logo_ajeno_ni_deja_entrar_a_un_empleado(): void
    {
        $ajeno = $this->conLogo($this->beta);

        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->postJson(route('panel.editor.logo-sin-fondo'), ['logo' => $ajeno])
            ->assertUnprocessable()->assertJsonValidationErrors('logo');

        $empleado = $this->crearEmpleado($this->alfa, ['rol' => RolUsuario::Empleado]);
        $this->actingAs($empleado, 'web')
            ->postJson(route('panel.editor.logo-sin-fondo'), ['logo' => $this->conLogo($this->alfa)])
            ->assertForbidden();
    }

    public function test_si_el_fondo_no_es_liso_lo_explica_sin_crear_nada(): void
    {
        $logo = $this->conLogo($this->alfa);
        $almacen = Mockery::mock(AlmacenImagenes::class);
        $almacen->shouldReceive('contenido')->once()->andReturn($this->png([0, 0, 0], [212, 175, 55], ruido: true));
        $almacen->shouldNotReceive('subir');
        $this->app->instance(AlmacenImagenes::class, $almacen);

        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->postJson(route('panel.editor.logo-sin-fondo'), ['logo' => $logo])
            ->assertUnprocessable()
            ->assertJsonPath('mensaje', fn (string $mensaje) => str_contains($mensaje, 'un solo color'));
    }
}
