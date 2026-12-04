<?php

namespace Tests\Feature\Contenido;

use App\Models\Pagina;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use App\Models\TiendaConfiguracion;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Limpieza de imágenes huérfanas (pendiente del traspaso, 03/12/2026): lo que
 * se sube al editor (logo, quitar el fondo, imágenes de secciones) y nunca se
 * guarda queda en el almacén. El comando las busca solo en las carpetas del
 * editor, deja todo lo que la base mencione en cualquier parte y lo reciente,
 * y sin --confirmar no borra nada.
 */
class ImagenesHuerfanasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(AlmacenLocal::DISCO);
        $this->app->instance(AlmacenImagenes::class, new AlmacenLocal);
        $this->alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->beta = $this->crearTiendaPublica(['slug' => 'beta']);
    }

    /** Sube una imagen a la carpeta y la deja con la antigüedad pedida. */
    private function subida(Tienda $tienda, string $carpeta, int $dias = 10): string
    {
        $publicId = app(AlmacenImagenes::class)->subir(UploadedFile::fake()->image('foto.png', 300, 200), "tiendas/{$tienda->id}/{$carpeta}");
        foreach (AlmacenLocal::ANCHOS as $ancho) {
            touch(Storage::disk(AlmacenLocal::DISCO)->path("{$publicId}/{$ancho}.webp"), now()->subDays($dias)->getTimestamp());
        }

        return $publicId;
    }

    private function existe(string $publicId): bool
    {
        return Storage::disk(AlmacenLocal::DISCO)->exists("{$publicId}/800.webp");
    }

    public function test_borra_solo_lo_que_nada_menciona_y_tiene_mas_de_una_semana(): void
    {
        $logo = $this->subida($this->alfa, 'apariencia');
        $enPortada = $this->subida($this->alfa, 'bloques');
        $enPagina = $this->subida($this->alfa, 'bloques');
        $enPaginaBorrada = $this->subida($this->alfa, 'bloques');
        $huerfana = $this->subida($this->alfa, 'apariencia');
        $huerfanaBloque = $this->subida($this->alfa, 'bloques');
        $reciente = $this->subida($this->alfa, 'apariencia', dias: 2);
        $producto = $this->subida($this->alfa, 'productos');

        $this->enTienda($this->alfa, function () use ($logo, $enPortada, $enPagina, $enPaginaBorrada) {
            TiendaApariencia::firstOrCreate([])->forceFill(['logo_public_id' => $logo])->save();
            TiendaConfiguracion::create(['clave' => 'pagina_inicio', 'valor' => json_encode([['tipo' => 'portada', 'ajustes' => ['imagen' => $enPortada]]])]);
            (new Pagina(['titulo' => 'Nosotros', 'contenido' => json_encode([['imagen' => $enPagina]]), 'publicada' => true]))->forceFill(['slug' => 'nosotros'])->save();
            $borrada = (new Pagina(['titulo' => 'Vieja', 'contenido' => json_encode([['imagen' => $enPaginaBorrada]])]))->forceFill(['slug' => 'vieja']);
            $borrada->save();
            $borrada->delete();
        });

        $this->artisan('imagenes:huerfanas', ['--confirmar' => true])
            ->expectsOutputToContain('Borradas: 2')
            ->assertSuccessful();

        $this->assertFalse($this->existe($huerfana));
        $this->assertFalse($this->existe($huerfanaBloque));
        foreach ([$logo, $enPortada, $enPagina, $enPaginaBorrada, $reciente, $producto] as $publicId) {
            $this->assertTrue($this->existe($publicId), "{$publicId} debía quedar");
        }
    }

    public function test_sin_confirmar_solo_muestra(): void
    {
        $huerfana = $this->subida($this->alfa, 'apariencia');

        $this->artisan('imagenes:huerfanas')
            ->expectsOutputToContain($huerfana)
            ->expectsOutputToContain('No se borró nada')
            ->assertSuccessful();

        $this->assertTrue($this->existe($huerfana));
    }

    public function test_cada_tienda_se_revisa_con_sus_propias_referencias(): void
    {
        // El logo de beta no es huérfano aunque alfa no lo mencione.
        $logoBeta = $this->subida($this->beta, 'apariencia');
        $this->enTienda($this->beta, fn () => TiendaApariencia::firstOrCreate([])->forceFill(['logo_public_id' => $logoBeta])->save());
        // Y una imagen de beta que solo alfa menciona sí lo es.
        $deBeta = $this->subida($this->beta, 'bloques');
        $this->enTienda($this->alfa, fn () => TiendaConfiguracion::create(['clave' => 'pagina_inicio', 'valor' => json_encode(['imagen' => $deBeta])]));

        $this->artisan('imagenes:huerfanas', ['--confirmar' => true])->assertSuccessful();

        $this->assertTrue($this->existe($logoBeta));
        $this->assertFalse($this->existe($deBeta));
    }

    public function test_las_tiendas_retiradas_conservan_sus_imagenes(): void
    {
        $huerfana = $this->subida($this->beta, 'apariencia');
        $this->beta->delete();

        $this->artisan('imagenes:huerfanas', ['--confirmar' => true])->assertSuccessful();

        $this->assertTrue($this->existe($huerfana));
    }

    public function test_con_un_almacen_que_no_se_puede_listar_no_hace_nada(): void
    {
        $this->app->instance(AlmacenImagenes::class, new AlmacenSimulado);

        $this->artisan('imagenes:huerfanas', ['--confirmar' => true])
            ->expectsOutputToContain('no permite listar')
            ->assertSuccessful();
    }
}
