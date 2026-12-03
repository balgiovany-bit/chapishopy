<?php

namespace Tests\Feature\Autenticacion;

use App\Enums\EventoAuditoria;
use App\Models\AdministradorPlataforma;
use App\Models\RegistroAuditoria;
use App\Models\User;
use App\Notifications\ContrasenaPlataformaCambiada;
use App\Notifications\EnlaceContrasenaPlataforma;
use App\Notifications\EnlaceDefinirContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * «¿Olvidó su contraseña?» del equipo de plataforma (03/12/2026, decisión del
 * usuario: enlace por correo y después el doble factor de siempre). El enlace
 * solo cambia la contraseña: para entrar sigue haciendo falta el código del
 * teléfono o uno de recuperación. No se cruza con el panel aunque el correo
 * sea el mismo.
 */
class RecuperarContrasenaPlataformaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private const NUEVA = 'Nueva-Clave-Segura-2026';

    private function tokenEnviadoA(AdministradorPlataforma $admin): string
    {
        $token = null;
        Notification::assertSentTo($admin, EnlaceContrasenaPlataforma::class, function (EnlaceContrasenaPlataforma $aviso) use (&$token) {
            $token = $aviso->token;

            return true;
        });

        return $token;
    }

    public function test_el_administrador_recupera_su_contrasena_y_aun_le_pide_el_doble_factor(): void
    {
        Notification::fake();
        $admin = $this->crearAdministrador();

        $this->get(route('plataforma.ingresar'))->assertOk()->assertSee(route('plataforma.contrasena.solicitar'), false);
        $this->get(route('plataforma.contrasena.solicitar'))->assertOk();

        $this->post(route('plataforma.contrasena.enviar'), ['email' => $admin->email])->assertSessionHas('exito');
        $token = $this->tokenEnviadoA($admin);

        $this->get(route('plataforma.contrasena.restablecer', ['token' => $token, 'email' => $admin->email]))->assertOk();
        $this->post(route('plataforma.contrasena.actualizar'), [
            'token' => $token, 'email' => $admin->email, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA,
        ])->assertRedirect(route('plataforma.ingresar'));

        $admin->refresh();
        $this->assertTrue(Hash::check(self::NUEVA, $admin->password));
        Notification::assertSentTo($admin, ContrasenaPlataformaCambiada::class);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ContrasenaRestablecida)
            ->where('actor_tipo', 'plataforma')->where('actor_id', $admin->id)->exists());

        // Con la contraseña nueva entra al desafío del doble factor, no a la plataforma.
        $this->post(route('plataforma.ingresar.store'), ['email' => $admin->email, 'password' => self::NUEVA])
            ->assertRedirect(route('plataforma.desafio'));
        $this->assertGuest('plataforma');

        // El enlace sirve una sola vez.
        $this->post(route('plataforma.contrasena.actualizar'), [
            'token' => $token, 'email' => $admin->email, 'password' => 'Otra-Clave-Segura-2026', 'password_confirmation' => 'Otra-Clave-Segura-2026',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check(self::NUEVA, $admin->refresh()->password));
    }

    public function test_un_correo_desconocido_o_del_panel_recibe_la_misma_respuesta_y_nada_llega(): void
    {
        Notification::fake();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);

        $this->post(route('plataforma.contrasena.enviar'), ['email' => 'nadie@ejemplo-inexistente.gt'])->assertSessionHas('exito');
        $this->post(route('plataforma.contrasena.enviar'), ['email' => $this->duenoDe($tienda)->email])->assertSessionHas('exito');

        Notification::assertNothingSent();
    }

    public function test_una_cuenta_desactivada_no_recibe_enlace(): void
    {
        Notification::fake();
        $admin = $this->crearAdministrador();
        $admin->forceFill(['activo' => false])->save();

        $this->post(route('plataforma.contrasena.enviar'), ['email' => $admin->email])->assertSessionHas('exito');

        Notification::assertNothingSent();
    }

    public function test_el_enlace_de_plataforma_no_sirve_en_el_panel_ni_al_reves_con_el_mismo_correo(): void
    {
        Notification::fake();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $dueno = $this->duenoDe($tienda);
        $admin = $this->crearAdministrador();
        $admin->forceFill(['email' => $dueno->email])->save();
        $claveDueno = $dueno->password;

        $this->post(route('plataforma.contrasena.enviar'), ['email' => $admin->email]);
        $tokenPlataforma = $this->tokenEnviadoA($admin);
        $this->post(route('panel.contrasena.enviar'), ['email' => $dueno->email]);
        $tokenPanel = null;
        Notification::assertSentTo($dueno, EnlaceDefinirContrasena::class, function ($aviso) use (&$tokenPanel) {
            $tokenPanel = $aviso->token;

            return true;
        });

        // Pedir el del panel no invalida el de plataforma, y ninguno sirve en la otra área.
        $this->post(route('panel.contrasena.actualizar'), [
            'token' => $tokenPlataforma, 'email' => $dueno->email, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA,
        ])->assertSessionHasErrors('email');
        $this->assertSame($claveDueno, User::find($dueno->id)->password);

        $this->post(route('plataforma.contrasena.actualizar'), [
            'token' => $tokenPanel, 'email' => $admin->email, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA,
        ])->assertSessionHasErrors('email');

        $this->post(route('plataforma.contrasena.actualizar'), [
            'token' => $tokenPlataforma, 'email' => $admin->email, 'password' => self::NUEVA, 'password_confirmation' => self::NUEVA,
        ])->assertRedirect(route('plataforma.ingresar'));
        $this->assertTrue(Hash::check(self::NUEVA, $admin->refresh()->password));
        $this->assertSame($claveDueno, User::find($dueno->id)->password);
    }
}
