<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EstadoSuscripcion;
use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\CobroSuscripcion;
use App\Models\GastoPlataforma;
use App\Models\Plan;
use App\Models\RegistroAuditoria;
use App\Models\Suscripcion;
use App\Models\Tienda;
use App\Servicios\Plataforma\Finanzas\ServicioFinanzas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Date;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Finanzas de la plataforma para la alta directiva (decisión del usuario,
 * 02/12/2026): lo que pagamos (gastos en Q o US$) contra lo que cobramos
 * (suscripciones), el ingreso proyectado, el balance mensual en quetzales y
 * el diagnóstico de una oferta antes de lanzarla. Solo el superadministrador.
 */
class FinanzasTest extends TestCase
{
    use CreaEscenarios, RefreshDatabase;

    private Plan $emprendedor;

    protected function setUp(): void
    {
        parent::setUp();
        Date::setTestNow('2026-12-15 12:00:00');
        $this->emprendedor = Plan::factory()->create(['nombre' => 'Emprendedor', 'precio_mensual' => '150.00']);
    }

    private function tiendaCon(Plan $plan, EstadoSuscripcion $estado = EstadoSuscripcion::Activa, array $atributos = []): Tienda
    {
        $tienda = Tienda::factory()->create($atributos);
        Suscripcion::factory()->for($tienda)->for($plan)->create([
            'estado' => $estado, 'inicia_at' => now()->subMonth(), 'termina_at' => now()->addMonth(),
            'prueba_hasta' => $estado === EstadoSuscripcion::Prueba ? now()->addDays(10) : null,
        ]);

        return $tienda;
    }

    private function super(): AdministradorPlataforma
    {
        return $this->crearAdministrador();
    }

    private function gasto(array $datos = [])
    {
        return $this->actingAs($this->super(), 'plataforma')->post(route('plataforma.finanzas.gastos.store'), $datos + [
            'concepto' => 'Máquina virtual de producción',
            'categoria' => 'infraestructura',
            'proveedor' => 'Proveedor de nube',
            'monto' => '20.00',
            'moneda' => 'USD',
            'tipo_cambio' => '7.75',
            'periodicidad' => 'mensual',
            'vigente_desde' => '2026-10-01',
        ]);
    }

