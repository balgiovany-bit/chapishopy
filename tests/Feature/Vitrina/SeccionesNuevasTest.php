<?php

namespace Tests\Feature\Vitrina;

use App\Enums\FuncionPlan;
use App\Models\Tienda;
use App\Servicios\Vitrina\Bloques\EsquemaBloques;
use App\Servicios\Vitrina\Bloques\PaginaInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Secciones nuevas del editor (03/12/2026, pedido del usuario: «secciones
 * nuevas» para que las páginas no se vean básicas): cifras, pasos y banda de
 * llamada a la acción. Son avanzadas, como las demás que no son de catálogo.
 */
class SeccionesNuevasTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function guardar(Tienda $tienda, array $bloques)
    {
        return $this->actingAs($this->duenoDe($tienda), 'web')
            ->putJson(route('panel.editor.update'), ['bloques' => json_encode($bloques)]);
    }

    private function portada(string $slug)
    {
        return $this->get(route('vitrina.portada', ['tienda' => $slug]))->assertOk();
    }

    public function test_las_tres_existen_y_son_avanzadas(): void
    {
        foreach (['cifras', 'pasos', 'llamada'] as $tipo) {
            $this->assertTrue(EsquemaBloques::existe($tipo), $tipo);
            $this->assertTrue(EsquemaBloques::tipo($tipo)['avanzado'], $tipo);
        }

        $pagina = PaginaInicio::desdeArreglo([['tipo' => 'cifras'], ['tipo' => 'pasos'], ['tipo' => 'llamada'], ['tipo' => 'texto']], 7);
        $this->assertSame(['texto'], array_map(fn ($b) => $b->tipo, $pagina->limitadaA([])->bloques));
        $this->assertCount(4, $pagina->limitadaA(FuncionPlan::cases())->bloques);
    }

    public function test_se_guardan_y_se_ven_solo_en_su_tienda(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);
        $this->crearTiendaPublica(['slug' => 'beta']);

        $this->guardar($alfa, [
            ['tipo' => 'cifras', 'ajustes' => ['titulo' => 'Nuestros números', 'elementos' => [
                ['numero' => '+2,500', 'texto' => 'Clientes felices'],
                ['numero' => '15 años', 'texto' => 'De experiencia'],
            ]]],
            ['tipo' => 'pasos', 'ajustes' => ['titulo' => 'Así de fácil', 'elementos' => [
                ['icono' => 'bolsa', 'titulo' => 'Elija su producto', 'texto' => 'Agréguelo al carrito.'],
                ['icono' => 'tarjeta', 'titulo' => 'Pague seguro', 'texto' => ''],
                ['icono' => 'camion', 'titulo' => 'Reciba en casa', 'texto' => 'En 48 horas.'],
            ]]],
            ['tipo' => 'llamada', 'ajustes' => ['titulo' => 'Únase al club', 'texto' => 'Descuentos cada mes.', 'boton_texto' => 'Ver catálogo', 'boton_enlace' => 'catalogo']],
        ])->assertOk();

        $this->portada('alfa')
            ->assertSee('data-tipo="cifras"', false)->assertSee('+2,500')->assertSee('Clientes felices')
            ->assertSee('data-tipo="pasos"', false)->assertSee('Así de fácil')->assertSee('Reciba en casa')
            ->assertSee('data-tipo="llamada"', false)->assertSee('Únase al club')->assertSee('Ver catálogo');

        $this->portada('beta')->assertDontSee('+2,500')->assertDontSee('Únase al club');
    }

    public function test_los_textos_se_escapan_y_los_estilos_salen_de_la_lista(): void
    {
        $alfa = $this->crearTiendaPublica(['slug' => 'alfa']);

        $this->guardar($alfa, [
            ['tipo' => 'cifras', 'ajustes' => ['estilo' => 'x" onclick="y', 'elementos' => [['numero' => '<b>9</b>', 'texto' => '<script>alert(1)</script>']]]],
            ['tipo' => 'llamada', 'ajustes' => ['estilo' => 'raro', 'titulo' => '<img src=x>']],
        ])->assertOk();

        $this->portada('alfa')
            ->assertDontSee('<script>alert(1)', false)->assertDontSee('<img src=x>', false)->assertDontSee('onclick="y', false)
            ->assertSee('&lt;b&gt;9&lt;/b&gt;', false);
    }
}
