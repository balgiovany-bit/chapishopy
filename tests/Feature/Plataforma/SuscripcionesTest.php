<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Enums\EventoAuditoria;
use App\Models\Plan;
use App\Models\RegistroAuditoria;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

class SuscripcionesTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    public function test_la_plataforma_cambia_plan_y_estado_dejando_historial(): void
    {
        $admin = $this->crearAdministrador();
        $tienda = $this->crearTienda();
        $anterior = $tienda->suscripcionVigente;
        $nuevoPlan = Plan::factory()->create(['precio_mensual' => '449.00']);

        $this->actingAs($admin, 'plataforma')
            ->post(route('plataforma.tiendas.suscripcion', $tienda), [
                'plan_id' => $nuevoPlan->id,
                'estado' => 'activa',
                'motivo' => 'Pago de diciembre confirmado',
            ])
            ->assertRedirect(route('plataforma.tiendas.show', $tienda));

        $vigente = $tienda->refresh()->suscripcionVigente;
        $this->assertSame($nuevoPlan->id, $vigente->plan_id);
        $this->assertSame(EstadoSuscripcion::Activa, $vigente->estado);
        $this->assertSame('Pago de diciembre confirmado', $vigente->motivo);
        $this->assertSame(2, $tienda->suscripciones()->count());
        $this->assertFalse($anterior->refresh()->termina_at->isFuture());
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::SuscripcionCambiada)->where('tienda_id', $tienda->id)->exists());
    }

    public function test_cambiar_suscripcion_exige_motivo(): void
    {
        $tienda = $this->crearTienda();

        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->post(route('plataforma.tiendas.suscripcion', $tienda), ['plan_id' => Plan::first()->id, 'estado' => 'suspendida'])
            ->assertSessionHasErrors('motivo', errorBag: 'suscripcion');

        $this->assertSame(1, $tienda->suscripciones()->count());
    }

    public function test_la_tarea_programada_vence_y_suspende_por_fecha(): void
    {
        $plan = Plan::factory()->create();
        $alDia = Tienda::factory()->create();
        Suscripcion::factory()->for($alDia)->for($plan)->create(['termina_at' => now()->addDays(10)]);
        $recienVencida = Tienda::factory()->create();
        Suscripcion::factory()->for($recienVencida)->for($plan)->create(['termina_at' => now()->subDay()]);
        $sinGracia = Tienda::factory()->create();
        Suscripcion::factory()->for($sinGracia)->for($plan)->create(['termina_at' => now()->subDays(config('plataforma.dias_gracia') + 2)]);

        $this->artisan('suscripciones:actualizar-estados')->assertSuccessful();
        $this->artisan('suscripciones:actualizar-estados')->expectsOutputToContain('actualizadas: 0')->assertSuccessful();

        $this->assertSame(EstadoSuscripcion::Activa, $alDia->suscripcionVigente()->first()->estado);
        $this->assertSame(EstadoSuscripcion::Vencida, $recienVencida->suscripcionVigente()->first()->estado);
        $this->assertSame(EstadoSuscripcion::Suspendida, $sinGracia->suscripcionVigente()->first()->estado);
        $this->assertSame('sistema', RegistroAuditoria::where('evento', EventoAuditoria::SuscripcionCambiada)->first()->actor_tipo);
    }
}
