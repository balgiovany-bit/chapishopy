<?php

namespace Tests\Feature\Checkout;

use App\Enums\EstadoPedido;
use App\Models\Pedido;
use App\Models\TarifaEnvio;
use App\Models\Tienda;
use App\Models\User;
use App\Servicios\Pedidos\ServicioEstadosPedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Un pedido contra entrega no vence solo (se cobra al entregar), así que si
 * nadie lo atiende aparta su stock para siempre. A los tres días sin moverse
 * de PENDIENTE, la campanita avisa al equipo de su tienda, una sola vez.
 */
class AvisoContraEntregaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function comprar(Tienda $tienda, string $metodo = 'contra_entrega'): Pedido
    {
        if ($this->enTienda($tienda, fn () => TarifaEnvio::doesntExist())) {
            $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        }
        if ($metodo === 'transferencia') {
            $this->habilitarTransferencia($tienda);
        }
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Taza de barro '.Str::random(4), '60.00', 10));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['metodo_pago' => $metodo]))->assertRedirect();
        $this->flushSession();

        return $this->pedidosDe($tienda)->last();
    }

    /** Avisos de pedido contra entrega sin atender que tiene esta persona. */
    private function avisos(User $usuario): int
    {
        return $usuario->notifications()->get()->where('data.tipo', 'contra_entrega_sin_atender')->count();
    }

    public function test_a_los_tres_dias_avisa_una_sola_vez_al_equipo_de_su_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($cafe);
        $pedido = $this->comprar($cafe);
        $this->comprar($otra, 'contra_entrega');
        // El de la otra tienda se atendió: no debe avisar.
        $this->enTienda($otra, fn () => app(ServicioEstadosPedido::class)->cambiar($this->pedidosDe($otra)->sole(), EstadoPedido::EnPreparacion));

        $this->travel(3)->days();
        $this->travel(1)->hours();
        $this->artisan('pedidos:avisar-contra-entrega')->assertSuccessful();
        $this->artisan('pedidos:avisar-contra-entrega')->assertSuccessful();

        $this->assertSame(1, $this->avisos($this->duenoDe($cafe)));
        $this->assertSame(1, $this->avisos($empleado));
        $this->assertSame(0, $this->avisos($this->duenoDe($otra)));

        $aviso = $this->duenoDe($cafe)->notifications()->get()->firstWhere('data.tipo', 'contra_entrega_sin_atender');
        $this->assertStringContainsString("#{$pedido->numero}", $aviso->data['texto']);
        $this->assertSame(['pedido' => $pedido->id], $aviso->data['parametros']);
        $this->actingAs($this->duenoDe($cafe))->get(route('panel.notificaciones.index'))
            ->assertOk()->assertSee('Contra entrega sin atender');
    }

    public function test_antes_de_tres_dias_no_avisa(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->comprar($cafe);

        $this->travel(2)->days();
        $this->artisan('pedidos:avisar-contra-entrega')->assertSuccessful();

        $this->assertSame(0, $this->avisos($this->duenoDe($cafe)));
    }

    public function test_solo_avisa_de_contra_entrega_pendiente(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->comprar($cafe, 'transferencia');
        $preparado = $this->comprar($cafe);
        $this->enTienda($cafe, fn () => app(ServicioEstadosPedido::class)->cambiar($preparado, EstadoPedido::EnPreparacion));

        $this->travel(4)->days();
        $this->artisan('pedidos:avisar-contra-entrega')->assertSuccessful();

        $this->assertSame(0, $this->avisos($this->duenoDe($cafe)));
    }
}
