<?php

namespace Tests\Feature\Plataforma;

use App\Enums\EventoAuditoria;
use App\Enums\FuncionPlan;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\Plan;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use App\Models\TiendaApariencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Planes editables desde la plataforma y funciones de personalización por
 * plan. La vitrina aplica solo lo que el plan vigente permite: si la tienda
 * baja de plan, lo guardado no se borra, simplemente deja de mostrarse.
 */
class PlanesPlataformaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    private function super(): AdministradorPlataforma
    {
        return AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Superadministrador]);
    }

    private function datosPlan(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Emprendedor',
            'descripcion' => 'Para comercios que ya venden.',
            'precio_mensual' => '159.00',
            'limite_productos' => '350',
            'limite_variantes_producto' => '',
            'limite_imagenes_producto' => '8',
            'limite_empleados' => '4',
            'comision_porcentaje' => '2.50',
            'orden' => '2',
            'activo' => '1',
            'funciones' => [FuncionPlan::TipografiasExtra->value, FuncionPlan::RedesYWhatsApp->value],
        ];
    }

    private function planDe(Tienda $tienda): Plan
    {
        return $tienda->suscripcionVigente()->firstOrFail()->plan;
    }

    public function test_el_superadministrador_edita_precio_limites_y_funciones(): void
    {
        $plan = Plan::factory()->create(['slug' => 'emprendedor']);

        $this->actingAs($this->super(), 'plataforma')
            ->put(route('plataforma.planes.update', $plan), $this->datosPlan())
            ->assertRedirect(route('plataforma.planes.index'))
            ->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame('159.00', $plan->precio_mensual);
        $this->assertSame(350, $plan->limite_productos);
        $this->assertNull($plan->limite_variantes_producto, 'Vacío significa sin límite.');
        $this->assertSame('2.50', $plan->comision_porcentaje);
        $this->assertSame([FuncionPlan::TipografiasExtra->value, FuncionPlan::RedesYWhatsApp->value], $plan->funciones);
        $this->assertSame('emprendedor', $plan->slug, 'El código del plan no se edita.');
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::PlanActualizado)->where('recurso_id', $plan->id)->exists());
    }

    public function test_el_superadministrador_crea_un_plan_nuevo(): void
    {
        $this->actingAs($this->super(), 'plataforma')
            ->post(route('plataforma.planes.store'), $this->datosPlan(['slug' => 'Mayorista', 'nombre' => 'Mayorista', 'precio_mensual' => '899.00']))
            ->assertRedirect(route('plataforma.planes.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('899.00', Plan::where('slug', 'mayorista')->sole()->precio_mensual);

        $this->post(route('plataforma.planes.store'), $this->datosPlan(['slug' => 'mayorista']))->assertSessionHasErrors('slug');
    }

    public function test_valores_invalidos_se_rechazan(): void
    {
        $plan = Plan::factory()->create();
        $this->actingAs($this->super(), 'plataforma');

        foreach (['abc', '-1', '10.999', '1e3', '99999999999.00'] as $precio) {
            $this->put(route('plataforma.planes.update', $plan), $this->datosPlan(['precio_mensual' => $precio]))->assertSessionHasErrors('precio_mensual');
        }
        $this->put(route('plataforma.planes.update', $plan), $this->datosPlan(['comision_porcentaje' => '150']))->assertSessionHasErrors('comision_porcentaje');
        $this->put(route('plataforma.planes.update', $plan), $this->datosPlan(['limite_productos' => '-5']))->assertSessionHasErrors('limite_productos');
        $this->put(route('plataforma.planes.update', $plan), $this->datosPlan(['funciones' => ['todo_gratis']]))->assertSessionHasErrors('funciones.0');

        $this->assertSame('199.00', $plan->fresh()->precio_mensual);
    }

    public function test_soporte_y_monitoreo_ven_los_planes_pero_no_los_editan(): void
    {
        $plan = Plan::factory()->create();

        foreach ([RolPlataforma::Soporte, RolPlataforma::Monitoreo] as $rol) {
            $this->actingAs(AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => $rol]), 'plataforma');
            $this->get(route('plataforma.planes.index'))->assertOk()->assertDontSee(route('plataforma.planes.edit', $plan), false);
            $this->get(route('plataforma.planes.edit', $plan))->assertForbidden();
            $this->put(route('plataforma.planes.update', $plan), $this->datosPlan())->assertForbidden();
        }

        $this->assertSame('199.00', $plan->fresh()->precio_mensual);
    }

    public function test_la_vitrina_aplica_solo_las_funciones_del_plan(): void
    {
        $basica = $this->crearTiendaPublica(['slug' => 'basica']);
        $completa = $this->crearTiendaPublica(['slug' => 'completa']);
        $this->planDe($basica)->forceFill(['funciones' => []])->save();
        $this->planDe($completa)->forceFill(['funciones' => FuncionPlan::valores()])->save();

        $vitrina = [
            'tipografia' => 'elegante',
            'redes' => ['instagram' => 'https://instagram.com/mi.tienda'],
            'whatsapp_flotante' => '1',
            'secciones' => ['novedades' => ['visible' => '1', 'orden' => '1']],
        ];
        foreach ([$basica, $completa] as $tienda) {
            $this->actingAs($this->duenoDe($tienda))->put(route('panel.apariencia.update'), [
                'color_primario' => '#17644E', 'color_secundario' => '#FBB324', 'plantilla' => 'clasica',
                'mostrar_marca_plataforma' => '0', 'vitrina' => $vitrina,
            ])->assertSessionHasNoErrors();
            $tienda->forceFill(['telefono' => '5555-1234'])->save();
        }

        $this->get(route('vitrina.portada', ['tienda' => 'basica']))->assertOk()
            ->assertSee('data-tipografia="moderna"', false)
            ->assertDontSee('https://instagram.com/mi.tienda', false)
            ->assertDontSee('data-whatsapp-flotante', false)
            ->assertSee('Tienda creada con');

        $this->get(route('vitrina.portada', ['tienda' => 'completa']))->assertOk()
            ->assertSee('data-tipografia="elegante"', false)
            ->assertSee('https://instagram.com/mi.tienda', false)
            ->assertSee('data-whatsapp-flotante', false)
            ->assertDontSee('Tienda creada con');

        // Lo guardado no se pierde: al subir de plan vuelve a verse.
        $this->planDe($basica)->forceFill(['funciones' => FuncionPlan::valores()])->save();
        $this->get(route('vitrina.portada', ['tienda' => 'basica']))->assertSee('data-tipografia="elegante"', false);
        $this->assertFalse($this->enTienda($basica, fn () => TiendaApariencia::firstOrFail()->mostrar_marca_plataforma));
    }

    public function test_el_panel_de_apariencia_avisa_lo_que_no_incluye_el_plan(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'basica']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->planDe($tienda)->forceFill(['funciones' => [FuncionPlan::RedesYWhatsApp->value]])->save();

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.apariencia.edit'))->assertOk()
            ->assertSee('data-funcion-bloqueada="'.FuncionPlan::TipografiasExtra->value.'"', false)
            ->assertSee('data-funcion-bloqueada="'.FuncionPlan::QuitarMarca->value.'"', false)
            ->assertDontSee('data-funcion-bloqueada="'.FuncionPlan::RedesYWhatsApp->value.'"', false);
    }

    public function test_un_plan_retirado_no_se_ofrece_para_tiendas_nuevas(): void
    {
        $retirado = Plan::factory()->create(['nombre' => 'Plan Viejo 2025', 'activo' => false]);
        Plan::factory()->create(['nombre' => 'Plan Vigente']);

        $this->actingAs($this->super(), 'plataforma')
            ->get(route('plataforma.tiendas.create'))
            ->assertOk()
            ->assertSee('Plan Vigente')
            ->assertDontSee('Plan Viejo 2025');

        $this->assertFalse($retirado->activo);
    }
}
