<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/**
 * El nombre de la plataforma (APP_NAME) y su lema (PLATAFORMA_LEMA) salen de
 * la configuración: cambiar la marca es cambiar dos valores, no las vistas.
 */
class MarcaPlataformaTest extends TestCase
{
    use RefreshDatabase;

    /** Marcas anteriores que ya no deben aparecer en nada que vea un usuario. */
    private const MARCAS_ANTERIORES = ['TUTI', 'Tienda Universal', 'tienda-universal.test'];

    public function test_la_portada_y_el_ingreso_muestran_el_nombre_y_el_lema_configurados(): void
    {
        config(['app.name' => 'Marca de prueba', 'plataforma.lema' => 'Lema de prueba']);

        foreach ([route('inicio'), route('panel.ingresar'), route('registro.create')] as $url) {
            $respuesta = $this->get($url)->assertOk()
                ->assertSee('Marca de prueba')
                ->assertSee('Lema de prueba');

            foreach (self::MARCAS_ANTERIORES as $marca) {
                $respuesta->assertDontSee($marca);
            }
        }
    }

    public function test_las_pantallas_usan_la_canasta_con_el_quetzal_como_logotipo(): void
    {
        foreach ([route('inicio'), route('panel.ingresar'), route('registro.create')] as $url) {
            $this->get($url)->assertOk()
                ->assertSee(asset('img/marca/canasta.webp'), false)
                ->assertSee(asset('favicon.ico'), false)
                ->assertSee(asset('apple-touch-icon.png'), false)
                ->assertDontSee('favicon.svg', false);
        }

        // El ingreso al panel muestra el logo completo en grande; la portada también, al principio.
        $this->get(route('panel.ingresar'))->assertSee(asset('img/marca/chapishopy.webp'), false);
        $this->get(route('inicio'))->assertSeeInOrder([asset('img/marca/chapishopy.webp'), '<h1'], false);

        foreach (['img/marca/canasta.webp', 'img/marca/chapishopy.webp', 'favicon.ico', 'favicon-48.png', 'apple-touch-icon.png'] as $archivo) {
            $this->assertFileExists(public_path($archivo));
        }
        $this->assertFileDoesNotExist(public_path('favicon.svg'));
    }

    public function test_la_marca_por_defecto_es_chapishopy(): void
    {
        $this->assertSame('Tu tienda en línea, hecha en Guatemala', config('plataforma.lema'));
        $this->assertStringContainsString('APP_NAME="Chapishopy"', file_get_contents(base_path('.env.example')));
        $this->assertStringContainsString('APP_NAME="Chapishopy"', file_get_contents(base_path('.env.docker.example')));
    }

    public function test_ningun_archivo_de_la_aplicacion_conserva_la_marca_anterior(): void
    {
        $archivos = Finder::create()->files()->ignoreDotFiles(false)
            ->in(array_map(base_path(...), ['app', 'config', 'database', 'resources', 'routes', 'scripts', 'docker', 'tests/carga']))
            ->append(array_map(base_path(...), ['.env.example', '.env.docker.example', 'docker-compose.yml', 'docker-compose.produccion.yml', 'docker-compose.carga.yml']));

        $hallazgos = [];
        foreach ($archivos as $archivo) {
            $contenido = file_get_contents((string) $archivo);
            foreach (self::MARCAS_ANTERIORES as $marca) {
                if (str_contains($contenido, $marca)) {
                    $hallazgos[] = str_replace(base_path().DIRECTORY_SEPARATOR, '', (string) $archivo)." ({$marca})";
                }
            }
        }

        $this->assertSame([], $hallazgos, 'Quedan menciones de la marca anterior.');
    }
}
