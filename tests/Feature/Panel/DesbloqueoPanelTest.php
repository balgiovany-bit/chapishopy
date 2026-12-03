<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\RubroTienda;
use App\Models\Categoria;
use App\Models\Tienda;
use App\Models\TiendaConfiguracion;
use App\Servicios\Panel\ServicioAsistenteInicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Puesta en marcha obligatoria: mientras una tienda nueva no abre, el panel
 * desbloquea sus secciones en orden (datos → categorías → productos → envíos y
 * cobros → vitrina → ventas). El bloqueo lo hace el servidor, no solo el menú.
 * Una tienda que ya opera no ve ningún candado.
 */
class DesbloqueoPanelTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $nueva;

    private Tienda $operando;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->nueva = $this->crearTiendaPublica(['slug' => 'nueva', 'estado' => EstadoTienda::Borrador]);
        $this->operando = $this->crearTiendaPublica(['slug' => 'operando']);
        $this->actingAs($this->duenoDe($this->nueva), 'web');
    }

    private function completarDatos(): void
    {
        $this->nueva->forceFill([
            'rubro' => RubroTienda::Repuestos, 'nit' => $this->nitValido(), 'telefono' => '55551234',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
        ])->save();
    }

    public function test_una_tienda_nueva_solo_tiene_abiertas_las_secciones_iniciales(): void
    {
        foreach (['panel.inicio', 'panel.tienda.edit', 'panel.asistente.mostrar', 'panel.soporte.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }

        foreach (['panel.categorias.index', 'panel.productos.index', 'panel.marcas.index', 'panel.campos.index', 'panel.envios.index',
            'panel.pagos.edit', 'panel.editor.edit', 'panel.apariencia.edit', 'panel.menu.edit', 'panel.paginas.index',
            'panel.cupones.index', 'panel.usuarios.index', 'panel.pedidos.index', 'panel.documentos.index',
            'panel.devoluciones.index', 'panel.clientes.index', 'panel.resenas.index'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('panel.asistente.mostrar', 'tienda'));
        }

        // Tampoco se puede escribir saltándose el orden.
        $this->post(route('panel.categorias.store'), ['nombre' => 'Frenos'])->assertRedirect(route('panel.asistente.mostrar', 'tienda'));
        $this->assertSame(0, $this->enTienda($this->nueva, fn () => Categoria::count()));
    }

    public function test_el_menu_muestra_candados_con_lo_que_falta(): void
    {
        $this->get(route('panel.inicio'))->assertOk()
            ->assertSee('Se desbloquea al completar el tipo de tienda y los datos fiscales')
            ->assertSee('Se desbloquea al abrir su tienda al público')
            ->assertDontSee(route('panel.productos.index'), false);
    }

    public function test_cada_paso_cumplido_desbloquea_el_siguiente_grupo(): void
    {
        $this->completarDatos();
        $this->get(route('panel.categorias.index'))->assertOk();
        $this->get(route('panel.productos.index'))->assertRedirect(route('panel.asistente.mostrar', 'categoria'));

        $categoria = $this->crearCategoria($this->nueva, 'Frenos');
        foreach (['panel.productos.index', 'panel.marcas.index', 'panel.campos.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
        $this->get(route('panel.envios.index'))->assertRedirect(route('panel.asistente.mostrar', 'producto'));

        $this->crearProductoSimple($this->nueva, 'Pastillas', categoria: $categoria);
        $this->get(route('panel.envios.index'))->assertOk();
        $this->get(route('panel.pagos.edit'))->assertOk();
        $this->get(route('panel.apariencia.edit'))->assertRedirect(route('panel.asistente.mostrar', 'entrega'));

        $this->crearTarifa($this->nueva, $this->guatemala, null, '35.00');
        foreach (['panel.editor.edit', 'panel.paginas.index', 'panel.cupones.index', 'panel.usuarios.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
        // Apariencia y Menú ya no llevan al asistente sino a su pestaña del editor.
        $this->get(route('panel.apariencia.edit'))->assertRedirect(route('panel.editor.edit', ['pestana' => 'estilo']));
        $this->get(route('panel.menu.edit'))->assertRedirect(route('panel.editor.edit', ['pestana' => 'menu']));
        $this->get(route('panel.pedidos.index'))->assertRedirect();

        $this->post(route('panel.tienda.publicar'))->assertSessionHasNoErrors();
        $this->assertSame(EstadoTienda::Activa, $this->nueva->refresh()->estado);
        foreach (['panel.pedidos.index', 'panel.documentos.index', 'panel.devoluciones.index', 'panel.clientes.index', 'panel.resenas.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }

        // Ocultarla después no vuelve a bloquear nada: ya abrió una vez.
        $this->post(route('panel.tienda.ocultar'));
        $this->assertSame(EstadoTienda::Borrador, $this->nueva->refresh()->estado);
        $this->get(route('panel.pedidos.index'))->assertOk();
    }

    public function test_una_tienda_que_ya_opera_no_tiene_candados(): void
    {
        $this->actingAs($this->duenoDe($this->operando), 'web');

        foreach (['panel.categorias.index', 'panel.productos.index', 'panel.pedidos.index', 'panel.editor.edit'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
        $this->get(route('panel.inicio'))->assertDontSee('Se desbloquea al');

        // El avance de una tienda no desbloquea a la otra.
        $this->actingAs($this->duenoDe($this->nueva), 'web')->get(route('panel.categorias.index'))->assertRedirect();
    }

    public function test_un_empleado_ve_los_mismos_candados_y_va_al_tablero(): void
    {
        $this->actingAs($this->crearEmpleado($this->nueva), 'web')
            ->get(route('panel.pedidos.index'))
            ->assertRedirect(route('panel.inicio'));
    }

    public function test_el_recorrido_no_deja_saltarse_un_paso_esencial(): void
    {
        $this->get(route('panel.asistente.mostrar', 'producto'))->assertRedirect(route('panel.asistente.mostrar', 'tienda'));
        $this->post(route('panel.asistente.categoria'), ['nombre' => 'Frenos'])->assertRedirect(route('panel.asistente.mostrar', 'tienda'));

        $this->completarDatos();
        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk();
        $this->get(route('panel.asistente.mostrar', 'estilo'))->assertRedirect(route('panel.asistente.mostrar', 'categoria'));
        // Lo ya hecho se puede volver a ver.
        $this->get(route('panel.asistente.mostrar', 'tienda'))->assertOk();
    }

    public function test_el_recorrido_es_obligatorio_y_la_lista_lleva_al_paso(): void
    {
        $this->assertFalse(Route::has('panel.asistente.omitir'));
        // Quien lo había dejado para después antes de este cambio también tiene candados.
        $this->enTienda($this->nueva, fn () => TiendaConfiguracion::create(['clave' => ServicioAsistenteInicio::CLAVE, 'valor' => 'omitido']));

        // Un solo botón lleva al recorrido (02/12/2026: sin «Hacerlo» repetido); la lista marca el paso que sigue.
        $this->get(route('panel.inicio'))->assertOk()
            ->assertDontSee('Hacerlo después')
            ->assertSee('Empezar el recorrido')
            ->assertSee(route('panel.asistente.mostrar'), false)
            ->assertSee('Es el que sigue');
        $this->get(route('panel.asistente.mostrar', 'tienda'))->assertOk()
            ->assertDontSee('Hacerlo después')
            ->assertSee('Volver a la lista');
        $this->get(route('panel.categorias.index'))->assertRedirect();
    }

    public function test_al_guardar_un_paso_avisa_y_sigue_al_siguiente(): void
    {
        $this->post(route('panel.asistente.tienda'), [
            'rubro' => 'repuestos', 'telefono' => '5555 1234', 'nit' => $this->nitValido(), 'regimen_fiscal' => 'general',
            'departamento_id' => $this->guatemala->id, 'municipio_id' => $this->capital->id,
        ])->assertRedirect(route('panel.asistente.mostrar', 'categoria'))
            ->assertSessionHas('exito');

        $this->get(route('panel.asistente.mostrar', 'categoria'))->assertOk()->assertSee('Se guardó');
    }
}
