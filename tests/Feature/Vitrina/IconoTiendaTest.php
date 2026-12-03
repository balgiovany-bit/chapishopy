<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Pedido del usuario (03/12/2026): el logo de la tienda también es el ícono
 * de la pestaña. Se hace una versión cuadrada (el logo es ancho) para que no
 * se deforme; sin logo queda el quetzal de la plataforma.
 */
class IconoTiendaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(AlmacenLocal::DISCO);
        $this->app->instance(AlmacenImagenes::class, new AlmacenLocal);
    }

    private function subirLogo(Tienda $tienda): void
    {
        $this->actingAs($this->duenoDe($tienda))->put(route('panel.apariencia.update'), [
            'color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica',
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
        ])->assertSessionHasNoErrors();
    }

    private function iconosDe(string $slug): array
    {
        $html = $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk()->getContent();
        preg_match('#<link rel="icon" href="([^"]+)"#', $html, $icono);
        preg_match('#<link rel="apple-touch-icon" href="([^"]+)"#', $html, $tactil);

        return [$icono[1] ?? null, $tactil[1] ?? null];
    }

    private function medidas(string $url): array
    {
        $ruta = str_replace(url('storage/'.AlmacenLocal::DISCO).'/', '', $url);
        Storage::disk(AlmacenLocal::DISCO)->assertExists($ruta);

        return array_slice(getimagesizefromstring(Storage::disk(AlmacenLocal::DISCO)->get($ruta)), 0, 3);
    }

    public function test_con_logo_la_pestana_y_el_telefono_usan_una_version_cuadrada_del_logo(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->subirLogo($cafe);

        [$icono, $tactil] = $this->iconosDe('cafe-antigua');

        $this->assertStringContainsString('/tiendas/'.$cafe->id.'/apariencia/', $icono);
        $this->assertSame([64, 64, IMAGETYPE_PNG], $this->medidas($icono));
        $this->assertSame([180, 180, IMAGETYPE_PNG], $this->medidas($tactil));
    }

    public function test_sin_logo_queda_el_icono_de_la_plataforma_y_cada_tienda_tiene_el_suyo(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $this->subirLogo($cafe);

        [$icono, $tactil] = $this->iconosDe('textiles-xela');

        $this->assertSame(asset('favicon.ico'), $icono);
        $this->assertSame(asset('apple-touch-icon.png'), $tactil);
        $this->assertStringNotContainsString('/tiendas/'.$cafe->id.'/', (string) $this->get(route('vitrina.portada', ['tienda' => 'textiles-xela']))->getContent());
    }

    public function test_al_cambiar_el_logo_cambia_el_icono(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->subirLogo($cafe);
        [$antes] = $this->iconosDe('cafe-antigua');

        $this->subirLogo($cafe);
        [$despues] = $this->iconosDe('cafe-antigua');

        $this->assertNotSame($antes, $despues);
        $this->assertSame([64, 64, IMAGETYPE_PNG], $this->medidas($despues));
    }
}
