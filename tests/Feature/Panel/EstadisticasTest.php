<?php

namespace Tests\Feature\Panel;

use App\Enums\PeriodoEstadisticas;
use App\Enums\RegimenFiscal;
use App\Enums\RolUsuario;
use App\Models\Devolucion;
use App\Models\PedidoItem;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Panel\ServicioEstadisticas;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Estadísticas del comercio (pendiente acordado con el usuario, 03/12/2026):
 * ventas del periodo, más vendidos, resumen contable con IVA y devoluciones, e
 * inventario en unidades y en dinero. Cada tienda ve solo lo suyo; el empleado
 * no ve montos de la tienda.
 */
class EstadisticasTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->alfa = $this->crearTiendaFacturable('alfa');
        $this->beta = $this->crearTiendaFacturable('beta', RegimenFiscal::PequenoContribuyente, ['nit' => $this->nitValido('7654321')]);
    }

    private function estadisticas(Tienda $tienda, PeriodoEstadisticas $periodo = PeriodoEstadisticas::TreintaDias): array
    {
        return $this->enTienda($tienda, fn () => app(ServicioEstadisticas::class)->para($periodo));
    }

    public function test_ventas_ticket_y_mas_vendidos_del_periodo_solo_de_su_tienda(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);   // 170 + 35 de envío = 205
        $this->pedidoPagado($this->alfa, '100.00', 1);  // 100 + 35 = 135
        $this->pedidoPagado($this->beta, '999.00', 1);

        $datos = $this->estadisticas($this->alfa);

        $this->assertSame('340.00', $datos['ventas']['total']);
        $this->assertSame(2, $datos['ventas']['pedidos']);
        $this->assertSame('170.00', $datos['ventas']['ticket']);
        $this->assertSame('70.00', $datos['ventas']['envios']);
        $this->assertSame(3, $datos['ventas']['unidades']);
        $this->assertCount(2, $datos['productos']);
        $this->assertSame(2, $datos['productos'][0]['unidades']);
        $this->assertSame('170.00', $datos['productos'][0]['monto']);
        $this->assertCount(30, $datos['serie']);
        $this->assertSame('340.00', $datos['serie'][29]['monto'], 'Lo de hoy cae en el último día');
        $this->assertSame(100, $datos['serie'][29]['proporcion']);
    }

    public function test_un_pedido_sin_cobrar_no_cuenta_como_venta(): void
    {
        $variante = $this->varianteDe($this->crearProductoSimple($this->alfa, 'Taza', '50.00', 10));
        $this->crearTarifa($this->alfa, $this->guatemala, null, '35.00');
        $this->pagar($this->alfa, $this->llenarCarrito($this->alfa, $variante), $this->datosCheckout())->assertRedirect();

        $this->assertSame('0.00', $this->estadisticas($this->alfa)['ventas']['total']);
        $this->assertSame('0.00', $this->estadisticas($this->alfa)['ventas']['ticket']);
    }

    public function test_resumen_contable_con_iva_desglosado_y_devoluciones(): void
    {
        $pedido = $this->pedidoEntregado($this->alfa, '112.00', 1); // 112 + 35 = 147: gravable 131.25, IVA 15.75
        $item = $this->enTienda($this->alfa, fn () => PedidoItem::where('pedido_id', $pedido->id)->firstOrFail());
        $this->actingAs($this->duenoDe($this->alfa))->post(route('panel.devoluciones.store', $pedido), [
            'motivo' => 'No era el color',
            'items' => [$item->id => ['cantidad' => 1, 'reingresa' => '1']],
            'devolver_envio' => '0',
        ])->assertSessionHasNoErrors();
        $devolucion = $this->enTienda($this->alfa, fn () => Devolucion::latest('id')->firstOrFail());
        $this->actingAs($this->duenoDe($this->alfa))->post(route('panel.devoluciones.aprobar', $devolucion))->assertSessionHasNoErrors();

        $contabilidad = $this->estadisticas($this->alfa)['contabilidad'];

        $this->assertSame('147.00', $contabilidad['bruto']);
        $this->assertSame('112.00', $contabilidad['devoluciones']);
        $this->assertSame('35.00', $contabilidad['neto']);
        $this->assertSame(1, $contabilidad['facturas']['cantidad']);
        $this->assertSame('15.75', $contabilidad['facturas']['iva']);
        $this->assertSame(1, $contabilidad['notas']['cantidad']);
        $this->assertSame('12.00', $contabilidad['notas']['iva']);
        $this->assertSame('3.75', $contabilidad['ivaNeto']);
    }

    public function test_el_pequeno_contribuyente_no_desglosa_iva(): void
    {
        $this->pedidoPagado($this->beta, '100.00', 1);

        $contabilidad = $this->estadisticas($this->beta)['contabilidad'];

        $this->assertSame(1, $contabilidad['facturas']['cantidad']);
        $this->assertSame('0.00', $contabilidad['facturas']['iva']);
        $this->assertSame('135.00', $contabilidad['facturas']['total']);
    }

    public function test_inventario_en_unidades_y_a_precio_de_venta(): void
    {
        $this->crearProductoSimple($this->alfa, 'Mochila', '250.50', 4);
        $this->crearProductoSimple($this->alfa, 'Gorra', '75.00', 0);
        $this->crearProductoSimple($this->alfa, 'Borrador sin publicar', '10.00', 3, publicar: false);
        $this->crearProductoSimple($this->beta, 'Ajena', '1000.00', 50);

        $inventario = $this->estadisticas($this->alfa)['inventario'];

        $this->assertSame(7, $inventario['unidades']);
        $this->assertSame('1032.00', $inventario['valor']); // 4 × 250.50 + 3 × 10
        $this->assertSame(3, $inventario['variantes']);
        $this->assertSame(1, $inventario['agotadas']);
    }

    /** Compra pagada de un producto con costo registrado. */
    private function ventaConCosto(Tienda $tienda, string $precio, ?string $costo, int $cantidad): void
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $producto = $this->crearProductoSimple($tienda, 'Producto '.$precio, $precio, 20);
        $this->enTienda($tienda, fn () => Variante::where('producto_id', $producto->id)->update(['costo' => $costo]));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $this->varianteDe($producto), $cantidad), $this->datosCheckout())->assertRedirect();
        $this->flushSession();
        $pedido = $this->pedidosDe($tienda)->last();
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasNoErrors();
        $this->flushSession();
    }

    public function test_ganancia_de_lo_vendido_con_costo_registrado(): void
    {
        $this->ventaConCosto($this->alfa, '85.00', '50.00', 2);   // vende 170, costó 100
        $this->ventaConCosto($this->alfa, '40.00', '10.00', 1);   // vende 40, costó 10
        $this->ventaConCosto($this->alfa, '99.00', null, 1);      // sin costo: no entra
        $this->ventaConCosto($this->beta, '500.00', '1.00', 1);   // de otra tienda

        $ganancia = $this->estadisticas($this->alfa)['ganancia'];

        $this->assertSame('210.00', $ganancia['ventas']);
        $this->assertSame('110.00', $ganancia['costo']);
        $this->assertSame('100.00', $ganancia['ganancia']);
        $this->assertSame('47.6', $ganancia['margen']);
        $this->assertSame(1, $ganancia['renglonesSinCosto']);
    }

    public function test_sin_costos_no_hay_margen(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);

        $ganancia = $this->estadisticas($this->alfa)['ganancia'];

        $this->assertSame('0.00', $ganancia['ganancia']);
        $this->assertNull($ganancia['margen']);
        $this->assertSame(1, $ganancia['renglonesSinCosto']);
    }

    public function test_inventario_a_costo(): void
    {
        $mochila = $this->crearProductoSimple($this->alfa, 'Mochila', '250.00', 4);
        $this->crearProductoSimple($this->alfa, 'Gorra', '75.00', 3);
        $this->enTienda($this->alfa, fn () => Variante::where('producto_id', $mochila->id)->update(['costo' => '120.25']));

        $inventario = $this->estadisticas($this->alfa)['inventario'];

        $this->assertSame('481.00', $inventario['valorCosto']);
        $this->assertSame(1, $inventario['sinCosto'], 'La gorra tiene existencias y no tiene costo');
    }

    public function test_las_variantes_inactivas_no_cuentan_en_el_inventario(): void
    {
        $producto = $this->crearProductoSimple($this->alfa, 'Mochila', '100.00', 4);
        $this->enTienda($this->alfa, fn () => Variante::where('producto_id', $producto->id)->update(['activa' => false]));

        $this->assertSame(0, $this->estadisticas($this->alfa)['inventario']['unidades']);
    }

    public function test_el_periodo_va_en_hora_de_guatemala_y_el_anio_por_mes(): void
    {
        // 2 de enero a las 03:00 UTC son las 21:00 del 1 de enero en Guatemala.
        $ahora = CarbonImmutable::parse('2027-01-02 03:00:00', 'UTC');
        [$desde, $hasta] = PeriodoEstadisticas::EsteMes->rango($ahora->setTimezone('America/Guatemala'));
        $this->assertSame('2027-01-01 00:00', $desde->format('Y-m-d H:i'));
        $this->assertSame('2027-01-02 00:00', $hasta->format('Y-m-d H:i'));
        $this->assertSame('2027-01-01 06:00', $desde->utc()->format('Y-m-d H:i'));

        [$desde, $hasta] = PeriodoEstadisticas::MesAnterior->rango(CarbonImmutable::parse('2027-03-31 10:00', 'America/Guatemala'));
        $this->assertSame(['2027-02-01', '2027-03-01'], [$desde->format('Y-m-d'), $hasta->format('Y-m-d')]);

        $serie = $this->enTienda($this->alfa, fn () => app(ServicioEstadisticas::class)->para(PeriodoEstadisticas::EsteAnio, CarbonImmutable::parse('2027-05-10 12:00', 'UTC'))['serie']);
        $this->assertCount(5, $serie);
    }

    public function test_dueno_y_administrador_entran_y_el_empleado_no(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);
        $this->pedidoPagado($this->beta, '999.00', 1);

        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('panel.estadisticas'))
            ->assertOk()
            ->assertSee('Q205.00')
            ->assertDontSee('Q1,034.00')
            ->assertSee('Café de altura', false);

        $administrador = $this->crearEmpleado($this->alfa, ['rol' => RolUsuario::Administrador]);
        $this->actingAs($administrador, 'web')->get(route('panel.estadisticas', ['periodo' => 'este-anio']))->assertOk();

        $this->actingAs($administrador, 'web')->get(route('panel.inicio'))->assertSee(route('panel.estadisticas'), false);

        $empleado = $this->crearEmpleado($this->alfa, ['rol' => RolUsuario::Empleado]);
        $this->actingAs($empleado, 'web')->get(route('panel.estadisticas'))->assertForbidden();
        $this->actingAs($empleado, 'web')->get(route('panel.inicio'))->assertOk()->assertDontSee(route('panel.estadisticas'), false);
    }

    public function test_un_periodo_inventado_se_rechaza(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')
            ->get(route('panel.estadisticas', ['periodo' => '1000-anios']))
            ->assertSessionHasErrors('periodo');
    }
}
