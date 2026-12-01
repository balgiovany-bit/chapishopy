<?php

namespace Tests\Feature\Vitrina;

use App\Models\Producto;
use App\Models\Tienda;
use App\Multitienda\Excepciones\SinTiendaActiva;
use App\Servicios\Contenido\ServicioPaginas;
use App\Servicios\Vitrina\CacheVitrina;
use App\Servicios\Vitrina\CatalogoVitrina;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use InvalidArgumentException;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * La caché va por delante de las consultas y no tiene ámbito de tienda: si
 * una llave no distingue la tienda, B recibe lo de A sin que el global scope
 * llegue a enterarse. Las dos tiendas usan a propósito los mismos slugs
 * (categoría, producto y página) con contenido distinto, que es justo el caso
 * en que una llave mal construida choca.
 *
 * Usa truncado en lugar de transacción porque incluye la búsqueda, y el
 * índice de texto completo de InnoDB solo ve filas confirmadas.
 */
class AislamientoCacheVitrinaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, DatabaseTruncation;

    private const RUTAS = [
        ['vitrina.portada', []],
        ['vitrina.categoria', ['categoria' => 'cafe']],
        ['vitrina.producto', ['producto' => 'cafe-de-altura']],
        ['vitrina.buscar', ['q' => 'cafe']],
        ['vitrina.pagina', ['pagina' => 'envios']],
    ];

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    /** Catálogo con los mismos slugs en ambas tiendas y una marca propia en cada dato. */
    private function sembrar(Tienda $tienda, string $marca, string $precio): Producto
    {
        $categoria = $this->crearCategoria($tienda, 'Café');
        $producto = $this->crearProductoSimple($tienda, 'Café de altura', $precio, categoria: $categoria, datos: ['descripcion_corta' => "Cosecha {$marca}"]);
        $this->crearProductoSimple($tienda, "Café exclusivo {$marca}", $precio, categoria: $categoria);
        $this->enTienda($tienda, fn () => app(ServicioPaginas::class)->crear([
            'titulo' => 'Envíos', 'slug' => 'envios', 'contenido' => "Política de envíos {$marca}", 'publicada' => true,
        ]));

        return $producto;
    }

    private function url(Tienda $tienda, string $ruta, array $parametros): string
    {
        return route($ruta, ['tienda' => $tienda->slug] + $parametros);
    }

    public function test_la_tienda_b_no_recibe_nada_de_la_cache_llenada_por_la_tienda_a(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'tienda-alfa', 'nombre' => 'Tienda Alfa']);
        $beta = $this->crearTiendaPublica(['slug' => 'tienda-beta', 'nombre' => 'Tienda Beta']);
        $cafeAlfa = $this->sembrar($alfa, 'MARCAALFA', '85.00');
        $this->sembrar($beta, 'MARCABETA', '99.50');

        // 1. Se navega A hasta llenar la caché.
        foreach (self::RUTAS as [$ruta, $parametros]) {
            $this->get($this->url($alfa, $ruta, $parametros))->assertOk()->assertSee('MARCAALFA');
        }

        // La caché de A quedó llena de verdad: un cambio que no la invalida no se ve.
        $this->enTienda($alfa, fn () => Producto::whereKey($cafeAlfa->id)->update(['descripcion_corta' => 'Cosecha CAMBIADA']));
        $this->get($this->url($alfa, 'vitrina.producto', ['producto' => 'cafe-de-altura']))
            ->assertSee('Cosecha MARCAALFA')
            ->assertDontSee('CAMBIADA');

        // 2. Las mismas rutas en B: solo lo de B, nada de A. (Comprobado: si la tienda
        //    se quita de la llave de datos y de la de versión, esta parte falla.)
        foreach (self::RUTAS as [$ruta, $parametros]) {
            $this->get($this->url($beta, $ruta, $parametros))
                ->assertOk()
                ->assertSee('MARCABETA')
                ->assertDontSee('MARCAALFA')
                ->assertDontSee('Tienda Alfa')
                ->assertDontSee('Q85.00');
        }
    }

    public function test_sin_tienda_activa_no_se_arma_ninguna_llave(): void
    {
        $this->expectException(SinTiendaActiva::class);

        app(CatalogoVitrina::class)->hayProductos();
    }

    public function test_una_llave_con_tienda_invalida_se_rechaza(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(CacheVitrina::class)->recordar(0, 'portada', fn () => 'nunca');
    }
}
