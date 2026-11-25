<?php

namespace Tests\Feature\Devoluciones;

use App\Models\Devolucion;
use App\Models\PedidoItem;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Las devoluciones de una tienda no se registran, aprueban ni ven desde otra
 * (403 en el panel). Dentro de la tienda, el empleado consulta pero no las
 * registra ni las aprueba.
 */
class AccesoCruzadoDevolucionesTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    public function test_otra_tienda_no_registra_aprueba_ni_ve_las_devoluciones(): void
    {
        $this->crearUbicaciones();
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoEntregado($cafe, '85.00', 3);
        $item = $this->enTienda($cafe, fn () => PedidoItem::where('pedido_id', $pedido->id)->firstOrFail());
        $datos = ['motivo' => 'Defecto', 'items' => [$item->id => ['cantidad' => 1, 'reingresa' => '1']]];

        $intruso = $this->duenoDe($otra);
        $this->actingAs($intruso)->post(route('panel.devoluciones.store', $pedido), $datos)->assertForbidden();

        $this->actingAs($this->duenoDe($cafe))->post(route('panel.devoluciones.store', $pedido), $datos)->assertSessionHasNoErrors();
        $devolucion = $this->enTienda($cafe, fn () => Devolucion::sole());

        $this->actingAs($intruso)->post(route('panel.devoluciones.aprobar', $devolucion))->assertForbidden();
        $this->actingAs($intruso)->post(route('panel.devoluciones.rechazar', $devolucion))->assertForbidden();
        $this->actingAs($intruso)->post(route('panel.devoluciones.reembolso', $devolucion), ['metodo_reembolso' => 'efectivo', 'monto_reembolsado' => '1.00'])->assertForbidden();
        $this->actingAs($intruso)->get(route('panel.devoluciones.index'))->assertOk()->assertDontSee('Defecto');
        $this->actingAs($this->duenoDe($cafe))->get(route('panel.devoluciones.index'))->assertOk()->assertSee('Defecto');

        $empleado = $this->crearEmpleado($cafe);
        $this->actingAs($empleado)->get(route('panel.devoluciones.index'))->assertOk()->assertSee('Defecto');
        $this->actingAs($empleado)->post(route('panel.devoluciones.store', $pedido), $datos)->assertForbidden();
        $this->actingAs($empleado)->post(route('panel.devoluciones.aprobar', $devolucion))->assertForbidden();

        $this->assertSame(0, $this->enTienda($cafe, fn () => PedidoItem::where('pedido_id', $pedido->id)->value('cantidad_devuelta')));
        $this->assertSame(0, $this->enTienda(Tienda::findOrFail($otra->id), fn () => Devolucion::count()));
    }
}
