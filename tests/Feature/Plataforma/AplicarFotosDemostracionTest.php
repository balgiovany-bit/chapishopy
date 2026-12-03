<?php

namespace Tests\Feature\Plataforma;

use App\Models\Categoria;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioImagenes;
use App\Servicios\Plataforma\Demostracion\PreparadorTiendaDemostracion;
use App\Servicios\Plataforma\Demostracion\ServicioDemostracion;
use Database\Seeders\PlanesSeeder;
use Database\Seeders\UbicacionesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * demo:aplicar-fotos (03/12/2026, elegido por el usuario en lugar de volver a
 * sembrar): las tiendas de ejemplo que se cargaron sin fotos tienen relleno
 * (un registro sin archivo). El comando cambia ese relleno por la foto del
 * repositorio y no toca nada más: ni los productos con una foto real ni las
 * tiendas que no son de ejemplo.
 */
class AplicarFotosDemostracionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PlanesSeeder::class, UbicacionesSeeder::class]);
        Storage::fake(AlmacenLocal::DISCO);
        $this->app->instance(AlmacenImagenes::class, new AlmacenLocal);

        // Sin fotos al cargar: así quedan con relleno, como las de local.
        $this->carpeta = sys_get_temp_dir().'/chapishopy-aplicar-'.uniqid();
        $this->app->useDatabasePath($this->carpeta);
        app(ServicioDemostracion::class)->cargar();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->carpeta);
        parent::tearDown();
    }

    private function fotoEnElRepositorio(string $slug, string $producto): void
    {
        $ruta = PreparadorTiendaDemostracion::rutaFoto($slug, $producto);
        File::ensureDirectoryExists(dirname($ruta));
        File::put($ruta, UploadedFile::fake()->image('foto.webp', 900, 900)->getContent());
    }

    /** @return list<bool> Por cada imagen del producto, si tiene archivo. */
    private function imagenes(string $slug, string $producto): array
    {
        return app(ContextoTienda::class)->ejecutarEn(Tienda::where('slug', $slug)->sole(), fn () => Producto::where('nombre', $producto)->sole()
            ->imagenes()->orderBy('orden')->pluck('public_id')
            ->map(fn (string $id) => Storage::disk(AlmacenLocal::DISCO)->exists("{$id}/800.webp"))->all());
    }

    public function test_cambia_el_relleno_por_la_foto_y_no_toca_lo_demas(): void
    {
        $this->fotoEnElRepositorio('moda-la-ceiba', 'Gorra bordada');
        $this->fotoEnElRepositorio('moda-la-ceiba', 'Mochila de lona');
        $this->assertSame([false], $this->imagenes('moda-la-ceiba', 'Gorra bordada'));

        // El dueño ya le puso una foto real a la mochila: esa no se toca.
        app(ContextoTienda::class)->ejecutarEn(Tienda::where('slug', 'moda-la-ceiba')->sole(), fn () => app(ServicioImagenes::class)
            ->subir(Producto::where('nombre', 'Mochila de lona')->sole(), [UploadedFile::fake()->image('propia.jpg', 600, 600)]));

        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('moda-la-ceiba: 1')->assertSuccessful();

        $this->assertSame([true], $this->imagenes('moda-la-ceiba', 'Gorra bordada'));
        $this->assertSame([false, true], $this->imagenes('moda-la-ceiba', 'Mochila de lona'));
        $this->assertSame([false], $this->imagenes('moda-la-ceiba', 'Playera polo'), 'Sin foto en el repositorio, sigue el relleno.');
    }

    public function test_pone_la_foto_a_las_categorias_principales_sin_imagen(): void
    {
        $moda = Tienda::where('slug', 'moda-la-ceiba')->sole();
        foreach (['Calzado', 'Hombre'] as $nombre) {
            $ruta = PreparadorTiendaDemostracion::rutaFotoCategoria('moda-la-ceiba', $nombre);
            File::ensureDirectoryExists(dirname($ruta));
            File::put($ruta, UploadedFile::fake()->image('foto.webp', 900, 900)->getContent());
        }
        $categoria = fn (string $nombre) => app(ContextoTienda::class)->ejecutarEn($moda, fn () => Categoria::where('nombre', $nombre)->sole());

        // El dueño ya le puso imagen a Hombre: esa no se toca.
        app(ContextoTienda::class)->ejecutarEn($moda, fn () => app(ServicioCategorias::class)->cambiarImagen($categoria('Hombre'), UploadedFile::fake()->image('propia.jpg', 600, 600)));
        $propia = $categoria('Hombre')->imagen_public_id;

        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('moda-la-ceiba: 0 fotos de producto y 1 de categoría')->assertSuccessful();

        $this->assertTrue(Storage::disk(AlmacenLocal::DISCO)->exists($categoria('Calzado')->imagen_public_id.'/800.webp'));
        $this->assertSame($propia, $categoria('Hombre')->imagen_public_id);
        $this->assertNull($categoria('Mujer')->imagen_public_id, 'Sin foto en el repositorio, queda sin imagen.');

        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('moda-la-ceiba: 0 fotos de producto y 0 de categoría')->assertSuccessful();
    }

    public function test_correrlo_otra_vez_no_cambia_nada(): void
    {
        $this->fotoEnElRepositorio('tecno-kukulcan', 'Mouse inalámbrico');

        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('tecno-kukulcan: 1')->assertSuccessful();
        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('tecno-kukulcan: 0')->assertSuccessful();

        $this->assertSame([true], $this->imagenes('tecno-kukulcan', 'Mouse inalámbrico'));
    }

    public function test_una_tienda_que_no_es_de_ejemplo_no_se_toca(): void
    {
        $real = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $producto = $this->crearProductoSimple($real, 'Gorra bordada');
        app(ContextoTienda::class)->ejecutarEn($real, function () use ($producto) {
            $relleno = new ImagenProducto(['public_id' => 'tiendas/'.$producto->tienda_id.'/productos/'.strtolower((string) Str::ulid()), 'orden' => 1]);
            $relleno->producto()->associate($producto);
            $relleno->save();
        });
        $this->fotoEnElRepositorio('cafe-antigua', 'Gorra bordada');
        $antes = app(ContextoTienda::class)->ejecutarEn($real, fn () => $producto->imagenes()->pluck('public_id')->all());

        $this->artisan('demo:aplicar-fotos')->assertSuccessful();

        $this->assertSame($antes, app(ContextoTienda::class)->ejecutarEn($real, fn () => $producto->imagenes()->pluck('public_id')->all()));
    }

    public function test_sin_el_almacen_local_no_hace_nada(): void
    {
        $this->app->instance(AlmacenImagenes::class, new AlmacenSimulado);
        $this->fotoEnElRepositorio('moda-la-ceiba', 'Gorra bordada');

        $this->artisan('demo:aplicar-fotos')->expectsOutputToContain('almacén local')->assertFailed();

        $this->assertSame([false], $this->imagenes('moda-la-ceiba', 'Gorra bordada'));
    }
}
