<?php

namespace Tests\Feature\Vitrina;

use App\Mail\EnlaceCuentaCliente;
use App\Models\Carrito;
use App\Models\Cliente;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Cuenta del comprador (guard "cliente"), una por tienda: registro con correo
 * verificado, ingreso, "Mis pedidos", avisos opcionales y recuperación de
 * contraseña con enlace firmado de un solo uso. Un comprador que ya compró
 * como invitado reclama su cuenta desde su correo: nadie más puede ponerle
 * contraseña. Las credenciales y la sesión de una tienda no sirven en otra.
 */
class CuentaCompradorTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private const CONTRASENA = 'una-Contrasena-larga-9';

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    private function cliente(Tienda $tienda, string $email): ?Cliente
    {
        return $this->enTienda($tienda, fn () => Cliente::where('email', $email)->first());
    }

    /** El enlace del último correo de cuenta enviado a $email. */
    private function enlaceDe(string $email): string
    {
        $enlace = null;
        Mail::assertSent(EnlaceCuentaCliente::class, function (EnlaceCuentaCliente $correo) use ($email, &$enlace) {
            if ($correo->hasTo($email)) {
                $enlace = $correo->enlace;
            }

            return $correo->hasTo($email);
        });

        return $enlace;
    }

    /**
     * Registra y, si la cuenta era nueva y quedó con sesión, la cierra: las
     * pruebas de aquí miran lo que pasa cuando la persona vuelve otro día.
     */
    private function registrar(string $slug, string $email, bool $avisos = false)
    {
        $respuesta = $this->post(route('vitrina.cuenta.registro.store', ['tienda' => $slug]), [
            'nombre' => 'Ana López', 'email' => $email,
            'password' => self::CONTRASENA, 'password_confirmation' => self::CONTRASENA,
            'acepta_marketing' => $avisos ? '1' : '0',
        ]);

        if ($this->isAuthenticated('cliente')) {
            $this->post(route('vitrina.cuenta.salir', ['tienda' => $slug]));
        }

        return $respuesta;
    }

    private function ingresar(string $slug, string $email, string $password = self::CONTRASENA)
    {
        return $this->post(route('vitrina.cuenta.ingresar.store', ['tienda' => $slug]), ['email' => $email, 'password' => $password]);
    }

    public function test_registro_con_correo_verificado_e_ingreso(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        // La cuenta nueva entra de una vez (para poder comprar sin salir de la tienda).
        $this->post(route('vitrina.cuenta.registro.store', ['tienda' => 'cafe-antigua']), [
            'nombre' => 'Ana López', 'email' => 'ana@correo.test',
            'password' => self::CONTRASENA, 'password_confirmation' => self::CONTRASENA, 'acepta_marketing' => '1',
        ])->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertSessionHasNoErrors();
        $this->assertAuthenticated('cliente');
        $cliente = $this->cliente($tienda, 'ana@correo.test');
        $this->assertNull($cliente->email_verified_at);
        $this->assertTrue($cliente->acepta_marketing);
        $this->post(route('vitrina.cuenta.salir', ['tienda' => 'cafe-antigua']));

        // Otro día, sin haber verificado el correo, no entra.
        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertSessionHasErrors('email');
        $this->assertGuest('cliente');

        $this->get($this->enlaceDe('ana@correo.test'))->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']));
        $this->assertNotNull($this->cliente($tienda, 'ana@correo.test')->email_verified_at);

        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']));
        $this->assertAuthenticated('cliente');
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk()->assertSee('Mis pedidos')->assertSee('Ana López');

        $this->post(route('vitrina.cuenta.salir', ['tienda' => 'cafe-antigua']))->assertRedirect();
        $this->assertGuest('cliente');
    }

    public function test_quien_compro_como_invitado_reclama_su_cuenta_desde_su_correo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $this->pagar($tienda, $this->llenarCarrito($tienda, $variante), $this->datosCheckout(['email' => 'ana@correo.test']))->assertRedirect();
        $hashOriginal = $this->cliente($tienda, 'ana@correo.test')->password;

        // Alguien intenta registrarse con ese correo: la contraseña no cambia y el aviso es el mismo.
        $respuesta = $this->registrar('cafe-antigua', 'ana@correo.test');
        $respuesta->assertRedirect()->assertSessionHas('exito');
        $this->assertSame($hashOriginal, $this->cliente($tienda, 'ana@correo.test')->password);
        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertSessionHasErrors('email');

        // La dueña del correo define su contraseña con el enlace.
        $enlace = $this->enlaceDe('ana@correo.test');
        $this->get($enlace)->assertOk()->assertSee('Nueva contraseña');
        $this->post($enlace, ['password' => self::CONTRASENA, 'password_confirmation' => self::CONTRASENA])->assertRedirect();
        $this->assertTrue(Hash::check(self::CONTRASENA, $this->cliente($tienda, 'ana@correo.test')->password));
        $this->assertNotNull($this->cliente($tienda, 'ana@correo.test')->email_verified_at, 'Usar el enlace prueba que el correo es suyo.');

        // El enlace es de un solo uso.
        $this->post($enlace, ['password' => 'otra-Contrasena-larga-1', 'password_confirmation' => 'otra-Contrasena-larga-1'])->assertForbidden();

        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertRedirect();
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk()->assertSee('#1');
    }

    public function test_recuperar_la_contrasena_no_revela_si_el_correo_existe(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $ruta = route('vitrina.cuenta.recuperar.store', ['tienda' => 'cafe-antigua']);

        $this->post($ruta, ['email' => 'nadie@correo.test'])->assertRedirect()->assertSessionHas('exito');
        Mail::assertNotSent(EnlaceCuentaCliente::class);

        $this->registrar('cafe-antigua', 'ana@correo.test');
        $this->get($this->enlaceDe('ana@correo.test'));
        $this->post($ruta, ['email' => 'ana@correo.test'])->assertRedirect()->assertSessionHas('exito');
        Mail::assertSent(EnlaceCuentaCliente::class, 2);
    }

    public function test_la_cuenta_de_una_tienda_no_sirve_en_otra(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->registrar('cafe-antigua', 'ana@correo.test');
        $this->get($this->enlaceDe('ana@correo.test'));

        $this->ingresar('otra', 'ana@correo.test')->assertSessionHasErrors('email');

        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertRedirect();
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'otra']))->assertRedirect(route('vitrina.cuenta.ingresar', ['tienda' => 'otra']));
        $this->get(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']))->assertOk();
        $this->assertNotNull($this->cliente($cafe, 'ana@correo.test'));
        $this->assertNull($this->cliente(Tienda::where('slug', 'otra')->firstOrFail(), 'ana@correo.test'), 'La cuenta es de una sola tienda.');
    }

    public function test_el_carrito_de_quien_inicio_sesion_queda_a_su_nombre(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $variante = $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5));
        $this->registrar('cafe-antigua', 'ana@correo.test', avisos: true);
        $this->get($this->enlaceDe('ana@correo.test'));
        $this->ingresar('cafe-antigua', 'ana@correo.test');

        $respuesta = $this->post(route('vitrina.carrito.agregar', ['tienda' => 'cafe-antigua']), ['variante_id' => $variante->id, 'cantidad' => 1])->assertRedirect();

        $cliente = $this->cliente($tienda, 'ana@correo.test');
        $this->assertSame($cliente->id, $this->enTienda($tienda, fn () => Carrito::sole()->cliente_id));

        // Las pruebas no reenvían cookies solas: se pasa la del carrito, como haría el navegador.
        $cookie = $respuesta->getCookie('carrito_'.$tienda->id)->getValue();
        $this->withCookie('carrito_'.$tienda->id, $cookie)->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()->assertSee('ana@correo.test');
    }

    public function test_quien_ingresa_desde_el_checkout_vuelve_al_checkout_y_nada_mas(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->registrar('cafe-antigua', 'ana@correo.test');
        $this->get($this->enlaceDe('ana@correo.test'));

        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua', 'volver' => 'checkout']))->assertOk();
        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertRedirect(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']));
        $this->post(route('vitrina.cuenta.salir', ['tienda' => 'cafe-antigua']));

        // Un destino que no está en la lista no se usa.
        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua', 'volver' => 'https://sitio-ajeno.test']))->assertOk();
        $this->ingresar('cafe-antigua', 'ana@correo.test')->assertRedirect(route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']));
    }

    public function test_el_comprador_elige_si_recibe_avisos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->registrar('cafe-antigua', 'ana@correo.test', avisos: true);
        $this->get($this->enlaceDe('ana@correo.test'));
        $this->ingresar('cafe-antigua', 'ana@correo.test');

        $this->put(route('vitrina.cuenta.avisos', ['tienda' => 'cafe-antigua']), ['acepta_marketing' => '0'])->assertRedirect();

        $this->assertFalse($this->cliente($tienda, 'ana@correo.test')->acepta_marketing);
    }

    /**
     * 07/12/2026, pedido del usuario: las pestañas de «Mi cuenta» deben decir
     * dónde está el comprador. Una sección a la vez, la activa marcada, la misma
     * barra en «Mis favoritos», y al guardar se vuelve a la misma pestaña.
     */
    public function test_las_pestanas_de_mi_cuenta_marcan_donde_esta_el_comprador(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->registrar('cafe-antigua', 'ana@correo.test');
        $this->get($this->enlaceDe('ana@correo.test'));
        $this->ingresar('cafe-antigua', 'ana@correo.test');
        $cuenta = route('vitrina.cuenta.show', ['tienda' => 'cafe-antigua']);

        $pagina = $this->get($cuenta)->assertOk()
            ->assertSee('data-pestanas-cuenta', false)
            ->assertSee('data-pestana="pedidos" aria-current="page"', false)
            ->assertSee('data-seccion-cuenta="pedidos" data-visible', false);
        foreach (['datos', 'direcciones', 'seguridad', 'avisos'] as $seccion) {
            $pagina->assertSee('href="#'.$seccion.'" data-pestana="'.$seccion.'"', false)
                ->assertSee('data-seccion-cuenta="'.$seccion.'"', false);
        }
        // «Cerrar mi cuenta» va en la pestaña de seguridad, con la contraseña.
        $pagina->assertSee('id="cerrar" data-seccion-cuenta="seguridad"', false);

        $this->get(route('vitrina.cuenta.favoritos', ['tienda' => 'cafe-antigua']))->assertOk()
            ->assertSee('data-pestanas-cuenta', false)
            ->assertSee('href="'.$cuenta.'#datos" data-pestana="datos"', false)
            ->assertSee('data-pestana="favoritos" aria-current="page"', false);

        $this->put(route('vitrina.cuenta.avisos', ['tienda' => 'cafe-antigua']), ['acepta_marketing' => '1'])
            ->assertRedirect($cuenta.'#avisos');

        $this->assertMatchesRegularExpression('/^iniciarPestanasCuenta\(\);$/m', file_get_contents(resource_path('js/vitrina/vitrina.js')));
    }

    /**
     * Falla del 07/12/2026: el registro y el ingreso dibujaban «Mostrar» junto a
     * la contraseña, pero el módulo de la vitrina nunca lo encendía.
     */
    public function test_el_boton_mostrar_contrasena_funciona_en_la_vitrina(): void
    {
        $this->crearTiendaPublica(['slug' => 'cafe-antigua']);

        $this->get(route('vitrina.cuenta.registro', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('data-ver-contrasena="campo-password"', false)
            ->assertSee('data-ver-contrasena="campo-password_confirmation"', false);
        $this->get(route('vitrina.cuenta.ingresar', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('data-ver-contrasena', false);

        $js = file_get_contents(resource_path('js/vitrina/vitrina.js'));
        $this->assertMatchesRegularExpression('/^iniciarVerContrasena\(\);$/m', $js, 'vitrina.js debe encender el botón «Mostrar».');
    }
}
