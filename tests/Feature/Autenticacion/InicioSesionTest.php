<?php

namespace Tests\Feature\Autenticacion;

use App\Enums\EventoAuditoria;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Servicios\Autenticacion\ServicioDosFactores;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class InicioSesionTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_un_empleado_sin_doble_factor_ingresa_al_panel(): void
    {
        $empleado = $this->crearEmpleado($this->crearTienda());

        $this->post(route('panel.ingresar.store'), ['email' => strtoupper($empleado->email), 'password' => UserFactory::CONTRASENA])
            ->assertRedirect(route('panel.inicio'));

        $this->assertAuthenticatedAs($empleado, 'web');
        $this->assertNotNull($empleado->refresh()->ultimo_acceso_at);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::InicioSesionExitoso)->where('actor_id', $empleado->id)->exists());
    }

    public function test_credenciales_incorrectas_no_abren_sesion_y_se_auditan(): void
    {
        $empleado = $this->crearEmpleado($this->crearTienda());

        $this->from(route('panel.ingresar'))
            ->post(route('panel.ingresar.store'), ['email' => $empleado->email, 'password' => 'incorrecta'])
            ->assertRedirect(route('panel.ingresar'))
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $registro = RegistroAuditoria::where('evento', EventoAuditoria::InicioSesionFallido)->sole();
        $this->assertSame($empleado->email, $registro->datos['email']);
        $this->assertArrayNotHasKey('password', $registro->datos);
    }

    public function test_una_cuenta_inactiva_no_ingresa(): void
    {
        $empleado = $this->crearEmpleado($this->crearTienda(), ['activo' => false]);

        $this->post(route('panel.ingresar.store'), ['email' => $empleado->email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
    }

    public function test_tras_cinco_intentos_fallidos_se_bloquea(): void
    {
        // Reloj fijo: si el segundo cambia a mitad de la prueba, el mensaje dice 59 y no 60.
        $this->freezeTime();
        $empleado = $this->crearEmpleado($this->crearTienda());

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('panel.ingresar.store'), ['email' => $empleado->email, 'password' => 'incorrecta']);
        }

        $this->post(route('panel.ingresar.store'), ['email' => $empleado->email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasErrors(['email' => __('auth.throttle', ['seconds' => 60])]);

        $this->assertGuest('web');
    }

    public function test_las_credenciales_de_un_guard_no_sirven_en_otro(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->post(route('panel.ingresar.store'), ['email' => $admin->email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasErrors('email');
        $this->post(route('plataforma.ingresar.store'), ['email' => $dueno->email, 'password' => UserFactory::CONTRASENA])
            ->assertSessionHasErrors('email');

        $this->assertGuest('web');
        $this->assertGuest('plataforma');
    }

    public function test_un_usuario_del_panel_no_entra_a_plataforma(): void
    {
        $this->actingAs($this->crearDueno())
            ->get(route('plataforma.inicio'))
            ->assertRedirect(route('plataforma.ingresar'));
    }

    public function test_un_administrador_no_entra_al_panel_sin_impersonar(): void
    {
        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->get(route('panel.inicio'))
            ->assertRedirect(route('panel.ingresar'));
    }

    public function test_con_doble_factor_la_sesion_se_abre_solo_tras_el_codigo(): void
    {
        $secreto = app(ServicioDosFactores::class)->generarSecreto();
        $dueno = User::factory()->for($this->crearTienda())->dueno()->conDosFactores($secreto)->create();

        $this->post(route('panel.ingresar.store'), ['email' => $dueno->email, 'password' => UserFactory::CONTRASENA])
            ->assertRedirect(route('panel.desafio'));
        $this->assertGuest('web');

        $this->post(route('panel.desafio.store'), ['codigo' => '000000'])->assertSessionHasErrors('codigo');
        $this->assertGuest('web');

        $servicio = app(ServicioDosFactores::class);
        $codigo = $servicio->codigoEnPaso($secreto, $servicio->pasoActual());

        $this->post(route('panel.desafio.store'), ['codigo' => $codigo])->assertRedirect(route('panel.inicio'));
        $this->assertAuthenticatedAs($dueno, 'web');
    }

    public function test_un_codigo_de_recuperacion_sirve_una_sola_vez(): void
    {
        $servicio = app(ServicioDosFactores::class);
        $codigos = $servicio->generarCodigosRecuperacion();
        $dueno = $this->crearDueno();
        $dueno->forceFill(['dos_factores_codigos_recuperacion' => $servicio->hashesDeCodigos($codigos)])->save();

        $this->post(route('panel.ingresar.store'), ['email' => $dueno->email, 'password' => UserFactory::CONTRASENA]);
        $this->post(route('panel.desafio.store'), ['codigo' => strtolower($codigos[0])])->assertRedirect(route('panel.inicio'));
        $this->assertSame(7, $dueno->refresh()->codigosRecuperacionRestantes());

        $this->post(route('panel.salir'));
        $this->post(route('panel.ingresar.store'), ['email' => $dueno->email, 'password' => UserFactory::CONTRASENA]);
        $this->post(route('panel.desafio.store'), ['codigo' => $codigos[0]])->assertSessionHasErrors('codigo');
        $this->assertGuest('web');
    }

    public function test_el_dueno_sin_doble_factor_debe_configurarlo_antes_de_usar_el_panel(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertRedirect(route('panel.dos-factores.edit'));
        $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))->assertOk()->assertSee('Activar');
    }

    public function test_el_dueno_activa_el_doble_factor_y_recibe_codigos(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);
        $this->actingAs($dueno)->get(route('panel.dos-factores.edit'));

        $secreto = $dueno->refresh()->dos_factores_secreto;
        $servicio = app(ServicioDosFactores::class);

        $this->actingAs($dueno)
            ->post(route('panel.dos-factores.store'), ['codigo' => $servicio->codigoEnPaso($secreto, $servicio->pasoActual())])
            ->assertRedirect(route('panel.dos-factores.edit'))
            ->assertSessionHas('codigos_recuperacion');

        $this->assertTrue($dueno->refresh()->tieneDosFactoresActivos());
        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk();
    }

    public function test_el_dueno_no_puede_desactivar_el_doble_factor(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->delete(route('panel.dos-factores.destroy'))->assertSessionHasErrors('codigo');

        $this->assertTrue($dueno->refresh()->tieneDosFactoresActivos());
    }

    public function test_el_administrador_sin_doble_factor_debe_configurarlo(): void
    {
        $admin = $this->crearAdministrador(conDosFactores: false);

        $this->actingAs($admin, 'plataforma')->get(route('plataforma.tiendas.index'))->assertRedirect(route('plataforma.dos-factores.edit'));
    }

    public function test_cambiar_la_contrasena_exige_la_actual(): void
    {
        $empleado = $this->crearEmpleado($this->crearTienda());

        $this->actingAs($empleado)
            ->put(route('panel.perfil.contrasena'), [
                'contrasena_actual' => 'no-es-esta',
                'password' => 'NuevaClave-2026x',
                'password_confirmation' => 'NuevaClave-2026x',
            ])
            ->assertSessionHasErrors('contrasena_actual');

        $this->actingAs($empleado)
            ->put(route('panel.perfil.contrasena'), [
                'contrasena_actual' => UserFactory::CONTRASENA,
                'password' => 'NuevaClave-2026x',
                'password_confirmation' => 'NuevaClave-2026x',
            ])
            ->assertRedirect(route('panel.perfil.edit'));

        $this->assertTrue(password_verify('NuevaClave-2026x', $empleado->refresh()->password));
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ContrasenaCambiada)->exists());
    }
}
