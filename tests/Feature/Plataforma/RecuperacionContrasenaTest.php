<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Mail\AvisoContrasenaRestablecida;
use App\Models\AdministradorPlataforma;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Servicios\Autenticacion\ServicioDosFactores;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El superadministrador rescata a un dueño o empleado que no puede recuperar
 * su contraseña por correo (perdió el acceso al buzón). Pone una contraseña
 * temporal que el usuario debe cambiar al entrar, se reinicia su doble factor,
 * queda en la bitácora con el motivo y al usuario le llega un aviso. La
 * contraseña nunca viaja por correo: se la entrega el superadministrador.
 */
class RecuperacionContrasenaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private const TEMPORAL = 'Temporal2026Segura';

    private const MOTIVO = 'Ticket 91: perdió el acceso a su correo, verificado por videollamada con DPI.';

    private function restablecer(User $usuario, array $cambios = [], ?AdministradorPlataforma $quien = null)
    {
        return $this->actingAs($quien ?? $this->crearAdministrador(), 'plataforma')
            ->put(route('plataforma.tiendas.usuarios.contrasena', [$usuario->tienda_id, $usuario]), $cambios + [
                'motivo' => self::MOTIVO,
                'password' => self::TEMPORAL,
                'password_confirmation' => self::TEMPORAL,
            ]);
    }

    public function test_el_superadministrador_pone_una_contrasena_temporal_y_reinicia_el_doble_factor(): void
    {
        Mail::fake();
        $tienda = $this->crearTienda();
        $this->crearDueno($this->crearTienda());
        $dueno = $this->crearDueno($tienda);
        $admin = $this->crearAdministrador();

        $this->restablecer($dueno, quien: $admin)
            ->assertRedirect(route('plataforma.tiendas.show', $tienda))
            ->assertSessionHasNoErrors();

        $dueno->refresh();
        $this->assertTrue(Hash::check(self::TEMPORAL, $dueno->password));
        $this->assertNotNull($dueno->contrasena_temporal_at);
        $this->assertNull($dueno->dos_factores_confirmado_at);
        $this->assertNull($dueno->dos_factores_secreto);

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::ContrasenaRestablecida)->sole();
        $this->assertSame($tienda->id, $registro->tienda_id);
        $this->assertSame($admin->id, $registro->actor_id);
        $this->assertSame(self::MOTIVO, $registro->datos['motivo']);
        $this->assertStringNotContainsString(self::TEMPORAL, json_encode($registro->datos));

        Mail::assertSent(AvisoContrasenaRestablecida::class, function (AvisoContrasenaRestablecida $correo) use ($dueno) {
            return $correo->hasTo($dueno->email) && ! str_contains($correo->render(), self::TEMPORAL);
        });
    }

    public function test_tambien_rescata_a_un_empleado(): void
    {
        Mail::fake();
        $tienda = $this->crearTienda();
        $this->crearDueno($tienda);
        $empleado = $this->crearEmpleado($tienda);

        $this->restablecer($empleado)->assertSessionHasNoErrors();

        $this->assertNotNull($empleado->refresh()->contrasena_temporal_at);
        Mail::assertSent(AvisoContrasenaRestablecida::class, fn ($correo) => $correo->hasTo($empleado->email));
    }

    public function test_exige_motivo_y_una_contrasena_robusta(): void
    {
        $dueno = $this->crearDueno();
        $antes = $dueno->password;

        $this->restablecer($dueno, ['motivo' => 'corto', 'password' => 'abc', 'password_confirmation' => 'abc'])
            ->assertSessionHasErrors(['motivo', 'password'], errorBag: 'contrasena');

        $this->assertSame($antes, $dueno->refresh()->password);
        $this->assertNull($dueno->contrasena_temporal_at);
    }

    public function test_solo_el_superadministrador_puede_hacerlo(): void
    {
        $dueno = $this->crearDueno();
        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);

        $this->restablecer($dueno, quien: $soporte)->assertForbidden();

        $this->assertNull($dueno->refresh()->contrasena_temporal_at);
    }

    public function test_el_usuario_debe_pertenecer_a_la_tienda_de_la_url(): void
    {
        $tienda = $this->crearTienda();
        $ajeno = $this->crearDueno($this->crearTienda());

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->put(route('plataforma.tiendas.usuarios.contrasena', [$tienda, $ajeno]), [
                'motivo' => self::MOTIVO,
                'password' => self::TEMPORAL,
                'password_confirmation' => self::TEMPORAL,
            ])
            ->assertNotFound();

        $this->assertNull($ajeno->refresh()->contrasena_temporal_at);
    }

    public function test_con_contrasena_temporal_el_empleado_solo_puede_cambiarla(): void
    {
        $tienda = $this->crearTienda();
        $this->crearDueno($tienda);
        $empleado = $this->crearEmpleado($tienda, ['password' => self::TEMPORAL]);
        $empleado->forceFill(['contrasena_temporal_at' => now()])->save();

        $this->actingAs($empleado)->get(route('panel.inicio'))->assertRedirect(route('panel.perfil.edit'));
        $this->actingAs($empleado)->get(route('panel.perfil.edit'))->assertOk()->assertSee('contraseña temporal');

        $this->actingAs($empleado)->put(route('panel.perfil.contrasena'), [
            'contrasena_actual' => self::TEMPORAL,
            'password' => 'MiClaveNueva2026',
            'password_confirmation' => 'MiClaveNueva2026',
        ])->assertSessionHasNoErrors();

        $this->assertNull($empleado->refresh()->contrasena_temporal_at);
        $this->actingAs($empleado)->get(route('panel.inicio'))->assertOk();
    }

    public function test_el_dueno_configura_primero_el_doble_factor_y_despues_cambia_la_contrasena(): void
    {
        $dueno = $this->crearDueno(conDosFactores: false);
        $dueno->forceFill(['contrasena_temporal_at' => now()])->save();

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertRedirect(route('panel.dos-factores.edit'));
        $this->actingAs($dueno)->get(route('panel.dos-factores.edit'))->assertOk();

        // Ya configuró el doble factor: ahora le toca la contraseña.
        $dueno->forceFill([
            'dos_factores_secreto' => app(ServicioDosFactores::class)->generarSecreto(),
            'dos_factores_codigos_recuperacion' => [],
            'dos_factores_confirmado_at' => now(),
        ])->save();

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertRedirect(route('panel.perfil.edit'));
    }
}
