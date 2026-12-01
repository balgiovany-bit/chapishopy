<?php

namespace Tests\Feature\Autenticacion;

use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Recuperación de la contraseña del panel por correo, de punta a punta: el
 * enlace llega solo al dueño de la cuenta, sirve una vez y la contraseña
 * anterior deja de servir. Un correo que no existe recibe la misma respuesta,
 * para no revelar quién tiene cuenta.
 */
class RecuperarContrasenaPanelTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_el_dueno_recupera_su_contrasena_por_correo(): void
    {
        Notification::fake();
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);

        $this->get(route('panel.ingresar'))->assertOk()->assertSee(route('panel.contrasena.solicitar'), false);

        $this->post(route('panel.contrasena.enviar'), ['email' => $dueno->email])->assertSessionHas('exito');

        $token = null;
        Notification::assertSentTo($dueno, EnlaceDefinirContrasena::class, function (EnlaceDefinirContrasena $aviso) use (&$token) {
            $token = $aviso->token;

            return true;
        });

        $this->post(route('panel.contrasena.actualizar'), [
            'token' => $token, 'email' => $dueno->email,
            'password' => 'Nueva-Clave-Segura-2026', 'password_confirmation' => 'Nueva-Clave-Segura-2026',
        ])->assertRedirect(route('panel.ingresar'));

        $this->assertTrue(Hash::check('Nueva-Clave-Segura-2026', User::find($dueno->id)->password));

        // El enlace sirve una sola vez.
        $this->post(route('panel.contrasena.actualizar'), [
            'token' => $token, 'email' => $dueno->email,
            'password' => 'Otra-Clave-Segura-2026', 'password_confirmation' => 'Otra-Clave-Segura-2026',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('Nueva-Clave-Segura-2026', User::find($dueno->id)->password));
    }

    public function test_un_correo_desconocido_recibe_la_misma_respuesta_y_nadie_recibe_nada(): void
    {
        Notification::fake();
        $this->crearTiendaPublica(['slug' => 'cafe']);

        $this->post(route('panel.contrasena.enviar'), ['email' => 'nadie@ejemplo-inexistente.gt'])->assertSessionHas('exito');

        Notification::assertNothingSent();
    }

    public function test_un_token_inventado_no_cambia_la_contrasena(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $dueno = $this->duenoDe($tienda);
        $anterior = $dueno->password;

        $this->post(route('panel.contrasena.actualizar'), [
            'token' => str_repeat('a', 64), 'email' => $dueno->email,
            'password' => 'Nueva-Clave-Segura-2026', 'password_confirmation' => 'Nueva-Clave-Segura-2026',
        ])->assertSessionHasErrors('email');

        $this->assertSame($anterior, User::find($dueno->id)->password);
    }
}
