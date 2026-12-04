<?php

namespace Tests\Feature\Catalogo;

use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Costo de compra por variante (el usuario, 03/12/2026: «sí, hazlo»). Es un
 * dato interno de la tienda: se edita en la tabla de variantes, nunca sale a
 * la vitrina y se congela en el renglón del pedido al comprar, como el precio,
 * para que la ganancia de una venta no cambie si después cambia el costo.
 */
class CostoVarianteTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->alfa = $this->crearTiendaFacturable('alfa');
        $this->beta = $this->crearTiendaFacturable('beta', atributos: ['nit' => $this->nitValido('7654321')]);
    }

    private function guardarCosto(Tienda $tienda, Producto $producto, ?string $costo)
    {
        $variante = $this->varianteDe($producto);

        return $this->actingAs($this->duenoDe($tienda), 'web')->put(route('panel.productos.variantes.actualizar', $producto), [
            'variantes' => [$variante->id => [
                'sku' => $variante->sku, 'precio' => '85.00', 'precio_comparacion' => '', 'stock' => (string) $variante->stock,
                'activa' => '1', 'costo' => $costo,
            ]],
        ]);
    }

    private function costoDe(Tienda $tienda, Producto $producto): ?string
    {
        return $this->enTienda($tienda, fn () => Variante::where('producto_id', $producto->id)->value('costo'));
    }

    public function test_el_dueno_guarda_y_borra_el_costo(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de altura', '85.00', 10);

        $this->guardarCosto($this->alfa, $producto, ' 50.5 ')->assertSessionHasNoErrors();
        $this->assertSame('50.50', $this->costoDe($this->alfa, $producto));

        $this->guardarCosto($this->alfa, $producto, '')->assertSessionHasNoErrors();
        $this->assertNull($this->costoDe($this->alfa, $producto), 'Vacío es «sin costo registrado»');
    }

    public function test_un_costo_invalido_se_rechaza(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de altura', '85.00', 10);

        foreach (['-5', 'abc', '1e3', '12.345'] as $malo) {
            $this->guardarCosto($this->alfa, $producto, $malo)->assertSessionHasErrors('variantes.*.costo');
        }
        $this->assertNull($this->costoDe($this->alfa, $producto));
    }

    public function test_otra_tienda_no_cambia_el_costo(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de altura', '85.00', 10);
        $variante = $this->varianteDe($producto);

        $this->actingAs($this->duenoDe($this->beta), 'web')->put(route('panel.productos.variantes.actualizar', $producto), [
            'variantes' => [$variante->id => ['sku' => $variante->sku, 'precio' => '85.00', 'stock' => '10', 'activa' => '1', 'costo' => '1.00']],
        ])->assertForbidden();

        $this->assertNull($this->costoDe($this->alfa, $producto));
    }

    public function test_el_costo_nunca_sale_a_la_vitrina(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Café de altura', '85.00', 10);
        $this->guardarCosto($this->alfa, $producto, '37.41')->assertSessionHasNoErrors();

        $this->get(route('vitrina.producto', ['tienda' => 'alfa', 'producto' => $producto->slug]))->assertOk()->assertDontSee('37.41');
        $this->get(route('vitrina.catalogo', ['tienda' => 'alfa']))->assertOk()->assertDontSee('37.41');
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.productos.edit', $producto))
            ->assertOk()->assertSee('name="variantes['.$this->varianteDe($producto)->id.'][costo]" value="37.41"', false);
    }

    public function test_el_costo_se_congela_en_el_pedido(): void
    {
        $pedido = $this->pedidoPagado($this->alfa, '85.00', 2);
        $item = $this->enTienda($this->alfa, fn () => PedidoItem::where('pedido_id', $pedido->id)->firstOrFail());
        $this->assertNull($item->costo_unitario, 'Sin costo registrado, el renglón tampoco lo tiene');

        $producto = $this->crearProductoSimple($this->alfa, 'Taza', '50.00', 10);
        $this->guardarCosto($this->alfa, $producto, '30.00')->assertSessionHasNoErrors();
        $variante = $this->varianteDe($producto);
        $this->pagar($this->alfa, $this->llenarCarrito($this->alfa, $variante, 2), $this->datosCheckout())->assertRedirect();
        $this->flushSession();

        $this->guardarCosto($this->alfa, $producto, '45.00')->assertSessionHasNoErrors();

        $renglon = $this->enTienda($this->alfa, fn () => PedidoItem::where('variante_id', $variante->id)->firstOrFail());
        $this->assertSame('30.00', $renglon->costo_unitario);
    }
}
