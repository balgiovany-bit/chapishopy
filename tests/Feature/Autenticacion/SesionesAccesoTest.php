<?php

namespace Tests\Feature\Autenticacion;

use App\Enums\MotivoCierreSesion;
use App\Models\AdministradorPlataforma;
use App\Models\SesionAcceso;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Historial de inicios de sesión y cierre de las sesiones abiertas en otros
 * dispositivos (03/12/2026, pedido del usuario; tabla sesiones_acceso
 * autorizada para el panel y la plataforma). Cada quien ve y cierra solo las
 * suyas; una sesión cerrada desde otro lado deja de servir en su siguiente
 * petición.
 */
class SesionesAccesoTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function ingresarComo(User $usuario, string $navegador = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131.0 Safari/537.36'): SesionAcceso
    {
        // Un navegador nuevo: sin la sesión ni el usuario que dejó la petición anterior.
        $this->navegadorNuevo();
        $this->withHeader('User-Agent', $navegador)
            ->post(route('panel.ingresar.store'), ['email' => $usuario->email, 'password' => UserFactory::CONTRASENA])
            ->assertRedirect();

        return SesionAcceso::where('guard', 'web')->where('usuario_id', $usuario->id)->latest('id')->firstOrFail();
    }

    private function navegadorNuevo(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    /** Vuelve al navegador de una sesión ya registrada del mismo usuario. */
    private function enOtroNavegador(User $usuario, SesionAcceso $sesion): void
    {
        $this->navegadorNuevo();
        $this->withSession(['sesion_acceso.web' => $sesion->id])->actingAs($usuario, 'web');
    }

    public function test_iniciar_sesion_queda_en_el_historial_y_se_ve_en_seguridad(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);

        $sesion = $this->ingresarComo($empleado);

        $this->assertNull($sesion->cerrada_at);
        $this->assertNotNull($sesion->ip);
        $this->assertSame('Chrome en Windows', $sesion->dispositivo());

        $this->get(route('panel.perfil.edit'))->assertOk()
            ->assertSee('Sesiones e inicios de sesión')
            ->assertSee('Chrome en Windows')
            ->assertSee('Esta sesión');
    }

    public function test_cerrar_otra_sesion_la_deja_sin_servir_en_su_siguiente_peticion(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $empleado = $this->crearEmpleado($tienda);

        $telefono = $this->ingresarComo($empleado, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1');
        $this->post(route('panel.salir'));
        $computadora = $this->ingresarComo($empleado);
        // La del teléfono se cerró con «Salir»; se abre otra para cerrarla desde aquí.
        $this->assertSame(MotivoCierreSesion::Salida, $telefono->refresh()->motivo_cierre);
        $telefono = $this->ingresarComo($empleado, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Safari/604.1');

        $this->enOtroNavegador($empleado, $computadora);
        $this->delete(route('panel.perfil.sesiones.destroy', $telefono))->assertRedirect(route('panel.perfil.edit').'#sesiones');
        $this->assertSame(MotivoCierreSesion::CerradaADistancia, $telefono->refresh()->motivo_cierre);

        // El teléfono vuelve a pedir algo: queda fuera.
        $this->enOtroNavegador($empleado, $telefono);
        $this->get(route('panel.inicio'))->assertRedirect(route('panel.ingresar'));
        $this->assertGuest('web');

        // La computadora sigue.
        $this->enOtroNavegador($empleado, $computadora);
        $this->get(route('panel.inicio'))->assertOk();
    }

    public function test_cerrar_todas_las_demas_respeta_la_actual(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $empleado = $this->crearEmpleado($tienda);
        $a = $this->ingresarComo($empleado);
        $b = $this->ingresarComo($empleado);
        $actual = $this->ingresarComo($empleado);

        $this->delete(route('panel.perfil.sesiones.destroy-otras'))->assertRedirect(route('panel.perfil.edit').'#sesiones');

        $this->assertNotNull($a->refresh()->cerrada_at);
        $this->assertNotNull($b->refresh()->cerrada_at);
        $this->assertNull($actual->refresh()->cerrada_at);
    }

    public function test_nadie_cierra_ni_ve_la_sesion_de_otro(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $ajeno = $this->crearEmpleado($otra);
        $sesionAjena = $this->ingresarComo($ajeno);
        $empleado = $this->crearEmpleado($cafe);
        $this->ingresarComo($empleado);

        $this->delete(route('panel.perfil.sesiones.destroy', $sesionAjena))->assertNotFound();
        $this->assertNull($sesionAjena->refresh()->cerrada_at);

        $this->get(route('panel.perfil.edit'))->assertOk()->assertDontSee('data-sesion="'.$sesionAjena->id.'"', false);

        // Una sesión de plataforma con el mismo número tampoco es suya.
        $admin = $this->crearAdministrador(conDosFactores: false);
        $this->navegadorNuevo();
        $this->post(route('plataforma.ingresar.store'), ['email' => $admin->email, 'password' => UserFactory::CONTRASENA]);
        $sesionAdmin = SesionAcceso::where('guard', 'plataforma')->sole();
        $this->ingresarComo($empleado);
        $this->delete(route('panel.perfil.sesiones.destroy', $sesionAdmin))->assertNotFound();
        $this->assertNull($sesionAdmin->refresh()->cerrada_at);
    }

    public function test_la_plataforma_tambien_registra_y_cierra_sus_sesiones(): void
    {
        $admin = $this->crearAdministrador(conDosFactores: false);

        $this->post(route('plataforma.ingresar.store'), ['email' => $admin->email, 'password' => UserFactory::CONTRASENA]);
        $sesion = SesionAcceso::where('guard', 'plataforma')->where('usuario_id', $admin->id)->sole();
        // Salir está detrás del doble factor: se le activa para llegar ahí.
        $dosFactores = AdministradorPlataforma::factory()->conDosFactores()->raw();
        $admin->forceFill(array_intersect_key($dosFactores, array_flip(['dos_factores_secreto', 'dos_factores_codigos_recuperacion', 'dos_factores_confirmado_at'])))->save();
        // El guard lo vuelve a leer de la sesión, ya con el doble factor.
        $this->app['auth']->forgetGuards();

        $this->post(route('plataforma.salir'));

        $this->assertSame(MotivoCierreSesion::Salida, $sesion->refresh()->motivo_cierre);
    }

    public function test_cambiar_la_contrasena_cierra_las_demas_sesiones_en_el_historial(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe']);
        $empleado = $this->crearEmpleado($tienda);
        $vieja = $this->ingresarComo($empleado);
        $actual = $this->ingresarComo($empleado);

        $this->put(route('panel.perfil.contrasena'), [
            'contrasena_actual' => UserFactory::CONTRASENA, 'password' => 'Nueva-Clave-Segura-2026', 'password_confirmation' => 'Nueva-Clave-Segura-2026',
        ])->assertRedirect(route('panel.perfil.edit'));

        $this->assertSame(MotivoCierreSesion::CambioContrasena, $vieja->refresh()->motivo_cierre);
        $this->assertNull($actual->refresh()->cerrada_at);
    }
}
