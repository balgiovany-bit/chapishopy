<?php

namespace Tests\Feature\Catalogo;

use App\Models\Producto;
use App\Models\User;
use App\Servicios\Catalogo\Imagenes\AlmacenCloudinary;
use App\Servicios\Catalogo\ServicioProductos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class ImagenesProductoTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function producto(User $dueno): Producto
    {
        return $this->enTienda($dueno->tienda, fn () => app(ServicioProductos::class)->crear([
            'nombre' => 'Huipil', 'tiene_opciones' => false, 'sku' => null, 'precio' => '350.00', 'stock' => 1,
        ], $dueno));
    }

    public function test_acepta_jpg_png_y_webp_con_nombre_generado(): void
    {
        $dueno = $this->crearDueno();
        $producto = $this->producto($dueno);

        $this->actingAs($dueno)->post(route('panel.productos.imagenes.store', $producto), [
            'imagenes' => [
                UploadedFile::fake()->image('mi foto personal.jpg'),
                UploadedFile::fake()->image('otra.png'),
            ],
        ])->assertSessionHasNoErrors();

        $publicIds = $this->enTienda($dueno->tienda, fn () => $producto->imagenes()->pluck('public_id'));
        $this->assertCount(2, $publicIds);
        foreach ($publicIds as $publicId) {
            $this->assertStringNotContainsString('mi foto', $publicId);
            $this->assertStringStartsWith('tiendas/'.$dueno->tienda_id.'/productos/', $publicId);
        }
    }

    public function test_un_envio_demasiado_pesado_explica_que_hacer_en_lugar_de_un_error(): void
    {
        // Sin depuración: la página de errores de desarrollo mostraría el código de esta prueba.
        config(['app.debug' => false]);
        $dueno = $this->crearDueno();
        $producto = $this->producto($dueno);

        // Más grande que post_max_size: PHP descarta todo el cuerpo.
        $this->actingAs($dueno)->call('POST', route('panel.productos.imagenes.store', $producto), server: ['CONTENT_LENGTH' => (string) (1024 ** 3)])
            ->assertStatus(413)
            ->assertSee('pesan demasiado')
            ->assertSee('de una en una');
    }

    public function test_una_foto_que_no_llego_completa_dice_que_pruebe_una_mas_liviana(): void
    {
        $this->assertStringContainsString('más liviana', __('validation.uploaded', ['attribute' => 'la foto']));
    }

    public function test_rechaza_svg(): void
    {
        $dueno = $this->crearDueno();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $this->actingAs($dueno)->post(route('panel.productos.imagenes.store', $this->producto($dueno)), ['imagenes' => [$svg]])
            ->assertSessionHasErrors('imagenes.0');
    }

    public function test_valida_el_contenido_y_no_la_extension(): void
    {
        $dueno = $this->crearDueno();
        $disfrazado = UploadedFile::fake()->createWithContent('foto.png', '<?php echo "hola"; ?>');

        $this->actingAs($dueno)->post(route('panel.productos.imagenes.store', $this->producto($dueno)), ['imagenes' => [$disfrazado]])
            ->assertSessionHasErrors('imagenes.0');
    }

    public function test_el_limite_de_imagenes_del_plan_se_respeta(): void
    {
        $dueno = $this->crearDueno();
        $dueno->tienda->suscripcionVigente->plan->forceFill(['limite_imagenes_producto' => 2])->save();
        $producto = $this->producto($dueno);

        $this->actingAs($dueno)->post(route('panel.productos.imagenes.store', $producto), [
            'imagenes' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg'), UploadedFile::fake()->image('c.jpg')],
        ])->assertSessionHas('error');

        $this->assertSame(0, $this->enTienda($dueno->tienda, fn () => $producto->imagenes()->count()));
    }

    public function test_cloudinary_recibe_una_subida_firmada_con_nombre_generado(): void
    {
        config(['services.cloudinary' => [
            'cloud_name' => 'demo-nube',
            'api_key' => 'llave-publica',
            'api_secret' => 'secreto-de-prueba',
        ]]);
        Http::fake([
            'api.cloudinary.com/*' => Http::response(['public_id' => 'tiendas/7/productos/abc123', 'version' => 1]),
        ]);

        $publicId = app(AlmacenCloudinary::class)->subir(UploadedFile::fake()->image('original.jpg'), 'tiendas/7/productos');

        $this->assertSame('tiendas/7/productos/abc123', $publicId);
        Http::assertSent(function (Request $peticion) {
            $datos = collect($peticion->data())->pluck('contents', 'name');
            $firmados = collect($datos)->only(['folder', 'public_id', 'timestamp'])->sortKeys()
                ->map(fn ($valor, $llave) => "{$llave}={$valor}")->implode('&');

            return str_starts_with($peticion->url(), 'https://api.cloudinary.com/v1_1/demo-nube/image/upload')
                && $datos['signature'] === sha1($firmados.'secreto-de-prueba')
                && ! str_contains((string) $datos['public_id'], 'original');
        });
    }
}
