<?php

namespace Tests\Feature\Panel;

use App\Models\PuntoRetiro;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/**
 * Pedido del usuario (03/12/2026): en «Mi tienda», junto a la ubicación,
 * deben estar las tiendas físicas que ya existen, la forma de agregar otra y
 * el interruptor de la página «Nuestras ubicaciones». Todo en un solo lugar.
 */
class TiendasFisicasMiTiendaTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, RefreshDatabase;

    private Tienda $tienda;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->tienda = $this->crearTiendaPublica(['slug' => 'armeria-xela']);
        $this->otra = $this->crearTiendaPublica(['slug' => 'otra']);
        $this->tienda->forceFill(['latitud' => '14.634915', 'longitud' => '-90.506882'])->save();
    }

    public function test_mi_tienda_muestra_las_tiendas_fisicas_y_como_agregar_otra(): void
    {
        $this->crearPuntoRetiro($this->tienda, 'Sucursal zona 10');
        $this->crearPuntoRetiro($this->otra, 'Local ajeno');

        $this->actingAs($this->duenoDe($this->tienda))->get(route('panel.tienda.edit'))->assertOk()
            ->assertSee('Sus tiendas físicas')
            ->assertSee('Sucursal zona 10')
            ->assertDontSee('Local ajeno')
            ->assertSee(route('panel.puntos-retiro.create'), false)
            ->assertSee('Agregar otra tienda física')
            ->assertSee('Nuestras ubicaciones')
            ->assertDontSee('al pie de la tienda');
    }

    public function test_agregar_y_editar_una_tienda_fisica_vuelve_a_mi_tienda(): void
    {
        $dueno = $this->duenoDe($this->tienda);
        $this->actingAs($dueno)->get(route('panel.puntos-retiro.create'))->assertOk()->assertSee('data-mapa-elegir', false);

        $datos = [
            'nombre' => 'Sucursal Xela', 'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
            'direccion' => '14 avenida 3-20 zona 1', 'horario' => 'Lunes a sábado', 'activo' => '1',
            'latitud' => '14.834722', 'longitud' => '-91.518056',
        ];
        $this->actingAs($dueno)->post(route('panel.puntos-retiro.store'), $datos)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.tienda.edit').'#tiendas-fisicas');

        $punto = $this->enTienda($this->tienda, fn () => PuntoRetiro::sole());
        $this->actingAs($dueno)->put(route('panel.puntos-retiro.update', $punto), ['nombre' => 'Sucursal Quetzaltenango'] + $datos)
            ->assertRedirect(route('panel.tienda.edit').'#tiendas-fisicas');

        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertOk()->assertSee('Sucursal Quetzaltenango');
        $this->assertSame(0, $this->enTienda($this->otra, fn () => PuntoRetiro::count()));
    }

    public function test_el_dueno_activa_y_desactiva_la_pagina_desde_mi_tienda(): void
    {
        $dueno = $this->duenoDe($this->tienda);
        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertOk();

        $this->actingAs($dueno)->put(route('panel.tienda.ubicaciones'), ['mostrar_ubicaciones' => '0'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.tienda.edit').'#tiendas-fisicas');
        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertNotFound();
        $this->actingAs($dueno)->get(route('panel.tienda.edit'))->assertSee('Mostrar la página');

        $this->actingAs($dueno)->put(route('panel.tienda.ubicaciones'), ['mostrar_ubicaciones' => '1'])->assertSessionHasNoErrors();
        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertOk();

        $this->actingAs($dueno)->put(route('panel.tienda.ubicaciones'), ['mostrar_ubicaciones' => 'tal vez'])->assertSessionHasErrors('mostrar_ubicaciones');
    }

    public function test_un_empleado_no_cambia_la_pagina(): void
    {
        $this->actingAs($this->crearEmpleado($this->tienda))->put(route('panel.tienda.ubicaciones'), ['mostrar_ubicaciones' => '0'])->assertForbidden();

        $this->get(route('vitrina.ubicaciones', ['tienda' => 'armeria-xela']))->assertOk();
    }
}
