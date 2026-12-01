<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Enums\RubroTienda;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Una tienda nace en borrador. El dueño la abre desde su panel cuando tiene lo
 * esencial: tipo de tienda, datos fiscales y de contacto, envíos y cobros y al
 * menos un producto. Puede volver a ocultarla. Suspender es de la plataforma.
 */
class PublicarTiendaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
    }

    /** Lo esencial para abrir, menos los productos. */
    private function tiendaLista(string $slug): Tienda
    {
        $tienda = $this->crearTiendaPublica(['slug' => $slug, 'estado' => EstadoTienda::Borrador]);
        $tienda->forceFill([
            'rubro' => RubroTienda::Alimentos, 'nit' => 'CF', 'telefono' => '55551234',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
        ])->save();
        $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        $this->habilitarTransferencia($tienda);
        $this->crearCategoria($tienda, 'General');

        return $tienda->refresh();
    }

    public function test_el_dueno_publica_su_tienda_cuando_tiene_lo_esencial(): void
    {
        $tienda = $this->tiendaLista('cafe-antigua');
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café de altura');
        $dueno = $this->duenoDe($tienda);

        $this->actingAs($dueno)->post(route('panel.tienda.publicar'))->assertRedirect()->assertSessionHas('exito');

        $this->assertSame(EstadoTienda::Activa, $tienda->refresh()->estado);
        $this->assertTrue(RegistroAuditoria::where('evento', EventoAuditoria::TiendaEstadoCambiado)->where('tienda_id', $tienda->id)->exists());
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertOk();
    }

    public function test_no_se_publica_una_tienda_sin_productos_publicados(): void
    {
        $tienda = $this->tiendaLista('cafe-antigua');
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Aún en borrador', publicar: false);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.tienda.publicar'))->assertSessionHas('error');

        $this->assertSame(EstadoTienda::Borrador, $tienda->refresh()->estado);
    }

    public function test_no_se_abre_sin_envios_y_cobros_ni_tipo_de_tienda_y_dice_que_falta(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Borrador]);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Café de altura');

        $respuesta = $this->actingAs($this->duenoDe($tienda))->post(route('panel.tienda.publicar'));

        $respuesta->assertSessionHas('error', fn (string $mensaje) => str_contains($mensaje, 'tipo de tienda')
            && str_contains($mensaje, 'envíos y cobros')
            && str_contains($mensaje, 'datos fiscales'));
        $this->assertSame(EstadoTienda::Borrador, $tienda->refresh()->estado);
    }

    public function test_lo_esencial_de_una_tienda_no_cuenta_para_otra(): void
    {
        $lista = $this->tiendaLista('lista');
        $this->crearProductoSimple($lista, 'Café de altura');
        $vacia = $this->crearTiendaPublica(['slug' => 'vacia', 'estado' => EstadoTienda::Borrador]);
        $vacia->forceFill(['rubro' => RubroTienda::Alimentos, 'nit' => 'CF', 'telefono' => '55551234', 'municipio_id' => $this->capital->id])->save();

        $this->actingAs($this->duenoDe($vacia))->post(route('panel.tienda.publicar'))
            ->assertSessionHas('error', fn (string $mensaje) => str_contains($mensaje, 'envíos y cobros') && str_contains($mensaje, 'producto'));
        $this->assertSame(EstadoTienda::Borrador, $vacia->refresh()->estado);
    }

    public function test_el_dueno_puede_ocultar_su_vitrina_y_el_empleado_no(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->post(route('panel.tienda.ocultar'))->assertForbidden();
        $this->assertSame(EstadoTienda::Activa, $tienda->refresh()->estado);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.tienda.ocultar'))->assertRedirect();
        $this->assertSame(EstadoTienda::Borrador, $tienda->refresh()->estado);
        $this->get(route('vitrina.portada', ['tienda' => 'cafe-antigua']))->assertNotFound();
    }

    public function test_una_tienda_suspendida_no_se_publica_desde_el_panel(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Suspendida]);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.tienda.publicar'));

        $this->assertSame(EstadoTienda::Suspendida, $tienda->refresh()->estado);
    }
}
