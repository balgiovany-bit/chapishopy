<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\Comunicado;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Comunicados de la plataforma a todos los comercios: los publica el
 * superadministrador, aparecen en el panel de cada tienda mientras están
 * vigentes y se pueden retirar. El texto se imprime escapado.
 */
class ComunicadosTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function miembro(RolPlataforma $rol): AdministradorPlataforma
    {
        return AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol]);
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'titulo' => 'Mantenimiento programado',
            'cuerpo' => 'El domingo de 2:00 a 3:00 la plataforma estará en mantenimiento.',
            'tono' => 'mantenimiento',
            'visible_desde' => now()->subMinute()->format('Y-m-d\TH:i'),
            'visible_hasta' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ];
    }

    public function test_el_superadministrador_publica_y_todas_las_tiendas_lo_ven(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $otra = $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->miembro(RolPlataforma::Superadministrador), 'plataforma')
            ->post(route('plataforma.comunicados.store'), $this->datos())
            ->assertRedirect(route('plataforma.comunicados.index'))
            ->assertSessionHasNoErrors();

        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::ComunicadoPublicado)->exists());

        foreach ([$cafe, $otra] as $tienda) {
            $this->actingAs($this->duenoDe($tienda), 'web')->get(route('panel.inicio'))->assertOk()
                ->assertSee('Mantenimiento programado')
                ->assertSee('El domingo de 2:00 a 3:00');
        }
        $this->actingAs($this->crearEmpleado($cafe), 'web')->get(route('panel.inicio'))->assertOk()->assertSee('Mantenimiento programado');
    }

    public function test_solo_el_superadministrador_publica_o_retira(): void
    {
        $comunicado = Comunicado::factory()->create();

        foreach ([RolPlataforma::Soporte, RolPlataforma::Monitoreo] as $rol) {
            $this->actingAs($this->miembro($rol), 'plataforma');
            $this->get(route('plataforma.comunicados.index'))->assertForbidden();
            $this->post(route('plataforma.comunicados.store'), $this->datos())->assertForbidden();
            $this->patch(route('plataforma.comunicados.retirar', $comunicado))->assertForbidden();
        }

        $this->assertSame(1, Comunicado::count());
        $this->assertNull($comunicado->fresh()->retirado_at);
    }

    public function test_programados_vencidos_y_retirados_no_se_muestran(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        Comunicado::factory()->create(['titulo' => 'Aviso futuro', 'visible_desde' => now()->addDay()]);
        Comunicado::factory()->create(['titulo' => 'Aviso vencido', 'visible_desde' => now()->subDays(5), 'visible_hasta' => now()->subDay()]);
        $retirado = Comunicado::factory()->create(['titulo' => 'Aviso retirado']);
        Comunicado::factory()->create(['titulo' => 'Aviso vigente', 'visible_hasta' => null]);

        $this->actingAs($this->miembro(RolPlataforma::Superadministrador), 'plataforma')
            ->patch(route('plataforma.comunicados.retirar', $retirado))->assertSessionHasNoErrors();

        $this->actingAs($this->duenoDe($tienda), 'web')->get(route('panel.inicio'))->assertOk()
            ->assertSee('Aviso vigente')
            ->assertDontSee('Aviso futuro')
            ->assertDontSee('Aviso vencido')
            ->assertDontSee('Aviso retirado');
    }

    public function test_datos_invalidos_se_rechazan_y_el_texto_se_escapa(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->actingAs($this->miembro(RolPlataforma::Superadministrador), 'plataforma');

        $this->post(route('plataforma.comunicados.store'), $this->datos(['tono' => 'rojo']))->assertSessionHasErrors('tono');
        $this->post(route('plataforma.comunicados.store'), $this->datos(['visible_hasta' => now()->subDay()->format('Y-m-d\TH:i')]))->assertSessionHasErrors('visible_hasta');
        $this->post(route('plataforma.comunicados.store'), $this->datos(['cuerpo' => '<script>alert(1)</script>']))->assertSessionHasNoErrors();

        $html = $this->actingAs($this->duenoDe($tienda), 'web')->get(route('panel.inicio'))->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }
}
