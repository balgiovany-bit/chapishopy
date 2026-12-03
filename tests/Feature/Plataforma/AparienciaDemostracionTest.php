<?php

namespace Tests\Feature\Plataforma;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Contenido\ServicioApariencia;
use App\Servicios\Contenido\ServicioEditorTienda;
use App\Servicios\Plataforma\Demostracion\AparienciaDemostracion;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Pedido del usuario (03/12/2026): las tiendas de ejemplo en internet, como él
 * las dejó en local. La apariencia se guarda en el repositorio y se aplica en
 * otra base, donde categorías y productos tienen otros números.
 */
class AparienciaDemostracionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(AlmacenLocal::DISCO);
        $this->app->instance(AlmacenImagenes::class, new AlmacenLocal);
        $this->carpeta = storage_path('framework/testing/apariencia-'.uniqid());
        config(['demostracion.apariencia' => $this->carpeta]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function servicio(): AparienciaDemostracion
    {
        return app(AparienciaDemostracion::class);
    }

    /** La tienda como la deja el dueño: logo, colores, logo grande, portada con foto que lleva a una categoría y productos elegidos. */
    private function tiendaArreglada(): Tienda
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'moda-la-ceiba']);
        $tienda->forceFill(['latitud' => '14.834722', 'longitud' => '-91.518056'])->save();
        $vestidos = $this->crearCategoria($tienda, 'Vestidos');
        $vestido = $this->crearProductoSimple($tienda, 'Vestido floral', categoria: $vestidos);

        $this->actingAs($this->duenoDe($tienda))->put(route('panel.apariencia.update'), [
            'color_primario' => '#2F4B7C', 'color_secundario' => '#F2A65A', 'plantilla' => 'moderna',
            'logo' => UploadedFile::fake()->image('logo.png', 600, 200),
            'vitrina' => ['logo_tamano' => 'grande'],
        ])->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($vestidos, $vestido) {
            $editor = app(ServicioEditorTienda::class);
            $foto = $editor->subirImagen(UploadedFile::fake()->image('portada.jpg', 1600, 700));
            $editor->guardar([
                ['id' => 'portadauno', 'tipo' => 'portada', 'visible' => true, 'ajustes' => ['imagen' => $foto, 'titulo' => 'Moda La Ceiba', 'boton_enlace' => 'categoria:'.$vestidos->id] + EsquemaBloques::ajustesPorDefecto('portada')],
                ['id' => 'elegidosuno', 'tipo' => 'productos', 'visible' => true, 'ajustes' => ['origen' => 'elegidos', 'productos' => [$vestido->id]] + EsquemaBloques::ajustesPorDefecto('productos')],
            ]);
        });

        return $tienda;
    }

    private function directorios(Tienda $tienda, string $carpeta): int
    {
        return count(Storage::disk(AlmacenLocal::DISCO)->directories("tiendas/{$tienda->id}/{$carpeta}"));
    }

    public function test_guarda_la_apariencia_y_la_pone_igual_en_otra_tienda_con_otros_numeros(): void
    {
        $origen = $this->tiendaArreglada();

        $this->assertSame(2, $this->servicio()->guardar($origen));
        $guardado = File::get($this->carpeta.'/moda-la-ceiba/apariencia.json');
        $this->assertStringContainsString('"boton_enlace": "categoria=Vestidos"', $guardado);
        $this->assertStringContainsString('"Vestido floral"', $guardado);
        $this->assertFileExists($this->carpeta.'/moda-la-ceiba/logo.webp');
        $this->assertFileExists($this->carpeta.'/moda-la-ceiba/bloque-1.webp');

        // «Otra base»: una tienda donde Vestidos y el vestido tienen otro número.
        $destino = $this->crearTiendaPublica(['slug' => 'destino']);
        $this->crearCategoria($destino, 'Ofertas');
        $vestidos = $this->crearCategoria($destino, 'Vestidos');
        $vestido = $this->crearProductoSimple($destino, 'Vestido floral', categoria: $vestidos);

        $this->assertTrue($this->servicio()->aplicar($destino, 'moda-la-ceiba'));

        $this->enTienda($destino, function () use ($destino, $vestidos, $vestido) {
            $apariencia = TiendaApariencia::sole();
            $this->assertSame(['#2F4B7C', '#F2A65A', 'moderna'], [$apariencia->color_primario, $apariencia->color_secundario, $apariencia->plantilla->value]);
            $this->assertStringStartsWith("tiendas/{$destino->id}/apariencia/", $apariencia->logo_public_id);
            Storage::disk(AlmacenLocal::DISCO)->assertExists($apariencia->logo_public_id.'/800.webp');
            $this->assertSame('grande', app(ServicioApariencia::class)->personalizacion()->logoTamano);

            $pagina = PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), $destino->id);
            [$portada, $productos] = $pagina->aArreglo()['bloques'];
            $this->assertStringStartsWith("tiendas/{$destino->id}/bloques/", $portada['ajustes']['imagen']);
            Storage::disk(AlmacenLocal::DISCO)->assertExists($portada['ajustes']['imagen'].'/800.webp');
            $this->assertSame('categoria:'.$vestidos->id, $portada['ajustes']['boton_enlace']);
            $this->assertSame([$vestido->id], $productos['ajustes']['productos']);
        });
        $this->assertSame(['14.834722', '-91.518056'], [$destino->refresh()->latitud, $destino->longitud]);

        // Aplicarla otra vez no deja imágenes viejas en el almacén.
        $this->servicio()->aplicar($destino, 'moda-la-ceiba');
        $this->assertSame(1, $this->directorios($destino, 'apariencia'));
        $this->assertSame(1, $this->directorios($destino, 'bloques'));

        // La tienda de origen no se tocó.
        $this->assertStringStartsWith("tiendas/{$origen->id}/", $this->enTienda($origen, fn () => TiendaApariencia::sole()->logo_public_id));
    }

    public function test_lo_que_no_existe_en_la_tienda_de_destino_queda_sin_elegir(): void
    {
        $this->servicio()->guardar($this->tiendaArreglada());
        $destino = $this->crearTiendaPublica(['slug' => 'vacia']);

        $this->servicio()->aplicar($destino, 'moda-la-ceiba');

        $this->enTienda($destino, function () use ($destino) {
            $this->assertSame(0, Categoria::count() + Producto::count());
            $bloques = PaginaInicio::desdeJson(TiendaConfiguracion::where('clave', PaginaInicio::CLAVE)->value('valor'), $destino->id)->aArreglo()['bloques'];
            $this->assertSame('catalogo', $bloques[0]['ajustes']['boton_enlace']);
            $this->assertSame([], $bloques[1]['ajustes']['productos']);
        });
    }

    public function test_un_nombre_de_archivo_ajeno_no_sale_de_la_carpeta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'moda-la-ceiba']);
        File::ensureDirectoryExists($this->carpeta.'/moda-la-ceiba');
        File::put($this->carpeta.'/moda-la-ceiba/apariencia.json', json_encode([
            'color_primario' => '#2F4B7C', 'color_secundario' => '#F2A65A', 'plantilla' => 'moderna',
            'logo' => '../../../.env', 'banner' => null, 'personalizacion' => null, 'bloques' => null,
        ]));

        $this->servicio()->aplicar($tienda);

        $this->assertNull($this->enTienda($tienda, fn () => TiendaApariencia::sole()->logo_public_id));
    }

    public function test_los_comandos_guardan_en_local_y_aplican_en_el_servidor(): void
    {
        $this->tiendaArreglada();

        $this->artisan('demo:guardar-apariencia')
            ->expectsOutputToContain('moda-la-ceiba: guardada, con 2 imágenes.')
            ->expectsOutputToContain('tecno-kukulcan: no está en esta base.')
            ->assertSuccessful();

        $this->artisan('demo:aplicar-apariencia')
            ->expectsOutputToContain('moda-la-ceiba: apariencia aplicada.')
            ->assertSuccessful();
    }
}