    public function test_solo_el_superadministrador_entra_a_finanzas(): void
    {
        foreach ([RolPlataforma::Soporte, RolPlataforma::Monitoreo] as $rol) {
            $miembro = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol]);
            $this->actingAs($miembro, 'plataforma')->get(route('plataforma.finanzas.index'))->assertForbidden();
            $this->actingAs($miembro, 'plataforma')->get(route('plataforma.inicio'))->assertDontSee(route('plataforma.finanzas.index'));
        }

        $this->actingAs($this->super(), 'plataforma')->get(route('plataforma.finanzas.index'))->assertOk()->assertSee('Balance del mes');
    }

    public function test_los_gastos_en_dolares_se_convierten_y_cada_periodicidad_pesa_lo_suyo_en_el_mes(): void
    {
        $this->gasto()->assertRedirect()->assertSessionHasNoErrors();
        $this->gasto(['concepto' => 'Dominio', 'monto' => '1200.00', 'moneda' => 'GTQ', 'tipo_cambio' => null, 'periodicidad' => 'anual']);
        $this->gasto(['concepto' => 'Logo', 'monto' => '500.00', 'moneda' => 'GTQ', 'tipo_cambio' => null, 'periodicidad' => 'unica', 'vigente_desde' => '2026-12-03']);
        $this->gasto(['concepto' => 'Logo viejo', 'monto' => '900.00', 'moneda' => 'GTQ', 'tipo_cambio' => null, 'periodicidad' => 'unica', 'vigente_desde' => '2026-11-03']);

        $diciembre = app(ServicioFinanzas::class)->resumenMes(now());

        // US$20 × 7.75 = Q155.00; Q1,200 al año = Q100.00 al mes; Q500 único de este mes. El de noviembre no cuenta.
        $this->assertSame('755.00', $diciembre['gastos']);
        $this->assertSame('-755.00', $diciembre['balance']);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::GastoRegistrado)->exists());
    }

    public function test_un_gasto_en_dolares_exige_tipo_de_cambio(): void
    {
        $this->gasto(['tipo_cambio' => null])->assertSessionHasErrors('tipo_cambio');
        $this->assertSame(0, GastoPlataforma::count());
    }

    public function test_los_cobros_suman_al_mes_y_el_anulado_deja_de_contar(): void
    {
        $tienda = $this->tiendaCon($this->emprendedor);
        $super = $this->super();

        $this->actingAs($super, 'plataforma')->post(route('plataforma.finanzas.cobros.store'), [
            'tienda_id' => $tienda->id, 'monto' => '150.00', 'cobrado_el' => '2026-12-02',
            'periodo_desde' => '2026-12-01', 'periodo_hasta' => '2026-12-31', 'metodo' => 'transferencia', 'referencia' => 'BI-55821',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cobro = CobroSuscripcion::sole();
        $this->assertSame($this->emprendedor->id, $cobro->plan_id, 'El plan sale de la suscripción vigente, no del formulario.');
        $this->assertSame('150.00', app(ServicioFinanzas::class)->resumenMes(now())['cobrado']);

        $this->patch(route('plataforma.finanzas.cobros.anular', $cobro), ['motivo' => 'Se registró dos veces por error.'])->assertRedirect();

        $this->assertNotNull($cobro->refresh()->anulado_at);
        $this->assertSame('0.00', app(ServicioFinanzas::class)->resumenMes(now())['cobrado']);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::CobroAnulado)->exists());
    }

    public function test_el_ingreso_proyectado_cuenta_solo_suscripciones_de_pago_activas_y_no_las_de_demostracion(): void
    {
        $gratis = Plan::factory()->create(['precio_mensual' => '0.00']);
        $this->tiendaCon($this->emprendedor);
        $this->tiendaCon($this->emprendedor);
        $this->tiendaCon($this->emprendedor, EstadoSuscripcion::Prueba);
        $this->tiendaCon($gratis);
        $this->tiendaCon($this->emprendedor, atributos: ['slug' => 'moda-la-ceiba']);

        $proyeccion = app(ServicioFinanzas::class)->proyeccion();

        $this->assertSame('300.00', $proyeccion['ingreso_mensual']);
        $this->assertSame(2, $proyeccion['tiendas_pagando']);
        $this->assertSame(1, $proyeccion['tiendas_en_prueba']);
    }

    public function test_el_diagnostico_dice_si_conviene_una_oferta(): void
    {
        foreach (range(1, 4) as $i) {
            $this->tiendaCon($this->emprendedor);
        }
        $this->gasto(['monto' => '400.00', 'moneda' => 'GTQ', 'tipo_cambio' => null]);
        $finanzas = app(ServicioFinanzas::class);

        // Solo para tiendas nuevas: no toca lo que ya entra (Q600 − Q400 = Q200 de margen).
        $nuevas = $finanzas->simular($this->emprendedor, ['descuento' => '50', 'meses' => 3, 'alcance' => 'nuevas']);
        $this->assertSame('75.00', $nuevas['precio_nuevo']);
        $this->assertSame('0.00', $nuevas['perdida_mensual']);
        $this->assertSame('conviene', $nuevas['veredicto']);

        // A todas, con 50 %: se dejan de cobrar Q300 al mes y el margen queda en −Q100. Hacen falta 2 tiendas nuevas a Q75 para no perder.
        $todas = $finanzas->simular($this->emprendedor, ['descuento' => '50', 'meses' => 3, 'alcance' => 'todas']);
        $this->assertSame('300.00', $todas['perdida_mensual']);
        $this->assertSame('900.00', $todas['perdida_total']);
        $this->assertSame('-100.00', $todas['margen_con_oferta']);
        $this->assertSame(2, $todas['tiendas_para_equilibrio']);
        $this->assertSame(4, $todas['tiendas_para_recuperar']);
        $this->assertSame('condicionado', $todas['veredicto']);

        // A todas, con 90 %: haría falta más del doble de las que hoy pagan ese plan.
        $this->assertSame('no_conviene', $finanzas->simular($this->emprendedor, ['descuento' => '90', 'meses' => 3, 'alcance' => 'todas'])['veredicto']);

        $this->actingAs($this->super(), 'plataforma')
            ->get(route('plataforma.finanzas.simulador', ['plan_id' => $this->emprendedor->id, 'descuento' => '50', 'meses' => 3, 'alcance' => 'todas']))
            ->assertOk()->assertSee('Conviene solo si llegan 2 tiendas nuevas');
    }

    public function test_una_oferta_que_no_rebaja_nada_se_explica_y_no_se_diagnostica(): void
    {
        $this->actingAs($this->super(), 'plataforma')
            ->get(route('plataforma.finanzas.simulador', ['plan_id' => $this->emprendedor->id, 'precio' => '150.00', 'meses' => 2, 'alcance' => 'nuevas']))
            ->assertOk()->assertSee('debe ser menor que el precio actual')->assertDontSee('Diagnóstico</p>', false);

        $this->get(route('plataforma.finanzas.simulador', ['plan_id' => $this->emprendedor->id, 'precio' => '100', 'descuento' => '10', 'meses' => 2, 'alcance' => 'nuevas']))
            ->assertSessionHasErrors('descuento');
    }

    public function test_editar_un_gasto_queda_en_la_bitacora_y_en_quetzales_ignora_el_tipo_de_cambio(): void
    {
        $this->gasto();
        $gasto = GastoPlataforma::sole();

        $this->put(route('plataforma.finanzas.gastos.update', $gasto), [
            'concepto' => 'Servidor', 'categoria' => 'infraestructura', 'monto' => '160.00', 'moneda' => 'GTQ',
            'tipo_cambio' => '7.75', 'periodicidad' => 'mensual', 'vigente_desde' => '2026-10-01',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('1.0000', (string) $gasto->refresh()->tipo_cambio);
        $this->assertSame('160.00', app(ServicioFinanzas::class)->resumenMes(now())['gastos']);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::GastoActualizado)->exists());
    }

    public function test_el_reporte_mensual_sale_en_pdf(): void
    {
        $this->gasto();

        $respuesta = $this->actingAs($this->super(), 'plataforma')->get(route('plataforma.finanzas.reporte', ['mes' => '2026-12']));

        $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $respuesta->getContent());
    }

    public function test_un_gasto_se_retira_sin_borrarse(): void
    {
        $this->gasto();
        $gasto = GastoPlataforma::sole();

        // La lista lo muestra, pero el formulario de alta no hereda sus datos.
        $this->get(route('plataforma.finanzas.gastos.index'))->assertOk()
            ->assertSee('Máquina virtual de producción')->assertDontSee('value="Máquina virtual de producción"', false);

        $this->delete(route('plataforma.finanzas.gastos.destroy', $gasto))->assertRedirect();

        $this->assertSoftDeleted($gasto);
        $this->assertSame('0.00', app(ServicioFinanzas::class)->resumenMes(now())['gastos']);
    }
}
