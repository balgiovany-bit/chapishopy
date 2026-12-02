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
 * Catálogo de ejemplo por tienda: doce productos propios de su rubro, en
 * categorías con subcategorías, con stock suficiente para probar compras,
 * algunos en oferta y otros con opciones.
 * Se crea con los mismos servicios que usa el panel (límites del plan,
 * huellas, libro de inventario). Solo desarrollo.
 *
 * Cada producto: [nombre, categoría, precio, stock, descripción corta,
 * precio anterior o null, destacado, y opcional si solo está en vitrina]. Los combinados: [nombre, categoría,
 * [[opción, valores]], precio, stock por variante, descripción corta].
 */
class CatalogoSeeder extends Seeder
{
    private const CATALOGOS = [
        // Plan Gratis: hasta 20 productos y 3 variantes por producto. Los
        // accesorios se compran en línea; armas y municiones solo están en vitrina
        // (octavo dato en true): se muestran con su precio y dónde conseguirlas, y
        // se compran en la tienda con la licencia de la DIGECAM (decisión del usuario).
        'armeria-el-quetzal' => [
            'categorias' => [
                'Fundas y portación' => ['Fundas', 'Cinturones y portacargadores'],
                'Ópticas y miras' => ['Miras réflex', 'Linternas tácticas'],
                'Limpieza y mantenimiento' => ['Kits de limpieza', 'Lubricantes'],
                'Protección' => ['Protección auditiva', 'Lentes de tiro'],
                'Armas' => ['Pistolas', 'Revólveres', 'Escopetas'],
                'Municiones' => ['Calibre 9 mm', 'Calibre .38', 'Calibre 12'],
            ],
            'productos' => [
                ['Funda de polímero para Glock 17/19', 'Fundas', '350.00', 20, 'Retención por clic, para llevar a la cintura.', null, true],
                ['Funda de cuero para llevar por dentro', 'Fundas', '275.00', 15, 'Cuero curtido con clip de acero.', '320.00', false],
                ['Portacargador doble', 'Cinturones y portacargadores', '180.00', 25, 'Para cargadores de 9 mm y .40.', null, false],
                ['Mira réflex de punto rojo', 'Miras réflex', '1450.00', 8, 'Punto de 2 MOA con diez niveles de brillo.', '1650.00', false],
                ['Linterna táctica de 1000 lúmenes', 'Linternas tácticas', '620.00', 14, 'Recargable por USB-C, resistente al agua.', null, false],
                ['Kit de limpieza universal', 'Kits de limpieza', '295.00', 30, 'Cepillos, baquetas y paños para varios calibres.', null, true],
                ['Baqueta de limpieza 9 mm', 'Kits de limpieza', '85.00', 40, 'Aluminio, con punta de bronce.', null, false],
                ['Aceite lubricante 120 ml', 'Lubricantes', '95.00', 50, 'Limpia, lubrica y protege contra la corrosión.', null, false],
                ['Orejeras electrónicas de tiro', 'Protección auditiva', '780.00', 10, 'Bloquean el disparo y dejan oír la voz.', null, false],
                ['Tapones auditivos (5 pares)', 'Protección auditiva', '45.00', 80, 'Espuma suave, reducción de 32 dB.', null, false],
                ['Lentes de tiro con tres micas', 'Lentes de tiro', '240.00', 22, 'Micas transparente, amarilla y oscura.', '280.00', false],
                ['Pistola 9 mm compacta', 'Pistolas', '6850.00', 5, 'Cargador de 15 tiros y armazón de polímero.', null, false, true],
                ['Pistola 9 mm de servicio', 'Pistolas', '7900.00', 4, 'Cañón de 4.5 pulgadas y miras de tres puntos.', null, false, true],
                ['Revólver .38 Special', 'Revólveres', '5200.00', 3, 'Seis tiros, cañón de 4 pulgadas.', null, false, true],
                ['Escopeta calibre 12 de bomba', 'Escopetas', '4600.00', 3, 'Cañón de 18.5 pulgadas, para cinco cartuchos.', null, false, true],
                ['Munición 9 mm (caja de 50)', 'Calibre 9 mm', '275.00', 40, 'Punta redonda encamisada, 115 grains.', null, false, true],
                ['Munición .38 Special (caja de 50)', 'Calibre .38', '310.00', 30, 'Punta de plomo, 158 grains.', null, false, true],
                ['Cartuchos calibre 12 (caja de 25)', 'Calibre 12', '225.00', 25, 'Perdigón número 8, para tiro deportivo.', null, false, true],
            ],
            'combinados' => [
                ['Cinturón táctico reforzado', 'Cinturones y portacargadores', [['Talla', 'S, M, G']], '225.00', 10, 'Doble capa de nailon con hebilla de acero.'],
            ],
        ],
        // Plan Emprendedor: hasta 300 productos y 20 variantes por producto.
        'moda-la-ceiba' => [
            'categorias' => [
                'Mujer' => ['Blusas', 'Vestidos'],
                'Hombre' => ['Camisas', 'Playeras'],
                'Calzado' => ['Tenis', 'Sandalias'],
                'Accesorios' => ['Gorras', 'Mochilas'],
            ],
            'productos' => [
                ['Vestido floral midi', 'Vestidos', '345.00', 12, 'Tela fresca de viscosa, con cinturón.', '395.00', true],
                ['Vestido de mezclilla', 'Vestidos', '295.00', 10, 'Mezclilla ligera con botones al frente.', null, false],
                ['Camisa guayabera', 'Camisas', '275.00', 15, 'Lino y algodón, con bordado en el pecho.', null, false],
                ['Playera básica de algodón', 'Playeras', '75.00', 60, 'Algodón peinado, no se encoge.', '90.00', false],
                ['Playera polo', 'Playeras', '145.00', 30, 'Piqué de algodón con cuello tejido.', null, false],
                ['Sandalias de cuero', 'Sandalias', '210.00', 18, 'Suela antideslizante, hechas en Pastores.', null, false],
                ['Gorra bordada', 'Gorras', '95.00', 35, 'Ajustable, bordado de la ceiba.', null, false],
                ['Mochila de lona', 'Mochilas', '260.00', 12, 'Bolsillo acolchado para computadora.', null, false],
                ['Cinturón de cuero', 'Accesorios', '125.00', 25, 'Cuero legítimo con hebilla de metal.', null, false],
            ],
            'combinados' => [
                ['Blusa de lino manga corta', 'Blusas', [['Talla', 'S, M, G'], ['Color', 'Blanco, Rosa']], '165.00', 8, 'Lino lavado, corte holgado.'],
                ['Camisa Oxford manga larga', 'Camisas', [['Talla', 'S, M, G, XG']], '245.00', 10, 'Algodón Oxford, para oficina o fin de semana.'],
                ['Tenis urbanos blancos', 'Tenis', [['Talla', '38, 39, 40, 41, 42']], '425.00', 6, 'Piel sintética y suela de goma.'],
            ],
        ],
        // Plan Comercio: sin límites.
        'tecno-kukulcan' => [
            'categorias' => [
                'Celulares' => ['Teléfonos', 'Fundas y protectores'],
                'Computación' => ['Laptops', 'Periféricos'],
                'Audio' => ['Audífonos', 'Bocinas'],
                'Energía' => ['Cargadores', 'Baterías portátiles'],
            ],
            'productos' => [
                ['Teléfono Android 64 GB', 'Teléfonos', '1399.00', 15, 'Pantalla de 6.5 pulgadas y batería de 5000 mAh.', '1599.00', false],
                ['Funda antigolpes transparente', 'Fundas y protectores', '65.00', 80, 'Esquinas reforzadas, no se pone amarilla.', null, false],
                ['Protector de pantalla de vidrio', 'Fundas y protectores', '45.00', 120, 'Vidrio templado 9H, fácil de colocar.', null, false],
                ['Laptop 15.6" con 16 GB y 512 GB', 'Laptops', '6499.00', 6, 'Procesador de ocho núcleos, ideal para trabajo y estudio.', '6999.00', true],
                ['Mouse inalámbrico', 'Periféricos', '125.00', 45, 'Silencioso, con receptor USB.', null, false],
                ['Teclado mecánico', 'Periféricos', '495.00', 20, 'Distribución en español, luz blanca.', null, false],
                ['Audífonos con cancelación de ruido', 'Audífonos', '895.00', 18, 'Bluetooth, 30 horas de batería.', null, true],
                ['Audífonos de cable', 'Audífonos', '85.00', 60, 'Conector de 3.5 mm con micrófono.', null, false],
                ['Bocina Bluetooth resistente al agua', 'Bocinas', '450.00', 25, 'Doce horas de música, para la playa o el río.', '520.00', false],
                ['Cargador rápido USB-C 30 W', 'Cargadores', '165.00', 50, 'Carga el teléfono al 50 % en media hora.', null, false],
                ['Batería portátil 20,000 mAh', 'Baterías portátiles', '295.00', 35, 'Dos salidas, carga dos teléfonos a la vez.', null, false],
            ],
            'combinados' => [
                ['Teléfono Android 128 GB', 'Teléfonos', [['Color', 'Negro, Azul']], '2199.00', 10, 'Cámara de 50 MP y carga rápida.'],
            ],
        ],
    ];

