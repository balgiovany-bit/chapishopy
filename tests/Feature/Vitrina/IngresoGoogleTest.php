<?php

namespace Tests\Feature\Vitrina;

use App\Models\Cliente;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as UsuarioGoogle;
use Mockery;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Ingreso del comprador con Google. Una sola dirección de retorno para toda
 * la plataforma; la tienda de origen viaja en la sesión y el retorno solo
 * reenvía a esa tienda, donde el middleware de siempre fija el ámbito.
 * Solo se aceptan correos que Google marca como verificados. La misma cuenta
 * de Google crea un cliente distinto en cada tienda.
 */
class IngresoGoogleTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config([
            'services.google.client_id' => 'id-de-prueba.apps.googleusercontent.com',
            'services.google.client_secret' => 'secreto-de-prueba',
            'services.google.redirect' => 'http://localhost:8000/cuenta/google/retorno',
        ]);
    }

    private function googleDevuelve(string $id, string $email, bool $verificado = true, string $nombre = 'Ana López'): void
    {
        $usuario = (new UsuarioGoogle)->setRaw(['sub' => $id, 'email' => $email, 'email_verified' => $verificado, 'name' => $nombre])
            ->map(['id' => $id, 'email' => $email, 'name' => $nombre]);

        $proveedor = Mockery::mock(Provider::class);
        $proveedor->shouldReceive('user')->andReturn($usuario);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);
    }

    private function completar(string $slug)
    {
        return $this->withSession(['google_tienda' => Tienda::where('slug', $slug)->value('id')])
            ->get(route('vitrina.cuenta.google.completar', ['tienda' => $slug, 'code' => 'codigo', 'state' => 'estado']));
    }

    private function cliente(Tienda $tienda, string $email): ?Cliente
    {
        return $this->enTienda($tienda, fn () => Cliente::where('email', $email)->first());
    }

    public function test_el_boton_lleva_a_google_y_recuerda_la_tienda(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee(route('vitrina.cuenta.google', ['tienda' => 'cafe-antigua']), false);

        $respuesta = $this->get(route('vitrina.cuenta.google', ['tienda' => 'cafe-antigua']));

        $this->assertStringStartsWith('https://accounts.google.com/', $respuesta->headers->get('Location'));
        $this->assertSame($tienda->id, session('google_tienda'));
    }

    public function test_el_retorno_reenvia_a_la_tienda_de_origen_solo_con_codigo_y_estado(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $tienda = Tienda::where('slug', 'cafe-antigua')->firstOrFail();

        $this->withSession(['google_tienda' => $tienda->id])
            ->get('/cuenta/google/retorno?code=abc&state=xyz&extra=https://sitio-ajeno.test')
            ->assertRedirect(route('vitrina.cuenta.google.completar', ['tienda' => 'cafe-antigua', 'code' => 'abc', 'state' => 'xyz']));

        // Sin tienda en la sesión no hay a dónde volver.
        $this->flushSession();
        $this->get('/cuenta/google/retorno?code=abc&state=xyz')->assertRedirect(route('inicio'));
    }

    public function test_un_comprador_nuevo_queda_registrado_verificado_y_con_sesion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->googleDevuelve('1234567890', 'Ana@Gmail.com');

        $this->completar('cafe-antigua')->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']));

        $cliente = $this->cliente($tienda, 'ana@gmail.com');
        $this->assertNotNull($cliente);
        $this->assertSame('1234567890', $cliente->google_id);
        $this->assertSame('Ana López', $cliente->nombre);
        $this->assertNotNull($cliente->email_verified_at);
        $this->assertFalse($cliente->acepta_marketing);

        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk()->assertSee('ana@gmail.com');
        // La sesión es de esa tienda y de ninguna otra.
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'otra']))->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'otra']));
    }

    public function test_si_ya_tenia_cuenta_con_ese_correo_se_vincula_sin_duplicar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $existente = $this->enTienda($tienda, fn () => Cliente::factory()->create(['email' => 'ana@gmail.com', 'nombre' => 'Ana de antes', 'email_verified_at' => null]));
        $this->googleDevuelve('1234567890', 'ana@gmail.com');

        $this->completar('cafe-antigua')->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']));

        $this->assertSame(1, $this->enTienda($tienda, fn () => Cliente::where('email', 'ana@gmail.com')->count()));
        $existente = $existente->fresh();
        $this->assertSame('1234567890', $existente->google_id);
        $this->assertSame('Ana de antes', $existente->nombre, 'No se pisa el nombre que el comprador ya tenía.');
        $this->assertNotNull($existente->email_verified_at);
    }

    public function test_un_correo_que_google_no_verifico_se_rechaza(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->enTienda($tienda, fn () => Cliente::factory()->create(['email' => 'ana@gmail.com']));
        $this->googleDevuelve('999', 'ana@gmail.com', verificado: false);

        $this->completar('cafe-antigua')->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))->assertSessionHas('error');

        $this->assertNull($this->cliente($tienda, 'ana@gmail.com')->google_id);
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertRedirect();
    }

    public function test_la_misma_cuenta_de_google_es_un_cliente_distinto_en_cada_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->googleDevuelve('1234567890', 'ana@gmail.com');

        $this->completar('cafe-antigua');
        $this->post(route('vitrina.cuenta.salir', ['tienda' => 'cafe-antigua']));
        $this->completar('otra');

        $deCafe = $this->cliente($cafe, 'ana@gmail.com');
        $deOtra = $this->cliente($otra, 'ana@gmail.com');
        $this->assertNotNull($deCafe);
        $this->assertNotNull($deOtra);
        $this->assertNotSame($deCafe->id, $deOtra->id);
        $this->assertSame($otra->id, $deOtra->tienda_id);
    }

    public function test_si_el_comprador_cancela_o_el_estado_no_cuadra_vuelve_al_ingreso(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->withSession(['google_tienda' => Tienda::where('slug', 'cafe-antigua')->value('id')])
            ->get(route('vitrina.cuenta.google.completar', ['tienda' => 'cafe-antigua', 'error' => 'access_denied']))
            ->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))
            ->assertSessionHas('error');

        $proveedor = Mockery::mock(Provider::class);
        $proveedor->shouldReceive('user')->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->andReturn($proveedor);

        $this->completar('cafe-antigua')
            ->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))
            ->assertSessionHas('error');
    }

    public function test_completar_en_una_tienda_distinta_de_la_de_origen_no_sirve(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->googleDevuelve('1234567890', 'ana@gmail.com');

        $this->withSession(['google_tienda' => $cafe->id])
            ->get(route('vitrina.cuenta.google.completar', ['tienda' => 'otra', 'code' => 'c', 'state' => 's']))
            ->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'otra']));

        $this->assertNull($this->cliente($otra, 'ana@gmail.com'));
        $this->assertNull($this->cliente($cafe, 'ana@gmail.com'));
    }

    public function test_sin_credenciales_de_google_no_hay_boton_ni_ruta(): void
    {
        config(['services.google.client_id' => null]);
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertDontSee('Continuar con Google');
        $this->get(route('vitrina.cuenta.google', ['tienda' => 'cafe-antigua']))->assertNotFound();
    }
}
