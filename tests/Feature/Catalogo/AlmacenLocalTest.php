<?php

namespace Tests\Feature\Catalogo;

use App\Servicios\Catalogo\Imagenes\AlmacenCloudinary;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Catalogo\Imagenes\AlmacenLocal;
use App\Servicios\Catalogo\Imagenes\AlmacenSimulado;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fotos en el volumen compartido cuando no hay Cloudinary: se vuelven a
 * codificar (sin metadatos ni el nombre original) en tres anchos fijos.
 */
class AlmacenLocalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(AlmacenLocal::DISCO);
    }

    private function jpeg(int $ancho, int $alto, string $nombre = 'IMG_2026 casa de mi mamá.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($nombre, $ancho, $alto);
    }

    public function test_guarda_tres_anchos_en_webp_con_nombre_generado(): void
    {
        $publicId = (new AlmacenLocal)->subir($this->jpeg(2400, 1800), 'tiendas/7/productos');

        $this->assertMatchesRegularExpression('#^tiendas/7/productos/[0-9a-z]{26}$#', $publicId);
        $this->assertStringNotContainsString('casa', $publicId);

        $disco = Storage::disk(AlmacenLocal::DISCO);
        foreach (AlmacenLocal::ANCHOS as $ancho) {
            $ruta = "{$publicId}/{$ancho}.webp";
            $disco->assertExists($ruta);
            [$w, $h, $tipo] = getimagesizefromstring($disco->get($ruta));
            $this->assertSame(IMAGETYPE_WEBP, $tipo);
            $this->assertSame($ancho, $w);
            $this->assertSame((int) round($ancho * 0.75), $h, 'Conserva la proporción');
        }
    }

    public function test_una_foto_pequena_no_se_agranda(): void
    {
        $publicId = (new AlmacenLocal)->subir($this->jpeg(500, 500), 'tiendas/7/productos');

        $disco = Storage::disk(AlmacenLocal::DISCO);
        $this->assertSame(400, getimagesizefromstring($disco->get("{$publicId}/400.webp"))[0]);
        $this->assertSame(500, getimagesizefromstring($disco->get("{$publicId}/800.webp"))[0]);
        $this->assertSame(500, getimagesizefromstring($disco->get("{$publicId}/1600.webp"))[0]);
    }

    public function test_endereza_la_foto_de_telefono_segun_su_orientacion_exif(): void
    {
        // JPEG horizontal de 600 × 300 marcado con Orientation = 6 (el teléfono estaba vertical).
        $jpeg = $this->jpeg(600, 300)->getContent();
        $tiff = "II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('V', 0);
        $app1 = "\xFF\xE1".pack('n', strlen("Exif\0\0".$tiff) + 2)."Exif\0\0".$tiff;
        $conExif = UploadedFile::fake()->createWithContent('telefono.jpg', substr($jpeg, 0, 2).$app1.substr($jpeg, 2));
        $this->assertSame(6, exif_read_data($conExif->getRealPath())['Orientation'] ?? null, 'La marca EXIF quedó bien armada');

        $publicId = (new AlmacenLocal)->subir($conExif, 'tiendas/7/productos');

        [$ancho, $alto] = getimagesizefromstring(Storage::disk(AlmacenLocal::DISCO)->get("{$publicId}/400.webp"));
        $this->assertSame([300, 600], [$ancho, $alto], 'Queda vertical, como se tomó');
    }

    public function test_conserva_la_transparencia_de_un_png(): void
    {
        $imagen = imagecreatetruecolor(600, 300);
        imagesavealpha($imagen, true);
        imagefill($imagen, 0, 0, imagecolorallocatealpha($imagen, 0, 0, 0, 127));
        ob_start();
        imagepng($imagen);
        $png = UploadedFile::fake()->createWithContent('logo.png', (string) ob_get_clean());

        $publicId = (new AlmacenLocal)->subir($png, 'tiendas/7/apariencia');

        $webp = imagecreatefromstring(Storage::disk(AlmacenLocal::DISCO)->get("{$publicId}/400.webp"));
        $this->assertSame(127, (imagecolorat($webp, 10, 10) >> 24) & 0x7F, 'El fondo sigue transparente');
    }

    public function test_la_url_elige_el_ancho_que_alcanza(): void
    {
        $almacen = new AlmacenLocal;
        $publicId = $almacen->subir($this->jpeg(1000, 1000), 'tiendas/7/productos');

        $this->assertStringEndsWith("/storage/imagenes/{$publicId}/400.webp", $almacen->url($publicId, 240));
        $this->assertStringEndsWith("/storage/imagenes/{$publicId}/800.webp", $almacen->url($publicId, 800));
        $this->assertStringEndsWith("/storage/imagenes/{$publicId}/1600.webp", $almacen->url($publicId, 1200));
        $this->assertStringEndsWith("/storage/imagenes/{$publicId}/1600.webp", $almacen->url($publicId, 3000));
    }

    public function test_una_imagen_sin_archivo_muestra_el_relleno(): void
    {
        // Las fotos de los datos de ejemplo y las subidas antes de este almacén no tienen archivo.
        $url = (new AlmacenLocal)->url('tiendas/7/productos/01kasinarchivo0000000000000', 400);

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
    }

    public function test_eliminar_borra_todos_los_anchos(): void
    {
        $almacen = new AlmacenLocal;
        $publicId = $almacen->subir($this->jpeg(900, 600), 'tiendas/7/productos');
        $otra = $almacen->subir($this->jpeg(900, 600), 'tiendas/7/productos');

        $almacen->eliminar($publicId);

        Storage::disk(AlmacenLocal::DISCO)->assertMissing("{$publicId}/400.webp");
        Storage::disk(AlmacenLocal::DISCO)->assertExists("{$otra}/400.webp");
    }

    public function test_eliminar_no_sale_de_la_carpeta_de_imagenes(): void
    {
        Storage::disk(AlmacenLocal::DISCO)->put('tiendas/7/productos/ajena/400.webp', 'x');

        (new AlmacenLocal)->eliminar('tiendas/7/productos/../productos/ajena');
        (new AlmacenLocal)->eliminar('');

        Storage::disk(AlmacenLocal::DISCO)->assertExists('tiendas/7/productos/ajena/400.webp');
    }

    public function test_elige_el_almacen_segun_la_configuracion(): void
    {
        config(['services.cloudinary.cloud_name' => null, 'services.imagenes.almacen' => null]);
        $this->assertInstanceOf(AlmacenLocal::class, app(AlmacenImagenes::class));

        config(['services.imagenes.almacen' => 'simulado']);
        $this->assertInstanceOf(AlmacenSimulado::class, app(AlmacenImagenes::class));

        config(['services.imagenes.almacen' => null, 'services.cloudinary.cloud_name' => 'demo']);
        $this->assertInstanceOf(AlmacenCloudinary::class, app(AlmacenImagenes::class));
    }
}
