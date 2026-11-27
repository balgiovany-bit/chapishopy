<?php

namespace Tests\Feature\Vitrina;

use App\Models\Cliente;
use App\Models\DireccionCliente;
use App\Models\Tienda;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Perfil del comprador: datos personales, direcciones guardadas y cambio de
 * contraseña. Cada comprador solo ve y toca lo suyo, y solo en su tienda. El
 * correo no se cambia desde aquí: es su identidad en la tienda.
 */
class PerfilCompradorTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private const NIT_VALIDO = '576937K';

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    private function crearCliente(Tienda $tienda, string $email): Cliente
    {
        return $this->enTienda($tienda, fn () => Cliente::factory()->create(['email' => $email, 'nombre' => 'Ana López', 'nit' => null]));
    }

    private function ingresar(string $slug, string $email): void
    {
        $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => $slug]), ['email' => $email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasNoErrors();
    }

    private function salir(string $slug): void
    {
        $this->post(route('vitrina.cuenta.salir', ['tienda' => $slug]));
    }

    private function direcciones(Tienda $tienda, Cliente $cliente)
    {
        return $this->enTienda($tienda, fn () => DireccionCliente::where('cliente_id', $cliente->id)->orderBy('id')->get());
    }

    private function datosDireccion(array $cambios = []): array
    {
        return $cambios + [
            'nombre_contacto' => 'Ana López',
            'telefono' => '5555-1234',
            'departamento_id' => $this->guatemala->id,
            'municipio_id' => $this->mixco->id,
            'direccion' => '4a. calle 3-20 zona 1',
            'referencia' => 'Portón verde',
        ];
    }

    private function agregarDireccion(string $slug, array $cambios = []): TestResponse
    {
        return $this->post(route('vitrina.cuenta.direcciones.store', ['tienda' => $slug]), $this->datosDireccion($cambios));
    }

    public function test_el_comprador_actualiza_sus_datos_y_el_correo_no_cambia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');

        $this->put(route('vitrina.cuenta.datos', ['tienda' => 'cafe-antigua']), [
            'nombre' => '  Ana María López  ',
            'telefono' => '+502 4444-1234',
            'nit' => '576937-k',
            'email' => 'otro@correo.test',
            'tienda_id' => 999,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cliente = $cliente->fresh();
        $this->assertSame('Ana María López', $cliente->nombre);
        $this->assertSame('44441234', $cliente->telefono);
        $this->assertSame(self::NIT_VALIDO, $cliente->nit);
        $this->assertSame('ana@correo.test', $cliente->email);
        $this->assertSame($tienda->id, $cliente->tienda_id);

        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('value="Ana María López"', false)
            ->assertSee('value="'.self::NIT_VALIDO.'"', false);
    }

    public function test_datos_invalidos_se_rechazan_y_cf_deja_el_nit_vacio(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');
        $ruta = route('vitrina.cuenta.datos', ['tienda' => 'cafe-antigua']);

        $this->put($ruta, ['nombre' => 'Ana', 'nit' => '1234567'])->assertSessionHasErrors('nit');
        $this->put($ruta, ['nombre' => 'Ana', 'telefono' => '123'])->assertSessionHasErrors('telefono');
        $this->put($ruta, ['nombre' => ''])->assertSessionHasErrors('nombre');

        $this->put($ruta, ['nombre' => 'Ana', 'nit' => 'c/f', 'telefono' => ''])->assertSessionHasNoErrors();
        $this->assertNull($cliente->fresh()->nit);
        $this->assertNull($cliente->fresh()->telefono);
    }

    public function test_sin_sesion_el_perfil_no_se_toca(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $ingresar = route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']);

        $this->put(route('vitrina.cuenta.datos', ['tienda' => 'cafe-antigua']), ['nombre' => 'Intruso'])->assertRedirect($ingresar);
        $this->agregarDireccion('cafe-antigua')->assertRedirect($ingresar);

        $this->assertSame('Ana López', $cliente->fresh()->nombre);
        $this->assertCount(0, $this->direcciones($tienda, $cliente));
    }

    public function test_la_primera_direccion_es_la_principal_y_se_puede_cambiar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');

        $this->agregarDireccion('cafe-antigua')->assertSessionHasNoErrors();
        $this->agregarDireccion('cafe-antigua', ['direccion' => 'Calzada Roosevelt 22-43 zona 11', 'municipio_id' => $this->capital->id])->assertSessionHasNoErrors();

        [$primera, $segunda] = $this->direcciones($tienda, $cliente)->all();
        $this->assertTrue($primera->es_principal);
        $this->assertFalse($segunda->es_principal);
        $this->assertSame('55551234', $primera->telefono);

        $this->put(route('vitrina.cuenta.direcciones.update', ['tienda' => 'cafe-antigua', 'direccion' => $segunda->id]),
            $this->datosDireccion(['direccion' => 'Calzada Roosevelt 22-43 zona 11', 'municipio_id' => $this->capital->id, 'es_principal' => '1']))
            ->assertSessionHasNoErrors();

        [$primera, $segunda] = $this->direcciones($tienda, $cliente)->all();
        $this->assertFalse($primera->es_principal);
        $this->assertTrue($segunda->es_principal);

        // Al borrar la principal, la que queda pasa a serlo.
        $this->delete(route('vitrina.cuenta.direcciones.destroy', ['tienda' => 'cafe-antigua', 'direccion' => $segunda->id]))->assertSessionHasNoErrors();
        $quedan = $this->direcciones($tienda, $cliente);
        $this->assertCount(1, $quedan);
        $this->assertTrue($quedan->first()->es_principal);
    }

    public function test_la_direccion_exige_un_municipio_del_departamento_y_hay_un_maximo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');

        $this->agregarDireccion('cafe-antigua', ['departamento_id' => $this->peten->id])->assertSessionHasErrors('municipio_id');
        $this->agregarDireccion('cafe-antigua', ['direccion' => ''])->assertSessionHasErrors('direccion');
        $this->agregarDireccion('cafe-antigua', ['telefono' => '12'])->assertSessionHasErrors('telefono');

        foreach (range(1, 5) as $i) {
            $this->agregarDireccion('cafe-antigua', ['direccion' => "Calle {$i}"])->assertSessionHasNoErrors();
        }
        $this->agregarDireccion('cafe-antigua', ['direccion' => 'Calle 6'])->assertSessionHasErrors('direccion');

        $this->assertCount(5, $this->direcciones($tienda, $cliente));
    }

    public function test_un_comprador_no_toca_las_direcciones_de_otro_ni_de_otra_tienda(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $ana = $this->crearCliente($cafe, 'ana@correo.test');
        $this->crearCliente($cafe, 'luis@correo.test');
        $this->crearCliente($otra, 'ana@correo.test');

        $this->ingresar('cafe-antigua', 'ana@correo.test');
        $this->agregarDireccion('cafe-antigua')->assertSessionHasNoErrors();
        $deAna = $this->direcciones($cafe, $ana)->first();
        $this->salir('cafe-antigua');

        // Otro comprador de la misma tienda.
        $this->ingresar('cafe-antigua', 'luis@correo.test');
        $this->put(route('vitrina.cuenta.direcciones.update', ['tienda' => 'cafe-antigua', 'direccion' => $deAna->id]), $this->datosDireccion(['direccion' => 'Robada']))->assertNotFound();
        $this->delete(route('vitrina.cuenta.direcciones.destroy', ['tienda' => 'cafe-antigua', 'direccion' => $deAna->id]))->assertNotFound();
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk()->assertDontSee('4a. calle 3-20 zona 1');
        $this->salir('cafe-antigua');

        // La cuenta con el mismo correo en otra tienda.
        $this->ingresar('otra', 'ana@correo.test');
        $this->put(route('vitrina.cuenta.direcciones.update', ['tienda' => 'otra', 'direccion' => $deAna->id]), $this->datosDireccion(['direccion' => 'Robada']))->assertNotFound();
        $this->delete(route('vitrina.cuenta.direcciones.destroy', ['tienda' => 'otra', 'direccion' => $deAna->id]))->assertNotFound();

        $this->assertSame('4a. calle 3-20 zona 1', $this->direcciones($cafe, $ana)->first()->direccion);
    }

    public function test_cambiar_la_contrasena_exige_la_actual(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');
        $ruta = route('vitrina.cuenta.seguridad', ['tienda' => 'cafe-antigua']);
        $nueva = 'Nueva-Contrasena-2027';

        $this->put($ruta, ['password_actual' => 'equivocada', 'password' => $nueva, 'password_confirmation' => $nueva])->assertSessionHasErrors('password_actual');
        $this->put($ruta, ['password_actual' => UserFactory::CONTRASENA, 'password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check(UserFactory::CONTRASENA, $cliente->fresh()->password));

        $this->put($ruta, ['password_actual' => UserFactory::CONTRASENA, 'password' => $nueva, 'password_confirmation' => $nueva])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($nueva, $cliente->fresh()->password));
    }

    public function test_el_checkout_se_llena_con_la_direccion_principal_y_el_nit(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $cliente = $this->crearCliente($tienda, 'ana@correo.test');
        $this->ingresar('cafe-antigua', 'ana@correo.test');
        $this->put(route('vitrina.cuenta.datos', ['tienda' => 'cafe-antigua']), ['nombre' => 'Ana López', 'nit' => self::NIT_VALIDO]);
        $this->agregarDireccion('cafe-antigua', ['referencia' => 'Frente a la iglesia']);

        $respuesta = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), ['variante_id' => $variante->id, 'cantidad' => 1]);
        $cookie = $respuesta->getCookie('carrito_'.$tienda->id)->getValue();

        $this->withCookie('carrito_'.$tienda->id, $cookie)->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('value="4a. calle 3-20 zona 1"', false)
            ->assertSee('Frente a la iglesia')
            ->assertSee('value="'.self::NIT_VALIDO.'"', false)
            ->assertSee('<option value="'.$this->mixco->id.'" data-departamento="'.$this->guatemala->id.'" selected', false);

        $this->assertSame($tienda->id, $cliente->tienda_id);
    }
}
