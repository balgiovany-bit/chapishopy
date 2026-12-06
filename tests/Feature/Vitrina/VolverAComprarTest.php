<?php

namespace Tests\Feature\Vitrina;

use App\Models\CarritoItem;
use App\Models\Pedido;
use App\Models\Tienda;
use App\Models\Variante;
use App\Servicios\Vitrina\ServicioCarrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * «Volver a comprar» (05/12/2026, idea aprobada por el usuario): desde un
 * pedido entregado, lo mismo vuelve al carrito con el precio y las
 * existencias de hoy. Lo que ya no se vende se avisa; lo que no alcanza se
 * recorta. Pulsarlo dos veces no duplica las cantidades.
 */
class VolverAComprarTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $cafe;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->cafe = $this->crearTiendaFacturable('cafe-antigua');
    }

    private function url(Pedido $pedido, string $ruta = 'vitrina.pedido.volver-a-comprar'): string
    {
        return URL::temporarySignedRoute($ruta, now()->addDay(), ['tienda' => $this->cafe->slug, 'numero' => $pedido->numero]);
    }

    private function volverAComprar(Pedido $pedido, ?string $token = null): TestResponse
    {
        $respuesta = $this->withCookies($token === null ? [] : ['carrito_'.$this->cafe->id => $token])->post($this->url($pedido));
        $this->defaultCookies = [];

        return $respuesta;
    }

    /** @return array<int, int> variante_id => cantidad */
    private function carrito(string $token): array
    {
        return $this->enTienda($this->cafe, function () use ($token) {
            $carrito = app(ServicioCarrito::class)->buscar($token);

            return CarritoItem::where('carrito_id', $carrito->id)->pluck('cantidad', 'variante_id')->all();
        });
    }

    public function test_lo_del_pedido_entregado_vuelve_al_carrito(): void
    {
        $pedido = $this->pedidoEntregado($this->cafe, '85.00', 3);
        $variante = $this->enTienda($this->cafe, fn () => $pedido->items()->sole()->variante_id);

        $respuesta = $this->volverAComprar($pedido);

        $respuesta->assertRedirect(route('vitrina.carrito.show', ['tienda' => $this->cafe->slug]));
        $respuesta->assertSessionHas('exito');
        $token = $respuesta->getCookie('carrito_'.$this->cafe->id)->getValue();
        $this->assertSame([$variante => 3], $this->carrito($token));
    }

    public function test_pulsarlo_dos_veces_no_duplica(): void
    {
        $pedido = $this->pedidoEntregado($this->cafe, '85.00', 2);

        $token = $this->volverAComprar($pedido)->getCookie('carrito_'.$this->cafe->id)->getValue();
        $this->volverAComprar($pedido, $token)->assertRedirect();

        $this->assertSame([2], array_values($this->carrito($token)));
    }

    public function test_lo_agotado_se_avisa_y_lo_que_no_alcanza_se_recorta(): void
    {
        $pedido = $this->pedidoEntregado($this->cafe, '85.00', 3);
        $varianteId = $this->enTienda($this->cafe, fn () => $pedido->items()->sole()->variante_id);

        // Quedan 2 de las 3 que compró.
        $this->enTienda($this->cafe, fn () => Variante::whereKey($varianteId)->update(['stock' => 2]));
        $respuesta = $this->volverAComprar($pedido);
        $token = $respuesta->getCookie('carrito_'.$this->cafe->id)->getValue();
        $this->assertSame([$varianteId => 2], $this->carrito($token));
        $respuesta->assertSessionHas('aviso', fn (string $aviso) => str_contains($aviso, 'Café de altura') && str_contains($aviso, 'quedaban 2'));

        // Agotada: no entra y se dice cuál.
        $this->enTienda($this->cafe, fn () => Variante::whereKey($varianteId)->update(['stock' => 0]));
        $this->flushSession();
        $agotado = $this->volverAComprar($pedido);
        $agotado->assertRedirect()->assertSessionHas('aviso', fn (string $aviso) => str_contains($aviso, 'Café de altura'));
        $agotado->assertSessionMissing('exito');
    }

    public function test_solo_pedidos_entregados_y_con_enlace_firmado(): void
    {
        $pagado = $this->pedidoPagado($this->cafe);
        $this->volverAComprar($pagado)->assertNotFound();

        $entregado = $this->pedidoEntregado($this->cafe);
        $this->post(route('vitrina.pedido.volver-a-comprar', ['tienda' => $this->cafe->slug, 'numero' => $entregado->numero]))->assertForbidden();
    }

    public function test_el_boton_sale_solo_en_el_pedido_entregado(): void
    {
        $pagado = $this->pedidoPagado($this->cafe);
        $entregado = $this->pedidoEntregado($this->cafe);

        $this->get($this->url($entregado, 'vitrina.pedido.show'))->assertOk()->assertSee('Volver a comprar');
        $this->get($this->url($pagado, 'vitrina.pedido.show'))->assertOk()->assertDontSee('Volver a comprar');
    }
}
