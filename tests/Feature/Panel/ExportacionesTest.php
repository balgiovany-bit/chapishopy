<?php

namespace Tests\Feature\Panel;

use App\Enums\EstadoTienda;
use App\Enums\EventoAuditoria;
use App\Models\Cliente;
use App\Models\RegistroAuditoria;
use App\Models\Tienda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreaCatalogo;
use Tests\Concerns\CreaCheckout;
use Tests\Concerns\CreaEscenarios;
use Tests\Concerns\CreaFacturas;
use Tests\TestCase;

/**
 * Exportar a Excel (05/12/2026, pedido del usuario): pedidos, clientes,
 * productos y el resumen contable en CSV. Solo dueño y administrador (son
 * datos personales en bloque), solo lo de su tienda, sin fórmulas que Excel
 * ejecute y con registro en la bitácora.
 */
class ExportacionesTest extends TestCase
{
    use CreaCatalogo, CreaCheckout, CreaEscenarios, CreaFacturas, RefreshDatabase;

    private Tienda $cafe;

    private Tienda $otra;

    protected function setUp(): void
    {
        parent::setUp();
        $this->crearUbicaciones();
        $this->cafe = $this->crearTiendaFacturable('cafe-antigua');
        $this->otra = $this->crearTiendaFacturable('otra', atributos: ['nit' => $this->nitValido('7654321')]);
        $this->pedidoPagado($this->cafe, '85.00', 2, ['nombre' => 'Ana López', 'email' => 'ana@correo.test']);
        $this->pedidoPagado($this->otra, '99.00', 1, ['nombre' => 'Carla Ajena', 'email' => 'carla@correo.test']);
    }

    /** @return list<list<string>> */
    private function filas(TestResponse $respuesta): array
    {
        $contenido = $respuesta->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $contenido, 'Con BOM, para que Excel lea las tildes');

        return array_map(fn (string $linea) => str_getcsv($linea, ',', '"', ''), preg_split('/\r?\n/', trim(substr($contenido, 3))));
    }

    public function test_el_dueno_exporta_sus_pedidos_y_no_los_de_otra_tienda(): void
    {
        $respuesta = $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.pedidos'));

        $respuesta->assertOk();
        $this->assertStringStartsWith('text/csv', (string) $respuesta->headers->get('Content-Type'));
        $this->assertStringContainsString('pedidos-cafe-antigua-', (string) $respuesta->headers->get('Content-Disposition'));
        $filas = $this->filas($respuesta);
        $this->assertSame('Número', $filas[0][0]);
        $this->assertCount(2, $filas, 'Encabezado y un pedido');
        $this->assertContains('Ana López', $filas[1]);
        $this->assertContains('205.00', $filas[1]);
        $this->assertStringNotContainsString('Carla Ajena', $respuesta->streamedContent());
    }

    public function test_la_exportacion_de_pedidos_respeta_el_filtro(): void
    {
        $filas = $this->filas($this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.pedidos', ['estado' => 'CANCELADO'])));

        $this->assertCount(1, $filas, 'Solo el encabezado: no hay cancelados');
    }

    public function test_clientes_y_productos_de_la_tienda(): void
    {
        $dueno = $this->duenoDe($this->cafe);

        $clientes = $this->actingAs($dueno)->get(route('panel.exportar.clientes'));
        $clientes->assertOk();
        $this->assertStringContainsString('ana@correo.test', $clientes->streamedContent());
        $this->assertStringNotContainsString('carla@correo.test', $clientes->streamedContent());

        $productos = $this->actingAs($dueno)->get(route('panel.exportar.productos'));
        $productos->assertOk();
        $filas = $this->filas($productos);
        $this->assertSame('Producto', $filas[0][0]);
        $this->assertStringContainsString('Café de altura', $productos->streamedContent());
        $this->assertCount(2, $filas, 'Una fila por variante');
    }

    public function test_el_resumen_contable_del_periodo(): void
    {
        $respuesta = $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.contabilidad', ['periodo' => '30-dias']));

        $respuesta->assertOk();
        $filas = $this->filas($respuesta);
        $this->assertContains(['Ventas brutas', '205.00'], $filas);
        $this->assertContains(['Facturas emitidas', '1'], $filas);
        $this->assertContains(['IVA neto', '21.96'], $filas, '205 ÷ 1.12 = 183.04 gravable, 21.96 de IVA');
    }

    public function test_una_formula_en_los_datos_no_llega_viva_a_excel(): void
    {
        $this->enTienda($this->cafe, fn () => Cliente::where('email', 'ana@correo.test')->update(['nombre' => '=HYPERLINK("http://malo.test","clic")']));

        $contenido = $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.clientes'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $contenido);
        $this->assertStringNotContainsString(',=HYPERLINK', $contenido);
        $this->assertStringNotContainsString('"=HYPERLINK', $contenido);
    }

    public function test_el_empleado_no_exporta(): void
    {
        $empleado = $this->crearEmpleado($this->cafe);

        foreach (['pedidos', 'clientes', 'productos', 'contabilidad'] as $tipo) {
            $this->actingAs($empleado)->get(route('panel.exportar.'.$tipo))->assertForbidden();
        }
        $this->actingAs($empleado)->get(route('panel.pedidos.index'))->assertOk()->assertDontSee(route('panel.exportar.pedidos'), false);
        $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.pedidos.index'))->assertSee(route('panel.exportar.pedidos'), false);
    }

    public function test_cada_exportacion_queda_en_la_bitacora(): void
    {
        $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.clientes'))->streamedContent();

        $registro = RegistroAuditoria::where('evento', EventoAuditoria::DatosExportados)->sole();
        $this->assertSame($this->cafe->id, $registro->tienda_id);
        $this->assertSame(['tipo' => 'clientes', 'filas' => 1], $registro->datos);
    }

    /** El aviso de tienda suspendida dice «Puede consultar y exportar su información»: tiene que ser cierto. */
    public function test_una_tienda_suspendida_puede_exportar(): void
    {
        $this->cafe->update(['estado' => EstadoTienda::Suspendida]);

        $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.pedidos'))->assertOk();
        $this->actingAs($this->duenoDe($this->cafe))->get(route('panel.exportar.clientes'))->assertOk();
    }

    public function test_los_botones_estan_en_cada_pantalla(): void
    {
        $dueno = $this->duenoDe($this->cafe);

        $this->actingAs($dueno)->get(route('panel.clientes.index'))->assertSee(route('panel.exportar.clientes'), false);
        $this->actingAs($dueno)->get(route('panel.productos.index'))->assertSee(route('panel.exportar.productos'), false);
        $this->actingAs($dueno)->get(route('panel.estadisticas'))->assertSee(route('panel.exportar.contabilidad', ['periodo' => '30-dias']), false);
    }
}
