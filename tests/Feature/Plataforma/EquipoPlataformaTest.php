<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\Plan;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Equipo de la plataforma con roles: el superadministrador hace todo y es el
 * único que administra el equipo, los planes y las tiendas; soporte atiende e
 * impersona; monitoreo solo mira. Siempre queda al menos un superadministrador
 * activo y nadie se desactiva a sí mismo.
 */
class EquipoPlataformaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private const CLAVE = 'Clave-Inicial-2026-xyz';

    private function miembro(RolPlataforma $rol): AdministradorPlataforma
    {
        return AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol]);
    }

    public function test_un_administrador_existente_es_superadministrador(): void
    {
        $this->assertSame(RolPlataforma::Superadministrador, $this->crearAdministrador()->rol);
    }

    public function test_el_superadministrador_crea_un_miembro_de_soporte(): void
    {
        $super = $this->miembro(RolPlataforma::Superadministrador);

        $this->actingAs($super, 'plataforma')
            ->post(route('plataforma.equipo.store'), [
                'nombre' => 'Lucía Soporte',
                'email' => 'Lucia@Chapishopy.test',
                'rol' => 'soporte',
                'password' => self::CLAVE,
                'password_confirmation' => self::CLAVE,
            ])
            ->assertRedirect(route('plataforma.equipo.index'))
            ->assertSessionHasNoErrors();

        $lucia = AdministradorPlataforma::where('email', 'lucia@chapishopy.test')->sole();
        $this->assertSame(RolPlataforma::Soporte, $lucia->rol);
        $this->assertTrue(Hash::check(self::CLAVE, $lucia->password));
        $this->assertTrue($lucia->activo);
        $this->assertNull($lucia->dos_factores_confirmado_at, 'Activa su doble factor en el primer ingreso.');
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::UsuarioCreado)->where('recurso_id', $lucia->id)->exists());

        $this->get(route('plataforma.equipo.index'))->assertOk()->assertSee('Lucía Soporte')->assertSee('Soporte');
    }

    public function test_datos_invalidos_se_rechazan(): void
    {
        $super = $this->miembro(RolPlataforma::Superadministrador);
        $base = ['nombre' => 'Ana', 'email' => 'ana@chapishopy.test', 'rol' => 'soporte', 'password' => self::CLAVE, 'password_confirmation' => self::CLAVE];

        $this->actingAs($super, 'plataforma');
        $this->post(route('plataforma.equipo.store'), ['rol' => 'dios'] + $base)->assertSessionHasErrors('rol');
        $this->post(route('plataforma.equipo.store'), ['email' => $super->email] + $base)->assertSessionHasErrors('email');
        $this->post(route('plataforma.equipo.store'), ['password' => 'corta', 'password_confirmation' => 'corta'] + $base)->assertSessionHasErrors('password');

        $this->assertSame(1, AdministradorPlataforma::count());
    }

    public function test_soporte_y_monitoreo_no_administran_el_equipo_ni_los_planes_ni_las_tiendas(): void
    {
        $plan = Plan::factory()->create();
        $tienda = $this->crearTienda();
        $estadoInicial = $tienda->estado->value;

        foreach ([RolPlataforma::Soporte, RolPlataforma::Monitoreo] as $rol) {
            $miembro = $this->miembro($rol);
            $this->actingAs($miembro, 'plataforma');

            $this->get(route('plataforma.equipo.index'))->assertForbidden();
            $this->post(route('plataforma.equipo.store'), ['nombre' => 'X', 'email' => 'x@chapishopy.test', 'rol' => 'superadministrador', 'password' => self::CLAVE, 'password_confirmation' => self::CLAVE])->assertForbidden();
            $this->get(route('plataforma.tiendas.create'))->assertForbidden();
            $this->patch(route('plataforma.tiendas.estado', $tienda), ['estado' => 'suspendida', 'motivo' => 'Prueba de permisos del rol'])->assertForbidden();
            $this->post(route('plataforma.tiendas.suscripcion', $tienda), ['plan_id' => $plan->id, 'estado' => 'activa', 'motivo' => 'Prueba de permisos'])->assertForbidden();

            // Ver sí pueden.
            $this->get(route('plataforma.inicio'))->assertOk();
            $this->get(route('plataforma.tiendas.index'))->assertOk();
            $this->get(route('plataforma.tiendas.show', $tienda))->assertOk();
            $this->get(route('plataforma.auditoria.index'))->assertOk();
        }

        $this->assertSame($estadoInicial, $tienda->fresh()->estado->value);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::AccesoDenegado)->exists(), 'Los accesos denegados se auditan.');
    }

    public function test_solo_monitoreo_no_puede_impersonar(): void
    {
        $dueno = $this->crearDueno();
        $motivo = 'Revisión del ticket 42: no carga el catálogo';

        $this->actingAs($this->miembro(RolPlataforma::Monitoreo), 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => $motivo])
            ->assertForbidden();
        $this->assertGuest('web');

        $this->actingAs($this->miembro(RolPlataforma::Soporte), 'plataforma')
            ->post(route('plataforma.tiendas.impersonar', $dueno->tienda), ['motivo' => $motivo])
            ->assertRedirect(route('panel.inicio'));
    }

    public function test_el_superadministrador_cambia_rol_desactiva_y_reinicia_la_clave(): void
    {
        $super = $this->miembro(RolPlataforma::Superadministrador);
        $lucia = $this->miembro(RolPlataforma::Soporte);
        $this->actingAs($super, 'plataforma');

        $this->put(route('plataforma.equipo.update', $lucia), ['nombre' => 'Lucía M.', 'rol' => 'monitoreo'])->assertSessionHasNoErrors();
        $this->assertSame(RolPlataforma::Monitoreo, $lucia->fresh()->rol);
        $this->assertSame('Lucía M.', $lucia->fresh()->nombre);

        $nueva = 'Otra-Clave-Temporal-2026';
        $this->put(route('plataforma.equipo.contrasena', $lucia), ['password' => $nueva, 'password_confirmation' => $nueva])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check($nueva, $lucia->fresh()->password));
        $this->assertNull($lucia->fresh()->dos_factores_confirmado_at, 'Con clave nueva vuelve a configurar su doble factor.');

        $this->patch(route('plataforma.equipo.estado', $lucia), ['activo' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($lucia->fresh()->activo);
    }

    public function test_un_miembro_desactivado_pierde_el_acceso_aunque_tenga_sesion(): void
    {
        $lucia = $this->miembro(RolPlataforma::Soporte);
        $this->actingAs($lucia, 'plataforma')->get(route('plataforma.inicio'))->assertOk();

        $lucia->forceFill(['activo' => false])->save();

        $this->actingAs($lucia->fresh(), 'plataforma')->get(route('plataforma.inicio'))->assertRedirect(route('plataforma.ingresar'));
        $this->assertGuest('plataforma');
    }

    public function test_siempre_queda_un_superadministrador_activo_y_nadie_se_desactiva_a_si_mismo(): void
    {
        $super = $this->miembro(RolPlataforma::Superadministrador);
        $this->actingAs($super, 'plataforma');

        $this->patch(route('plataforma.equipo.estado', $super), ['activo' => '0'])->assertSessionHasErrors('activo');
        $this->put(route('plataforma.equipo.update', $super), ['nombre' => $super->nombre, 'rol' => 'soporte'])->assertSessionHasErrors('rol');
        $this->assertSame(RolPlataforma::Superadministrador, $super->fresh()->rol);
        $this->assertTrue($super->fresh()->activo);

        // Pedido del usuario (02/12/2026): nadie cambia su propio rol, aunque haya otro superadministrador.
        // Sí puede cambiar su nombre. El rol se lo asigna otro superadministrador.
        $otro = $this->miembro(RolPlataforma::Superadministrador);
        $this->put(route('plataforma.equipo.update', $super), ['nombre' => 'Nombre nuevo', 'rol' => 'soporte'])->assertSessionHasErrors('rol');
        $this->assertSame(RolPlataforma::Superadministrador, $super->fresh()->rol);
        $this->put(route('plataforma.equipo.update', $super), ['nombre' => 'Nombre nuevo', 'rol' => 'superadministrador'])->assertSessionHasNoErrors();
        $this->assertSame('Nombre nuevo', $super->fresh()->nombre);
        $this->get(route('plataforma.equipo.edit', $super))->assertOk()->assertSee('Su rol lo cambia otro superadministrador');

        $this->actingAs($otro, 'plataforma')
            ->put(route('plataforma.equipo.update', $super), ['nombre' => $super->fresh()->nombre, 'rol' => 'soporte'])->assertSessionHasNoErrors();
        $this->assertSame(RolPlataforma::Soporte, $super->fresh()->rol);
    }

    public function test_el_menu_muestra_solo_lo_que_el_rol_puede_usar(): void
    {
        $this->actingAs($this->miembro(RolPlataforma::Monitoreo), 'plataforma')
            ->get(route('plataforma.inicio'))
            ->assertOk()
            ->assertDontSee(route('plataforma.equipo.index'), false)
            ->assertSee('Monitoreo');

        $this->actingAs($this->miembro(RolPlataforma::Superadministrador), 'plataforma')
            ->get(route('plataforma.inicio'))
            ->assertSee(route('plataforma.equipo.index'), false);
    }
}
