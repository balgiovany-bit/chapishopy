<?php

namespace Tests\Feature\Checkout;

use App\Models\Cupon;
use App\Models\PuntoRetiro;
use App\Models\TarifaEnvio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/** Configuración de envíos, puntos de retiro y cupones desde el panel. */
class EnviosYCuponesPanelTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    public function test_el_dueno_crea_tarifas_por_departamento_y_municipio(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->post(route('panel.tarifas.store'), ['departamento_id' => $this->guatemala->id, 'costo' => '40.00', 'dias_estimados' => 2, 'activa' => '1'])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->post(route('panel.tarifas.store'), ['departamento_id' => $this->guatemala->id, 'municipio_id' => $this->mixco->id, 'costo' => '25.00', 'monto_envio_gratis' => '300.00', 'activa' => '1'])->assertSessionHasNoErrors();

        // La misma zona dos veces, aunque el municipio sea nulo, se rechaza.
        $this->actingAs($dueno)->post(route('panel.tarifas.store'), ['departamento_id' => $this->guatemala->id, 'costo' => '50.00', 'activa' => '1'])->assertSessionHasErrors('departamento_id');
        // Un municipio de otro departamento, o un costo con coma, también.
        $this->actingAs($dueno)->post(route('panel.tarifas.store'), ['departamento_id' => $this->peten->id, 'municipio_id' => $this->mixco->id, 'costo' => '40,00'])
            ->assertSessionHasErrors(['municipio_id', 'costo']);

        $this->enTienda($tienda, fn () => $this->assertSame(['40.00', '25.00'], TarifaEnvio::orderBy('id')->pluck('costo')->all()));
    }

    public function test_el_dueno_crea_puntos_de_retiro_y_cupones(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->post(route('panel.puntos-retiro.store'), [
            'nombre' => 'Tienda zona 10', 'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
            'direccion' => '4a. avenida 12-30 zona 10', 'horario' => 'Lunes a sábado', 'activo' => '1',
        ])->assertSessionHasNoErrors();

        $this->actingAs($dueno)->post(route('panel.cupones.store'), [
            'codigo' => ' bienvenida10 ', 'tipo' => 'porcentaje', 'valor' => '10', 'inicia_at' => now()->format('Y-m-d\TH:i'), 'activo' => '1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($dueno)->post(route('panel.cupones.store'), ['codigo' => 'BIENVENIDA10', 'tipo' => 'porcentaje', 'valor' => '5'])->assertSessionHasErrors('codigo');
        $this->actingAs($dueno)->post(route('panel.cupones.store'), ['codigo' => 'MUCHO', 'tipo' => 'porcentaje', 'valor' => '150'])->assertSessionHasErrors('valor');

        $this->enTienda($tienda, function () {
            $this->assertSame('Tienda zona 10', PuntoRetiro::sole()->nombre);
            $this->assertSame('BIENVENIDA10', Cupon::sole()->codigo);
        });
    }

    public function test_la_configuracion_ajena_recibe_403_y_el_empleado_solo_consulta(): void
    {
        $cafe = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $textiles = $this->crearTiendaPublica(['slug' => 'textiles-xela']);
        $tarifa = $this->crearTarifa($textiles, $this->guatemala, null, '40.00');
        $punto = $this->crearPuntoRetiro($textiles);
        $cupon = $this->crearCupon($textiles, 'AJENO', 'monto_fijo', '10.00');
        $intruso = $this->duenoDe($cafe);

        $this->actingAs($intruso)->put(route('panel.tarifas.update', $tarifa->id), ['departamento_id' => $this->guatemala->id, 'costo' => '1.00'])->assertForbidden();
        $this->actingAs($intruso)->put(route('panel.puntos-retiro.update', $punto->id), ['nombre' => 'Robado'])->assertForbidden();
        $this->actingAs($intruso)->get(route('panel.cupones.edit', $cupon->id))->assertForbidden();
        $this->actingAs($intruso)->put(route('panel.cupones.update', $cupon->id), ['codigo' => 'AJENO', 'tipo' => 'monto_fijo', 'valor' => '99'])->assertForbidden();

        $this->enTienda($textiles, function () use ($tarifa, $cupon) {
            $this->assertSame('40.00', TarifaEnvio::find($tarifa->id)->costo);
            $this->assertSame('10.00', Cupon::find($cupon->id)->valor);
        });

        $empleado = $this->crearEmpleado($cafe);
        $this->actingAs($empleado)->get(route('panel.envios.index'))->assertOk();
        $this->actingAs($empleado)->get(route('panel.cupones.index'))->assertOk();
        $this->actingAs($empleado)->post(route('panel.cupones.store'), ['codigo' => 'X', 'tipo' => 'monto_fijo', 'valor' => '1'])->assertForbidden();
        $this->actingAs($empleado)->post(route('panel.tarifas.store'), ['departamento_id' => $this->guatemala->id, 'costo' => '1.00'])->assertForbidden();
    }
}
