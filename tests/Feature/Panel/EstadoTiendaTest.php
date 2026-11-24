<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoSuscripcion;
use App\Enums\EstadoTienda;
use App\Enums\RolUsuario;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * El panel según el estado de la suscripción (diseño v2, "Suscripciones y estados"):
 * prueba y activa completo; vencida completo con aviso; suspendida y cancelada
 * en solo lectura.
 */
class EstadoTiendaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private function duenoConSuscripcion(EstadoSuscripcion $estado, array $extra = []): User
    {
        $tienda = Tienda::factory()->create();
        Suscripcion::factory()->for($tienda)->for(Plan::factory())->create(['estado' => $estado] + $extra);

        return User::factory()->for($tienda)->dueno()->conDosFactores()->create();
    }

    private function cambiarNombre(User $dueno): TestResponse
    {
        return $this->actingAs($dueno)->from(route('panel.tienda.edit'))->put(route('panel.tienda.update'), [
            'nombre' => 'Nombre cambiado',
            'regimen_fiscal' => 'general',
        ]);
    }

    public function test_con_suscripcion_vencida_el_panel_opera_con_aviso(): void
    {
        $dueno = $this->duenoConSuscripcion(EstadoSuscripcion::Vencida, ['termina_at' => now()->subDays(2)]);

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()->assertSee('periodo de gracia');
        $this->cambiarNombre($dueno)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame('Nombre cambiado', $dueno->tienda->refresh()->nombre);
    }

    public static function estadosDeSoloLectura(): array
    {
        return [[EstadoSuscripcion::Suspendida], [EstadoSuscripcion::Cancelada]];
    }

    #[DataProvider('estadosDeSoloLectura')]
    public function test_suspendida_o_cancelada_deja_el_panel_en_solo_lectura(EstadoSuscripcion $estado): void
    {
        $dueno = $this->duenoConSuscripcion($estado);
        $nombreOriginal = $dueno->tienda->nombre;

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()->assertSee('solo lectura');
        $this->actingAs($dueno)->get(route('panel.tienda.edit'))->assertOk();
        $this->cambiarNombre($dueno)->assertRedirect(route('panel.tienda.edit'))->assertSessionHas('error');

        $this->assertSame($nombreOriginal, $dueno->tienda->refresh()->nombre);
    }

    public function test_una_tienda_suspendida_por_la_plataforma_queda_en_solo_lectura(): void
    {
        $dueno = $this->crearDueno();
        $dueno->tienda->forceFill(['estado' => EstadoTienda::Suspendida])->save();

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()->assertSee('solo lectura');
        $this->cambiarNombre($dueno)->assertSessionHas('error');
    }

    public function test_una_suscripcion_activa_ya_vencida_se_trata_como_vencida(): void
    {
        $dueno = $this->duenoConSuscripcion(EstadoSuscripcion::Activa, ['termina_at' => now()->subDay()]);

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertOk()->assertSee('periodo de gracia');
    }

    public function test_pasado_el_periodo_de_gracia_queda_en_solo_lectura(): void
    {
        $dueno = $this->duenoConSuscripcion(EstadoSuscripcion::Vencida, [
            'termina_at' => now()->subDays(config('plataforma.dias_gracia') + 1),
        ]);

        $this->cambiarNombre($dueno)->assertSessionHas('error');
    }

    public function test_en_solo_lectura_el_dueno_si_puede_cambiar_su_contrasena(): void
    {
        $dueno = $this->duenoConSuscripcion(EstadoSuscripcion::Suspendida);

        $this->actingAs($dueno)->put(route('panel.perfil.contrasena'), [
            'contrasena_actual' => UserFactory::CONTRASENA,
            'password' => 'NuevaClave-2026x',
            'password_confirmation' => 'NuevaClave-2026x',
        ])->assertSessionMissing('error')->assertRedirect(route('panel.perfil.edit'));
    }

    public function test_el_limite_de_empleados_del_plan_no_cuenta_al_dueno(): void
    {
        Notification::fake();
        $tienda = Tienda::factory()->create();
        Suscripcion::factory()->for($tienda)->for(Plan::factory()->state(['limite_empleados' => 1]))->create();
        $dueno = User::factory()->for($tienda)->dueno()->conDosFactores()->create();

        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'Ana', 'email' => 'ana@a.test', 'rol' => 'empleado'])
            ->assertRedirect(route('panel.usuarios.index'));
        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'Beto', 'email' => 'beto@a.test', 'rol' => 'empleado'])
            ->assertSessionHas('error');

        $this->assertSame(2, $tienda->usuarios()->count());
    }

    public function test_el_dueno_invita_a_un_empleado_de_su_propia_tienda(): void
    {
        Notification::fake();
        $dueno = $this->crearDueno();
        $otraTienda = $this->crearTienda();

        $this->actingAs($dueno)->post(route('panel.usuarios.store'), [
            'nombre' => 'Carla',
            'email' => 'CARLA@Tienda.test',
            'rol' => 'administrador',
            'tienda_id' => $otraTienda->id,
        ])->assertRedirect(route('panel.usuarios.index'));

        $carla = User::where('email', 'carla@tienda.test')->sole();
        $this->assertSame($dueno->tienda_id, $carla->tienda_id);
        $this->assertSame(RolUsuario::Administrador, $carla->rol);
        $this->assertSame($dueno->id, $carla->invitado_por);
        $this->assertNull($carla->invitacion_aceptada_at);
        Notification::assertSentTo($carla, EnlaceDefinirContrasena::class);
    }

    public function test_no_se_puede_crear_un_segundo_dueno(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'X', 'email' => 'x@a.test', 'rol' => 'dueno'])
            ->assertSessionHasErrors('rol');
    }
}
