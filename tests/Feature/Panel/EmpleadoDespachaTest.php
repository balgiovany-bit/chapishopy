<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Hueco 6 del flujo: el empleado despacha (preparación, en camino, listo,
 * no se pudo entregar, entregado) pero no cancela ni toca dinero: no marca
 * pagado, no manda a revisión y no marca «entregado y cobrado» un pedido
 * de contra entrega.
 */
class EmpleadoDespachaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function pedidoEn(Tienda $tienda, string $metodoPago = 'contra_entrega'): Pedido
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 10));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 1), $this->datosCheckout(['metodo_pago' => $metodoPago]))->assertRedirect();
        $this->flushSession();

        return $this->pedidosDe($tienda)->last();
    }

    private function estadoDe(Tienda $tienda, Pedido $pedido): EstadoPedido
    {
        return $this->enTienda($tienda, fn () => Pedido::find($pedido->id)->estado);
    }

    public function test_el_empleado_despacha_un_pedido_pagado_de_punta_a_punta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarTransferencia($tienda);
        $pedido = $this->pedidoEn($tienda, 'transferencia');
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasNoErrors();
        $empleado = $this->crearEmpleado($tienda);

        $pasos = [
            ['estado' => 'EN_PREPARACION'],
            ['estado' => 'EN_RUTA', 'courier' => 'Cargo Expreso', 'guia_envio' => 'CE-1'],
            ['estado' => 'NO_ENTREGADO', 'nota' => 'No había nadie'],
            ['estado' => 'EN_RUTA', 'courier' => 'Cargo Expreso', 'guia_envio' => 'CE-2'],
            ['estado' => 'ENTREGADO'],
        ];
        foreach ($pasos as $datos) {
            $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), $datos)->assertSessionHasNoErrors();
        }

        $this->enTienda($tienda, function () use ($pedido, $empleado) {
            $actual = Pedido::with('estados')->find($pedido->id);
            $this->assertSame(EstadoPedido::Entregado, $actual->estado);
            $this->assertSame($empleado->id, $actual->estados->sortBy('id')->last()->usuario_id);
        });
    }

    public function test_el_empleado_no_cancela_ni_marca_pagado_ni_manda_a_revision(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarTransferencia($tienda);
        $pedido = $this->pedidoEn($tienda, 'transferencia');
        $empleado = $this->crearEmpleado($tienda);

        foreach (['PAGADO', 'REVISION', 'CANCELADO'] as $estado) {
            $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => $estado])->assertForbidden();
        }
        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($tienda, $pedido));

        // Ya en preparación, tampoco cancela.
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasNoErrors();
        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_PREPARACION'])->assertSessionHasNoErrors();
        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO'])->assertForbidden();
        $this->assertSame(EstadoPedido::EnPreparacion, $this->estadoDe($tienda, $pedido));
    }

    public function test_con_contra_entrega_el_empleado_prepara_y_despacha_pero_no_cobra(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pedidoEn($tienda, 'contra_entrega');
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_PREPARACION'])->assertSessionHasNoErrors();
        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_RUTA', 'courier' => 'Guatex', 'guia_envio' => 'GX-9'])->assertSessionHasNoErrors();

        // «Entregado y cobrado» registra el pago: eso queda para dueño y administrador.
        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'ENTREGADO'])->assertForbidden();
        $this->assertSame(EstadoPedido::EnRuta, $this->estadoDe($tienda, $pedido));

        $this->actingAs($empleado)->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertSee('No se pudo entregar')->assertDontSee('Marcar entregado y cobrado');
        $this->actingAs($this->duenoDe($tienda))->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertSee('Marcar entregado y cobrado');
    }

    public function test_el_empleado_solo_ve_los_botones_que_puede_usar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->pedidoEn($tienda, 'contra_entrega');
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->get(route('panel.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Cambiar estado')
            ->assertSee('Pasar a preparación')
            ->assertDontSee('Marcar como pagado')
            ->assertDontSee('Enviar a revisión')
            ->assertDontSee('Cancelar pedido');
    }

    public function test_el_empleado_de_otra_tienda_recibe_403(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $ajeno = $this->pedidoEn($textiles, 'contra_entrega');
        $intruso = $this->crearEmpleado($cafe);

        $this->actingAs($intruso)->patch(route('panel.pedidos.estado', $ajeno), ['estado' => 'EN_PREPARACION'])->assertForbidden();
        $this->assertSame(EstadoPedido::Pendiente, $this->estadoDe($textiles, $ajeno));
    }
}
