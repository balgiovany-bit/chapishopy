<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EstadoResena;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Resena;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Reseñas: solo quien recibió el producto la escribe (desde el enlace firmado
 * de su pedido entregado), una por producto y cliente. Entra pendiente; la
 * tienda la aprueba, la rechaza o la responde, pero no edita el texto.
 */
class ResenasTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    private function productoDe(Pedido $pedido): Producto
    {
        return $this->enTienda(Tienda::findOrFail($pedido->tienda_id), fn () => PedidoItem::with('variante.producto')->where('pedido_id', $pedido->id)->firstOrFail()->variante->producto);
    }

    private function resenar(Pedido $pedido, int $productoId, int $calificacion = 5, string $comentario = 'Excelente café, llegó bien empacado.')
    {
        $url = URL::temporarySignedRoute('vitrina.pedido.resena', now()->addDay(), ['tienda' => Tienda::findOrFail($pedido->tienda_id)->slug, 'numero' => $pedido->numero]);

        return $this->post($url, ['producto_id' => $productoId, 'calificacion' => $calificacion, 'comentario' => $comentario]);
    }

    public function test_el_comprador_resena_lo_que_recibio_y_se_publica_al_aprobarla(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoEntregado($tienda);
        $producto = $this->productoDe($pedido);
        $ficha = route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $producto->slug]);

        $pagina = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]);
        $this->get($pagina)->assertOk()->assertSee('Califique su compra');

        $this->resenar($pedido, $producto->id, 5, 'Excelente <script>alert(1)</script> café')->assertRedirect()->assertSessionHasNoErrors();
        $resena = $this->enTienda($tienda, fn () => Resena::sole());
        $this->assertSame(EstadoResena::Pendiente, $resena->estado);
        $this->assertSame($pedido->id, $resena->pedido_id);
        $this->get($ficha)->assertOk()->assertDontSee('Excelente');

        $dueno = $this->duenoDe($tienda);
        $this->actingAs($dueno)->get(route('panel.resenas.index'))->assertOk()->assertSee('Excelente');
        $this->actingAs($dueno)->post(route('panel.resenas.aprobar', $resena))->assertSessionHasNoErrors();
        $this->actingAs($dueno)->post(route('panel.resenas.responder', $resena), ['respuesta' => 'Gracias por su compra'])->assertSessionHasNoErrors();

        $this->get($ficha)->assertOk()
            ->assertSee('Excelente &lt;script&gt;alert(1)&lt;/script&gt; café', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Gracias por su compra')
            ->assertSee('5.0');
        $this->assertSame('Excelente <script>alert(1)</script> café', $this->enTienda($tienda, fn () => Resena::sole()->comentario), 'La tienda no edita el texto.');
    }

    public function test_una_sola_resena_por_producto_y_solo_de_lo_que_se_recibio(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda);
        $producto = $this->productoDe($pedido);
        $ajeno = $this->crearProductoSimple($tienda, 'Molinillo', '150.00', 5);

        $this->resenar($pedido, $ajeno->id)->assertSessionHasErrors('resena');
        $this->resenar($pedido, $producto->id)->assertSessionHasNoErrors();
        $this->resenar($pedido, $producto->id, 1, 'Cambié de opinión')->assertSessionHasErrors('resena');
        $this->resenar($pedido, $producto->id, 6)->assertSessionHasErrors('calificacion');

        $this->assertSame(1, $this->enTienda($tienda, fn () => Resena::count()));
    }

    public function test_un_pedido_que_no_se_ha_entregado_no_se_resena(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoPagado($tienda);

        $this->resenar($pedido, $this->productoDe($pedido)->id)->assertSessionHasErrors('resena');
        $url = route('vitrina.pedido.resena', ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]);
        $this->post($url, ['producto_id' => 1, 'calificacion' => 5, 'comentario' => 'Sin firma'])->assertForbidden();
        $this->assertSame(0, $this->enTienda($tienda, fn () => Resena::count()));
    }

    public function test_otra_tienda_no_modera_las_resenas_y_el_empleado_tampoco(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoEntregado($tienda);
        $this->resenar($pedido, $this->productoDe($pedido)->id)->assertSessionHasNoErrors();
        $resena = $this->enTienda($tienda, fn () => Resena::sole());

        $this->actingAs($this->duenoDe($otra))->post(route('panel.resenas.aprobar', $resena))->assertForbidden();
        $this->actingAs($this->duenoDe($otra))->get(route('panel.resenas.index'))->assertOk()->assertDontSee('Excelente café');
        $empleado = $this->crearEmpleado($tienda);
        $this->actingAs($empleado)->get(route('panel.resenas.index'))->assertOk();
        $this->actingAs($empleado)->post(route('panel.resenas.aprobar', $resena))->assertForbidden();

        $this->assertSame(EstadoResena::Pendiente, $this->enTienda($tienda, fn () => Resena::sole()->estado));
    }
}
