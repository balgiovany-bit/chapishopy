<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Models\Pagina;
use App\Models\TiendaConfiguracion;
use App\Servicios\Contenido\ServicioPaginas;
use App\Servicios\Panel\ServicioAsistenteInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaEscenarios;
use Tests\TestCase;

/** Las pantallas nuevas del panel se pintan para quien puede verlas y muestran lo propio. */
class PantallasVitrinaPanelTest extends TestCase
{
    use CreaCatalogo, CreaEscenarios, RefreshDatabase;

    public function test_el_dueno_ve_tablero_apariencia_paginas_y_categoria(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua', 'estado' => EstadoTienda::Borrador]);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);
        $categoria = $this->crearCategoria($tienda, 'Café');
        $this->crearProductoSimple($tienda, 'Café de altura', categoria: $categoria);
        $pagina = $this->enTienda($tienda, fn () => app(ServicioPaginas::class)->crear([
            'titulo' => 'Envíos', 'contenido' => 'A toda Guatemala.', 'publicada' => true,
        ]));

        $this->actingAs($dueno)->get(route('panel.inicio'))
            ->assertOk()
            // Con producto pero sin envíos ni datos fiscales todavía no se puede abrir: el tablero dice qué hacer.
            ->assertDontSee('Abrir mi tienda al público')
            ->assertSee('Termine los pasos de «Ponga su tienda en marcha»')
            ->assertSee(route('vitrina.portada', ['tienda' => 'cafe-antigua']));

        // En plena puesta en marcha la vitrina está bloqueada; una tienda que ya abrió una vez (aquí, oculta) no.
        $this->actingAs($dueno)->get(route('panel.apariencia.edit'))->assertRedirect();
        $this->enTienda($tienda, fn () => TiendaConfiguracion::create(['clave' => ServicioAsistenteInicio::CLAVE, 'valor' => ServicioAsistenteInicio::TERMINADO]));

        // La apariencia se edita en la pestaña Estilo del editor de la tienda.
        $this->actingAs($dueno)->get(route('panel.apariencia.edit'))->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']));
        $this->actingAs($dueno)->get(route('panel.editor.edit', ['pestana' => 'estilo']))
            ->assertOk()
            ->assertSee('Minimalista')
            ->assertSee('#17644E');

        $this->actingAs($dueno)->get(route('panel.paginas.index'))->assertOk()->assertSee('Envíos');
        $this->actingAs($dueno)->get(route('panel.paginas.create'))->assertOk();
        $this->actingAs($dueno)->get(route('panel.paginas.edit', $pagina))->assertOk()->assertSee('A toda Guatemala.');
        $this->actingAs($dueno)->get(route('panel.categorias.edit', $categoria))->assertOk()->assertSee('Imagen en la vitrina');
    }

    public function test_el_empleado_no_ve_la_apariencia_en_su_menu_pero_si_las_paginas(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $empleado = $this->crearEmpleado($tienda);

        $this->actingAs($empleado)->get(route('panel.inicio'))
            ->assertOk()
            ->assertDontSee(route('panel.editor.edit'))
            ->assertSee(route('panel.paginas.index'))
            ->assertDontSee('Abrir mi tienda al público')
            ->assertDontSee(route('panel.tienda.ocultar'));

        $this->enTienda($tienda, fn () => $this->assertSame(0, Pagina::count()));
    }
}
