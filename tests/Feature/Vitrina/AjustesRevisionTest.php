<?php

namespace Tests\Feature\Vitrina;

use App\Enums\EventoAuditoria;
use App\Enums\RolPlataforma;
use App\Models\AdministradorPlataforma;
use App\Models\RegistroAuditoria;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaPagos;
use Tests\TestCase;

/**
 * Ajustes de la revisión del 27/11/2026: contador de stock bajo, marcas de
 * tarjeta, flujo de subcategorías, dirección web de la tienda y reinicio del
 * doble factor del dueño por soporte cuando perdió teléfono y códigos.
 */
class AjustesRevisionTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaPagos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        Mail::fake();
    }

    public function test_el_producto_avisa_cuando_quedan_pocas_unidades_y_no_revela_el_stock_alto(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $pocas = $this->crearProductoSimple($tienda, 'Taza', '45.00', 2);
        $muchas = $this->crearProductoSimple($tienda, 'Café', '85.00', 40);
        $una = $this->crearProductoSimple($tienda, 'Jarra', '95.00', 1);

        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $pocas->slug]))->assertOk()->assertSee('¡Últimas 2 unidades!');
        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $una->slug]))->assertOk()->assertSee('¡Última unidad!');
        $this->get(route('vitrina.producto', ['tienda' => 'cafe-antigua', 'producto' => $muchas->slug]))->assertOk()
            ->assertSee('Disponible')
            ->assertDontSee('"quedan":40', false);
    }

    public function test_el_checkout_muestra_las_tarjetas_aceptadas(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $this->habilitarSimulador($tienda);
        $this->crearTarifa($tienda, $this->guatemala, null, '25.00');
        $token = $this->llenarCarrito($tienda, $this->varianteDe($this->crearProductoSimple($tienda, 'Café', '85.00', 5)));

        $this->withCookie('carrito_'.$tienda->id, $token)->get(route('vitrina.checkout.show', ['tienda' => 'cafe-antigua']))
            ->assertOk()
            ->assertSee('Tarjetas aceptadas', false)
            ->assertSee('Visa')
            ->assertSee('Mastercard');
    }

    public function test_agregar_subcategoria_preelige_la_categoria_principal(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $ropa = $this->crearCategoria($tienda, 'Ropa');

        $this->actingAs($this->duenoDe($tienda))
            ->get(route('panel.categorias.index', ['dentro_de' => $ropa->id]))
            ->assertOk()
            ->assertSee('Nueva subcategoría')
            ->assertSee('<option value="'.$ropa->id.'" selected', false)
            ->assertSee(route('panel.categorias.index', ['dentro_de' => $ropa->id]), false);
    }

    public function test_mi_tienda_muestra_la_direccion_web_y_explica_la_direccion_fisica(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);

        $this->actingAs($this->duenoDe($tienda))->get(route('panel.tienda.edit'))->assertOk()
            ->assertSee(route('vitrina.portada', ['tienda' => 'cafe-antigua']))
            ->assertSee('La factura electrónica (FEL) exige la dirección del establecimiento');
    }

    public function test_soporte_reinicia_el_doble_factor_del_dueno_con_motivo(): void
    {
        $tienda = $this->crearTiendaPublica(['slug' => 'cafe-antigua']);
        $this->crearTiendaPublica(['slug' => 'otra']);
        $dueno = $this->duenoDe($tienda);
        $this->assertNotNull($dueno->dos_factores_confirmado_at);
        $ruta = route('plataforma.tiendas.dos-factores', $tienda);
        $motivo = 'Ticket 77: perdió el teléfono y los códigos; identidad verificada por videollamada';

        $monitoreo = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Monitoreo]);
        $this->actingAs($monitoreo, 'plataforma')->post($ruta, ['motivo' => $motivo])->assertForbidden();

        $soporte = AdministradorPlataforma::factory()->conDosFactores()->create(['rol' => RolPlataforma::Soporte]);
        $this->actingAs($soporte, 'plataforma')->post($ruta, ['motivo' => 'corto'])->assertSessionHasErrors('motivo', errorBag: 'dos_factores');
        $this->assertNotNull($dueno->fresh()->dos_factores_confirmado_at);

        $this->post($ruta, ['motivo' => $motivo])->assertRedirect(route('plataforma.tiendas.show', $tienda))->assertSessionHasNoErrors();

        $dueno->refresh();
        $this->assertNull($dueno->dos_factores_confirmado_at);
        $this->assertNull($dueno->dos_factores_secreto);
        $registro = RegistroAuditoria::where('evento', EventoAuditoria::DosFactoresDesactivado)->where('recurso_id', $dueno->id)->sole();
        $this->assertSame($motivo, $registro->datos['motivo']);
    }
}
