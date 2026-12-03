<?php

namespace Tests\Feature\Vitrina;

use App\Models\Categoria;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\Tienda;
use App\Servicios\Catalogo\Imagenes\AlmacenImagenes;
use App\Servicios\Vitrina\CatalogoVitrina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Pedido del usuario (03/12/2026): que la imagen de la categoría deje ver qué
 * es. Sin imagen propia, «Comprar por categoría» usa la primera foto del
 * primer producto visible de la categoría o de sus subcategorías, en el mismo
 * orden que la página de la categoría. La imagen propia siempre gana.
 */
class FotoCategoriaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
    }

    private function conFoto(Tienda $tienda, Producto $producto, int $orden = 1): string
    {
        return $this->enTienda($tienda, function () use ($producto, $orden) {
            $imagen = new ImagenProducto([
                'public_id' => 'tiendas/'.$producto->tienda_id.'/productos/'.Str::lower((string) Str::ulid()),
                'orden' => $orden,
                'texto_alternativo' => $producto->nombre,
            ]);
            $imagen->producto()->associate($producto);
            $imagen->save();

            return $imagen->public_id;
        });
    }

    /** @return array<int, string> */
    private function fotos(Tienda $tienda): array
    {
        return $this->enTienda($tienda, fn () => app(CatalogoVitrina::class)->fotosDeCategorias());
    }

    public function test_sin_imagen_propia_usa_la_foto_del_primer_producto_visible(): void
    {
        $bebidas = $this->crearCategoria($this->tienda, 'Bebidas');
        $cafe = $this->crearCategoria($this->tienda, 'Café', ['parent_id' => $bebidas->id]);
        $zumo = $this->crearProductoSimple($this->tienda, 'Zumo de naranja', categoria: $bebidas);
        $americano = $this->crearProductoSimple($this->tienda, 'Americano', categoria: $cafe);
        $this->conFoto($this->tienda, $zumo);
        $this->conFoto($this->tienda, $americano, 2);
        $primera = $this->conFoto($this->tienda, $americano, 1);

        // «Americano» va antes que «Zumo» en la página de la categoría: su primera foto.
        $this->assertSame([$bebidas->id => $primera], $this->fotos($this->tienda));
    }

    public function test_la_imagen_propia_gana_y_sin_productos_con_foto_no_hay(): void
    {
        $te = $this->crearCategoria($this->tienda, 'Té');
        $postres = $this->crearCategoria($this->tienda, 'Postres');
        $tazas = $this->crearCategoria($this->tienda, 'Tazas');
        $this->enTienda($this->tienda, fn () => Categoria::find($te->id)->forceFill(['imagen_public_id' => 'tiendas/'.$this->tienda->id.'/categorias/propia'])->save());
        $this->conFoto($this->tienda, $this->crearProductoSimple($this->tienda, 'Té verde', categoria: $te));

        // Postres: su único producto con foto no está publicado. Tazas: producto sin foto.
        $this->conFoto($this->tienda, $this->crearProductoSimple($this->tienda, 'Flan', categoria: $postres, publicar: false));
        $this->crearProductoSimple($this->tienda, 'Taza de barro', categoria: $tazas);

        $this->assertSame([$te->id => 'tiendas/'.$this->tienda->id.'/categorias/propia'], $this->fotos($this->tienda));
    }

    public function test_la_portada_la_muestra_y_cada_tienda_ve_solo_las_suyas(): void
    {
        $bebidas = $this->crearCategoria($this->tienda, 'Bebidas');
        $foto = $this->conFoto($this->tienda, $this->crearProductoSimple($this->tienda, 'Americano', categoria: $bebidas));
        $url = app(AlmacenImagenes::class)->url($foto, 800);

        $this->crearCategoria($this->otra, 'Bebidas');
        $this->crearProductoSimple($this->otra, 'Horchata', categoria: $this->enTienda($this->otra, fn () => Categoria::sole()));

        // Dentro de la sección de categorías: las tarjetas de producto de la portada ya llevan esa foto.
        $this->assertStringContainsString(e($url), $this->seccionCategorias('cafe-antigua'));
        $this->assertStringNotContainsString(e($url), $this->seccionCategorias('otra'));
        $this->assertStringNotContainsString('<img', $this->seccionCategorias('otra'));
        $this->assertSame([], $this->fotos($this->otra));
    }

    private function seccionCategorias(string $slug): string
    {
        $html = $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<section[^>]*data-tipo="categorias".*?<\/section>/s', $html);
        preg_match('/<section[^>]*data-tipo="categorias".*?<\/section>/s', $html, $seccion);

        return $seccion[0];
    }
}
