<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Mail\AvisoSuscripcion;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Alertas de suscripción al dueño: 7 días antes, 1 día antes, al vencer (gracia)
 * y al suspenderse. Cada una sale una sola vez por suscripción, aunque la
 * tarea corra muchas veces; una suscripción nueva empieza de cero.
 */
class AvisosSuscripcionTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        config(['plataforma.dias_gracia' => 7]);
    }

    private function conVencimiento(Tienda $tienda, \DateTimeInterface $fin, EstadoSuscripcion $estado = EstadoSuscripcion::Activa): Suscripcion
    {
        $suscripcion = $tienda->suscripcionVigente()->firstOrFail();
        $suscripcion->forceFill(['estado' => $estado, 'termina_at' => $fin, 'prueba_hasta' => null, 'aviso_enviado' => null])->save();

        return $suscripcion;
    }

    private function avisos(): array
    {
        $enviados = [];
        Mail::assertSent(AvisoSuscripcion::class, function (AvisoSuscripcion $correo) use (&$enviados) {
            $enviados[] = [$correo->to[0]['address'], $correo->aviso->value];

            return true;
        });

        return $enviados;
    }

    public function test_cada_aviso_sale_al_dueno_una_sola_vez(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $suscripcion = $this->conVencimiento($cafe, now()->addDays(5));
        $this->conVencimiento($otra, now()->addDays(40));

        $this->artisan('suscripciones:avisar')->assertSuccessful();
        $this->artisan('suscripciones:avisar')->assertSuccessful();

        $this->assertSame([[$this->duenoDe($cafe)->email, '7_dias']], $this->avisos());
        $this->assertSame('7_dias', $suscripcion->fresh()->aviso_enviado);
    }

    public function test_los_avisos_avanzan_con_el_tiempo_sin_repetirse(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $suscripcion = $this->conVencimiento($tienda, now()->addDays(5));
        $this->artisan('suscripciones:avisar');

        $suscripcion->forceFill(['termina_at' => now()->addHours(10)])->save();
        $this->artisan('suscripciones:avisar');

        $suscripcion->forceFill(['termina_at' => now()->subDays(2)])->save();
        $this->artisan('suscripciones:avisar');

        $suscripcion->forceFill(['termina_at' => now()->subDays(9)])->save();
        $this->artisan('suscripciones:avisar');
        $this->artisan('suscripciones:avisar');

        $this->assertSame(['7_dias', '1_dia', 'vencida', 'suspendida'], array_column($this->avisos(), 1));
    }

    public function test_si_ya_paso_un_aviso_no_se_mandan_los_anteriores(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->conVencimiento($tienda, now()->subDays(1));

        $this->artisan('suscripciones:avisar');

        $this->assertSame(['vencida'], array_column($this->avisos(), 1));
    }

    public function test_un_plan_sin_vencimiento_no_recibe_avisos(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $tienda->suscripcionVigente()->firstOrFail()->forceFill(['termina_at' => null, 'prueba_hasta' => null])->save();
        Suscripcion::where('tienda_id', '!=', $tienda->id)->update(['termina_at' => null, 'prueba_hasta' => null]);

        $this->artisan('suscripciones:avisar')->assertSuccessful();

        Mail::assertNotSent(AvisoSuscripcion::class);
    }

    public function test_una_suscripcion_nueva_vuelve_a_avisar(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->conVencimiento($tienda, now()->addDays(5));
        $this->artisan('suscripciones:avisar');

        Suscripcion::factory()->for($tienda)->for(Plan::factory())->create([
            'estado' => EstadoSuscripcion::Activa, 'inicia_at' => now(), 'termina_at' => now()->addDays(3), 'prueba_hasta' => null,
        ]);
        $this->artisan('suscripciones:avisar');

        $this->assertSame(['7_dias', '7_dias'], array_column($this->avisos(), 1));
    }

    public function test_el_panel_avisa_cuando_falta_poco(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->conVencimiento($tienda, now()->addDays(3)->setTime(12, 0));

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.inicio'))->assertOk()->assertSee('Su plan vence pronto');
    }
}
