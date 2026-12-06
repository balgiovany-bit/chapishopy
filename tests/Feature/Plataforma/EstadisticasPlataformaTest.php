<?php

namespace Tests\Feature\Plataforma;

use App\Enums\PeriodoEstadisticas;
use App\Enums\RegimenFiscal;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\Tienda;
use App\Servicios\Plataforma\ServicioEstadisticasPlataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Estadísticas para el superadministrador (el usuario, 03/12/2026: «también
 * para el superadministrador esas estadísticas»). Como pide el diseño, solo
 * agregados de todas las tiendas, recorridas dentro de su ámbito: ni filas ni
 * nombres de un comercio. El detalle de una tienda se ve entrando como soporte.
 */
class EstadisticasPlataformaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $alfa;

    private Tienda $beta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->alfa = $this->crearTiendaFacturable('alfa');
        $this->beta = $this->crearTiendaFacturable('beta', RegimenFiscal::PequenoContribuyente, ['nit' => $this->nitValido('7654321')]);
    }

    public function test_suma_todas_las_tiendas(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);   // 205
        $this->pedidoPagado($this->beta, '100.00', 1);  // 135

        $datos = app(ServicioEstadisticasPlataforma::class)->para(PeriodoEstadisticas::TreintaDias);

        $this->assertSame('340.00', $datos['ventas']['total']);
        $this->assertSame(2, $datos['ventas']['pedidos']);
        $this->assertSame('170.00', $datos['ventas']['ticket']);
        $this->assertSame(3, $datos['ventas']['unidades']);
        $this->assertSame(2, $datos['tiendas']['conVentas']);
        $this->assertSame(2, $datos['tiendas']['revisadas']);
        $this->assertSame('340.00', $datos['serie'][29]['monto']);
        $this->assertSame(2, $datos['contabilidad']['facturas']['cantidad']);
        $this->assertArrayNotHasKey('productos', $datos, 'Sin nombres de productos de un comercio');
    }

    public function test_las_tiendas_de_ejemplo_se_suman_solo_si_se_pide(): void
    {
        $ejemplo = $this->crearTiendaFacturable('armeria-el-quetzal', atributos: ['nit' => $this->nitValido('1111111')]);
        $this->pedidoPagado($ejemplo, '100.00', 1);
        $this->pedidoPagado($this->alfa, '85.00', 2);

        $servicio = app(ServicioEstadisticasPlataforma::class);
        $this->assertSame('205.00', $servicio->para(PeriodoEstadisticas::TreintaDias)['ventas']['total']);
        $this->assertSame('340.00', $servicio->para(PeriodoEstadisticas::TreintaDias, conEjemplo: true)['ventas']['total']);
    }

    public function test_el_superadministrador_ve_la_pagina_sin_datos_de_un_comercio(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);

        $this->actingAs($this->crearAdministrador(), 'plataforma')->get(route('plataforma.estadisticas'))
            ->assertOk()
            ->assertSee('Q205.00')
            ->assertDontSee('Café de altura')
            ->assertDontSee('Tienda alfa');

        $this->actingAs($this->crearAdministrador(), 'plataforma')->get(route('plataforma.inicio'))
            ->assertSee(route('plataforma.estadisticas'), false);
    }

    /**
     * La segunda visita lee de la caché. Las fechas del periodo guardadas como
     * CarbonImmutable no están en cache.serializable_classes y volvían como
     * objeto incompleto: la página daba error 500 desde la segunda visita.
     */
    public function test_la_segunda_visita_sale_de_la_cache_sin_error(): void
    {
        $this->pedidoPagado($this->alfa, '85.00', 2);
        $administrador = $this->crearAdministrador();

        foreach ([1, 2] as $visita) {
            $this->actingAs($administrador, 'plataforma')->get(route('plataforma.estadisticas'))
                ->assertOk()
                ->assertSee('Q205.00');
        }

        $datos = app(ServicioEstadisticasPlataforma::class)->para(PeriodoEstadisticas::TreintaDias);
        $this->assertSame(PeriodoEstadisticas::TreintaDias, $datos['periodo']);
        $this->assertSame((string) config('app.zona_horaria_visual'), $datos['desde']->getTimezone()->getName());
    }

    public function test_soporte_y_monitoreo_no_entran(): void
    {
        foreach ([RolPlataforma::Soporte, RolPlataforma::Monitoreo] as $rol) {
            $miembro = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol]);
            $this->actingAs($miembro, 'plataforma')->get(route('plataforma.estadisticas'))->assertForbidden();
            $this->actingAs($miembro, 'plataforma')->get(route('plataforma.inicio'))->assertDontSee(route('plataforma.estadisticas'), false);
        }
    }

    public function test_un_comerciante_no_entra(): void
    {
        $this->actingAs($this->duenoDe($this->alfa), 'web')->get(route('plataforma.estadisticas'))
            ->assertRedirect(route('plataforma.ingresar'));
    }

    public function test_un_periodo_inventado_se_rechaza(): void
    {
        $this->actingAs($this->crearAdministrador(), 'plataforma')
            ->get(route('plataforma.estadisticas', ['periodo' => 'siempre']))
            ->assertSessionHasErrors('periodo');
    }
}
