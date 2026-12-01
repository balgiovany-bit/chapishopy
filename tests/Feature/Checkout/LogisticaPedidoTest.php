<?php

namespace Tests\Feature\Checkout;

use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Mail\PedidoEntregado;
use App\Mail\PedidoListoRetiro;
use App\Mail\PedidoNoEntregado;
use App\Models\DocumentoFiscal;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Logística del pedido, de la compra a la entrega:
 * - Contra entrega se prepara y se despacha sin cobrar; se cobra (y se factura) al entregar.
 * - Una entrega fallida se reintenta o se cancela, y la cancelación devuelve el stock.
 * - El retiro en tienda no va «en camino»: queda «listo para recoger», con código.
 * - La hoja de pedido se imprime para empacar y para la empresa de envío.
 * Siempre con dos tiendas: nada de una aparece en la otra.
 */
class LogisticaPedidoTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    private Variante $variante;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->crearUbicaciones();
        $this->tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '35.00');
        $this->habilitarTransferencia($this->tienda);
        $this->variante = $this->varianteDe($this->crearProductoSimple($this->tienda, 'Café de altura', '85.00', 10));
    }

    private function comprar(array $datos = []): Pedido
    {
        $this->pagar($this->tienda, $this->llenarCarrito($this->tienda, $this->variante, 2), $this->datosCheckout($datos))->assertRedirect();
        $this->flushSession();

        return $this->pedidosDe($this->tienda)->last();
    }

    private function cambiar(Pedido $pedido, EstadoPedido $estado, array $extra = [])
    {
        // Se limpia antes y no después: los errores del cambio deben poder revisarse.
        $this->flushSession();

        return $this->actingAs($this->duenoDe($this->tienda), 'web')
            ->patch(route('panel.pedidos.estado', $pedido), ['estado' => $estado->value] + $extra);
    }

    private function recargar(Pedido $pedido): Pedido
    {
        return $this->enTienda($this->tienda, fn () => Pedido::with('pagos')->findOrFail($pedido->id));
    }

    private function stock(): int
    {
        return $this->enTienda($this->tienda, fn () => Variante::findOrFail($this->variante->id)->stock);
    }

    private function facturas(Pedido $pedido): int
    {
        return $this->enTienda($this->tienda, fn () => DocumentoFiscal::where('pedido_id', $pedido->id)->count());
    }

    private const GUIA = ['courier' => 'Guatex', 'guia_envio' => 'GT-123456'];

    public function test_contra_entrega_se_prepara_y_despacha_sin_cobrar_y_se_cobra_al_entregar(): void
    {
        $pedido = $this->comprar(['metodo_pago' => 'contra_entrega']);

        $this->cambiar($pedido, EstadoPedido::EnPreparacion)->assertSessionHasNoErrors();
        $this->cambiar($pedido, EstadoPedido::EnRuta, self::GUIA)->assertSessionHasNoErrors();

        $enCamino = $this->recargar($pedido);
        $this->assertSame(EstadoPedido::EnRuta, $enCamino->estado);
        $this->assertSame(EstadoPago::Pendiente, $enCamino->pagos->sole()->estado, 'Todavía no se cobra');
        $this->assertSame(0, $this->facturas($pedido), 'Sin cobro no hay factura');

        // El tablero no cuenta como venta lo que aún no se cobró.
        $this->actingAs($this->duenoDe($this->tienda), 'web')->get(route('panel.inicio'))->assertOk()->assertSee('Q0.00');

        $this->cambiar($pedido, EstadoPedido::Entregado)->assertSessionHasNoErrors();

        $entregado = $this->recargar($pedido);
        $this->assertSame(EstadoPedido::Entregado, $entregado->estado);
        $this->assertSame(EstadoPago::Aprobado, $entregado->pagos->sole()->estado);
        $this->assertSame(1, $this->facturas($pedido), 'Al cobrar se emite la factura');
        Mail::assertSent(PedidoEntregado::class);
    }

    public function test_un_pedido_por_transferencia_sin_pagar_no_se_prepara(): void
    {
        $pedido = $this->comprar(['metodo_pago' => 'transferencia']);

        $this->cambiar($pedido, EstadoPedido::EnPreparacion)->assertSessionHasErrors('estado');
        $this->assertSame(EstadoPedido::Pendiente, $this->recargar($pedido)->estado);
    }

    public function test_una_entrega_fallida_se_reintenta(): void
    {
        $pedido = $this->comprar();
        $this->cambiar($pedido, EstadoPedido::Pagado);
        $this->cambiar($pedido, EstadoPedido::EnPreparacion);
        $this->cambiar($pedido, EstadoPedido::EnRuta, self::GUIA);

        $this->cambiar($pedido, EstadoPedido::NoEntregado, ['nota' => 'No había nadie en casa'])->assertSessionHasNoErrors();
        $this->assertSame(EstadoPedido::NoEntregado, $this->recargar($pedido)->estado);
        Mail::assertSent(PedidoNoEntregado::class);

        $this->cambiar($pedido, EstadoPedido::EnRuta, ['courier' => 'Guatex', 'guia_envio' => 'GT-999'])->assertSessionHasNoErrors();
        $this->cambiar($pedido, EstadoPedido::Entregado)->assertSessionHasNoErrors();
        $this->assertSame(EstadoPedido::Entregado, $this->recargar($pedido)->estado);
    }

    public function test_una_entrega_fallida_se_cancela_y_el_stock_vuelve(): void
    {
        $pedido = $this->comprar(['metodo_pago' => 'contra_entrega']);
        $this->assertSame(8, $this->stock());
        $this->cambiar($pedido, EstadoPedido::EnPreparacion);
        $this->cambiar($pedido, EstadoPedido::EnRuta, self::GUIA);
        $this->cambiar($pedido, EstadoPedido::NoEntregado);

        $this->cambiar($pedido, EstadoPedido::Cancelado, ['nota' => 'El comprador rechazó el paquete'])->assertSessionHasNoErrors();

        $this->assertSame(EstadoPedido::Cancelado, $this->recargar($pedido)->estado);
        $this->assertSame(10, $this->stock(), 'El paquete volvió a la tienda');
        $this->assertSame(0, $this->facturas($pedido));
    }

    public function test_en_camino_no_se_cancela_ni_se_entrega_un_retiro_como_envio(): void
    {
        $pedido = $this->comprar();
        $this->cambiar($pedido, EstadoPedido::Pagado);
        $this->cambiar($pedido, EstadoPedido::EnPreparacion);

        $this->cambiar($pedido, EstadoPedido::ListoRetiro)->assertSessionHasErrors('estado');
        $this->cambiar($pedido, EstadoPedido::EnRuta, self::GUIA)->assertSessionHasNoErrors();
        $this->cambiar($pedido, EstadoPedido::Cancelado)->assertSessionHasErrors('estado');
    }

    public function test_el_retiro_en_tienda_queda_listo_para_recoger_con_codigo(): void
    {
        $punto = $this->crearPuntoRetiro($this->tienda, 'Tienda zona 1');
        $pedido = $this->comprar(['metodo_entrega' => 'retiro', 'punto_retiro_id' => $punto->id, 'departamento_id' => null, 'municipio_id' => null, 'direccion' => null, 'metodo_pago' => 'contra_entrega']);
        $codigo = $this->recargar($pedido)->codigoRetiro();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $codigo);

        $this->cambiar($pedido, EstadoPedido::EnPreparacion)->assertSessionHasNoErrors();
        $this->cambiar($pedido, EstadoPedido::EnRuta, self::GUIA)->assertSessionHasErrors('estado');
        $this->cambiar($pedido, EstadoPedido::ListoRetiro)->assertSessionHasNoErrors();

        Mail::assertSent(PedidoListoRetiro::class, fn (PedidoListoRetiro $correo) => str_contains($correo->render(), $codigo) && str_contains($correo->render(), 'Tienda zona 1'));
        $this->actingAs($this->duenoDe($this->tienda), 'web')->get(route('panel.pedidos.show', $pedido))->assertOk()
            ->assertSee('Listo para recoger')
            ->assertSee($codigo);

        $this->cambiar($pedido, EstadoPedido::Entregado)->assertSessionHasNoErrors();
        $this->assertSame(EstadoPago::Aprobado, $this->recargar($pedido)->pagos->sole()->estado, 'Se cobró al entregar en tienda');
    }

    public function test_un_retiro_que_nadie_recoge_se_cancela_y_el_stock_vuelve(): void
    {
        $punto = $this->crearPuntoRetiro($this->tienda);
        $pedido = $this->comprar(['metodo_entrega' => 'retiro', 'punto_retiro_id' => $punto->id, 'departamento_id' => null, 'municipio_id' => null, 'direccion' => null]);
        $this->cambiar($pedido, EstadoPedido::EnPreparacion);
        $this->cambiar($pedido, EstadoPedido::ListoRetiro);

        $this->cambiar($pedido, EstadoPedido::Cancelado)->assertSessionHasNoErrors();
        $this->assertSame(10, $this->stock());
    }

    public function test_la_hoja_de_pedido_trae_lo_necesario_para_empacar_y_despachar(): void
    {
        $pedido = $this->comprar(['metodo_pago' => 'contra_entrega', 'notas' => 'Llamar antes de llegar']);

        $this->actingAs($this->duenoDe($this->tienda), 'web')->get(route('panel.pedidos.hoja', $pedido))->assertOk()
            ->assertSee('Pedido #'.$pedido->numero)
            ->assertSee('Café de altura')
            ->assertSee('Ana López')
            ->assertSee('55551234')
            ->assertSee('3a. calle 4-15 zona 10')
            ->assertSee('Llamar antes de llegar')
            ->assertSee('Cobrar al entregar')
            ->assertSee('Q205.00')
            ->assertSee('data-imprimir', false);

        $this->cambiar($pedido, EstadoPedido::EnPreparacion);
        $this->get(route('panel.pedidos.hojas'))->assertOk()->assertSee('Pedido #'.$pedido->numero);

        // Una hoja de otra tienda no se ve.
        $this->actingAs($this->duenoDe($this->otra), 'web')->get(route('panel.pedidos.hoja', $pedido))->assertForbidden();
        $this->get(route('panel.pedidos.hojas'))->assertOk()->assertDontSee('Café de altura');
    }

    public function test_el_comprador_ve_la_etapa_que_corresponde_y_su_codigo(): void
    {
        $punto = $this->crearPuntoRetiro($this->tienda, 'Tienda zona 1');
        $pedido = $this->comprar(['metodo_entrega' => 'retiro', 'punto_retiro_id' => $punto->id, 'departamento_id' => null, 'municipio_id' => null, 'direccion' => null]);
        $this->cambiar($pedido, EstadoPedido::EnPreparacion);
        $this->cambiar($pedido, EstadoPedido::ListoRetiro);
        $enlace = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]);

        $this->get($enlace)->assertOk()
            ->assertSee('Listo para recoger')
            ->assertDontSee('En camino')
            ->assertDontSee('>Pagado<', false)
            ->assertSee($this->recargar($pedido)->codigoRetiro());

        // Una entrega fallida se explica al comprador.
        $envio = $this->comprar();
        $this->cambiar($envio, EstadoPedido::Pagado);
        $this->cambiar($envio, EstadoPedido::EnPreparacion);
        $this->cambiar($envio, EstadoPedido::EnRuta, self::GUIA);
        $this->cambiar($envio, EstadoPedido::NoEntregado);
        $this->get(URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $envio->numero]))->assertOk()
            ->assertSee('No se pudo entregar')
            ->assertSee('volver a enviarlo');
    }
}
