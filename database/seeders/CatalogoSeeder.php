<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Models\ImagenProducto;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\Variante;
use App\Multitienda\ContextoTienda;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Catálogo de ejemplo por tienda: doce productos propios de su rubro, con
 * stock suficiente para probar compras, algunos en oferta y uno con opciones.
 * Se crea con los mismos servicios que usa el panel (límites del plan,
 * huellas, libro de inventario). Solo desarrollo.
 *
 * Cada producto: [nombre, categoría, precio, stock, descripción corta,
 * precio anterior o null, destacado]. Los combinados: [nombre, categoría,
 * [[opción, valores]], precio, stock por variante, descripción corta].
 */
class CatalogoSeeder extends Seeder
{
    private const CATALOGOS = [
        // Plan Gratis: hasta 20 productos y 3 variantes por producto.
        'cafe-antigua' => [
            'categorias' => ['Café en grano', 'Café molido', 'Accesorios', 'Regalos'],
            'productos' => [
                ['Café de altura Antigua 1 lb', 'Café en grano', '85.00', 60, 'Grano entero de las faldas del volcán de Agua, tueste medio.', null, true],
                ['Café Huehuetenango 1 lb', 'Café en grano', '90.00', 50, 'Notas a chocolate y frutos rojos, cultivado a 1,800 metros.', '105.00', false],
                ['Café Cobán 1 lb', 'Café en grano', '80.00', 45, 'Cuerpo suave y acidez brillante de Alta Verapaz.', null, false],
                ['Café descafeinado 12 oz', 'Café molido', '95.00', 25, 'Descafeinado con agua de montaña, sin químicos.', null, false],
                ['Café para negocio 5 lb', 'Café en grano', '380.00', 15, 'Bolsa de cinco libras para cafeterías y oficinas.', '420.00', false],
                ['Taza de barro', 'Accesorios', '45.00', 40, 'Hecha a mano en Chinautla, conserva el calor.', null, false],
                ['Prensa francesa 600 ml', 'Accesorios', '210.00', 12, 'Vidrio templado y filtro de acero inoxidable.', null, false],
                ['Molino manual de café', 'Accesorios', '275.00', 10, 'Muelas cerámicas ajustables, de grueso a fino.', null, false],
                ['Filtros de tela (2 unidades)', 'Accesorios', '35.00', 50, 'Algodón lavable, para chorreador tradicional.', null, false],
                ['Caja de regalo tres cafés', 'Regalos', '240.00', 20, 'Antigua, Huehuetenango y Cobán en media libra cada uno.', '270.00', true],
                ['Chocolate de mesa con café', 'Regalos', '30.00', 80, 'Tableta artesanal de cacao con café molido.', null, false],
            ],
            'combinados' => [
                ['Café molido tueste medio 1 lb', 'Café molido', [['Molienda', 'Fina, Media, Gruesa']], '85.00', 30, 'Elija la molienda según su cafetera.'],
            ],
        ],
        // Plan Emprendedor: hasta 300 productos y 20 variantes por producto.
        'textiles-xela' => [
            'categorias' => ['Ropa', 'Hogar', 'Accesorios'],
            'productos' => [
                ['Huipil de Totonicapán', 'Ropa', '650.00', 6, 'Tejido en telar de cintura, bordado a mano.', null, true],
                ['Corte típico jaspeado', 'Ropa', '480.00', 8, 'Cinco varas de tela jaspeada de Salcajá.', null, false],
                ['Faja tejida', 'Ropa', '120.00', 25, 'Faja de algodón con figuras tradicionales.', '140.00', false],
                ['Bufanda de algodón', 'Ropa', '95.00', 30, 'Ligera y suave, tejida en Quetzaltenango.', null, false],
                ['Camino de mesa', 'Hogar', '210.00', 18, 'Dos metros de largo, colores vivos.', null, false],
                ['Mantel para seis puestos', 'Hogar', '395.00', 10, 'Algodón resistente, lavable a máquina.', '450.00', false],
                ['Bolsa tejida', 'Accesorios', '160.00', 20, 'Con forro interior y cierre.', null, false],
                ['Mochila de tela típica', 'Accesorios', '220.00', 15, 'Correas acolchadas y bolsillo para computadora.', null, false],
                ['Billetera tejida', 'Accesorios', '65.00', 40, 'Seis espacios para tarjetas y monedero.', null, false],
                ['Pulseras de hilo (3 unidades)', 'Accesorios', '30.00', 100, 'Tejidas a mano, ajustables.', null, false],
            ],
            'combinados' => [
                ['Camisa típica bordada', 'Ropa', [['Talla', 'S, M, G'], ['Color', 'Rojo, Azul']], '185.00', 8, 'Bordado a mano en el cuello y las mangas.'],
                ['Cojín bordado 45 × 45', 'Hogar', [['Color', 'Rojo, Verde, Azul']], '140.00', 10, 'Funda con cierre; incluye relleno.'],
            ],
        ],
        // Plan Comercio: sin límites.
        'ceramica-chinautla' => [
            'categorias' => ['Cocina', 'Decoración', 'Jardín'],
            'productos' => [
                ['Comal de barro', 'Cocina', '65.00', 30, 'Para tortillas y tostar semillas.', null, true],
                ['Juego de cuatro tazas', 'Cocina', '140.00', 20, 'Barro cocido con esmalte sin plomo.', '160.00', false],
                ['Plato hondo pintado a mano', 'Cocina', '55.00', 40, 'Ideal para caldos y frijoles.', null, false],
                ['Palomita de barro', 'Decoración', '35.00', 60, 'La figura tradicional de Chinautla.', null, false],
                ['Jarrón decorativo', 'Decoración', '150.00', 15, 'Treinta centímetros de alto, acabado natural.', null, false],
                ['Candelero de tres velas', 'Decoración', '90.00', 18, 'Para velas de cera de cinco centímetros.', null, false],
                ['Nacimiento de barro (9 piezas)', 'Decoración', '350.00', 8, 'Figuras modeladas y pintadas a mano.', '395.00', true],
                ['Alcancía de cochito', 'Decoración', '45.00', 35, 'La de siempre, con tapón para sacar las monedas.', null, false],
                ['Sahumerio de barro', 'Decoración', '60.00', 20, 'Para copal e incienso.', null, false],
                ['Maceta de barro mediana', 'Jardín', '75.00', 25, 'Con agujero de drenaje y plato.', null, false],
                ['Fuente de barro para jardín', 'Jardín', '890.00', 4, 'Tres niveles; incluye bomba de agua.', null, false],
            ],
            'combinados' => [
                ['Olla de barro', 'Cocina', [['Tamaño', 'Pequeña, Mediana, Grande'], ['Acabado', 'Natural, Pintada']], '120.00', 6, 'Curada y lista para el fuego.'],
            ],
        ],
    ];

