<?php

namespace Tests\Feature\Vitrina;

use App\Enums\CategoriaSolicitud;
use App\Models\Pedido;
use App\Models\SolicitudSoporte;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Hueco 1 del flujo: el correo «Pedido entregado» promete pedir una devolución
 * desde el pedido. El pedido entregado lleva el botón, que abre una queja de
 * tipo «Devolución o cambio» ya ligada al número de pedido; la tienda la recibe
 * en su campanita y registra la devolución desde el pedido, como siempre.
 */
class PedirDevolucionTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    private function enlacePedido(Tienda $tienda, Pedido $pedido): string
    {
        return URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => $tienda->slug, 'numero' => $pedido->numero]);
    }

    public function test_el_pedido_entregado_ofrece_pedir_una_devolucion_y_el_pendiente_no(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $entregado = $this->pedidoEntregado($tienda);
        $pagado = $this->pedidoPagado($tienda);

        $esperado = route('vitrina.quejas.create', ['tienda' => 'cafe-antigua', 'pedido' => $entregado->numero, 'tipo' => 'devolucion']);
        $this->get($this->enlacePedido($tienda, $entregado))->assertOk()
            ->assertSee('Pedir una devolución')
            ->assertSee($esperado);

        $this->get($this->enlacePedido($tienda, $pagado))->assertOk()->assertDontSee('Pedir una devolución');
    }

    public function test_el_formulario_llega_con_el_pedido_y_el_tipo_elegidos_sin_mostrar_datos_del_comprador(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $pedido = $this->pedidoEntregado($tienda);

        $html = $this->get(route('vitrina.quejas.create', ['tienda' => 'cafe-antigua', 'pedido' => $pedido->numero, 'tipo' => 'devolucion']))
            ->assertOk()
            ->assertSee('value="'.$pedido->numero.'"', false)
            ->getContent();

        $this->assertMatchesRegularExpression('/<option value="devolucion"\s+selected/', $html);
        // Un número en la URL no es prueba de ser el comprador: no se llenan su nombre ni su correo.
        $this->assertStringNotContainsString('ana@correo.test', $html);

        // Valores que no son válidos se ignoran.
        $this->get(route('vitrina.quejas.create', ['tienda' => 'cafe-antigua', 'pedido' => '<b>1</b>', 'tipo' => 'soporte_tecnico']))
            ->assertOk()
            ->assertDontSee('<b>1</b>', false)
            ->assertDontSee('value="soporte_tecnico"', false);
    }

    public function test_la_devolucion_pedida_queda_ligada_al_pedido_y_avisa_a_la_tienda(): void
    {
        $tienda = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $pedido = $this->pedidoEntregado($tienda);

        $this->post(route('vitrina.quejas.store', ['tienda' => 'cafe-antigua']), [
            'nombre' => 'Ana López',
            'email' => 'ana@correo.test',
            'categoria' => 'devolucion',
            'pedido_numero' => (string) $pedido->numero,
            'asunto' => 'Una taza llegó rota',
            'mensaje' => 'Quiero devolver la taza que llegó rota.',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $queja = SolicitudSoporte::sole();
        $this->assertSame(CategoriaSolicitud::Devolucion, $queja->categoria);
        $this->assertSame($pedido->id, $queja->pedido_id);

        $aviso = $this->duenoDe($tienda)->notifications()->get()->firstWhere('data.tipo', 'queja_comprador');
        $this->assertStringContainsString('pidió una devolución del pedido #'.$pedido->numero, $aviso->data['texto']);
        $this->assertSame(0, $this->duenoDe($otra)->notifications()->count());

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.soporte.show', $queja))->assertOk()->assertSee('Devolución o cambio');
    }

    public function test_el_comercio_no_abre_solicitudes_de_devolucion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.soporte.store'), [
            'categoria' => 'devolucion', 'asunto' => 'Prueba de tipo', 'mensaje' => 'No debería aceptarse este tipo.',
        ])->assertSessionHasErrors('categoria');
    }
}
