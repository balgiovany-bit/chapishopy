<?php

namespace Tests\Feature\Checkout;

use App\Enums\EstadoCarrito;
use App\Enums\EstadoPedido;
use App\Models\Carrito;
use App\Models\Cupon;
use App\Models\CuponUso;
use App\Models\MovimientoInventario;
use App\Models\Pedido;
use App\Models\Variante;
use App\Servicios\Catalogo\ServicioInventario;
use App\Servicios\Catalogo\ServicioVariantes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Creación del pedido: total recalculado en el servidor, precios congelados,
 * stock descontado en la misma transacción, llave de idempotencia,
 * resolución de la tarifa de envío, cupones revalidados y numeración propia.
 */
class CheckoutTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    public function test_el_checkout_crea_el_pedido_congela_precios_y_descuenta_stock(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $producto = $this->crearProductoSimple($tienda, 'Café de altura', '85.00', 10);
        $variante = $this->varianteDe($producto);
        $token = $this->llenarCarrito($tienda, $variante, 2);

        $this->pagar($tienda, $token, $this->datosCheckout())->assertRedirect();

        $pedido = $this->pedidosDe($tienda)->sole();
        $this->assertSame(EstadoPedido::Pendiente, $pedido->estado);
        $this->assertSame(1, $pedido->numero);
        $this->assertSame('170.00', $pedido->subtotal);
        $this->assertSame('0.00', $pedido->descuento);
        $this->assertSame('35.00', $pedido->costo_envio);
        $this->assertSame('205.00', $pedido->total);
        $this->assertSame('CF', $pedido->nit_facturacion);

        $renglon = $pedido->items->sole();
        $this->assertSame('Café de altura', $renglon->nombre_producto);
        $this->assertSame($variante->sku, $renglon->sku);
        $this->assertSame('85.00', $renglon->precio_unitario);
        $this->assertSame('170.00', $renglon->subtotal);
        $this->assertSame(2, $renglon->cantidad);

        $this->enTienda($tienda, function () use ($variante, $pedido, $token) {
            $this->assertSame(8, Variante::find($variante->id)->stock);
            $movimiento = MovimientoInventario::where('variante_id', $variante->id)->latest('id')->first();
            $this->assertSame('venta', $movimiento->tipo->value);
            $this->assertSame(Pedido::class, $movimiento->referencia_tipo);
            $this->assertSame($pedido->id, $movimiento->referencia_id);

            $carrito = Carrito::where('token', hash('sha256', $token))->sole();
            $this->assertSame(EstadoCarrito::Convertido, $carrito->estado);
            $this->assertSame($pedido->id, $carrito->pedido_id);
            $this->assertSame(1, $pedido->estados()->count());
        });

        // El precio del pedido no cambia aunque cambie el del producto.
        $this->enTienda($tienda, fn () => app(ServicioVariantes::class)->actualizarLote($producto, [
            $variante->id => ['sku' => $variante->sku, 'precio' => '99.00', 'precio_comparacion' => null, 'stock' => 8, 'peso_gramos' => null, 'activa' => true],
        ], $this->duenoDe($tienda)));
        $this->assertSame('85.00', $this->pedidosDe($tienda)->sole()->items->sole()->precio_unitario);
    }

    public function test_los_montos_que_manda_el_navegador_se_ignoran(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00')));

        $this->pagar($tienda, $token, $this->datosCheckout(['total' => '0.01', 'subtotal' => '0.01', 'costo_envio' => '0', 'descuento' => '85.00']));

        $this->assertSame('120.00', $this->pedidosDe($tienda)->sole()->total);
    }

    public function test_el_doble_envio_con_la_misma_llave_no_duplica_el_pedido(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $token = $this->llenarCarrito($tienda, $variante, 2);
        $datos = $this->datosCheckout();

        $primera = $this->pagar($tienda, $token, $datos)->assertRedirect();
        $segunda = $this->pagar($tienda, $token, $datos)->assertRedirect();

        $this->assertSame($primera->headers->get('Location'), $segunda->headers->get('Location'));
        $this->assertCount(1, $this->pedidosDe($tienda));
        $this->enTienda($tienda, fn () => $this->assertSame(3, Variante::find($variante->id)->stock));
    }

    public function test_la_llave_de_otro_carrito_no_revela_su_pedido(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $datos = $this->datosCheckout();
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $datos)->assertRedirect();

        $this->flushSession();
        $respuesta = $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $datos);

        $respuesta->assertSessionHasErrors('llave_idempotencia');
        $this->assertCount(1, $this->pedidosDe($tienda));
    }

    public function test_si_el_stock_ya_no_alcanza_no_se_crea_el_pedido(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 3));
        $token = $this->llenarCarrito($tienda, $variante, 3);
        $this->enTienda($tienda, fn () => app(ServicioInventario::class)->ajustarA(Variante::find($variante->id), 2));

        $this->pagar($tienda, $token, $this->datosCheckout())->assertSessionHasErrors('carrito');

        $this->assertCount(0, $this->pedidosDe($tienda));
        $this->enTienda($tienda, fn () => $this->assertSame(2, Variante::find($variante->id)->stock));
    }

    public function test_la_tarifa_va_de_municipio_a_departamento_y_sin_cobertura_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '40.00');
        $this->crearTarifa($tienda, $this->guatemala, $this->mixco, '25.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '100.00', 20));

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['municipio_id' => $this->mixco->id]))->assertRedirect();
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout())->assertRedirect();
        $flores = $this->peten->municipios()->first();
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['departamento_id' => $this->peten->id, 'municipio_id' => $flores->id]))
            ->assertSessionHasErrors('municipio_id');

        $this->assertSame(['25.00', '40.00'], $this->pedidosDe($tienda)->pluck('costo_envio')->all());
    }

    public function test_el_envio_es_gratis_al_alcanzar_el_monto_de_la_tarifa(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00', envioGratisDesde: '200.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '100.00', 20));

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 1), $this->datosCheckout());
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 2), $this->datosCheckout());

        $this->assertSame(['35.00', '0.00'], $this->pedidosDe($tienda)->pluck('costo_envio')->all());
    }

    public function test_el_retiro_en_punto_no_cobra_envio_y_no_acepta_puntos_ajenos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $punto = $this->crearPuntoRetiro($tienda);
        $ajeno = $this->crearPuntoRetiro($otra, 'Bodega ajena');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $retiro = ['metodo_entrega' => 'retiro', 'departamento_id' => null, 'municipio_id' => null, 'direccion' => null];

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout($retiro + ['punto_retiro_id' => $ajeno->id]))
            ->assertSessionHasErrors('punto_retiro_id');
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout($retiro + ['punto_retiro_id' => $punto->id]))
            ->assertRedirect();

        $pedido = $this->pedidosDe($tienda)->sole();
        $this->assertSame('0.00', $pedido->costo_envio);
        $this->assertSame('85.00', $pedido->total);
        $this->assertSame($punto->id, $pedido->punto_retiro_id);
    }

    public function test_los_tres_tipos_de_cupon_se_aplican_sobre_el_subtotal(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '100.00', 20));
        $this->crearCupon($tienda, 'DIEZ', 'porcentaje', '10');
        $this->crearCupon($tienda, 'QUINCE', 'monto_fijo', '15.00');
        $this->crearCupon($tienda, 'ENVIOGRATIS', 'envio_gratis', '0');

        foreach (['diez', 'QUINCE', 'EnvioGratis'] as $codigo) {
            $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 2), $this->datosCheckout(['cupon' => $codigo]))->assertRedirect();
        }

        $pedidos = $this->pedidosDe($tienda);
        $this->assertSame(['20.00', '15.00', '0.00'], $pedidos->pluck('descuento')->all());
        $this->assertSame(['35.00', '35.00', '0.00'], $pedidos->pluck('costo_envio')->all());
        $this->assertSame(['215.00', '220.00', '200.00'], $pedidos->pluck('total')->all());
        $this->enTienda($tienda, fn () => $this->assertSame(3, CuponUso::count()));
    }

    public function test_un_cupon_agotado_entre_el_carrito_y_el_pedido_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '100.00', 20));
        $cupon = $this->crearCupon($tienda, 'UNICO', 'monto_fijo', '15.00', ['limite_usos' => 1]);

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'UNICO']))->assertRedirect();
        $this->flushSession();
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'UNICO', 'email' => 'otra@correo.test']))
            ->assertSessionHasErrors('cupon');

        $this->assertCount(1, $this->pedidosDe($tienda));
        $this->enTienda($tienda, fn () => $this->assertSame(1, Cupon::find($cupon->id)->usos));
    }

    public function test_el_cupon_respeta_minimo_vigencia_y_limite_por_cliente(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '100.00', 20));
        $this->crearCupon($tienda, 'MINIMO', 'monto_fijo', '10.00', ['monto_minimo' => '150.00']);
        $this->crearCupon($tienda, 'VENCIDO', 'monto_fijo', '10.00', ['termina_at' => now()->subHour()]);
        $this->crearCupon($tienda, 'UNAVEZ', 'monto_fijo', '10.00', ['limite_por_cliente' => 1]);

        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'MINIMO']))->assertSessionHasErrors('cupon');
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'VENCIDO']))->assertSessionHasErrors('cupon');
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'UNAVEZ']))->assertRedirect();
        $this->flushSession();
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['cupon' => 'UNAVEZ']))->assertSessionHasErrors('cupon');

        $this->assertCount(1, $this->pedidosDe($tienda));
    }

    public function test_cada_tienda_numera_sus_pedidos_por_separado(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        foreach ([$cafe, $textiles] as $tienda) {
            $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        }
        $cafeV = $this->varianteDe($this->crearProductoSimple($cafe, 'Café', '85.00', 10));
        $textilV = $this->varianteDe($this->crearProductoSimple($textiles, 'Huipil', '300.00', 10));

        $this->pagar($cafe, $this->llenarCarrito($cafe, $cafeV), $this->datosCheckout());
        $this->pagar($cafe, $this->llenarCarrito($cafe, $cafeV), $this->datosCheckout());
        $this->pagar($textiles, $this->llenarCarrito($textiles, $textilV), $this->datosCheckout());

        $this->assertSame([1, 2], $this->pedidosDe($cafe)->pluck('numero')->all());
        $this->assertSame([1], $this->pedidosDe($textiles)->pluck('numero')->all());
    }

    public function test_la_comision_de_la_plataforma_queda_registrada(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $tienda->suscripcionVigente->plan->forceFill(['comision_porcentaje' => '3.00'])->save();
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.50', 5)));

        $this->pagar($tienda, $token, $this->datosCheckout());

        // 3 % de la mercadería (85.50), sin el envío: 2.565 redondeado a 2.57.
        $this->assertSame('2.57', $this->pedidosDe($tienda)->sole()->comision_plataforma);
    }

    public function test_valida_nit_y_datos_de_contacto(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $token = $this->llenarCarrito($tienda, $variante);

        $this->pagar($tienda, $token, $this->datosCheckout(['nit' => '12-ABC', 'email' => 'no-es-correo', 'municipio_id' => $this->peten->municipios()->first()->id]))
            ->assertSessionHasErrors(['nit', 'email', 'municipio_id']);

        $this->pagar($tienda, $token, $this->datosCheckout(['nit' => '576937-k', 'nombre_facturacion' => 'Ana López']))->assertRedirect();
        $this->assertSame('576937K', $this->pedidosDe($tienda)->sole()->nit_facturacion);
    }

    public function test_sin_carrito_no_hay_checkout(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))->assertRedirect(route('vitrina.carrito.show', ['tienda' => 'cafe-antigua']));
    }

    public function test_el_pedido_se_consulta_solo_con_enlace_firmado_y_de_su_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 5)));

        $destino = $this->pagar($tienda, $token, $this->datosCheckout())->headers->get('Location');

        $this->get($destino)->assertOk()->assertSee('Café de altura')->assertSee('Q120.00')->assertSee('Pedido #1');
        $this->get(route('vitrina.pedido.show', ['tienda' => 'cafe-antigua', 'numero' => 1]))->assertForbidden();
        $this->get(URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'otra', 'numero' => 1]))->assertNotFound();
    }

    public function test_el_nit_se_valida_con_su_digito_verificador_y_el_telefono_con_el_plan_de_numeracion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5)));

        // Bien escritos pero inexistentes: el verificador del NIT no cuadra y el 8 no es un prefijo de Guatemala.
        $this->pagar($tienda, $token, $this->datosCheckout(['nit' => '1234567-K', 'telefono' => '8555 1234']))->assertSessionHasErrors(['nit', 'telefono']);
        $this->assertCount(0, $this->pedidosDe($tienda));

        // Con código de país y separadores se acepta, y se guarda normalizado.
        $this->pagar($tienda, $token, $this->datosCheckout(['nit' => 'c/f', 'telefono' => '+502 5555-1234']))->assertRedirect();
        $pedido = $this->pedidosDe($tienda)->sole();
        $this->assertSame('CF', $pedido->nit_facturacion);
        $this->enTienda($tienda, fn () => $this->assertSame('55551234', $pedido->cliente()->first()->telefono));
    }

    public function test_el_checkout_muestra_todos_los_departamentos_y_marca_los_que_no_tienen_envio(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5)));

        $this->withCookie('carrito_'.$tienda->id, $token)
            ->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('Guatemala')
            ->assertSee('Petén (sin envío por ahora)')
            ->assertSee('Flores');
    }
}
