<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\MotivoFinImpersonacion;
use App\Models\AdministradorPlataforma;
use App\Models\Impersonacion;
use App\Models\RegistroAuditoria;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Criterio de cierre de la fase 1: una impersonación queda registrada y caduca.
 */
class ImpersonacionTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private const MOTIVO = 'Ticket 123: el dueño no encuentra la configuración de su tienda';

    public function test_la_impersonacion_queda_registrada_con_motivo_y_caducidad(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO])
            ->assertRedirect(route('panel.inicio'));

        $impersonacion = Impersonacion::sole();
        $this->assertSame($admin->id, $impersonacion->administrador_id);
        $this->assertSame($dueno->tienda_id, $impersonacion->tienda_id);
        $this->assertSame($dueno->id, $impersonacion->usuario_id);
        $this->assertSame(self::MOTIVO, $impersonacion->motivo);
        $this->assertEquals(30, (int) round($impersonacion->iniciada_at->diffInMinutes($impersonacion->expira_at)));
        $this->assertNull($impersonacion->terminada_at);
        $this->assertAuthenticatedAs($dueno, 'web');

        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ImpersonacionIniciada)
            ->where('actor_tipo', 'plataforma')
            ->where('actor_id', $admin->id)
            ->where('tienda_id', $dueno->tienda_id)
            ->exists());
    }

    public function test_sin_motivo_no_se_impersona(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => 'corto'])
            ->assertSessionHasErrors('motivo', errorBag: 'impersonacion');

        $this->assertSame(0, Impersonacion::count());
        $this->assertGuest('web');
    }

    public function test_la_barra_de_impersonacion_es_visible(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->get(route('panel.inicio'))
            ->assertOk()
            ->assertSee('Sesión de soporte')
            ->assertSee($admin->nombre)
            ->assertSee($dueno->tienda->nombre);
    }

    public function test_la_impersonacion_caduca_a_los_30_minutos(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->get(route('panel.inicio'))->assertOk();

        $this->travel(31)->minutes();

        $this->get(route('panel.inicio'))
            ->assertRedirect(route('plataforma.tiendas.show', $dueno->tienda));

        $impersonacion = Impersonacion::sole();
        $this->assertNotNull($impersonacion->terminada_at);
        $this->assertSame(MotivoFinImpersonacion::Caducada, $impersonacion->motivo_fin);
        $this->assertGuest('web');
        $this->assertAuthenticatedAs($admin, 'plataforma');
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ImpersonacionCaducada)->exists());
    }

    public function test_el_administrador_puede_finalizarla_antes(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->post(route('panel.impersonacion.finalizar'))
            ->assertRedirect(route('plataforma.tiendas.show', $dueno->tienda));

        $this->assertSame(MotivoFinImpersonacion::FinalizadaPorAdministrador, Impersonacion::sole()->motivo_fin);
        $this->assertGuest('web');
    }

    public function test_las_acciones_bajo_impersonacion_registran_al_administrador_real(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->put(route('panel.tienda.update'), [
            'nombre' => 'Cambio hecho por soporte',
            'email' => null,
            'regimen_fiscal' => 'general',
            'telefono' => null,
        ])->assertRedirect();

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::TiendaActualizada)->sole();
        $this->assertSame($dueno->id, $registro->actor_id);
        $this->assertSame($admin->id, $registro->administrador_real_id);
        $this->assertSame(Impersonacion::sole()->id, $registro->impersonacion_id);
    }

    public function test_bajo_impersonacion_no_se_tocan_las_credenciales_del_dueno(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->get(route('panel.perfil.edit'))->assertForbidden();
    }

    public function test_se_puede_pasar_de_una_tienda_a_otra_sin_perder_la_sesion_de_plataforma(): void
    {
        $admin = $this->crearAdministrador(conDosFactores: false);
        $duenos = [$this->crearDueno(), $this->crearDueno(), $this->crearDueno()];

        // Como en el navegador: cada petición arma sus guards desde la sesión.
        $nueva = fn () => $this->app['auth']->forgetGuards();

        // Ingreso real, para que la sesión lleve lo mismo que en el navegador.
        $this->post(route('plataforma.ingresar.store'), ['email' => $admin->email, 'password' => UserFactory::CONTRASENA]);
        $dosFactores = AdministradorPlataforma::factory()->conDosFactores()->raw();
        $admin->forceFill(array_intersect_key($dosFactores, array_flip(['dos_factores_secreto', 'dos_factores_codigos_recuperacion', 'dos_factores_confirmado_at'])))->save();

        foreach ($duenos as $dueno) {
            $nueva();
            $this->get(route('plataforma.tiendas.show', $dueno->tienda))->assertOk();
            $nueva();
            $this->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO])
                ->assertRedirect(route('panel.inicio'));
            $nueva();
            $this->get(route('panel.inicio'))->assertOk()->assertSee($dueno->tienda->nombre);
            $nueva();
            $this->getJson(route('panel.notificaciones.recientes'))->assertOk();
            $nueva();
            $this->getJson(route('plataforma.notificaciones.recientes'))->assertOk();

            $nueva();
            $this->assertAuthenticatedAs($admin, 'plataforma');
            $this->assertAuthenticatedAs($dueno, 'web');
        }

        $this->assertSame(3, Impersonacion::count());
        $this->assertSame(1, Impersonacion::whereNull('terminada_at')->count());
    }

    /**
     * Falla del 07/12/2026: con varias pestañas abiertas, una petición que sale
     * con la cookie anterior al cambio de tienda (la campanita de otra pestaña)
     * recibía una sesión vacía, porque login() destruía la anterior; el
     * navegador se quedaba con ella y el administrador perdía la plataforma:
     * la tercera tienda mandaba a ingresar.
     */
    public function test_cambiar_de_tienda_no_destruye_la_sesion_que_usan_otras_pestanas(): void
    {
        config(['session.driver' => 'database']);
        $cookie = config('session.cookie');
        $admin = $this->crearAdministrador(conDosFactores: false);
        [$a, $b, $c] = [$this->crearDueno(), $this->crearDueno(), $this->crearDueno()];

        // Cada petición, como en el navegador: solo lo que trae su cookie.
        $peticion = function (string $sesion) use ($cookie) {
            $this->app['auth']->forgetGuards();
            $this->app['session']->forgetDrivers();
            $this->app->forgetInstance('session.store');

            return $this->withCookie($cookie, $sesion);
        };
        $sesionDe = fn ($respuesta) => $respuesta->getCookie($cookie)->getValue();

        $sesion = $sesionDe($this->post(route('plataforma.ingresar.store'), ['email' => $admin->email, 'password' => UserFactory::CONTRASENA]));
        $dosFactores = AdministradorPlataforma::factory()->conDosFactores()->raw();
        $admin->forceFill(array_intersect_key($dosFactores, array_flip(['dos_factores_secreto', 'dos_factores_codigos_recuperacion', 'dos_factores_confirmado_at'])))->save();

        $sesion = $sesionDe($peticion($sesion)->post(route('plataforma.tiendas.impersonar', $a->tienda), ['motivo' => self::MOTIVO])
            ->assertRedirect(route('panel.inicio')));
        $deLaOtraPestana = $sesion;

        $sesion = $sesionDe($peticion($sesion)->post(route('plataforma.tiendas.impersonar', $b->tienda), ['motivo' => self::MOTIVO])
            ->assertRedirect(route('panel.inicio')));
        $this->assertNotSame($deLaOtraPestana, $sesion, 'La sesión debe cambiar de identificador.');

        // La sesión que todavía lleva la otra pestaña sigue existiendo con el
        // administrador dentro: si se destruye, esa petición recibe una vacía
        // y la cookie que devuelve deja al navegador sin la plataforma.
        $fila = DB::table('sessions')->where('id', $deLaOtraPestana)->value('payload');
        $this->assertNotNull($fila, 'La sesión anterior no debe destruirse al cambiar de tienda.');
        $datos = json_decode(base64_decode($fila), true);
        $this->assertSame($admin->id, $datos[Auth::guard('plataforma')->getName()] ?? null);

        $peticion($sesion)->post(route('plataforma.tiendas.impersonar', $c->tienda), ['motivo' => self::MOTIVO])
            ->assertRedirect(route('panel.inicio'));
        $this->assertSame($c->tienda_id, Impersonacion::latest('id')->first()->tienda_id);
    }

    public function test_cerrar_sesion_en_plataforma_invalida_la_impersonacion(): void
    {
        $admin = $this->crearAdministrador();
        $dueno = $this->crearDueno();

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => self::MOTIVO]);

        $this->post(route('plataforma.salir'));

        $this->assertNotNull(Impersonacion::sole()->terminada_at);
        $this->get(route('panel.inicio'))->assertRedirect();
        $this->assertGuest('web');
    }
}
