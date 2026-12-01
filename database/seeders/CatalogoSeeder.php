<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\ImagenProducto;
use App\Models\Tienda;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo de ejemplo por tienda, creado con los mismos servicios que usa el
 * panel (límites del plan, huellas, libro de inventario). Solo desarrollo.
 */
class CatalogoSeeder extends Seeder
{
    /** Catálogos de muestra; las tiendas sin entrada propia usan el genérico. */
    private const CATALOGOS = [
        'cafe-antigua' => [
            'categorias' => ['Café', 'Accesorios'],
            'simples' => [['Café de altura 1 lb', 'Café', '85.00', 40], ['Taza de barro', 'Accesorios', '45.00', 15]],
            'combinado' => ['Café molido', 'Café', [['Presentación', '1 lb, 2 lb'], ['Molienda', 'Grano, Fina, Media']], '95.00'],
        ],
        'textiles-xela' => [
            'categorias' => ['Ropa', 'Hogar'],
            'simples' => [['Camino de mesa', 'Hogar', '210.00', 6], ['Bolsa tejida', 'Ropa', '160.00', 9]],
            'combinado' => ['Camisa típica bordada', 'Ropa', [['Talla', 'S, M, G'], ['Color', 'Rojo, Azul']], '185.00'],
        ],
        'ceramica-chinautla' => [
            'categorias' => ['Cocina', 'Decoración'],
            'simples' => [['Comal de barro', 'Cocina', '65.00', 12], ['Palomita de barro', 'Decoración', '35.00', 25]],
            'combinado' => ['Olla de barro', 'Cocina', [['Tamaño', 'Pequeña, Mediana, Grande'], ['Acabado', 'Natural, Pintada']], '120.00'],
        ],
    ];

    private const GENERICO = [
        'categorias' => ['Destacados', 'Novedades'],
        'simples' => [['Producto de muestra', 'Destacados', '99.00', 10], ['Artículo de temporada', 'Novedades', '149.50', 4]],
        'combinado' => ['Playera estampada', 'Novedades', [['Talla', 'S, M'], ['Color', 'Blanco, Negro']], '120.00'],
    ];

    public function run(): void
    {
        $contexto = app(ContextoTienda::class);

        Tienda::with(['dueno', 'suscripcionVigente.plan'])->get()->each(function (Tienda $tienda) use ($contexto) {
            $catalogo = self::CATALOGOS[$tienda->slug] ?? self::GENERICO;
            $dueno = $tienda->dueno;

            if ($dueno === null || $dueno->rol !== RolUsuario::Dueno) {
                return;
            }

            $contexto->ejecutarEn($tienda, function () use ($catalogo, $dueno, $tienda) {
                $categorias = collect($catalogo['categorias'])
                    ->mapWithKeys(fn (string $nombre) => [$nombre => app(ServicioCategorias::class)->crear(['nombre' => $nombre])->id]);

                $productos = app(ServicioProductos::class);

                foreach ($catalogo['simples'] as [$nombre, $categoria, $precio, $stock]) {
                    $producto = $productos->crear([
                        'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                        'descripcion_corta' => 'Hecho en Guatemala.', 'tiene_opciones' => false,
                        'sku' => null, 'precio' => $precio, 'stock' => $stock,
                    ], $dueno);
                    $this->fotoDeMuestra($producto);
                    $productos->publicar($producto);
                }

                [$nombre, $categoria, $opciones, $precio] = $catalogo['combinado'];
                $producto = $productos->crear([
                    'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                    'descripcion_corta' => 'Disponible en varias versiones.', 'tiene_opciones' => true,
                    'opciones' => array_map(fn ($opcion) => ['nombre' => $opcion[0], 'valores' => $opcion[1]], $opciones),
                ], $dueno);

                $variantes = app(ServicioVariantes::class);
                $huellas = array_column($variantes->combinacionesFaltantes($producto), 'huella');
                $limite = $tienda->suscripcionVigente?->plan?->limite_variantes_producto;
                $variantes->generar($producto, array_slice($huellas, 0, $limite ?? count($huellas)), $precio, 3, $dueno);
                $this->fotoDeMuestra($producto);
                $productos->publicar($producto);
            });
        });
    }

    /** Registro de imagen sin archivo: el almacén simulado dibuja un relleno. */
    private function fotoDeMuestra($producto): void
    {
        $imagen = new ImagenProducto([
            'public_id' => 'tiendas/'.$producto->tienda_id.'/productos/'.Str::lower((string) Str::ulid()),
            'orden' => 1,
            'texto_alternativo' => $producto->nombre,
        ]);
        $imagen->producto()->associate($producto);
        $imagen->save();
    }
}
