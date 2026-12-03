<?php

namespace Tests\Feature\Vitrina;

use App\Models\Tienda;
use App\Servicios\Fiscal\Nit\ConsultaNit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Consultor de NIT en el checkout (pedido del usuario, 02/12/2026): al escribir
 * el NIT se comprueba su dígito verificador y, si el consultor conoce el nombre,
 * se llena «Nombre en la factura». La SAT no tiene consulta pública: el nombre
 * lo da el certificador FEL contratado. Mientras no lo haya, la versión simulada
 * solo conoce un directorio de NIT ficticios.
 */
class ConsultaNitTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
    }

    private function consultar(string $nit, ?Tienda $tienda = null): TestResponse
    {
        $tienda ??= $this->tienda;
        $guard = $this->app['auth']->guard('cliente');
        $guard->setUser($this->compradorCon($tienda, 'ana@correo.test'));

        $respuesta = $this->getJson(route('vitrina.checkout.nit', ['tienda' => $tienda->slug, 'nit' => $nit]));
        $guard->forgetUser();

        return $respuesta;
    }

    public function test_un_nit_del_directorio_simulado_devuelve_su_nombre(): void
    {
        $this->consultar('1234567-9')->assertOk()->assertExactJson([
            'valido' => true,
            'nit' => '12345679',
            'nombre' => 'Distribuidora El Ceibo, S.A.',
            'mensaje' => 'NIT válido. Revise que el nombre sea el correcto.',
        ]);
    }

    public function test_un_nit_valido_sin_nombre_conocido_pide_escribirlo(): void
    {
        $this->consultar('576937k')->assertOk()->assertExactJson([
            'valido' => true,
            'nit' => '576937K',
            'nombre' => null,
            'mensaje' => 'NIT válido. Escriba el nombre como aparece en su RTU.',
        ]);
    }

    public function test_un_nit_con_el_verificador_equivocado_no_es_valido(): void
    {
        $this->consultar('1234567-1')->assertOk()->assertJson([
            'valido' => false,
            'nombre' => null,
            'mensaje' => 'Revise el NIT: el dígito verificador no corresponde. Si no necesita factura a su nombre, escriba CF.',
        ]);
    }

    public function test_consumidor_final_no_se_consulta(): void
    {
        $this->consultar('c/f')->assertOk()->assertJson(['valido' => true, 'nit' => 'CF', 'nombre' => 'Consumidor final']);
    }

    public function test_si_el_consultor_falla_se_registra_y_el_nit_sigue_valido(): void
    {
        $this->app->instance(ConsultaNit::class, new class implements ConsultaNit
        {
            public function nombreDe(string $nit): ?string
            {
                throw new RuntimeException('detalle interno del certificador');
            }
        });

        $this->consultar('12345679')->assertOk()
            ->assertJson(['valido' => true, 'nombre' => null])
            ->assertDontSee('detalle interno');
    }

    public function test_sin_cuenta_no_se_consulta(): void
    {
        $this->getJson(route('vitrina.checkout.nit', ['tienda' => 'cafe-antigua', 'nit' => '12345679']))
            ->assertStatus(401);
    }

    public function test_responde_igual_en_otra_tienda(): void
    {
        $otra = Tienda::where('slug', 'otra')->firstOrFail();

        $this->consultar('12345679', $otra)->assertOk()->assertJson(['valido' => true, 'nombre' => 'Distribuidora El Ceibo, S.A.']);
    }

    public function test_el_checkout_muestra_donde_se_avisa_el_resultado(): void
    {
        $this->crearUbicaciones();
        $token = $this->llenarCarrito($this->tienda, $this->varianteDe($this->crearProductoSimple($this->tienda, 'Café', '85.00', 10)));

        $this->verCheckout($this->tienda, $token)->assertOk()
            ->assertSee('data-nit-estado', false)
            ->assertSee(route('vitrina.checkout.nit', ['tienda' => 'cafe-antigua']), false);
    }
}
