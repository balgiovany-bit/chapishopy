<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Una tienda nace en borrador. El dueño la publica desde su panel cuando tiene
 * algo que vender, y puede volver a ocultarla. Suspender sigue siendo cosa de
 * la plataforma.
 */
class PublicarTiendaTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_el_dueno_publica_su_tienda_cuando_tiene_un_producto_publicado(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Borrador]);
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
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Borrador]);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->crearProductoSimple($tienda, 'Aún en borrador', publicar: false);

        $this->actingAs($this->duenoDe($tienda))->post(route('panel.tienda.publicar'))->assertSessionHas('error');

        $this->assertSame(EstadoTienda::Borrador, $tienda->refresh()->estado);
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
