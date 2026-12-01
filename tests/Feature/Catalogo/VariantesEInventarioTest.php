<?php

namespace Tests\Feature\Catalogo;

use App\Enums\TipoMovimientoInventario;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\User;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioCategorias;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Catalogo\ServicioOpciones;
use App\Servicios\Catalogo\ServicioProductos;
use App\Servicios\Catalogo\ServicioVariantes;
use App\Servicios\Excepciones\ReglaCatalogo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class VariantesEInventarioTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function crearSimple(User $dueno, string $nombre = 'Taza de barro', ?string $sku = null, int $stock = 5): Producto
    {
        return app(ServicioProductos::class)->crear([
            'nombre' => $nombre, 'tiene_opciones' => false, 'sku' => $sku, 'precio' => '45.50', 'stock' => $stock,
        ], $dueno);
    }

    public function test_un_producto_sin_opciones_recibe_una_variante_unica_con_huella_vacia(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $producto = $this->crearSimple($dueno);
            $variante = $producto->variantes()->sole();

            $this->assertSame('', $variante->huella);
            $this->assertSame(5, $variante->stock);
            $this->assertSame('45.50', $variante->precio);
            $this->assertNotEmpty($variante->sku);

            // El stock inicial queda en el libro de movimientos.
            $movimiento = MovimientoInventario::sole();
            $this->assertSame(TipoMovimientoInventario::Entrada, $movimiento->tipo);
            $this->assertSame(5, $movimiento->cantidad);
            $this->assertSame(5, $movimiento->stock_resultante);
        });
    }

    public function test_no_se_puede_crear_dos_veces_la_misma_combinacion(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $producto = app(ServicioProductos::class)->crear([
                'nombre' => 'Camisa', 'tiene_opciones' => true,
                'opciones' => [['nombre' => 'Color', 'valores' => 'Rojo, Azul']],
            ], $dueno);
            $servicio = app(ServicioVariantes::class);
            $rojo = $servicio->combinacionesFaltantes($producto)[0]['huella'];

            $servicio->generar($producto, [$rojo], '100.00', 1, $dueno);

            $this->assertCount(1, $servicio->combinacionesFaltantes($producto));
            $this->expectException(ReglaCatalogo::class);
            $servicio->generar($producto, [$rojo], '100.00', 1, $dueno);
        });
    }

    public function test_el_indice_unico_de_huella_es_la_ultima_barrera(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $producto = $this->crearSimple($dueno);

            $this->expectException(UniqueConstraintViolationException::class);
            $duplicada = new Variante(['sku' => 'OTRO-SKU', 'precio' => '1.00', 'huella' => '']);
            $duplicada->producto()->associate($producto);
            $duplicada->save();
        });
    }

    public function test_el_sku_es_unico_por_tienda_pero_dos_tiendas_pueden_repetirlo(): void
    {
        $duenoA = $this->crearDueno();
        $duenoB = $this->crearDueno();

        $this->enTienda($duenoA->tienda, fn () => $this->crearSimple($duenoA, 'Uno', 'TAZA-01'));
        $enB = $this->enTienda($duenoB->tienda, fn () => $this->crearSimple($duenoB, 'Uno', 'TAZA-01'));
        $this->assertSame('TAZA-01', $this->enTienda($duenoB->tienda, fn () => $enB->variantes()->sole()->sku));

        $this->expectException(ReglaCatalogo::class);
        $this->enTienda($duenoA->tienda, fn () => $this->crearSimple($duenoA, 'Dos', 'taza-01'));
    }

    public function test_un_producto_borrado_libera_su_slug_y_su_sku(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $original = $this->crearSimple($dueno, 'Taza de barro', 'TAZA-01');
            app(ServicioProductos::class)->eliminar($original, $dueno);

            $nuevo = $this->crearSimple($dueno, 'Taza de barro', 'TAZA-01');

            $this->assertSame($original->slug, $nuevo->slug);
            $this->assertSoftDeleted($original);
            $this->assertSame(1, Producto::count());
        });
    }

    public function test_ajustar_el_stock_deja_movimiento_y_nunca_queda_negativo(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $variante = $this->crearSimple($dueno)->variantes()->sole();
            $inventario = app(ServicioInventario::class);

            $inventario->ajustarA($variante, 2, $dueno, 'Conteo físico');
            $this->assertSame(2, $variante->refresh()->stock);

            $ajuste = MovimientoInventario::where('tipo', TipoMovimientoInventario::Ajuste)->sole();
            $this->assertSame(-3, $ajuste->cantidad);
            $this->assertSame(2, $ajuste->stock_resultante);
            $this->assertSame($dueno->id, $ajuste->usuario_id);

            $this->expectException(ReglaCatalogo::class);
            $inventario->ajustarA($variante, -1, $dueno);
        });
    }

    public function test_el_descuento_condicional_no_vende_lo_que_no_hay(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $variante = $this->crearSimple($dueno, stock: 1)->variantes()->sole();
            $inventario = app(ServicioInventario::class);

            $this->assertTrue($inventario->descontar($variante, 1, TipoMovimientoInventario::Venta));
            $this->assertFalse($inventario->descontar($variante, 1, TipoMovimientoInventario::Venta));
            $this->assertSame(0, $variante->refresh()->stock);
        });
    }

    public function test_maximo_tres_opciones_por_producto(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $producto = app(ServicioProductos::class)->crear([
                'nombre' => 'Bolsa', 'tiene_opciones' => true,
                'opciones' => [
                    ['nombre' => 'Tamaño', 'valores' => 'Chica, Grande'],
                    ['nombre' => 'Color', 'valores' => 'Negro'],
                    ['nombre' => 'Material', 'valores' => 'Cuero, Tela'],
                ],
            ], $dueno);

            $this->expectException(ReglaCatalogo::class);
            app(ServicioOpciones::class)->agregarOpcion($producto, 'Diseño', ['Liso']);
        });
    }

    public function test_no_se_publica_un_producto_sin_variantes_activas(): void
    {
        $dueno = $this->crearDueno();

        $this->enTienda($dueno->tienda, function () use ($dueno) {
            $producto = app(ServicioProductos::class)->crear([
                'nombre' => 'Sin variantes', 'tiene_opciones' => true,
                'opciones' => [['nombre' => 'Color', 'valores' => 'Rojo']],
            ], $dueno);

            $this->expectException(ReglaCatalogo::class);
            app(ServicioProductos::class)->publicar($producto, $dueno);
        });
    }

    public function test_el_limite_de_productos_del_plan_se_respeta(): void
    {
        $tienda = $this->crearTienda();
        $tienda->suscripcionVigente->plan->forceFill(['limite_productos' => 1])->save();
        $dueno = User::factory()->for($tienda)->dueno()->conDosFactores()->create();
        $categoria = $this->enTienda($tienda, fn () => app(ServicioCategorias::class)->crear(['nombre' => 'General']));

        $this->actingAs($dueno)->post(route('panel.productos.store'), [
            'nombre' => 'Primero', 'categoria_id' => $categoria->id, 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->post(route('panel.productos.store'), [
            'nombre' => 'Segundo', 'categoria_id' => $categoria->id, 'tiene_opciones' => '0', 'precio' => '10.00', 'stock' => 1,
        ])->assertSessionHas('error');

        $this->assertSame(1, $this->enTienda($tienda, fn () => Producto::count()));
    }

    public function test_los_montos_se_validan_como_decimales_de_dos_cifras(): void
    {
        $dueno = $this->crearDueno();

        foreach (['10.555', '-5.00', 'abc', '0'] as $precio) {
            $this->actingAs($dueno)->post(route('panel.productos.store'), [
                'nombre' => 'Precio '.$precio, 'tiene_opciones' => '0', 'precio' => $precio, 'stock' => 1,
            ])->assertSessionHasErrors('precio');
        }
    }
}
