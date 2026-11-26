<?php

namespace Tests\Feature\Inventario;

use App\Models\PedidoItem;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * inventario:verificar es la comprobación que cierra la prueba de carga: el
 * stock de cada variante es la suma de su libro de movimientos, ninguno es
 * negativo, y cada pedido tiene su venta (y su liberación si se canceló).
 */
class InventarioIntegroTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    public function test_ventas_cancelaciones_y_devoluciones_dejan_el_inventario_integro(): void
    {
        $this->crearUbicaciones();
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);

        $this->pedidoPagado($cafe);
        $cancelado = $this->pedidoPagado($cafe);
        $this->actingAs($this->duenoDe($cafe))->patch(route('panel.pedidos.estado', $cancelado), ['estado' => 'CANCELADO'])->assertSessionHasNoErrors();
        $entregado = $this->pedidoEntregado($otra, '85.00', 3);
        $item = $this->enTienda($otra, fn () => PedidoItem::where('pedido_id', $entregado->id)->firstOrFail());
        $this->actingAs($this->duenoDe($otra))->post(route('panel.devoluciones.store', $entregado), [
            'motivo' => 'Talla', 'items' => [$item->id => ['cantidad' => 1, 'reingresa' => '1']],
        ]);

        $this->artisan('inventario:verificar')->expectsOutputToContain('Inventario íntegro')->assertSuccessful();

        // El resumen por producto que se reporta de la prueba de carga.
        $this->artisan('inventario:verificar', ['--tienda' => 'cafe-antigua'])
            ->expectsTable(['Producto', 'Entradas', 'Vendido', 'Devuelto', 'Stock final'], $this->enTienda($cafe, fn () => Variante::with('producto')->orderBy('id')->get()
                ->map(fn ($variante) => [$variante->producto->nombre, 20, 20 - $variante->stock, 0, $variante->stock])->all()))
            ->expectsOutputToContain('Pedidos en cafe-antigua: 2')
            ->assertSuccessful();

        // Un cambio de stock que no pasa por el libro de movimientos se detecta.
        $this->enTienda($cafe, fn () => Variante::query()->orderBy('id')->firstOrFail()->forceFill(['stock' => 999])->save());
        $this->artisan('inventario:verificar')->expectsOutputToContain('no coincide con su libro de movimientos')->assertFailed();
    }
}
