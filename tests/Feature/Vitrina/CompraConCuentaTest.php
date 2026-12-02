<?php

namespace Tests\Feature\Vitrina;

use App\Mail\EnlaceCuentaCliente;
use App\Models\Cliente;
use App\Models\Tienda;
use App\Models\Variante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Comprar exige cuenta (decisión del usuario, 02/12/2026). Mirar la tienda y
 * llenar el carrito no; terminar la compra sí. Quien no tiene sesión ingresa
 * o crea su cuenta y vuelve al checkout con su carrito. La cuenta nueva entra
 * de una vez; un correo que ya existe recibe un enlace y nadie entra. El
 * pedido es siempre del comprador con sesión, y queda en «Mis pedidos».
 */
class CompraConCuentaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private const CONTRASENA = 'una-Contrasena-larga-9';

    private Tienda $tienda;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();

        $this->tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($this->tienda, $this->guatemala, null, '25.00');
    }

    private function ruta(string $nombre, array $parametros = []): string
    {
        return route($nombre, ['tienda' => 'cafe-antigua'] + $parametros);
    }

    private function carrito(): string
    {
        return $this->llenarCarrito($this->tienda, $this->varianteDe($this->crearProductoSimple($this->tienda, 'Café', '85.00', 10)), 2);
    }

    private function registrar(string $email, string $token, bool $promociones = false)
    {
        return $this->withCookie('carrito_'.$this->tienda->id, $token)->post($this->ruta('vitrina.cuenta.registro.store'), [
            'nombre' => 'Ana López', 'email' => $email,
            'password' => self::CONTRASENA, 'password_confirmation' => self::CONTRASENA,
            'acepta_marketing' => $promociones ? '1' : '0',
        ]);
    }

    public function test_sin_cuenta_se_mira_y_se_llena_el_carrito_pero_el_checkout_pide_ingresar(): void
    {
        $token = $this->carrito();

        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.carrito.show'))
            ->assertOk()
            ->assertSee('Para terminar la compra ingrese a su cuenta');

        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.checkout.show'))
            ->assertRedirect($this->ruta('vitrina.cuenta.ingresar'));

        $this->get($this->ruta('vitrina.cuenta.ingresar'))
            ->assertOk()
            ->assertSee('Ingrese para terminar su compra')
            ->assertSee('Crear mi cuenta');
        $this->get($this->ruta('vitrina.cuenta.registro'))->assertOk()->assertSee('Crear cuenta y seguir con la compra');
    }

    public function test_sin_cuenta_el_servidor_no_crea_el_pedido(): void
    {
        $token = $this->carrito();

        $this->withCookie('carrito_'.$this->tienda->id, $token)
            ->post($this->ruta('vitrina.checkout.store'), $this->datosCheckout())
            ->assertRedirect($this->ruta('vitrina.cuenta.ingresar'));

        $this->assertSame(0, $this->pedidosDe($this->tienda)->count());
        $this->assertSame(0, $this->enTienda($this->tienda, fn () => Cliente::count()), 'Ya no se crean compradores invitados.');

        // La cotización del checkout responde 401 sin cambiar a dónde vuelve quien ingresa.
        $this->getJson($this->ruta('vitrina.checkout.cotizar', ['metodo_entrega' => 'envio']))->assertUnauthorized();
    }

    public function test_quien_crea_su_cuenta_al_comprar_entra_de_una_vez_y_vuelve_a_su_compra(): void
    {
        $token = $this->carrito();
        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.checkout.show'));

        $this->registrar('ana@correo.test', $token, promociones: true)
            ->assertRedirect($this->ruta('vitrina.checkout.show'))
            ->assertSessionHas('exito');
        $this->assertAuthenticated('cliente');

        $cliente = $this->enTienda($this->tienda, fn () => Cliente::where('email', 'ana@correo.test')->sole());
        $this->assertTrue($cliente->acepta_marketing);
        $this->assertNull($cliente->email_verified_at, 'El correo se confirma después, con el enlace.');
        Mail::assertSent(EnlaceCuentaCliente::class, fn ($correo) => $correo->hasTo('ana@correo.test'));

        // Su carrito sigue ahí y el checkout muestra su correo, que no se escribe.
        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.checkout.show'))
            ->assertOk()
            ->assertSee('ana@correo.test')
            ->assertDontSee('name="email"', false);

        $this->withCookie('carrito_'.$this->tienda->id, $token)
            ->post($this->ruta('vitrina.checkout.store'), $this->datosCheckout(['email' => 'otro@correo.test', 'telefono' => '5555 9876', 'nit' => '576937-K']))
            ->assertRedirect();

        $pedido = $this->pedidosDe($this->tienda)->sole();
        $this->assertSame($cliente->id, $pedido->cliente_id, 'El pedido es de la cuenta con sesión, no del correo del formulario.');
        $this->assertNull($this->enTienda($this->tienda, fn () => Cliente::where('email', 'otro@correo.test')->first()));
        $cliente->refresh();
        $this->assertSame('55559876', $cliente->telefono, 'Lo que escribió en «Sus datos» queda en su perfil.');
        $this->assertSame('576937K', $cliente->nit);

        // Y lo ve en su cuenta cuando vuelve.
        $this->get($this->ruta('vitrina.cuenta.show'))->assertOk()->assertSee('Pedido #'.$pedido->numero)
            ->assertSee('Confirme su correo');
    }

    public function test_un_correo_que_ya_existe_no_entra_desde_el_registro(): void
    {
        $this->compradorCon($this->tienda, 'ana@correo.test');
        $token = $this->carrito();

        $this->registrar('ana@correo.test', $token)
            ->assertRedirect($this->ruta('vitrina.cuenta.ingresar'))
            ->assertSessionHas('exito');
        $this->assertGuest('cliente');
        Mail::assertSent(EnlaceCuentaCliente::class, fn ($correo) => $correo->hasTo('ana@correo.test'));
    }

    public function test_quien_ya_tiene_cuenta_ingresa_y_vuelve_al_checkout(): void
    {
        $this->enTienda($this->tienda, fn () => Cliente::factory()->create(['email' => 'ana@correo.test', 'password' => self::CONTRASENA]));
        $token = $this->carrito();
        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.checkout.show'));

        $this->withCookie('carrito_'.$this->tienda->id, $token)
            ->post($this->ruta('vitrina.cuenta.ingresar.store'), ['email' => 'ana@correo.test', 'password' => self::CONTRASENA])
            ->assertRedirect($this->ruta('vitrina.checkout.show'));

        $this->withCookie('carrito_'.$this->tienda->id, $token)->get($this->ruta('vitrina.checkout.show'))->assertOk();
    }

    public function test_la_sesion_de_otra_tienda_no_sirve_para_comprar_aqui(): void
    {
        $otra = Tienda::where('slug', 'otra')->firstOrFail();
        $ajeno = $this->compradorCon($otra, 'ana@correo.test');
        $token = $this->carrito();

        $this->actingAs($ajeno, 'cliente')->withCookie('carrito_'.$this->tienda->id, $token)
            ->post($this->ruta('vitrina.checkout.store'), $this->datosCheckout())
            ->assertRedirect($this->ruta('vitrina.cuenta.ingresar'));

        $this->assertSame(0, $this->pedidosDe($this->tienda)->count());
        $this->assertSame(0, $this->pedidosDe($otra)->count());
    }

    public function test_el_comprador_puede_pedir_otra_vez_el_enlace_de_confirmacion(): void
    {
        $token = $this->carrito();
        $this->registrar('ana@correo.test', $token);

        $this->post($this->ruta('vitrina.cuenta.confirmacion'))->assertRedirect()->assertSessionHas('exito');

        Mail::assertSent(EnlaceCuentaCliente::class, 2);
    }

    public function test_la_cuenta_muestra_las_ofertas_de_la_tienda(): void
    {
        $oferta = $this->crearProductoSimple($this->tienda, 'Café en oferta', '80.00', 10);
        $this->enTienda($this->tienda, fn () => Variante::where('producto_id', $oferta->id)->update(['precio_comparacion' => '100.00']));
        $this->crearProductoSimple($this->tienda, 'Café a precio normal', '90.00', 10);
        $this->registrar('ana@correo.test', $this->carrito());

        $this->get($this->ruta('vitrina.cuenta.show'))
            ->assertOk()
            ->assertSee('Ofertas para usted')
            ->assertSee('Café en oferta')
            ->assertDontSee('Café a precio normal');
    }
}
