<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\MotivoFinImpersonacion;
use App\Models\Impersonacion;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
