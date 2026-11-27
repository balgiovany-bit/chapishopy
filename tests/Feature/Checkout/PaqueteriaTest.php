<?php

namespace Tests\Feature\Checkout;

use App\Models\Cliente;
use App\Models\Pedido;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Paquetería: cada tienda elige la empresa de una lista (o escribe otra) y,
 * al despachar un envío, empresa y número de guía son obligatorios. El
 * comprador sigue su pedido por etapas desde su enlace y desde «Mi cuenta».
 */
class PaqueteriaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        config(['plataforma.transportistas' => ['Cargo Expreso' => 'https://rastreo.ejemplo.test/{guia}', 'Guatex' => null]]);
    }

    private function enPreparacion($tienda): Pedido
    {
        $pedido = $this->pedidoPagado($tienda);
        $this->actingAs($this->duenoDe($tienda))->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_PREPARACION'])->assertSessionHasNoErrors();

        return $pedido;
    }

    public function test_despachar_un_envio_exige_empresa_y_guia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->enPreparacion($tienda);
        $ruta = route('panel.pedidos.estado', $pedido);

        $this->patch($ruta, ['estado' => 'EN_RUTA'])->assertSessionHasErrors(['courier', 'guia_envio']);
        $this->patch($ruta, ['estado' => 'EN_RUTA', 'courier' => 'Inventada S.A.', 'guia_envio' => 'X1'])->assertSessionHasErrors('courier');
        $this->patch($ruta, ['estado' => 'EN_RUTA', 'courier' => 'otra', 'guia_envio' => 'X1'])->assertSessionHasErrors('courier_otro');

        $this->patch($ruta, ['estado' => 'EN_RUTA', 'courier' => 'otra', 'courier_otro' => 'Mensajería Don Beto', 'guia_envio' => 'DB-9'])->assertSessionHasNoErrors();
        $this->assertSame('Mensajería Don Beto', $this->enTienda($tienda, fn () => Pedido::find($pedido->id)->courier));
    }

    public function test_el_comprador_ve_las_etapas_y_el_rastreo_en_su_enlace_y_en_su_cuenta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->enTienda($tienda, fn () => Cliente::factory()->create(['email' => 'ana@correo.test']));
        $pedido = $this->enPreparacion($tienda);
        $this->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_RUTA', 'courier' => 'Cargo Expreso', 'guia_envio' => 'CE 123/45'])->assertSessionHasNoErrors();
        $this->flushSession();

        $enlace = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]);
        $this->get($enlace)->assertOk()
            ->assertSeeInOrder(['Recibido', 'Pagado', 'En preparación', 'En camino', 'Entregado'])
            ->assertSee('data-etapa-actual="EN_RUTA"', false)
            ->assertSee('href="https://rastreo.ejemplo.test/CE%20123%2F45"', false);

        // Desde su cuenta, con la misma tienda.
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => 'cafe-antigua']), ['email' => 'ana@correo.test', 'password' => UserFactory::CONTRASENA]);
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk()
            ->assertSee('Cargo Expreso')
            ->assertSee('CE 123/45');
    }

    public function test_una_empresa_sin_rastreo_en_linea_muestra_solo_la_guia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pedido = $this->enPreparacion($tienda);
        $this->patch(route('panel.pedidos.estado', $pedido), ['estado' => 'EN_RUTA', 'courier' => 'Guatex', 'guia_envio' => 'GX-7'])->assertSessionHasNoErrors();
        $this->flushSession();

        $enlace = URL::temporarySignedRoute('vitrina.pedido.show', now()->addDay(), ['tienda' => 'cafe-antigua', 'numero' => $pedido->numero]);
        $this->get($enlace)->assertOk()->assertSee('GX-7')->assertDontSee('rastreo.ejemplo.test', false);
    }
}
