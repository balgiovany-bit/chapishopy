<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Models\User;
use App\Notifications\EnlaceDefinirContrasena;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class EstadoTiendaTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_una_tienda_suspendida_no_opera_el_panel(): void
    {
        $dueno = $this->crearDueno();
        $dueno->tienda->forceFill(['estado' => EstadoTienda::Suspendida])->save();

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertForbidden()->assertSee('está suspendida');
    }

    public function test_una_suscripcion_vencida_bloquea_el_panel(): void
    {
        $tienda = Tienda::factory()->create();
        Suscripcion::factory()->for($tienda)->for(Plan::factory())->vencida()->create();
        $dueno = User::factory()->for($tienda)->dueno()->conDosFactores()->create();

        $this->actingAs($dueno)->get(route('panel.inicio'))->assertForbidden()->assertSee('no está vigente');
    }

    public function test_el_limite_de_usuarios_del_plan_se_respeta(): void
    {
        Notification::fake();
        $tienda = Tienda::factory()->create();
        Suscripcion::factory()->for($tienda)->for(Plan::factory()->state(['limite_usuarios' => 2]))->create();
        $dueno = User::factory()->for($tienda)->dueno()->conDosFactores()->create();

        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'Ana', 'email' => 'ana@a.test', 'rol' => 'EMPLEADO'])
            ->assertRedirect(route('panel.usuarios.index'));
        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'Beto', 'email' => 'beto@a.test', 'rol' => 'EMPLEADO'])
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
            'rol' => 'EMPLEADO',
            'tienda_id' => $otraTienda->id,
        ])->assertRedirect(route('panel.usuarios.index'));

        $carla = User::where('email', 'carla@tienda.test')->sole();
        $this->assertSame($dueno->tienda_id, $carla->tienda_id);
        $this->assertFalse($carla->esDueno());
        Notification::assertSentTo($carla, EnlaceDefinirContrasena::class);
    }

    public function test_no_se_puede_crear_un_segundo_dueno(): void
    {
        $dueno = $this->crearDueno();

        $this->actingAs($dueno)->post(route('panel.usuarios.store'), ['nombre' => 'X', 'email' => 'x@a.test', 'rol' => 'DUENO'])
            ->assertSessionHasErrors('rol');
    }
}
