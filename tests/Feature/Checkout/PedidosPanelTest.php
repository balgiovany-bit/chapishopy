<?php

namespace Tests\Feature\Checkout;

use App\Enums\EstadoPedido;
use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\RegistroAuditoria;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\User;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Panel de pedidos: cada transición se valida contra la tabla de transiciones
 * permitidas y deja su fila en pedido_estados; cancelar libera el stock una
 * sola vez; la tarea programada libera los pendientes vencidos; y un pedido
 * de otra tienda responde 403.
 */
class PedidosPanelTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    /** @return array{0: Pedido, 1: Variante} */
    private function pedidoEn(Tienda $tienda, int $cantidad = 2, int $stock = 10, string $metodoPago = 'contra_entrega'): array
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', $stock));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, $cantidad), $this->datosCheckout(['metodo_pago' => $metodoPago]))->assertRedirect();
        $this->flushSession();

        return [$this->pedidosDe($tienda)->last(), $variante];
    }

    private function stock(Tienda $tienda, Variante $variante): int
    {
        return $this->enTienda($tienda, fn () => Variante::find($variante->id)->stock);
    }

    public function test_el_dueno_lista_y_ve_solo_sus_pedidos(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        [$pedido] = $this->pedidoEn($cafe);
        $this->pedidoEn($textiles);

        $respuesta = $this->actingAs($this->duenoDe($cafe))->get(route('panel.pedidos.index'))->assertOk();
        $this->assertCount(1, $respuesta->viewData('pedidos')->items());

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertSee('Ana López')->assertSee('Café de altura')->assertSee('Q205.00');
    }

    public function test_un_pedido_ajeno_recibe_403_al_verlo_o_cambiar_su_estado(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        [$ajeno] = $this->pedidoEn($textiles);
        $intruso = $this->duenoDe($cafe);

        $this->actingAs($intruso)->get(route('panel.pedidos.show', $ajeno))->assertForbidden();
        $this->actingAs($intruso)->patch(route('panel.pedidos.estado', $ajeno), ['estado' => 'CANCELADO'])->assertForbidden();

        $this->enTienda($textiles, fn () => $this->assertSame(EstadoPedido::Pendiente, Pedido::find($ajeno->id)->estado));
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::AccesoDenegado)->where('actor_id', $intruso->id)->exists());
    }

    public function test_las_transiciones_validas_dejan_su_rastro_y_las_invalidas_se_rechazan(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido] = $this->pedidoEn($tienda);
        $dueno = $this->duenoDe($tienda);

        // De PENDIENTE no se salta a ENTREGADO.
        $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'ENTREGADO'])->assertSessionHasErrors('estado');

        foreach (['PAGADO', 'EN_PREPARACION'] as $estado) {
            $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), ['estado' => $estado, 'nota' => "Paso a {$estado}"])->assertSessionHasNoErrors();
        }
        $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_RUTA', 'courier' => 'Cargo Expreso', 'guia_envio' => 'CE-12345'])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'ENTREGADO'])->assertSessionHasNoErrors();

        // De ENTREGADO no se vuelve a PENDIENTE.
        $this->actingAs($dueno)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PENDIENTE'])->assertSessionHasErrors('estado');

        $this->enTienda($tienda, function () use ($pedido, $dueno) {
            $actual = Pedido::with('estados')->find($pedido->id);
            $this->assertSame(EstadoPedido::Entregado, $actual->estado);
            $this->assertSame('Cargo Expreso', $actual->courier);
            $this->assertSame('CE-12345', $actual->guia_envio);
            $this->assertSame(
                [null, 'PENDIENTE', 'PAGADO', 'EN_PREPARACION', 'EN_RUTA'],
                $actual->estados->sortBy('id')->map(fn ($fila) => $fila->estado_anterior?->value)->values()->all(),
            );
            $this->assertSame($dueno->id, $actual->estados->sortBy('id')->last()->usuario_id);
        });
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::PedidoEstadoCambiado)->exists());
    }

    public function test_cancelar_libera_el_stock_una_sola_vez(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido, $variante] = $this->pedidoEn($tienda, cantidad: 3, stock: 10);
        $this->assertSame(7, $this->stock($tienda, $variante));

        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO', 'nota' => 'El cliente desistió'])->assertSessionHasNoErrors();
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'CANCELADO'])->assertSessionHasErrors('estado');

        $this->assertSame(10, $this->stock($tienda, $variante));
        $this->enTienda($tienda, function () use ($pedido, $variante) {
            $this->assertNotNull(Pedido::find($pedido->id)->stock_liberado_at);
            $this->assertSame(1, MovimientoInventario::where('variante_id', $variante->id)->where('tipo', 'liberacion')->count());
        });
    }

    public function test_la_tarea_libera_los_pedidos_pendientes_vencidos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarTransferencia($tienda);
        config(['plataforma.minutos_pedido_pendiente' => 60]);
        [$vencido, $variante] = $this->pedidoEn($tienda, cantidad: 2, stock: 10, metodoPago: 'transferencia');
        [$reciente] = $this->pedidoEn($tienda, cantidad: 1, stock: 10, metodoPago: 'transferencia');
        // Contra entrega se paga al recibir: no vence solo aunque sea viejo.
        [$contraEntrega] = $this->pedidoEn($tienda, cantidad: 1, stock: 10, metodoPago: 'contra_entrega');
        $this->enTienda($tienda, fn () => Pedido::whereIn('id', [$vencido->id, $contraEntrega->id])->update(['created_at' => now()->subMinutes(61)]));

        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();
        $this->artisan('pedidos:liberar-vencidos')->assertSuccessful();

        $this->enTienda($tienda, function () use ($vencido, $reciente, $contraEntrega) {
            $this->assertSame(EstadoPedido::Cancelado, Pedido::find($vencido->id)->estado);
            $this->assertSame(EstadoPedido::Pendiente, Pedido::find($reciente->id)->estado);
            $this->assertSame(EstadoPedido::Pendiente, Pedido::find($contraEntrega->id)->estado);
        });
        $this->assertSame(10, $this->stock($tienda, $variante));
    }

    public function test_el_empleado_ve_los_pedidos_pero_no_cambia_su_estado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        [$pedido] = $this->pedidoEn($tienda);
        $empleado = $this->crearEmpleado($tienda);
        $administrador = User::factory()->for($tienda)->state(['rol' => RolUsuario::Administrador])->create();

        $this->actingAs($empleado)->get(route('panel.pedidos.show', $pedido))->assertOk();
        $this->actingAs($empleado)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertForbidden();
        $this->actingAs($administrador)->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'PAGADO'])->assertSessionHasNoErrors();
    }
}
