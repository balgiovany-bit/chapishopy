<?php

namespace Tests\Feature\Panel;

use App\Models\Cliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Clientes de la tienda en el panel: quién compró, cuánto y qué. Cada tienda
 * ve solo los suyos (403 al pedir uno ajeno) y todo el equipo los consulta.
 */
class ClientesPanelTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    public function test_la_tienda_ve_a_sus_clientes_con_lo_que_compraron(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $this->pedidoPagado($cafe, '85.00', 2, ['nombre' => 'Ana López', 'email' => 'ana@correo.test']);
        $this->pedidoPagado($cafe, '50.00', 1, ['nombre' => 'Ana López', 'email' => 'ana@correo.test']);
        $this->pedidoPagado($cafe, '40.00', 1, ['nombre' => 'Beto Ruiz', 'email' => 'beto@correo.test']);
        $this->pedidoPagado($otra, '99.00', 1, ['nombre' => 'Carla Ajena', 'email' => 'carla@correo.test']);
        $dueno = $this->duenoDe($cafe);

        $this->actingAs($dueno)->get(route('panel.clientes.index'))->assertOk()
            ->assertSee('Ana López')->assertSee('Beto Ruiz')->assertDontSee('Carla Ajena')
            // Ana: 205.00 + 85.00 (50 + 35 de envío) en dos pedidos.
            ->assertSee('Q290.00');

        $this->actingAs($dueno)->get(route('panel.clientes.index', ['buscar' => 'beto']))->assertOk()
            ->assertSee('Beto Ruiz')->assertDontSee('Ana López');

        $ana = $this->enTienda($cafe, fn () => Cliente::where('email', 'ana@correo.test')->sole());
        $this->actingAs($dueno)->get(route('panel.clientes.show', $ana))->assertOk()
            ->assertSee('ana@correo.test')->assertSee('#1')->assertSee('#2')->assertSee('Q290.00');

        $empleado = $this->crearEmpleado($cafe);
        $this->actingAs($empleado)->get(route('panel.clientes.show', $ana))->assertOk();
    }

    public function test_un_cliente_de_otra_tienda_da_403(): void
    {
        $cafe = $this->crearTiendaFacturable('cafe-antigua');
        $otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $this->pedidoPagado($otra, '99.00', 1, ['nombre' => 'Carla Ajena', 'email' => 'carla@correo.test']);
        $ajena = $this->enTienda($otra, fn () => Cliente::sole());

        $this->actingAs($this->duenoDe($cafe))->get(route('panel.clientes.show', $ajena))->assertForbidden();
    }
}
