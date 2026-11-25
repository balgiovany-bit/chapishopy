<?php

namespace Tests\Feature\Pagos;

use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\CredencialPasarela;
use App\Models\RegistroAuditoria;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Credenciales de pasarela: con la llave secreta de un comercio se puede
 * cobrar en su nombre. Se cifran con una llave propia (distinta de APP_KEY),
 * se reemplazan pero nunca se devuelven, se verifican antes de activarse y
 * ninguna aparece en la auditoría.
 */
class CredencialesPasarelaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private const SECRETA = 'sk_sim_ESTA-LLAVE-NO-DEBE-VERSE-1234';

    private function guardar(User $usuario, array $datos = []): TestResponse
    {
        return $this->actingAs($usuario)->put(route('panel.pagos.credenciales'), $datos + [
            'proveedor' => 'simulador',
            'llave_publica' => 'pk_sim_publica_123',
            'llave_secreta' => self::SECRETA,
        ]);
    }

    public function test_el_dueno_guarda_las_credenciales_cifradas_con_una_llave_propia(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($this->duenoDe($tienda))->assertRedirect(route('panel.pagos.edit'))->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($tienda) {
            $credencial = CredencialPasarela::sole();
            $this->assertSame(self::SECRETA, $credencial->llave_secreta);
            $this->assertTrue($credencial->activa);
            $this->assertNotNull($credencial->verificada_at);
            $this->assertStringStartsWith($tienda->id.'.', $credencial->token_webhook);
            $this->assertGreaterThanOrEqual(40, strlen($credencial->token_webhook));

            $cruda = $credencial->getRawOriginal('llave_secreta');
            $this->assertStringNotContainsString('sk_sim', $cruda);
            $this->assertStringNotContainsString('sk_sim', $credencial->getRawOriginal('secreto_webhook'));

            // Con APP_KEY no se puede descifrar: la llave de cifrado es otra.
            try {
                Crypt::decryptString($cruda);
                $this->fail('Las credenciales se pudieron descifrar con APP_KEY.');
            } catch (DecryptException) {
                $this->addToAssertionCount(1);
            }
        });
    }

    public function test_el_panel_nunca_devuelve_la_llave_secreta_ni_el_secreto_del_webhook(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->guardar($this->duenoDe($tienda));
        $secretoWebhook = $this->enTienda($tienda, fn () => CredencialPasarela::sole()->secreto_webhook);

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.pagos.edit'))
            ->assertOk()
            ->assertSee('•••• 1234')
            ->assertDontSee(self::SECRETA)
            ->assertDontSee($secretoWebhook)
            ->assertSee('/webhooks/simulador/', false);
    }

    public function test_credenciales_que_la_pasarela_no_acepta_no_se_activan(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($this->duenoDe($tienda), ['llave_secreta' => 'clave-mal-escrita'])->assertSessionHasErrors('llave_secreta');

        $this->enTienda($tienda, fn () => $this->assertSame(0, CredencialPasarela::count()));
    }

    public function test_solo_el_dueno_ve_y_cambia_las_credenciales(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $administrador = User::factory()->for($tienda)->state(['rol' => RolUsuario::Administrador])->create();
        $empleado = $this->crearEmpleado($tienda);

        foreach ([$administrador, $empleado] as $usuario) {
            $this->actingAs($usuario)->get(route('panel.pagos.edit'))->assertForbidden();
            $this->guardar($usuario)->assertForbidden();
        }

        $this->enTienda($tienda, fn () => $this->assertSame(0, CredencialPasarela::count()));
    }

    public function test_el_cambio_queda_en_la_auditoria_sin_ninguna_llave(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->guardar($this->duenoDe($tienda));

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::CredencialesPasarelaCambiadas)->sole();
        $this->assertStringNotContainsString(self::SECRETA, json_encode($registro->datos));
        $this->assertStringNotContainsString('pk_sim_publica_123', json_encode($registro->datos));
    }

    public function test_reemplazar_las_credenciales_no_cambia_el_token_del_webhook(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->guardar($this->duenoDe($tienda));
        $token = $this->enTienda($tienda, fn () => CredencialPasarela::sole()->token_webhook);

        $this->guardar($this->duenoDe($tienda), ['llave_secreta' => 'sk_sim_otra-llave-nueva-9999'])->assertSessionHasNoErrors();

        $this->enTienda($tienda, function () use ($token) {
            $credencial = CredencialPasarela::sole();
            $this->assertSame($token, $credencial->token_webhook);
            $this->assertSame('sk_sim_otra-llave-nueva-9999', $credencial->llave_secreta);
        });
    }

    public function test_el_checkout_solo_ofrece_tarjeta_con_credenciales_activas(): void
    {
        $this->crearUbicaciones();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearTarifa($tienda, $this->guatemala, null, '35.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5)));

        $this->withCookie('carrito_'.$tienda->id, $token)->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()->assertDontSee('Tarjeta de crédito o débito');
        $this->pagar($tienda, $token, $this->datosCheckout(['metodo_pago' => 'tarjeta']))->assertSessionHasErrors('metodo_pago');
        $this->pagar($tienda, $token, $this->datosCheckout(['metodo_pago' => 'transferencia']))->assertSessionHasErrors('metodo_pago');

        $this->habilitarSimulador($tienda);
        $this->withCookie('carrito_'.$tienda->id, $token)->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertSee('Tarjeta de crédito o débito');
        $this->assertCount(0, $this->pedidosDe($tienda));
    }
}
