<?php

namespace Tests\Feature\Catalogo;

use App\Models\Categoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/** La imagen de categoría va por el mismo almacén y la misma validación que las fotos de producto. */
class ImagenCategoriaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_el_dueno_pone_y_quita_la_imagen_de_una_categoria(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $categoria = $this->crearCategoria($tienda, 'Café');
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->put(route('panel.categorias.update', $categoria), [
            'nombre' => 'Café', 'activa' => '1', 'imagen' => UploadedFile::fake()->image('cafe.jpg', 800, 600),
        ])->assertSessionHasNoErrors();

        $imagen = $this->enTienda($tienda, fn () => Categoria::find($categoria->id)->imagen_public_id);
        $this->assertStringStartsWith('tiendas/'.$tienda->id.'/categorias/', $imagen);

        $this->actingAs($dueno)->put(route('panel.categorias.update', $categoria), [
            'nombre' => 'Café', 'activa' => '1', 'quitar_imagen' => '1',
        ])->assertSessionHasNoErrors();

        $this->enTienda($tienda, fn () => $this->assertNull(Categoria::find($categoria->id)->imagen_public_id));
    }

    public function test_un_svg_no_se_acepta_como_imagen_de_categoria(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $categoria = $this->crearCategoria($tienda, 'Café');

        $this->actingAs($this->duenoDe($tienda))->put(route('panel.categorias.update', $categoria), [
            'nombre' => 'Café', 'activa' => '1',
            'imagen' => UploadedFile::fake()->createWithContent('cafe.jpg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('imagen');
    }
}
