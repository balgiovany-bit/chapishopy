<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoTienda;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Hueco 7 del flujo: una tienda que se queda en borrador para siempre. El
 * comando la encuentra (borrador, sin pedidos y sin cambios en la tienda ni
 * en sus productos en N días) pero no la toca: retirar sigue siendo una
 * decisión de la plataforma, que la suspende con motivo y luego la retira.
 */
class BorradoresInactivosTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function envejecer(Tienda $tienda, int $dias): void
    {
        Tienda::whereKey($tienda->id)->update(['created_at' => now()->subDays($dias), 'updated_at' => now()->subDays($dias)]);
    }

    public function test_lista_solo_los_borradores_sin_actividad_y_no_toca_nada(): void
    {
        $abandonada = $this->crearTiendaPublica(['slug' => 'huerto-atitlan', 'estado' => EstadoTienda::Borrador]);
        $reciente = $this->crearTiendaPublica(['slug' => 'recien-creada', 'estado' => EstadoTienda::Borrador]);
        $conProducto = $this->crearTiendaPublica(['slug' => 'armando-catalogo', 'estado' => EstadoTienda::Borrador]);
        $publicada = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearProductoSimple($conProducto, 'Café de altura', '85.00', 5);
        foreach ([$abandonada, $conProducto, $publicada] as $tienda) {
            $this->envejecer($tienda, 120);
        }
        $this->envejecer($reciente, 5);

        $this->artisan('tiendas:retirar', ['--borradores-inactivos' => 90])
            ->expectsOutputToContain('huerto-atitlan')
            ->doesntExpectOutputToContain('recien-creada')
            ->doesntExpectOutputToContain('armando-catalogo')
            ->doesntExpectOutputToContain('cafe-antigua')
            ->expectsOutputToContain('suspéndalas')
            ->assertSuccessful();

        $this->assertSame(4, Tienda::count());
        $this->assertSame(EstadoTienda::Borrador, $abandonada->refresh()->estado);
    }

    public function test_no_se_combina_con_confirmar(): void
    {
        $abandonada = $this->crearTiendaPublica(['slug' => 'huerto-atitlan', 'estado' => EstadoTienda::Borrador]);
        $this->envejecer($abandonada, 120);

        $this->artisan('tiendas:retirar', ['--borradores-inactivos' => 90, '--confirmar' => true, '--motivo' => 'Abandonada'])
            ->assertFailed();

        $this->assertSame(1, Tienda::count());
    }

    public function test_los_dias_deben_ser_un_numero_razonable(): void
    {
        $this->artisan('tiendas:retirar', ['--borradores-inactivos' => 'abc'])->assertFailed();
        $this->artisan('tiendas:retirar', ['--borradores-inactivos' => 3])->assertFailed();
    }
}
