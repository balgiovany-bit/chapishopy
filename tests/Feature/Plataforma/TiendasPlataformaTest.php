<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Enums\RolUsuario;
use App\Models\Plan;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class TiendasPlataformaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_crear_una_tienda_crea_dueno_y_suscripcion(): void
    {
        Notification::fake();
        $admin = $this->crearAdministrador();
        $plan = Plan::factory()->create(['precio_mensual' => '149.00']);

        $this->actingAs($admin, 'plataforma')->post(route('plataforma.tiendas.store'), [
            'nombre_tienda' => 'Café Antigua',
            'slug' => 'Cafe-Antigua',
            'plan_id' => $plan->id,
            'nombre_dueno' => 'María López',
            'email_dueno' => 'maria@cafe.test',
        ])->assertRedirect();

        $tienda = Tienda::where('slug', 'cafe-antigua')->sole();
        $dueno = $tienda->usuarios()->sole();
        $this->assertSame(RolUsuario::Dueno, $dueno->rol);
        $this->assertSame('prueba', $tienda->suscripciones()->sole()->estado->value);
        $this->assertSame('borrador', $tienda->estado->value);
        Notification::assertSentTo($dueno, EnlaceDefinirContrasena::class, fn ($n) => $n->esInvitacion);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::TiendaCreada)->where('actor_tipo', 'plataforma')->where('actor_id', $admin->id)->exists());
    }

    public function test_slugs_reservados_o_repetidos_se_rechazan(): void
    {
        $admin = $this->crearAdministrador();
        $existente = $this->crearTienda(['slug' => 'ya-existe']);
        $plan = Plan::factory()->create();
        $base = ['nombre_tienda' => 'X', 'plan_id' => $plan->id, 'nombre_dueno' => 'Y', 'email_dueno' => 'y@y.test'];

        $this->actingAs($admin, 'plataforma')->post(route('plataforma.tiendas.store'), $base + ['slug' => 'panel'])->assertSessionHasErrors('slug');
        $this->actingAs($admin, 'plataforma')->post(route('plataforma.tiendas.store'), $base + ['slug' => $existente->slug])->assertSessionHasErrors('slug');
        $this->actingAs($admin, 'plataforma')->post(route('plataforma.tiendas.store'), $base + ['slug' => 'con espacios'])->assertSessionHasErrors('slug');
    }

    public function test_suspender_exige_motivo_y_queda_auditado(): void
    {
        $admin = $this->crearAdministrador();
        $tienda = $this->crearDueno()->tienda;

        $this->actingAs($admin, 'plataforma')
            ->patch(route('plataforma.tiendas.estado', $tienda), ['estado' => 'suspendida'])
            ->assertSessionHasErrors('motivo', errorBag: 'estado');

        $this->actingAs($admin, 'plataforma')
            ->patch(route('plataforma.tiendas.estado', $tienda), ['estado' => 'suspendida', 'motivo' => 'Falta de pago de dos meses'])
            ->assertRedirect(route('plataforma.tiendas.show', $tienda));

        $this->assertSame(EstadoTienda::Suspendida, $tienda->refresh()->estado);
        $registro = RegistroAuditoria::where('evento', EventoAuditoria::TiendaEstadoCambiado)->sole();
        $this->assertSame('suspendida', $registro->datos['nuevo']);
    }

    public function test_las_pantallas_de_plataforma_cargan_con_diez_tiendas(): void
    {
        $admin = $this->crearAdministrador();
        for ($i = 0; $i < 10; $i++) {
            $this->crearDueno();
        }
        $tienda = Tienda::first();

        foreach ([
            route('plataforma.inicio'),
            route('plataforma.tiendas.index'),
            route('plataforma.tiendas.index', ['buscar' => mb_substr($tienda->nombre, 0, 4)]),
            route('plataforma.tiendas.create'),
            route('plataforma.tiendas.show', $tienda),
            route('plataforma.impersonaciones.index'),
            route('plataforma.auditoria.index'),
            route('plataforma.planes.index'),
            route('plataforma.perfil.edit'),
            route('plataforma.dos-factores.edit'),
        ] as $url) {
            $this->actingAs($admin, 'plataforma')->get($url)->assertOk();
        }
    }

    public function test_registro_publico_crea_la_tienda_en_el_plan_de_registro(): void
    {
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);

        $this->post(route('registro.store'), [
            'nombre_tienda' => 'Textiles Xela',
            'slug' => 'textiles-xela',
            'nombre_dueno' => 'Pedro Ajú',
            'email_dueno' => 'pedro@xela.test',
            'password' => 'ClaveSegura-2026',
            'password_confirmation' => 'ClaveSegura-2026',
            'rubro' => 'ropa',
            'terminos' => '1',
        ])->assertRedirect(route('panel.inicio'));

        $dueno = User::where('email', 'pedro@xela.test')->sole();
        $this->assertSame('ropa', Tienda::where('slug', 'textiles-xela')->sole()->rubro?->value, 'El tipo de tienda se pregunta al registrarse');
        $this->assertAuthenticatedAs($dueno, 'web');
        $this->assertTrue($dueno->esDueno());
        // Primero debe activar el doble factor.
        $this->get(route('panel.inicio'))->assertRedirect(route('panel.dos-factores.edit'));
    }

    public function test_el_registro_exige_elegir_el_tipo_de_tienda(): void
    {
        Plan::factory()->gratuito()->create(['slug' => config('plataforma.plan_registro')]);

        $this->post(route('registro.store'), [
            'nombre_tienda' => 'Textiles Xela',
            'slug' => 'textiles-xela',
            'nombre_dueno' => 'Pedro Ajú',
            'email_dueno' => 'pedro@xela.test',
            'password' => 'ClaveSegura-2026',
            'password_confirmation' => 'ClaveSegura-2026',
            'terminos' => '1',
        ])->assertSessionHasErrors('rubro');

        $this->assertFalse(Tienda::where('slug', 'textiles-xela')->exists());
    }
}