    /** Para tiendas sin catálogo propio (no las siembra DatabaseSeeder, pero sirve si se agregan). */
    private const GENERICO = [
        'categorias' => ['Destacados', 'Novedades'],
        'productos' => [
            ['Producto de muestra', 'Destacados', '99.00', 20, 'Hecho en Guatemala.', null, true],
            ['Artículo de temporada', 'Novedades', '149.50', 15, 'Disponible por tiempo limitado.', null, false],
        ],
        'combinados' => [],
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

                foreach ($catalogo['productos'] as [$nombre, $categoria, $precio, $stock, $corta, $anterior, $destacado]) {
                    $producto = $productos->crear([
                        'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                        'descripcion_corta' => $corta, 'descripcion' => $this->descripcion($corta, $tienda->nombre),
                        'tiene_opciones' => false, 'sku' => null, 'precio' => $precio, 'stock' => $stock,
                    ], $dueno);
                    $this->terminar($producto, $anterior, $destacado);
                }

                $variantes = app(ServicioVariantes::class);
                $limite = $tienda->suscripcionVigente?->plan?->limite_variantes_producto;

                foreach ($catalogo['combinados'] as [$nombre, $categoria, $opciones, $precio, $stock, $corta]) {
                    $producto = $productos->crear([
                        'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                        'descripcion_corta' => $corta, 'descripcion' => $this->descripcion($corta, $tienda->nombre),
                        'tiene_opciones' => true,
                        'opciones' => array_map(fn ($opcion) => ['nombre' => $opcion[0], 'valores' => $opcion[1]], $opciones),
                    ], $dueno);

                    $huellas = array_column($variantes->combinacionesFaltantes($producto), 'huella');
                    $variantes->generar($producto, array_slice($huellas, 0, $limite ?? count($huellas)), $precio, $stock, $dueno);
                    $this->terminar($producto, null, false);
                }
            });
        });
    }

    /** Foto de relleno, precio anterior (oferta), destacado y publicado. */
    private function terminar(Producto $producto, ?string $anterior, bool $destacado): void
    {
        $this->fotoDeMuestra($producto);

        if ($anterior !== null) {
            Variante::where('producto_id', $producto->id)->get()
                ->each(fn (Variante $variante) => $variante->forceFill(['precio_comparacion' => $anterior])->save());
        }

        if ($destacado) {
            $producto->forceFill(['destacado' => true])->save();
        }

        app(ServicioProductos::class)->publicar($producto);
    }

    private function descripcion(string $corta, string $tienda): string
    {
        return $corta."\n\nPreparado y empacado por {$tienda}. Enviamos a toda Guatemala y cada pedido sale con su factura electrónica.";
    }

    /** Registro de imagen sin archivo: el almacén simulado dibuja un relleno. */
    private function fotoDeMuestra(Producto $producto): void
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
