<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EventoAuditoria;
use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Pedido;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Hueco 8 del flujo (decisión del usuario, 05/12/2026, opción a): el
 * comprador cierra su cuenta. Se borran su nombre, correo, teléfono, NIT,
 * direcciones y Google; la cuenta queda con borrado lógico. Sus pedidos y
 * facturas quedan como están: son documentos fiscales y la tienda los
 * necesita. Con el mismo correo puede volver a registrarse.
 */
class CerrarCuentaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
    }

    /** Un comprador con un pedido, una dirección guardada, teléfono, NIT y Google. */
    private function compradorConPedido(Tienda $tienda, string $email = 'ana@correo.test'): array
    {
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café de altura', '85.00', 10));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante, 1), $this->datosCheckout(['email' => $email, 'metodo_pago' => 'contra_entrega']))->assertRedirect();
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $cliente = $this->enTienda($tienda, function () use ($email) {
            $cliente = Cliente::where('email', $email)->firstOrFail();
            $cliente->forceFill(['telefono' => '55551234', 'nit' => '576937K', 'google_id' => 'g-123', 'acepta_marketing' => true, 'email_verified_at' => now()])->save();
            $cliente->direcciones()->create([
                'tienda_id' => $cliente->tienda_id, 'nombre_contacto' => 'Ana López', 'telefono' => '55551234',
                'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->mixco->id, 'direccion' => '4a. calle 3-20 zona 1', 'es_principal' => true,
            ]);

            return $cliente;
        });

        return [$cliente, $this->pedidosDe($tienda)->last()];
    }

    private function ingresar(Tienda $tienda, string $email = 'ana@correo.test'): void
    {
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => $tienda->slug]), ['email' => $email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasNoErrors();
    }

    private function cerrar(Tienda $tienda, string $confirmacion)
    {
        return $this->delete(route('vitrina.cuenta.cerrar', ['tienda' => $tienda->slug]), ['confirmacion' => $confirmacion]);
    }

    public function test_cerrar_la_cuenta_borra_sus_datos_y_conserva_sus_pedidos(): void
    {
        [$cliente, $pedido] = $this->compradorConPedido($this->tienda);
        $this->ingresar($this->tienda);

        $this->cerrar($this->tienda, '  ANA@correo.test ')
            ->assertRedirect(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertSessionHas('exito');
        $this->assertGuest('cliente');

        $this->enTienda($this->tienda, function () use ($cliente, $pedido) {
            $this->assertNull(Cliente::find($cliente->id), 'Queda fuera de las consultas normales');
            $cerrada = Cliente::withTrashed()->findOrFail($cliente->id);
            $this->assertNotNull($cerrada->deleted_at);
            $this->assertSame('Cuenta cerrada', $cerrada->nombre);
            $this->assertStringEndsWith('.invalid', $cerrada->email);
            $this->assertStringNotContainsString('ana', $cerrada->email);
            $this->assertNull($cerrada->telefono);
            $this->assertNull($cerrada->nit);
            $this->assertNull($cerrada->google_id);
            $this->assertFalse($cerrada->acepta_marketing);
            $this->assertSame(0, DireccionCliente::where('cliente_id', $cliente->id)->count());

            // El pedido y sus datos de facturación y entrega no se tocan.
            $intacto = Pedido::findOrFail($pedido->id);
            $this->assertSame($pedido->nombre_facturacion, $intacto->nombre_facturacion);
            $this->assertSame($pedido->direccion_entrega, $intacto->direccion_entrega);
            $this->assertSame('Cuenta cerrada', $intacto->cliente->nombre);
        });

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::CuentaClienteCerrada)->sole();
        $this->assertStringNotContainsString('ana@correo.test', json_encode($registro->datos ?? []));

        // La tienda sigue viendo el pedido, con la cuenta marcada como cerrada.
        $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.pedidos.show', $pedido))
            ->assertOk()->assertSee('Cuenta cerrada');
        $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.clientes.index'))
            ->assertOk()->assertDontSee('ana@correo.test');
    }

    public function test_sin_escribir_su_correo_no_se_cierra(): void
    {
        [$cliente] = $this->compradorConPedido($this->tienda);
        $this->ingresar($this->tienda);

        $this->cerrar($this->tienda, 'otro@correo.test')->assertSessionHasErrors('confirmacion');
        $this->cerrar($this->tienda, '')->assertSessionHasErrors('confirmacion');

        $this->assertAuthenticated('cliente');
        $this->enTienda($this->tienda, fn () => $this->assertSame('Ana López', Cliente::findOrFail($cliente->id)->nombre));
    }

    public function test_ya_no_entra_y_puede_volver_a_registrarse_con_el_mismo_correo(): void
    {
        $this->compradorConPedido($this->tienda);
        $this->ingresar($this->tienda);
        $this->cerrar($this->tienda, 'ana@correo.test')->assertRedirect();

        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => 'cafe-antigua']), ['email' => 'ana@correo.test', 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasErrors();
        $this->assertGuest('cliente');

        $this->post(route('vitrina.cuenta.registro.store', ['tienda' => 'cafe-antigua']), [
            'nombre' => 'Ana López', 'email' => 'ana@correo.test', 'password' => 'Contrasena123', 'password_confirmation' => 'Contrasena123',
        ])->assertSessionHasNoErrors();
        $this->enTienda($this->tienda, fn () => $this->assertSame(1, Cliente::where('email', 'ana@correo.test')->count()));
    }

    public function test_cerrar_en_una_tienda_no_toca_la_cuenta_de_la_otra(): void
    {
        $this->compradorConPedido($this->tienda);
        [$enLaOtra] = $this->compradorConPedido($this->otra);
        $this->ingresar($this->tienda);

        $this->cerrar($this->tienda, 'ana@correo.test')->assertRedirect();

        $this->enTienda($this->otra, function () use ($enLaOtra) {
            $sigue = Cliente::findOrFail($enLaOtra->id);
            $this->assertSame('ana@correo.test', $sigue->email);
            $this->assertSame(1, $sigue->direcciones()->count());
        });
    }

    public function test_sin_sesion_no_se_cierra_nada(): void
    {
        [$cliente] = $this->compradorConPedido($this->tienda);

        $this->cerrar($this->tienda, 'ana@correo.test')->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']));
        $this->enTienda($this->tienda, fn () => $this->assertNotNull(Cliente::find($cliente->id)));
    }

    public function test_la_cuenta_muestra_la_opcion_de_cerrarla(): void
    {
        $this->compradorConPedido($this->tienda);
        $this->ingresar($this->tienda);

        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()->assertSee('Cerrar mi cuenta')->assertSee('Sus pedidos y facturas se conservan');
    }
}