    /** Para tiendas sin catálogo propio (no las siembra DatabaseSeeder, pero sirve si se agregan). */
    private const GENERICO = [
        'categorias' => ['Destacados' => [], 'Novedades' => []],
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
                // Cada categoría con sus subcategorías; los productos van en la más específica.
                $categorias = [];
                foreach ($catalogo['categorias'] as $padre => $hijas) {
                    $categorias[$padre] = app(ServicioCategorias::class)->crear(['nombre' => $padre])->id;
                    foreach ($hijas as $hija) {
                        $categorias[$hija] = app(ServicioCategorias::class)->crear(['nombre' => $hija, 'parent_id' => $categorias[$padre]])->id;
                    }
                }

                $productos = app(ServicioProductos::class);

                foreach ($catalogo['productos'] as $fila) {
                    [$nombre, $categoria, $precio, $stock, $corta, $anterior, $destacado] = $fila;
                    $producto = $productos->crear([
                        'nombre' => $nombre, 'categoria_id' => $categorias[$categoria],
                        'descripcion_corta' => $corta, 'descripcion' => $this->descripcion($corta, $tienda->nombre),
                        'tiene_opciones' => false, 'sku' => null, 'precio' => $precio, 'stock' => $stock,
                        'solo_vitrina' => $fila[7] ?? false,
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
